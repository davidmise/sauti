<?php
/**
 * Contact Messages Management - List All Messages
 * Sauti Yetu Foundation Admin Panel
 */

// Include authentication first
require_once 'auth.php';
// Then config and DB
require_once 'config.php';
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

// Include notification handler only if needed
if (file_exists('includes/notification-handler.php')) {
    try {
        require_once 'includes/notification-handler.php';
    } catch (Exception $e) {
        error_log("Could not load notification handler: " . $e->getMessage());
    }
}

// Check authentication
if (!is_admin_authenticated()) {
    header('Location: login.php');
    exit;
}

// Create contact_messages table if it doesn't exist
$conn = get_db_connection();
$create_table_sql = "CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    subject VARCHAR(255),
    message TEXT NOT NULL,
    status ENUM('unread', 'read', 'replied', 'archived') DEFAULT 'unread',
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    admin_notes TEXT,
    replied_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
$conn->query($create_table_sql);

// Handle status update
if (isset($_GET['update_status']) && isset($_GET['id']) && isset($_GET['status'])) {
    $message_id = (int)$_GET['id'];
    $new_status = $_GET['status'];
    $valid_statuses = ['unread', 'read', 'replied', 'archived'];
    
    if (in_array($new_status, $valid_statuses)) {
        // Get current message details for notification
        $stmt = $conn->prepare("SELECT name, status FROM contact_messages WHERE id = ?");
        $stmt->bind_param("i", $message_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $message_data = $result->fetch_assoc();
        $stmt->close();
        
        if ($message_data) {
            $old_status = $message_data['status'];
            
            // Update status
            $stmt = $conn->prepare("UPDATE contact_messages SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("si", $new_status, $message_id);
            if ($stmt->execute()) {
                $success_message = "Message status updated successfully.";
                
                // Create notification for status change
                try {
                    if ($old_status !== $new_status && function_exists('notify_contact_status_change')) {
                        notify_contact_status_change($message_id, $message_data['name'], $old_status, $new_status);
                    }
                } catch (Exception $e) {
                    error_log("Error creating status change notification: " . $e->getMessage());
                }
            }
            $stmt->close();
        }
    }
}

// Handle bulk actions
if ($_POST && isset($_POST['bulk_action']) && isset($_POST['message_ids'])) {
    $action = $_POST['bulk_action'];
    $message_ids = array_map('intval', $_POST['message_ids']);
    
    if (!empty($message_ids)) {
        $ids_placeholder = implode(',', array_fill(0, count($message_ids), '?'));
        
        switch ($action) {
            case 'mark_read':
                $stmt = $conn->prepare("UPDATE contact_messages SET status = 'read' WHERE id IN ($ids_placeholder)");
                $stmt->bind_param(str_repeat('i', count($message_ids)), ...$message_ids);
                if ($stmt->execute()) {
                    $success_message = count($message_ids) . " messages marked as read.";
                }
                break;
                
            case 'mark_unread':
                $stmt = $conn->prepare("UPDATE contact_messages SET status = 'unread' WHERE id IN ($ids_placeholder)");
                $stmt->bind_param(str_repeat('i', count($message_ids)), ...$message_ids);
                if ($stmt->execute()) {
                    $success_message = count($message_ids) . " messages marked as unread.";
                }
                break;
                
            case 'archive':
                $stmt = $conn->prepare("UPDATE contact_messages SET status = 'archived' WHERE id IN ($ids_placeholder)");
                $stmt->bind_param(str_repeat('i', count($message_ids)), ...$message_ids);
                if ($stmt->execute()) {
                    $success_message = count($message_ids) . " messages archived.";
                }
                break;
                
            case 'delete':
                $stmt = $conn->prepare("DELETE FROM contact_messages WHERE id IN ($ids_placeholder)");
                $stmt->bind_param(str_repeat('i', count($message_ids)), ...$message_ids);
                if ($stmt->execute()) {
                    $success_message = count($message_ids) . " messages deleted.";
                }
                break;
        }
        if (isset($stmt)) $stmt->close();
    }
}

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$priority_filter = $_GET['priority'] ?? '';
$search = $_GET['search'] ?? '';

// Build query with filters
$where_conditions = [];
$params = [];
$param_types = '';

if (!empty($status_filter)) {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
    $param_types .= 's';
}

if (!empty($priority_filter)) {
    $where_conditions[] = "priority = ?";
    $params[] = $priority_filter;
    $param_types .= 's';
}

if (!empty($search)) {
    $where_conditions[] = "(name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
    $param_types .= 'ssss';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get all contact messages
$sql = "SELECT id, name, email, phone, subject, message, status, priority, created_at, updated_at
        FROM contact_messages 
        $where_clause
        ORDER BY 
            CASE WHEN status = 'unread' THEN 1 
                 WHEN status = 'read' THEN 2 
                 WHEN status = 'replied' THEN 3 
                 ELSE 4 END,
            priority DESC, created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}
$stmt->close();

// Get message statistics
$stats_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'unread' THEN 1 ELSE 0 END) as unread,
    SUM(CASE WHEN status = 'read' THEN 1 ELSE 0 END) as `read`,
    SUM(CASE WHEN status = 'replied' THEN 1 ELSE 0 END) as replied,
    SUM(CASE WHEN status = 'archived' THEN 1 ELSE 0 END) as archived,
    SUM(CASE WHEN priority = 'urgent' THEN 1 ELSE 0 END) as urgent,
    SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as recent
    FROM contact_messages";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

$conn->close();

// Page variables
$page_title = "Contact Messages - " . ADMIN_TITLE;
$additional_css = [get_admin_plugin_url('datatables.net-bs4', 'css/dataTables.bootstrap4.min.css'),
    'assets/css/emergency-fix.css'];
$additional_js = [
    get_admin_plugin_url('datatables', 'js/jquery.dataTables.min.js'),
    get_admin_plugin_url('datatables.net-bs4', 'js/dataTables.bootstrap4.min.js')
];
?>

<?php include 'components/head.php'; ?>
<?php include 'components/header.php'; ?>
<?php include 'components/sidebar.php'; ?>

<!--**********************************
    Content body start
***********************************-->
<div class="content-body">
    <div class="container-fluid mt-3">
        <!-- Page Header -->
        <div class="row page-titles mx-0">
            <div class="col p-md-0">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="contacts.php">Contacts</a></li>
                    <li class="breadcrumb-item active">Messages</li>
                </ol>
            </div>
        </div>

        <!-- Success Messages -->
        <?php if (isset($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>Success!</strong> <?php echo htmlspecialchars($success_message); ?>
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
        <?php endif; ?>

        <!-- Message Statistics -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="fa fa-envelope fa-2x mr-3"></i>
                            <div>
                                <h3 class="mb-0"><?php echo number_format($stats['total'] ?? 0); ?></h3>
                                <small>Total Messages</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="fa fa-envelope-open fa-2x mr-3"></i>
                            <div>
                                <h3 class="mb-0"><?php echo number_format($stats['unread'] ?? 0); ?></h3>
                                <small>Unread Messages</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card bg-danger text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="fa fa-exclamation-triangle fa-2x mr-3"></i>
                            <div>
                                <h3 class="mb-0"><?php echo number_format($stats['urgent'] ?? 0); ?></h3>
                                <small>Urgent Messages</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="fa fa-calendar-week fa-2x mr-3"></i>
                            <div>
                                <h3 class="mb-0"><?php echo number_format($stats['recent'] ?? 0); ?></h3>
                                <small>This Week</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Messages Management Card -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="card-title">Contact Messages</h4>
                            <div>
                                <a href="contact-settings.php" class="btn btn-secondary mr-2">
                                    <i class="fa fa-cog"></i> Contact Settings
                                </a>
                                <a href="../contact.php" target="_blank" class="btn btn-outline-primary">
                                    <i class="fa fa-external-link-alt"></i> View Contact Page
                                </a>
                            </div>
                        </div>

                        <!-- Filters and Search -->
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <select class="form-control" id="statusFilter" onchange="applyFilters()">
                                    <option value="">All Statuses</option>
                                    <option value="unread" <?php echo $status_filter === 'unread' ? 'selected' : ''; ?>>Unread</option>
                                    <option value="read" <?php echo $status_filter === 'read' ? 'selected' : ''; ?>>Read</option>
                                    <option value="replied" <?php echo $status_filter === 'replied' ? 'selected' : ''; ?>>Replied</option>
                                    <option value="archived" <?php echo $status_filter === 'archived' ? 'selected' : ''; ?>>Archived</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select class="form-control" id="priorityFilter" onchange="applyFilters()">
                                    <option value="">All Priorities</option>
                                    <option value="urgent" <?php echo $priority_filter === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                                    <option value="high" <?php echo $priority_filter === 'high' ? 'selected' : ''; ?>>High</option>
                                    <option value="medium" <?php echo $priority_filter === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                    <option value="low" <?php echo $priority_filter === 'low' ? 'selected' : ''; ?>>Low</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <div class="input-group">
                                    <input type="text" class="form-control" id="searchInput" 
                                           value="<?php echo htmlspecialchars($search); ?>" 
                                           placeholder="Search messages...">
                                    <div class="input-group-append">
                                        <button class="btn btn-primary" onclick="applyFilters()">
                                            <i class="fa fa-search"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <a href="contact-messages.php" class="btn btn-secondary btn-block">Clear</a>
                            </div>
                        </div>

                        <form id="bulkActionForm" method="POST">
                            <!-- Bulk Actions -->
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <div class="input-group">
                                        <select class="form-control" name="bulk_action" required>
                                            <option value="">Select Bulk Action</option>
                                            <option value="mark_read">Mark as Read</option>
                                            <option value="mark_unread">Mark as Unread</option>
                                            <option value="archive">Archive</option>
                                            <option value="delete">Delete</option>
                                        </select>
                                        <div class="input-group-append">
                                            <button type="submit" class="btn btn-warning">Apply</button>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 text-right">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="selectAll()">Select All</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="selectNone()">Select None</button>
                                </div>
                            </div>

                            <!-- Messages Table -->
                            <div class="table-responsive">
                                <table id="messagesTable" class="table table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            <th width="30"><input type="checkbox" id="selectAllCheckbox"></th>
                                            <th>From</th>
                                            <th>Subject</th>
                                            <th>Priority</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($messages as $message): ?>
                                        <tr class="<?php echo $message['status'] === 'unread' ? 'table-warning' : ''; ?>">
                                            <td>
                                                <input type="checkbox" name="message_ids[]" value="<?php echo $message['id']; ?>" class="message-checkbox">
                                            </td>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($message['name']); ?></strong>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($message['email']); ?></small>
                                                    <?php if (!empty($message['phone'])): ?>
                                                        <br><small class="text-muted"><i class="fa fa-phone"></i> <?php echo htmlspecialchars($message['phone']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($message['subject'] ?: 'No Subject'); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars(substr($message['message'], 0, 100)); ?><?php echo strlen($message['message']) > 100 ? '...' : ''; ?></small>
                                            </td>
                                            <td>
                                                <?php
                                                $priority_colors = [
                                                    'urgent' => 'badge-danger',
                                                    'high' => 'badge-warning',
                                                    'medium' => 'badge-info',
                                                    'low' => 'badge-secondary'
                                                ];
                                                ?>
                                                <span class="badge <?php echo $priority_colors[$message['priority']]; ?>">
                                                    <?php echo ucfirst($message['priority']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php
                                                $status_colors = [
                                                    'unread' => 'badge-warning',
                                                    'read' => 'badge-info',
                                                    'replied' => 'badge-success',
                                                    'archived' => 'badge-secondary'
                                                ];
                                                ?>
                                                <span class="badge <?php echo $status_colors[$message['status']]; ?>">
                                                    <?php echo ucfirst($message['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small><?php echo date('M j, Y g:i A', strtotime($message['created_at'])); ?></small>
                                            </td>
                                            <td>
                                                <div class="dropdown">
                                                    <button class="btn btn-secondary btn-sm dropdown-toggle" type="button" data-toggle="dropdown">
                                                        Actions
                                                    </button>
                                                    <div class="dropdown-menu">
                                                        <a class="dropdown-item" href="contact-message-view.php?id=<?php echo $message['id']; ?>">
                                                            <i class="fa fa-eye"></i> View Details
                                                        </a>
                                                        <a class="dropdown-item" href="contact-message-reply.php?id=<?php echo $message['id']; ?>">
                                                            <i class="fa fa-reply"></i> Reply
                                                        </a>
                                                        <div class="dropdown-divider"></div>
                                                        <a class="dropdown-item" href="?update_status&id=<?php echo $message['id']; ?>&status=<?php echo $message['status'] === 'unread' ? 'read' : 'unread'; ?>">
                                                            <i class="fa fa-toggle-<?php echo $message['status'] === 'unread' ? 'on' : 'off'; ?>"></i> 
                                                            Mark as <?php echo $message['status'] === 'unread' ? 'Read' : 'Unread'; ?>
                                                        </a>
                                                        <a class="dropdown-item" href="?update_status&id=<?php echo $message['id']; ?>&status=archived">
                                                            <i class="fa fa-archive"></i> Archive
                                                        </a>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!--**********************************
    Content body end
***********************************-->

<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#messagesTable').DataTable({
        "order": [[5, "desc"]], // Sort by date
        "pageLength": 25,
        "responsive": true,
        "columnDefs": [
            { "orderable": false, "targets": [0, 6] } // Disable sorting for checkbox and actions
        ]
    });
    
    // Select all checkbox functionality
    $('#selectAllCheckbox').change(function() {
        $('.message-checkbox').prop('checked', $(this).is(':checked'));
    });
    
    // Individual checkbox functionality
    $('.message-checkbox').change(function() {
        var totalCheckboxes = $('.message-checkbox').length;
        var checkedCheckboxes = $('.message-checkbox:checked').length;
        $('#selectAllCheckbox').prop('checked', totalCheckboxes === checkedCheckboxes);
    });
    
    // Bulk action form validation
    $('#bulkActionForm').on('submit', function(e) {
        var checkedBoxes = $('.message-checkbox:checked').length;
        var action = $('select[name="bulk_action"]').val();
        
        if (checkedBoxes === 0) {
            e.preventDefault();
            alert('Please select at least one message.');
            return false;
        }
        
        if (!action) {
            e.preventDefault();
            alert('Please select a bulk action.');
            return false;
        }
        
        if (action === 'delete') {
            if (!confirm('Are you sure you want to delete the selected messages? This action cannot be undone.')) {
                e.preventDefault();
                return false;
            }
        }
    });
});

function applyFilters() {
    var status = document.getElementById('statusFilter').value;
    var priority = document.getElementById('priorityFilter').value;
    var search = document.getElementById('searchInput').value;
    
    var url = 'contact-messages.php?';
    var params = [];
    
    if (status) params.push('status=' + encodeURIComponent(status));
    if (priority) params.push('priority=' + encodeURIComponent(priority));
    if (search) params.push('search=' + encodeURIComponent(search));
    
    url += params.join('&');
    window.location.href = url;
}

function selectAll() {
    $('.message-checkbox').prop('checked', true);
    $('#selectAllCheckbox').prop('checked', true);
}

function selectNone() {
    $('.message-checkbox').prop('checked', false);
    $('#selectAllCheckbox').prop('checked', false);
}

// Enable search on Enter key
$('#searchInput').keypress(function(e) {
    if (e.which === 13) {
        applyFilters();
    }
});
</script>

<?php include 'components/footer.php'; ?>

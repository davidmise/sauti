<?php
/**
 * Donations Management - Main CRUD Interface
 * Sauti Yetu Foundation Admin Panel
 */

// Include authentication first
require_once 'auth.php';
// Then config and DB
require_once 'config.php';
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

// Check authentication
if (!is_admin_authenticated()) {
    header('Location: login.php');
    exit;
}

$conn = get_db_connection();

// Create donations table if it doesn't exist
$create_table_sql = "CREATE TABLE IF NOT EXISTS donations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_name VARCHAR(255) NOT NULL,
    donor_email VARCHAR(255),
    donor_phone VARCHAR(20),
    amount DECIMAL(12,2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'TZS',
    payment_method VARCHAR(50),
    transaction_id VARCHAR(100),
    purpose VARCHAR(255),
    notes TEXT,
    status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    is_anonymous BOOLEAN DEFAULT FALSE,
    donation_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_donation_date (donation_date),
    INDEX idx_amount (amount)
)";
$conn->query($create_table_sql);

// Handle bulk actions
if ($_POST && isset($_POST['bulk_action']) && isset($_POST['selected_donations'])) {
    $bulk_action = $_POST['bulk_action'];
    $selected_ids = $_POST['selected_donations'];
    
    if (!empty($selected_ids) && in_array($bulk_action, ['completed', 'pending', 'failed', 'delete'])) {
        $ids_placeholder = implode(',', array_fill(0, count($selected_ids), '?'));
        
        if ($bulk_action === 'delete') {
            $stmt = $conn->prepare("DELETE FROM donations WHERE id IN ($ids_placeholder)");
            $message = "Selected donations deleted successfully!";
        } else {
            $stmt = $conn->prepare("UPDATE donations SET status = ?, updated_at = NOW() WHERE id IN ($ids_placeholder)");
            $stmt->bind_param(str_repeat('s', 1) . str_repeat('i', count($selected_ids)), $bulk_action, ...$selected_ids);
            $message = "Selected donations updated successfully!";
        }
        
        if ($bulk_action === 'delete') {
            $stmt->bind_param(str_repeat('i', count($selected_ids)), ...$selected_ids);
        }
        
        if ($stmt->execute()) {
            $success_message = $message;
        }
        $stmt->close();
    }
}

// Handle individual donation deletion
if ($_GET && isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $donation_id = (int)$_GET['id'];
    
    $stmt = $conn->prepare("DELETE FROM donations WHERE id = ?");
    $stmt->bind_param("i", $donation_id);
    
    if ($stmt->execute()) {
        $success_message = "Donation deleted successfully!";
    }
    $stmt->close();
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query with filters
$where_conditions = [];
$params = [];
$param_types = '';

if ($status_filter && $status_filter !== 'all') {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
    $param_types .= 's';
}

if ($date_from) {
    $where_conditions[] = "donation_date >= ?";
    $params[] = $date_from;
    $param_types .= 's';
}

if ($date_to) {
    $where_conditions[] = "donation_date <= ?";
    $params[] = $date_to;
    $param_types .= 's';
}

if ($search) {
    $where_conditions[] = "(donor_name LIKE ? OR donor_email LIKE ? OR transaction_id LIKE ? OR purpose LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    $param_types .= 'ssss';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get donations with filters
$sql = "SELECT * FROM donations $where_clause ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$donations = [];
while ($row = $result->fetch_assoc()) {
    $donations[] = $row;
}
$stmt->close();

// Get donation statistics
$stats = get_donation_statistics();

$conn->close();

// Page variables
$page_title = "Donations Management - " . ADMIN_TITLE;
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
                    <li class="breadcrumb-item active">Donations Management</li>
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

        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-lg-3 col-sm-6">
                <div class="card gradient-1">
                    <div class="card-body">
                        <h3 class="card-title text-white">Total Donations</h3>
                        <div class="d-inline-block">
                            <h2 class="text-white"><?php echo number_format($stats['total_donations'] ?? 0); ?></h2>
                            <p class="text-white mb-0">All time</p>
                        </div>
                        <span class="float-right display-5 opacity-5"><i class="fa fa-heart"></i></span>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-sm-6">
                <div class="card gradient-2">
                    <div class="card-body">
                        <h3 class="card-title text-white">Total Amount</h3>
                        <div class="d-inline-block">
                            <h2 class="text-white">TZS <?php echo number_format($stats['total_amount'] ?? 0, 2); ?></h2>
                            <p class="text-white mb-0">Raised</p>
                        </div>
                        <span class="float-right display-5 opacity-5"><i class="fa fa-money"></i></span>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-sm-6">
                <div class="card gradient-3">
                    <div class="card-body">
                        <h3 class="card-title text-white">This Month</h3>
                        <div class="d-inline-block">
                            <h2 class="text-white">TZS <?php echo number_format($stats['monthly_amount'] ?? 0, 2); ?></h2>
                            <p class="text-white mb-0">Current month</p>
                        </div>
                        <span class="float-right display-5 opacity-5"><i class="fa fa-calendar"></i></span>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-sm-6">
                <div class="card gradient-4">
                    <div class="card-body">
                        <h3 class="card-title text-white">Pending</h3>
                        <div class="d-inline-block">
                            <h2 class="text-white"><?php echo number_format($stats['pending_donations'] ?? 0); ?></h2>
                            <p class="text-white mb-0">Need verification</p>
                        </div>
                        <span class="float-right display-5 opacity-5"><i class="fa fa-clock"></i></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Donations Management -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Donations Management</h4>
                        <div class="card-action">
                            <a href="donations-add.php" class="btn btn-primary btn-sm">
                                <i class="fa fa-plus"></i> Add Donation
                            </a>
                            <a href="donations-reports.php" class="btn btn-info btn-sm">
                                <i class="fa fa-chart-bar"></i> Reports
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Filters -->
                        <form method="GET" class="mb-4">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Status</label>
                                        <select name="status" class="form-control">
                                            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                            <option value="failed" <?php echo $status_filter === 'failed' ? 'selected' : ''; ?>>Failed</option>
                                            <option value="refunded" <?php echo $status_filter === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>From Date</label>
                                        <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($date_from); ?>">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>To Date</label>
                                        <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($date_to); ?>">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Search</label>
                                        <input type="text" name="search" class="form-control" placeholder="Donor name, email, transaction ID..." value="<?php echo htmlspecialchars($search); ?>">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>&nbsp;</label>
                                        <div class="d-flex">
                                            <button type="submit" class="btn btn-primary btn-sm mr-1">
                                                <i class="fa fa-search"></i> Filter
                                            </button>
                                            <a href="donations.php" class="btn btn-secondary btn-sm">
                                                <i class="fa fa-refresh"></i> Reset
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>

                        <!-- Bulk Actions -->
                        <form method="POST" id="bulkActionsForm">
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <select name="bulk_action" class="form-control" id="bulkAction">
                                        <option value="">Select Bulk Action</option>
                                        <option value="completed">Mark as Completed</option>
                                        <option value="pending">Mark as Pending</option>
                                        <option value="failed">Mark as Failed</option>
                                        <option value="delete">Delete Selected</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-warning btn-sm" id="applyBulkAction" disabled>
                                        <i class="fa fa-cogs"></i> Apply
                                    </button>
                                </div>
                            </div>

                            <!-- Donations Table -->
                            <div class="table-responsive">
                                <table class="table table-striped" id="donationsTable">
                                    <thead>
                                        <tr>
                                            <th width="30">
                                                <div class="custom-control custom-checkbox">
                                                    <input type="checkbox" class="custom-control-input" id="selectAll">
                                                    <label class="custom-control-label" for="selectAll"></label>
                                                </div>
                                            </th>
                                            <th>Donor</th>
                                            <th>Amount</th>
                                            <th>Payment Method</th>
                                            <th>Status</th>
                                            <th>Purpose</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($donations as $donation): ?>
                                        <tr>
                                            <td>
                                                <div class="custom-control custom-checkbox">
                                                    <input type="checkbox" class="custom-control-input donation-checkbox" 
                                                           id="donation_<?php echo $donation['id']; ?>" 
                                                           name="selected_donations[]" 
                                                           value="<?php echo $donation['id']; ?>">
                                                    <label class="custom-control-label" for="donation_<?php echo $donation['id']; ?>"></label>
                                                </div>
                                            </td>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($donation['donor_name']); ?></strong>
                                                    <?php if (!$donation['is_anonymous'] && !empty($donation['donor_email'])): ?>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($donation['donor_email']); ?></small>
                                                    <?php endif; ?>
                                                    <?php if (!empty($donation['donor_phone'])): ?>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($donation['donor_phone']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <strong><?php echo $donation['currency']; ?> <?php echo number_format($donation['amount'], 2); ?></strong>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($donation['payment_method'] ?: 'N/A'); ?>
                                                <?php if (!empty($donation['transaction_id'])): ?>
                                                <br><small class="text-muted">ID: <?php echo htmlspecialchars($donation['transaction_id']); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php
                                                $status_colors = [
                                                    'pending' => 'badge-warning',
                                                    'completed' => 'badge-success',
                                                    'failed' => 'badge-danger',
                                                    'refunded' => 'badge-info'
                                                ];
                                                ?>
                                                <span class="badge <?php echo $status_colors[$donation['status']]; ?>">
                                                    <?php echo ucfirst($donation['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php 
                                                if ($donation['purpose']) {
                                                    echo htmlspecialchars(substr($donation['purpose'], 0, 50));
                                                    if (strlen($donation['purpose']) > 50) echo '...';
                                                } else {
                                                    echo '<span class="text-muted">General donation</span>';
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <?php echo date('M j, Y', strtotime($donation['donation_date'] ?: $donation['created_at'])); ?>
                                            </td>
                                            <td>
                                                <div class="dropdown">
                                                    <button class="btn btn-primary btn-sm dropdown-toggle" type="button" data-toggle="dropdown">
                                                        <i class="fa fa-cogs"></i>
                                                    </button>
                                                    <div class="dropdown-menu">
                                                        <a class="dropdown-item" href="donations-edit.php?id=<?php echo $donation['id']; ?>">
                                                            <i class="fa fa-edit"></i> Edit
                                                        </a>
                                                        <a class="dropdown-item" href="donations-view.php?id=<?php echo $donation['id']; ?>">
                                                            <i class="fa fa-eye"></i> View Details
                                                        </a>
                                                        <div class="dropdown-divider"></div>
                                                        <a class="dropdown-item text-danger" href="?action=delete&id=<?php echo $donation['id']; ?>" 
                                                           onclick="return confirm('Are you sure you want to delete this donation?')">
                                                            <i class="fa fa-trash"></i> Delete
                                                        </a>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>

                                        <?php if (empty($donations)): ?>
                                        <tr>
                                            <td colspan="8" class="text-center py-4">
                                                <i class="fa fa-heart fa-3x text-muted mb-3"></i>
                                                <h5 class="text-muted">No donations found</h5>
                                                <p class="text-muted">Donations will appear here once they are recorded.</p>
                                                <a href="donations-add.php" class="btn btn-primary">
                                                    <i class="fa fa-plus"></i> Add First Donation
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endif; ?>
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
    $('#donationsTable').DataTable({
        "order": [[ 6, "desc" ]],
        "pageLength": 25,
        "columnDefs": [
            { "orderable": false, "targets": [0, 7] }
        ]
    });
    
    // Handle select all checkbox
    $('#selectAll').on('change', function() {
        $('.donation-checkbox').prop('checked', this.checked);
        toggleBulkActions();
    });
    
    // Handle individual checkboxes
    $('.donation-checkbox').on('change', function() {
        var totalCheckboxes = $('.donation-checkbox').length;
        var checkedCheckboxes = $('.donation-checkbox:checked').length;
        
        $('#selectAll').prop('indeterminate', checkedCheckboxes > 0 && checkedCheckboxes < totalCheckboxes);
        $('#selectAll').prop('checked', checkedCheckboxes === totalCheckboxes);
        
        toggleBulkActions();
    });
    
    // Toggle bulk actions based on selection
    function toggleBulkActions() {
        var checkedCount = $('.donation-checkbox:checked').length;
        $('#applyBulkAction').prop('disabled', checkedCount === 0);
    }
    
    // Handle bulk actions form submission
    $('#bulkActionsForm').on('submit', function(e) {
        var selectedCount = $('.donation-checkbox:checked').length;
        var action = $('#bulkAction').val();
        
        if (selectedCount === 0) {
            e.preventDefault();
            alert('Please select at least one donation.');
            return false;
        }
        
        if (!action) {
            e.preventDefault();
            alert('Please select a bulk action.');
            return false;
        }
        
        if (action === 'delete') {
            if (!confirm('Are you sure you want to delete the selected donations? This action cannot be undone.')) {
                e.preventDefault();
                return false;
            }
        } else {
            if (!confirm('Are you sure you want to ' + action + ' the selected donations?')) {
                e.preventDefault();
                return false;
            }
        }
    });
});
</script>

<?php include 'components/footer.php'; ?>

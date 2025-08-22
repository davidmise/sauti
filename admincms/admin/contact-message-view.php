<?php
/**
 * Contact Message View - View Message Details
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

// Get message ID
$message_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$message_id) {
    header('Location: contact-messages.php?error=Invalid message ID');
    exit;
}

$conn = get_db_connection();

// Create table if it doesn't exist (fallback)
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

// Get message details
$stmt = $conn->prepare("SELECT * FROM contact_messages WHERE id = ?");
$stmt->bind_param("i", $message_id);
$stmt->execute();
$result = $stmt->get_result();
$message = $result->fetch_assoc();
$stmt->close();

if (!$message) {
    $conn->close();
    header('Location: contact-messages.php?error=Message not found');
    exit;
}

// Mark as read if unread
if ($message['status'] === 'unread') {
    $stmt = $conn->prepare("UPDATE contact_messages SET status = 'read', updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $message_id);
    $stmt->execute();
    $stmt->close();
    $message['status'] = 'read'; // Update local variable
}

// Handle admin notes update
if ($_POST && isset($_POST['update_notes'])) {
    $admin_notes = trim($_POST['admin_notes']);
    $new_priority = $_POST['priority'];
    
    $stmt = $conn->prepare("UPDATE contact_messages SET admin_notes = ?, priority = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("ssi", $admin_notes, $new_priority, $message_id);
    
    if ($stmt->execute()) {
        $success_message = "Message updated successfully!";
        $message['admin_notes'] = $admin_notes;
        $message['priority'] = $new_priority;
    }
    $stmt->close();
}

// Handle status update
if ($_POST && isset($_POST['update_status'])) {
    $new_status = $_POST['new_status'];
    $valid_statuses = ['unread', 'read', 'replied', 'archived'];
    
    if (in_array($new_status, $valid_statuses)) {
        $replied_at = ($new_status === 'replied' && $message['status'] !== 'replied') ? ', replied_at = NOW()' : '';
        $stmt = $conn->prepare("UPDATE contact_messages SET status = ?, updated_at = NOW() $replied_at WHERE id = ?");
        $stmt->bind_param("si", $new_status, $message_id);
        
        if ($stmt->execute()) {
            $success_message = "Message status updated to " . ucfirst($new_status) . "!";
            $message['status'] = $new_status;
            if ($replied_at) $message['replied_at'] = date('Y-m-d H:i:s');
        }
        $stmt->close();
    }
}

$conn->close();

// Page variables
$page_title = "View Message - " . ADMIN_TITLE;
$additional_css = [get_admin_plugin_url('summernote', 'dist/summernote.css'),
    'assets/css/emergency-fix.css'];
$additional_js = [
    get_admin_plugin_url('summernote', 'dist/summernote.min.js')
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
                    <li class="breadcrumb-item"><a href="contact-messages.php">Messages</a></li>
                    <li class="breadcrumb-item active">View Message</li>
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

        <div class="row">
            <!-- Message Details -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Message Details</h4>
                        <div class="card-action">
                            <?php
                            $status_colors = [
                                'unread' => 'badge-warning',
                                'read' => 'badge-info',
                                'replied' => 'badge-success',
                                'archived' => 'badge-secondary'
                            ];
                            $priority_colors = [
                                'urgent' => 'badge-danger',
                                'high' => 'badge-warning',
                                'medium' => 'badge-info',
                                'low' => 'badge-secondary'
                            ];
                            ?>
                            <span class="badge <?php echo $status_colors[$message['status']]; ?> mr-2">
                                <?php echo ucfirst($message['status']); ?>
                            </span>
                            <span class="badge <?php echo $priority_colors[$message['priority']]; ?>">
                                <?php echo ucfirst($message['priority']); ?> Priority
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Sender Information -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h6><i class="fa fa-user text-primary"></i> From:</h6>
                                <p class="mb-2"><strong><?php echo htmlspecialchars($message['name']); ?></strong></p>
                                <p class="mb-2">
                                    <i class="fa fa-envelope text-muted"></i> 
                                    <a href="mailto:<?php echo htmlspecialchars($message['email']); ?>">
                                        <?php echo htmlspecialchars($message['email']); ?>
                                    </a>
                                </p>
                                <?php if (!empty($message['phone'])): ?>
                                <p class="mb-2">
                                    <i class="fa fa-phone text-muted"></i> 
                                    <a href="tel:<?php echo htmlspecialchars($message['phone']); ?>">
                                        <?php echo htmlspecialchars($message['phone']); ?>
                                    </a>
                                </p>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <h6><i class="fa fa-calendar text-primary"></i> Received:</h6>
                                <p class="mb-2"><?php echo date('F j, Y g:i A', strtotime($message['created_at'])); ?></p>
                                
                                <?php if ($message['replied_at']): ?>
                                <h6><i class="fa fa-reply text-success"></i> Replied:</h6>
                                <p class="mb-2"><?php echo date('F j, Y g:i A', strtotime($message['replied_at'])); ?></p>
                                <?php endif; ?>
                                
                                <h6><i class="fa fa-clock text-primary"></i> Last Updated:</h6>
                                <p class="mb-2"><?php echo date('F j, Y g:i A', strtotime($message['updated_at'])); ?></p>
                            </div>
                        </div>

                        <!-- Subject -->
                        <?php if (!empty($message['subject'])): ?>
                        <div class="mb-4">
                            <h6><i class="fa fa-tag text-primary"></i> Subject:</h6>
                            <p class="font-weight-bold"><?php echo htmlspecialchars($message['subject']); ?></p>
                        </div>
                        <?php endif; ?>

                        <!-- Message Content -->
                        <div class="mb-4">
                            <h6><i class="fa fa-comment text-primary"></i> Message:</h6>
                            <div class="border rounded p-3 bg-light">
                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
                            </div>
                        </div>

                        <!-- Admin Notes -->
                        <div class="mb-4">
                            <h6><i class="fa fa-sticky-note text-primary"></i> Admin Notes:</h6>
                            <form method="POST">
                                <div class="form-group">
                                    <textarea class="form-control" name="admin_notes" rows="4" 
                                              placeholder="Add internal notes about this message..."><?php echo htmlspecialchars($message['admin_notes']); ?></textarea>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Priority Level:</label>
                                            <select class="form-control" name="priority">
                                                <option value="low" <?php echo $message['priority'] === 'low' ? 'selected' : ''; ?>>Low</option>
                                                <option value="medium" <?php echo $message['priority'] === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                                <option value="high" <?php echo $message['priority'] === 'high' ? 'selected' : ''; ?>>High</option>
                                                <option value="urgent" <?php echo $message['priority'] === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>&nbsp;</label>
                                            <button type="submit" name="update_notes" class="btn btn-info btn-block">
                                                <i class="fa fa-save"></i> Update Notes & Priority
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Panel -->
            <div class="col-lg-4">
                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="contact-message-reply.php?id=<?php echo $message['id']; ?>" class="btn btn-success btn-block mb-2">
                                <i class="fa fa-reply"></i> Reply to Message
                            </a>
                            
                            <a href="mailto:<?php echo htmlspecialchars($message['email']); ?>?subject=Re: <?php echo htmlspecialchars($message['subject']); ?>" class="btn btn-primary btn-block mb-2">
                                <i class="fa fa-envelope"></i> Send Email
                            </a>
                            
                            <?php if (!empty($message['phone'])): ?>
                            <a href="tel:<?php echo htmlspecialchars($message['phone']); ?>" class="btn btn-info btn-block mb-2">
                                <i class="fa fa-phone"></i> Call Contact
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Status Management -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="card-title">Status Management</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-group">
                                <label>Change Status:</label>
                                <select class="form-control" name="new_status">
                                    <option value="unread" <?php echo $message['status'] === 'unread' ? 'selected' : ''; ?>>Unread</option>
                                    <option value="read" <?php echo $message['status'] === 'read' ? 'selected' : ''; ?>>Read</option>
                                    <option value="replied" <?php echo $message['status'] === 'replied' ? 'selected' : ''; ?>>Replied</option>
                                    <option value="archived" <?php echo $message['status'] === 'archived' ? 'selected' : ''; ?>>Archived</option>
                                </select>
                            </div>
                            <button type="submit" name="update_status" class="btn btn-warning btn-block">
                                <i class="fa fa-sync"></i> Update Status
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Navigation -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="card-title">Navigation</h6>
                    </div>
                    <div class="card-body">
                        <a href="contact-messages.php" class="btn btn-secondary btn-block mb-2">
                            <i class="fa fa-arrow-left"></i> Back to Messages
                        </a>
                        <a href="contact-messages.php?status=unread" class="btn btn-outline-warning btn-block mb-2">
                            <i class="fa fa-envelope"></i> View Unread Messages
                        </a>
                        <a href="contacts.php" class="btn btn-outline-info btn-block">
                            <i class="fa fa-cog"></i> Contact Management
                        </a>
                    </div>
                </div>

                <!-- Message Info -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="card-title">Message Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="small">
                            <p><strong>Message ID:</strong> #<?php echo $message['id']; ?></p>
                            <p><strong>Word Count:</strong> <?php echo str_word_count($message['message']); ?> words</p>
                            <p><strong>Character Count:</strong> <?php echo strlen($message['message']); ?> characters</p>
                            <p><strong>Time Since Received:</strong> 
                                <?php
                                $time_diff = time() - strtotime($message['created_at']);
                                if ($time_diff < 3600) {
                                    echo floor($time_diff / 60) . ' minutes ago';
                                } elseif ($time_diff < 86400) {
                                    echo floor($time_diff / 3600) . ' hours ago';
                                } else {
                                    echo floor($time_diff / 86400) . ' days ago';
                                }
                                ?>
                            </p>
                        </div>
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
    // Initialize Summernote for admin notes
    $('textarea[name="admin_notes"]').summernote({
        height: 150,
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'italic', 'underline']],
            ['para', ['ul', 'ol']],
            ['view', ['codeview']]
        ]
    });
});
</script>

<?php include 'components/footer.php'; ?>

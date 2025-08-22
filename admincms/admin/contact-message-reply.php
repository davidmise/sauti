<?php
/**
 * Contact Message Reply - Send Reply to Message
 * Sauti Yetu Foundation Admin Panel
 */

// Include authentication first
require_once 'auth.php';
// Then config and DB
require_once 'config.php';
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

// Include notification handler safely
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

// Create replies table if it doesn't exist
$create_replies_table_sql = "CREATE TABLE IF NOT EXISTS contact_replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    message_id INT NOT NULL,
    reply_subject VARCHAR(255) NOT NULL,
    reply_message TEXT NOT NULL,
    reply_to_email VARCHAR(255) NOT NULL,
    reply_to_name VARCHAR(255) NOT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    admin_notes TEXT,
    FOREIGN KEY (message_id) REFERENCES contact_messages(id) ON DELETE CASCADE
)";
$conn->query($create_replies_table_sql);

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

// Get contact information for signature
$contact_info_stmt = $conn->prepare("SELECT * FROM contact_info WHERE is_active = 1 LIMIT 1");
$contact_info_stmt->execute();
$contact_info_result = $contact_info_stmt->get_result();
$contact_info = $contact_info_result->fetch_assoc();
$contact_info_stmt->close();

// Handle form submission
$success_message = '';
$error_message = '';

if ($_POST && isset($_POST['send_reply'])) {
    $reply_subject = trim($_POST['reply_subject']);
    $reply_message = trim($_POST['reply_message']);
    $reply_notes = trim($_POST['reply_notes']);
    
    // Validation
    if (empty($reply_subject)) {
        $error_message = "Reply subject is required.";
    } elseif (empty($reply_message)) {
        $error_message = "Reply message is required.";
    } else {
        // Start transaction
        $conn->autocommit(FALSE);
        
        try {
            // Store the reply
            $stmt = $conn->prepare("INSERT INTO contact_replies (message_id, reply_subject, reply_message, reply_to_email, reply_to_name, admin_notes) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssss", $message_id, $reply_subject, $reply_message, $message['email'], $message['name'], $reply_notes);
            $stmt->execute();
            $stmt->close();
            
            // Update original message status
            $stmt = $conn->prepare("UPDATE contact_messages SET status = 'replied', replied_at = NOW(), updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("i", $message_id);
            $stmt->execute();
            $stmt->close();
            
            // Commit transaction
            $conn->commit();
            $conn->autocommit(TRUE);
            
            // Create notification for reply sent
            try {
                if (function_exists('notify_reply_sent')) {
                    notify_reply_sent($message_id, $message['name'], $reply_subject);
                }
            } catch (Exception $e) {
                error_log("Error creating reply notification: " . $e->getMessage());
            }
            
            $success_message = "Reply sent successfully! The message has been marked as replied.";
            $message['status'] = 'replied';
            $message['replied_at'] = date('Y-m-d H:i:s');
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $conn->autocommit(TRUE);
            $error_message = "Error sending reply: " . $e->getMessage();
        }
    }
}

// Get previous replies for this message
$replies_stmt = $conn->prepare("SELECT * FROM contact_replies WHERE message_id = ? ORDER BY sent_at DESC");
$replies_stmt->bind_param("i", $message_id);
$replies_stmt->execute();
$replies_result = $replies_stmt->get_result();
$previous_replies = [];
while ($row = $replies_result->fetch_assoc()) {
    $previous_replies[] = $row;
}
$replies_stmt->close();

$conn->close();

// Page variables
$page_title = "Reply to Message - " . ADMIN_TITLE;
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
                    <li class="breadcrumb-item"><a href="contact-message-view.php?id=<?php echo $message_id; ?>">View Message</a></li>
                    <li class="breadcrumb-item active">Reply</li>
                </ol>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>Success!</strong> <?php echo htmlspecialchars($success_message); ?>
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
        <?php endif; ?>

        <div class="row">
            <!-- Reply Form -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Reply to Message</h4>
                        <div class="card-action">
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
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Original Message Summary -->
                        <div class="alert alert-light border-left-primary mb-4">
                            <h6><i class="fa fa-info-circle text-primary"></i> Original Message</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <p class="mb-1"><strong>From:</strong> <?php echo htmlspecialchars($message['name']); ?></p>
                                    <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($message['email']); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-1"><strong>Subject:</strong> <?php echo htmlspecialchars($message['subject']); ?></p>
                                    <p class="mb-1"><strong>Received:</strong> <?php echo date('M j, Y g:i A', strtotime($message['created_at'])); ?></p>
                                </div>
                            </div>
                            <div class="mt-3">
                                <strong>Message:</strong>
                                <div class="border rounded p-2 bg-white mt-1">
                                    <?php echo nl2br(htmlspecialchars($message['message'])); ?>
                                </div>
                            </div>
                        </div>

                        <!-- Reply Form -->
                        <form method="POST" id="replyForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>To:</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($message['name'] . ' <' . $message['email'] . '>'); ?>" readonly>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>From:</label>
                                        <input type="text" class="form-control" value="<?php echo ADMIN_TITLE; ?> <<?php echo $contact_info['email'] ?? 'admin@sautiyetu.org'; ?>>" readonly>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="reply_subject">Subject: <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="reply_subject" name="reply_subject" 
                                       value="<?php echo isset($_POST['reply_subject']) ? htmlspecialchars($_POST['reply_subject']) : 'Re: ' . htmlspecialchars($message['subject']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="reply_message">Message: <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="reply_message" name="reply_message" rows="12" required><?php
                                    if (isset($_POST['reply_message'])) {
                                        echo htmlspecialchars($_POST['reply_message']);
                                    } else {
                                        echo "Dear " . htmlspecialchars($message['name']) . ",\n\nThank you for contacting " . ADMIN_TITLE . ". We have received your message and appreciate you reaching out to us.\n\n[Your response here]\n\nBest regards,\n" . ADMIN_TITLE . " Team";
                                        if ($contact_info) {
                                            echo "\n\n---\n";
                                            echo htmlspecialchars($contact_info['organization_name'] ?? ADMIN_TITLE) . "\n";
                                            if (!empty($contact_info['phone'])) {
                                                echo "Phone: " . htmlspecialchars($contact_info['phone']) . "\n";
                                            }
                                            if (!empty($contact_info['email'])) {
                                                echo "Email: " . htmlspecialchars($contact_info['email']) . "\n";
                                            }
                                            if (!empty($contact_info['website'])) {
                                                echo "Website: " . htmlspecialchars($contact_info['website']) . "\n";
                                            }
                                        }
                                    }
                                ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="reply_notes">Admin Notes (Internal Only):</label>
                                <textarea class="form-control" id="reply_notes" name="reply_notes" rows="3" 
                                          placeholder="Internal notes about this reply (not sent to customer)..."><?php echo isset($_POST['reply_notes']) ? htmlspecialchars($_POST['reply_notes']) : ''; ?></textarea>
                            </div>

                            <div class="form-group">
                                <button type="submit" name="send_reply" class="btn btn-success btn-lg">
                                    <i class="fa fa-paper-plane"></i> Send Reply
                                </button>
                                <a href="contact-message-view.php?id=<?php echo $message_id; ?>" class="btn btn-secondary btn-lg ml-2">
                                    <i class="fa fa-times"></i> Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Quick Templates -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="card-title">Quick Templates</h6>
                    </div>
                    <div class="card-body">
                        <button type="button" class="btn btn-outline-primary btn-sm mb-2 btn-block template-btn" data-template="thank_you">
                            Thank You Response
                        </button>
                        <button type="button" class="btn btn-outline-info btn-sm mb-2 btn-block template-btn" data-template="more_info">
                            Request More Information
                        </button>
                        <button type="button" class="btn btn-outline-success btn-sm mb-2 btn-block template-btn" data-template="meeting">
                            Schedule Meeting
                        </button>
                        <button type="button" class="btn btn-outline-warning btn-sm mb-2 btn-block template-btn" data-template="follow_up">
                            Follow-up Required
                        </button>
                    </div>
                </div>

                <?php if (!empty($previous_replies)): ?>
                <!-- Previous Replies -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="card-title">Previous Replies (<?php echo count($previous_replies); ?>)</h6>
                    </div>
                    <div class="card-body">
                        <?php foreach ($previous_replies as $reply): ?>
                        <div class="border-bottom mb-3 pb-3">
                            <div class="small text-muted mb-1">
                                <?php echo date('M j, Y g:i A', strtotime($reply['sent_at'])); ?>
                            </div>
                            <div class="font-weight-bold mb-1"><?php echo htmlspecialchars($reply['reply_subject']); ?></div>
                            <div class="small"><?php echo substr(strip_tags($reply['reply_message']), 0, 100) . '...'; ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Navigation -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="card-title">Navigation</h6>
                    </div>
                    <div class="card-body">
                        <a href="contact-message-view.php?id=<?php echo $message_id; ?>" class="btn btn-info btn-block mb-2">
                            <i class="fa fa-eye"></i> View Message
                        </a>
                        <a href="contact-messages.php" class="btn btn-secondary btn-block mb-2">
                            <i class="fa fa-arrow-left"></i> Back to Messages
                        </a>
                        <a href="contact-messages.php?status=unread" class="btn btn-outline-warning btn-block">
                            <i class="fa fa-envelope"></i> Other Unread Messages
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!--**********************************
    Content body end
***********************************-->

<!-- Reply Templates (Hidden) -->
<div id="reply-templates" style="display: none;">
    <div id="template-thank_you">
Dear <?php echo htmlspecialchars($message['name']); ?>,

Thank you for contacting <?php echo ADMIN_TITLE; ?>. We appreciate your interest and support in our mission.

We have received your message and will review it carefully. If you have any immediate questions or concerns, please don't hesitate to reach out to us directly.

Thank you for your continued support!

Best regards,
<?php echo ADMIN_TITLE; ?> Team
    </div>
    
    <div id="template-more_info">
Dear <?php echo htmlspecialchars($message['name']); ?>,

Thank you for reaching out to <?php echo ADMIN_TITLE; ?>. We appreciate your inquiry.

To better assist you, could you please provide some additional information:
- [Question 1]
- [Question 2]
- [Question 3]

Once we have this information, we'll be able to provide you with a more comprehensive response.

Best regards,
<?php echo ADMIN_TITLE; ?> Team
    </div>
    
    <div id="template-meeting">
Dear <?php echo htmlspecialchars($message['name']); ?>,

Thank you for your message to <?php echo ADMIN_TITLE; ?>.

We would love to discuss this further with you. Would you be available for a brief meeting or phone call? Please let us know your preferred times and we can arrange something that works for both of us.

You can reach us at:
- Phone: <?php echo htmlspecialchars($contact_info['phone'] ?? '[Phone Number]'); ?>
- Email: <?php echo htmlspecialchars($contact_info['email'] ?? '[Email Address]'); ?>

Looking forward to connecting with you!

Best regards,
<?php echo ADMIN_TITLE; ?> Team
    </div>
    
    <div id="template-follow_up">
Dear <?php echo htmlspecialchars($message['name']); ?>,

Thank you for contacting <?php echo ADMIN_TITLE; ?>. We have received your message and are currently reviewing your inquiry.

We will follow up with you within [timeframe] with more detailed information. In the meantime, if you have any urgent questions, please don't hesitate to contact us directly.

Thank you for your patience and continued support.

Best regards,
<?php echo ADMIN_TITLE; ?> Team
    </div>
</div>

<script>
$(document).ready(function() {
    // Initialize Summernote
    $('#reply_message').summernote({
        height: 300,
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'italic', 'underline']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['insert', ['link']],
            ['view', ['codeview']]
        ]
    });
    
    // Template buttons functionality
    $('.template-btn').click(function() {
        var template = $(this).data('template');
        var templateContent = $('#template-' + template).text().trim();
        $('#reply_message').summernote('code', templateContent);
    });
    
    // Form validation
    $('#replyForm').on('submit', function(e) {
        var subject = $('#reply_subject').val().trim();
        var message = $('#reply_message').summernote('code').trim();
        
        if (!subject) {
            e.preventDefault();
            alert('Please enter a reply subject.');
            return false;
        }
        
        if (!message || message === '<p><br></p>') {
            e.preventDefault();
            alert('Please enter a reply message.');
            return false;
        }
        
        return confirm('Are you sure you want to send this reply?');
    });
});
</script>

<?php include 'components/footer.php'; ?>

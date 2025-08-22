<?php
/**
 * Contact Notifications System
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

// Create notifications table if it doesn't exist
$create_notifications_table = "CREATE TABLE IF NOT EXISTS contact_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    contact_message_id INT,
    notification_type ENUM('new_message', 'status_change', 'reply_sent') NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,
    FOREIGN KEY (contact_message_id) REFERENCES contact_messages(id) ON DELETE CASCADE,
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at)
)";
$conn->query($create_notifications_table);

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = ['success' => false];
    
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'mark_read':
                $notification_id = intval($_POST['notification_id']);
                $stmt = $conn->prepare("UPDATE contact_notifications SET is_read = 1, read_at = NOW() WHERE id = ?");
                $stmt->bind_param("i", $notification_id);
                $response['success'] = $stmt->execute();
                $stmt->close();
                break;
                
            case 'mark_all_read':
                $stmt = $conn->prepare("UPDATE contact_notifications SET is_read = 1, read_at = NOW() WHERE is_read = 0");
                $response['success'] = $stmt->execute();
                $stmt->close();
                break;
                
            case 'delete_notification':
                $notification_id = intval($_POST['notification_id']);
                $stmt = $conn->prepare("DELETE FROM contact_notifications WHERE id = ?");
                $stmt->bind_param("i", $notification_id);
                $response['success'] = $stmt->execute();
                $stmt->close();
                break;
                
            case 'get_notifications':
                $limit = intval($_POST['limit'] ?? 10);
                $stmt = $conn->prepare("SELECT cn.*, cm.subject, cm.name as sender_name 
                    FROM contact_notifications cn 
                    LEFT JOIN contact_messages cm ON cn.contact_message_id = cm.id 
                    ORDER BY cn.created_at DESC 
                    LIMIT ?");
                $stmt->bind_param("i", $limit);
                $stmt->execute();
                $result = $stmt->get_result();
                $notifications = $result->fetch_all(MYSQLI_ASSOC);
                $stmt->close();
                
                $response['success'] = true;
                $response['notifications'] = $notifications;
                break;
                
            case 'get_unread_count':
                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM contact_notifications WHERE is_read = 0");
                $stmt->execute();
                $result = $stmt->get_result();
                $count = $result->fetch_assoc()['count'];
                $stmt->close();
                
                $response['success'] = true;
                $response['count'] = intval($count);
                break;
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Get recent notifications
$notifications_query = "SELECT cn.*, cm.subject, cm.name as sender_name 
    FROM contact_notifications cn 
    LEFT JOIN contact_messages cm ON cn.contact_message_id = cm.id 
    ORDER BY cn.created_at DESC 
    LIMIT 20";
$notifications_result = $conn->query($notifications_query);
$notifications = $notifications_result->fetch_all(MYSQLI_ASSOC);

// Get unread count
$unread_query = "SELECT COUNT(*) as count FROM contact_notifications WHERE is_read = 0";
$unread_result = $conn->query($unread_query);
$unread_count = $unread_result->fetch_assoc()['count'];

// Get notification statistics
$stats_query = "SELECT 
    COUNT(*) as total_notifications,
    COUNT(CASE WHEN is_read = 0 THEN 1 END) as unread_notifications,
    COUNT(CASE WHEN notification_type = 'new_message' THEN 1 END) as new_message_notifications,
    COUNT(CASE WHEN notification_type = 'status_change' THEN 1 END) as status_change_notifications,
    COUNT(CASE WHEN notification_type = 'reply_sent' THEN 1 END) as reply_sent_notifications,
    COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END) as today_notifications
FROM contact_notifications";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

$conn->close();

// Page variables
$page_title = "Contact Notifications - " . ADMIN_TITLE;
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
                    <li class="breadcrumb-item active">Notifications</li>
                </ol>
            </div>
        </div>

        <!-- Notification Statistics -->
        <div class="row">
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="card gradient-1">
                    <div class="card-body">
                        <h3 class="card-title text-white">Total</h3>
                        <div class="d-inline-block">
                            <h2 class="text-white"><?php echo number_format($stats['total_notifications']); ?></h2>
                        </div>
                        <span class="float-right display-5 opacity-5"><i class="fa fa-bell"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="card gradient-2">
                    <div class="card-body">
                        <h3 class="card-title text-white">Unread</h3>
                        <div class="d-inline-block">
                            <h2 class="text-white"><?php echo number_format($stats['unread_notifications']); ?></h2>
                        </div>
                        <span class="float-right display-5 opacity-5"><i class="fa fa-bell-slash"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="card gradient-3">
                    <div class="card-body">
                        <h3 class="card-title text-white">Today</h3>
                        <div class="d-inline-block">
                            <h2 class="text-white"><?php echo number_format($stats['today_notifications']); ?></h2>
                        </div>
                        <span class="float-right display-5 opacity-5"><i class="fa fa-calendar"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="card gradient-4">
                    <div class="card-body">
                        <h3 class="card-title text-white">New Messages</h3>
                        <div class="d-inline-block">
                            <h2 class="text-white"><?php echo number_format($stats['new_message_notifications']); ?></h2>
                        </div>
                        <span class="float-right display-5 opacity-5"><i class="fa fa-envelope"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="card gradient-1">
                    <div class="card-body">
                        <h3 class="card-title text-white">Status Changes</h3>
                        <div class="d-inline-block">
                            <h2 class="text-white"><?php echo number_format($stats['status_change_notifications']); ?></h2>
                        </div>
                        <span class="float-right display-5 opacity-5"><i class="fa fa-exchange"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="card gradient-2">
                    <div class="card-body">
                        <h3 class="card-title text-white">Replies Sent</h3>
                        <div class="d-inline-block">
                            <h2 class="text-white"><?php echo number_format($stats['reply_sent_notifications']); ?></h2>
                        </div>
                        <span class="float-right display-5 opacity-5"><i class="fa fa-reply"></i></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notifications Actions -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Notification Actions</h4>
                    </div>
                    <div class="card-body">
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-primary" id="refreshNotifications">
                                <i class="fa fa-refresh"></i> Refresh
                            </button>
                            <button type="button" class="btn btn-success" id="markAllRead">
                                <i class="fa fa-check"></i> Mark All as Read
                            </button>
                            <button type="button" class="btn btn-info" onclick="location.href='contact-messages.php'">
                                <i class="fa fa-envelope"></i> View Messages
                            </button>
                            <button type="button" class="btn btn-warning" id="toggleAutoRefresh">
                                <i class="fa fa-clock-o"></i> Auto Refresh: <span id="autoRefreshStatus">OFF</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notifications List -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Recent Notifications</h4>
                        <div class="card-action">
                            <span class="badge badge-primary" id="unreadBadge"><?php echo $unread_count; ?> Unread</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div id="notificationsList">
                            <?php if (!empty($notifications)): ?>
                                <?php foreach ($notifications as $notification): ?>
                                <div class="notification-item <?php echo !$notification['is_read'] ? 'unread' : ''; ?>" 
                                     data-id="<?php echo $notification['id']; ?>">
                                    <div class="d-flex align-items-start">
                                        <div class="notification-icon mr-3">
                                            <?php
                                            $icon = 'bell';
                                            $color = 'primary';
                                            switch ($notification['notification_type']) {
                                                case 'new_message':
                                                    $icon = 'envelope';
                                                    $color = 'success';
                                                    break;
                                                case 'status_change':
                                                    $icon = 'exchange';
                                                    $color = 'warning';
                                                    break;
                                                case 'reply_sent':
                                                    $icon = 'reply';
                                                    $color = 'info';
                                                    break;
                                            }
                                            ?>
                                            <i class="fa fa-<?php echo $icon; ?> text-<?php echo $color; ?>"></i>
                                        </div>
                                        <div class="notification-content flex-grow-1">
                                            <h6 class="notification-title">
                                                <?php echo htmlspecialchars($notification['title']); ?>
                                                <?php if (!$notification['is_read']): ?>
                                                <span class="badge badge-primary badge-sm ml-2">NEW</span>
                                                <?php endif; ?>
                                            </h6>
                                            <p class="notification-message text-muted mb-1">
                                                <?php echo htmlspecialchars($notification['message']); ?>
                                            </p>
                                            <?php if ($notification['sender_name']): ?>
                                            <small class="text-info">
                                                <i class="fa fa-user mr-1"></i>
                                                <?php echo htmlspecialchars($notification['sender_name']); ?>
                                                <?php if ($notification['subject']): ?>
                                                - <?php echo htmlspecialchars($notification['subject']); ?>
                                                <?php endif; ?>
                                            </small>
                                            <?php endif; ?>
                                        </div>
                                        <div class="notification-meta text-right">
                                            <small class="text-muted">
                                                <?php echo time_ago($notification['created_at']); ?>
                                            </small>
                                            <div class="notification-actions mt-2">
                                                <?php if (!$notification['is_read']): ?>
                                                <button class="btn btn-sm btn-outline-primary mark-read" 
                                                        data-id="<?php echo $notification['id']; ?>">
                                                    <i class="fa fa-check"></i>
                                                </button>
                                                <?php endif; ?>
                                                <?php if ($notification['contact_message_id']): ?>
                                                <a href="contact-message-view.php?id=<?php echo $notification['contact_message_id']; ?>" 
                                                   class="btn btn-sm btn-outline-info">
                                                    <i class="fa fa-eye"></i>
                                                </a>
                                                <?php endif; ?>
                                                <button class="btn btn-sm btn-outline-danger delete-notification" 
                                                        data-id="<?php echo $notification['id']; ?>">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <hr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fa fa-bell-slash fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No notifications found</h5>
                                    <p class="text-muted">You're all caught up!</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Load More Button -->
                        <?php if (count($notifications) >= 20): ?>
                        <div class="text-center mt-3">
                            <button class="btn btn-outline-primary" id="loadMore">
                                <i class="fa fa-plus"></i> Load More Notifications
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!--**********************************
    Content body end
***********************************-->

<style>
.notification-item {
    padding: 15px;
    border-left: 4px solid transparent;
    transition: all 0.3s ease;
}

.notification-item.unread {
    background-color: #f8f9fa;
    border-left-color: #007bff;
}

.notification-item:hover {
    background-color: #f1f3f4;
}

.notification-title {
    margin-bottom: 5px;
    font-weight: 600;
}

.notification-message {
    font-size: 14px;
    line-height: 1.4;
}

.notification-actions .btn {
    margin-left: 5px;
}

.notification-icon {
    width: 40px;
    text-align: center;
    font-size: 18px;
    padding-top: 5px;
}

.auto-refresh-active {
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}
</style>

<script>
$(document).ready(function() {
    let autoRefreshInterval = null;
    let autoRefreshEnabled = false;
    
    // Mark notification as read
    $(document).on('click', '.mark-read', function() {
        const notificationId = $(this).data('id');
        const notificationItem = $(this).closest('.notification-item');
        
        $.post('', {
            action: 'mark_read',
            notification_id: notificationId
        }, function(response) {
            if (response.success) {
                notificationItem.removeClass('unread');
                $(`.mark-read[data-id="${notificationId}"]`).remove();
                updateUnreadCount();
            }
        }, 'json');
    });
    
    // Mark all notifications as read
    $('#markAllRead').click(function() {
        $.post('', {
            action: 'mark_all_read'
        }, function(response) {
            if (response.success) {
                $('.notification-item').removeClass('unread');
                $('.mark-read').remove();
                $('#unreadBadge').text('0 Unread');
                showToast('All notifications marked as read', 'success');
            }
        }, 'json');
    });
    
    // Delete notification
    $(document).on('click', '.delete-notification', function() {
        if (!confirm('Are you sure you want to delete this notification?')) {
            return;
        }
        
        const notificationId = $(this).data('id');
        const notificationItem = $(this).closest('.notification-item');
        
        $.post('', {
            action: 'delete_notification',
            notification_id: notificationId
        }, function(response) {
            if (response.success) {
                notificationItem.fadeOut(300, function() {
                    $(this).remove();
                });
                updateUnreadCount();
                showToast('Notification deleted', 'success');
            }
        }, 'json');
    });
    
    // Refresh notifications
    $('#refreshNotifications').click(function() {
        location.reload();
    });
    
    // Toggle auto refresh
    $('#toggleAutoRefresh').click(function() {
        if (autoRefreshEnabled) {
            clearInterval(autoRefreshInterval);
            autoRefreshEnabled = false;
            $('#autoRefreshStatus').text('OFF');
            $(this).removeClass('btn-success').addClass('btn-warning');
            showToast('Auto refresh disabled', 'info');
        } else {
            autoRefreshInterval = setInterval(updateUnreadCount, 30000); // Check every 30 seconds
            autoRefreshEnabled = true;
            $('#autoRefreshStatus').text('ON');
            $(this).removeClass('btn-warning').addClass('btn-success');
            showToast('Auto refresh enabled (30s intervals)', 'success');
        }
    });
    
    // Update unread count
    function updateUnreadCount() {
        $.post('', {
            action: 'get_unread_count'
        }, function(response) {
            if (response.success) {
                $('#unreadBadge').text(response.count + ' Unread');
                
                // Update header notification badge if exists
                if (typeof updateHeaderNotificationCount === 'function') {
                    updateHeaderNotificationCount(response.count);
                }
            }
        }, 'json');
    }
    
    // Show toast notification
    function showToast(message, type = 'info') {
        // Create toast element
        const toast = $(`
            <div class="toast-notification toast-${type}">
                <i class="fa fa-${type === 'success' ? 'check' : (type === 'error' ? 'times' : 'info')}"></i>
                ${message}
            </div>
        `);
        
        // Add to page
        $('body').append(toast);
        
        // Show and auto-hide
        toast.slideDown(300).delay(3000).slideUp(300, function() {
            $(this).remove();
        });
    }
    
    // Load more notifications
    let currentOffset = 20;
    $('#loadMore').click(function() {
        const button = $(this);
        button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Loading...');
        
        $.post('', {
            action: 'get_notifications',
            limit: 20,
            offset: currentOffset
        }, function(response) {
            if (response.success && response.notifications.length > 0) {
                // Add new notifications to the list
                response.notifications.forEach(function(notification) {
                    // Create notification HTML (simplified version)
                    const notificationHtml = createNotificationHtml(notification);
                    $('#notificationsList').append(notificationHtml + '<hr>');
                });
                
                currentOffset += 20;
                
                if (response.notifications.length < 20) {
                    button.hide(); // No more notifications to load
                }
            } else {
                button.hide();
                showToast('No more notifications to load', 'info');
            }
            
            button.prop('disabled', false).html('<i class="fa fa-plus"></i> Load More Notifications');
        }, 'json');
    });
    
    // Helper function to create notification HTML
    function createNotificationHtml(notification) {
        // This is a simplified version - in production, you'd want to replicate the full HTML structure
        return `
            <div class="notification-item ${!notification.is_read ? 'unread' : ''}" data-id="${notification.id}">
                <div class="d-flex align-items-start">
                    <div class="notification-content flex-grow-1">
                        <h6 class="notification-title">
                            ${notification.title}
                            ${!notification.is_read ? '<span class="badge badge-primary badge-sm ml-2">NEW</span>' : ''}
                        </h6>
                        <p class="notification-message text-muted mb-1">${notification.message}</p>
                    </div>
                    <div class="notification-meta text-right">
                        <small class="text-muted">${formatTimeAgo(notification.created_at)}</small>
                        <div class="notification-actions mt-2">
                            ${!notification.is_read ? `<button class="btn btn-sm btn-outline-primary mark-read" data-id="${notification.id}"><i class="fa fa-check"></i></button>` : ''}
                            <button class="btn btn-sm btn-outline-danger delete-notification" data-id="${notification.id}"><i class="fa fa-trash"></i></button>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }
    
    // Format time ago (basic implementation)
    function formatTimeAgo(timestamp) {
        const now = new Date();
        const time = new Date(timestamp);
        const diff = now - time;
        const minutes = Math.floor(diff / 60000);
        
        if (minutes < 1) return 'Just now';
        if (minutes < 60) return `${minutes}m ago`;
        
        const hours = Math.floor(minutes / 60);
        if (hours < 24) return `${hours}h ago`;
        
        const days = Math.floor(hours / 24);
        if (days < 7) return `${days}d ago`;
        
        return time.toLocaleDateString();
    }
});
</script>

<style>
.toast-notification {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 15px 20px;
    border-radius: 5px;
    color: white;
    font-weight: 500;
    z-index: 9999;
    display: none;
    min-width: 250px;
}

.toast-success { background-color: #28a745; }
.toast-error { background-color: #dc3545; }
.toast-info { background-color: #17a2b8; }
.toast-warning { background-color: #ffc107; color: #212529; }
</style>

<?php include 'components/footer.php'; ?>

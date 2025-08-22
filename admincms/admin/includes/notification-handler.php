<?php
/**
 * Contact Notification Handler
 * Functions to create and manage contact notifications
 */

// Only include database config if not already included
if (!function_exists('get_db_connection')) {
    require_once dirname(dirname(__DIR__)) . '/app/database/config.php';
}

/**
 * Create a new contact notification
 */
function create_contact_notification($contact_message_id, $type, $title, $message) {
    try {
        $conn = get_db_connection();
        
        // Create notifications table if it doesn't exist
        $create_table_sql = "CREATE TABLE IF NOT EXISTS contact_notifications (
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
        $conn->query($create_table_sql);
        
        // Insert notification
        $stmt = $conn->prepare("INSERT INTO contact_notifications (contact_message_id, notification_type, title, message) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $contact_message_id, $type, $title, $message);
        $success = $stmt->execute();
        $stmt->close();
        $conn->close();
        
        return $success;
        
    } catch (Exception $e) {
        error_log("Error creating contact notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Create notification for new contact message
 */
function notify_new_contact_message($contact_message_id, $sender_name, $subject) {
    $title = "New contact message received";
    $message = "New message from " . $sender_name . (!empty($subject) ? " - " . $subject : "");
    
    return create_contact_notification($contact_message_id, 'new_message', $title, $message);
}

/**
 * Create notification for contact message status change
 */
function notify_contact_status_change($contact_message_id, $sender_name, $old_status, $new_status) {
    $title = "Contact message status updated";
    $message = "Message from " . $sender_name . " changed from " . ucfirst($old_status) . " to " . ucfirst($new_status);
    
    return create_contact_notification($contact_message_id, 'status_change', $title, $message);
}

/**
 * Create notification for sent reply
 */
function notify_reply_sent($contact_message_id, $sender_name, $reply_subject) {
    $title = "Reply sent successfully";
    $message = "Reply sent to " . $sender_name . (!empty($reply_subject) ? " - " . $reply_subject : "");
    
    return create_contact_notification($contact_message_id, 'reply_sent', $title, $message);
}

/**
 * Get unread notifications count
 */
function get_unread_notifications_count() {
    try {
        $conn = get_db_connection();
        
        $result = $conn->query("SELECT COUNT(*) as count FROM contact_notifications WHERE is_read = 0");
        $count = 0;
        
        if ($result) {
            $row = $result->fetch_assoc();
            $count = (int)$row['count'];
        }
        
        $conn->close();
        return $count;
        
    } catch (Exception $e) {
        error_log("Error getting unread notifications count: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get recent notifications for header display
 */
function get_recent_notifications($limit = 5) {
    try {
        $conn = get_db_connection();
        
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
        $conn->close();
        
        return $notifications;
        
    } catch (Exception $e) {
        error_log("Error getting recent notifications: " . $e->getMessage());
        return [];
    }
}

/**
 * Mark notification as read
 */
function mark_notification_read($notification_id) {
    try {
        $conn = get_db_connection();
        
        $stmt = $conn->prepare("UPDATE contact_notifications SET is_read = 1, read_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $notification_id);
        $success = $stmt->execute();
        $stmt->close();
        $conn->close();
        
        return $success;
        
    } catch (Exception $e) {
        error_log("Error marking notification as read: " . $e->getMessage());
        return false;
    }
}

/**
 * Delete old notifications (older than specified days)
 */
function cleanup_old_notifications($days = 30) {
    try {
        $conn = get_db_connection();
        
        $stmt = $conn->prepare("DELETE FROM contact_notifications WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)");
        $stmt->bind_param("i", $days);
        $success = $stmt->execute();
        $affected_rows = $stmt->affected_rows;
        $stmt->close();
        $conn->close();
        
        error_log("Cleaned up $affected_rows old notifications");
        return $success;
        
    } catch (Exception $e) {
        error_log("Error cleaning up old notifications: " . $e->getMessage());
        return false;
    }
}
?>

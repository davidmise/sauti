<?php
session_start();

echo "=== LOGIN TEST ===\n";

// Include database and auth
require_once '../app/database/config.php';
require_once 'auth.php';

// Try to log in programmatically
try {
    $conn = get_db_connection();
    
    // Check if admin user exists
    $result = $conn->query("SELECT * FROM admin_users WHERE username = 'admin' AND is_active = 1");
    
    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        echo "Admin user found: {$user['username']}\n";
        
        // Verify password
        if (password_verify('admin123', $user['password_hash'])) {
            echo "Password is correct\n";
            
            // Set session variables
            $_SESSION['admin_user_id'] = $user['id'];
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_email'] = $user['email'];
            $_SESSION['admin_full_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['admin_logged_in_at'] = time();
            
            echo "Session set successfully\n";
            echo "User ID: " . $_SESSION['admin_user_id'] . "\n";
            
            // Test authentication
            if (is_admin_authenticated()) {
                echo "Authentication test: PASSED\n";
                echo "You can now access: <a href='index.php'>Dashboard</a>\n";
            } else {
                echo "Authentication test: FAILED\n";
            }
        } else {
            echo "Password verification failed\n";
        }
    } else {
        echo "Admin user not found or inactive\n";
    }
    
    $conn->close();
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

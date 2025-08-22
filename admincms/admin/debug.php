<?php
// Debug script to check admin access
echo "=== ADMIN DEBUG ===\n";

// Check if auth.php exists
if (file_exists('auth.php')) {
    echo "auth.php exists\n";
    try {
        require_once 'auth.php';
        echo "auth.php loaded successfully\n";
        
        // Check authentication
        if (function_exists('is_admin_authenticated')) {
            $is_auth = is_admin_authenticated();
            echo "is_admin_authenticated(): " . ($is_auth ? 'TRUE' : 'FALSE') . "\n";
            
            if (!$is_auth) {
                echo "User is NOT authenticated\n";
                echo "Session data: " . print_r($_SESSION, true) . "\n";
            } else {
                echo "User is authenticated\n";
                $user = get_current_admin_user();
                echo "User data: " . print_r($user, true) . "\n";
            }
        } else {
            echo "is_admin_authenticated function not found\n";
        }
    } catch (Exception $e) {
        echo "Error loading auth.php: " . $e->getMessage() . "\n";
    }
} else {
    echo "auth.php not found\n";
}

// Check if database config exists
if (file_exists('../app/database/config.php')) {
    echo "Database config exists\n";
    try {
        require_once '../app/database/config.php';
        $conn = get_db_connection();
        echo "Database connection successful\n";
        $conn->close();
    } catch (Exception $e) {
        echo "Database error: " . $e->getMessage() . "\n";
    }
} else {
    echo "Database config not found\n";
}

// Check if index.php exists
if (file_exists('index.php')) {
    echo "index.php exists\n";
} else {
    echo "index.php not found\n";
}
?>

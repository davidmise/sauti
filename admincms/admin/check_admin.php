<?php
require_once '../app/database/config.php';

try {
    $conn = get_db_connection();
    
    echo "=== ADMIN USERS CHECK ===\n";
    $result = $conn->query("SELECT * FROM admin_users");
    if ($result && $result->num_rows > 0) {
        echo "Admin users found:\n";
        while ($row = $result->fetch_assoc()) {
            echo "- ID: {$row['id']}, Username: {$row['username']}, Email: {$row['email']}, Status: " . ($row['is_active'] ? 'Active' : 'Inactive') . "\n";
        }
    } else {
        echo "No admin users found in database!\n";
        
        // Create a default admin user
        echo "Creating default admin user...\n";
        $default_password = password_hash('admin123', PASSWORD_DEFAULT);
        $username = 'admin';
        $email = 'admin@sautiyetu.org';
        $first_name = 'Admin';
        $last_name = 'User';
        
        $stmt = $conn->prepare("INSERT INTO admin_users (username, email, password_hash, first_name, last_name, is_active, created_at) VALUES (?, ?, ?, ?, ?, 1, NOW())");
        $stmt->bind_param("sssss", $username, $email, $default_password, $first_name, $last_name);
        
        if ($stmt->execute()) {
            echo "Default admin user created successfully!\n";
            echo "Username: admin\n";
            echo "Password: admin123\n";
            echo "Please change this password after first login!\n";
        } else {
            echo "Error creating admin user: " . $stmt->error . "\n";
        }
    }
    
    $conn->close();
} catch (Exception $e) {
    echo "Database error: " . $e->getMessage() . "\n";
}
?>

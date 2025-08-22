<?php
/**
 * Download Backup File
 * Sauti Yetu Foundation Admin Panel
 */

// Include authentication
require_once 'auth.php';
require_admin_auth();

// Check permissions
if (!has_permission('backup.download')) { 
    require_permission('backup.download'); 
}

// Include database config
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

$backup_id = $_GET['id'] ?? 0;

if (!$backup_id) {
    die('Invalid backup ID');
}

// Get database connection
$conn = get_db_connection();
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Get backup info
$stmt = $conn->prepare("SELECT backup_file FROM backup_logs WHERE id = ?");
$stmt->bind_param("i", $backup_id);
$stmt->execute();
$result = $stmt->get_result();

if ($backup = $result->fetch_assoc()) {
    $backup_file = $backup['backup_file'];
    $backup_dir = dirname(dirname(__DIR__)) . '/backups';
    $file_path = $backup_dir . '/' . $backup_file;

    if (file_exists($file_path)) {
        // Set headers for file download
        header('Content-Description: File Transfer');
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . basename($backup_file) . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($file_path));

        // Clear output buffer
        if (ob_get_level()) ob_end_clean();
        flush();

        // Read and output file
        readfile($file_path);
        exit;
    } else {
        die('Backup file not found');
    }
} else {
    die('Backup not found in database');
}

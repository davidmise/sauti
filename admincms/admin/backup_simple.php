<?php
/**
 * Simplified Backup System - Sauti Yetu Foundation Admin Panel
 */

// Include authentication
require_once 'auth.php';
require_admin_auth();

// Check permissions
if (!has_permission('backup.view')) { 
    require_permission('backup.view'); 
}

// Set page variables
$page_title = "Database Backup - Sauti Yetu Foundation Admin";

// Include database config
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

$conn = get_db_connection();
$message = '';
$error = '';

// Create backups directory if it doesn't exist
$backups_dir = dirname(dirname(__DIR__)) . '/backups';
if (!is_dir($backups_dir)) {
    mkdir($backups_dir, 0755, true);
}

// Simple backup function
function createSimpleBackup($conn, $backup_file_path) {
    $backup_content = "-- Sauti Yetu Foundation Database Backup\n";
    $backup_content .= "-- Generated on: " . date('Y-m-d H:i:s') . "\n\n";
    
    // Get all tables
    $tables_result = $conn->query("SHOW TABLES");
    $tables = [];
    
    while ($row = $tables_result->fetch_row()) {
        $tables[] = $row[0];
    }
    
    foreach ($tables as $table) {
        $backup_content .= "\n-- Table: $table\n";
        $backup_content .= "DROP TABLE IF EXISTS `$table`;\n";
        
        // Get table structure
        $create_result = $conn->query("SHOW CREATE TABLE `$table`");
        $create_row = $create_result->fetch_row();
        $backup_content .= $create_row[1] . ";\n\n";
        
        // Get table data
        $data_result = $conn->query("SELECT * FROM `$table`");
        if ($data_result->num_rows > 0) {
            $backup_content .= "INSERT INTO `$table` VALUES ";
            $values = [];
            while ($row = $data_result->fetch_row()) {
                $escaped_row = array_map(function($value) use ($conn) {
                    return $value === null ? 'NULL' : "'" . $conn->real_escape_string($value) . "'";
                }, $row);
                $values[] = "(" . implode(", ", $escaped_row) . ")";
            }
            $backup_content .= implode(",\n", $values) . ";\n\n";
        }
    }
    
    return file_put_contents($backup_file_path, $backup_content) !== false;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && has_permission('settings.edit')) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create_backup') {
        $backup_file = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
        $backup_file_path = $backups_dir . '/' . $backup_file;
        
        try {
            if (createSimpleBackup($conn, $backup_file_path)) {
                $file_size = filesize($backup_file_path);
                $message = "Database backup created successfully! File: $backup_file (" . number_format($file_size / 1024, 2) . " KB)";
            } else {
                $error = "Failed to create backup file.";
            }
        } catch (Exception $e) {
            $error = "Backup failed: " . $e->getMessage();
        }
    }
    
    if ($action === 'delete_backup') {
        $backup_file = $_POST['backup_file'] ?? '';
        $backup_file_path = $backups_dir . '/' . basename($backup_file);
        
        if (file_exists($backup_file_path)) {
            if (unlink($backup_file_path)) {
                $message = "Backup file deleted successfully: $backup_file";
            } else {
                $error = "Failed to delete backup file: $backup_file";
            }
        } else {
            $error = "Backup file not found: $backup_file";
        }
    }
}

// Get existing backups
$backup_files = [];
if (is_dir($backups_dir)) {
    $files = glob($backups_dir . '/*.sql');
    foreach ($files as $file) {
        $filename = basename($file);
        $backup_files[] = [
            'name' => $filename,
            'size' => filesize($file),
            'date' => filemtime($file)
        ];
    }
    // Sort by date descending
    usort($backup_files, function($a, $b) {
        return $b['date'] - $a['date'];
    });
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">Sauti Yetu Admin</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Dashboard</a>
                <a class="nav-link" href="settings_simple.php">Settings</a>
                <a class="nav-link" href="users_simple.php">Users</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <h2>Database Backup System</h2>
                <p class="text-muted">Create and manage database backups</p>

                <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <strong>Success!</strong> <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <strong>Error!</strong> <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Create Backup -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Create New Backup</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <p>Create an immediate backup of your entire database.</p>
                                <ul class="list-unstyled">
                                    <li><i class="fa fa-check text-success"></i> Complete database structure</li>
                                    <li><i class="fa fa-check text-success"></i> All table data</li>
                                    <li><i class="fa fa-check text-success"></i> User accounts and permissions</li>
                                    <li><i class="fa fa-check text-success"></i> Settings and configurations</li>
                                </ul>
                            </div>
                            <div class="col-md-4 text-center">
                                <?php if (has_permission('settings.edit')): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="create_backup">
                                        <button type="submit" class="btn btn-primary btn-lg" onclick="return confirm('Create database backup now?')">
                                            <i class="fa fa-download"></i> Create Backup
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <div class="alert alert-info">
                                        <i class="fa fa-info-circle"></i> You don't have permission to create backups.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Existing Backups -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Existing Backups</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($backup_files)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Backup File</th>
                                        <th>Size</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($backup_files as $backup): ?>
                                    <tr>
                                        <td>
                                            <i class="fa fa-file-text text-primary"></i>
                                            <?php echo htmlspecialchars($backup['name']); ?>
                                        </td>
                                        <td><?php echo number_format($backup['size'] / 1024, 2) . ' KB'; ?></td>
                                        <td><?php echo date('M j, Y g:i A', $backup['date']); ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="../../backups/<?php echo urlencode($backup['name']); ?>" 
                                                   class="btn btn-primary" download title="Download">
                                                    <i class="fa fa-download"></i>
                                                </a>
                                                <?php if (has_permission('settings.edit')): ?>
                                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this backup file?')">
                                                    <input type="hidden" name="action" value="delete_backup">
                                                    <input type="hidden" name="backup_file" value="<?php echo htmlspecialchars($backup['name']); ?>">
                                                    <button type="submit" class="btn btn-danger" title="Delete">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fa fa-database fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No backups found</h5>
                            <p class="text-muted">Create your first backup to get started.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

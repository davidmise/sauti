<?php
/**
 * Database Backup Management System
 * Sauti Yetu Foundation Admin Panel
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
$description = "Manage database backups and restore points";

// Include database config
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

$message = '';
$error = '';

// Get database connection
$conn = get_db_connection();
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create_backup' && has_permission('backup.create')) {
        $backup_name = $_POST['backup_name'] ?? '';
        $description = $_POST['description'] ?? '';
        
        if (empty($backup_name)) {
            $backup_name = 'backup_' . date('Y-m-d_H-i-s');
        }
        
        // Create backup directory if it doesn't exist
        $backup_dir = dirname(dirname(__DIR__)) . '/backups';
        if (!file_exists($backup_dir)) {
            mkdir($backup_dir, 0755, true);
        }
        
        $backup_file = $backup_dir . '/' . $backup_name . '.sql';
        
        // Get database credentials
        $host = DB_HOST;
        $username = DB_USER;
        $password = DB_PASS;
        $database = DB_NAME;
        
        // Create backup command - use full path for mysqldump in Laragon
        $mysqldump_path = 'C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqldump.exe';
        if (!file_exists($mysqldump_path)) {
            // Fallback to system PATH
            $mysqldump_path = 'mysqldump';
        }
        
        $command = "\"{$mysqldump_path}\" --host=\"{$host}\" --user=\"{$username}\" --password=\"{$password}\" --single-transaction --routines --triggers \"{$database}\" > \"{$backup_file}\" 2>&1";
        
        // Execute backup
        $output = [];
        $return_code = 0;
        exec($command, $output, $return_code);
        
        if ($return_code === 0 && file_exists($backup_file) && filesize($backup_file) > 0) {
            $file_size = filesize($backup_file);
            $backup_filename = basename($backup_file);

            // Log backup in database using existing schema (backup_logs)
            // backup_logs columns: backup_type, backup_file, file_size, backup_status, error_message, created_by, created_at, completed_at
            $stmt = $conn->prepare("INSERT INTO backup_logs (backup_type, backup_file, file_size, backup_status, error_message, created_by, created_at, completed_at) VALUES ('manual', ?, ?, 'success', ?, ?, NOW(), NOW())");
            $created_by = $_SESSION['admin_user']['id'] ?? 1;
            $stmt->bind_param("sisi", $backup_filename, $file_size, $description, $created_by);

            if ($stmt->execute()) {
                $message = "Backup created successfully: {$backup_filename}";
            } else {
                $error = "Backup created but failed to log in database: " . $stmt->error;
            }
            $stmt->close();
        } else {
            // Detailed error reporting
            $error_details = [];
            $error_details[] = "Return code: $return_code";
            $error_details[] = "File exists: " . (file_exists($backup_file) ? 'Yes' : 'No');
            if (file_exists($backup_file)) {
                $error_details[] = "File size: " . filesize($backup_file) . " bytes";
            }
            $error_details[] = "Command: $command";
            $error_details[] = "Output: " . implode("\n", $output);
            
            $error = "Failed to create backup. Details:\n" . implode("\n", $error_details);
            
            // Log failed backup attempt
            $stmt = $conn->prepare("INSERT INTO backup_logs (backup_type, backup_file, file_size, backup_status, error_message, created_by, created_at, completed_at) VALUES ('manual', ?, 0, 'failed', ?, ?, NOW(), NOW())");
            $created_by = $_SESSION['admin_user']['id'] ?? 1;
            $error_summary = "Backup failed with return code $return_code. " . implode(" ", $output);
            $stmt->bind_param("ssi", $backup_name, $error_summary, $created_by);
            $stmt->execute();
            $stmt->close();
        }
    }
    
    elseif ($action === 'delete_backup' && has_permission('backup.delete')) {
        $backup_id = $_POST['backup_id'] ?? 0;
        
        // Get backup info (backup_file stores filename)
        $stmt = $conn->prepare("SELECT backup_file FROM backup_logs WHERE id = ?");
        $stmt->bind_param("i", $backup_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($backup = $result->fetch_assoc()) {
            // Delete physical file from backups directory
            $backup_dir = dirname(dirname(__DIR__)) . '/backups';
            $full_path = $backup_dir . '/' . $backup['backup_file'];
            if (file_exists($full_path)) {
                unlink($full_path);
            }
            
            // Delete from database
            $delete_stmt = $conn->prepare("DELETE FROM backup_logs WHERE id = ?");
            $delete_stmt->bind_param("i", $backup_id);
            
            if ($delete_stmt->execute()) {
                $message = "Backup deleted successfully.";
            } else {
                $error = "Failed to delete backup from database.";
            }
            $delete_stmt->close();
        }
        $stmt->close();
    }
    
    elseif ($action === 'update_auto_backup' && has_permission('backup.settings')) {
        $auto_backup_enabled = isset($_POST['auto_backup_enabled']) ? 1 : 0;
        $backup_frequency = $_POST['backup_frequency'] ?? 'daily';
        $max_backups = (int)($_POST['max_backups'] ?? 10);

        // Use the actual schema of auto_backup_settings (single-row config)
        // Columns: is_enabled, backup_frequency, backup_time, max_backups_keep, last_backup_at, next_backup_at
        $check = $conn->query("SELECT id FROM auto_backup_settings LIMIT 1");
        if ($check && $check->num_rows > 0) {
            $update = $conn->prepare("UPDATE auto_backup_settings SET is_enabled = ?, backup_frequency = ?, max_backups_keep = ?, updated_at = NOW() WHERE id = 1");
            $update->bind_param("isi", $auto_backup_enabled, $backup_frequency, $max_backups);
            $update->execute();
            $update->close();
        } else {
            $insert = $conn->prepare("INSERT INTO auto_backup_settings (is_enabled, backup_frequency, max_backups_keep, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
            $insert->bind_param("isi", $auto_backup_enabled, $backup_frequency, $max_backups);
            $insert->execute();
            $insert->close();
        }

        $message = "Auto backup settings updated successfully.";
    }
}

// Get backup history
$backup_query = "SELECT bl.*, au.username as created_by_name 
                 FROM backup_logs bl 
                 LEFT JOIN admin_users au ON bl.created_by = au.id 
                 ORDER BY bl.created_at DESC";
$backup_result = $conn->query($backup_query);

// Get auto backup settings
$auto_backup_settings = [];
$settings_query = "SELECT is_enabled, backup_frequency, max_backups_keep FROM auto_backup_settings WHERE id = 1";
$settings_result = $conn->query($settings_query);
if ($row = $settings_result->fetch_assoc()) {
    $auto_backup_settings['auto_backup_enabled'] = (int)$row['is_enabled'];
    $auto_backup_settings['backup_frequency'] = $row['backup_frequency'];
    $auto_backup_settings['max_backups'] = (int)$row['max_backups_keep'];
}

// Include admin head component
include_once 'components/head.php';
?>

    <?php include_once 'components/header.php'; ?>
    <?php include_once 'components/sidebar.php'; ?>

    <!--**********************************
        Content body start
    ***********************************-->
    <div class="content-body">
        <div class="container-fluid mt-3">
            <!-- Page Header -->
            <div class="row page-titles mx-0">
                <div class="col-sm-6 p-md-0">
                    <div class="welcome-text">
                        <h4>Database Backup</h4>
                        <p class="mb-0">Manage database backups and restore points</p>
                    </div>
                </div>
                <div class="col-sm-6 p-md-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">Backup</a></li>
                    </ol>
                </div>
            </div>

            <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <strong>Success!</strong> <?php echo htmlspecialchars($message); ?>
                <button type="button" class="close" data-dismiss="alert">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Error!</strong> <?php echo htmlspecialchars($error); ?>
                <button type="button" class="close" data-dismiss="alert">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <?php endif; ?>

            <div class="row">
                <!-- Create Backup -->
                <div class="col-lg-4 col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Create New Backup</h4>
                        </div>
                        <div class="card-body">
                            <?php if (has_permission('backup.create')): ?>
                            <form method="POST" id="createBackupForm">
                                <input type="hidden" name="action" value="create_backup">
                                
                                <div class="form-group">
                                    <label>Backup Name (optional)</label>
                                    <input type="text" class="form-control" name="backup_name" placeholder="Auto-generated if empty">
                                </div>
                                
                                <div class="form-group">
                                    <label>Description</label>
                                    <textarea class="form-control" name="description" rows="3" placeholder="Optional description"></textarea>
                                </div>
                                
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fa fa-database"></i> Create Backup
                                </button>
                            </form>
                            <?php else: ?>
                            <p class="text-muted">You don't have permission to create backups.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Auto Backup Settings -->
                <div class="col-lg-8 col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Auto Backup Settings</h4>
                        </div>
                        <div class="card-body">
                            <?php if (has_permission('backup.settings')): ?>
                            <form method="POST">
                                <input type="hidden" name="action" value="update_auto_backup">
                                
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <div class="form-check form-switch">
                                                <input 
                                                    class="form-check-input" 
                                                    type="checkbox" 
                                                    name="auto_backup_enabled"
                                                    <?php echo ($auto_backup_settings['auto_backup_enabled'] ?? 0) ? 'checked' : ''; ?>
                                                >
                                                <label class="form-check-label">Enable Auto Backup</label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Backup Frequency</label>
                                            <select class="form-control" name="backup_frequency">
                                                <option value="daily" <?php echo ($auto_backup_settings['backup_frequency'] ?? '') === 'daily' ? 'selected' : ''; ?>>Daily</option>
                                                <option value="weekly" <?php echo ($auto_backup_settings['backup_frequency'] ?? '') === 'weekly' ? 'selected' : ''; ?>>Weekly</option>
                                                <option value="monthly" <?php echo ($auto_backup_settings['backup_frequency'] ?? '') === 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Max Backups to Keep</label>
                                            <input type="number" class="form-control" name="max_backups" min="1" max="50" value="<?php echo $auto_backup_settings['max_backups'] ?? 10; ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-success">
                                    <i class="fa fa-cog"></i> Update Settings
                                </button>
                            </form>
                            <?php else: ?>
                            <p class="text-muted">You don't have permission to modify backup settings.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Backup History -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Backup History</h4>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="backupTable" class="table table-striped table-responsive-sm">
                                    <thead>
                                        <tr>
                                            <th>Backup Name</th>
                                            <th>Description</th>
                                            <th>File Size</th>
                                            <th>Status</th>
                                            <th>Created By</th>
                                            <th>Created Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($backup = $backup_result->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($backup['backup_file'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($backup['error_message'] ?? 'No description'); ?></td>
                                            <td><?php echo formatBytes($backup['file_size'] ?? 0); ?></td>
                                            <td>
                                                <?php if (($backup['backup_status'] ?? '') === 'success'): ?>
                                                <span class="badge badge-success">Completed</span>
                                                <?php else: ?>
                                                <span class="badge badge-danger">Failed</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($backup['created_by_name'] ?? 'System'); ?></td>
                                            <td><?php echo htmlspecialchars((isset($backup['created_at']) ? date('Y-m-d H:i:s', strtotime($backup['created_at'])) : '')); ?></td>
                                            <td>
                                                <div class="d-flex">
                                                    <?php
                                                        $backup_dir = dirname(dirname(__DIR__)) . '/backups';
                                                        $full_path = isset($backup['backup_file']) ? $backup_dir . '/' . $backup['backup_file'] : null;
                                                    ?>
                                                    <?php if ($full_path && file_exists($full_path) && has_permission('backup.download')): ?>
                                                    <a href="download_backup.php?id=<?php echo $backup['id']; ?>" class="btn btn-primary shadow btn-xs sharp mr-1">
                                                        <i class="fa fa-download"></i>
                                                    </a>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (has_permission('backup.delete')): ?>
                                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this backup?');">
                                                        <input type="hidden" name="action" value="delete_backup">
                                                        <input type="hidden" name="backup_id" value="<?php echo $backup['id']; ?>">
                                                        <button type="submit" class="btn btn-danger shadow btn-xs sharp">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include_once 'components/footer.php'; ?>

    <!-- DataTables CSS and JS -->
    <link rel="stylesheet" type="text/css" href="<?php echo get_admin_plugin_url('datatables', 'css/jquery.dataTables.min.css'); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo get_admin_plugin_url('datatables.net-bs4', 'css/dataTables.bootstrap4.min.css'); ?>">
    <script src="<?php echo get_admin_plugin_url('datatables', 'jquery.dataTables.min.js'); ?>"></script>
    <script src="<?php echo get_admin_plugin_url('datatables.net-bs4', 'js/dataTables.bootstrap4.min.js'); ?>"></script>

    <script>
    $(document).ready(function() {
        // Debug information  
        console.log('Admin assets loaded:');
        console.log('- jQuery:', typeof $ !== 'undefined' ? $.fn.jquery : 'Not loaded');
        console.log('- DataTables:', typeof $.fn.dataTable !== 'undefined' ? 'Available' : 'Not available');
        console.log('- Main wrapper visible:', $('#main-wrapper').is(':visible'));
        
        // Initialize DataTable
        $('#backupTable').DataTable({
            "order": [[ 5, "desc" ]], // Sort by created date
            "pageLength": 10,
            "responsive": true
        });
        
        // Form submission with loading state
        $('#createBackupForm').on('submit', function(e) {
            $(this).find('button[type="submit"]').html('<i class="fa fa-spinner fa-spin"></i> Creating Backup...').prop('disabled', true);
        });
    });
    </script>

<?php 
// Helper function for formatting file sizes
function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}
?>
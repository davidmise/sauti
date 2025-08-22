<?php
/**
 * Simplified Settings Page - Sauti Yetu Foundation Admin Panel
 * This is a minimal version for testing and debugging
 */

// Include authentication first
require_once 'auth.php';
require_admin_auth();

// Check permissions
if (!has_permission('settings.view')) { 
    require_permission('settings.view'); 
}

// Set page variables
$page_title = "System Settings - Sauti Yetu Foundation Admin";
$description = "Manage system settings and configuration";
$additional_css = ['assets/css/emergency-fix.css'];
$additional_js = [];

// Include database config
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

$message = '';
$error = '';

// Get database connection
$conn = get_db_connection();
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Simple table check
$table_exists = $conn->query("SHOW TABLES LIKE 'site_settings'")->num_rows > 0;
if (!$table_exists) {
    $create_settings_table = "CREATE TABLE IF NOT EXISTS site_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(255) NOT NULL UNIQUE,
        setting_value TEXT,
        setting_type VARCHAR(50) DEFAULT 'text',
        category VARCHAR(100) DEFAULT 'general',
        display_name VARCHAR(255) NOT NULL,
        description TEXT,
        is_required BOOLEAN DEFAULT FALSE,
        sort_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->query($create_settings_table);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && has_permission('settings.edit')) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_settings') {
        $updated_count = 0;
        foreach ($_POST as $key => $value) {
            if (strpos($key, 'setting_') === 0) {
                $setting_key = substr($key, 8);
                $update_stmt = $conn->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = ?");
                if ($update_stmt) {
                    $update_stmt->bind_param("ss", $value, $setting_key);
                    if ($update_stmt->execute()) {
                        $updated_count++;
                    }
                    $update_stmt->close();
                }
            }
        }
        $message = "Successfully updated {$updated_count} settings.";
    }
}

// Get settings
$settings_query = "SELECT * FROM site_settings ORDER BY category, sort_order, display_name";
$settings_result = $conn->query($settings_query);
$settings_by_category = [];

if ($settings_result) {
    while ($setting = $settings_result->fetch_assoc()) {
        $settings_by_category[$setting['category']][] = $setting;
    }
}

// Include minimal head component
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
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <h2>System Settings</h2>
                <p class="text-muted">Manage your website settings</p>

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

                <div class="card">
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_settings">

                            <?php if (!empty($settings_by_category)): ?>
                                <?php foreach ($settings_by_category as $category => $category_settings): ?>
                                    <h5 class="mt-4 mb-3"><?php echo ucfirst($category); ?> Settings</h5>
                                    
                                    <?php foreach ($category_settings as $setting): ?>
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <?php echo htmlspecialchars($setting['display_name']); ?>
                                            <?php if ($setting['is_required']): ?>
                                                <span class="text-danger">*</span>
                                            <?php endif; ?>
                                        </label>
                                        
                                        <?php if ($setting['setting_type'] === 'textarea'): ?>
                                            <textarea class="form-control" 
                                                      name="setting_<?php echo $setting['setting_key']; ?>"
                                                      rows="3"
                                                      <?php echo $setting['is_required'] ? 'required' : ''; ?>><?php echo htmlspecialchars($setting['setting_value']); ?></textarea>
                                        
                                        <?php elseif ($setting['setting_type'] === 'boolean'): ?>
                                            <div class="form-check">
                                                <input class="form-check-input" 
                                                       type="checkbox" 
                                                       name="setting_<?php echo $setting['setting_key']; ?>"
                                                       value="true"
                                                       <?php echo ($setting['setting_value'] === 'true' || $setting['setting_value'] === '1') ? 'checked' : ''; ?>>
                                                <label class="form-check-label">Enable this feature</label>
                                            </div>
                                        
                                        <?php else: ?>
                                            <input type="<?php echo $setting['setting_type']; ?>" 
                                                   class="form-control" 
                                                   name="setting_<?php echo $setting['setting_key']; ?>"
                                                   value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                                   <?php echo $setting['is_required'] ? 'required' : ''; ?>>
                                        <?php endif; ?>
                                        
                                        <?php if ($setting['description']): ?>
                                            <div class="form-text"><?php echo htmlspecialchars($setting['description']); ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>

                                <?php if (has_permission('settings.edit')): ?>
                                <div class="mt-4">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa fa-save"></i> Save Settings
                                    </button>
                                    <button type="button" class="btn btn-secondary ms-2" onclick="location.reload()">
                                        <i class="fa fa-undo"></i> Reset
                                    </button>
                                </div>
                                <?php else: ?>
                                <div class="alert alert-info mt-4">
                                    <i class="fa fa-info-circle"></i> You have read-only access to settings.
                                </div>
                                <?php endif; ?>

                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="fa fa-cog fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No settings found</h5>
                                    <p class="text-muted">Settings will be created when you save the form for the first time.</p>
                                </div>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
// Note: Connection will be closed automatically
?>

<?php
/**
 * System Settings Management (PERFORMANCE OPTIMIZED)
 * Sauti Yetu Foundation Admin Panel
 */

// Include authentication
require_once 'auth.php';
require_admin_auth();

// Check permissions
if (!has_permission('settings.view')) { 
    require_permission('settings.view'); 
}

// Set page variables
$page_title = "System Settings - Sauti Yetu Foundation Admin";
$description = "Manage system settings and configuration";

// Additional CSS and JS files needed for this page
$additional_css = ['https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs4.min.css',
    'https://cdnjs.cloudflare.com/ajax/libs/bootstrap-colorpicker/3.4.0/css/bootstrap-colorpicker.min.css',
    'assets/css/emergency-fix.css'];

$additional_js = [
    'https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs4.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/bootstrap-colorpicker/3.4.0/js/bootstrap-colorpicker.min.js'
];

// Include database config
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

$message = '';
$error = '';

// Handle AJAX requests for resource monitoring (MOVED TO SEPARATE API)
if (isset($_GET['action']) && $_GET['action'] === 'get_resources') {
    // Redirect to the dedicated API endpoint for better performance
    header('Location: api/server-resources.php');
    exit;
}
        if (function_exists('memory_get_usage') && function_exists('memory_get_peak_usage')) {
            $memory_used = memory_get_usage(true);
            $memory_peak = memory_get_peak_usage(true);
            $memory_limit = ini_get('memory_limit');
            
            // Convert memory limit to bytes
            $memory_limit_bytes = 0;
            if ($memory_limit !== '-1') {
                $unit = strtolower(substr($memory_limit, -1));
                $value = (int)$memory_limit;
                switch($unit) {
                    case 'g': $memory_limit_bytes = $value * 1024 * 1024 * 1024; break;
                    case 'm': $memory_limit_bytes = $value * 1024 * 1024; break;
                    case 'k': $memory_limit_bytes = $value * 1024; break;
                    default: $memory_limit_bytes = $value;
                }
            }
            
            if ($memory_limit_bytes > 0) {
                $memory_percent = round(($memory_used / $memory_limit_bytes) * 100, 1);
                $resources['memory'] = array(
                    'used' => formatBytes($memory_used),
                    'peak' => formatBytes($memory_peak),
                    'limit' => formatBytes($memory_limit_bytes),
                    'percentage' => $memory_percent
                );
            } else {
                $resources['memory'] = array(
                    'used' => formatBytes($memory_used),
                    'peak' => formatBytes($memory_peak),
                    'limit' => 'Unlimited',
                    'percentage' => 0
                );
            }
        }
        
        // Project + Database Storage Usage
        $project_size = 0;
        $db_size = 0;
        
        // Calculate project directory size
        function getDirSize($dir) {
            $size = 0;
            if (is_dir($dir)) {
                $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
                foreach ($iterator as $file) {
                    if ($file->isFile()) {
                        $size += $file->getSize();
                    }
                }
            }
            return $size;
        }
        
        try {
            // Get project root directory size
            $project_root = dirname(dirname(dirname(__DIR__)));
            $project_size = getDirSize($project_root);
        } catch (Exception $e) {
            $project_size = 0;
        }
        
        // Get database size
        try {
            require_once dirname(dirname(__DIR__)) . '/app/database/config.php';
            $conn = get_db_connection();
            
            if ($conn) {
                $db_name = $conn->query("SELECT DATABASE()")->fetch_row()[0];
                $size_query = "SELECT ROUND(SUM(data_length + index_length), 0) AS size_bytes 
                              FROM information_schema.tables 
                              WHERE table_schema = '$db_name'";
                $size_result = $conn->query($size_query);
                if ($size_result) {
                    $db_size = $size_result->fetch_row()[0] ?? 0;
                }
                $conn->close();
            }
        } catch (Exception $e) {
            $db_size = 0;
        }
        
        $total_project_size = $project_size + $db_size;
        $disk_total = disk_total_space('.');
        $storage_percent = $disk_total > 0 ? round(($total_project_size / $disk_total) * 100, 1) : 0;
        
        $resources['storage'] = array(
            'project_size' => formatBytes($project_size),
            'db_size' => formatBytes($db_size),
            'total_used' => formatBytes($total_project_size),
            'disk_total' => formatBytes($disk_total),
            'percentage' => $storage_percent
        );
        
        // Enhanced CPU and Server Load
        if (function_exists('sys_getloadavg')) {
            $load = sys_getloadavg();
            $cpu_count = 1;
            
            // Try to get CPU count from different sources
            if (is_readable('/proc/cpuinfo')) {
                $cpuinfo = file_get_contents('/proc/cpuinfo');
                preg_match_all('/^processor/m', $cpuinfo, $matches);
                $cpu_count = count($matches[0]);
            } elseif (is_readable('/proc/stat')) {
                $stat = file_get_contents('/proc/stat');
                preg_match_all('/^cpu[0-9]/m', $stat, $matches);
                $cpu_count = count($matches[0]);
            }
            
            $load_1min = $load[0];
            $load_5min = $load[1];
            $load_15min = $load[2];
            
            // Calculate CPU usage percentage (load average relative to cores)
            $cpu_percent = round(($load_1min / $cpu_count) * 100, 1);
            $load_percent = round(($load_1min / $cpu_count) * 100, 1);
            
            $resources['cpu'] = array(
                'usage_percent' => min($cpu_percent, 100),
                'load_1min' => number_format($load_1min, 2),
                'load_5min' => number_format($load_5min, 2),
                'load_15min' => number_format($load_15min, 2),
                'cores' => $cpu_count,
                'load_percentage' => min($load_percent, 100)
            );
        } else {
            // Windows - try to get CPU info differently
            $cpu_count = 'N/A';
            if (isset($_SERVER['NUMBER_OF_PROCESSORS'])) {
                $cpu_count = $_SERVER['NUMBER_OF_PROCESSORS'];
            }
            
            $resources['cpu'] = array(
                'usage_percent' => 0,
                'load_1min' => 'N/A',
                'load_5min' => 'N/A', 
                'load_15min' => 'N/A',
                'cores' => $cpu_count,
                'load_percentage' => 0,
                'platform' => 'Windows'
            );
        }
        
        $resources['timestamp'] = date('Y-m-d H:i:s');
}

// Include database config and get connection
$conn = get_db_connection();

// Create settings table if not exists
$create_settings_table = "CREATE TABLE IF NOT EXISTS site_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value LONGTEXT,
    setting_type ENUM('text', 'textarea', 'number', 'email', 'url', 'color', 'file', 'boolean') DEFAULT 'text',
    category VARCHAR(50) DEFAULT 'general',
    display_name VARCHAR(255) NOT NULL,
    description TEXT,
    is_required BOOLEAN DEFAULT FALSE,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    INDEX idx_key (setting_key)
)";
$conn->query($create_settings_table);

// Insert default settings if table is empty
$settings_count = $conn->query("SELECT COUNT(*) FROM site_settings")->fetch_row()[0];
if ($settings_count == 0) {
    $default_settings = [
        // General Settings
        ['site_name', 'Sauti Yetu Foundation', 'text', 'general', 'Site Name', 'The name of your organization/website', true, 1],
        ['site_tagline', 'Empowering Communities, Transforming Lives', 'text', 'general', 'Site Tagline', 'A brief description or slogan for your site', false, 2],
        ['site_description', 'Sauti Yetu Foundation is dedicated to empowering communities through education, healthcare, and sustainable development programs.', 'textarea', 'general', 'Site Description', 'Full description of your organization for SEO and about pages', false, 3],
        ['admin_email', 'admin@sautiyetu.org', 'email', 'general', 'Admin Email', 'Primary email address for admin notifications', true, 4],
        ['contact_email', 'info@sautiyetu.org', 'email', 'general', 'Contact Email', 'Public contact email address', true, 5],
        ['site_phone', '+254 700 000 000', 'text', 'general', 'Contact Phone', 'Primary phone number', false, 6],
        ['site_address', 'Nairobi, Kenya', 'textarea', 'general', 'Organization Address', 'Physical address of your organization', false, 7],
        
        // Branding
        ['primary_color', '#667eea', 'color', 'branding', 'Primary Color', 'Main brand color used across the website', false, 10],
        ['secondary_color', '#764ba2', 'color', 'branding', 'Secondary Color', 'Secondary brand color for accents', false, 11],
        ['logo_url', '', 'file', 'branding', 'Logo URL', 'Path to your organization logo', false, 12],
        ['favicon_url', '', 'file', 'branding', 'Favicon URL', 'Path to your site favicon', false, 13],
        
        // Social Media
        ['facebook_url', '', 'url', 'social', 'Facebook URL', 'Your Facebook page URL', false, 20],
        ['twitter_url', '', 'url', 'social', 'Twitter URL', 'Your Twitter profile URL', false, 21],
        ['instagram_url', '', 'url', 'social', 'Instagram URL', 'Your Instagram profile URL', false, 22],
        ['linkedin_url', '', 'url', 'social', 'LinkedIn URL', 'Your LinkedIn page URL', false, 23],
        ['youtube_url', '', 'url', 'social', 'YouTube URL', 'Your YouTube channel URL', false, 24],
        
        // Email Settings
        ['smtp_host', '', 'text', 'email', 'SMTP Host', 'Email server hostname', false, 30],
        ['smtp_port', '587', 'number', 'email', 'SMTP Port', 'Email server port (usually 587 or 465)', false, 31],
        ['smtp_username', '', 'text', 'email', 'SMTP Username', 'Email server username', false, 32],
        ['smtp_password', '', 'text', 'email', 'SMTP Password', 'Email server password', false, 33],
        ['smtp_encryption', 'tls', 'text', 'email', 'SMTP Encryption', 'Email encryption type (tls/ssl)', false, 34],
        
        // SEO Settings
        ['meta_keywords', 'foundation, charity, community, Kenya, development', 'textarea', 'seo', 'Meta Keywords', 'Default keywords for SEO', false, 40],
        ['google_analytics_id', '', 'text', 'seo', 'Google Analytics ID', 'Google Analytics tracking ID', false, 41],
        ['facebook_pixel_id', '', 'text', 'seo', 'Facebook Pixel ID', 'Facebook Pixel tracking ID', false, 42],
        
        // Security Settings
        ['enable_recaptcha', 'false', 'boolean', 'security', 'Enable reCAPTCHA', 'Enable Google reCAPTCHA on contact forms', false, 50],
        ['recaptcha_site_key', '', 'text', 'security', 'reCAPTCHA Site Key', 'Google reCAPTCHA site key', false, 51],
        ['recaptcha_secret_key', '', 'text', 'security', 'reCAPTCHA Secret Key', 'Google reCAPTCHA secret key', false, 52],
        
        // Features
        ['enable_donations', 'true', 'boolean', 'features', 'Enable Donations', 'Show donation functionality on website', false, 60],
        ['enable_newsletter', 'true', 'boolean', 'features', 'Enable Newsletter', 'Show newsletter signup forms', false, 61],
        ['enable_contact_form', 'true', 'boolean', 'features', 'Enable Contact Form', 'Show contact forms', false, 62],
        ['maintenance_mode', 'false', 'boolean', 'features', 'Maintenance Mode', 'Put website in maintenance mode', false, 63]
    ];
    
    foreach ($default_settings as $setting) {
        $stmt = $conn->prepare("INSERT INTO site_settings (setting_key, setting_value, setting_type, category, display_name, description, is_required, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssii", $setting[0], $setting[1], $setting[2], $setting[3], $setting[4], $setting[5], $setting[6], $setting[7]);
        $stmt->execute();
        $stmt->close();
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!has_permission('settings.edit')) { 
        require_permission('settings.edit'); 
    }
    
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_settings') {
        $updated_count = 0;
        $errors = [];
        
        foreach ($_POST as $key => $value) {
            if (strpos($key, 'setting_') === 0) {
                $setting_key = substr($key, 8); // Remove 'setting_' prefix
                
                // Validate based on setting type
                $type_query = $conn->prepare("SELECT setting_type, is_required FROM site_settings WHERE setting_key = ?");
                $type_query->bind_param("s", $setting_key);
                $type_query->execute();
                $type_result = $type_query->get_result();
                
                if ($setting_data = $type_result->fetch_assoc()) {
                    $setting_type = $setting_data['setting_type'];
                    $is_required = $setting_data['is_required'];
                    
                    // Validate required fields
                    if ($is_required && empty($value)) {
                        $errors[] = "Setting '{$setting_key}' is required.";
                        continue;
                    }
                    
                    // Type-specific validation
                    if (!empty($value)) {
                        switch ($setting_type) {
                            case 'email':
                                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                                    $errors[] = "Setting '{$setting_key}' must be a valid email address.";
                                    continue 2;
                                }
                                break;
                            case 'url':
                                if (!filter_var($value, FILTER_VALIDATE_URL)) {
                                    $errors[] = "Setting '{$setting_key}' must be a valid URL.";
                                    continue 2;
                                }
                                break;
                            case 'number':
                                if (!is_numeric($value)) {
                                    $errors[] = "Setting '{$setting_key}' must be a number.";
                                    continue 2;
                                }
                                break;
                            case 'color':
                                if (!preg_match('/^#[a-fA-F0-9]{6}$/', $value)) {
                                    $errors[] = "Setting '{$setting_key}' must be a valid color code.";
                                    continue 2;
                                }
                                break;
                        }
                    }
                    
                    // Update setting
                    $update_stmt = $conn->prepare("UPDATE site_settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?");
                    $update_stmt->bind_param("ss", $value, $setting_key);
                    
                    if ($update_stmt->execute()) {
                        $updated_count++;
                    } else {
                        $errors[] = "Error updating setting '{$setting_key}': " . $update_stmt->error;
                    }
                    $update_stmt->close();
                }
                $type_query->close();
            }
        }
        
        if (empty($errors)) {
            $message = "Successfully updated {$updated_count} settings.";
        } else {
            $error = "Some settings could not be updated: " . implode(', ', $errors);
        }
    }
}

// Get all settings grouped by category
$settings_query = "SELECT * FROM site_settings ORDER BY category, sort_order, display_name";
$settings_result = $conn->query($settings_query);
$settings_by_category = [];

while ($setting = $settings_result->fetch_assoc()) {
    $settings_by_category[$setting['category']][] = $setting;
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
                            <h4>System Settings</h4>
                            <p class="mb-0">Manage and configure your website settings</p>
                        </div>
                    </div>
                    <div class="col-sm-6 p-md-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                            <li class="breadcrumb-item active"><a href="javascript:void(0)">System Settings</a></li>
                        </ol>
                    </div>
                </div>
                <!-- End Page Header -->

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

                <!-- Server Resource Monitoring -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">
                                    <i class="fa fa-server"></i> Server Resource Monitoring
                                    <small class="text-muted">Real-time system performance</small>
                                </h4>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <!-- CPU Usage -->
                                    <div class="col-xl-3 col-lg-6 col-sm-6 col-xxl-6 col-md-6">
                                        <div class="widget-stat card bg-primary">
                                            <div class="card-body p-4">
                                                <div class="media">
                                                    <span class="mr-3">
                                                        <i class="fa fa-microchip text-white" style="font-size: 2.5rem;"></i>
                                                    </span>
                                                    <div class="media-body text-white">
                                                        <p class="mb-1">CPU Usage</p>
                                                        <h3 class="text-white" id="cpu-usage">--</h3>
                                                        <div class="progress mb-2 bg-secondary">
                                                            <div class="progress-bar progress-animated bg-light" id="cpu-progress" style="width: 0%"></div>
                                                        </div>
                                                        <small id="cpu-cores">-- cores</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Memory Usage -->
                                    <div class="col-xl-3 col-lg-6 col-sm-6 col-xxl-6 col-md-6">
                                        <div class="widget-stat card bg-warning">
                                            <div class="card-body p-4">
                                                <div class="media">
                                                    <span class="mr-3">
                                                        <i class="fa fa-memory text-white" style="font-size: 2.5rem;"></i>
                                                    </span>
                                                    <div class="media-body text-white">
                                                        <p class="mb-1">PHP Memory</p>
                                                        <h3 class="text-white" id="memory-usage">--</h3>
                                                        <div class="progress mb-2 bg-secondary">
                                                            <div class="progress-bar progress-animated bg-light" id="memory-progress" style="width: 0%"></div>
                                                        </div>
                                                        <small id="memory-total">-- limit</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Storage Usage -->
                                    <div class="col-xl-3 col-lg-6 col-sm-6 col-xxl-6 col-md-6">
                                        <div class="widget-stat card bg-success">
                                            <div class="card-body p-4">
                                                <div class="media">
                                                    <span class="mr-3">
                                                        <i class="fa fa-database text-white" style="font-size: 2.5rem;"></i>
                                                    </span>
                                                    <div class="media-body text-white">
                                                        <p class="mb-1">Project + DB Size</p>
                                                        <h3 class="text-white" id="storage-usage">--</h3>
                                                        <div class="progress mb-2 bg-secondary">
                                                            <div class="progress-bar progress-animated bg-light" id="storage-progress" style="width: 0%"></div>
                                                        </div>
                                                        <small id="storage-total">-- available</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Server Load -->
                                    <div class="col-xl-3 col-lg-6 col-sm-6 col-xxl-6 col-md-6">
                                        <div class="widget-stat card bg-info">
                                            <div class="card-body p-4">
                                                <div class="media">
                                                    <span class="mr-3">
                                                        <i class="fa fa-tachometer-alt text-white" style="font-size: 2.5rem;"></i>
                                                    </span>
                                                    <div class="media-body text-white">
                                                        <p class="mb-1">Server Load</p>
                                                        <h3 class="text-white" id="server-load">--</h3>
                                                        <div class="progress mb-2 bg-secondary">
                                                            <div class="progress-bar progress-animated bg-light" id="load-progress" style="width: 0%"></div>
                                                        </div>
                                                        <small id="load-average">Load Average</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-12">
                                        <div class="text-center">
                                            <small class="text-muted">
                                                <i class="fa fa-clock"></i> Last updated: <span id="last-updated">--</span>
                                                <button class="btn btn-sm btn-outline-primary ml-2" onclick="refreshResourceData()">
                                                    <i class="fa fa-refresh"></i> Refresh
                                                </button>
                                                <button class="btn btn-sm btn-outline-info ml-2" data-toggle="modal" data-target="#resourceDetailsModal">
                                                    <i class="fa fa-info-circle"></i> Details
                                                </button>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Resource Details Modal -->
                <div class="modal fade" id="resourceDetailsModal" tabindex="-1" role="dialog" aria-labelledby="resourceDetailsModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="resourceDetailsModalLabel">
                                    <i class="fa fa-server"></i> Detailed Server Information
                                </h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6><i class="fa fa-memory text-warning"></i> Memory Details</h6>
                                        <table class="table table-sm">
                                            <tr><td>Current Usage:</td><td id="detail-memory-used">--</td></tr>
                                            <tr><td>Peak Usage:</td><td id="detail-memory-peak">--</td></tr>
                                            <tr><td>Memory Limit:</td><td id="detail-memory-limit">--</td></tr>
                                            <tr><td>Usage Percentage:</td><td id="detail-memory-percent">--</td></tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <h6><i class="fa fa-database text-success"></i> Storage Details</h6>
                                        <table class="table table-sm">
                                            <tr><td>Project Size:</td><td id="detail-project-size">--</td></tr>
                                            <tr><td>Database Size:</td><td id="detail-db-size">--</td></tr>
                                            <tr><td>Total Used:</td><td id="detail-total-used">--</td></tr>
                                            <tr><td>Disk Total:</td><td id="detail-disk-total">--</td></tr>
                                        </table>
                                    </div>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-md-6">
                                        <h6><i class="fa fa-microchip text-primary"></i> CPU Details</h6>
                                        <table class="table table-sm">
                                            <tr><td>CPU Cores:</td><td id="detail-cpu-cores">--</td></tr>
                                            <tr><td>Load (1 min):</td><td id="detail-load-1min">--</td></tr>
                                            <tr><td>Load (5 min):</td><td id="detail-load-5min">--</td></tr>
                                            <tr><td>Load (15 min):</td><td id="detail-load-15min">--</td></tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <h6><i class="fa fa-cog text-info"></i> PHP Configuration</h6>
                                        <table class="table table-sm">
                                            <tr><td>PHP Version:</td><td><?php echo PHP_VERSION; ?></td></tr>
                                            <tr><td>Max Execution Time:</td><td><?php echo ini_get('max_execution_time'); ?>s</td></tr>
                                            <tr><td>Upload Max Size:</td><td><?php echo ini_get('upload_max_filesize'); ?></td></tr>
                                            <tr><td>Post Max Size:</td><td><?php echo ini_get('post_max_size'); ?></td></tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                <button type="button" class="btn btn-primary" onclick="refreshResourceData(); updateModalDetails();">
                                    <i class="fa fa-refresh"></i> Refresh Data
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Settings Content -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <h4 class="card-title">System Settings</h4>
                                <p class="text-muted m-b-15">Configure your website settings and preferences</p>

                                <form method="POST" id="settingsForm">
                                    <input type="hidden" name="action" value="update_settings">

                                    <!-- Tab Navigation -->
                                    <div class="default-tab">
                                        <ul class="nav nav-tabs mb-3" role="tablist">
                                            <?php 
                                            $tab_icons = [
                                                'general' => 'fa-cog',
                                                'branding' => 'fa-palette',
                                                'social' => 'fa-share-alt',
                                                'email' => 'fa-envelope',
                                                'seo' => 'fa-search',
                                                'security' => 'fa-shield-alt',
                                                'features' => 'fa-toggle-on'
                                            ];
                                            $first = true;
                                            foreach ($settings_by_category as $category => $category_settings): 
                                                $icon = $tab_icons[$category] ?? 'fa-cog';
                                            ?>
                                            <li class="nav-item">
                                                <a class="nav-link <?php echo $first ? 'active' : ''; ?>" data-toggle="tab" href="#<?php echo $category; ?>-tab">
                                                    <i class="fa <?php echo $icon; ?>"></i> <?php echo ucfirst($category); ?>
                                                </a>
                                            </li>
                                            <?php 
                                                $first = false;
                                            endforeach; 
                                            ?>
                                        </ul>

                                        <div class="tab-content">
                                            <?php 
                                            $first = true;
                                            foreach ($settings_by_category as $category => $category_settings): 
                                            ?>
                                            <div class="tab-pane fade <?php echo $first ? 'show active' : ''; ?>" id="<?php echo $category; ?>-tab">
                                                <div class="card">
                                                    <div class="card-header">
                                                        <h5 class="card-title mb-0">
                                                            <i class="fa <?php echo $tab_icons[$category] ?? 'fa-cog'; ?>"></i>
                                                            <?php echo ucfirst($category); ?> Settings
                                                        </h5>
                                                    </div>
                                                    <div class="card-body">
                                                        <div class="basic-form">
                                                            <?php foreach ($category_settings as $setting): ?>
                                                            <div class="form-group">
                                                                <label for="setting_<?php echo $setting['setting_key']; ?>">
                                                                    <?php echo htmlspecialchars($setting['display_name']); ?>
                                                                    <?php if ($setting['is_required']): ?>
                                                                        <span class="text-danger">*</span>
                                                                    <?php endif; ?>
                                                                </label>
                                                                
                                                                <?php if ($setting['setting_type'] === 'textarea'): ?>
                                                                    <textarea class="form-control" 
                                                                              name="setting_<?php echo $setting['setting_key']; ?>"
                                                                              id="setting_<?php echo $setting['setting_key']; ?>"
                                                                              rows="3"
                                                                              <?php echo $setting['is_required'] ? 'required' : ''; ?>><?php echo htmlspecialchars($setting['setting_value']); ?></textarea>
                                                                
                                                                <?php elseif ($setting['setting_type'] === 'boolean'): ?>
                                                                    <div class="form-check form-switch">
                                                                        <input class="form-check-input" 
                                                                               type="checkbox" 
                                                                               name="setting_<?php echo $setting['setting_key']; ?>"
                                                                               id="setting_<?php echo $setting['setting_key']; ?>"
                                                                               value="true"
                                                                               <?php echo ($setting['setting_value'] === 'true' || $setting['setting_value'] === '1') ? 'checked' : ''; ?>>
                                                                        <label class="form-check-label" for="setting_<?php echo $setting['setting_key']; ?>">
                                                                            Enable this feature
                                                                        </label>
                                                                    </div>
                                                                    <!-- Hidden field to ensure unchecked checkboxes send 'false' -->
                                                                    <input type="hidden" name="setting_<?php echo $setting['setting_key']; ?>_hidden" value="false">
                                                                
                                                                <?php elseif ($setting['setting_type'] === 'color'): ?>
                                                                    <div class="input-group colorpicker-component">
                                                                        <input type="text" 
                                                                               class="form-control" 
                                                                               name="setting_<?php echo $setting['setting_key']; ?>"
                                                                               id="setting_<?php echo $setting['setting_key']; ?>"
                                                                               value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                                                               <?php echo $setting['is_required'] ? 'required' : ''; ?>>
                                                                        <div class="input-group-append">
                                                                            <span class="input-group-text"><i class="fa fa-square" style="color: <?php echo htmlspecialchars($setting['setting_value']); ?>"></i></span>
                                                                        </div>
                                                                    </div>
                                                                
                                                                <?php else: ?>
                                                                    <input type="<?php echo $setting['setting_type']; ?>" 
                                                                           class="form-control" 
                                                                           name="setting_<?php echo $setting['setting_key']; ?>"
                                                                           id="setting_<?php echo $setting['setting_key']; ?>"
                                                                           value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                                                           <?php echo $setting['is_required'] ? 'required' : ''; ?>>
                                                                <?php endif; ?>
                                                                
                                                                <?php if ($setting['description']): ?>
                                                                    <small class="form-text text-muted"><?php echo htmlspecialchars($setting['description']); ?></small>
                                                                <?php endif; ?>
                                                            </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php 
                                                $first = false;
                                            endforeach; 
                                            ?>
                                        </div>
                                    </div>

                                    <!-- Form Actions -->
                                    <div class="row mt-4">
                                        <div class="col-12">
                                            <div class="card">
                                                <div class="card-body">
                                                    <div class="text-center">
                                                        <?php if (has_permission('settings.edit')): ?>
                                                            <button type="submit" class="btn btn-primary btn-lg px-5">
                                                                <i class="fa fa-save"></i> Save All Settings
                                                            </button>
                                                            <button type="button" class="btn btn-secondary btn-lg px-4 ml-2" onclick="resetForm()">
                                                                <i class="fa fa-undo"></i> Reset Changes
                                                            </button>
                                                        <?php else: ?>
                                                            <div class="alert alert-info">
                                                                <i class="fa fa-info-circle"></i> You have read-only access to settings.
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </form>

                                <!-- System Information -->
                                <div class="row mt-4">
                                    <div class="col-12">
                                        <div class="card">
                                            <div class="card-header">
                                                <h5 class="card-title mb-0">
                                                    <i class="fa fa-info-circle"></i> System Information
                                                </h5>
                                            </div>
                                            <div class="card-body">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <table class="table table-borderless">
                                                            <tr>
                                                                <td><strong>PHP Version:</strong></td>
                                                                <td><?php echo PHP_VERSION; ?></td>
                                                            </tr>
                                                            <tr>
                                                                <td><strong>MySQL Version:</strong></td>
                                                                <td><?php echo $conn->server_info; ?></td>
                                                            </tr>
                                                            <tr>
                                                                <td><strong>Server Software:</strong></td>
                                                                <td><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></td>
                                                            </tr>
                                                        </table>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <table class="table table-borderless">
                                                            <tr>
                                                                <td><strong>Memory Limit:</strong></td>
                                                                <td><?php echo ini_get('memory_limit'); ?></td>
                                                            </tr>
                                                            <tr>
                                                                <td><strong>Max Upload Size:</strong></td>
                                                                <td><?php echo ini_get('upload_max_filesize'); ?></td>
                                                            </tr>
                                                            <tr>
                                                                <td><strong>Max Execution Time:</strong></td>
                                                                <td><?php echo ini_get('max_execution_time'); ?>s</td>
                                                            </tr>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- #/ container -->
        </div>
        <!--**********************************
            Content body end
        ***********************************-->

        <?php include_once 'components/footer.php'; ?>

    <!-- Custom Page Scripts -->
    <script>
    // Resource Monitoring Functions
    function refreshResourceData() {
        $.ajax({
            url: '?action=get_resources',
            method: 'GET',
            dataType: 'json',
            success: function(data) {
                updateResourceDisplay(data);
            },
            error: function() {
                console.error('Failed to fetch resource data');
            }
        });
    }
    
    function updateResourceDisplay(data) {
        // Store data globally for modal
        window.resourceData = data;
        
        // Update Memory (PHP Memory Usage)
        if (data.memory) {
            $('#memory-usage').text(data.memory.used);
            $('#memory-total').text(data.memory.limit);
            $('#memory-progress').css('width', data.memory.percentage + '%');
        }
        
        // Update Storage (Project + Database Size)
        if (data.storage) {
            $('#storage-usage').text(data.storage.total_used);
            $('#storage-total').text('Proj: ' + data.storage.project_size + ' | DB: ' + data.storage.db_size);
            $('#storage-progress').css('width', Math.min(data.storage.percentage, 100) + '%');
        }
        
        // Update CPU Usage
        if (data.cpu) {
            if (data.cpu.usage_percent !== undefined && data.cpu.usage_percent > 0) {
                $('#cpu-usage').text(data.cpu.usage_percent.toFixed(1) + '%');
                $('#cpu-cores').text(data.cpu.cores + ' cores');
                $('#cpu-progress').css('width', data.cpu.usage_percent + '%');
            } else {
                $('#cpu-usage').text('N/A');
                $('#cpu-cores').text(data.cpu.platform || 'Windows');
                $('#cpu-progress').css('width', '0%');
            }
        }
        
        // Update Server Load
        if (data.cpu) {
            if (data.cpu.load_1min !== 'N/A') {
                $('#server-load').text(data.cpu.load_1min);
                $('#load-average').text('5min: ' + data.cpu.load_5min + ' | 15min: ' + data.cpu.load_15min);
                $('#load-progress').css('width', data.cpu.load_percentage + '%');
            } else {
                $('#server-load').text('N/A');
                $('#load-average').text('Load monitoring not available');
                $('#load-progress').css('width', '0%');
            }
        }
        
        // Update timestamp
        $('#last-updated').text(data.timestamp);
    }
    
    function updateModalDetails() {
        const data = window.resourceData;
        if (!data) return;
        
        // Update Memory Details
        if (data.memory) {
            $('#detail-memory-used').text(data.memory.used);
            $('#detail-memory-peak').text(data.memory.peak || 'N/A');
            $('#detail-memory-limit').text(data.memory.limit);
            $('#detail-memory-percent').text(data.memory.percentage + '%');
        }
        
        // Update Storage Details
        if (data.storage) {
            $('#detail-project-size').text(data.storage.project_size);
            $('#detail-db-size').text(data.storage.db_size);
            $('#detail-total-used').text(data.storage.total_used);
            $('#detail-disk-total').text(data.storage.disk_total);
        }
        
        // Update CPU Details
        if (data.cpu) {
            $('#detail-cpu-cores').text(data.cpu.cores);
            $('#detail-load-1min').text(data.cpu.load_1min);
            $('#detail-load-5min').text(data.cpu.load_5min);
            $('#detail-load-15min').text(data.cpu.load_15min);
        }
    }
    
    // Update modal when it's shown
    $('#resourceDetailsModal').on('shown.bs.modal', function () {
        updateModalDetails();
    });
    
    // Auto-refresh every 30 seconds
    setInterval(refreshResourceData, 30000);
    
    $(document).ready(function() {
        // Load initial resource data
        refreshResourceData();
        
        // Initialize color pickers
        $('.colorpicker-component').colorpicker({
            format: 'hex'
        }).on('changeColor', function(e) {
            // Update the icon color
            $(this).find('.fa-square').css('color', e.color.toHex());
        });

        // Handle boolean checkbox changes
        $('input[type="checkbox"][name^="setting_"]').change(function() {
            const hiddenInput = $('input[name="' + this.name + '_hidden"]');
            if (hiddenInput.length) {
                hiddenInput.prop('disabled', this.checked);
            }
        });

        // Form validation
        $('#settingsForm').on('submit', function(e) {
            let isValid = true;
            let errorMessages = [];

            // Validate required fields
            $(this).find('input[required], textarea[required]').each(function() {
                if (!$(this).val().trim()) {
                    isValid = false;
                    const label = $('label[for="' + this.id + '"]').text().replace('*', '').trim();
                    errorMessages.push(label + ' is required.');
                    $(this).addClass('is-invalid');
                } else {
                    $(this).removeClass('is-invalid');
                }
            });

            // Validate email fields
            $(this).find('input[type="email"]').each(function() {
                const email = $(this).val().trim();
                if (email && !isValidEmail(email)) {
                    isValid = false;
                    const label = $('label[for="' + this.id + '"]').text().replace('*', '').trim();
                    errorMessages.push(label + ' must be a valid email address.');
                    $(this).addClass('is-invalid');
                } else {
                    $(this).removeClass('is-invalid');
                }
            });

            // Validate URL fields
            $(this).find('input[type="url"]').each(function() {
                const url = $(this).val().trim();
                if (url && !isValidUrl(url)) {
                    isValid = false;
                    const label = $('label[for="' + this.id + '"]').text().replace('*', '').trim();
                    errorMessages.push(label + ' must be a valid URL.');
                    $(this).addClass('is-invalid');
                } else {
                    $(this).removeClass('is-invalid');
                }
            });

            if (!isValid) {
                e.preventDefault();
                alert('Please fix the following errors:\n\n• ' + errorMessages.join('\n• '));
                return false;
            }

            // Show loading state
            $(this).find('button[type="submit"]').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');
        });

        // Tab handling
        $('.nav-tabs a[data-toggle="tab"]').on('click', function (e) {
            e.preventDefault();
            $(this).tab('show');
        });

        // Tab persistence
        if (window.location.hash) {
            var activeTab = $('.nav-tabs a[href="' + window.location.hash + '"]');
            if (activeTab.length) {
                activeTab.tab('show');
            }
        }

        $('.nav-tabs a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
            window.location.hash = e.target.hash;
        });
    });

    function resetForm() {
        if (confirm('Are you sure you want to reset all changes? This will reload the page.')) {
            location.reload();
        }
    }

    function isValidEmail(email) {
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email);
    }

    function isValidUrl(url) {
        try {
            new URL(url);
            return true;
        } catch (e) {
            return false;
        }
    }
    </script>

    <style>
    .form-check-input:checked {
        background-color: #667eea;
        border-color: #667eea;
    }

    .colorpicker-component .input-group-text {
        background-color: #f8f9fa;
        border-left: 0;
    }

    .is-invalid {
        border-color: #dc3545;
    }

    .tab-content .card {
        border: 1px solid #e9ecef;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    }

    .tab-content .card-header {
        background-color: #f8f9fa;
        border-bottom: 1px solid #e9ecef;
    }

    .nav-tabs .nav-link {
        color: #6c757d;
        border: 1px solid transparent;
    }

    .nav-tabs .nav-link.active {
        color: #667eea;
        background-color: #fff;
        border-color: #e9ecef #e9ecef #fff;
        border-bottom-color: transparent;
    }

    .nav-tabs .nav-link:hover {
        border-color: #e9ecef #e9ecef #e9ecef;
        color: #667eea;
    }

    .alert {
        border-radius: 0.375rem;
    }

    .btn-primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
    }

    .btn-primary:hover {
        background: linear-gradient(135deg, #5a67d8 0%, #6b46c1 100%);
    }

    .table th, .table td {
        border-top: none;
        padding: 0.5rem 0;
    }

    /* Fix for tab content visibility */
    .tab-content .tab-pane {
        display: none;
    }
    .tab-content .tab-pane.active {
        display: block;
    }
    
    /* Resource Monitoring Styles */
    .widget-stat {
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        overflow: hidden;
    }
    
    .widget-stat:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    }
    
    .widget-stat .card-body {
        position: relative;
        overflow: hidden;
    }
    
    .widget-stat .fa {
        font-size: 2.5rem;
        opacity: 0.9;
        text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));
    }
    
    .widget-stat .progress {
        height: 6px;
        border-radius: 3px;
        background-color: rgba(255,255,255,0.2) !important;
    }
    
    .widget-stat .progress-bar {
        border-radius: 3px;
        transition: width 0.6s ease;
        background-color: rgba(255,255,255,0.8) !important;
    }
    
    .widget-stat h3 {
        font-size: 1.8rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
        text-shadow: 0 1px 2px rgba(0,0,0,0.2);
    }
    
    .widget-stat p {
        font-weight: 500;
        margin-bottom: 0.5rem;
        opacity: 0.9;
    }
    
    .widget-stat small {
        opacity: 0.9;
        font-size: 0.85rem;
    }
    
    .widget-stat .media {
        align-items: center;
    }
    
    .widget-stat .media-body {
        flex: 1;
    }
    
    /* Specific color themes for better icon visibility */
    .widget-stat.bg-primary .fa {
        color: rgba(255,255,255,0.95);
    }
    
    .widget-stat.bg-warning .fa {
        color: rgba(255,255,255,0.95);
    }
    
    .widget-stat.bg-success .fa {
        color: rgba(255,255,255,0.95);
    }
    
    .widget-stat.bg-info .fa {
        color: rgba(255,255,255,0.95);
    }
    
    @keyframes pulse {
        0% { opacity: 0.8; }
        50% { opacity: 1; }
        100% { opacity: 0.8; }
    }
    
    .progress-animated {
        animation: pulse 2s ease-in-out infinite;
    }
    
    /* Icon specific enhancements */
    .fa-microchip::before {
        text-shadow: 0 2px 4px rgba(0,0,0,0.4);
    }
    
    .fa-memory::before {
        text-shadow: 0 2px 4px rgba(0,0,0,0.4);
    }
    
    .fa-database::before {
        text-shadow: 0 2px 4px rgba(0,0,0,0.4);
    }
    
    .fa-tachometer-alt::before {
        text-shadow: 0 2px 4px rgba(0,0,0,0.4);
    }
    </style>


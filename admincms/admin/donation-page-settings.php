<?php
/**
 * Donation Page Settings Management
 * Admin interface for managing donation page configuration
 */

require_once dirname(__DIR__, 2) . '/app/database/config.php';

session_start();

$conn = get_db_connection();
$message = '';
$error = '';

// Create donation_page_settings table if it doesn't exist
$create_table = "CREATE TABLE IF NOT EXISTS donation_page_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    setting_type ENUM('text', 'number', 'boolean', 'json', 'color') DEFAULT 'text',
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
$conn->query($create_table);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save_settings') {
        foreach ($_POST['settings'] as $key => $value) {
            if ($key === 'action') continue;
            
            // Handle boolean values
            $setting_value = $value;
            if (isset($_POST['setting_types'][$key]) && $_POST['setting_types'][$key] === 'boolean') {
                $setting_value = isset($_POST['settings'][$key]) ? '1' : '0';
            }
            
            $stmt = $conn->prepare("UPDATE donation_page_settings SET setting_value = ? WHERE setting_key = ?");
            $stmt->bind_param("ss", $setting_value, $key);
            $stmt->execute();
            $stmt->close();
        }
        
        $message = 'Settings saved successfully!';
    }
}

// Get all settings
$settings = [];
$settings_query = "SELECT * FROM donation_page_settings ORDER BY setting_key";
$settings_result = $conn->query($settings_query);
if ($settings_result && $settings_result->num_rows > 0) {
    while ($row = $settings_result->fetch_assoc()) {
        $settings[] = $row;
    }
}

// Insert default settings if none exist
if (empty($settings)) {
    $default_settings = [
        ['currency_symbol', 'TSH', 'text', 'Currency symbol for displaying amounts'],
        ['show_statistics', '1', 'boolean', 'Whether to show donation statistics section'],
        ['statistics_period_days', '365', 'number', 'Number of days to calculate statistics for'],
        ['hero_default_image', 'assets/images/smile.jpg', 'text', 'Default hero background image'],
        ['cta_default_image', 'assets/images/bill.jpg', 'text', 'Default CTA background image'],
        ['enable_mobile_payments', '1', 'boolean', 'Enable mobile payment methods section'],
        ['page_title_prefix', 'Donate to', 'text', 'Prefix for page titles'],
        ['organization_name', 'Sauti Yetu Foundation', 'text', 'Organization name for display'],
        ['donation_minimum', '1000', 'number', 'Minimum donation amount'],
        ['contact_email', 'info@sautiyetufoundation.org', 'text', 'Contact email for donation inquiries']
    ];

    foreach ($default_settings as $setting) {
        $stmt = $conn->prepare("INSERT INTO donation_page_settings (setting_key, setting_value, setting_type, description) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $setting[0], $setting[1], $setting[2], $setting[3]);
        $stmt->execute();
        $stmt->close();
    }
    
    // Refresh settings
    $settings_result = $conn->query($settings_query);
    if ($settings_result && $settings_result->num_rows > 0) {
        while ($row = $settings_result->fetch_assoc()) {
            $settings[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page Settings - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="contacts.php">
                                <i class="fas fa-envelope"></i> Contact Messages
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="donations.php">
                                <i class="fas fa-heart"></i> Donations
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="donation-content.php">
                                <i class="fas fa-edit"></i> Donation Page Content
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="donation-methods.php">
                                <i class="fas fa-credit-card"></i> Payment Methods
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="bank-settings.php">
                                <i class="fas fa-university"></i> Bank Settings
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="donation-page-settings.php">
                                <i class="fas fa-cogs"></i> Page Settings
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Donation Page Settings</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="../donate.php" target="_blank" class="btn btn-outline-primary">
                            <i class="fas fa-external-link-alt"></i> View Donation Page
                        </a>
                    </div>
                </div>

                <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Settings Form -->
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">General Settings</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="save_settings">
                                    
                                    <?php foreach ($settings as $setting): ?>
                                        <input type="hidden" name="setting_types[<?php echo $setting['setting_key']; ?>]" value="<?php echo $setting['setting_type']; ?>">
                                        
                                        <div class="row mb-3">
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold">
                                                    <?php echo ucwords(str_replace('_', ' ', $setting['setting_key'])); ?>
                                                </label>
                                                <?php if ($setting['description']): ?>
                                                    <div class="form-text"><?php echo htmlspecialchars($setting['description']); ?></div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-md-8">
                                                <?php if ($setting['setting_type'] === 'boolean'): ?>
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" 
                                                               name="settings[<?php echo $setting['setting_key']; ?>]" 
                                                               value="1"
                                                               <?php echo $setting['setting_value'] ? 'checked' : ''; ?>>
                                                    </div>
                                                <?php elseif ($setting['setting_type'] === 'number'): ?>
                                                    <input type="number" class="form-control" 
                                                           name="settings[<?php echo $setting['setting_key']; ?>]" 
                                                           value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                                <?php elseif ($setting['setting_type'] === 'color'): ?>
                                                    <input type="color" class="form-control form-control-color" 
                                                           name="settings[<?php echo $setting['setting_key']; ?>]" 
                                                           value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                                <?php else: ?>
                                                    <input type="text" class="form-control" 
                                                           name="settings[<?php echo $setting['setting_key']; ?>]" 
                                                           value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>

                                    <div class="d-grid mt-4">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save"></i> Save Settings
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Settings Preview -->
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Current Settings</h5>
                            </div>
                            <div class="card-body">
                                <?php foreach ($settings as $setting): ?>
                                    <div class="mb-3">
                                        <h6 class="text-primary"><?php echo ucwords(str_replace('_', ' ', $setting['setting_key'])); ?></h6>
                                        <div class="border-start ps-3">
                                            <?php if ($setting['setting_type'] === 'boolean'): ?>
                                                <span class="badge <?php echo $setting['setting_value'] ? 'bg-success' : 'bg-warning'; ?>">
                                                    <?php echo $setting['setting_value'] ? 'Enabled' : 'Disabled'; ?>
                                                </span>
                                            <?php elseif ($setting['setting_type'] === 'color'): ?>
                                                <div class="d-flex align-items-center">
                                                    <div style="width: 20px; height: 20px; background-color: <?php echo htmlspecialchars($setting['setting_value']); ?>; border: 1px solid #ccc; margin-right: 8px;"></div>
                                                    <code><?php echo htmlspecialchars($setting['setting_value']); ?></code>
                                                </div>
                                            <?php else: ?>
                                                <code><?php echo htmlspecialchars($setting['setting_value']); ?></code>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Quick Actions -->
                        <div class="card mt-3">
                            <div class="card-header">
                                <h5 class="mb-0">Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="../donate.php" target="_blank" class="btn btn-outline-primary">
                                        <i class="fas fa-eye"></i> Preview Donation Page
                                    </a>
                                    <a href="donation-content.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-edit"></i> Edit Page Content
                                    </a>
                                    <a href="donation-methods.php" class="btn btn-outline-info">
                                        <i class="fas fa-credit-card"></i> Manage Payment Methods
                                    </a>
                                    <a href="bank-settings.php" class="btn btn-outline-success">
                                        <i class="fas fa-university"></i> Bank Account Settings
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
    $(document).ready(function() {
        // Add some interactivity or validation if needed
    });
    </script>
</body>
</html>



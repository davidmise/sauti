<?php
/**
 * Donations Settings - Configuration and Content Management
 * Sauti Yetu Foundation Admin Panel
 */

// Include authentication first
require_once 'auth.php';
// Then config and DB
require_once 'config.php';
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

// Check authentication
if (!is_admin_authenticated()) {
    header('Location: login.php');
    exit;
}

$conn = get_db_connection();

// Create donation_settings table if it doesn't exist
$create_settings_table = "CREATE TABLE IF NOT EXISTS donation_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('text', 'textarea', 'number', 'boolean', 'url', 'email') DEFAULT 'text',
    setting_group VARCHAR(50) DEFAULT 'general',
    display_name VARCHAR(255) NOT NULL,
    description TEXT,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_group (setting_group),
    INDEX idx_key (setting_key)
)";
$conn->query($create_settings_table);

// Insert default settings if they don't exist
$default_settings = [
    // General Settings
    ['donation_enabled', '1', 'boolean', 'general', 'Enable Donations', 'Allow donations on the website', 1],
    ['min_donation_amount', '1000', 'number', 'general', 'Minimum Donation Amount (TZS)', 'Minimum amount users can donate', 2],
    ['max_donation_amount', '10000000', 'number', 'general', 'Maximum Donation Amount (TZS)', 'Maximum amount users can donate', 3],
    ['default_currency', 'TZS', 'text', 'general', 'Default Currency', 'Default currency for donations', 4],
    ['donation_goal', '5000000', 'number', 'general', 'Current Campaign Goal (TZS)', 'Target amount for current campaign', 5],
    
    // Payment Methods
    ['mpesa_enabled', '1', 'boolean', 'payment', 'Enable M-Pesa', 'Allow M-Pesa payments', 1],
    ['mpesa_business_shortcode', '174379', 'text', 'payment', 'M-Pesa Business Shortcode', 'Your M-Pesa business shortcode', 2],
    ['mpesa_passkey', '', 'text', 'payment', 'M-Pesa Passkey', 'M-Pesa API passkey', 3],
    ['airtel_enabled', '1', 'boolean', 'payment', 'Enable Airtel Money', 'Allow Airtel Money payments', 4],
    ['bank_transfer_enabled', '1', 'boolean', 'payment', 'Enable Bank Transfer', 'Allow bank transfer donations', 5],
    
    // Bank Details
    ['bank_name', 'CRDB Bank', 'text', 'bank', 'Bank Name', 'Primary bank for donations', 1],
    ['account_name', 'Sauti Yetu Foundation', 'text', 'bank', 'Account Name', 'Bank account holder name', 2],
    ['account_number', '01J1234567890', 'text', 'bank', 'Account Number', 'Bank account number', 3],
    ['swift_code', 'CORUTZTZ', 'text', 'bank', 'SWIFT Code', 'Bank SWIFT code for international transfers', 4],
    
    // Email Settings
    ['donation_notification_email', 'donations@sautiyetu.org', 'email', 'notifications', 'Notification Email', 'Email to receive donation notifications', 1],
    ['send_donor_receipt', '1', 'boolean', 'notifications', 'Send Receipt to Donors', 'Automatically send receipt emails to donors', 2],
    ['send_admin_notification', '1', 'boolean', 'notifications', 'Send Admin Notifications', 'Send notification emails to administrators', 3],
    
    // Content Settings
    ['donation_page_title', 'Support Our Cause', 'text', 'content', 'Donation Page Title', 'Main title on donation page', 1],
    ['donation_page_subtitle', 'Your donation helps us make a difference in the community', 'text', 'content', 'Donation Page Subtitle', 'Subtitle text on donation page', 2],
    ['donation_description', 'Every contribution matters and helps us continue our mission to support education, healthcare, and community development.', 'textarea', 'content', 'Donation Description', 'Main description text', 3],
    ['thank_you_message', 'Thank you for your generous donation! Your support makes a real difference.', 'textarea', 'content', 'Thank You Message', 'Message shown after successful donation', 4]
];

foreach ($default_settings as $setting) {
    $check_stmt = $conn->prepare("SELECT id FROM donation_settings WHERE setting_key = ?");
    $check_stmt->bind_param("s", $setting[0]);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows === 0) {
        $insert_stmt = $conn->prepare("INSERT INTO donation_settings (setting_key, setting_value, setting_type, setting_group, display_name, description, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $insert_stmt->bind_param("ssssssi", $setting[0], $setting[1], $setting[2], $setting[3], $setting[4], $setting[5], $setting[6]);
        $insert_stmt->execute();
        $insert_stmt->close();
    }
    $check_stmt->close();
}

// Handle form submission
if ($_POST && isset($_POST['update_settings'])) {
    $success_count = 0;
    $error_count = 0;
    
    foreach ($_POST as $key => $value) {
        if ($key !== 'update_settings') {
            $stmt = $conn->prepare("UPDATE donation_settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?");
            $stmt->bind_param("ss", $value, $key);
            if ($stmt->execute()) {
                $success_count++;
            } else {
                $error_count++;
            }
            $stmt->close();
        }
    }
    
    if ($error_count === 0) {
        $success_message = "Settings updated successfully! ($success_count settings saved)";
    } else {
        $error_message = "Some settings could not be updated. $success_count succeeded, $error_count failed.";
    }
}

// Get current settings grouped
$settings_query = "SELECT * FROM donation_settings ORDER BY setting_group, sort_order, display_name";
$settings_result = $conn->query($settings_query);
$settings = [];
while ($row = $settings_result->fetch_assoc()) {
    $settings[$row['setting_group']][] = $row;
}

$conn->close();

// Page variables
$page_title = "Donations Settings - " . ADMIN_TITLE;
?>

<?php include 'components/head.php'; ?>
<?php include 'components/header.php'; ?>
<?php include 'components/sidebar.php'; ?>

<!--**********************************
    Content body start
***********************************-->
<div class="content-body">
    <div class="container-fluid mt-3">
        <!-- Page Header -->
        <div class="row page-titles mx-0">
            <div class="col p-md-0">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="donations.php">Donations</a></li>
                    <li class="breadcrumb-item active">Settings</li>
                </ol>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>Success!</strong> <?php echo htmlspecialchars($success_message); ?>
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
        <?php endif; ?>

        <!-- Settings Form -->
        <form method="POST" id="settingsForm">
            <div class="row">
                <!-- General Settings -->
                <?php if (isset($settings['general'])): ?>
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">General Settings</h4>
                        </div>
                        <div class="card-body">
                            <?php foreach ($settings['general'] as $setting): ?>
                            <div class="form-group">
                                <label for="<?php echo $setting['setting_key']; ?>">
                                    <?php echo htmlspecialchars($setting['display_name']); ?>
                                </label>
                                <?php if ($setting['setting_type'] === 'boolean'): ?>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" 
                                               id="<?php echo $setting['setting_key']; ?>" 
                                               name="<?php echo $setting['setting_key']; ?>" 
                                               value="1" <?php echo $setting['setting_value'] ? 'checked' : ''; ?>>
                                        <label class="custom-control-label" for="<?php echo $setting['setting_key']; ?>"></label>
                                    </div>
                                <?php elseif ($setting['setting_type'] === 'textarea'): ?>
                                    <textarea class="form-control" id="<?php echo $setting['setting_key']; ?>" 
                                              name="<?php echo $setting['setting_key']; ?>" rows="3"><?php echo htmlspecialchars($setting['setting_value']); ?></textarea>
                                <?php elseif ($setting['setting_type'] === 'number'): ?>
                                    <input type="number" class="form-control" id="<?php echo $setting['setting_key']; ?>" 
                                           name="<?php echo $setting['setting_key']; ?>" 
                                           value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                <?php else: ?>
                                    <input type="<?php echo $setting['setting_type']; ?>" class="form-control" 
                                           id="<?php echo $setting['setting_key']; ?>" 
                                           name="<?php echo $setting['setting_key']; ?>" 
                                           value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                <?php endif; ?>
                                <?php if ($setting['description']): ?>
                                <small class="form-text text-muted"><?php echo htmlspecialchars($setting['description']); ?></small>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Payment Methods -->
                <?php if (isset($settings['payment'])): ?>
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Payment Methods</h4>
                        </div>
                        <div class="card-body">
                            <?php foreach ($settings['payment'] as $setting): ?>
                            <div class="form-group">
                                <label for="<?php echo $setting['setting_key']; ?>">
                                    <?php echo htmlspecialchars($setting['display_name']); ?>
                                </label>
                                <?php if ($setting['setting_type'] === 'boolean'): ?>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" 
                                               id="<?php echo $setting['setting_key']; ?>" 
                                               name="<?php echo $setting['setting_key']; ?>" 
                                               value="1" <?php echo $setting['setting_value'] ? 'checked' : ''; ?>>
                                        <label class="custom-control-label" for="<?php echo $setting['setting_key']; ?>"></label>
                                    </div>
                                <?php else: ?>
                                    <input type="<?php echo $setting['setting_type']; ?>" class="form-control" 
                                           id="<?php echo $setting['setting_key']; ?>" 
                                           name="<?php echo $setting['setting_key']; ?>" 
                                           value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                <?php endif; ?>
                                <?php if ($setting['description']): ?>
                                <small class="form-text text-muted"><?php echo htmlspecialchars($setting['description']); ?></small>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="row">
                <!-- Bank Details -->
                <?php if (isset($settings['bank'])): ?>
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Bank Details</h4>
                        </div>
                        <div class="card-body">
                            <?php foreach ($settings['bank'] as $setting): ?>
                            <div class="form-group">
                                <label for="<?php echo $setting['setting_key']; ?>">
                                    <?php echo htmlspecialchars($setting['display_name']); ?>
                                </label>
                                <input type="<?php echo $setting['setting_type']; ?>" class="form-control" 
                                       id="<?php echo $setting['setting_key']; ?>" 
                                       name="<?php echo $setting['setting_key']; ?>" 
                                       value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                <?php if ($setting['description']): ?>
                                <small class="form-text text-muted"><?php echo htmlspecialchars($setting['description']); ?></small>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Notification Settings -->
                <?php if (isset($settings['notifications'])): ?>
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Notification Settings</h4>
                        </div>
                        <div class="card-body">
                            <?php foreach ($settings['notifications'] as $setting): ?>
                            <div class="form-group">
                                <label for="<?php echo $setting['setting_key']; ?>">
                                    <?php echo htmlspecialchars($setting['display_name']); ?>
                                </label>
                                <?php if ($setting['setting_type'] === 'boolean'): ?>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" 
                                               id="<?php echo $setting['setting_key']; ?>" 
                                               name="<?php echo $setting['setting_key']; ?>" 
                                               value="1" <?php echo $setting['setting_value'] ? 'checked' : ''; ?>>
                                        <label class="custom-control-label" for="<?php echo $setting['setting_key']; ?>"></label>
                                    </div>
                                <?php else: ?>
                                    <input type="<?php echo $setting['setting_type']; ?>" class="form-control" 
                                           id="<?php echo $setting['setting_key']; ?>" 
                                           name="<?php echo $setting['setting_key']; ?>" 
                                           value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                <?php endif; ?>
                                <?php if ($setting['description']): ?>
                                <small class="form-text text-muted"><?php echo htmlspecialchars($setting['description']); ?></small>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Content Settings -->
            <?php if (isset($settings['content'])): ?>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Donation Page Content</h4>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach ($settings['content'] as $setting): ?>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="<?php echo $setting['setting_key']; ?>">
                                            <?php echo htmlspecialchars($setting['display_name']); ?>
                                        </label>
                                        <?php if ($setting['setting_type'] === 'textarea'): ?>
                                            <textarea class="form-control" id="<?php echo $setting['setting_key']; ?>" 
                                                      name="<?php echo $setting['setting_key']; ?>" rows="4"><?php echo htmlspecialchars($setting['setting_value']); ?></textarea>
                                        <?php else: ?>
                                            <input type="<?php echo $setting['setting_type']; ?>" class="form-control" 
                                                   id="<?php echo $setting['setting_key']; ?>" 
                                                   name="<?php echo $setting['setting_key']; ?>" 
                                                   value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                        <?php endif; ?>
                                        <?php if ($setting['description']): ?>
                                        <small class="form-text text-muted"><?php echo htmlspecialchars($setting['description']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Submit Button -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body text-center">
                            <button type="submit" name="update_settings" class="btn btn-primary btn-lg px-5">
                                <i class="fa fa-save"></i> Update Settings
                            </button>
                            <a href="donations.php" class="btn btn-secondary btn-lg px-5 ml-3">
                                <i class="fa fa-arrow-left"></i> Back to Donations
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
<!--**********************************
    Content body end
***********************************-->

<script>
$(document).ready(function() {
    // Handle boolean settings (checkboxes)
    $('input[type="checkbox"]').on('change', function() {
        if ($(this).is(':checked')) {
            $(this).val('1');
        } else {
            // Add a hidden input with value 0 when unchecked
            if (!$(this).siblings('input[type="hidden"]').length) {
                $(this).after('<input type="hidden" name="' + $(this).attr('name') + '" value="0">');
            }
        }
    });
    
    // Initialize existing unchecked checkboxes
    $('input[type="checkbox"]:not(:checked)').each(function() {
        if (!$(this).siblings('input[type="hidden"]').length) {
            $(this).after('<input type="hidden" name="' + $(this).attr('name') + '" value="0">');
        }
    });
    
    // Form validation
    $('#settingsForm').on('submit', function(e) {
        var minAmount = parseInt($('#min_donation_amount').val());
        var maxAmount = parseInt($('#max_donation_amount').val());
        
        if (minAmount >= maxAmount) {
            e.preventDefault();
            alert('Minimum donation amount must be less than maximum donation amount.');
            return false;
        }
        
        var email = $('#donation_notification_email').val();
        if (email && !isValidEmail(email)) {
            e.preventDefault();
            alert('Please enter a valid notification email address.');
            return false;
        }
        
        return true;
    });
    
    function isValidEmail(email) {
        var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
});
</script>

<?php include 'components/footer.php'; ?>

<?php
/**
 * System Settings Management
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

// Include database config
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

// Include image helper
require_once __DIR__ . '/includes/image-helper.php';

$message = '';
$error = '';

// Get database connection
$conn = get_db_connection();
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!has_permission('settings.edit')) { 
        require_permission('settings.edit'); 
    }
    
    $action = $_POST['action'] ?? '';
    
    if ($action === 'delete_image') {
        // Handle image deletion
        $setting_key = $_POST['setting_key'] ?? '';
        if (!empty($setting_key)) {
            // Get current filename
            $stmt = $conn->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
            $stmt->bind_param("s", $setting_key);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $current_file = $row['setting_value'];
                
                // Delete file
                $imageHelper = new ImageHelper();
                if ($imageHelper->deleteImage($current_file)) {
                    // Clear database value
                    $update_stmt = $conn->prepare("UPDATE site_settings SET setting_value = '', updated_at = NOW() WHERE setting_key = ?");
                    $update_stmt->bind_param("s", $setting_key);
                    
                    if ($update_stmt->execute()) {
                        $message = "Image deleted successfully.";
                    } else {
                        $error = "Failed to update database after deleting image.";
                    }
                    $update_stmt->close();
                } else {
                    $error = "Failed to delete image file.";
                }
            }
            $stmt->close();
        }
    } elseif ($action === 'update_settings') {
        $updated_count = 0;
        $errors = [];
        
        foreach ($_POST as $key => $value) {
            if (strpos($key, 'setting_') === 0) {
                $setting_key = substr($key, 8); // Remove 'setting_' prefix
                
                // Get setting type for validation
                $type_query = $conn->prepare("SELECT setting_type FROM site_settings WHERE setting_key = ?");
                $type_query->bind_param("s", $setting_key);
                $type_query->execute();
                $type_result = $type_query->get_result();
                
                if ($type_row = $type_result->fetch_assoc()) {
                    $setting_type = $type_row['setting_type'];
                    
                    // Basic validation based on type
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
                    
                        // Update setting (non-file)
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

        // Handle file uploads (separate from $_POST loop)
        if (!empty($_FILES)) {
            $imageHelper = new ImageHelper();
            
            foreach ($_FILES as $input_name => $file_info) {
                if (strpos($input_name, 'setting_') !== 0) continue;
                $setting_key = substr($input_name, 8);

                // Only process if file uploaded
                if (!isset($file_info['tmp_name']) || empty($file_info['tmp_name'])) continue;

                // Determine image type
                $image_type = 'default';
                if (strpos($setting_key, 'logo') !== false) {
                    $image_type = 'logo';
                } elseif (strpos($setting_key, 'favicon') !== false) {
                    $image_type = 'favicon';
                }

                // Process upload with resizing
                $result = $imageHelper->processUpload($file_info, $image_type, $setting_key);
                
                if ($result['success']) {
                    // Get current file to delete old one
                    $stmt = $conn->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
                    $stmt->bind_param("s", $setting_key);
                    $stmt->execute();
                    $current_result = $stmt->get_result();
                    
                    if ($current_row = $current_result->fetch_assoc()) {
                        $old_file = $current_row['setting_value'];
                        if (!empty($old_file)) {
                            $imageHelper->deleteImage($old_file);
                        }
                    }
                    $stmt->close();
                    
                    // Update DB record for this setting
                    $update_stmt = $conn->prepare("UPDATE site_settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?");
                    $update_stmt->bind_param('ss', $result['filename'], $setting_key);
                    
                    if ($update_stmt->execute()) {
                        $updated_count++;
                    } else {
                        $errors[] = "Failed to save setting for {$setting_key}: " . $update_stmt->error;
                    }
                    $update_stmt->close();
                } else {
                    $errors[] = "Error uploading {$setting_key}: " . $result['error'];
                }
            }
        }        if (empty($errors)) {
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
                        <p class="mb-0">Manage website settings and configuration</p>
                    </div>
                </div>
                <div class="col-sm-6 p-md-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">Settings</a></li>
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

            <!-- Settings Form -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <h4 class="card-title">Website Configuration</h4>
                            <p class="text-muted">Configure your website settings and preferences</p>

                            <form method="POST" id="settingsForm" enctype="multipart/form-data">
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
                                            <a class="nav-link <?php echo $first ? 'active' : ''; ?>" data-toggle="tab" href="#<?php echo $category; ?>">
                                                <i class="fa <?php echo $icon; ?>"></i> <?php echo ucfirst($category); ?>
                                            </a>
                                        </li>
                                        <?php 
                                            $first = false;
                                        endforeach; 
                                        ?>
                                    </ul>

                                    <!-- Tab Content -->
                                    <div class="tab-content">
                                        <?php 
                                        $first = true;
                                        foreach ($settings_by_category as $category => $category_settings): 
                                        ?>
                                        <div class="tab-pane fade <?php echo $first ? 'show active' : ''; ?>" id="<?php echo $category; ?>">
                                            <div class="row">
                                                <?php foreach ($category_settings as $setting): ?>
                                                <div class="col-md-6 mb-3">
                                                    <div class="form-group <?php echo $setting['setting_type'] === 'boolean' ? 'setting-card p-3 border rounded' : ''; ?>">
                                                        <?php if ($setting['setting_type'] !== 'boolean'): ?>
                                                        <label class="form-label">
                                                            <?php echo htmlspecialchars($setting['display_name']); ?>
                                                            <?php if ($setting['is_required']): ?>
                                                            <span class="text-danger">*</span>
                                                            <?php endif; ?>
                                                        </label>
                                                        <?php endif; ?>
                                                        
                                                        <?php if ($setting['setting_type'] === 'textarea'): ?>
                                                        <textarea 
                                                            class="form-control" 
                                                            name="setting_<?php echo $setting['setting_key']; ?>"
                                                            rows="3"
                                                            <?php echo $setting['is_required'] ? 'required' : ''; ?>
                                                        ><?php echo htmlspecialchars($setting['setting_value']); ?></textarea>
                                                        
                                                        <?php elseif ($setting['setting_type'] === 'boolean'): ?>
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <div class="setting-info">
                                                                <h6 class="mb-1 font-weight-bold text-dark">
                                                                    <?php echo htmlspecialchars($setting['display_name']); ?>
                                                                    <?php if ($setting['is_required']): ?>
                                                                    <span class="text-danger">*</span>
                                                                    <?php endif; ?>
                                                                </h6>
                                                                <small class="text-muted">
                                                                    <?php echo $setting['description'] ?: 'Enable this feature'; ?>
                                                                </small>
                                                            </div>
                                                            <div class="custom-toggle">
                                                                <input 
                                                                    type="hidden" 
                                                                    name="setting_<?php echo $setting['setting_key']; ?>" 
                                                                    value="false"
                                                                >
                                                                <input 
                                                                    type="checkbox" 
                                                                    name="setting_<?php echo $setting['setting_key']; ?>"
                                                                    value="true"
                                                                    id="setting_<?php echo $setting['setting_key']; ?>"
                                                                    class="custom-toggle-input"
                                                                    <?php echo ($setting['setting_value'] === 'true') ? 'checked' : ''; ?>
                                                                >
                                                                <label class="custom-toggle-label" for="setting_<?php echo $setting['setting_key']; ?>">
                                                                    <i class="toggle-icon fa fa-toggle-off"></i>
                                                                </label>
                                                            </div>
                                                        </div>
                                                        
                                                        <?php elseif ($setting['setting_type'] === 'color'): ?>
                                                        <input 
                                                            type="color" 
                                                            class="form-control form-control-color" 
                                                            name="setting_<?php echo $setting['setting_key']; ?>"
                                                            value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                                        >
                                                        
                                                        <?php elseif ($setting['setting_type'] === 'file'): ?>
                                                        <?php
                                                            // show current preview if exists
                                                            $current_file = $setting['setting_value'];
                                                            $imageHelper = new ImageHelper();
                                                            $preview_url = $current_file ? $imageHelper->getImageUrl($current_file) : '';
                                                        ?>
                                                        <div class="file-upload-container">
                                                            <div class="row">
                                                                <div class="col-md-8">
                                                                    <input 
                                                                        type="file" 
                                                                        accept="image/*" 
                                                                        class="form-control-file" 
                                                                        name="setting_<?php echo $setting['setting_key']; ?>" 
                                                                        id="setting_<?php echo $setting['setting_key']; ?>_file"
                                                                    >
                                                                    <?php if ($setting['description']): ?>
                                                                    <small class="form-text text-muted"><?php echo htmlspecialchars($setting['description']); ?></small>
                                                                    <?php endif; ?>
                                                                </div>
                                                                <div class="col-md-4 text-center">
                                                                    <div class="image-preview-container" style="position: relative;">
                                                                        <img 
                                                                            src="<?php echo $preview_url ?: get_admin_image_url('placeholder.png'); ?>" 
                                                                            alt="preview" 
                                                                            id="preview_<?php echo $setting['setting_key']; ?>" 
                                                                            class="img-thumbnail"
                                                                            style="height:64px; width:auto; max-width: 100%;"
                                                                        >
                                                                        <?php if ($current_file): ?>
                                                                        <button 
                                                                            type="button" 
                                                                            class="btn btn-sm btn-danger delete-image-btn" 
                                                                            data-setting-key="<?php echo $setting['setting_key']; ?>"
                                                                            style="position: absolute; top: -5px; right: -5px; border-radius: 50%; width: 20px; height: 20px; padding: 0; font-size: 10px;"
                                                                            title="Delete image"
                                                                        >×</button>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                    <?php if ($current_file): ?>
                                                                    <small class="text-muted d-block mt-1">
                                                                        Current: <?php echo htmlspecialchars($current_file); ?>
                                                                    </small>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <script>
                                                        document.addEventListener('DOMContentLoaded', function(){
                                                            var input = document.getElementById('setting_<?php echo $setting['setting_key']; ?>_file');
                                                            var preview = document.getElementById('preview_<?php echo $setting['setting_key']; ?>');
                                                            if (input) {
                                                                input.addEventListener('change', function(e){
                                                                    var file = this.files[0];
                                                                    if (!file) return;
                                                                    
                                                                    // Validate file size (3MB)
                                                                    if (file.size > 3 * 1024 * 1024) {
                                                                        alert('File size must be less than 3MB');
                                                                        this.value = '';
                                                                        return;
                                                                    }
                                                                    
                                                                    // Validate file type
                                                                    if (!file.type.match(/^image\/(jpeg|png|gif|webp)$/)) {
                                                                        alert('Please select a valid image file (JPEG, PNG, GIF, or WebP)');
                                                                        this.value = '';
                                                                        return;
                                                                    }
                                                                    
                                                                    var reader = new FileReader();
                                                                    reader.onload = function(ev){ 
                                                                        preview.src = ev.target.result;
                                                                        // Hide delete button for new uploads
                                                                        var deleteBtn = preview.parentNode.querySelector('.delete-image-btn');
                                                                        if (deleteBtn) deleteBtn.style.display = 'none';
                                                                    };
                                                                    reader.readAsDataURL(file);
                                                                });
                                                            }
                                                        });
                                                        </script>
                                                        <?php else: ?>
                                                        <input 
                                                            type="<?php echo $setting['setting_type']; ?>" 
                                                            class="form-control" 
                                                            name="setting_<?php echo $setting['setting_key']; ?>"
                                                            value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                                            <?php echo $setting['is_required'] ? 'required' : ''; ?>
                                                        >
                                                        <?php endif; ?>
                                                        
                                                        <?php if ($setting['description']): ?>
                                                        <small class="form-text text-muted">
                                                            <?php echo htmlspecialchars($setting['description']); ?>
                                                        </small>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                        <?php 
                                            $first = false;
                                        endforeach; 
                                        ?>
                                    </div>
                                </div>

                                <!-- Submit Button -->
                                <div class="mt-4">
                                    <?php if (has_permission('settings.edit')): ?>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa fa-save"></i> Save Settings
                                    </button>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-secondary ml-2" onclick="location.reload()">
                                        <i class="fa fa-refresh"></i> Reset
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include_once 'components/footer.php'; ?>

    <script>
    $(document).ready(function() {
        // Form validation
        $('#settingsForm').on('submit', function(e) {
            let isValid = true;
            
            // Validate required fields
            $(this).find('[required]').each(function() {
                if (!$(this).val().trim()) {
                    isValid = false;
                    $(this).addClass('is-invalid');
                } else {
                    $(this).removeClass('is-invalid');
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields.');
            }
        });
        
        // Handle image deletion
        $('.delete-image-btn').on('click', function(e) {
            e.preventDefault();
            var settingKey = $(this).data('setting-key');
            var previewImg = $('#preview_' + settingKey);
            var deleteBtn = $(this);
            
            if (confirm('Are you sure you want to delete this image? This action cannot be undone.')) {
                // Create and submit a form to delete the image
                var form = $('<form>', {
                    method: 'POST',
                    action: window.location.href
                });
                
                form.append($('<input>', {
                    type: 'hidden',
                    name: 'action',
                    value: 'delete_image'
                }));
                
                form.append($('<input>', {
                    type: 'hidden',
                    name: 'setting_key',
                    value: settingKey
                }));
                
                $('body').append(form);
                form.submit();
            }
        });
        
        // Custom toggle functionality with single icon
        $('.custom-toggle-input').on('change', function() {
            var $this = $(this);
            var $icon = $this.next('label').find('.toggle-icon');
            var $card = $this.closest('.setting-card');
            
            if ($this.is(':checked')) {
                $icon.removeClass('fa-toggle-off').addClass('fa-toggle-on');
                $card.addClass('setting-enabled').removeClass('setting-disabled');
            } else {
                $icon.removeClass('fa-toggle-on').addClass('fa-toggle-off');
                $card.addClass('setting-disabled').removeClass('setting-enabled');
            }
        });

        // Initialize toggle states
        $('.custom-toggle-input').each(function() {
            var $this = $(this);
            var $icon = $this.next('label').find('.toggle-icon');
            var $card = $this.closest('.setting-card');
            
            if ($this.is(':checked')) {
                $icon.removeClass('fa-toggle-off').addClass('fa-toggle-on');
                $card.addClass('setting-enabled');
            } else {
                $icon.removeClass('fa-toggle-on').addClass('fa-toggle-off');
                $card.addClass('setting-disabled');
            }
        });

        // Tab persistence - remember active tab after page refresh
        var activeTab = localStorage.getItem('activeSettingsTab');
        if (activeTab) {
            $('.nav-tabs a[href="' + activeTab + '"]').tab('show');
        }
        
        // Save active tab to localStorage when tab is clicked
        $('.nav-tabs a').on('shown.bs.tab', function (e) {
            localStorage.setItem('activeSettingsTab', $(e.target).attr('href'));
        });
    });
    </script>
    
    <!-- Custom CSS for better styling -->
    <style>
    .file-upload-container {
        border: 2px dashed #e9ecef;
        border-radius: 8px;
        padding: 15px;
        background: #f8f9fa;
        transition: all 0.3s ease;
    }
    
    .file-upload-container:hover {
        border-color: #667eea;
        background: #f0f2ff;
    }
    
    .image-preview-container {
        min-height: 64px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    /* Custom checkbox/switch styling */
    .form-check {
        padding-left: 0;
    }
    
    /* Setting cards for toggle switches */
    .setting-card {
        transition: all 0.3s ease;
        background: #ffffff;
        border: 1px solid #e3e6f0 !important;
    }
    
    .setting-card.setting-enabled {
        background: linear-gradient(135deg, #f8f9ff 0%, #e8ecff 100%);
        border-color: #667eea !important;
        box-shadow: 0 2px 8px rgba(102, 126, 234, 0.15);
    }
    
    .setting-card.setting-disabled {
        background: #f8f9fa;
        border-color: #dee2e6 !important;
    }
    
    .setting-card .setting-info h6 {
        margin-bottom: 4px;
        color: #2c2c54;
    }
    
    .setting-card.setting-enabled .setting-info h6 {
        color: #667eea;
    }
    
    .setting-card .setting-info small {
        font-size: 0.75rem;
        line-height: 1.2;
    }
    
    /* Custom Toggle Styling */
    .custom-toggle {
        position: relative;
    }
    
    .custom-toggle-input {
        display: none;
    }
    
    .custom-toggle-label {
        cursor: pointer;
        margin: 0;
        display: inline-block;
    }
    
    .toggle-icon {
        font-size: 2rem;
        color: #dee2e6;
        transition: all 0.3s ease;
    }
    
    .custom-toggle-input:checked + .custom-toggle-label .toggle-icon {
        color: #667eea;
    }
    
    .toggle-icon.fa-toggle-off {
        color: #dee2e6;
    }
    
    .toggle-icon.fa-toggle-on {
        color: #667eea;
    }
    
    .custom-toggle-label:hover .toggle-icon {
        transform: scale(1.1);
    }
    
    /* Delete button styling */
    .delete-image-btn {
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        line-height: 1;
    }
    
    .delete-image-btn:hover {
        background-color: #dc3545 !important;
        transform: scale(1.1);
    }
    
    /* Tab styling improvements */
    .nav-tabs .nav-link {
        border-radius: 8px 8px 0 0;
        transition: all 0.15s ease-in-out;
    }
    
    .nav-tabs .nav-link.active {
        background-color: #667eea;
        color: white;
        border-color: #667eea;
    }
    
    .nav-tabs .nav-link:hover:not(.active) {
        background-color: rgba(102, 126, 234, 0.1);
        border-color: transparent;
    }
    </style>
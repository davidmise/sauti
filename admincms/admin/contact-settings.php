<?php
/**
 * Contact Settings - Manage Contact Page Content and Information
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

// Handle form submissions
$success_message = '';
$error_message = '';

// Handle contact page content update
if ($_POST && isset($_POST['update_page_content'])) {
    $page_title = trim($_POST['page_title']);
    $hero_section = trim($_POST['hero_section']);
    $intro_content = trim($_POST['intro_content']);
    $location_content = trim($_POST['location_content']);
    $map_embed = trim($_POST['map_embed']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Validation
    if (empty($page_title)) {
        $error_message = "Page title is required.";
    } else {
        // Check if contact_page record exists
        $check_stmt = $conn->prepare("SELECT id FROM contact_page LIMIT 1");
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        $exists = $result->fetch_assoc();
        $check_stmt->close();
        
        if ($exists) {
            // Update existing record
            $stmt = $conn->prepare("UPDATE contact_page SET page_title = ?, hero_section = ?, intro_content = ?, location_content = ?, map_embed = ?, is_active = ?, updated_at = NOW()");
            $stmt->bind_param("sssssi", $page_title, $hero_section, $intro_content, $location_content, $map_embed, $is_active);
        } else {
            // Insert new record
            $stmt = $conn->prepare("INSERT INTO contact_page (page_title, hero_section, intro_content, location_content, map_embed, is_active) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssi", $page_title, $hero_section, $intro_content, $location_content, $map_embed, $is_active);
        }
        
        if ($stmt->execute()) {
            $success_message = "Contact page content updated successfully!";
        } else {
            $error_message = "Error updating contact page content.";
        }
        $stmt->close();
    }
}

// Handle contact information update
if ($_POST && isset($_POST['update_contact_info'])) {
    $organization_name = trim($_POST['organization_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $website = trim($_POST['website']);
    $social_facebook = trim($_POST['social_facebook']);
    $social_twitter = trim($_POST['social_twitter']);
    $social_instagram = trim($_POST['social_instagram']);
    $social_linkedin = trim($_POST['social_linkedin']);
    $business_hours = trim($_POST['business_hours']);
    $additional_info = trim($_POST['additional_info']);
    $is_active = isset($_POST['contact_is_active']) ? 1 : 0;
    
    // Validation
    if (empty($organization_name) || empty($email)) {
        $error_message = "Organization name and email are required.";
    } else {
        // Check if contact_info record exists
        $check_stmt = $conn->prepare("SELECT id FROM contact_info WHERE is_active = 1 LIMIT 1");
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        $exists = $result->fetch_assoc();
        $check_stmt->close();
        
        if ($exists) {
            // Update existing record
            $stmt = $conn->prepare("UPDATE contact_info SET organization_name = ?, email = ?, phone = ?, address = ?, website = ?, social_facebook = ?, social_twitter = ?, social_instagram = ?, social_linkedin = ?, business_hours = ?, additional_info = ?, is_active = ?, updated_at = NOW() WHERE is_active = 1");
            $stmt->bind_param("sssssssssssi", $organization_name, $email, $phone, $address, $website, $social_facebook, $social_twitter, $social_instagram, $social_linkedin, $business_hours, $additional_info, $is_active);
        } else {
            // Insert new record
            $stmt = $conn->prepare("INSERT INTO contact_info (organization_name, email, phone, address, website, social_facebook, social_twitter, social_instagram, social_linkedin, business_hours, additional_info, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssssssi", $organization_name, $email, $phone, $address, $website, $social_facebook, $social_twitter, $social_instagram, $social_linkedin, $business_hours, $additional_info, $is_active);
        }
        
        if ($stmt->execute()) {
            $success_message = "Contact information updated successfully!";
        } else {
            $error_message = "Error updating contact information.";
        }
        $stmt->close();
    }
}

// Get current contact page content
$page_data = null;
$page_stmt = $conn->prepare("SELECT * FROM contact_page LIMIT 1");
$page_stmt->execute();
$page_result = $page_stmt->get_result();
if ($page_result->num_rows > 0) {
    $page_data = $page_result->fetch_assoc();
}
$page_stmt->close();

// Get current contact information
$contact_data = null;
$contact_stmt = $conn->prepare("SELECT * FROM contact_info WHERE is_active = 1 LIMIT 1");
$contact_stmt->execute();
$contact_result = $contact_stmt->get_result();
if ($contact_result->num_rows > 0) {
    $contact_data = $contact_result->fetch_assoc();
}
$contact_stmt->close();

$conn->close();

// Page variables
$page_title = "Contact Settings - " . ADMIN_TITLE;
$additional_css = [get_admin_plugin_url('summernote', 'dist/summernote.css'),
    'assets/css/emergency-fix.css'];
$additional_js = [
    get_admin_plugin_url('summernote', 'dist/summernote.min.js')
];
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
                    <li class="breadcrumb-item"><a href="contacts.php">Contacts</a></li>
                    <li class="breadcrumb-item active">Settings</li>
                </ol>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>Success!</strong> <?php echo htmlspecialchars($success_message); ?>
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
        <?php endif; ?>

        <!-- Contact Page Settings -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Contact Page Content</h4>
                        <p class="text-muted mb-0">Manage the content displayed on your contact page</p>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="pageContentForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="page_title">Page Title: <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="page_title" name="page_title" 
                                               value="<?php echo htmlspecialchars($page_data['page_title'] ?? 'Contact Us'); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>&nbsp;</label>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" 
                                                   <?php echo ($page_data['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="is_active">
                                                Active (Display contact page to visitors)
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="hero_section">Hero Section Content:</label>
                                <textarea class="form-control summernote" id="hero_section" name="hero_section" rows="4"><?php echo htmlspecialchars($page_data['hero_section'] ?? 'Get in touch with us. We\'d love to hear from you and learn how we can work together to make a positive impact.'); ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="intro_content">Introduction Content:</label>
                                <textarea class="form-control summernote" id="intro_content" name="intro_content" rows="6"><?php echo htmlspecialchars($page_data['intro_content'] ?? 'Have questions about our programs, want to get involved, or looking to partner with us? We welcome all inquiries and are committed to responding promptly to your messages.'); ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="location_content">Location & Visit Information:</label>
                                <textarea class="form-control summernote" id="location_content" name="location_content" rows="4"><?php echo htmlspecialchars($page_data['location_content'] ?? 'Visit us at our offices during business hours or schedule an appointment to meet with our team.'); ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="map_embed">Google Maps Embed Code:</label>
                                <textarea class="form-control" id="map_embed" name="map_embed" rows="3" 
                                          placeholder='<iframe src="https://www.google.com/maps/embed..." width="100%" height="300" frameborder="0" allowfullscreen></iframe>'><?php echo htmlspecialchars($page_data['map_embed'] ?? ''); ?></textarea>
                                <small class="form-text text-muted">Paste the Google Maps embed iframe code here to display your location.</small>
                            </div>

                            <button type="submit" name="update_page_content" class="btn btn-primary btn-lg">
                                <i class="fa fa-save"></i> Update Page Content
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Information Settings -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Contact Information</h4>
                        <p class="text-muted mb-0">Manage your organization's contact details displayed throughout the site</p>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="contactInfoForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="organization_name">Organization Name: <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="organization_name" name="organization_name" 
                                               value="<?php echo htmlspecialchars($contact_data['organization_name'] ?? 'Sauti Yetu Foundation'); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="email">Primary Email: <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($contact_data['email'] ?? ''); ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="phone">Phone Number:</label>
                                        <input type="text" class="form-control" id="phone" name="phone" 
                                               value="<?php echo htmlspecialchars($contact_data['phone'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="website">Website URL:</label>
                                        <input type="url" class="form-control" id="website" name="website" 
                                               value="<?php echo htmlspecialchars($contact_data['website'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="address">Physical Address:</label>
                                <textarea class="form-control" id="address" name="address" rows="3"><?php echo htmlspecialchars($contact_data['address'] ?? ''); ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="business_hours">Business Hours:</label>
                                <textarea class="form-control" id="business_hours" name="business_hours" rows="3"><?php echo htmlspecialchars($contact_data['business_hours'] ?? 'Monday - Friday: 9:00 AM - 5:00 PM\nSaturday: 9:00 AM - 12:00 PM\nSunday: Closed'); ?></textarea>
                            </div>

                            <!-- Social Media Links -->
                            <div class="row">
                                <div class="col-12">
                                    <h5 class="border-bottom pb-2 mb-3">Social Media Links</h5>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="social_facebook"><i class="fa fa-facebook text-primary"></i> Facebook URL:</label>
                                        <input type="url" class="form-control" id="social_facebook" name="social_facebook" 
                                               value="<?php echo htmlspecialchars($contact_data['social_facebook'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="social_twitter"><i class="fa fa-twitter text-info"></i> Twitter URL:</label>
                                        <input type="url" class="form-control" id="social_twitter" name="social_twitter" 
                                               value="<?php echo htmlspecialchars($contact_data['social_twitter'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="social_instagram"><i class="fa fa-instagram text-danger"></i> Instagram URL:</label>
                                        <input type="url" class="form-control" id="social_instagram" name="social_instagram" 
                                               value="<?php echo htmlspecialchars($contact_data['social_instagram'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="social_linkedin"><i class="fa fa-linkedin text-primary"></i> LinkedIn URL:</label>
                                        <input type="url" class="form-control" id="social_linkedin" name="social_linkedin" 
                                               value="<?php echo htmlspecialchars($contact_data['social_linkedin'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="additional_info">Additional Information:</label>
                                <textarea class="form-control summernote" id="additional_info" name="additional_info" rows="4"><?php echo htmlspecialchars($contact_data['additional_info'] ?? ''); ?></textarea>
                            </div>

                            <div class="form-check mb-3">
                                <input type="checkbox" class="form-check-input" id="contact_is_active" name="contact_is_active" 
                                       <?php echo ($contact_data['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="contact_is_active">
                                    Active (Display this contact information on the site)
                                </label>
                            </div>

                            <button type="submit" name="update_contact_info" class="btn btn-success btn-lg">
                                <i class="fa fa-save"></i> Update Contact Information
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <a href="contact-messages.php" class="btn btn-info btn-block">
                                    <i class="fa fa-envelope"></i> View Messages
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="contact-messages.php?status=unread" class="btn btn-warning btn-block">
                                    <i class="fa fa-exclamation-circle"></i> Unread Messages
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="../contact.php" target="_blank" class="btn btn-success btn-block">
                                    <i class="fa fa-eye"></i> Preview Contact Page
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="contacts.php" class="btn btn-secondary btn-block">
                                    <i class="fa fa-cogs"></i> Contact Management
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!--**********************************
    Content body end
***********************************-->

<style>
/* Responsive fixes for contact settings */
@media (max-width: 768px) {
    /* Form inputs responsive adjustments */
    .form-control,
    .form-control:focus {
        font-size: 16px; /* Prevent zoom on mobile */
        height: auto;
        min-height: 44px; /* Touch-friendly minimum */
    }
    
    .form-control.summernote {
        min-height: auto;
    }
    
    textarea.form-control {
        min-height: 100px;
    }
    
    /* Button responsive adjustments */
    .btn-lg {
        padding: 0.75rem 1.5rem;
        font-size: 1rem;
        width: 100%;
        margin-bottom: 1rem;
    }
    
    /* Quick actions responsive */
    .row .col-md-3 {
        margin-bottom: 0.5rem;
    }
    
    .btn-block {
        width: 100%;
        margin-bottom: 0.5rem;
        padding: 0.75rem 1rem;
        font-size: 0.875rem;
    }
    
    .btn-block i {
        margin-right: 0.5rem;
    }
    
    /* Card adjustments */
    .card-body {
        padding: 1rem;
    }
    
    .card-header {
        padding: 0.75rem 1rem;
    }
    
    /* Form row adjustments */
    .row .col-md-6 {
        margin-bottom: 0.5rem;
    }
    
    /* Summernote responsive */
    .note-editor.note-frame {
        border: 1px solid #ced4da;
    }
    
    .note-toolbar {
        background-color: #f8f9fa;
        border-bottom: 1px solid #ced4da;
        padding: 0.5rem;
    }
    
    .note-btn-group .note-btn {
        padding: 0.25rem 0.5rem;
        font-size: 0.875rem;
    }
    
    /* Alert adjustments */
    .alert {
        font-size: 0.875rem;
        padding: 0.75rem 1rem;
    }
    
    /* Breadcrumb adjustments */
    .breadcrumb {
        font-size: 0.875rem;
        padding: 0.5rem 0;
    }
}

@media (max-width: 576px) {
    /* Extra small devices */
    .container-fluid {
        padding-left: 15px;
        padding-right: 15px;
    }
    
    .card {
        margin-bottom: 1rem;
    }
    
    .card-body {
        padding: 0.75rem;
    }
    
    .form-group {
        margin-bottom: 1rem;
    }
    
    .form-group label {
        font-size: 0.875rem;
        margin-bottom: 0.25rem;
    }
    
    /* Quick actions stack vertically */
    .row .col-md-3 {
        flex: 0 0 100%;
        max-width: 100%;
    }
    
    /* Smaller buttons on mobile */
    .btn-lg {
        font-size: 0.9rem;
        padding: 0.65rem 1rem;
    }
    
    .btn-block {
        font-size: 0.8rem;
        padding: 0.6rem 0.8rem;
    }
    
    /* Adjust page title */
    .page-titles h1,
    .page-titles .breadcrumb-item {
        font-size: 0.875rem;
    }
    
    /* Summernote mobile adjustments */
    .note-editor.note-frame .note-editing-area {
        min-height: 120px;
    }
    
    .note-toolbar .note-btn-group {
        margin-right: 0.25rem;
        margin-bottom: 0.25rem;
    }
    
    .note-btn {
        padding: 0.2rem 0.4rem !important;
        font-size: 0.75rem !important;
    }
}

/* Additional touch-friendly improvements */
@media (hover: none) and (pointer: coarse) {
    /* Touch devices */
    .btn {
        min-height: 44px;
        padding: 0.6rem 1rem;
    }
    
    .form-control {
        min-height: 44px;
        padding: 0.75rem;
    }
    
    .form-check-input {
        width: 1.2rem;
        height: 1.2rem;
    }
    
    .form-check-label {
        padding-left: 0.5rem;
        line-height: 1.4;
    }
}

/* Fix for Summernote responsiveness */
.note-editor .note-toolbar {
    flex-wrap: wrap;
}

.note-editor .note-toolbar .note-btn-group {
    margin-right: 0.25rem;
    margin-bottom: 0.25rem;
}

/* Ensure proper button spacing in quick actions */
.btn-block + .btn-block {
    margin-top: 0.5rem;
}

@media (min-width: 769px) {
    .btn-block + .btn-block {
        margin-top: 0;
    }
}
</style>

<script>
$(document).ready(function() {
    // Initialize Summernote for rich text editing
    $('.summernote').summernote({
        height: 150,
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'italic', 'underline']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['insert', ['link']],
            ['view', ['codeview']]
        ]
    });
    
    // Form validation
    $('#pageContentForm').on('submit', function(e) {
        var pageTitle = $('#page_title').val().trim();
        if (!pageTitle) {
            e.preventDefault();
            alert('Please enter a page title.');
            return false;
        }
    });
    
    $('#contactInfoForm').on('submit', function(e) {
        var orgName = $('#organization_name').val().trim();
        var email = $('#email').val().trim();
        
        if (!orgName) {
            e.preventDefault();
            alert('Please enter the organization name.');
            return false;
        }
        
        if (!email) {
            e.preventDefault();
            alert('Please enter the primary email address.');
            return false;
        }
        
        // Basic email validation
        var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            e.preventDefault();
            alert('Please enter a valid email address.');
            return false;
        }
    });
});
</script>

<?php include 'components/footer.php'; ?>

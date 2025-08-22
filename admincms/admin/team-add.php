<?php
/**
 * Team Management - Add/Edit Team Member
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

// Get team member ID if editing
$member_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$is_edit = $member_id > 0;

// Initialize variables
$member = [
    'name' => '',
    'position' => '',
    'bio' => '',
    'department' => '',
    'display_order' => 0,
    'is_active' => 1,
    'image_path' => '',
    'facebook_url' => '',
    'instagram_url' => '',
    'linkedin_url' => '',
    'twitter_url' => '',
    'youtube_url' => ''
];

// If editing, load existing member data
if ($is_edit) {
    $conn = get_db_connection();
    $stmt = $conn->prepare("SELECT * FROM team_members WHERE id = ?");
    $stmt->bind_param("i", $member_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $existing_member = $result->fetch_assoc();
    
    if (!$existing_member) {
        header('Location: team.php?error=Member not found');
        exit;
    }
    
    $member = $existing_member;
    $stmt->close();
    $conn->close();
}

// Get available departments from existing team members
$conn = get_db_connection();
$dept_result = $conn->query("SELECT DISTINCT department FROM team_members WHERE department != '' ORDER BY department");
$departments = [];
if ($dept_result) {
    while ($row = $dept_result->fetch_assoc()) {
        $departments[] = $row['department'];
    }
}

// Get next display order
$order_result = $conn->query("SELECT MAX(display_order) as max_order FROM team_members");
$max_order = $order_result ? $order_result->fetch_assoc()['max_order'] : 0;
$next_order = $max_order + 1;
$conn->close();

// Handle form submission
if ($_POST) {
    $name = trim($_POST['name']);
    $position = trim($_POST['position']);
    $bio = trim($_POST['bio']);
    $department = trim($_POST['department']);
    $display_order = (int)$_POST['display_order'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $facebook_url = trim($_POST['facebook_url']);
    $instagram_url = trim($_POST['instagram_url']);
    $linkedin_url = trim($_POST['linkedin_url']);
    $twitter_url = trim($_POST['twitter_url']);
    $youtube_url = trim($_POST['youtube_url']);
    
    $errors = [];
    
    // Validate required fields
    if (empty($name)) {
        $errors[] = "Name is required.";
    }
    if (empty($position)) {
        $errors[] = "Position is required.";
    }
    if (empty($department)) {
        $errors[] = "Department is required.";
    }
    
    // Handle image upload
    $image_path = $member['image_path']; // Keep existing image by default
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = dirname(dirname(__DIR__)) . '/public/assets/images/';
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($_FILES['image']['type'], $allowed_types)) {
            $errors[] = "Invalid image type. Please upload JPG, PNG, GIF, or WebP files only.";
        } elseif ($_FILES['image']['size'] > $max_size) {
            $errors[] = "Image file is too large. Please upload files smaller than 5MB.";
        } else {
            // Generate unique filename
            $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = 'team_' . time() . '_' . uniqid() . '.' . strtolower($extension);
            $upload_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                // Remove old image if exists
                // Only unlink if the file exists on the filesystem
                if (!empty($member['image_path']) && file_exists($upload_dir . $member['image_path'])) {
                    unlink($upload_dir . $member['image_path']);
                }
                $image_path = $filename;
            } else {
                $errors[] = "Failed to upload image.";
            }
        }
    } elseif (!$is_edit) {
        // Image required for new members
        $errors[] = "Team member image is required.";
    }
    
    // Validate URLs
    $url_fields = ['facebook_url', 'instagram_url', 'linkedin_url', 'twitter_url', 'youtube_url'];
    foreach ($url_fields as $field) {
        if (!empty($$field) && !filter_var($$field, FILTER_VALIDATE_URL)) {
            $errors[] = ucfirst(str_replace('_url', '', $field)) . " URL is not valid.";
        }
    }
    
    if (empty($errors)) {
        $conn = get_db_connection();
        
        if ($is_edit) {
            // Update existing member
            $stmt = $conn->prepare("UPDATE team_members SET 
                name = ?, position = ?, bio = ?, department = ?, display_order = ?, 
                is_active = ?, image_path = ?, facebook_url = ?, instagram_url = ?, 
                linkedin_url = ?, twitter_url = ?, youtube_url = ?, updated_at = NOW() 
                WHERE id = ?");
            $stmt->bind_param("ssssisssssssi", 
                $name, $position, $bio, $department, $display_order, 
                $is_active, $image_path, $facebook_url, $instagram_url, 
                $linkedin_url, $twitter_url, $youtube_url, $member_id);
        } else {
            // Insert new member
            $stmt = $conn->prepare("INSERT INTO team_members 
                (name, position, bio, department, display_order, is_active, image_path, 
                 facebook_url, instagram_url, linkedin_url, twitter_url, youtube_url) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssisssssss", 
                $name, $position, $bio, $department, $display_order, 
                $is_active, $image_path, $facebook_url, $instagram_url, 
                $linkedin_url, $twitter_url, $youtube_url);
        }
        
        if ($stmt->execute()) {
            $success_message = $is_edit ? "Team member updated successfully!" : "Team member added successfully!";
            if (!$is_edit) {
                $member_id = $conn->insert_id;
            }
            
            // Redirect after successful save
            header('Location: team.php?success=' . urlencode($success_message));
            exit;
        } else {
            $errors[] = "Database error: " . $conn->error;
        }
        
        $stmt->close();
        $conn->close();
    }
}

// Page variables
$page_title = ($is_edit ? "Edit" : "Add") . " Team Member - " . ADMIN_TITLE;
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
                    <li class="breadcrumb-item"><a href="team.php">Team Management</a></li>
                    <li class="breadcrumb-item active"><?php echo $is_edit ? 'Edit' : 'Add'; ?> Team Member</li>
                </ol>
            </div>
        </div>

        <!-- Error Messages -->
        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Please fix the following errors:</strong>
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
        <?php endif; ?>

        <div class="row">
            <!-- Form Column -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title"><?php echo $is_edit ? 'Edit' : 'Add New'; ?> Team Member</h4>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data" id="teamForm">
                            <div class="form-group">
                                <label for="name">Full Name *</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo htmlspecialchars($member['name']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="position">Position/Title *</label>
                                <input type="text" class="form-control" id="position" name="position" 
                                       value="<?php echo htmlspecialchars($member['position']); ?>" 
                                       placeholder="e.g., Executive Director, Program Manager" required>
                            </div>

                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label for="department">Department *</label>
                                        <input type="text" class="form-control" id="department" name="department" 
                                               value="<?php echo htmlspecialchars($member['department']); ?>" 
                                               list="departmentList" required>
                                        <datalist id="departmentList">
                                            <?php foreach ($departments as $dept): ?>
                                                <option value="<?php echo htmlspecialchars($dept); ?>">
                                            <?php endforeach; ?>
                                        </datalist>
                                        <small class="form-text text-muted">
                                            Start typing to see existing departments or enter a new one.
                                        </small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="display_order">Display Order</label>
                                        <input type="number" class="form-control" id="display_order" name="display_order" 
                                               value="<?php echo $member['display_order'] ?: $next_order; ?>" min="1">
                                        <small class="form-text text-muted">Lower numbers appear first</small>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="image">Team Member Photo <?php echo $is_edit ? '' : '*'; ?></label>
                                <input type="file" class="form-control-file" id="image" name="image" accept="image/*">
                                <?php if (!empty($member['image_path'])): ?>
                                <div class="mt-2">
                                    <img src="../assets/images/<?php echo htmlspecialchars($member['image_path']); ?>" 
                                         alt="Current photo" class="img-thumbnail" style="max-width: 150px;">
                                    <small class="d-block text-muted">Current photo (upload new to replace)</small>
                                </div>
                                <?php endif; ?>
                                <small class="form-text text-muted">
                                    Recommended: Square image, at least 300x300px. Max size: 5MB. Formats: JPG, PNG, GIF, WebP
                                </small>
                            </div>

                            <div class="form-group">
                                <label for="bio">Biography</label>
                                <textarea class="form-control" id="bio" name="bio" rows="6"><?php echo htmlspecialchars($member['bio']); ?></textarea>
                                <small class="form-text text-muted">Brief background about the team member</small>
                            </div>

                            <div class="form-check mb-4">
                                <input type="checkbox" class="form-check-input" id="is_active" name="is_active" 
                                       <?php echo $member['is_active'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_active">
                                    Active (visible on website)
                                </label>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Social Media Links -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Social Media Links</h5>
                        <small class="text-muted">Optional - Add social media profiles</small>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="socialForm">
                            <div class="form-group">
                                <label for="facebook_url">
                                    <i class="fa fa-facebook text-primary"></i> Facebook URL
                                </label>
                                <input type="url" class="form-control" id="facebook_url" name="facebook_url" 
                                       value="<?php echo htmlspecialchars($member['facebook_url']); ?>"
                                       placeholder="https://facebook.com/profile">
                            </div>

                            <div class="form-group">
                                <label for="instagram_url">
                                    <i class="fa fa-instagram text-danger"></i> Instagram URL
                                </label>
                                <input type="url" class="form-control" id="instagram_url" name="instagram_url" 
                                       value="<?php echo htmlspecialchars($member['instagram_url']); ?>"
                                       placeholder="https://instagram.com/profile">
                            </div>

                            <div class="form-group">
                                <label for="linkedin_url">
                                    <i class="fa fa-linkedin text-info"></i> LinkedIn URL
                                </label>
                                <input type="url" class="form-control" id="linkedin_url" name="linkedin_url" 
                                       value="<?php echo htmlspecialchars($member['linkedin_url']); ?>"
                                       placeholder="https://linkedin.com/in/profile">
                            </div>

                            <div class="form-group">
                                <label for="twitter_url">
                                    <i class="fa fa-twitter text-primary"></i> Twitter URL
                                </label>
                                <input type="url" class="form-control" id="twitter_url" name="twitter_url" 
                                       value="<?php echo htmlspecialchars($member['twitter_url']); ?>"
                                       placeholder="https://twitter.com/profile">
                            </div>

                            <div class="form-group">
                                <label for="youtube_url">
                                    <i class="fa fa-youtube text-danger"></i> YouTube URL
                                </label>
                                <input type="url" class="form-control" id="youtube_url" name="youtube_url" 
                                       value="<?php echo htmlspecialchars($member['youtube_url']); ?>"
                                       placeholder="https://youtube.com/channel/...">
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Preview Column -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Live Preview</h5>
                    </div>
                    <div class="card-body">
                        <div id="memberPreview" class="text-center">
                            <div class="member-photo mb-3">
                                <?php if (!empty($member['image_path'])): ?>
                                    <img src="../assets/images/<?php echo htmlspecialchars($member['image_path']); ?>" 
                                         alt="Member photo" class="img-fluid rounded-circle" 
                                         style="width: 150px; height: 150px; object-fit: cover;" id="previewImage">
                                <?php else: ?>
                                    <div class="placeholder-image bg-light rounded-circle mx-auto d-flex align-items-center justify-content-center" 
                                         style="width: 150px; height: 150px;" id="previewImage">
                                        <i class="fa fa-user fa-3x text-muted"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <h4 id="previewName" class="mb-1"><?php echo htmlspecialchars($member['name']) ?: 'Team Member Name'; ?></h4>
                            <p id="previewPosition" class="text-muted mb-2"><?php echo htmlspecialchars($member['position']) ?: 'Position'; ?></p>
                            <p id="previewDepartment" class="badge badge-secondary mb-3"><?php echo htmlspecialchars($member['department']) ?: 'Department'; ?></p>
                            <p id="previewBio" class="small text-muted"><?php echo nl2br(htmlspecialchars(substr($member['bio'], 0, 200))); ?><?php echo strlen($member['bio']) > 200 ? '...' : ''; ?></p>
                            
                            <div id="previewSocial" class="mt-3">
                                <!-- Social links will be updated by JavaScript -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="card">
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <button type="submit" form="teamForm" class="btn btn-primary btn-lg">
                                <i class="fa fa-save"></i> <?php echo $is_edit ? 'Update' : 'Save'; ?> Team Member
                            </button>
                            <a href="team.php" class="btn btn-secondary">
                                <i class="fa fa-arrow-left"></i> Back to Team Management
                            </a>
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

<script>
$(document).ready(function() {
    // Initialize Summernote for bio
    $('#bio').summernote({
        height: 150,
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'italic', 'underline', 'clear']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['insert', ['link']],
            ['view', ['fullscreen', 'codeview']]
        ]
    });
    
    // Live preview updates
    function updatePreview() {
        const name = $('#name').val() || 'Team Member Name';
        const position = $('#position').val() || 'Position';
        const department = $('#department').val() || 'Department';
        const bio = $('#bio').val() || '';
        
        $('#previewName').text(name);
        $('#previewPosition').text(position);
        $('#previewDepartment').text(department);
        $('#previewBio').html(bio.substring(0, 200) + (bio.length > 200 ? '...' : ''));
        
        // Update social links
        updateSocialPreview();
    }
    
    function updateSocialPreview() {
        const socialLinks = [];
        const platforms = [
            {field: 'facebook_url', icon: 'fa-facebook', class: 'btn-primary'},
            {field: 'instagram_url', icon: 'fa-instagram', class: 'btn-danger'},
            {field: 'linkedin_url', icon: 'fa-linkedin', class: 'btn-info'},
            {field: 'twitter_url', icon: 'fa-twitter', class: 'btn-primary'},
            {field: 'youtube_url', icon: 'fa-youtube', class: 'btn-danger'}
        ];
        
        platforms.forEach(function(platform) {
            const url = $('#' + platform.field).val();
            if (url) {
                socialLinks.push(
                    '<a href="' + url + '" target="_blank" class="btn btn-sm ' + platform.class + ' mr-1">' +
                    '<i class="fa ' + platform.icon + '"></i></a>'
                );
            }
        });
        
        $('#previewSocial').html(socialLinks.join(''));
    }
    
    // Image preview
    $('#image').on('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#previewImage').html(
                    '<img src="' + e.target.result + '" alt="Preview" class="img-fluid rounded-circle" ' +
                    'style="width: 150px; height: 150px; object-fit: cover;">'
                );
            };
            reader.readAsDataURL(file);
        }
    });
    
    // Bind preview updates
    $('#name, #position, #department').on('input', updatePreview);
    $('#bio').on('summernote.change', updatePreview);
    $('input[name$="_url"]').on('input', updateSocialPreview);
    
    // Form validation
    $('#teamForm').on('submit', function(e) {
        const name = $('#name').val().trim();
        const position = $('#position').val().trim();
        const department = $('#department').val().trim();
        
        if (!name || !position || !department) {
            e.preventDefault();
            alert('Please fill in all required fields (Name, Position, Department).');
            return false;
        }
        
        // Validate URLs
        const urlFields = ['facebook_url', 'instagram_url', 'linkedin_url', 'twitter_url', 'youtube_url'];
        let invalidUrl = false;
        
        urlFields.forEach(function(field) {
            const url = $('#' + field).val();
            if (url && !isValidUrl(url)) {
                invalidUrl = true;
                $('#' + field).addClass('is-invalid');
            } else {
                $('#' + field).removeClass('is-invalid');
            }
        });
        
        if (invalidUrl) {
            e.preventDefault();
            alert('Please enter valid URLs for social media links.');
            return false;
        }
    });
    
    function isValidUrl(url) {
        try {
            new URL(url);
            return true;
        } catch {
            return false;
        }
    }
    
    // Initial preview update
    updatePreview();
});
</script>

<?php include 'components/footer.php'; ?>

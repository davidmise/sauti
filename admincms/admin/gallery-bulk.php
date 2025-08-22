<?php
/**
 * Gallery Bulk Upload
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

// Get available categories
$conn = get_db_connection();
$cat_result = $conn->query("SELECT DISTINCT category FROM gallery_images WHERE category != '' ORDER BY category");
$categories = [];
if ($cat_result) {
    while ($row = $cat_result->fetch_assoc()) {
        $categories[] = $row['category'];
    }
}

// Get next display order
$order_result = $conn->query("SELECT MAX(display_order) as max_order FROM gallery_images");
$max_order = $order_result ? $order_result->fetch_assoc()['max_order'] : 0;
$conn->close();

// Handle bulk upload
if ($_POST && isset($_FILES['images'])) {
    $category = trim($_POST['category']);
    $start_order = (int)$_POST['start_order'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $errors = [];
    $success_count = 0;
    
    if (empty($category)) {
        $errors[] = "Category is required for all images.";
    }
    
    if (empty($errors) && !empty($_FILES['images']['name'][0])) {
        $upload_dir = dirname(dirname(__DIR__)) . '/public/assets/images/gallery/';
        
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $conn = get_db_connection();
        
        foreach ($_FILES['images']['name'] as $key => $filename) {
            if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $max_size = 10 * 1024 * 1024; // 10MB
                
                if (in_array($_FILES['images']['type'][$key], $allowed_types) && 
                    $_FILES['images']['size'][$key] <= $max_size) {
                    
                    // Generate filename and title
                    $extension = pathinfo($filename, PATHINFO_EXTENSION);
                    $new_filename = 'gallery_' . time() . '_' . uniqid() . '.' . strtolower($extension);
                    $upload_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['images']['tmp_name'][$key], $upload_path)) {
                        // Generate title from filename
                        $title = ucwords(str_replace(['_', '-'], ' ', pathinfo($filename, PATHINFO_FILENAME)));
                        
                        // Insert into database
                        $stmt = $conn->prepare("INSERT INTO gallery_images 
                            (title, category, display_order, is_active, image_path) 
                            VALUES (?, ?, ?, ?, ?)");
                        $image_path = 'gallery/' . $new_filename;
                        $display_order = $start_order + $success_count;
                        
                        $stmt->bind_param("ssiis", $title, $category, $display_order, $is_active, $image_path);
                        
                        if ($stmt->execute()) {
                            $success_count++;
                        } else {
                            $errors[] = "Failed to save: " . $filename;
                        }
                        $stmt->close();
                    } else {
                        $errors[] = "Failed to upload: " . $filename;
                    }
                } else {
                    $errors[] = "Invalid file: " . $filename . " (check type/size)";
                }
            } elseif ($_FILES['images']['error'][$key] !== UPLOAD_ERR_NO_FILE) {
                $errors[] = "Upload error for: " . $filename;
            }
        }
        
        $conn->close();
        
        if ($success_count > 0) {
            $success_message = "Successfully uploaded {$success_count} images!";
        }
    }
}

$page_title = "Bulk Upload Gallery Images - " . ADMIN_TITLE;
$additional_css = ['assets/css/emergency-fix.css'];
$additional_js = [];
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
                    <li class="breadcrumb-item"><a href="gallery.php">Gallery Management</a></li>
                    <li class="breadcrumb-item active">Bulk Upload</li>
                </ol>
            </div>
        </div>

        <!-- Messages -->
        <?php if (isset($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>Success!</strong> <?php echo htmlspecialchars($success_message); ?>
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Errors occurred:</strong>
            <ul class="mb-0 mt-2">
                <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Bulk Upload Images</h4>
                        <small class="text-muted">Upload multiple gallery images at once</small>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data" id="bulkUploadForm">
                            <div class="form-group">
                                <label for="images">Select Images *</label>
                                <input type="file" class="form-control-file" id="images" name="images[]" 
                                       accept="image/*" multiple required>
                                <small class="form-text text-muted">
                                    Select multiple images. Max 10MB each. Formats: JPG, PNG, GIF, WebP
                                </small>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="category">Category *</label>
                                        <input type="text" class="form-control" id="category" name="category" 
                                               list="categoryList" required>
                                        <datalist id="categoryList">
                                            <option value="community">Community</option>
                                            <option value="education">Education</option>
                                            <option value="events">Events</option>
                                            <option value="programs">Programs</option>
                                            <option value="outreach">Outreach</option>
                                            <option value="advocacy">Advocacy</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?php echo htmlspecialchars($cat); ?>">
                                            <?php endforeach; ?>
                                        </datalist>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="start_order">Starting Display Order</label>
                                        <input type="number" class="form-control" id="start_order" name="start_order" 
                                               value="<?php echo $max_order + 1; ?>" min="1">
                                        <small class="form-text text-muted">Images will be numbered sequentially from this value</small>
                                    </div>
                                </div>
                            </div>

                            <div class="form-check mb-4">
                                <input type="checkbox" class="form-check-input" id="is_active" name="is_active" checked>
                                <label class="form-check-label" for="is_active">
                                    Make all images active (visible on website)
                                </label>
                            </div>

                            <div class="form-group">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fa fa-upload"></i> Upload Images
                                </button>
                                <a href="gallery.php" class="btn btn-secondary ml-2">
                                    <i class="fa fa-arrow-left"></i> Back to Gallery
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Upload Preview -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Upload Preview</h5>
                    </div>
                    <div class="card-body">
                        <div id="imagePreview">
                            <div class="text-center text-muted py-4">
                                <i class="fa fa-images fa-3x mb-3"></i>
                                <p>Select images to see preview</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Upload Guidelines -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="card-title">Upload Guidelines</h6>
                    </div>
                    <div class="card-body">
                        <h6><i class="fa fa-info-circle text-info"></i> Tips for Bulk Upload</h6>
                        <ul class="small mb-3">
                            <li>Name files descriptively before uploading</li>
                            <li>Group related images in the same category</li>
                            <li>Consider the display order sequence</li>
                            <li>Use consistent image sizes when possible</li>
                            <li>Compress large images for faster upload</li>
                        </ul>

                        <h6><i class="fa fa-cog text-secondary"></i> Technical Limits</h6>
                        <ul class="small">
                            <li><strong>Max file size:</strong> 10MB per image</li>
                            <li><strong>Formats:</strong> JPG, PNG, GIF, WebP</li>
                            <li><strong>Recommended:</strong> 1200px width or larger</li>
                            <li><strong>Upload limit:</strong> Process up to 50 files</li>
                        </ul>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="card-title">Quick Actions</h6>
                    </div>
                    <div class="card-body">
                        <a href="gallery.php" class="btn btn-outline-primary btn-block btn-sm mb-2">
                            <i class="fa fa-list"></i> View All Images
                        </a>
                        <a href="gallery-add.php" class="btn btn-outline-success btn-block btn-sm mb-2">
                            <i class="fa fa-plus"></i> Add Single Image
                        </a>
                        <a href="gallery-categories.php" class="btn btn-outline-info btn-block btn-sm">
                            <i class="fa fa-tags"></i> Manage Categories
                        </a>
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
    // Image preview functionality
    $('#images').on('change', function(e) {
        const files = e.target.files;
        const preview = $('#imagePreview');
        
        if (files.length > 0) {
            let html = '<div class="row">';
            
            for (let i = 0; i < Math.min(files.length, 6); i++) {
                const file = files[i];
                if (file.type.startsWith('image/')) {
                    html += '<div class="col-6 mb-2">' +
                        '<div class="card">' +
                        '<div class="card-body p-2 text-center">' +
                        '<small class="text-truncate d-block">' + file.name + '</small>' +
                        '<small class="text-muted">' + (file.size / 1024 / 1024).toFixed(1) + 'MB</small>' +
                        '</div>' +
                        '</div>' +
                        '</div>';
                }
            }
            
            if (files.length > 6) {
                html += '<div class="col-12 text-center">' +
                    '<small class="text-muted">... and ' + (files.length - 6) + ' more images</small>' +
                    '</div>';
            }
            
            html += '</div>' +
                '<div class="mt-2 text-center">' +
                '<strong>' + files.length + '</strong> images selected' +
                '</div>';
            
            preview.html(html);
        } else {
            preview.html('<div class="text-center text-muted py-4">' +
                '<i class="fa fa-images fa-3x mb-3"></i>' +
                '<p>Select images to see preview</p>' +
                '</div>');
        }
    });
    
    // Form validation
    $('#bulkUploadForm').on('submit', function(e) {
        const files = $('#images')[0].files;
        const category = $('#category').val().trim();
        
        if (files.length === 0) {
            e.preventDefault();
            alert('Please select at least one image to upload.');
            return false;
        }
        
        if (!category) {
            e.preventDefault();
            alert('Please enter a category for the images.');
            return false;
        }
        
        // Check file sizes
        let oversized = false;
        const maxSize = 10 * 1024 * 1024; // 10MB
        
        for (let i = 0; i < files.length; i++) {
            if (files[i].size > maxSize) {
                oversized = true;
                break;
            }
        }
        
        if (oversized) {
            e.preventDefault();
            alert('Some files are too large. Maximum size is 10MB per image.');
            return false;
        }
        
        // Show loading state
        $(this).find('button[type="submit"]').prop('disabled', true)
            .html('<i class="fa fa-spinner fa-spin"></i> Uploading...');
    });
});
</script>

<?php include 'components/footer.php'; ?>

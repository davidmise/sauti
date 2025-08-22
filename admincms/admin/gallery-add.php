<?php
/**
 * Gallery Management - Add/Edit Gallery Image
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

// Get image ID if editing
$image_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$is_edit = $image_id > 0;

// Initialize variables
$image = [
    'title' => '',
    'description' => '',
    'category' => '',
    'display_order' => 0,
    'is_active' => 1,
    'image_path' => ''
];

// If editing, load existing image data
if ($is_edit) {
    $conn = get_db_connection();
    $stmt = $conn->prepare("SELECT * FROM gallery_images WHERE id = ?");
    $stmt->bind_param("i", $image_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $existing_image = $result->fetch_assoc();
    
    if (!$existing_image) {
        header('Location: gallery.php?error=Image not found');
        exit;
    }
    
    $image = $existing_image;
    $stmt->close();
    $conn->close();
}

// Get available categories from existing images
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
$next_order = $max_order + 1;
$conn->close();

// Handle form submission
if ($_POST) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category = trim($_POST['category']);
    $display_order = (int)$_POST['display_order'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $errors = [];
    
    // Validate required fields
    if (empty($title)) {
        $errors[] = "Image title is required.";
    }
    if (empty($category)) {
        $errors[] = "Category is required.";
    }
    
    // Handle image upload
    $image_path = $image['image_path']; // Keep existing image by default
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = dirname(dirname(__DIR__)) . '/public/assets/images/gallery/';
        
        // Create gallery directory if it doesn't exist
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 10 * 1024 * 1024; // 10MB
        
        if (!in_array($_FILES['image']['type'], $allowed_types)) {
            $errors[] = "Invalid image type. Please upload JPG, PNG, GIF, or WebP files only.";
        } elseif ($_FILES['image']['size'] > $max_size) {
            $errors[] = "Image file is too large. Please upload files smaller than 10MB.";
        } else {
            // Generate unique filename
            $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = 'gallery_' . time() . '_' . uniqid() . '.' . strtolower($extension);
            $upload_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                // Remove old image if exists
                // Remove old image only if it exists on disk
                $oldPath = dirname(dirname(__DIR__)) . '/public/assets/images/' . ($image['image_path'] ?? '');
                if (!empty($image['image_path']) && file_exists($oldPath)) {
                    unlink($oldPath);
                }
                $image_path = 'gallery/' . $filename;
            } else {
                $errors[] = "Failed to upload image.";
            }
        }
    } elseif (!$is_edit) {
        // Image required for new gallery items
        $errors[] = "Image file is required.";
    }
    
    if (empty($errors)) {
        $conn = get_db_connection();
        
        if ($is_edit) {
            // Update existing image
            $stmt = $conn->prepare("UPDATE gallery_images SET 
                title = ?, description = ?, category = ?, display_order = ?, 
                is_active = ?, image_path = ? 
                WHERE id = ?");
            $stmt->bind_param("sssissi", 
                $title, $description, $category, $display_order, 
                $is_active, $image_path, $image_id);
        } else {
            // Insert new image
            $stmt = $conn->prepare("INSERT INTO gallery_images 
                (title, description, category, display_order, is_active, image_path) 
                VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssiss", 
                $title, $description, $category, $display_order, 
                $is_active, $image_path);
        }
        
        if ($stmt->execute()) {
            $success_message = $is_edit ? "Gallery image updated successfully!" : "Gallery image added successfully!";
            if (!$is_edit) {
                $image_id = $conn->insert_id;
            }
            
            // Redirect after successful save
            header('Location: gallery.php?success=' . urlencode($success_message));
            exit;
        } else {
            $errors[] = "Database error: " . $conn->error;
        }
        
        $stmt->close();
        $conn->close();
    }
}

// Page variables
$page_title = ($is_edit ? "Edit" : "Add") . " Gallery Image - " . ADMIN_TITLE;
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
                    <li class="breadcrumb-item"><a href="gallery.php">Gallery Management</a></li>
                    <li class="breadcrumb-item active"><?php echo $is_edit ? 'Edit' : 'Add'; ?> Gallery Image</li>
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
                        <h4 class="card-title"><?php echo $is_edit ? 'Edit' : 'Add New'; ?> Gallery Image</h4>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data" id="galleryForm">
                            <div class="form-group">
                                <label for="title">Image Title *</label>
                                <input type="text" class="form-control" id="title" name="title" 
                                       value="<?php echo htmlspecialchars($image['title']); ?>" 
                                       placeholder="Enter a descriptive title for the image" required>
                            </div>

                            <div class="form-group">
                                <label for="image">Image File <?php echo $is_edit ? '' : '*'; ?></label>
                                <input type="file" class="form-control-file" id="image" name="image" accept="image/*">
                                <?php if (!empty($image['image_path'])): ?>
                                <div class="mt-2">
                                    <img src="../assets/images/<?php echo htmlspecialchars($image['image_path']); ?>" 
                                         alt="Current image" class="img-thumbnail" style="max-width: 300px;">
                                    <small class="d-block text-muted">Current image (upload new to replace)</small>
                                </div>
                                <?php endif; ?>
                                <small class="form-text text-muted">
                                    Recommended: High quality images, at least 800px wide. Max size: 10MB. Formats: JPG, PNG, GIF, WebP
                                </small>
                            </div>

                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label for="category">Category *</label>
                                        <input type="text" class="form-control" id="category" name="category" 
                                               value="<?php echo htmlspecialchars($image['category']); ?>" 
                                               list="categoryList" required>
                                        <datalist id="categoryList">
                                            <option value="community">Community</option>
                                            <option value="education">Education</option>
                                            <option value="events">Events</option>
                                            <option value="programs">Programs</option>
                                            <option value="outreach">Outreach</option>
                                            <option value="advocacy">Advocacy</option>
                                            <option value="training">Training</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?php echo htmlspecialchars($cat); ?>">
                                            <?php endforeach; ?>
                                        </datalist>
                                        <small class="form-text text-muted">
                                            Start typing to see existing categories or enter a new one.
                                        </small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="display_order">Display Order</label>
                                        <input type="number" class="form-control" id="display_order" name="display_order" 
                                               value="<?php echo $image['display_order'] ?: $next_order; ?>" min="1">
                                        <small class="form-text text-muted">Lower numbers appear first</small>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="4"><?php echo htmlspecialchars($image['description']); ?></textarea>
                                <small class="form-text text-muted">Optional description or caption for the image</small>
                            </div>

                            <div class="form-check mb-4">
                                <input type="checkbox" class="form-check-input" id="is_active" name="is_active" 
                                       <?php echo $image['is_active'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_active">
                                    Active (visible on website)
                                </label>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Image Guidelines Card -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Image Guidelines</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6><i class="fa fa-check-circle text-success"></i> Best Practices</h6>
                                <ul class="small">
                                    <li>Use high-resolution images (min 800px width)</li>
                                    <li>Ensure images are well-lit and clear</li>
                                    <li>Choose descriptive, meaningful titles</li>
                                    <li>Group similar images using categories</li>
                                    <li>Compress images for faster loading</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6><i class="fa fa-info-circle text-info"></i> Technical Specs</h6>
                                <ul class="small">
                                    <li><strong>Formats:</strong> JPG, PNG, GIF, WebP</li>
                                    <li><strong>Max Size:</strong> 10MB per image</li>
                                    <li><strong>Recommended:</strong> 1200x800px or larger</li>
                                    <li><strong>Aspect Ratio:</strong> 3:2 or 4:3 works best</li>
                                    <li><strong>Categories:</strong> Keep them consistent</li>
                                </ul>
                            </div>
                        </div>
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
                        <div id="imagePreview" class="text-center">
                            <div class="gallery-preview mb-3">
                                <?php if (!empty($image['image_path'])): ?>
                                    <img src="../assets/images/<?php echo htmlspecialchars($image['image_path']); ?>" 
                                         alt="Preview" class="img-fluid rounded" id="previewImg" style="max-height: 250px;">
                                <?php else: ?>
                                    <div class="placeholder-image bg-light rounded d-flex align-items-center justify-content-center" 
                                         style="height: 200px;" id="previewImg">
                                        <i class="fa fa-image fa-3x text-muted"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <h5 id="previewTitle" class="mb-2"><?php echo htmlspecialchars($image['title']) ?: 'Image Title'; ?></h5>
                            <p id="previewCategory" class="badge badge-secondary mb-2"><?php echo htmlspecialchars($image['category']) ?: 'Category'; ?></p>
                            <p id="previewDescription" class="small text-muted"><?php echo htmlspecialchars(substr($image['description'], 0, 100)); ?><?php echo strlen($image['description']) > 100 ? '...' : ''; ?></p>
                            <div id="previewOrder" class="mt-2">
                                <small class="text-muted">Display Order: <span class="badge badge-info"><?php echo $image['display_order'] ?: $next_order; ?></span></small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="card">
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <button type="submit" form="galleryForm" class="btn btn-primary btn-lg">
                                <i class="fa fa-save"></i> <?php echo $is_edit ? 'Update' : 'Save'; ?> Gallery Image
                            </button>
                            <a href="gallery.php" class="btn btn-secondary">
                                <i class="fa fa-arrow-left"></i> Back to Gallery
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Upload Tips -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="card-title">Quick Tips</h6>
                    </div>
                    <div class="card-body">
                        <div class="small">
                            <p><i class="fa fa-lightbulb text-warning"></i> <strong>Photo Tips:</strong></p>
                            <ul class="small mb-2">
                                <li>Natural lighting works best</li>
                                <li>Focus on people and activities</li>
                                <li>Capture genuine moments</li>
                                <li>Show impact and results</li>
                            </ul>
                            <p><i class="fa fa-tags text-info"></i> <strong>Popular Categories:</strong></p>
                            <div class="d-flex flex-wrap">
                                <span class="badge badge-light m-1">community</span>
                                <span class="badge badge-light m-1">education</span>
                                <span class="badge badge-light m-1">events</span>
                                <span class="badge badge-light m-1">programs</span>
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

<script>
$(document).ready(function() {
    // Initialize Summernote for description
    $('#description').summernote({
        height: 120,
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'italic', 'underline', 'clear']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['insert', ['link']],
            ['view', ['codeview']]
        ]
    });
    
    // Live preview updates
    function updatePreview() {
        const title = $('#title').val() || 'Image Title';
        const category = $('#category').val() || 'Category';
        const description = $('#description').val() || '';
        const order = $('#display_order').val() || '<?php echo $next_order; ?>';
        
        $('#previewTitle').text(title);
        $('#previewCategory').text(category);
        $('#previewDescription').html(description.substring(0, 100) + (description.length > 100 ? '...' : ''));
        $('#previewOrder span').text(order);
    }
    
    // Image preview
    $('#image').on('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#previewImg').html(
                    '<img src="' + e.target.result + '" alt="Preview" class="img-fluid rounded" style="max-height: 250px;">'
                );
            };
            reader.readAsDataURL(file);
        }
    });
    
    // Bind preview updates
    $('#title, #category, #display_order').on('input', updatePreview);
    $('#description').on('summernote.change', updatePreview);
    
    // Form validation
    $('#galleryForm').on('submit', function(e) {
        const title = $('#title').val().trim();
        const category = $('#category').val().trim();
        
        if (!title || !category) {
            e.preventDefault();
            alert('Please fill in all required fields (Title, Category).');
            return false;
        }
        
        <?php if (!$is_edit): ?>
        const imageFile = $('#image')[0].files[0];
        if (!imageFile) {
            e.preventDefault();
            alert('Please select an image file to upload.');
            return false;
        }
        <?php endif; ?>
    });
    
    // Initial preview update
    updatePreview();
});
</script>

<?php include 'components/footer.php'; ?>

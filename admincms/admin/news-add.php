<?php
/**
 * News Management - Add/Edit News Article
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
$edit_mode = isset($_GET['id']) && is_numeric($_GET['id']);
$article_id = $edit_mode ? (int)$_GET['id'] : null;
$article_data = [];

// Get article data for editing
if ($edit_mode) {
    $stmt = $conn->prepare("SELECT * FROM news WHERE id = ?");
    $stmt->bind_param("i", $article_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $article_data = $result->fetch_assoc();
    $stmt->close();
    
    if (!$article_data) {
        header('Location: news.php');
        exit;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $excerpt = trim($_POST['excerpt'] ?? '');
    $publish_date = $_POST['publish_date'] ?? date('Y-m-d');
    $is_published = isset($_POST['is_published']) ? 1 : 0;
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $read_more_link = trim($_POST['read_more_link'] ?? '');
    
    // Validation
    $errors = [];
    if (empty($title)) $errors[] = "Title is required.";
    if (empty($content)) $errors[] = "Content is required.";
    if (empty($excerpt)) $errors[] = "Excerpt is required.";
    
    $image_path = $edit_mode ? $article_data['image_path'] : '';
    
    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = dirname(dirname(__DIR__)) . '/public/assets/images/';
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $file_type = $_FILES['image']['type'];
        
        if (!in_array($file_type, $allowed_types)) {
            $errors[] = "Invalid image type. Please upload JPG, PNG, GIF, or WebP images.";
        } else {
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $new_filename = 'news_' . time() . '_' . uniqid() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                // Delete old image if editing
                if ($edit_mode && !empty($article_data['image_path'])) {
                    $old_image = $upload_dir . $article_data['image_path'];
                    // Only unlink if the file exists on the local filesystem
                    if (!empty($old_image) && file_exists($old_image)) {
                        unlink($old_image);
                    }
                }
                $image_path = $new_filename;
            } else {
                $errors[] = "Failed to upload image.";
            }
        }
    } elseif (!$edit_mode) {
        $errors[] = "Image is required for new articles.";
    }
    
    // If no errors, save to database
    if (empty($errors)) {
        if ($edit_mode) {
            // Update existing article
            $stmt = $conn->prepare("UPDATE news SET title=?, content=?, excerpt=?, image_path=?, publish_date=?, is_published=?, is_featured=?, read_more_link=?, updated_at=NOW() WHERE id=?");
            $stmt->bind_param("sssssiisi", $title, $content, $excerpt, $image_path, $publish_date, $is_published, $is_featured, $read_more_link, $article_id);
        } else {
            // Insert new article
            $stmt = $conn->prepare("INSERT INTO news (title, content, excerpt, image_path, publish_date, is_published, is_featured, read_more_link) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssiis", $title, $content, $excerpt, $image_path, $publish_date, $is_published, $is_featured, $read_more_link);
        }
        
        if ($stmt->execute()) {
            $success_message = $edit_mode ? "Article updated successfully!" : "Article created successfully!";
            if (!$edit_mode) {
                $article_id = $conn->insert_id;
            }
        } else {
            $errors[] = "Database error: " . $conn->error;
        }
        $stmt->close();
    }
}

$conn->close();

// Page variables
$page_title = ($edit_mode ? "Edit Article" : "Add New Article") . " - " . ADMIN_TITLE;
$additional_css = [get_admin_plugin_url('summernote', 'summernote.css'),
    'assets/css/emergency-fix.css'];
$additional_js = [
    get_admin_plugin_url('summernote', 'summernote.min.js')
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
                    <li class="breadcrumb-item"><a href="news.php">News Management</a></li>
                    <li class="breadcrumb-item active"><?php echo $edit_mode ? 'Edit Article' : 'Add New Article'; ?></li>
                </ol>
            </div>
        </div>

        <!-- Messages -->
        <?php if (isset($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>Success!</strong> <?php echo htmlspecialchars($success_message); ?>
            <a href="news.php" class="alert-link">Back to News List</a>
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Please fix the following errors:</strong>
            <ul class="mb-0 mt-2">
                <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
        <?php endif; ?>

        <!-- Form -->
        <div class="row">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="card-title">
                                <i class="fa fa-newspaper"></i> 
                                <?php echo $edit_mode ? 'Edit Article' : 'Add New Article'; ?>
                            </h4>
                            <a href="news.php" class="btn btn-secondary">
                                <i class="fa fa-arrow-left"></i> Back to List
                            </a>
                        </div>

                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <!-- Main Content Column -->
                                <div class="col-lg-8">
                                    <div class="form-group">
                                        <label for="title"><strong>Article Title <span class="text-danger">*</span></strong></label>
                                        <input type="text" class="form-control" id="title" name="title" 
                                               value="<?php echo htmlspecialchars($article_data['title'] ?? ''); ?>" 
                                               placeholder="Enter article title" required>
                                    </div>

                                    <div class="form-group">
                                        <label for="excerpt"><strong>Excerpt <span class="text-danger">*</span></strong></label>
                                        <textarea class="form-control" id="excerpt" name="excerpt" rows="3" 
                                                  placeholder="Brief description of the article (shown in listings)" required><?php echo htmlspecialchars($article_data['excerpt'] ?? ''); ?></textarea>
                                        <small class="form-text text-muted">Keep it under 200 characters for best display</small>
                                    </div>

                                    <div class="form-group">
                                        <label for="content"><strong>Article Content <span class="text-danger">*</span></strong></label>
                                        <textarea class="form-control summernote" id="content" name="content" required><?php echo htmlspecialchars($article_data['content'] ?? ''); ?></textarea>
                                    </div>
                                </div>

                                <!-- Sidebar Column -->
                                <div class="col-lg-4">
                                    <!-- Image Upload -->
                                    <div class="card mb-4">
                                        <div class="card-header">
                                            <h5 class="mb-0">Article Image</h5>
                                        </div>
                                        <div class="card-body">
                                            <?php if ($edit_mode && !empty($article_data['image_path'])): ?>
                                            <div class="current-image mb-3">
                                                <label class="form-label">Current Image:</label>
                                                <br>
                                                <img src="../assets/images/<?php echo htmlspecialchars($article_data['image_path']); ?>" 
                                                     alt="Current image" class="img-fluid rounded" style="max-width: 100%;">
                                            </div>
                                            <?php endif; ?>
                                            
                                            <div class="form-group">
                                                <label for="image">
                                                    <?php echo $edit_mode ? 'Change Image' : 'Upload Image'; ?>
                                                    <?php if (!$edit_mode): ?><span class="text-danger">*</span><?php endif; ?>
                                                </label>
                                                <input type="file" class="form-control-file" id="image" name="image" 
                                                       accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                                                       <?php echo !$edit_mode ? 'required' : ''; ?>>
                                                <small class="form-text text-muted">JPG, PNG, GIF, or WebP. Max 2MB.</small>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Publish Settings -->
                                    <div class="card mb-4">
                                        <div class="card-header">
                                            <h5 class="mb-0">Publish Settings</h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-group">
                                                <label for="publish_date">Publish Date</label>
                                                <input type="date" class="form-control" id="publish_date" name="publish_date" 
                                                       value="<?php echo $article_data['publish_date'] ?? date('Y-m-d'); ?>">
                                            </div>

                                            <div class="form-check mb-3">
                                                <input type="checkbox" class="form-check-input" id="is_published" name="is_published" value="1"
                                                       <?php echo ($article_data['is_published'] ?? false) ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="is_published">
                                                    <strong>Published</strong>
                                                    <small class="d-block text-muted">Make this article visible to public</small>
                                                </label>
                                            </div>

                                            <div class="form-check mb-3">
                                                <input type="checkbox" class="form-check-input" id="is_featured" name="is_featured" value="1"
                                                       <?php echo ($article_data['is_featured'] ?? false) ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="is_featured">
                                                    <strong>Featured Article</strong>
                                                    <small class="d-block text-muted">Show prominently on homepage</small>
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Additional Settings -->
                                    <div class="card mb-4">
                                        <div class="card-header">
                                            <h5 class="mb-0">Additional Settings</h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-group">
                                                <label for="read_more_link">Read More Link (Optional)</label>
                                                <input type="url" class="form-control" id="read_more_link" name="read_more_link" 
                                                       value="<?php echo htmlspecialchars($article_data['read_more_link'] ?? ''); ?>" 
                                                       placeholder="https://example.com">
                                                <small class="form-text text-muted">External link for full article</small>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Action Buttons -->
                                    <div class="card">
                                        <div class="card-body">
                                            <button type="submit" class="btn btn-primary btn-block mb-2">
                                                <i class="fa fa-save"></i> 
                                                <?php echo $edit_mode ? 'Update Article' : 'Create Article'; ?>
                                            </button>
                                            
                                            <a href="news.php" class="btn btn-secondary btn-block">
                                                <i class="fa fa-times"></i> Cancel
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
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
    // Initialize Summernote editor
    $('.summernote').summernote({
        height: 300,
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'underline', 'clear']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['table', ['table']],
            ['insert', ['link', 'picture', 'video']],
            ['view', ['fullscreen', 'codeview', 'help']]
        ]
    });

    // Auto-generate excerpt from title if empty (for new articles)
    <?php if (!$edit_mode): ?>
    $('#title').on('blur', function() {
        const title = $(this).val();
        const excerpt = $('#excerpt').val();
        if (title && !excerpt) {
            $('#excerpt').val('Learn more about ' + title.toLowerCase());
        }
    });
    <?php endif; ?>
});
</script>

<?php include 'components/footer.php'; ?>

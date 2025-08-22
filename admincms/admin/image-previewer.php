<?php
/**
 * Admin Image Previewer
 * View and manage uploaded images in the admin panel
 */

// Include authentication
require_once 'auth.php';
require_admin_auth();

// Check permissions
if (!has_permission('settings.view')) { 
    require_permission('settings.view'); 
}

// Set page variables
$page_title = "Image Previewer - Sauti Yetu Foundation Admin";
$description = "Preview and manage uploaded images";

// Include database config and image helper
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';
require_once __DIR__ . '/includes/image-helper.php';

$message = '';
$error = '';
$imageHelper = new ImageHelper();

// Get database connection
$conn = get_db_connection();
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'regenerate_thumbnails' && has_permission('settings.edit')) {
        $regenerated = 0;
        $errors = [];
        
        // Get all file settings
        $result = $conn->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_type = 'file' AND setting_value != ''");
        
        while ($row = $result->fetch_assoc()) {
            $filename = $row['setting_value'];
            $setting_key = $row['setting_key'];
            
            $image_type = 'default';
            if (strpos($setting_key, 'logo') !== false) {
                $image_type = 'logo';
            } elseif (strpos($setting_key, 'favicon') !== false) {
                $image_type = 'favicon';
            }
            
            $file_path = dirname(__DIR__) . '/assets/images/' . $filename;
            if (file_exists($file_path)) {
                // Create temporary file info for reprocessing
                $temp_file = tempnam(sys_get_temp_dir(), 'img_regen');
                copy($file_path, $temp_file);
                
                $mock_upload = [
                    'name' => $filename,
                    'tmp_name' => $temp_file,
                    'size' => filesize($temp_file),
                    'error' => UPLOAD_ERR_OK
                ];
                
                $result_process = $imageHelper->processUpload($mock_upload, $image_type, $setting_key);
                
                if ($result_process['success']) {
                    // Delete old file if different
                    if ($result_process['filename'] !== $filename) {
                        $imageHelper->deleteImage($filename);
                        
                        // Update database
                        $stmt = $conn->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = ?");
                        $stmt->bind_param('ss', $result_process['filename'], $setting_key);
                        $stmt->execute();
                        $stmt->close();
                    }
                    $regenerated++;
                } else {
                    $errors[] = "Failed to regenerate {$setting_key}: " . $result_process['error'];
                }
                
                unlink($temp_file);
            }
        }
        
        if (empty($errors)) {
            $message = "Successfully regenerated {$regenerated} images.";
        } else {
            $error = "Regeneration completed with errors: " . implode(', ', $errors);
        }
    }
}

// Get all image settings
$image_settings = [];
$result = $conn->query("SELECT setting_key, setting_value, display_name, description FROM site_settings WHERE setting_type = 'file' ORDER BY setting_key");

while ($row = $result->fetch_assoc()) {
    $filename = $row['setting_value'];
    $info = null;
    
    if (!empty($filename)) {
        $info = $imageHelper->getImageInfo($filename);
        $row['image_url'] = $imageHelper->getImageUrl($filename);
        $row['file_exists'] = $info !== null;
        $row['image_info'] = $info;
    } else {
        $row['image_url'] = '';
        $row['file_exists'] = false;
        $row['image_info'] = null;
    }
    
    $image_settings[] = $row;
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
                        <h4>Image Previewer</h4>
                        <p class="mb-0">Preview and manage uploaded site images</p>
                    </div>
                </div>
                <div class="col-sm-6 p-md-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="settings.php">Settings</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">Image Previewer</a></li>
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

            <!-- Image Gallery -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h4 class="card-title">Site Images</h4>
                            <?php if (has_permission('settings.edit')): ?>
                            <div class="card-tools">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="regenerate_thumbnails">
                                    <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('Regenerate all image thumbnails? This will optimize and resize existing images.')">
                                        <i class="fa fa-refresh"></i> Regenerate Thumbnails
                                    </button>
                                </form>
                                <a href="settings.php" class="btn btn-sm btn-secondary ml-2">
                                    <i class="fa fa-cog"></i> Manage Settings
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <?php if (empty($image_settings)): ?>
                            <div class="text-center py-5">
                                <i class="fa fa-images fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No Image Settings Found</h5>
                                <p class="text-muted">Add image settings in the system configuration.</p>
                            </div>
                            <?php else: ?>
                            <div class="row">
                                <?php foreach ($image_settings as $setting): ?>
                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="card border">
                                        <div class="card-header bg-light">
                                            <h6 class="mb-0"><?php echo htmlspecialchars($setting['display_name']); ?></h6>
                                            <small class="text-muted"><?php echo htmlspecialchars($setting['setting_key']); ?></small>
                                        </div>
                                        <div class="card-body text-center">
                                            <?php if ($setting['file_exists']): ?>
                                                <div class="image-preview mb-3">
                                                    <img 
                                                        src="<?php echo htmlspecialchars($setting['image_url']); ?>" 
                                                        alt="<?php echo htmlspecialchars($setting['display_name']); ?>"
                                                        class="img-fluid rounded shadow-sm"
                                                        style="max-height: 150px; cursor: pointer;"
                                                        onclick="showImageModal('<?php echo htmlspecialchars($setting['image_url']); ?>', '<?php echo htmlspecialchars($setting['display_name']); ?>')"
                                                    >
                                                </div>
                                                
                                                <?php if ($setting['image_info']): ?>
                                                <div class="image-info">
                                                    <small class="text-muted d-block">
                                                        <strong>Dimensions:</strong> <?php echo $setting['image_info']['width']; ?> × <?php echo $setting['image_info']['height']; ?>px
                                                    </small>
                                                    <small class="text-muted d-block">
                                                        <strong>Size:</strong> <?php echo number_format($setting['image_info']['size'] / 1024, 1); ?> KB
                                                    </small>
                                                    <small class="text-muted d-block">
                                                        <strong>Type:</strong> <?php echo str_replace('image/', '', $setting['image_info']['mime']); ?>
                                                    </small>
                                                    <small class="text-muted d-block">
                                                        <strong>Modified:</strong> <?php echo date('M j, Y H:i', $setting['image_info']['modified']); ?>
                                                    </small>
                                                </div>
                                                <?php endif; ?>
                                                
                                                <div class="mt-3">
                                                    <a href="<?php echo htmlspecialchars($setting['image_url']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                        <i class="fa fa-external-link-alt"></i> View Full Size
                                                    </a>
                                                </div>
                                            <?php else: ?>
                                                <div class="no-image text-muted py-4">
                                                    <i class="fa fa-image fa-3x mb-3"></i>
                                                    <p class="mb-0">No image uploaded</p>
                                                    <a href="settings.php" class="btn btn-sm btn-primary mt-2">
                                                        <i class="fa fa-upload"></i> Upload Image
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <?php if ($setting['description']): ?>
                                        <div class="card-footer">
                                            <small class="text-muted"><?php echo htmlspecialchars($setting['description']); ?></small>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Image Modal -->
    <div class="modal fade" id="imageModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="imageModalTitle">Image Preview</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body text-center">
                    <img id="modalImage" src="" alt="" class="img-fluid">
                </div>
                <div class="modal-footer">
                    <a id="modalImageLink" href="" target="_blank" class="btn btn-primary">View Full Size</a>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <?php include_once 'components/footer.php'; ?>

    <script>
    function showImageModal(imageUrl, imageTitle) {
        $('#imageModalTitle').text(imageTitle);
        $('#modalImage').attr('src', imageUrl).attr('alt', imageTitle);
        $('#modalImageLink').attr('href', imageUrl);
        $('#imageModal').modal('show');
    }
    
    $(document).ready(function() {
        // Add click handlers for image cards
        $('.card .img-fluid').on('click', function() {
            var src = $(this).attr('src');
            var alt = $(this).attr('alt');
            showImageModal(src, alt);
        });
    });
    </script>

    <style>
    .image-preview {
        min-height: 150px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f8f9fa;
        border-radius: 8px;
    }
    
    .no-image {
        background: #f8f9fa;
        border-radius: 8px;
    }
    
    .card .img-fluid {
        transition: transform 0.2s ease;
    }
    
    .card .img-fluid:hover {
        transform: scale(1.05);
    }
    
    .image-info small {
        line-height: 1.4;
    }
    </style>

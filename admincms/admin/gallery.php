<?php
/**
 * Gallery Management - List All Gallery Images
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

// Handle delete request
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $conn = get_db_connection();
    
    // Get image path before deleting to remove file
    $stmt = $conn->prepare("SELECT image_path FROM gallery_images WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $image = $result->fetch_assoc();
    
    if ($image) {
        // Delete the gallery image record
        $delete_stmt = $conn->prepare("DELETE FROM gallery_images WHERE id = ?");
        $delete_stmt->bind_param("i", $delete_id);
        
        if ($delete_stmt->execute()) {
            // Try to delete the image file
            $image_file = dirname(dirname(__DIR__)) . '/public/assets/images/' . $image['image_path'];
            if (file_exists($image_file)) {
                unlink($image_file);
            }
            $success_message = "Gallery image deleted successfully.";
        } else {
            $error_message = "Error deleting gallery image.";
        }
        $delete_stmt->close();
    }
    $stmt->close();
    $conn->close();
}

// Handle status toggle
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $toggle_id = (int)$_GET['toggle'];
    $conn = get_db_connection();
    
    // Toggle is_active status
    $stmt = $conn->prepare("UPDATE gallery_images SET is_active = NOT is_active WHERE id = ?");
    $stmt->bind_param("i", $toggle_id);
    
    if ($stmt->execute()) {
        $success_message = "Gallery image status updated successfully.";
    } else {
        $error_message = "Error updating gallery image status.";
    }
    $stmt->close();
    $conn->close();
}

// Get all gallery images
$conn = get_db_connection();
$sql = "SELECT id, image_path, title, description, category, display_order, is_active, created_at
        FROM gallery_images ORDER BY display_order ASC, created_at DESC";
$result = $conn->query($sql);
$gallery_images = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $gallery_images[] = $row;
    }
}

// Get category statistics
$category_stats = [];
$cat_result = $conn->query("SELECT category, COUNT(*) as count FROM gallery_images WHERE is_active = 1 GROUP BY category ORDER BY count DESC");
if ($cat_result) {
    while ($row = $cat_result->fetch_assoc()) {
        $category_stats[] = $row;
    }
}

$conn->close();

// Page variables
$page_title = "Gallery Management - " . ADMIN_TITLE;
$additional_css = [get_admin_plugin_url('datatables.net-bs4', 'css/dataTables.bootstrap4.min.css'),
    get_admin_plugin_url('lightbox2', 'css/lightbox.min.css'),
    'assets/css/emergency-fix.css'];
$additional_js = [
    get_admin_plugin_url('datatables', 'js/jquery.dataTables.min.js'),
    get_admin_plugin_url('datatables.net-bs4', 'js/dataTables.bootstrap4.min.js'),
    get_admin_plugin_url('lightbox2', 'js/lightbox.min.js')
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
                    <li class="breadcrumb-item active">Gallery Management</li>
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

        <!-- Gallery Statistics -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="fa fa-images fa-2x mr-3"></i>
                            <div>
                                <h3 class="mb-0"><?php echo count($gallery_images); ?></h3>
                                <small>Total Images</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="fa fa-eye fa-2x mr-3"></i>
                            <div>
                                <h3 class="mb-0"><?php echo count(array_filter($gallery_images, function($img) { return $img['is_active']; })); ?></h3>
                                <small>Active Images</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="fa fa-tags fa-2x mr-3"></i>
                            <div>
                                <h3 class="mb-0"><?php echo count($category_stats); ?></h3>
                                <small>Categories</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="fa fa-upload fa-2x mr-3"></i>
                            <div>
                                <h3 class="mb-0"><?php echo count(array_filter($gallery_images, function($img) { return strtotime($img['created_at']) > strtotime('-7 days'); })); ?></h3>
                                <small>Recent Uploads</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gallery Management Card -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="card-title">Gallery Images</h4>
                            <div>
                                <a href="gallery-add.php" class="btn btn-primary mr-2">
                                    <i class="fa fa-plus"></i> Add New Image
                                </a>
                                <a href="gallery-bulk.php" class="btn btn-success mr-2">
                                    <i class="fa fa-upload"></i> Bulk Upload
                                </a>
                                <a href="gallery-categories.php" class="btn btn-secondary">
                                    <i class="fa fa-tags"></i> Manage Categories
                                </a>
                            </div>
                        </div>

                        <!-- View Toggle -->
                        <div class="mb-3">
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-outline-primary active" id="tableView">
                                    <i class="fa fa-list"></i> Table View
                                </button>
                                <button type="button" class="btn btn-outline-primary" id="gridView">
                                    <i class="fa fa-th"></i> Grid View
                                </button>
                            </div>
                        </div>

                        <!-- Table View -->
                        <div id="tableViewContent">
                            <div class="table-responsive">
                                <table id="galleryTable" class="table table-striped table-bordered zero-configuration">
                                    <thead>
                                        <tr>
                                            <th>Image</th>
                                            <th>Title</th>
                                            <th>Category</th>
                                            <th>Order</th>
                                            <th>Status</th>
                                            <th>Date Added</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($gallery_images as $image): ?>
                                        <tr>
                                            <td>
                                                <a href="../assets/images/<?php echo htmlspecialchars($image['image_path']); ?>" 
                                                   data-lightbox="gallery" 
                                                   data-title="<?php echo htmlspecialchars($image['title']); ?>">
                                                    <img src="../assets/images/<?php echo htmlspecialchars($image['image_path']); ?>" 
                                                         alt="<?php echo htmlspecialchars($image['title']); ?>" 
                                                         class="img-thumbnail" style="width: 80px; height: 60px; object-fit: cover;">
                                                </a>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($image['title']); ?></strong>
                                                <?php if (!empty($image['description'])): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars(substr($image['description'], 0, 50)); ?><?php echo strlen($image['description']) > 50 ? '...' : ''; ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge badge-secondary"><?php echo htmlspecialchars($image['category']); ?></span>
                                            </td>
                                            <td>
                                                <span class="badge badge-info"><?php echo (int)$image['display_order']; ?></span>
                                            </td>
                                            <td>
                                                <?php if ($image['is_active']): ?>
                                                    <span class="badge badge-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small><?php echo date('M j, Y', strtotime($image['created_at'])); ?></small>
                                            </td>
                                            <td>
                                                <div class="dropdown">
                                                    <button class="btn btn-secondary btn-sm dropdown-toggle" type="button" data-toggle="dropdown">
                                                        Actions
                                                    </button>
                                                    <div class="dropdown-menu">
                                                        <a class="dropdown-item" href="../gallery.php#image-<?php echo $image['id']; ?>" target="_blank">
                                                            <i class="fa fa-eye"></i> View on Site
                                                        </a>
                                                        <a class="dropdown-item" href="gallery-edit.php?id=<?php echo $image['id']; ?>">
                                                            <i class="fa fa-edit"></i> Edit
                                                        </a>
                                                        <a class="dropdown-item" href="?toggle=<?php echo $image['id']; ?>">
                                                            <i class="fa fa-toggle-<?php echo $image['is_active'] ? 'off' : 'on'; ?>"></i> 
                                                            <?php echo $image['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                        </a>
                                                        <div class="dropdown-divider"></div>
                                                        <a class="dropdown-item text-danger" href="?delete=<?php echo $image['id']; ?>" 
                                                           onclick="return confirm('Are you sure you want to delete this image? This action cannot be undone.')">
                                                            <i class="fa fa-trash"></i> Delete
                                                        </a>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Grid View -->
                        <div id="gridViewContent" style="display: none;">
                            <div class="row">
                                <?php foreach ($gallery_images as $image): ?>
                                <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                                    <div class="card">
                                        <div class="position-relative">
                                            <a href="../assets/images/<?php echo htmlspecialchars($image['image_path']); ?>" 
                                               data-lightbox="gallery" 
                                               data-title="<?php echo htmlspecialchars($image['title']); ?>">
                                                <img src="../assets/images/<?php echo htmlspecialchars($image['image_path']); ?>" 
                                                     class="card-img-top" style="height: 200px; object-fit: cover;" 
                                                     alt="<?php echo htmlspecialchars($image['title']); ?>">
                                            </a>
                                            <div class="position-absolute" style="top: 10px; right: 10px;">
                                                <?php if ($image['is_active']): ?>
                                                    <span class="badge badge-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary">Inactive</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="position-absolute" style="top: 10px; left: 10px;">
                                                <span class="badge badge-info">#<?php echo $image['display_order']; ?></span>
                                            </div>
                                        </div>
                                        <div class="card-body p-3">
                                            <h6 class="card-title mb-1"><?php echo htmlspecialchars($image['title']); ?></h6>
                                            <p class="card-text small text-muted">
                                                <span class="badge badge-light"><?php echo htmlspecialchars($image['category']); ?></span>
                                            </p>
                                            <?php if (!empty($image['description'])): ?>
                                            <p class="card-text small"><?php echo htmlspecialchars(substr($image['description'], 0, 60)); ?><?php echo strlen($image['description']) > 60 ? '...' : ''; ?></p>
                                            <?php endif; ?>
                                            <div class="btn-group w-100" role="group">
                                                <a href="gallery-edit.php?id=<?php echo $image['id']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="fa fa-edit"></i>
                                                </a>
                                                <a href="?toggle=<?php echo $image['id']; ?>" class="btn btn-sm btn-secondary">
                                                    <i class="fa fa-toggle-<?php echo $image['is_active'] ? 'off' : 'on'; ?>"></i>
                                                </a>
                                                <a href="?delete=<?php echo $image['id']; ?>" class="btn btn-sm btn-danger"
                                                   onclick="return confirm('Delete this image?')">
                                                    <i class="fa fa-trash"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Category Overview -->
        <?php if (!empty($category_stats)): ?>
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Category Overview</h4>
                        <div class="row">
                            <?php foreach ($category_stats as $category): ?>
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card border-left-info">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="mr-3">
                                                <i class="fa fa-folder fa-2x text-info"></i>
                                            </div>
                                            <div>
                                                <h5 class="mb-0"><?php echo ucfirst($category['category']); ?></h5>
                                                <small class="text-muted"><?php echo $category['count']; ?> image<?php echo $category['count'] != 1 ? 's' : ''; ?></small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<!--**********************************
    Content body end
***********************************-->

<script>
$(document).ready(function() {
    console.log('Gallery page: Document ready');
    console.log('jQuery available:', typeof $ !== 'undefined');
    console.log('DataTables available:', typeof $.fn.dataTable !== 'undefined');
    
    // Initialize DataTable
    try {
        $('#galleryTable').DataTable({
            "order": [[3, "asc"]], // Sort by display order
            "pageLength": 25,
            "responsive": true,
            "columnDefs": [
                { "orderable": false, "targets": [0, 6] } // Disable sorting for image and actions columns
            ]
        });
        console.log('Gallery DataTable initialized successfully');
    } catch(e) {
        console.error('Gallery DataTable initialization failed:', e);
    }
    
    // View toggle functionality with debugging
    $('#tableView').click(function() {
        console.log('Table view button clicked');
        $(this).addClass('active');
        $('#gridView').removeClass('active');
        $('#tableViewContent').show();
        $('#gridViewContent').hide();
        console.log('Switched to table view');
    });
    
    $('#gridView').click(function() {
        console.log('Grid view button clicked');
        $(this).addClass('active');
        $('#tableView').removeClass('active');
        $('#tableViewContent').hide();
        $('#gridViewContent').show();
        console.log('Switched to grid view');
    });
    
    // Initialize lightbox
    if (typeof lightbox !== 'undefined') {
        try {
            lightbox.option({
                'resizeDuration': 200,
                'wrapAround': true
            });
            console.log('Lightbox initialized successfully');
        } catch(e) {
            console.error('Lightbox initialization failed:', e);
        }
    } else {
        console.warn('Lightbox not available');
    }
    
    console.log('Gallery page initialization complete');
});

// Additional debugging for click events
$(document).on('click', '#gridView', function() {
    console.log('Grid view clicked (delegated event)');
});

$(document).on('click', '#tableView', function() {
    console.log('Table view clicked (delegated event)');
});
</script>

<?php include 'components/footer.php'; ?>

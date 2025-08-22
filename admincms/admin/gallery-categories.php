<?php
/**
 * Gallery Categories Management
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

// Handle category operations
if ($_POST) {
    $conn = get_db_connection();
    
    if (isset($_POST['rename_category'])) {
        $old_category = trim($_POST['old_category']);
        $new_category = trim($_POST['new_category']);
        
        if (!empty($old_category) && !empty($new_category) && $old_category !== $new_category) {
            $stmt = $conn->prepare("UPDATE gallery_images SET category = ? WHERE category = ?");
            $stmt->bind_param("ss", $new_category, $old_category);
            if ($stmt->execute()) {
                $success_message = "Category renamed from '" . htmlspecialchars($old_category) . "' to '" . htmlspecialchars($new_category) . "' successfully!";
            } else {
                $error_message = "Error renaming category.";
            }
            $stmt->close();
        }
    }
    
    if (isset($_POST['delete_category'])) {
        $category_to_delete = trim($_POST['category_to_delete']);
        $move_to_category = trim($_POST['move_to_category']);
        
        if (!empty($category_to_delete)) {
            if (!empty($move_to_category)) {
                // Move images to another category
                $stmt = $conn->prepare("UPDATE gallery_images SET category = ? WHERE category = ?");
                $stmt->bind_param("ss", $move_to_category, $category_to_delete);
                if ($stmt->execute()) {
                    $success_message = "Images moved from '" . htmlspecialchars($category_to_delete) . "' to '" . htmlspecialchars($move_to_category) . "' successfully!";
                }
                $stmt->close();
            } else {
                // Delete all images in category (dangerous operation)
                $stmt = $conn->prepare("DELETE FROM gallery_images WHERE category = ?");
                $stmt->bind_param("s", $category_to_delete);
                if ($stmt->execute()) {
                    $success_message = "Category '" . htmlspecialchars($category_to_delete) . "' and all its images deleted successfully!";
                } else {
                    $error_message = "Error deleting category.";
                }
                $stmt->close();
            }
        }
    }
    
    $conn->close();
}

// Get category statistics
$conn = get_db_connection();
$sql = "SELECT 
    category,
    COUNT(*) as total_images,
    SUM(is_active) as active_images,
    MAX(created_at) as latest_image,
    MIN(created_at) as oldest_image
    FROM gallery_images 
    WHERE category != '' 
    GROUP BY category 
    ORDER BY total_images DESC, category ASC";

$result = $conn->query($sql);
$categories = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
}
$conn->close();

// Page variables
$page_title = "Gallery Categories - " . ADMIN_TITLE;
$additional_css = [get_admin_plugin_url('datatables.net-bs4', 'css/dataTables.bootstrap4.min.css'),
    'assets/css/emergency-fix.css'];
$additional_js = [
    get_admin_plugin_url('datatables', 'js/jquery.dataTables.min.js'),
    get_admin_plugin_url('datatables.net-bs4', 'js/dataTables.bootstrap4.min.js')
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
                    <li class="breadcrumb-item active">Categories</li>
                </ol>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>Success!</strong> <?php echo $success_message; ?>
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

        <!-- Category Statistics -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="fa fa-tags fa-2x mr-3"></i>
                            <div>
                                <h3 class="mb-0"><?php echo count($categories); ?></h3>
                                <small>Total Categories</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="fa fa-images fa-2x mr-3"></i>
                            <div>
                                <h3 class="mb-0"><?php echo array_sum(array_column($categories, 'total_images')); ?></h3>
                                <small>Total Images</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="fa fa-eye fa-2x mr-3"></i>
                            <div>
                                <h3 class="mb-0"><?php echo array_sum(array_column($categories, 'active_images')); ?></h3>
                                <small>Active Images</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="fa fa-chart-bar fa-2x mr-3"></i>
                            <div>
                                <h3 class="mb-0"><?php echo !empty($categories) ? round(array_sum(array_column($categories, 'total_images')) / count($categories), 1) : 0; ?></h3>
                                <small>Avg per Category</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Categories List -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="card-title">Gallery Categories</h4>
                            <a href="gallery-add.php" class="btn btn-primary">
                                <i class="fa fa-plus"></i> Add New Image
                            </a>
                        </div>

                        <?php if (!empty($categories)): ?>
                        <div class="table-responsive">
                            <table id="categoriesTable" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Category Name</th>
                                        <th>Total Images</th>
                                        <th>Active Images</th>
                                        <th>Latest Image</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($categories as $category): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars(ucfirst($category['category'])); ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge badge-primary"><?php echo $category['total_images']; ?></span>
                                        </td>
                                        <td>
                                            <span class="badge badge-success"><?php echo $category['active_images']; ?></span>
                                            <?php if ($category['active_images'] < $category['total_images']): ?>
                                                <small class="text-muted">(<?php echo $category['total_images'] - $category['active_images']; ?> inactive)</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small><?php echo date('M j, Y', strtotime($category['latest_image'])); ?></small>
                                        </td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-secondary btn-sm dropdown-toggle" type="button" data-toggle="dropdown">
                                                    Actions
                                                </button>
                                                <div class="dropdown-menu">
                                                    <a class="dropdown-item" href="gallery.php?category=<?php echo urlencode($category['category']); ?>">
                                                        <i class="fa fa-eye"></i> View Images
                                                    </a>
                                                    <a class="dropdown-item" href="#" onclick="renameCategory('<?php echo htmlspecialchars($category['category']); ?>')">
                                                        <i class="fa fa-edit"></i> Rename
                                                    </a>
                                                    <div class="dropdown-divider"></div>
                                                    <a class="dropdown-item text-danger" href="#" onclick="deleteCategory('<?php echo htmlspecialchars($category['category']); ?>', <?php echo $category['total_images']; ?>)">
                                                        <i class="fa fa-trash"></i> Delete/Move
                                                    </a>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fa fa-tags fa-3x text-muted mb-3"></i>
                            <h5>No Categories Yet</h5>
                            <p class="text-muted">Categories will appear here once you add gallery images.</p>
                            <a href="gallery-add.php" class="btn btn-primary">
                                <i class="fa fa-plus"></i> Add First Image
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Category Management Tools -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Category Guidelines</h5>
                    </div>
                    <div class="card-body">
                        <h6><i class="fa fa-lightbulb text-warning"></i> Best Practices</h6>
                        <ul class="small mb-3">
                            <li>Use lowercase, single words when possible</li>
                            <li>Keep category names consistent</li>
                            <li>Group related images together</li>
                            <li>Avoid creating too many categories</li>
                            <li>Use descriptive but concise names</li>
                        </ul>

                        <h6><i class="fa fa-tags text-info"></i> Suggested Categories</h6>
                        <div class="d-flex flex-wrap mb-3">
                            <span class="badge badge-light m-1">community</span>
                            <span class="badge badge-light m-1">education</span>
                            <span class="badge badge-light m-1">events</span>
                            <span class="badge badge-light m-1">programs</span>
                            <span class="badge badge-light m-1">outreach</span>
                            <span class="badge badge-light m-1">advocacy</span>
                            <span class="badge badge-light m-1">training</span>
                            <span class="badge badge-light m-1">workshops</span>
                        </div>

                        <div class="alert alert-warning small">
                            <i class="fa fa-exclamation-triangle"></i>
                            <strong>Warning:</strong> Deleting a category will also delete all images in that category unless you move them to another category first.
                        </div>
                    </div>
                </div>

                <!-- Quick Stats -->
                <?php if (!empty($categories)): ?>
                <div class="card">
                    <div class="card-header">
                        <h6 class="card-title">Category Distribution</h6>
                    </div>
                    <div class="card-body">
                        <?php foreach (array_slice($categories, 0, 5) as $category): ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small"><?php echo htmlspecialchars(ucfirst($category['category'])); ?></span>
                            <div>
                                <span class="badge badge-primary"><?php echo $category['total_images']; ?></span>
                                <div class="progress mt-1" style="height: 4px;">
                                    <div class="progress-bar" style="width: <?php echo (max(array_column($categories, 'total_images')) > 0) ? ($category['total_images'] / max(array_column($categories, 'total_images')) * 100) : 0; ?>%"></div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<!--**********************************
    Content body end
***********************************-->

<!-- Rename Category Modal -->
<div class="modal fade" id="renameCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Rename Category</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Current Category Name</label>
                        <input type="text" class="form-control" id="oldCategory" name="old_category" readonly>
                    </div>
                    <div class="form-group">
                        <label>New Category Name</label>
                        <input type="text" class="form-control" id="newCategory" name="new_category" required>
                        <small class="form-text text-muted">All images in this category will be updated</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" name="rename_category" class="btn btn-primary">Rename Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Category Modal -->
<div class="modal fade" id="deleteCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Category</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fa fa-exclamation-triangle"></i>
                        You are about to delete the category "<strong id="deleteCategoryName"></strong>" which contains <strong id="deleteImageCount"></strong> images.
                    </div>
                    
                    <input type="hidden" id="categoryToDelete" name="category_to_delete">
                    
                    <div class="form-group">
                        <label>What should happen to the images?</label>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="delete_option" id="moveImages" value="move" checked>
                            <label class="form-check-label" for="moveImages">
                                Move images to another category
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="delete_option" id="deleteImages" value="delete">
                            <label class="form-check-label" for="deleteImages">
                                Delete all images (cannot be undone)
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-group" id="moveToCategory">
                        <label>Move to Category</label>
                        <select class="form-control" name="move_to_category" id="moveToSelect">
                            <option value="">Select a category...</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat['category']); ?>"><?php echo htmlspecialchars(ucfirst($cat['category'])); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Choose an existing category or type a new one</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_category" class="btn btn-danger">Delete Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#categoriesTable').DataTable({
        "order": [[1, "desc"]], // Sort by image count
        "pageLength": 25,
        "responsive": true
    });
    
    // Handle delete option change
    $('input[name="delete_option"]').change(function() {
        if ($(this).val() === 'move') {
            $('#moveToCategory').show();
            $('#moveToSelect').attr('required', true);
        } else {
            $('#moveToCategory').hide();
            $('#moveToSelect').attr('required', false);
        }
    });
});

function renameCategory(categoryName) {
    $('#oldCategory').val(categoryName);
    $('#newCategory').val(categoryName);
    $('#renameCategoryModal').modal('show');
}

function deleteCategory(categoryName, imageCount) {
    $('#deleteCategoryName').text(categoryName);
    $('#deleteImageCount').text(imageCount);
    $('#categoryToDelete').val(categoryName);
    
    // Remove the category being deleted from move-to options
    $('#moveToSelect option').show();
    $('#moveToSelect option[value="' + categoryName + '"]').hide();
    
    // Reset form
    $('#moveImages').prop('checked', true);
    $('#moveToCategory').show();
    $('#moveToSelect').attr('required', true);
    
    $('#deleteCategoryModal').modal('show');
}
</script>

<?php include 'components/footer.php'; ?>

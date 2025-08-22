<?php
/**
 * News Categories Management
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

// Create categories table if it doesn't exist
$create_table_sql = "
CREATE TABLE IF NOT EXISTS news_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
$conn->query($create_table_sql);

// Insert default categories if none exist
$check_categories = $conn->query("SELECT COUNT(*) as count FROM news_categories");
$category_count = $check_categories->fetch_assoc()['count'];

if ($category_count == 0) {
    $default_categories = [
        ['Community Outreach', 'community-outreach', 'News about community engagement and outreach programs'],
        ['Health & Wellness', 'health-wellness', 'Updates on health and wellness initiatives'],
        ['Education', 'education', 'Educational programs and initiatives'],
        ['Events', 'events', 'Upcoming and past events'],
        ['Partnerships', 'partnerships', 'News about collaborations and partnerships'],
        ['General News', 'general-news', 'General foundation news and updates']
    ];
    
    $stmt = $conn->prepare("INSERT INTO news_categories (name, slug, description) VALUES (?, ?, ?)");
    foreach ($default_categories as $cat) {
        $stmt->bind_param("sss", $cat[0], $cat[1], $cat[2]);
        $stmt->execute();
    }
    $stmt->close();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = trim($_POST['name']);
                $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $_POST['name'])));
                $description = trim($_POST['description']);
                
                if (!empty($name)) {
                    $stmt = $conn->prepare("INSERT INTO news_categories (name, slug, description) VALUES (?, ?, ?)");
                    $stmt->bind_param("sss", $name, $slug, $description);
                    
                    if ($stmt->execute()) {
                        $success_message = "Category added successfully!";
                    } else {
                        $error_message = "Error adding category. It may already exist.";
                    }
                    $stmt->close();
                }
                break;
                
            case 'edit':
                $id = (int)$_POST['id'];
                $name = trim($_POST['name']);
                $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $_POST['name'])));
                $description = trim($_POST['description']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                if (!empty($name) && $id > 0) {
                    $stmt = $conn->prepare("UPDATE news_categories SET name=?, slug=?, description=?, is_active=? WHERE id=?");
                    $stmt->bind_param("sssii", $name, $slug, $description, $is_active, $id);
                    
                    if ($stmt->execute()) {
                        $success_message = "Category updated successfully!";
                    } else {
                        $error_message = "Error updating category.";
                    }
                    $stmt->close();
                }
                break;
                
            case 'delete':
                $id = (int)$_POST['id'];
                if ($id > 0) {
                    // Check if category is being used
                    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM news WHERE category_id = ?");
                    $check_stmt->bind_param("i", $id);
                    $check_stmt->execute();
                    $result = $check_stmt->get_result();
                    $usage = $result->fetch_assoc()['count'];
                    $check_stmt->close();
                    
                    if ($usage > 0) {
                        $error_message = "Cannot delete category. It's being used by $usage article(s).";
                    } else {
                        $stmt = $conn->prepare("DELETE FROM news_categories WHERE id=?");
                        $stmt->bind_param("i", $id);
                        
                        if ($stmt->execute()) {
                            $success_message = "Category deleted successfully!";
                        } else {
                            $error_message = "Error deleting category.";
                        }
                        $stmt->close();
                    }
                }
                break;
        }
    }
}

// Get all categories
$categories = [];
$result = $conn->query("SELECT * FROM news_categories ORDER BY name ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
}

$conn->close();

// Page variables
$page_title = "News Categories - " . ADMIN_TITLE;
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
                    <li class="breadcrumb-item active">Categories</li>
                </ol>
            </div>
        </div>

        <!-- Messages -->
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

        <div class="row">
            <!-- Add Category Form -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Add New Category</h4>
                        
                        <form method="POST">
                            <input type="hidden" name="action" value="add">
                            
                            <div class="form-group">
                                <label for="name">Category Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       placeholder="e.g., Health & Wellness" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3"
                                          placeholder="Brief description of this category..."></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fa fa-plus"></i> Add Category
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Categories List -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">News Categories</h4>
                        
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Slug</th>
                                        <th>Description</th>
                                        <th>Status</th>
                                        <th>Articles</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($categories as $category): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($category['name']); ?></strong></td>
                                        <td><code><?php echo htmlspecialchars($category['slug']); ?></code></td>
                                        <td><?php echo htmlspecialchars(substr($category['description'], 0, 50)); ?>...</td>
                                        <td>
                                            <?php if ($category['is_active']): ?>
                                                <span class="badge badge-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-info">0</span> <!-- TODO: Count articles -->
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" onclick="editCategory(<?php echo $category['id']; ?>, '<?php echo addslashes($category['name']); ?>', '<?php echo addslashes($category['description']); ?>', <?php echo $category['is_active']; ?>)">
                                                <i class="fa fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="deleteCategory(<?php echo $category['id']; ?>, '<?php echo addslashes($category['name']); ?>')">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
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

<!-- Edit Category Modal -->
<div class="modal fade" id="editCategoryModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Category</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form method="POST" id="editCategoryForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editCategoryId">
                
                <div class="modal-body">
                    <div class="form-group">
                        <label for="editName">Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="editName" name="name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="editDescription">Description</label>
                        <textarea class="form-control" id="editDescription" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="editIsActive" name="is_active" value="1">
                        <label class="form-check-label" for="editIsActive">
                            Active
                        </label>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Category Form -->
<form method="POST" id="deleteCategoryForm" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteCategoryId">
</form>

<script>
function editCategory(id, name, description, isActive) {
    $('#editCategoryId').val(id);
    $('#editName').val(name);
    $('#editDescription').val(description);
    $('#editIsActive').prop('checked', isActive == 1);
    $('#editCategoryModal').modal('show');
}

function deleteCategory(id, name) {
    if (confirm('Are you sure you want to delete the category "' + name + '"?')) {
        $('#deleteCategoryId').val(id);
        $('#deleteCategoryForm').submit();
    }
}
</script>

<?php include 'components/footer.php'; ?>

<?php
/**
 * News Management - List All News Articles
 * Sauti Yetu Foundation Admin Panel
 */

// Include authentication first
require_once 'auth.php';
require_admin_auth();

// Check required permissions
if (!has_permission('news.view')) { 
    require_permission('news.view'); 
}

// Then config and DB
require_once 'config.php';
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

// Handle delete request
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $conn = get_db_connection();
    
    // Get image path before deleting to remove file
    $stmt = $conn->prepare("SELECT image_path FROM news WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $news_item = $result->fetch_assoc();
    
    if ($news_item) {
        // Delete the news article
        $delete_stmt = $conn->prepare("DELETE FROM news WHERE id = ?");
        $delete_stmt->bind_param("i", $delete_id);
        
        if ($delete_stmt->execute()) {
            // Try to delete the image file (optional). Use image_exists to support URL or filename storage.
            $image_path = $news_item['image_path'] ?? '';
            if (!empty($image_path) && image_exists($image_path)) {
                // Attempt to remove the local copy if it exists on disk
                $fsImage = dirname(dirname(__DIR__)) . '/public/assets/images/' . $image_path;
                if (file_exists($fsImage)) unlink($fsImage);
            }
            $success_message = "News article deleted successfully.";
        } else {
            $error_message = "Error deleting news article.";
        }
        $delete_stmt->close();
    }
    $stmt->close();
    $conn->close();
}

// Get all news articles
$conn = get_db_connection();
$sql = "SELECT id, title, excerpt, image_path, publish_date, is_published, is_featured, created_at 
        FROM news ORDER BY created_at DESC";
$result = $conn->query($sql);
$news_articles = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $news_articles[] = $row;
    }
}
$conn->close();

// Page variables
$page_title = "News Management - " . ADMIN_TITLE;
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
                    <li class="breadcrumb-item active">News Management</li>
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

        <!-- News Management Card -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="card-title">News Articles</h4>
                            <a href="news-add.php" class="btn btn-primary">
                                <i class="fa fa-plus"></i> Add New Article
                            </a>
                        </div>

                        <div class="table-responsive">
                            <table id="newsTable" class="table table-striped table-bordered zero-configuration">
                                <thead>
                                    <tr>
                                        <th>Image</th>
                                        <th>Title</th>
                                        <th>Excerpt</th>
                                        <th>Publish Date</th>
                                        <th>Status</th>
                                        <th>Featured</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($news_articles as $article): ?>
                                    <tr>
                                        <td>
                                            <img src="../assets/images/<?php echo htmlspecialchars($article['image_path']); ?>" 
                                                 alt="<?php echo htmlspecialchars($article['title']); ?>" 
                                                 class="img-fluid rounded" style="max-width: 60px; max-height: 40px; object-fit: cover;">
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($article['title']); ?></strong>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars(substr($article['excerpt'] ?? '', 0, 100)); ?>
                                            <?php if (strlen($article['excerpt'] ?? '') > 100): ?>...<?php endif; ?>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($article['publish_date'])); ?></td>
                                        <td>
                                            <?php if ($article['is_published']): ?>
                                                <span class="badge badge-success">Published</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary">Draft</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($article['is_featured']): ?>
                                                <span class="badge badge-warning">Featured</span>
                                            <?php else: ?>
                                                <span class="badge badge-light">Regular</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($article['created_at'])); ?></td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-secondary btn-sm dropdown-toggle" type="button" data-toggle="dropdown">
                                                    Actions
                                                </button>
                                                <div class="dropdown-menu">
                                                    <a class="dropdown-item" href="../news-detail.php?id=<?php echo $article['id']; ?>" target="_blank">
                                                        <i class="fa fa-eye"></i> View
                                                    </a>
                                                    <a class="dropdown-item" href="news-edit.php?id=<?php echo $article['id']; ?>">
                                                        <i class="fa fa-edit"></i> Edit
                                                    </a>
                                                    <div class="dropdown-divider"></div>
                                                    <a class="dropdown-item text-danger" href="?delete=<?php echo $article['id']; ?>" 
                                                       onclick="return confirm('Are you sure you want to delete this article? This action cannot be undone.')">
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
    $('#newsTable').DataTable({
        "order": [[6, "desc"]], // Sort by created date descending
        "pageLength": 25,
        "responsive": true,
        "columnDefs": [
            { "orderable": false, "targets": [0, 7] } // Disable sorting for image and actions columns
        ]
    });
});
</script>

<?php include 'components/footer.php'; ?>

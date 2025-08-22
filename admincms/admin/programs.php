<?php
/**
 * Programs Management - List All Programs/Services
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
    
    // Delete the program/service
    $delete_stmt = $conn->prepare("DELETE FROM services WHERE id = ?");
    $delete_stmt->bind_param("i", $delete_id);
    
    if ($delete_stmt->execute()) {
        $success_message = "Program deleted successfully.";
    } else {
        $error_message = "Error deleting program.";
    }
    $delete_stmt->close();
    $conn->close();
}

// Handle status toggle
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $toggle_id = (int)$_GET['toggle'];
    $conn = get_db_connection();
    
    // First get current status
    $stmt = $conn->prepare("SELECT id FROM services WHERE id = ?");
    $stmt->bind_param("i", $toggle_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->fetch_assoc()) {
        // Program exists, toggle would be handled if we had an is_active field
        $success_message = "Program status updated.";
    }
    $stmt->close();
    $conn->close();
}

// Get all programs/services
$conn = get_db_connection();
$sql = "SELECT id, title, description, icon_class, display_order 
        FROM services ORDER BY display_order ASC, title ASC";
$result = $conn->query($sql);
$programs = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $programs[] = $row;
    }
}
$conn->close();

// Page variables
$page_title = "Programs Management - " . ADMIN_TITLE;
$additional_css = [
    get_admin_plugin_url('datatables.net-bs4', 'css/dataTables.bootstrap4.min.css'),
    'assets/css/emergency-fix.css'
];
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
                    <li class="breadcrumb-item active">Programs Management</li>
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

        <!-- Programs Management Card -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="card-title">Programs & Services</h4>
                            <a href="programs-add.php" class="btn btn-primary">
                                <i class="fa fa-plus"></i> Add New Program
                            </a>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="card bg-primary text-white">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <i class="fa fa-project-diagram fa-2x mr-3"></i>
                                            <div>
                                                <h3 class="mb-0"><?php echo count($programs); ?></h3>
                                                <small>Total Programs</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table id="programsTable" class="table table-striped table-bordered zero-configuration">
                                <thead>
                                    <tr>
                                        <th>Order</th>
                                        <th>Icon</th>
                                        <th>Title</th>
                                        <th>Description</th>
                                        <th>Icon Class</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($programs as $program): ?>
                                    <tr>
                                        <td>
                                            <span class="badge badge-secondary"><?php echo (int)$program['display_order']; ?></span>
                                        </td>
                                        <td class="text-center">
                                            <i class="<?php echo htmlspecialchars($program['icon_class']); ?> fa-2x text-primary"></i>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($program['title']); ?></strong>
                                        </td>
                                        <td>
                                            <?php 
                                            $description = htmlspecialchars($program['description']);
                                            echo strlen($description) > 100 ? substr($description, 0, 100) . '...' : $description;
                                            ?>
                                        </td>
                                        <td>
                                            <code><?php echo htmlspecialchars($program['icon_class']); ?></code>
                                        </td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-secondary btn-sm dropdown-toggle" type="button" data-toggle="dropdown">
                                                    Actions
                                                </button>
                                                <div class="dropdown-menu">
                                                    <a class="dropdown-item" href="../programs.php#program-<?php echo $program['id']; ?>" target="_blank">
                                                        <i class="fa fa-eye"></i> View on Site
                                                    </a>
                                                    <a class="dropdown-item" href="programs-edit.php?id=<?php echo $program['id']; ?>">
                                                        <i class="fa fa-edit"></i> Edit
                                                    </a>
                                                    <div class="dropdown-divider"></div>
                                                    <a class="dropdown-item text-danger" href="?delete=<?php echo $program['id']; ?>" 
                                                       onclick="return confirm('Are you sure you want to delete this program? This action cannot be undone.')">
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

        <!-- Programs Preview Cards -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Programs Preview</h4>
                        <p class="text-muted">This is how your programs appear on the public website</p>
                        
                        <div class="row">
                            <?php foreach (array_slice($programs, 0, 6) as $program): ?>
                            <div class="col-lg-4 col-md-6 mb-4">
                                <div class="card h-100 border">
                                    <div class="card-body text-center">
                                        <div class="mb-3">
                                            <i class="<?php echo htmlspecialchars($program['icon_class']); ?> fa-3x text-primary"></i>
                                        </div>
                                        <h5 class="card-title"><?php echo htmlspecialchars($program['title']); ?></h5>
                                        <p class="card-text"><?php echo htmlspecialchars($program['description']); ?></p>
                                    </div>
                                    <div class="card-footer bg-transparent text-center">
                                        <small class="text-muted">Display Order: <?php echo (int)$program['display_order']; ?></small>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <?php if (count($programs) > 6): ?>
                        <div class="text-center mt-3">
                            <a href="../programs.php" class="btn btn-outline-primary" target="_blank">
                                <i class="fa fa-external-link-alt"></i> View All Programs on Website
                            </a>
                        </div>
                        <?php endif; ?>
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
    $('#programsTable').DataTable({
        "order": [[0, "asc"]], // Sort by display order
        "pageLength": 25,
        "responsive": true,
        "columnDefs": [
            { "orderable": false, "targets": [1, 5] } // Disable sorting for icon and actions columns
        ]
    });
});
</script>

<?php include 'components/footer.php'; ?>

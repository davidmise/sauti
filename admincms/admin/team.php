<?php
/**
 * Team Management - List All Team Members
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
    $stmt = $conn->prepare("SELECT image_path FROM team_members WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $member = $result->fetch_assoc();
    
    if ($member) {
        // Delete the team member
        $delete_stmt = $conn->prepare("DELETE FROM team_members WHERE id = ?");
        $delete_stmt->bind_param("i", $delete_id);
        
        if ($delete_stmt->execute()) {
            // Try to delete the image file (optional)
            $image_path = $member['image_path'] ?? '';
            if (!empty($image_path) && image_exists($image_path)) {
                $fsImage = dirname(dirname(__DIR__)) . '/public/assets/images/' . $image_path;
                if (file_exists($fsImage)) unlink($fsImage);
            }
            $success_message = "Team member deleted successfully.";
        } else {
            $error_message = "Error deleting team member.";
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
    $stmt = $conn->prepare("UPDATE team_members SET is_active = NOT is_active WHERE id = ?");
    $stmt->bind_param("i", $toggle_id);
    
    if ($stmt->execute()) {
        $success_message = "Team member status updated successfully.";
    } else {
        $error_message = "Error updating team member status.";
    }
    $stmt->close();
    $conn->close();
}

// Get all team members
$conn = get_db_connection();
$sql = "SELECT id, name, position, image_path, department, display_order, is_active, 
               facebook_url, instagram_url, linkedin_url, twitter_url, youtube_url, created_at
        FROM team_members ORDER BY display_order ASC, name ASC";
$result = $conn->query($sql);
$team_members = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $team_members[] = $row;
    }
}

// Get department statistics
$dept_stats = [];
$dept_result = $conn->query("SELECT department, COUNT(*) as count FROM team_members WHERE is_active = 1 GROUP BY department ORDER BY count DESC");
if ($dept_result) {
    while ($row = $dept_result->fetch_assoc()) {
        $dept_stats[] = $row;
    }
}

$conn->close();

// Page variables
$page_title = "Team Management - " . ADMIN_TITLE;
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
                    <li class="breadcrumb-item active">Team Management</li>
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

        <!-- Team Statistics -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="fa fa-users fa-2x mr-3"></i>
                            <div>
                                <h3 class="mb-0"><?php echo count($team_members); ?></h3>
                                <small>Total Members</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="fa fa-user-check fa-2x mr-3"></i>
                            <div>
                                <h3 class="mb-0"><?php echo count(array_filter($team_members, function($m) { return $m['is_active']; })); ?></h3>
                                <small>Active Members</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="fa fa-building fa-2x mr-3"></i>
                            <div>
                                <h3 class="mb-0"><?php echo count($dept_stats); ?></h3>
                                <small>Departments</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="fa fa-share-alt fa-2x mr-3"></i>
                            <div>
                                <h3 class="mb-0"><?php echo count(array_filter($team_members, function($m) { return !empty($m['facebook_url']) || !empty($m['instagram_url']); })); ?></h3>
                                <small>With Social Links</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Team Management Card -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="card-title">Team Members</h4>
                            <a href="team-add.php" class="btn btn-primary">
                                <i class="fa fa-plus"></i> Add New Member
                            </a>
                        </div>

                        <div class="table-responsive">
                            <table id="teamTable" class="table table-striped table-bordered zero-configuration">
                                <thead>
                                    <tr>
                                        <th>Photo</th>
                                        <th>Name</th>
                                        <th>Position</th>
                                        <th>Department</th>
                                        <th>Order</th>
                                        <th>Status</th>
                                        <th>Social Links</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($team_members as $member): ?>
                                    <tr>
                                        <td>
                                            <img src="../assets/images/<?php echo htmlspecialchars($member['image_path']); ?>" 
                                                 alt="<?php echo htmlspecialchars($member['name']); ?>" 
                                                 class="rounded-circle" style="width: 50px; height: 50px; object-fit: cover;">
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($member['name']); ?></strong>
                                        </td>
                                        <td><?php echo htmlspecialchars($member['position']); ?></td>
                                        <td>
                                            <span class="badge badge-secondary"><?php echo htmlspecialchars($member['department']); ?></span>
                                        </td>
                                        <td>
                                            <span class="badge badge-info"><?php echo (int)$member['display_order']; ?></span>
                                        </td>
                                        <td>
                                            <?php if ($member['is_active']): ?>
                                                <span class="badge badge-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="social-icons">
                                                <?php if (!empty($member['facebook_url'])): ?>
                                                    <a href="<?php echo htmlspecialchars($member['facebook_url']); ?>" target="_blank" class="btn btn-sm btn-primary">
                                                        <i class="fa fa-facebook"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <?php if (!empty($member['instagram_url'])): ?>
                                                    <a href="<?php echo htmlspecialchars($member['instagram_url']); ?>" target="_blank" class="btn btn-sm btn-danger">
                                                        <i class="fa fa-instagram"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <?php if (!empty($member['linkedin_url'])): ?>
                                                    <a href="<?php echo htmlspecialchars($member['linkedin_url']); ?>" target="_blank" class="btn btn-sm btn-info">
                                                        <i class="fa fa-linkedin"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <?php if (!empty($member['youtube_url'])): ?>
                                                    <a href="<?php echo htmlspecialchars($member['youtube_url']); ?>" target="_blank" class="btn btn-sm btn-danger">
                                                        <i class="fa fa-youtube"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-secondary btn-sm dropdown-toggle" type="button" data-toggle="dropdown">
                                                    Actions
                                                </button>
                                                <div class="dropdown-menu">
                                                    <a class="dropdown-item" href="../our-team.php#member-<?php echo $member['id']; ?>" target="_blank">
                                                        <i class="fa fa-eye"></i> View on Site
                                                    </a>
                                                    <a class="dropdown-item" href="team-edit.php?id=<?php echo $member['id']; ?>">
                                                        <i class="fa fa-edit"></i> Edit
                                                    </a>
                                                    <a class="dropdown-item" href="?toggle=<?php echo $member['id']; ?>">
                                                        <i class="fa fa-toggle-<?php echo $member['is_active'] ? 'off' : 'on'; ?>"></i> 
                                                        <?php echo $member['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                    </a>
                                                    <div class="dropdown-divider"></div>
                                                    <a class="dropdown-item text-danger" href="?delete=<?php echo $member['id']; ?>" 
                                                       onclick="return confirm('Are you sure you want to delete this team member? This action cannot be undone.')">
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

        <!-- Department Overview -->
        <?php if (!empty($dept_stats)): ?>
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Department Overview</h4>
                        <div class="row">
                            <?php foreach ($dept_stats as $dept): ?>
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card border-left-primary">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="mr-3">
                                                <i class="fa fa-building fa-2x text-primary"></i>
                                            </div>
                                            <div>
                                                <h5 class="mb-0"><?php echo ucfirst($dept['department']); ?></h5>
                                                <small class="text-muted"><?php echo $dept['count']; ?> member<?php echo $dept['count'] != 1 ? 's' : ''; ?></small>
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
    $('#teamTable').DataTable({
        "order": [[4, "asc"]], // Sort by display order
        "pageLength": 25,
        "responsive": true,
        "columnDefs": [
            { "orderable": false, "targets": [0, 6, 7] } // Disable sorting for photo, social, and actions columns
        ]
    });
});
</script>

<?php include 'components/footer.php'; ?>

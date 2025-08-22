<?php
/**
 * Simplified Users Management - Sauti Yetu Foundation Admin Panel
 */

// Include authentication
require_once 'auth.php';
require_admin_auth();

// Check permissions
if (!has_permission('users.view')) { 
    require_permission('users.view'); 
}

// Set page variables
$page_title = "User Management - Sauti Yetu Foundation Admin";

// Include database config
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

$conn = get_db_connection();
$message = '';
$error = '';

// Ensure required tables exist (simple check)
$required_tables = ['admin_users', 'roles', 'permissions', 'user_roles', 'role_permissions'];
$missing_tables = [];

foreach ($required_tables as $table) {
    if ($conn->query("SHOW TABLES LIKE '$table'")->num_rows == 0) {
        $missing_tables[] = $table;
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && has_permission('users.edit')) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create_user') {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $password = $_POST['password'];
        
        if (empty($username) || empty($email) || empty($first_name) || empty($last_name) || empty($password)) {
            $error = 'All required fields must be filled.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO admin_users (username, email, password_hash, first_name, last_name, status) VALUES (?, ?, ?, ?, ?, 'active')");
            if ($stmt) {
                $stmt->bind_param("sssss", $username, $email, $password_hash, $first_name, $last_name);
                if ($stmt->execute()) {
                    $message = 'User created successfully!';
                } else {
                    $error = 'Error creating user: ' . $stmt->error;
                }
                $stmt->close();
            }
        }
    }
}

// Get all users
$users_query = "SELECT u.*, r.display_name as role_name 
                FROM admin_users u 
                LEFT JOIN user_roles ur ON u.id = ur.user_id 
                LEFT JOIN roles r ON ur.role_id = r.id 
                ORDER BY u.created_at DESC";
$users_result = $conn->query($users_query);
$users = $users_result ? $users_result->fetch_all(MYSQLI_ASSOC) : [];

// Get all roles for dropdowns
$roles_result = $conn->query("SELECT * FROM roles ORDER BY display_name");
$roles = $roles_result ? $roles_result->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">Sauti Yetu Admin</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Dashboard</a>
                <a class="nav-link" href="settings_simple.php">Settings</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <h2>User Management</h2>
                <p class="text-muted">Manage admin users and their roles</p>

                <?php if (!empty($missing_tables)): ?>
                <div class="alert alert-danger">
                    <strong>Error!</strong> Missing required tables: <?php echo implode(', ', $missing_tables); ?>
                    <br>Please run the database setup script first.
                </div>
                <?php endif; ?>

                <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <strong>Success!</strong> <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <strong>Error!</strong> <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Add User Form -->
                <?php if (has_permission('users.create') && empty($missing_tables)): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Add New User</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="create_user">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Username *</label>
                                        <input type="text" class="form-control" name="username" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Email *</label>
                                        <input type="email" class="form-control" name="email" required>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">First Name *</label>
                                        <input type="text" class="form-control" name="first_name" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Last Name *</label>
                                        <input type="text" class="form-control" name="last_name" required>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Password *</label>
                                <input type="password" class="form-control" name="password" minlength="8" required>
                                <div class="form-text">Minimum 8 characters required</div>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-plus"></i> Create User
                            </button>
                        </form>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Users List -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Existing Users</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($users)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong>
                                            <br><small class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td>
                                            <?php if ($user['role_name']): ?>
                                                <span class="badge bg-primary"><?php echo htmlspecialchars($user['role_name']); ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">No Role</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $user['status'] === 'active' ? 'bg-success' : 'bg-warning'; ?>">
                                                <?php echo ucfirst($user['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fa fa-users fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No users found</h5>
                            <p class="text-muted">Create your first user to get started.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
/**
 * User Management System
 * Sauti Yetu Foundation Admin Panel - Theme Integrated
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
$description = "Manage admin users, roles and permissions";

// Include database config
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

$message = '';
$error = '';

// Get database connection
$conn = get_db_connection();
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create_user' && has_permission('users.create')) {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $role_id = (int)$_POST['role_id'];
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $status = $_POST['status'] ?? 'active';
        
        // Validate input
        if (empty($username) || empty($email) || empty($password) || empty($first_name)) {
            $error = "Please fill in all required fields.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters long.";
        } else {
            // Check if username or email already exists
            $check_query = $conn->prepare("SELECT id FROM admin_users WHERE username = ? OR email = ?");
            $check_query->bind_param("ss", $username, $email);
            $check_query->execute();
            $result = $check_query->get_result();
            
            if ($result->num_rows > 0) {
                $error = "Username or email already exists.";
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert new user
                $insert_query = $conn->prepare("INSERT INTO admin_users (username, email, password, first_name, last_name, status, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                $insert_query->bind_param("ssssss", $username, $email, $hashed_password, $first_name, $last_name, $status);
                
                if ($insert_query->execute()) {
                    $user_id = $conn->insert_id;
                    
                    // Assign role
                    if ($role_id > 0) {
                        $role_query = $conn->prepare("INSERT INTO user_roles (user_id, role_id, created_at) VALUES (?, ?, NOW())");
                        $role_query->bind_param("ii", $user_id, $role_id);
                        $role_query->execute();
                        $role_query->close();
                    }
                    
                    $message = "User created successfully!";
                } else {
                    $error = "Error creating user: " . $insert_query->error;
                }
                $insert_query->close();
            }
            $check_query->close();
        }
    }
    
    if ($action === 'update_user' && has_permission('users.edit')) {
        $user_id = (int)$_POST['user_id'];
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $role_id = (int)$_POST['role_id'];
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $status = $_POST['status'] ?? 'active';
        
        // Validate input
        if (empty($username) || empty($email) || empty($first_name)) {
            $error = "Please fill in all required fields.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } else {
            // Check if username or email already exists for other users
            $check_query = $conn->prepare("SELECT id FROM admin_users WHERE (username = ? OR email = ?) AND id != ?");
            $check_query->bind_param("ssi", $username, $email, $user_id);
            $check_query->execute();
            $result = $check_query->get_result();
            
            if ($result->num_rows > 0) {
                $error = "Username or email already exists for another user.";
            } else {
                // Update user
                $update_query = $conn->prepare("UPDATE admin_users SET username = ?, email = ?, first_name = ?, last_name = ?, status = ?, updated_at = NOW() WHERE id = ?");
                $update_query->bind_param("sssssi", $username, $email, $first_name, $last_name, $status, $user_id);
                
                if ($update_query->execute()) {
                    // Update role
                    $conn->query("DELETE FROM user_roles WHERE user_id = $user_id");
                    if ($role_id > 0) {
                        $role_query = $conn->prepare("INSERT INTO user_roles (user_id, role_id, created_at) VALUES (?, ?, NOW())");
                        $role_query->bind_param("ii", $user_id, $role_id);
                        $role_query->execute();
                        $role_query->close();
                    }
                    
                    $message = "User updated successfully!";
                } else {
                    $error = "Error updating user: " . $update_query->error;
                }
                $update_query->close();
            }
            $check_query->close();
        }
    }
    
    if ($action === 'delete_user' && has_permission('users.delete')) {
        $user_id = (int)$_POST['user_id'];
        
        // Don't allow deleting yourself
        if ($user_id == $_SESSION['admin_user_id']) {
            $error = "You cannot delete your own account.";
        } else {
            // Delete user roles first
            $conn->query("DELETE FROM user_roles WHERE user_id = $user_id");
            
            // Delete user
            $delete_query = $conn->prepare("DELETE FROM admin_users WHERE id = ?");
            $delete_query->bind_param("i", $user_id);
            
            if ($delete_query->execute()) {
                $message = "User deleted successfully!";
            } else {
                $error = "Error deleting user: " . $delete_query->error;
            }
            $delete_query->close();
        }
    }
    
    if ($action === 'reset_password' && has_permission('users.edit')) {
        $user_id = (int)$_POST['user_id'];
        $new_password = $_POST['new_password'];
        
        if (strlen($new_password) < 6) {
            $error = "Password must be at least 6 characters long.";
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_query = $conn->prepare("UPDATE admin_users SET password = ?, updated_at = NOW() WHERE id = ?");
            $update_query->bind_param("si", $hashed_password, $user_id);
            
            if ($update_query->execute()) {
                $message = "Password reset successfully!";
            } else {
                $error = "Error resetting password: " . $update_query->error;
            }
            $update_query->close();
        }
    }
}

// Get all users with roles
$users_query = "
    SELECT u.*, r.name as role_name, r.id as role_id 
    FROM admin_users u 
    LEFT JOIN user_roles ur ON u.id = ur.user_id 
    LEFT JOIN roles r ON ur.role_id = r.id 
    ORDER BY u.created_at DESC
";
$users_result = $conn->query($users_query);

// Get all roles for dropdowns
$roles_query = "SELECT * FROM roles ORDER BY name";
$roles_result = $conn->query($roles_query);
$roles = [];
while ($role = $roles_result->fetch_assoc()) {
    $roles[] = $role;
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
                        <h4>User Management</h4>
                        <p class="mb-0">Manage admin users, roles and permissions</p>
                    </div>
                </div>
                <div class="col-sm-6 p-md-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">User Management</a></li>
                    </ol>
                </div>
            </div>
            <!-- End Page Header -->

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

            <!-- Users Management -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Admin Users</h4>
                            <?php if (has_permission('users.create')): ?>
                            <button type="button" class="btn btn-primary btn-sm float-right" data-toggle="modal" data-target="#createUserModal">
                                <i class="fa fa-plus"></i> Add New User
                            </button>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped" id="usersTable">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Username</th>
                                            <th>Email</th>
                                            <th>Role</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($user = $users_result->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $user['id']; ?></td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar mr-3">
                                                        <span class="avatar-initial bg-primary text-white rounded-circle">
                                                            <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                                                        </span>
                                                    </div>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                                            <td>
                                                <?php if ($user['role_name']): ?>
                                                <span class="badge badge-primary"><?php echo htmlspecialchars($user['role_name']); ?></span>
                                                <?php else: ?>
                                                <span class="badge badge-secondary">No Role</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($user['status'] === 'active'): ?>
                                                <span class="badge badge-success">Active</span>
                                                <?php else: ?>
                                                <span class="badge badge-danger">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                            <td>
                                                <div class="dropdown">
                                                    <button class="btn btn-primary btn-sm dropdown-toggle" type="button" data-toggle="dropdown">
                                                        Actions
                                                    </button>
                                                    <div class="dropdown-menu">
                                                        <?php if (has_permission('users.edit')): ?>
                                                        <a class="dropdown-item" href="javascript:void(0)" onclick="editUser(<?php echo $user['id']; ?>)">
                                                            <i class="fa fa-edit"></i> Edit
                                                        </a>
                                                        <a class="dropdown-item" href="javascript:void(0)" onclick="resetPassword(<?php echo $user['id']; ?>)">
                                                            <i class="fa fa-key"></i> Reset Password
                                                        </a>
                                                        <?php endif; ?>
                                                        <?php if (has_permission('users.delete') && $user['id'] != $_SESSION['admin_user_id']): ?>
                                                        <div class="dropdown-divider"></div>
                                                        <a class="dropdown-item text-danger" href="javascript:void(0)" onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')">
                                                            <i class="fa fa-trash"></i> Delete
                                                        </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- #/ container -->
    </div>
    <!--**********************************
        Content body end
    ***********************************-->

    <!-- Create User Modal -->
    <?php if (has_permission('users.create')): ?>
    <div class="modal fade" id="createUserModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <form method="POST" id="createUserForm">
                    <input type="hidden" name="action" value="create_user">
                    <div class="modal-header">
                        <h5 class="modal-title">Create New User</h5>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>First Name *</label>
                                    <input type="text" class="form-control" name="first_name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Last Name *</label>
                                    <input type="text" class="form-control" name="last_name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Username *</label>
                                    <input type="text" class="form-control" name="username" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Email *</label>
                                    <input type="email" class="form-control" name="email" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Password *</label>
                                    <input type="password" class="form-control" name="password" required minlength="6">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Role</label>
                                    <select class="form-control" name="role_id">
                                        <option value="">Select Role</option>
                                        <?php foreach ($roles as $role): ?>
                                        <option value="<?php echo $role['id']; ?>"><?php echo htmlspecialchars($role['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Status</label>
                                    <select class="form-control" name="status">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Edit User Modal -->
    <?php if (has_permission('users.edit')): ?>
    <div class="modal fade" id="editUserModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <form method="POST" id="editUserForm">
                    <input type="hidden" name="action" value="update_user">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit User</h5>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>First Name *</label>
                                    <input type="text" class="form-control" name="first_name" id="edit_first_name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Last Name *</label>
                                    <input type="text" class="form-control" name="last_name" id="edit_last_name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Username *</label>
                                    <input type="text" class="form-control" name="username" id="edit_username" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Email *</label>
                                    <input type="email" class="form-control" name="email" id="edit_email" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Role</label>
                                    <select class="form-control" name="role_id" id="edit_role_id">
                                        <option value="">Select Role</option>
                                        <?php foreach ($roles as $role): ?>
                                        <option value="<?php echo $role['id']; ?>"><?php echo htmlspecialchars($role['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Status</label>
                                    <select class="form-control" name="status" id="edit_status">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Reset Password Modal -->
    <?php if (has_permission('users.edit')): ?>
    <div class="modal fade" id="resetPasswordModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form method="POST" id="resetPasswordForm">
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="user_id" id="reset_user_id">
                    <div class="modal-header">
                        <h5 class="modal-title">Reset Password</h5>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>New Password *</label>
                            <input type="password" class="form-control" name="new_password" required minlength="6">
                            <small class="form-text text-muted">Password must be at least 6 characters long.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">Reset Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php include_once 'components/footer.php'; ?>

    <!-- Additional Scripts -->
    <script>
    $(document).ready(function() {
        // Initialize DataTables
        $('#usersTable').DataTable({
            "pageLength": 10,
            "order": [[0, "desc"]],
            "columnDefs": [
                { "orderable": false, "targets": -1 }
            ]
        });
    });

    function editUser(userId) {
        // Use AJAX to get fresh user data
        $.post('ajax/get_user.php', {user_id: userId}, function(response) {
            if (response.success) {
                const user = response.user;
                
                // Populate edit form
                $('#edit_user_id').val(user.id);
                $('#edit_first_name').val(user.first_name);
                $('#edit_last_name').val(user.last_name);
                $('#edit_username').val(user.username);
                $('#edit_email').val(user.email);
                $('#edit_status').val(user.status);
                $('#edit_role_id').val(user.role_id || '');
                
                $('#editUserModal').modal('show');
            } else {
                alert('Error loading user data: ' + response.message);
            }
        }, 'json').fail(function() {
            // Fallback to table data extraction
            const row = $(`#usersTable tbody tr`).filter(function() {
                return $(this).find('td:first').text() == userId;
            });
            
            if (row.length) {
                const cells = row.find('td');
                const fullName = cells.eq(1).find('strong').text().trim();
                const nameParts = fullName.split(' ');
                const firstName = nameParts[0] || '';
                const lastName = nameParts.slice(1).join(' ') || '';
                const username = cells.eq(2).text().trim();
                const email = cells.eq(3).text().trim();
                const roleText = cells.eq(4).find('.badge').text().trim();
                const status = cells.eq(5).find('.badge').hasClass('badge-success') ? 'active' : 'inactive';
                
                // Populate edit form
                $('#edit_user_id').val(userId);
                $('#edit_first_name').val(firstName);
                $('#edit_last_name').val(lastName);
                $('#edit_username').val(username);
                $('#edit_email').val(email);
                $('#edit_status').val(status);
                
                // Find and select role
                $('#edit_role_id option').each(function() {
                    if ($(this).text() === roleText) {
                        $(this).prop('selected', true);
                        return false; // break
                    }
                });
                
                $('#editUserModal').modal('show');
            } else {
                alert('Error: User not found in table.');
            }
        });
    }

    function resetPassword(userId) {
        $('#reset_user_id').val(userId);
        $('#resetPasswordModal').modal('show');
    }

    function deleteUser(userId, userName) {
        if (confirm(`Are you sure you want to delete user "${userName}"? This action cannot be undone.`)) {
            const form = $('<form method="POST">')
                .append('<input type="hidden" name="action" value="delete_user">')
                .append(`<input type="hidden" name="user_id" value="${userId}">`);
            $('body').append(form);
            form.submit();
        }
    }

    // Form validation
    $('#createUserForm, #editUserForm').on('submit', function(e) {
        const form = $(this);
        let isValid = true;
        
        // Check required fields
        form.find('[required]').each(function() {
            if (!$(this).val().trim()) {
                isValid = false;
                $(this).addClass('is-invalid');
            } else {
                $(this).removeClass('is-invalid');
            }
        });
        
        // Check email format
        const email = form.find('input[type="email"]').val();
        if (email && !isValidEmail(email)) {
            isValid = false;
            form.find('input[type="email"]').addClass('is-invalid');
        }
        
        // Check password length (for create form)
        const password = form.find('input[name="password"]').val();
        if (password && password.length < 6) {
            isValid = false;
            form.find('input[name="password"]').addClass('is-invalid');
        }
        
        if (!isValid) {
            e.preventDefault();
            alert('Please correct the highlighted fields before submitting.');
        }
    });

    function isValidEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
    </script>


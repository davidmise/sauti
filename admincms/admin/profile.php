<?php
/**
 * User Profile Management
 * Sauti Yetu Foundation Admin Panel
 */

// Include authentication
require_once 'auth.php';
require_admin_auth();

// Set page variables
$page_title = "User Profile - Sauti Yetu Foundation Admin";
$description = "View and edit user profile";

// Additional CSS and JS files needed for this page
$additional_css = ['https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs4.min.css',
    'assets/css/emergency-fix.css'];

$additional_js = [
    'https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs4.min.js'
];

// Include database config
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

$conn = get_db_connection();
$message = '';
$error = '';

// Get user ID from URL parameter or use current user (for now, we'll use ID from URL)
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 1; // Default to user ID 1 for demo

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        
        // Handle file upload
        $avatar = null;
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../assets/images/avatars/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
            $file_name = 'avatar_' . $user_id . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $upload_path)) {
                $avatar = 'assets/images/avatars/' . $file_name;
            }
        }
        
        // Update user profile
        if ($avatar) {
            $stmt = $conn->prepare("UPDATE admin_users SET first_name = ?, last_name = ?, email = ?, phone = ?, avatar = ? WHERE id = ?");
            $stmt->bind_param("sssssi", $first_name, $last_name, $email, $phone, $avatar, $user_id);
        } else {
            $stmt = $conn->prepare("UPDATE admin_users SET first_name = ?, last_name = ?, email = ?, phone = ? WHERE id = ?");
            $stmt->bind_param("ssssi", $first_name, $last_name, $email, $phone, $user_id);
        }
        
        if ($stmt->execute()) {
            $message = 'Profile updated successfully!';
        } else {
            $error = 'Error updating profile: ' . $stmt->error;
        }
        $stmt->close();
    }
    
    if ($action === 'change_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if ($new_password !== $confirm_password) {
            $error = 'New passwords do not match.';
        } elseif (strlen($new_password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } else {
            // Verify current password
            $current_stmt = $conn->prepare("SELECT password_hash FROM admin_users WHERE id = ?");
            $current_stmt->bind_param("i", $user_id);
            $current_stmt->execute();
            $current_result = $current_stmt->get_result();
            $user_data = $current_result->fetch_assoc();
            
            if (!password_verify($current_password, $user_data['password_hash'])) {
                $error = 'Current password is incorrect.';
            } else {
                $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE admin_users SET password_hash = ?, password_changed_at = NOW(), must_change_password = FALSE WHERE id = ?");
                $update_stmt->bind_param("si", $new_password_hash, $user_id);
                
                if ($update_stmt->execute()) {
                    $message = 'Password changed successfully!';
                } else {
                    $error = 'Error changing password: ' . $update_stmt->error;
                }
                $update_stmt->close();
            }
            $current_stmt->close();
        }
    }
}

// Get user data
$user_query = "SELECT u.*, r.display_name as role_name, r.name as role_code 
               FROM admin_users u 
               LEFT JOIN user_roles ur ON u.id = ur.user_id 
               LEFT JOIN roles r ON ur.role_id = r.id 
               WHERE u.id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();

if (!$user) {
    header('Location: users.php');
    exit;
}

// Get user's permissions
$permissions_query = "SELECT DISTINCT p.* FROM permissions p 
                     INNER JOIN role_permissions rp ON p.id = rp.permission_id 
                     INNER JOIN user_roles ur ON rp.role_id = ur.role_id 
                     WHERE ur.user_id = ?
                     ORDER BY p.module, p.display_name";
$perm_stmt = $conn->prepare($permissions_query);
$perm_stmt->bind_param("i", $user_id);
$perm_stmt->execute();
$permissions_result = $perm_stmt->get_result();

$permissions_by_module = [];
while ($perm = $permissions_result->fetch_assoc()) {
    $permissions_by_module[$perm['module']][] = $perm;
}

// Get activity logs (you can implement this based on your logging system)
$activity_logs = [
    ['action' => 'Profile Updated', 'timestamp' => date('Y-m-d H:i:s'), 'ip_address' => $_SERVER['REMOTE_ADDR']],
    ['action' => 'Password Changed', 'timestamp' => date('Y-m-d H:i:s', strtotime('-2 days')), 'ip_address' => '192.168.1.100'],
    ['action' => 'Login', 'timestamp' => date('Y-m-d H:i:s', strtotime('-3 days')), 'ip_address' => '192.168.1.100']
];

// Include admin head component (opens <html>, <body>, and #main-wrapper)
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
                    <div class="col p-md-0">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="users.php">User Management</a></li>
                            <li class="breadcrumb-item active"><a href="javascript:void(0)">User Profile</a></li>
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

                <!-- Profile Header -->
                <div class="row">
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-body text-center">
                                <div class="profile-photo">
                                    <?php if ($user['avatar']): ?>
                                        <img src="<?php echo htmlspecialchars($user['avatar']); ?>" class="img-fluid rounded-circle" width="120" alt="Profile Picture">
                                    <?php else: ?>
                                        <div class="avatar-initial rounded-circle mx-auto bg-primary d-flex align-items-center justify-content-center" style="width: 120px; height: 120px; font-size: 48px; color: white;">
                                            <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="mt-3">
                                    <h3 class="text-primary mb-1"><?php echo htmlspecialchars(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')); ?></h3>
                                    <p class="text-muted">@<?php echo htmlspecialchars($user['username'] ?? ''); ?></p>
                                    <?php if ($user['role_name']): ?>
                                        <span class="badge badge-primary mb-3"><?php echo htmlspecialchars($user['role_name']); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="row mt-4">
                                    <div class="col-4">
                                        <div class="border-right border-light text-center">
                                            <h4 class="text-primary mb-0"><?php echo $user['login_count']; ?></h4>
                                            <p class="text-muted mb-0 small">Logins</p>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="border-right border-light text-center">
                                            <h4 class="text-success mb-0"><?php echo count($permissions_by_module); ?></h4>
                                            <p class="text-muted mb-0 small">Modules</p>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="text-center">
                                            <h4 class="text-info mb-0"><?php echo array_sum(array_map('count', $permissions_by_module)); ?></h4>
                                            <p class="text-muted mb-0 small">Permissions</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Account Status -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title">Account Status</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span>Status:</span>
                                    <span class="badge <?php echo $user['status'] === 'active' ? 'badge-success' : ($user['status'] === 'suspended' ? 'badge-danger' : 'badge-warning'); ?>">
                                        <?php echo ucfirst($user['status']); ?>
                                    </span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span>Last Login:</span>
                                    <span class="text-muted small">
                                        <?php echo $user['last_login'] ? date('M j, Y g:i A', strtotime($user['last_login'])) : 'Never'; ?>
                                    </span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span>Member Since:</span>
                                    <span class="text-muted small"><?php echo date('M j, Y', strtotime($user['created_at'])); ?></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span>Password Changed:</span>
                                    <span class="text-muted small"><?php echo date('M j, Y', strtotime($user['password_changed_at'])); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-8">
                        <!-- Tab Navigation -->
                        <div class="card">
                            <div class="card-body">
                                <div class="default-tab">
                                    <ul class="nav nav-tabs mb-3" role="tablist">
                                        <li class="nav-item">
                                            <a class="nav-link active" data-toggle="tab" href="#profile-tab">
                                                <i class="fa fa-user"></i> Profile
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" data-toggle="tab" href="#security-tab">
                                                <i class="fa fa-lock"></i> Security
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" data-toggle="tab" href="#permissions-tab">
                                                <i class="fa fa-shield-alt"></i> Permissions
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" data-toggle="tab" href="#activity-tab">
                                                <i class="fa fa-history"></i> Activity
                                            </a>
                                        </li>
                                    </ul>

                                    <div class="tab-content">
                                        <!-- Profile Tab -->
                                        <div class="tab-pane fade show active" id="profile-tab">
                                            <form method="POST" enctype="multipart/form-data">
                                                <input type="hidden" name="action" value="update_profile">
                                                
                                                <div class="form-group">
                                                    <label for="avatar">Profile Picture</label>
                                                    <div class="custom-file">
                                                        <input type="file" class="custom-file-input" name="avatar" id="avatar" accept="image/*">
                                                        <label class="custom-file-label" for="avatar">Choose file</label>
                                                    </div>
                                                    <small class="form-text text-muted">Upload a new profile picture (JPG, PNG, max 2MB)</small>
                                                </div>

                                                <div class="form-row">
                                                    <div class="form-group col-md-6">
                                                        <label for="firstName">First Name</label>
                                                        <input type="text" class="form-control" name="first_name" id="firstName" value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>" required>
                                                    </div>
                                                    <div class="form-group col-md-6">
                                                        <label for="lastName">Last Name</label>
                                                        <input type="text" class="form-control" name="last_name" id="lastName" value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>" required>
                                                    </div>
                                                </div>

                                                <div class="form-group">
                                                    <label for="email">Email Address</label>
                                                    <input type="email" class="form-control" name="email" id="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                                                </div>

                                                <div class="form-group">
                                                    <label for="phone">Phone Number</label>
                                                    <input type="text" class="form-control" name="phone" id="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                                </div>

                                                <div class="form-group">
                                                    <label for="username">Username</label>
                                                    <input type="text" class="form-control" id="username" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" readonly>
                                                    <small class="form-text text-muted">Username cannot be changed</small>
                                                </div>

                                                <button type="submit" class="btn btn-primary">
                                                    <i class="fa fa-save"></i> Update Profile
                                                </button>
                                            </form>
                                        </div>

                                        <!-- Security Tab -->
                                        <div class="tab-pane fade" id="security-tab">
                                            <form method="POST" id="passwordForm">
                                                <input type="hidden" name="action" value="change_password">
                                                
                                                <div class="form-group">
                                                    <label for="currentPassword">Current Password</label>
                                                    <input type="password" class="form-control" name="current_password" id="currentPassword" required>
                                                </div>

                                                <div class="form-group">
                                                    <label for="newPassword">New Password</label>
                                                    <input type="password" class="form-control" name="new_password" id="newPassword" required minlength="8">
                                                    <div class="progress mt-2" style="height: 5px;">
                                                        <div class="progress-bar" id="passwordStrength" role="progressbar" style="width: 0%"></div>
                                                    </div>
                                                    <small class="form-text text-muted">Minimum 8 characters required</small>
                                                </div>

                                                <div class="form-group">
                                                    <label for="confirmPassword">Confirm New Password</label>
                                                    <input type="password" class="form-control" name="confirm_password" id="confirmPassword" required>
                                                    <div id="passwordMatch" class="mt-2"></div>
                                                </div>

                                                <button type="submit" class="btn btn-warning">
                                                    <i class="fa fa-key"></i> Change Password
                                                </button>
                                            </form>

                                            <!-- Security Info -->
                                            <div class="mt-4">
                                                <h5>Security Information</h5>
                                                <div class="alert alert-info">
                                                    <h6><i class="fa fa-info-circle"></i> Password Requirements:</h6>
                                                    <ul class="mb-0">
                                                        <li>Minimum 8 characters</li>
                                                        <li>Include uppercase and lowercase letters</li>
                                                        <li>Include at least one number</li>
                                                        <li>Include at least one special character</li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Permissions Tab -->
                                        <div class="tab-pane fade" id="permissions-tab">
                                            <?php if (!empty($permissions_by_module)): ?>
                                                <div class="row">
                                                    <?php foreach ($permissions_by_module as $module => $permissions): ?>
                                                    <div class="col-md-6 mb-4">
                                                        <div class="card border-left-primary">
                                                            <div class="card-header">
                                                                <h6 class="mb-0">
                                                                    <i class="fa fa-key text-primary"></i>
                                                                    <?php echo ucfirst($module); ?> Module
                                                                </h6>
                                                            </div>
                                                            <div class="card-body">
                                                                <?php foreach ($permissions as $permission): ?>
                                                                <div class="d-flex align-items-center mb-2">
                                                                    <i class="fa fa-check text-success mr-2"></i>
                                                                    <div>
                                                                        <strong><?php echo htmlspecialchars($permission['display_name']); ?></strong>
                                                                        <br><small class="text-muted"><?php echo htmlspecialchars($permission['description']); ?></small>
                                                                    </div>
                                                                </div>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php else: ?>
                                                <div class="alert alert-warning">
                                                    <h5><i class="fa fa-exclamation-triangle"></i> No Permissions</h5>
                                                    <p class="mb-0">This user has no permissions assigned. Contact an administrator to assign a role.</p>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Activity Tab -->
                                        <div class="tab-pane fade" id="activity-tab">
                                            <div class="table-responsive">
                                                <table class="table table-striped">
                                                    <thead>
                                                        <tr>
                                                            <th>Action</th>
                                                            <th>Date & Time</th>
                                                            <th>IP Address</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($activity_logs as $log): ?>
                                                        <tr>
                                                            <td>
                                                                <div class="d-flex align-items-center">
                                                                    <i class="fa fa-circle text-primary mr-2" style="font-size: 8px;"></i>
                                                                    <?php echo htmlspecialchars($log['action']); ?>
                                                                </div>
                                                            </td>
                                                            <td><?php echo date('M j, Y g:i A', strtotime($log['timestamp'])); ?></td>
                                                            <td><code><?php echo htmlspecialchars($log['ip_address']); ?></code></td>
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
                </div>
            </div>
            <!-- #/ container -->
        </div>
        <!--**********************************
            Content body end
        ***********************************-->

        <?php include_once 'components/footer.php'; ?>

    <!-- Custom Page Scripts -->
    <script>
    $(document).ready(function() {
        // Custom file input
        $('.custom-file-input').on('change', function() {
            let fileName = $(this).val().split('\\').pop();
            $(this).siblings('.custom-file-label').addClass("selected").html(fileName);
        });

        // Password strength indicator
        $('#newPassword').on('input', function() {
            const password = $(this).val();
            let strength = 0;
            
            if (password.length >= 8) strength += 25;
            if (/[a-z]/.test(password)) strength += 25;
            if (/[A-Z]/.test(password)) strength += 25;
            if (/[0-9]/.test(password)) strength += 25;
            
            const progressBar = $('#passwordStrength');
            progressBar.css('width', strength + '%');
            
            if (strength < 50) {
                progressBar.removeClass('bg-warning bg-success').addClass('bg-danger');
            } else if (strength < 75) {
                progressBar.removeClass('bg-danger bg-success').addClass('bg-warning');
            } else {
                progressBar.removeClass('bg-danger bg-warning').addClass('bg-success');
            }
        });

        // Password confirmation
        $('#confirmPassword').on('input', function() {
            const newPassword = $('#newPassword').val();
            const confirmPassword = $(this).val();
            const matchDiv = $('#passwordMatch');
            
            if (confirmPassword === '') {
                matchDiv.html('');
                return;
            }
            
            if (newPassword === confirmPassword) {
                matchDiv.html('<small class="text-success"><i class="fa fa-check"></i> Passwords match</small>');
            } else {
                matchDiv.html('<small class="text-danger"><i class="fa fa-times"></i> Passwords do not match</small>');
            }
        });

        // Form validation
        $('#passwordForm').on('submit', function(e) {
            const newPassword = $('#newPassword').val();
            const confirmPassword = $('#confirmPassword').val();
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match');
                return false;
            }
        });
    });
    </script>

    <style>
    .border-left-primary {
        border-left: 0.25rem solid #4e73df !important;
    }

    .profile-photo img {
        border: 3px solid #f8f9fa;
    }

    .custom-file-label::after {
        content: "Browse";
    }

    .progress {
        border-radius: 10px;
    }

    .progress-bar {
        transition: width 0.3s ease;
    }

    /* Fix for tab content visibility */
    .tab-content .tab-pane {
        display: none;
    }
    .tab-content .tab-pane.active {
        display: block;
    }
    </style>
<?php 
if (isset($stmt) && $stmt instanceof mysqli_stmt) {
    @$stmt->close();
}
if (isset($perm_stmt) && $perm_stmt instanceof mysqli_stmt) {
    @$perm_stmt->close();
}
// if (isset($conn) && $conn instanceof mysqli) {
//     $conn->close();
//     $conn = null;
// }
?>

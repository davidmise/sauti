<?php
/**
 * Admin Login Page
 * Sauti Yetu Foundation Admin Panel
 */

// Start session
session_start();

// Include database config
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

$error = '';

// Check if already logged in
if (isset($_SESSION['admin_user_id'])) {
    header('Location: index.php');
    exit;
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        try {
            $conn = get_db_connection();
            
            $stmt = $conn->prepare("SELECT id, username, password_hash, first_name, last_name, status, must_change_password FROM admin_users WHERE username = ? OR email = ?");
            $stmt->bind_param("ss", $username, $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($user = $result->fetch_assoc()) {
                if ($user['status'] !== 'active') {
                    $error = 'Your account is not active. Please contact an administrator.';
                } elseif (password_verify($password, $user['password_hash'])) {
                    // Login successful - Set session variables
                    $_SESSION['admin_user_id'] = $user['id'];
                    $_SESSION['admin_username'] = $user['username'];
                    $_SESSION['admin_name'] = $user['first_name'] . ' ' . $user['last_name'];
                    $_SESSION['admin_first_name'] = $user['first_name'];
                    $_SESSION['admin_last_name'] = $user['last_name'];
                    $_SESSION['admin_must_change_password'] = $user['must_change_password'];
                    
                    // PERFORMANCE BOOST: Pre-load and cache permissions in session
                    $perm_query = "SELECT DISTINCT p.name FROM permissions p 
                                  INNER JOIN role_permissions rp ON p.id = rp.permission_id 
                                  INNER JOIN user_roles ur ON rp.role_id = ur.role_id 
                                  WHERE ur.user_id = ?";
                    if ($perm_stmt = $conn->prepare($perm_query)) {
                        $perm_stmt->bind_param("i", $user['id']);
                        if ($perm_stmt->execute()) {
                            $perm_result = $perm_stmt->get_result();
                            $permissions = [];
                            while ($perm_row = $perm_result->fetch_assoc()) {
                                $permissions[] = $perm_row['name'];
                            }
                            // Cache permissions in session for fast access
                            $_SESSION['admin_permissions'] = $permissions;
                            $_SESSION['admin_permissions_user_id'] = $user['id'];
                        }
                        $perm_stmt->close();
                    }
                    
                    // Update login count and last login time
                    $update_stmt = $conn->prepare("UPDATE admin_users SET login_count = login_count + 1, last_login = NOW() WHERE id = ?");
                    $update_stmt->bind_param("i", $user['id']);
                    $update_stmt->execute();
                    $update_stmt->close();
                    
                    // Redirect to profile if password must be changed, otherwise to dashboard
                    if ($user['must_change_password']) {
                        header('Location: profile.php?change_password=1');
                    } else {
                        header('Location: index.php');
                    }
                    exit;
                } else {
                    $error = 'Invalid username or password.';
                }
            } else {
                $error = 'Invalid username or password.';
            }
            
            $stmt->close();
            $conn->close(); // Properly close connection
        } catch (Exception $e) {
            error_log("Login database error: " . $e->getMessage());
            $error = 'A system error occurred. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html class="h-100" lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Admin Login - Sauti Yetu Foundation</title>
    <!-- Favicon icon -->
    <link rel="icon" type="image/png" sizes="16x16" href="../fav1.ico">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        /* Password toggle styles */
        .password-toggle {
            position: relative;
        }
        .password-toggle-icon {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #AFB4C5;
            font-size: 18px;
            z-index: 10;
        }
        .password-toggle-icon:hover {
            color: #7571f9;
        }
        
        /* Override form control for password field to accommodate icon */
        .password-toggle .form-control {
            padding-right: 40px;
        }
    </style>
</head>

<body class="h-100">
    
    <div id="preloader">
        <div class="loader">
            <svg class="circular" viewBox="25 25 50 50">
                <circle class="path" cx="50" cy="50" r="20" fill="none" stroke="#fff" stroke-width="3" stroke-miterlimit="10" />
            </svg>
        </div>
    </div>
    
    <div class="login-form-bg h-100">
        <div class="container h-100">
            <div class="row justify-content-center h-100">
                <div class="col-xl-6">
                    <div class="form-input-content">
                        <div class="card login-form mb-0">
                            <div class="card-body pt-5">
                                <a class="text-center" href="../index.php"> 
                                    <h4>Sauti Yetu Foundation</h4>
                                </a>
        
                                <form class="mt-5 mb-5 login-input" method="POST">
                                    <?php if ($error): ?>
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        <strong>Error!</strong> <?php echo htmlspecialchars($error); ?>
                                        <button type="button" class="close" data-dismiss="alert">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="form-group">
                                        <input type="text" class="form-control" name="username" 
                                               placeholder="Username or Email" required 
                                               value="<?php echo htmlspecialchars($username ?? ''); ?>">
                                    </div>
                                    <div class="form-group password-toggle">
                                        <input type="password" class="form-control" name="password" id="password"
                                               placeholder="Password" required>
                                        <i class="fa fa-eye password-toggle-icon" id="togglePassword"></i>
                                    </div>
                                    <button class="btn login-form__btn submit w-100" type="submit">Sign In</button>
                                </form>
                                <p class="mt-5 login-form__footer">Forgot your password? <a href="forgot-password.php" class="text-primary">Reset Password</a></p>
                                
                                <!-- Demo credentials -->
                                <div class="text-center border-top pt-4">
                                    <small class="text-muted">Demo Credentials:</small><br>
                                    <small class="text-info">Username: <strong>admin</strong> | Password: <strong>admin123</strong></small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="assets/plugins/common/common.min.js"></script>
    <script src="assets/js/custom.min.js"></script>
    <script src="assets/js/settings.js"></script>
    <script src="assets/js/gleek.js"></script>

    <!-- Password Toggle Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const togglePassword = document.getElementById('togglePassword');
            const password = document.getElementById('password');

            togglePassword.addEventListener('click', function() {
                // Toggle the type attribute
                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                password.setAttribute('type', type);
                
                // Toggle the eye icon
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });
        });
    </script>

</body>
</html>

<?php
/**
 * Authentication functions for admin panel
 */

// Always start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is authenticated
 */
function is_admin_authenticated() {
    return isset($_SESSION['admin_user_id']) && !empty($_SESSION['admin_user_id']);
}

/**
 * Get current admin user info with enhanced caching
 */
function get_current_admin_user() {
    if (!is_admin_authenticated()) {
        return null;
    }
    
    // Return cached user data from session
    return [
        'id' => $_SESSION['admin_user_id'],
        'username' => $_SESSION['admin_username'] ?? '',
        'first_name' => $_SESSION['admin_first_name'] ?? '',
        'last_name' => $_SESSION['admin_last_name'] ?? '',
        'name' => $_SESSION['admin_name'] ?? '',
        'email' => $_SESSION['admin_email'] ?? '',
        'role_name' => $_SESSION['admin_role_name'] ?? '',
        'avatar' => $_SESSION['admin_avatar'] ?? '',
        'phone' => $_SESSION['admin_phone'] ?? '',
        'must_change_password' => $_SESSION['admin_must_change_password'] ?? false,
        'permissions' => $_SESSION['admin_permissions'] ?? []
    ];
}

/**
 * Require authentication - redirect to login if not authenticated
 */
function require_admin_auth() {
    if (!is_admin_authenticated()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Logout admin user
 */
function admin_logout() {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

/**
 * Check if user has specific permission (PERFORMANCE OPTIMIZED)
 */
function has_permission($permission) {
    if (!is_admin_authenticated()) {
        return false;
    }

    // Always allow super admin (role_name = 'super_admin' or role_id = 1)
    $user = get_current_admin_user();
    if ($user && (isset($user['role_name']) && $user['role_name'] === 'super_admin')) {
        return true;
    }
    if ($user && isset($user['id']) && $user['id'] == 1) { // fallback: user_id 1 is super admin
        return true;
    }

    // Cache permissions per-request to avoid repeated queries
    static $permCacheInitialized = false;
    static $permCache = [];
    if (!$permCacheInitialized) {
        // Use session cache if available (fastest path)
        if (isset($_SESSION['admin_permissions']) && 
            isset($_SESSION['admin_permissions_user_id']) && 
            $_SESSION['admin_permissions_user_id'] == $user['id']) {
            $permCache = array_fill_keys($_SESSION['admin_permissions'], true);
        } else {
            // Fallback to database query (will cache in session)
            $permCache = array_fill_keys(get_user_permissions($user['id']), true);
        }
        $permCacheInitialized = true;
    }

    // Exact match
    if (isset($permCache[$permission])) {
        return true;
    }

    // Support module wildcard checks like `news.*` if used
    if (function_exists('str_ends_with') && str_ends_with($permission, '.*')) {
        $prefix = substr($permission, 0, -2) . '.';
        foreach (array_keys($permCache) as $key) {
            if (strpos($key, $prefix) === 0) {
                return true;
            }
        }
    }

    return false;
}

/**
 * Require a specific permission or stop with 403
 */
function require_permission($permission) {
    if (!has_permission($permission)) {
        http_response_code(403);
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>403 Forbidden</title>';
        echo '<link rel="stylesheet" href="assets/css/style.css"></head><body>';
        echo '<div style="max-width:720px;margin:80px auto;text-align:center">';
        echo '<h1>403 - Forbidden</h1>';
        echo '<p>You do not have permission to access this page (' . htmlspecialchars($permission) . ').</p>';
        echo '<p><a href="index.php">Return to dashboard</a></p>';
        echo '</div></body></html>';
        exit;
    }
}

/**
 * Clear permission cache (call this when user roles/permissions change)
 */
function clear_permission_cache($user_id = null) {
    if ($user_id && isset($_SESSION['admin_permissions_user_id']) && 
        $_SESSION['admin_permissions_user_id'] == $user_id) {
        unset($_SESSION['admin_permissions']);
        unset($_SESSION['admin_permissions_user_id']);
    } elseif ($user_id === null) {
        // Clear all permission cache
        unset($_SESSION['admin_permissions']);
        unset($_SESSION['admin_permissions_user_id']);
    }
}

/**
 * Get user's role and permissions with session caching (RELIABLE CONNECTION HANDLING)
 */
function get_user_permissions($user_id) {
    // Check if permissions are already cached in session
    if (isset($_SESSION['admin_permissions']) && 
        isset($_SESSION['admin_permissions_user_id']) && 
        $_SESSION['admin_permissions_user_id'] == $user_id) {
        return $_SESSION['admin_permissions'];
    }
    
    try {
        require_once dirname(dirname(__DIR__)) . '/app/database/config.php';
        
        $conn = get_db_connection();
        $permissions = [];
        
        $query = "SELECT DISTINCT p.name FROM permissions p 
                  INNER JOIN role_permissions rp ON p.id = rp.permission_id 
                  INNER JOIN user_roles ur ON rp.role_id = ur.role_id 
                  WHERE ur.user_id = ?";
        
        if ($stmt = $conn->prepare($query)) {
            $stmt->bind_param("i", $user_id);
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $permissions[] = $row['name'];
                }
            }
            $stmt->close();
        }
        
        $conn->close(); // Properly close connection
        
        // Cache permissions in session for faster subsequent access
        $_SESSION['admin_permissions'] = $permissions;
        $_SESSION['admin_permissions_user_id'] = $user_id;
        
        return $permissions;
    } catch (Exception $e) {
        error_log("Permission loading error: " . $e->getMessage());
        return [];
    }
}
?>

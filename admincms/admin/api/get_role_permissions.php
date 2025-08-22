<?php
/**
 * API: Get Role Permissions
 * Returns detailed permissions for a role grouped by module
 */

header('Content-Type: application/json');

// Include database config
require_once dirname(dirname(dirname(__DIR__))) . '/app/database/config.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid role ID']);
    exit;
}

$conn = get_db_connection();
$role_id = (int)$_GET['id'];

// Get role name
$role_query = "SELECT display_name FROM roles WHERE id = ?";
$stmt = $conn->prepare($role_query);
$stmt->bind_param("i", $role_id);
$stmt->execute();
$role_result = $stmt->get_result();
$role = $role_result->fetch_assoc();

if (!$role) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Role not found']);
    exit;
}

// Get role permissions with details
$permissions_query = "SELECT p.* FROM permissions p 
                     INNER JOIN role_permissions rp ON p.id = rp.permission_id 
                     WHERE rp.role_id = ?
                     ORDER BY p.module, p.display_name";
$perm_stmt = $conn->prepare($permissions_query);
$perm_stmt->bind_param("i", $role_id);
$perm_stmt->execute();
$permissions_result = $perm_stmt->get_result();

$permissions_by_module = [];
while ($perm = $permissions_result->fetch_assoc()) {
    $permissions_by_module[$perm['module']][] = $perm;
}

echo json_encode([
    'success' => true,
    'role_name' => $role['display_name'],
    'permissions' => $permissions_by_module
]);

$stmt->close();
$perm_stmt->close();
$conn->close();
?>

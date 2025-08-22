<?php
/**
 * API: Get Role Data
 * Returns role information and permissions for editing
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

// Get role data
$role_query = "SELECT * FROM roles WHERE id = ?";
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

// Get role permissions
$permissions_query = "SELECT permission_id FROM role_permissions WHERE role_id = ?";
$perm_stmt = $conn->prepare($permissions_query);
$perm_stmt->bind_param("i", $role_id);
$perm_stmt->execute();
$permissions_result = $perm_stmt->get_result();

$permissions = [];
while ($perm = $permissions_result->fetch_assoc()) {
    $permissions[] = (int)$perm['permission_id'];
}

echo json_encode([
    'success' => true,
    'role' => $role,
    'permissions' => $permissions
]);

$stmt->close();
$perm_stmt->close();
$conn->close();
?>

<?php
/**
 * Roles and Permissions Management
 * Sauti Yetu Foundation Admin Panel
 */

// Include authentication
require_once 'auth.php';
require_admin_auth();
// Require view permission for roles page
if (!has_permission('roles.view')) { require_permission('roles.view'); }

// Set page variables
$page_title = "Roles & Permissions - Sauti Yetu Foundation Admin";
$description = "Manage system roles and permissions";

// Additional CSS and JS files needed for this page
$additional_css = [
    'https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap4.min.css',
    'assets/css/emergency-fix.css'
];

$additional_js = [
    'https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js',
    'https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap4.min.js'
];

// Include database config
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

$conn = get_db_connection();
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create_role') {
        if (!has_permission('roles.manage')) { require_permission('roles.manage'); }
        $name = trim($_POST['name']);
        $display_name = trim($_POST['display_name']);
        $description = trim($_POST['description']);
        $permissions = $_POST['permissions'] ?? [];
        
        // Validate inputs
        if (empty($name) || empty($display_name)) {
            $error = 'Role name and display name are required.';
        } else {
            // Check if role name already exists
            $check_stmt = $conn->prepare("SELECT id FROM roles WHERE name = ?");
            $check_stmt->bind_param("s", $name);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows > 0) {
                $error = 'Role name already exists.';
            } else {
                $stmt = $conn->prepare("INSERT INTO roles (name, display_name, description) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $name, $display_name, $description);
                
                if ($stmt->execute()) {
                    $role_id = $conn->insert_id;
                    
                    // Assign permissions
                    foreach ($permissions as $permission_id) {
                        $perm_stmt = $conn->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
                        $perm_stmt->bind_param("ii", $role_id, $permission_id);
                        $perm_stmt->execute();
                        $perm_stmt->close();
                    }
                    
                    $message = 'Role created successfully!';
                } else {
                    $error = 'Error creating role: ' . $stmt->error;
                }
                $stmt->close();
            }
            $check_stmt->close();
        }
    }
    
    if ($action === 'update_role') {
        if (!has_permission('roles.manage')) { require_permission('roles.manage'); }
        $role_id = (int)$_POST['role_id'];
        $display_name = trim($_POST['display_name']);
        $description = trim($_POST['description']);
        $permissions = $_POST['permissions'] ?? [];
        
        // Check if role is system role (can't be modified)
        $role_check = $conn->query("SELECT is_system FROM roles WHERE id = $role_id")->fetch_row();
        if ($role_check && $role_check[0]) {
            $error = 'Cannot modify system roles.';
        } else {
            $stmt = $conn->prepare("UPDATE roles SET display_name = ?, description = ? WHERE id = ?");
            $stmt->bind_param("ssi", $display_name, $description, $role_id);
            
            if ($stmt->execute()) {
                // Update permissions
                $conn->query("DELETE FROM role_permissions WHERE role_id = $role_id");
                foreach ($permissions as $permission_id) {
                    $perm_stmt = $conn->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
                    $perm_stmt->bind_param("ii", $role_id, $permission_id);
                    $perm_stmt->execute();
                    $perm_stmt->close();
                }
                
                $message = 'Role updated successfully!';
            } else {
                $error = 'Error updating role: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
    
    if ($action === 'delete_role') {
        if (!has_permission('roles.manage')) { require_permission('roles.manage'); }
        $role_id = (int)$_POST['role_id'];
        
        // Check if role is system role or has users assigned
        $role_check = $conn->query("SELECT is_system FROM roles WHERE id = $role_id")->fetch_row();
        $user_count = $conn->query("SELECT COUNT(*) FROM user_roles WHERE role_id = $role_id")->fetch_row()[0];
        
        if ($role_check && $role_check[0]) {
            $error = 'Cannot delete system roles.';
        } elseif ($user_count > 0) {
            $error = 'Cannot delete role that has users assigned to it.';
        } else {
            $stmt = $conn->prepare("DELETE FROM roles WHERE id = ?");
            $stmt->bind_param("i", $role_id);
            
            if ($stmt->execute()) {
                $message = 'Role deleted successfully!';
            } else {
                $error = 'Error deleting role: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Get all roles with permission counts
$roles_query = "SELECT r.*, 
                COUNT(rp.permission_id) as permission_count,
                COUNT(ur.user_id) as user_count
                FROM roles r 
                LEFT JOIN role_permissions rp ON r.id = rp.role_id 
                LEFT JOIN user_roles ur ON r.id = ur.role_id
                GROUP BY r.id
                ORDER BY r.is_system DESC, r.display_name";
$roles = $conn->query($roles_query)->fetch_all(MYSQLI_ASSOC);

// Get all permissions grouped by module
$permissions_query = "SELECT * FROM permissions ORDER BY module, display_name";
$permissions = $conn->query($permissions_query)->fetch_all(MYSQLI_ASSOC);

// Group permissions by module
$permissions_by_module = [];
foreach ($permissions as $permission) {
    $permissions_by_module[$permission['module']][] = $permission;
}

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
                            <li class="breadcrumb-item active"><a href="javascript:void(0)">Roles & Permissions</a></li>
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

                <!-- Roles Management Content -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <h4 class="card-title">Roles & Permissions Management</h4>
                                <p class="text-muted m-b-15">Create and manage user roles with specific permissions</p>

                                <!-- Roles Table -->
                                <div class="row">
                                    <div class="col-12">
                                        <div class="card">
                                            <div class="card-header">
                                                <h5 class="card-title mb-0">System Roles</h5>
                                                <div class="card-actions">
                                                    <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#roleModal">
                                                        <i class="fa fa-plus"></i> Create Role
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="card-body">
                                                <div class="table-responsive">
                                                    <table class="table table-striped table-responsive-sm" id="rolesTable">
                                                        <thead>
                                                            <tr>
                                                                <th>Role Name</th>
                                                                <th>Description</th>
                                                                <th>Users</th>
                                                                <th>Permissions</th>
                                                                <th>Type</th>
                                                                <th>Actions</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php foreach ($roles as $role): ?>
                                                            <tr>
                                                                <td>
                                                                    <h6 class="mb-0"><?php echo htmlspecialchars($role['display_name']); ?></h6>
                                                                    <small class="text-muted"><?php echo htmlspecialchars($role['name']); ?></small>
                                                                </td>
                                                                <td>
                                                                    <p class="mb-0 text-wrap" style="max-width: 300px;">
                                                                        <?php echo htmlspecialchars($role['description']); ?>
                                                                    </p>
                                                                </td>
                                                                <td>
                                                                    <span class="badge badge-info">
                                                                        <?php echo $role['user_count']; ?> user<?php echo $role['user_count'] !== 1 ? 's' : ''; ?>
                                                                    </span>
                                                                </td>
                                                                <td>
                                                                    <span class="badge badge-success">
                                                                        <?php echo $role['permission_count']; ?> permission<?php echo $role['permission_count'] !== 1 ? 's' : ''; ?>
                                                                    </span>
                                                                </td>
                                                                <td>
                                                                    <?php if ($role['is_system']): ?>
                                                                        <span class="badge badge-warning">System</span>
                                                                    <?php else: ?>
                                                                        <span class="badge badge-secondary">Custom</span>
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td>
                                                                    <div class="dropdown">
                                                                        <button class="btn btn-secondary btn-sm dropdown-toggle" type="button" data-toggle="dropdown">
                                                                            <i class="fa fa-cog"></i>
                                                                        </button>
                                                                        <div class="dropdown-menu">
                                                                            <a class="dropdown-item view-permissions-btn" href="#" data-role-id="<?php echo $role['id']; ?>">
                                                                                <i class="fa fa-eye"></i> View Permissions
                                                                            </a>
                                                                            <a class="dropdown-item edit-role-btn" href="#" data-role-id="<?php echo $role['id']; ?>">
                                                                                <i class="fa fa-edit"></i> Edit
                                                                            </a>
                                                                            <?php if (!$role['is_system'] && $role['user_count'] == 0): ?>
                                                                                <div class="dropdown-divider"></div>
                                                                                <a class="dropdown-item text-danger delete-role-btn" href="#" data-role-id="<?php echo $role['id']; ?>" data-role-name="<?php echo htmlspecialchars($role['display_name']); ?>">
                                                                                    <i class="fa fa-trash"></i> Delete
                                                                                </a>
                                                                            <?php endif; ?>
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

                                <!-- Permissions Overview -->
                                <div class="row mt-4">
                                    <div class="col-12">
                                        <div class="card">
                                            <div class="card-header">
                                                <h5 class="card-title mb-0">System Permissions</h5>
                                            </div>
                                            <div class="card-body">
                                                <div class="row">
                                                    <?php foreach ($permissions_by_module as $module => $module_perms): ?>
                                                    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
                                                        <div class="card border-left-info shadow h-100 py-2">
                                                            <div class="card-body">
                                                                <div class="row no-gutters align-items-center">
                                                                    <div class="col mr-2">
                                                                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                                                            <?php echo ucfirst($module); ?>
                                                                        </div>
                                                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                                            <?php echo count($module_perms); ?> permission<?php echo count($module_perms) !== 1 ? 's' : ''; ?>
                                                                        </div>
                                                                        <div class="text-muted small">
                                                                            <?php 
                                                                            $sample_perms = array_slice($module_perms, 0, 2);
                                                                            $perm_names = array_map(function($p) { return $p['display_name']; }, $sample_perms);
                                                                            echo implode(', ', $perm_names);
                                                                            if (count($module_perms) > 2) echo '...';
                                                                            ?>
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-auto">
                                                                        <i class="fa fa-key fa-2x text-gray-300"></i>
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

        <!-- Role Modal -->
        <div class="modal fade" id="roleModal">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <form method="POST" id="roleForm">
                        <input type="hidden" name="action" value="create_role">
                        <input type="hidden" name="role_id" id="roleId" value="0">
                        
                        <div class="modal-header">
                            <h5 class="modal-title" id="roleModalTitle">Create New Role</h5>
                            <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                        </div>
                        <div class="modal-body">
                            <div class="basic-form">
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="roleName">Role Name *</label>
                                        <input type="text" class="form-control" name="name" id="roleName" required pattern="[a-z_]+" title="Only lowercase letters and underscores allowed">
                                        <small class="form-text text-muted">Internal role name (lowercase, underscores only)</small>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="roleDisplayName">Display Name *</label>
                                        <input type="text" class="form-control" name="display_name" id="roleDisplayName" required>
                                        <small class="form-text text-muted">Human-readable role name</small>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="roleDescription">Description</label>
                                    <textarea class="form-control" name="description" id="roleDescription" rows="3"></textarea>
                                </div>

                                <div class="form-group">
                                    <label>Permissions</label>
                                    <div class="permissions-container">
                                        <?php foreach ($permissions_by_module as $module => $module_perms): ?>
                                        <div class="card mb-3">
                                            <div class="card-header">
                                                <h6 class="mb-0">
                                                    <input type="checkbox" class="module-toggle mr-2" data-module="<?php echo $module; ?>">
                                                    <?php echo ucfirst($module); ?> Module
                                                    <small class="text-muted">(<?php echo count($module_perms); ?> permissions)</small>
                                                </h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="row">
                                                    <?php foreach ($module_perms as $permission): ?>
                                                    <div class="col-md-6">
                                                        <div class="form-check">
                                                            <input class="form-check-input permission-checkbox" type="checkbox" 
                                                                   name="permissions[]" value="<?php echo $permission['id']; ?>" 
                                                                   data-module="<?php echo $module; ?>"
                                                                   id="perm_<?php echo $permission['id']; ?>">
                                                            <label class="form-check-label" for="perm_<?php echo $permission['id']; ?>">
                                                                <strong><?php echo htmlspecialchars($permission['display_name']); ?></strong>
                                                                <br><small class="text-muted"><?php echo htmlspecialchars($permission['description']); ?></small>
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save Role</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- View Permissions Modal -->
        <div class="modal fade" id="viewPermissionsModal">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="viewPermissionsTitle">Role Permissions</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div id="permissionsContent">
                            <!-- Content loaded via JavaScript -->
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>

        <?php include_once 'components/footer.php'; ?>

    <!-- Custom Page Scripts -->
    <script>
    $(document).ready(function() {
        // Initialize DataTable
        setTimeout(function() {
            if ($.fn.DataTable) {
                $('#rolesTable').DataTable({
                    "pageLength": 25,
                    "ordering": true,
                    "order": [[0, 'asc']],
                    "responsive": true
                });
            }
        }, 500);

        // Module toggle checkboxes
        $(document).on('change', '.module-toggle', function() {
            const module = $(this).data('module');
            const isChecked = $(this).is(':checked');
            $(`.permission-checkbox[data-module="${module}"]`).prop('checked', isChecked);
        });

        // Update module toggle when individual permissions change
        $(document).on('change', '.permission-checkbox', function() {
            const module = $(this).data('module');
            const totalInModule = $(`.permission-checkbox[data-module="${module}"]`).length;
            const checkedInModule = $(`.permission-checkbox[data-module="${module}"]:checked`).length;
            
            const moduleToggle = $(`.module-toggle[data-module="${module}"]`);
            moduleToggle.prop('checked', checkedInModule > 0);
            moduleToggle.prop('indeterminate', checkedInModule > 0 && checkedInModule < totalInModule);
        });

        // Edit role button
        $(document).on('click', '.edit-role-btn', function(e) {
            e.preventDefault();
            const roleId = $(this).data('role-id');
            
            // Get role data via AJAX
            $.get('api/get_role.php', {id: roleId}, function(data) {
                if (data.success) {
                    const role = data.role;
                    $('#roleModalTitle').text('Edit Role');
                    $('#roleForm input[name="action"]').val('update_role');
                    $('#roleId').val(role.id);
                    $('#roleName').val(role.name).prop('readonly', role.is_system);
                    $('#roleDisplayName').val(role.display_name).prop('readonly', role.is_system);
                    $('#roleDescription').val(role.description).prop('readonly', role.is_system);
                    
                    // Clear all checkboxes
                    $('.permission-checkbox').prop('checked', false);
                    $('.module-toggle').prop('checked', false);
                    
                    // Check role permissions
                    data.permissions.forEach(function(permId) {
                        $(`#perm_${permId}`).prop('checked', true);
                    });
                    
                    // Update module toggles
                    $('.module-toggle').each(function() {
                        const module = $(this).data('module');
                        const totalInModule = $(`.permission-checkbox[data-module="${module}"]`).length;
                        const checkedInModule = $(`.permission-checkbox[data-module="${module}"]:checked`).length;
                        $(this).prop('checked', checkedInModule === totalInModule);
                        $(this).prop('indeterminate', checkedInModule > 0 && checkedInModule < totalInModule);
                    });
                    
                    // Disable form if system role
                    if (role.is_system) {
                        $('#roleForm input, #roleForm textarea, #roleForm input[type="checkbox"]').prop('disabled', true);
                        $('#roleForm button[type="submit"]').hide();
                    }
                    
                    $('#roleModal').modal('show');
                }
            }).fail(function() {
                alert('Error loading role data');
            });
        });

        // View permissions button
        $(document).on('click', '.view-permissions-btn', function(e) {
            e.preventDefault();
            const roleId = $(this).data('role-id');
            
            // Get role permissions via AJAX
            $.get('api/get_role_permissions.php', {id: roleId}, function(data) {
                if (data.success) {
                    $('#viewPermissionsTitle').text(`${data.role_name} - Permissions`);
                    
                    let content = '';
                    Object.keys(data.permissions).forEach(function(module) {
                        content += `<div class="card mb-3">
                            <div class="card-header">
                                <h6 class="mb-0">${module.charAt(0).toUpperCase() + module.slice(1)} Module</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">`;
                        
                        data.permissions[module].forEach(function(perm) {
                            content += `<div class="col-md-6 mb-2">
                                <i class="fa fa-check text-success mr-2"></i>
                                <strong>${perm.display_name}</strong><br>
                                <small class="text-muted ml-4">${perm.description}</small>
                            </div>`;
                        });
                        
                        content += '</div></div></div>';
                    });
                    
                    $('#permissionsContent').html(content);
                    $('#viewPermissionsModal').modal('show');
                }
            }).fail(function() {
                alert('Error loading permissions');
            });
        });

        // Delete role button
        $(document).on('click', '.delete-role-btn', function(e) {
            e.preventDefault();
            const roleId = $(this).data('role-id');
            const roleName = $(this).data('role-name');
            
            if (confirm(`Are you sure you want to delete role "${roleName}"? This action cannot be undone.`)) {
                const form = $('<form method="POST" style="display:none;">');
                form.append('<input type="hidden" name="action" value="delete_role">');
                form.append('<input type="hidden" name="role_id" value="' + roleId + '">');
                $('body').append(form);
                form.submit();
            }
        });

        // Reset form when modal is closed
        $('#roleModal').on('hidden.bs.modal', function() {
            $('#roleModalTitle').text('Create New Role');
            $('#roleForm')[0].reset();
            $('#roleForm input[name="action"]').val('create_role');
            $('#roleId').val(0);
            $('#roleName, #roleDisplayName, #roleDescription').prop('readonly', false);
            $('#roleForm input, #roleForm textarea, #roleForm input[type="checkbox"]').prop('disabled', false);
            $('#roleForm button[type="submit"]').show();
            $('.permission-checkbox, .module-toggle').prop('checked', false);
        });
    });
    </script>

    <style>
    .card-actions {
        margin-left: auto;
    }

    .card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .border-left-info {
        border-left: 0.25rem solid #36b9cc !important;
    }

    .permissions-container {
        max-height: 400px;
        overflow-y: auto;
    }

    .form-check {
        margin-bottom: 1rem;
    }

    .form-check-label {
        cursor: pointer;
    }

    input[type="checkbox"]:indeterminate {
        opacity: 0.5;
    }
    </style>


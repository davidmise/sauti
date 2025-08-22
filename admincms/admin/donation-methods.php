<?php
/**
 * Donation Methods Management
 * Admin interface for managing mobile payment methods
 */

require_once dirname(__DIR__, 2) . '/app/database/config.php';

session_start();

$conn = get_db_connection();
$message = '';
$error = '';

// Create donation_methods table if it doesn't exist
$create_methods_table = "CREATE TABLE IF NOT EXISTS donation_methods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    method_name VARCHAR(50) NOT NULL,
    display_name VARCHAR(100) NOT NULL,
    description TEXT,
    instructions TEXT,
    account_number VARCHAR(50),
    is_active BOOLEAN DEFAULT TRUE,
    sort_order INT DEFAULT 0,
    card_class VARCHAR(50),
    color_class VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
$conn->query($create_methods_table);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save_method') {
        $id = (int)$_POST['id'];
        $method_name = $_POST['method_name'];
        $display_name = $_POST['display_name'];
        $description = $_POST['description'];
        $instructions = $_POST['instructions'];
        $account_number = $_POST['account_number'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $sort_order = (int)$_POST['sort_order'];
        $card_class = $_POST['card_class'];
        $color_class = $_POST['color_class'];
        
        if ($id > 0) {
            // Update existing method
            $stmt = $conn->prepare("UPDATE donation_methods SET method_name = ?, display_name = ?, description = ?, instructions = ?, account_number = ?, is_active = ?, sort_order = ?, card_class = ?, color_class = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("sssssiissi", $method_name, $display_name, $description, $instructions, $account_number, $is_active, $sort_order, $card_class, $color_class, $id);
        } else {
            // Create new method
            $stmt = $conn->prepare("INSERT INTO donation_methods (method_name, display_name, description, instructions, account_number, is_active, sort_order, card_class, color_class) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssiiss", $method_name, $display_name, $description, $instructions, $account_number, $is_active, $sort_order, $card_class, $color_class);
        }
        
        if ($stmt->execute()) {
            $message = 'Payment method saved successfully!';
        } else {
            $error = 'Error saving payment method: ' . $stmt->error;
        }
        $stmt->close();
    }
    
    if ($action === 'delete_method') {
        $id = (int)$_POST['id'];
        $stmt = $conn->prepare("DELETE FROM donation_methods WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $message = 'Payment method deleted successfully!';
        } else {
            $error = 'Error deleting payment method: ' . $stmt->error;
        }
        $stmt->close();
    }
}

// Get all payment methods
$methods = [];
$methods_query = "SELECT * FROM donation_methods ORDER BY sort_order, method_name";
$methods_result = $conn->query($methods_query);
if ($methods_result && $methods_result->num_rows > 0) {
    while ($row = $methods_result->fetch_assoc()) {
        $methods[] = $row;
    }
}

// Insert default methods if no methods exist
if (empty($methods)) {
    $default_methods = [
        ['mpesa', 'M-Pesa', 'Jinsi Ya Kulipia', "Dial *150*00#\nSelect 1 > Send Money\nSelect 3 > To Bank\nSelect 2 > NMB\nSelect 1> Enter Reference\nAccount No. 51710082625\nEnter Amount\nEnter PIN\nPress 1 To Accept", '51710082625', 1, 1, 'd-front', 'm-pesa'],
        ['airtel', 'Airtel Money', 'Jinsi Ya Kulipia', "Dial *150*60#\nSelect 5 > Bank Transfer\nSelect 2 > NMB Bank\nAccount No. 51710082625\nEnter Amount\nEnter PIN\nConfirm Transaction", '51710082625', 1, 2, 'd-front2', 'airtel'],
        ['tigo', 'Tigo Pesa', 'Jinsi Ya Kulipia', "Dial *150*71#\nSelect 4 > Bank\nSelect 2 > NMB\nAccount No. 51710082625\nEnter Amount\nEnter PIN\nConfirm Transfer", '51710082625', 1, 3, 'd-front3', 'tigo'],
        ['halopesa', 'HaloPesa', 'Jinsi Ya Kulipia', "Dial *150*88#\nSelect 4 > Bank Transfer\nSelect 2 > NMB Bank\nAccount No. 51710082625\nEnter Amount\nEnter PIN\nConfirm Transaction", '51710082625', 1, 4, 'd-front4', 'halopesa']
    ];

    foreach ($default_methods as $method) {
        $stmt = $conn->prepare("INSERT INTO donation_methods (method_name, display_name, description, instructions, account_number, is_active, sort_order, card_class, color_class) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssiis", $method[0], $method[1], $method[2], $method[3], $method[4], $method[5], $method[6], $method[7], $method[8]);
        $stmt->execute();
        $stmt->close();
    }
    
    // Refresh the methods
    $methods_result = $conn->query($methods_query);
    if ($methods_result && $methods_result->num_rows > 0) {
        while ($row = $methods_result->fetch_assoc()) {
            $methods[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donation Methods Management - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="contacts.php">
                                <i class="fas fa-envelope"></i> Contact Messages
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="donations.php">
                                <i class="fas fa-heart"></i> Donations
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="donation-content.php">
                                <i class="fas fa-edit"></i> Donation Page Content
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="donation-methods.php">
                                <i class="fas fa-credit-card"></i> Payment Methods
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="bank-settings.php">
                                <i class="fas fa-university"></i> Bank Settings
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="donation-page-settings.php">
                                <i class="fas fa-cogs"></i> Page Settings
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Payment Methods Management</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMethodModal">
                            <i class="fas fa-plus"></i> Add New Method
                        </button>
                    </div>
                </div>

                <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Payment Methods Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Mobile Payment Methods</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped" id="methodsTable">
                                <thead>
                                    <tr>
                                        <th>Method</th>
                                        <th>Display Name</th>
                                        <th>Account Number</th>
                                        <th>Status</th>
                                        <th>Sort Order</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($methods as $method): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-info"><?php echo htmlspecialchars($method['method_name']); ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars($method['display_name']); ?></td>
                                        <td><?php echo htmlspecialchars($method['account_number'] ?? ''); ?></td>
                                        <td>
                                            <span class="badge <?php echo $method['is_active'] ? 'bg-success' : 'bg-warning'; ?>">
                                                <?php echo $method['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td><?php echo $method['sort_order']; ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary edit-method-btn" 
                                                    data-id="<?php echo $method['id']; ?>">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger delete-method-btn" 
                                                    data-id="<?php echo $method['id']; ?>">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Preview Section -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">Payment Methods Preview</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($methods as $method): ?>
                                <?php if ($method['is_active']): ?>
                                <div class="col-lg-6 col-xl-3 mb-3">
                                    <div class="card h-100 text-white <?php echo htmlspecialchars($method['card_class']); ?>" 
                                         style="background: linear-gradient(135deg, 
                                            <?php 
                                            switch($method['color_class']) {
                                                case 'm-pesa': echo '#00a651, #007a3d'; break;
                                                case 'airtel': echo '#ff0000, #cc0000'; break;
                                                case 'tigo': echo '#00b8d4, #0288d1'; break;
                                                case 'halopesa': echo '#ff9800, #f57c00'; break;
                                                default: echo '#6c757d, #495057';
                                            }
                                            ?>);">
                                        <div class="card-body">
                                            <h6 class="card-title"><?php echo htmlspecialchars($method['display_name']); ?></h6>
                                            <p class="card-text small"><?php echo htmlspecialchars($method['description']); ?></p>
                                            <div class="instructions">
                                                <?php 
                                                $instructions = explode("\n", $method['instructions']);
                                                foreach (array_slice($instructions, 0, 3) as $instruction): 
                                                    if (trim($instruction)): ?>
                                                        <p class="mb-0 small"><?php echo htmlspecialchars($instruction); ?></p>
                                                    <?php endif;
                                                endforeach; ?>
                                                <?php if (count($instructions) > 3): ?>
                                                    <p class="mb-0 small">...</p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Add/Edit Method Modal -->
    <div class="modal fade" id="addMethodModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="methodForm">
                    <input type="hidden" name="action" value="save_method">
                    <input type="hidden" name="id" id="methodId" value="0">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Add New Payment Method</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="methodName" class="form-label">Method Name</label>
                                    <input type="text" class="form-control" name="method_name" id="methodName" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="displayName" class="form-label">Display Name</label>
                                    <input type="text" class="form-control" name="display_name" id="displayName" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <input type="text" class="form-control" name="description" id="description">
                        </div>

                        <div class="mb-3">
                            <label for="instructions" class="form-label">Instructions</label>
                            <textarea class="form-control" name="instructions" id="instructions" rows="6" 
                                      placeholder="Enter each step on a new line"></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="accountNumber" class="form-label">Account Number</label>
                                    <input type="text" class="form-control" name="account_number" id="accountNumber">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="sortOrder" class="form-label">Sort Order</label>
                                    <input type="number" class="form-control" name="sort_order" id="sortOrder" value="1" min="1">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <div class="form-check form-switch mt-4">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="isActive" checked>
                                        <label class="form-check-label" for="isActive">Active</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="cardClass" class="form-label">Card CSS Class</label>
                                    <select class="form-select" name="card_class" id="cardClass">
                                        <option value="d-front">Default Green (M-Pesa)</option>
                                        <option value="d-front2">Red (Airtel)</option>
                                        <option value="d-front3">Blue (Tigo)</option>
                                        <option value="d-front4">Orange (HaloPesa)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="colorClass" class="form-label">Color Theme</label>
                                    <select class="form-select" name="color_class" id="colorClass">
                                        <option value="m-pesa">M-Pesa Green</option>
                                        <option value="airtel">Airtel Red</option>
                                        <option value="tigo">Tigo Blue</option>
                                        <option value="halopesa">HaloPesa Orange</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="deleteForm">
                    <input type="hidden" name="action" value="delete_method">
                    <input type="hidden" name="id" id="deleteId">
                    
                    <div class="modal-header">
                        <h5 class="modal-title">Confirm Delete</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        Are you sure you want to delete this payment method? This action cannot be undone.
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

    <script>
    $(document).ready(function() {
        // Initialize DataTable
        $('#methodsTable').DataTable({
            "pageLength": 25,
            "ordering": true,
            "order": [[4, 'asc']]
        });

        // Edit method button
        $('.edit-method-btn').click(function() {
            const id = $(this).data('id');
            
            // Find the method data
            const methodData = <?php echo json_encode($methods); ?>;
            const method = methodData.find(m => m.id == id);
            
            if (method) {
                $('#modalTitle').text('Edit Payment Method');
                $('#methodId').val(method.id);
                $('#methodName').val(method.method_name);
                $('#displayName').val(method.display_name);
                $('#description').val(method.description || '');
                $('#instructions').val(method.instructions || '');
                $('#accountNumber').val(method.account_number || '');
                $('#sortOrder').val(method.sort_order || 1);
                $('#isActive').prop('checked', method.is_active == 1);
                $('#cardClass').val(method.card_class || 'd-front');
                $('#colorClass').val(method.color_class || 'm-pesa');
                
                $('#addMethodModal').modal('show');
            }
        });

        // Delete method button
        $('.delete-method-btn').click(function() {
            const id = $(this).data('id');
            $('#deleteId').val(id);
            $('#deleteModal').modal('show');
        });

        // Reset form when modal is closed
        $('#addMethodModal').on('hidden.bs.modal', function() {
            $('#modalTitle').text('Add New Payment Method');
            $('#methodForm')[0].reset();
            $('#methodId').val(0);
        });
    });
    </script>
</body>
</html>



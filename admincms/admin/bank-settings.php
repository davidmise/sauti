<?php
/**
 * Bank Settings Management
 * Admin interface for managing bank account information
 */

require_once dirname(__DIR__, 2) . '/app/database/config.php';

session_start();

$conn = get_db_connection();
$message = '';
$error = '';

// Create donation_bank_info table if it doesn't exist
$create_bank_table = "CREATE TABLE IF NOT EXISTS donation_bank_info (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bank_name VARCHAR(100),
    account_number VARCHAR(50),
    account_name VARCHAR(100),
    bank_logo VARCHAR(255),
    branch_info TEXT,
    swift_code VARCHAR(20),
    additional_info TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
$conn->query($create_bank_table);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save_bank_info') {
        $id = (int)$_POST['id'];
        $bank_name = $_POST['bank_name'];
        $account_number = $_POST['account_number'];
        $account_name = $_POST['account_name'];
        $bank_logo = $_POST['bank_logo'];
        $branch_info = $_POST['branch_info'];
        $swift_code = $_POST['swift_code'];
        $additional_info = $_POST['additional_info'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        if ($id > 0) {
            // Update existing bank info
            $stmt = $conn->prepare("UPDATE donation_bank_info SET bank_name = ?, account_number = ?, account_name = ?, bank_logo = ?, branch_info = ?, swift_code = ?, additional_info = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("sssssssii", $bank_name, $account_number, $account_name, $bank_logo, $branch_info, $swift_code, $additional_info, $is_active, $id);
        } else {
            // Create new bank info
            $stmt = $conn->prepare("INSERT INTO donation_bank_info (bank_name, account_number, account_name, bank_logo, branch_info, swift_code, additional_info, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssi", $bank_name, $account_number, $account_name, $bank_logo, $branch_info, $swift_code, $additional_info, $is_active);
        }
        
        if ($stmt->execute()) {
            $message = 'Bank information saved successfully!';
        } else {
            $error = 'Error saving bank information: ' . $stmt->error;
        }
        $stmt->close();
    }
}

// Get bank information
$bank_info = null;
$bank_query = "SELECT * FROM donation_bank_info WHERE is_active = 1 ORDER BY created_at DESC LIMIT 1";
$bank_result = $conn->query($bank_query);
if ($bank_result && $bank_result->num_rows > 0) {
    $bank_info = $bank_result->fetch_assoc();
} else {
    // Insert default bank info if none exists
    $stmt = $conn->prepare("INSERT INTO donation_bank_info (bank_name, account_number, account_name, bank_logo, branch_info, is_active) VALUES (?, ?, ?, ?, ?, ?)");
    $default_bank_name = 'NMB Bank';
    $default_account_number = '51710082625';
    $default_account_name = 'Sauti Yetu Foundation';
    $default_bank_logo = 'assets/images/nmb.jpeg';
    $default_branch_info = 'All NMB Bank branches nationwide';
    $default_is_active = 1;
    $stmt->bind_param("sssssi", $default_bank_name, $default_account_number, $default_account_name, $default_bank_logo, $default_branch_info, $default_is_active);
    $stmt->execute();
    $stmt->close();
    
    // Get the newly created bank info
    $bank_result = $conn->query($bank_query);
    if ($bank_result && $bank_result->num_rows > 0) {
        $bank_info = $bank_result->fetch_assoc();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bank Settings - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
                            <a class="nav-link" href="donation-methods.php">
                                <i class="fas fa-credit-card"></i> Payment Methods
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="bank-settings.php">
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
                    <h1 class="h2">Bank Account Settings</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="../donate.php" target="_blank" class="btn btn-outline-primary">
                            <i class="fas fa-external-link-alt"></i> View Donation Page
                        </a>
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

                <div class="row">
                    <!-- Bank Information Form -->
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Bank Account Information</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="save_bank_info">
                                    <input type="hidden" name="id" value="<?php echo $bank_info['id'] ?? 0; ?>">
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="bankName" class="form-label">Bank Name <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="bank_name" id="bankName" 
                                                       value="<?php echo htmlspecialchars($bank_info['bank_name'] ?? ''); ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="accountNumber" class="form-label">Account Number <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="account_number" id="accountNumber" 
                                                       value="<?php echo htmlspecialchars($bank_info['account_number'] ?? ''); ?>" required>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="accountName" class="form-label">Account Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="account_name" id="accountName" 
                                               value="<?php echo htmlspecialchars($bank_info['account_name'] ?? ''); ?>" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="bankLogo" class="form-label">Bank Logo URL</label>
                                        <input type="text" class="form-control" name="bank_logo" id="bankLogo" 
                                               value="<?php echo htmlspecialchars($bank_info['bank_logo'] ?? ''); ?>" 
                                               placeholder="assets/images/bank-logo.jpg">
                                        <div class="form-text">Path to bank logo image (relative to public folder)</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="branchInfo" class="form-label">Branch Information</label>
                                        <textarea class="form-control" name="branch_info" id="branchInfo" rows="2" 
                                                  placeholder="e.g., All branches nationwide"><?php echo htmlspecialchars($bank_info['branch_info'] ?? ''); ?></textarea>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="swiftCode" class="form-label">SWIFT Code</label>
                                                <input type="text" class="form-control" name="swift_code" id="swiftCode" 
                                                       value="<?php echo htmlspecialchars($bank_info['swift_code'] ?? ''); ?>" 
                                                       placeholder="For international transfers">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <div class="form-check form-switch mt-4">
                                                    <input class="form-check-input" type="checkbox" name="is_active" id="isActive" 
                                                           <?php echo ($bank_info['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="isActive">Active</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="additionalInfo" class="form-label">Additional Information</label>
                                        <textarea class="form-control" name="additional_info" id="additionalInfo" rows="3" 
                                                  placeholder="Any additional instructions for donors..."><?php echo htmlspecialchars($bank_info['additional_info'] ?? ''); ?></textarea>
                                    </div>

                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save"></i> Save Bank Information
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Preview Section -->
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Preview</h5>
                            </div>
                            <div class="card-body">
                                <div class="text-center mb-3">
                                    <?php if (!empty($bank_info['bank_logo'])): ?>
                                        <img src="../<?php echo htmlspecialchars($bank_info['bank_logo']); ?>" 
                                             alt="Bank Logo" class="img-fluid rounded" style="max-height: 100px;">
                                    <?php else: ?>
                                        <div class="bg-light p-3 rounded">
                                            <i class="fas fa-university fa-3x text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <h6 class="fw-bold">Bank Details:</h6>
                                <p class="mb-1">
                                    <strong>Bank:</strong> <?php echo htmlspecialchars($bank_info['bank_name'] ?? 'Not set'); ?>
                                </p>
                                <p class="mb-1">
                                    <strong>Account Number:</strong> <?php echo htmlspecialchars($bank_info['account_number'] ?? 'Not set'); ?>
                                </p>
                                <p class="mb-1">
                                    <strong>Account Name:</strong> <?php echo htmlspecialchars($bank_info['account_name'] ?? 'Not set'); ?>
                                </p>
                                <?php if (!empty($bank_info['branch_info'])): ?>
                                    <p class="mb-1">
                                        <strong>Branch:</strong> <?php echo htmlspecialchars($bank_info['branch_info']); ?>
                                    </p>
                                <?php endif; ?>
                                <?php if (!empty($bank_info['swift_code'])): ?>
                                    <p class="mb-1">
                                        <strong>SWIFT Code:</strong> <?php echo htmlspecialchars($bank_info['swift_code']); ?>
                                    </p>
                                <?php endif; ?>
                                <?php if (!empty($bank_info['additional_info'])): ?>
                                    <div class="mt-3">
                                        <small class="text-muted"><?php echo nl2br(htmlspecialchars($bank_info['additional_info'])); ?></small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Quick Stats -->
                        <div class="card mt-3">
                            <div class="card-header">
                                <h5 class="mb-0">Quick Stats</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                // Get donation statistics
                                $stats_query = "SELECT 
                                    COUNT(*) as total_donations,
                                    SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_amount,
                                    COUNT(DISTINCT donor_email) as unique_donors
                                    FROM donations 
                                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                                
                                $stats_result = $conn->query($stats_query);
                                $stats = ['total_donations' => 0, 'total_amount' => 0, 'unique_donors' => 0];
                                
                                if ($stats_result) {
                                    $stats = $stats_result->fetch_assoc();
                                }
                                ?>
                                <div class="row text-center">
                                    <div class="col-12 mb-2">
                                        <h4 class="text-success"><?php echo number_format($stats['total_amount'] ?? 0); ?> TSH</h4>
                                        <small class="text-muted">Raised (30 days)</small>
                                    </div>
                                    <div class="col-6">
                                        <h5 class="text-primary"><?php echo $stats['total_donations'] ?? 0; ?></h5>
                                        <small class="text-muted">Donations</small>
                                    </div>
                                    <div class="col-6">
                                        <h5 class="text-warning"><?php echo $stats['unique_donors'] ?? 0; ?></h5>
                                        <small class="text-muted">Donors</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
    $(document).ready(function() {
        // Live preview update
        $('#bankName, #accountNumber, #accountName, #branchInfo, #swiftCode').on('input', function() {
            updatePreview();
        });

        function updatePreview() {
            // You can add live preview updates here if needed
        }
    });
    </script>
</body>
</html>



<?php
/**
 * Add New Donation - Form Interface
 * Sauti Yetu Foundation Admin Panel
 */

// Include authentication first
require_once 'auth.php';
// Then config and DB
require_once 'config.php';
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

// Check authentication
if (!is_admin_authenticated()) {
    header('Location: login.php');
    exit;
}

$conn = get_db_connection();

// Create donations table if it doesn't exist
$create_table_sql = "CREATE TABLE IF NOT EXISTS donations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_name VARCHAR(255) NOT NULL,
    donor_email VARCHAR(255),
    donor_phone VARCHAR(20),
    amount DECIMAL(12,2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'TZS',
    payment_method VARCHAR(50),
    transaction_id VARCHAR(100),
    purpose VARCHAR(255),
    notes TEXT,
    status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    is_anonymous BOOLEAN DEFAULT FALSE,
    donation_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_donation_date (donation_date),
    INDEX idx_amount (amount)
)";
$conn->query($create_table_sql);

// Handle form submission
if ($_POST && isset($_POST['add_donation'])) {
    $donor_name = trim($_POST['donor_name']);
    $donor_email = trim($_POST['donor_email']);
    $donor_phone = trim($_POST['donor_phone']);
    $amount = floatval($_POST['amount']);
    $currency = trim($_POST['currency']);
    $payment_method = trim($_POST['payment_method']);
    $transaction_id = trim($_POST['transaction_id']);
    $purpose = trim($_POST['purpose']);
    $notes = trim($_POST['notes']);
    $status = $_POST['status'];
    $is_anonymous = isset($_POST['is_anonymous']) ? 1 : 0;
    $donation_date = $_POST['donation_date'] ?: date('Y-m-d');
    
    // Validation
    $errors = [];
    
    if (empty($donor_name)) {
        $errors[] = "Donor name is required";
    }
    
    if (empty($amount) || $amount <= 0) {
        $errors[] = "Please enter a valid donation amount";
    }
    
    if (!empty($donor_email) && !filter_var($donor_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address";
    }
    
    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO donations (donor_name, donor_email, donor_phone, amount, currency, payment_method, transaction_id, purpose, notes, status, is_anonymous, donation_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssdssssssss", $donor_name, $donor_email, $donor_phone, $amount, $currency, $payment_method, $transaction_id, $purpose, $notes, $status, $is_anonymous, $donation_date);
        
        if ($stmt->execute()) {
            $success_message = "Donation added successfully!";
            // Clear form data
            $_POST = [];
        } else {
            $error_message = "Error adding donation: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error_message = implode('<br>', $errors);
    }
}

$conn->close();

// Page variables
$page_title = "Add New Donation - " . ADMIN_TITLE;
$additional_css = [get_admin_plugin_url('summernote', 'dist/summernote.css'),
    'assets/css/emergency-fix.css'];
$additional_js = [
    get_admin_plugin_url('summernote', 'dist/summernote.min.js')
];
?>

<?php include 'components/head.php'; ?>
<?php include 'components/header.php'; ?>
<?php include 'components/sidebar.php'; ?>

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
                    <li class="breadcrumb-item"><a href="donations.php">Donations</a></li>
                    <li class="breadcrumb-item active">Add Donation</li>
                </ol>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>Success!</strong> <?php echo htmlspecialchars($success_message); ?>
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Error!</strong> <?php echo $error_message; ?>
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
        <?php endif; ?>

        <!-- Add Donation Form -->
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Donation Information</h4>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="addDonationForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="donor_name">Donor Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="donor_name" name="donor_name" 
                                               value="<?php echo htmlspecialchars($_POST['donor_name'] ?? ''); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="donor_email">Email Address</label>
                                        <input type="email" class="form-control" id="donor_email" name="donor_email" 
                                               value="<?php echo htmlspecialchars($_POST['donor_email'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="donor_phone">Phone Number</label>
                                        <input type="text" class="form-control" id="donor_phone" name="donor_phone" 
                                               value="<?php echo htmlspecialchars($_POST['donor_phone'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" id="is_anonymous" name="is_anonymous" 
                                                   <?php echo isset($_POST['is_anonymous']) ? 'checked' : ''; ?>>
                                            <label class="custom-control-label" for="is_anonymous">
                                                Anonymous Donation (Hide donor information publicly)
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="amount">Amount <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" id="amount" name="amount" step="0.01" min="0" 
                                               value="<?php echo htmlspecialchars($_POST['amount'] ?? ''); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="currency">Currency</label>
                                        <select class="form-control" id="currency" name="currency">
                                            <option value="TZS" <?php echo ($_POST['currency'] ?? 'TZS') === 'TZS' ? 'selected' : ''; ?>>TZS (Tanzanian Shilling)</option>
                                            <option value="USD" <?php echo ($_POST['currency'] ?? '') === 'USD' ? 'selected' : ''; ?>>USD (US Dollar)</option>
                                            <option value="EUR" <?php echo ($_POST['currency'] ?? '') === 'EUR' ? 'selected' : ''; ?>>EUR (Euro)</option>
                                            <option value="GBP" <?php echo ($_POST['currency'] ?? '') === 'GBP' ? 'selected' : ''; ?>>GBP (British Pound)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="status">Status <span class="text-danger">*</span></label>
                                        <select class="form-control" id="status" name="status" required>
                                            <option value="pending" <?php echo ($_POST['status'] ?? 'pending') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="completed" <?php echo ($_POST['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                            <option value="failed" <?php echo ($_POST['status'] ?? '') === 'failed' ? 'selected' : ''; ?>>Failed</option>
                                            <option value="refunded" <?php echo ($_POST['status'] ?? '') === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="payment_method">Payment Method</label>
                                        <select class="form-control" id="payment_method" name="payment_method">
                                            <option value="">Select payment method</option>
                                            <option value="M-Pesa" <?php echo ($_POST['payment_method'] ?? '') === 'M-Pesa' ? 'selected' : ''; ?>>M-Pesa</option>
                                            <option value="Airtel Money" <?php echo ($_POST['payment_method'] ?? '') === 'Airtel Money' ? 'selected' : ''; ?>>Airtel Money</option>
                                            <option value="Halo Pesa" <?php echo ($_POST['payment_method'] ?? '') === 'Halo Pesa' ? 'selected' : ''; ?>>Halo Pesa</option>
                                            <option value="Bank Transfer" <?php echo ($_POST['payment_method'] ?? '') === 'Bank Transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                                            <option value="Cash" <?php echo ($_POST['payment_method'] ?? '') === 'Cash' ? 'selected' : ''; ?>>Cash</option>
                                            <option value="Check" <?php echo ($_POST['payment_method'] ?? '') === 'Check' ? 'selected' : ''; ?>>Check</option>
                                            <option value="Online Transfer" <?php echo ($_POST['payment_method'] ?? '') === 'Online Transfer' ? 'selected' : ''; ?>>Online Transfer</option>
                                            <option value="Other" <?php echo ($_POST['payment_method'] ?? '') === 'Other' ? 'selected' : ''; ?>>Other</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="transaction_id">Transaction ID</label>
                                        <input type="text" class="form-control" id="transaction_id" name="transaction_id" 
                                               value="<?php echo htmlspecialchars($_POST['transaction_id'] ?? ''); ?>"
                                               placeholder="Payment reference or transaction ID">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="donation_date">Donation Date</label>
                                <input type="date" class="form-control" id="donation_date" name="donation_date" 
                                       value="<?php echo $_POST['donation_date'] ?? date('Y-m-d'); ?>">
                            </div>

                            <div class="form-group">
                                <label for="purpose">Purpose/Campaign</label>
                                <input type="text" class="form-control" id="purpose" name="purpose" 
                                       value="<?php echo htmlspecialchars($_POST['purpose'] ?? ''); ?>"
                                       placeholder="e.g., Education Support, Healthcare, General Fund">
                            </div>

                            <div class="form-group">
                                <label for="notes">Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="4"
                                          placeholder="Additional notes or comments about this donation"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                            </div>

                            <div class="form-group">
                                <button type="submit" name="add_donation" class="btn btn-primary btn-lg">
                                    <i class="fa fa-save"></i> Add Donation
                                </button>
                                <a href="donations.php" class="btn btn-secondary btn-lg ml-2">
                                    <i class="fa fa-times"></i> Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Quick Tips -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Quick Tips</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="fa fa-check text-success mr-2"></i> <strong>Required fields:</strong> Donor name and amount</li>
                            <li class="mb-2"><i class="fa fa-info text-info mr-2"></i> <strong>Anonymous donations:</strong> Hide donor details from public view</li>
                            <li class="mb-2"><i class="fa fa-calendar text-warning mr-2"></i> <strong>Donation date:</strong> Defaults to today if not specified</li>
                            <li class="mb-2"><i class="fa fa-money text-success mr-2"></i> <strong>Status:</strong> Set to "Completed" for verified donations</li>
                            <li class="mb-2"><i class="fa fa-tag text-primary mr-2"></i> <strong>Purpose:</strong> Help track donation campaigns</li>
                        </ul>
                    </div>
                </div>

                <!-- Recent Donations -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="card-title">Recent Donations</h6>
                    </div>
                    <div class="card-body">
                        <?php 
                        $recent_donations = get_donation_statistics()['recent_donations'];
                        if (!empty($recent_donations)): ?>
                            <?php foreach (array_slice($recent_donations, 0, 5) as $donation): ?>
                            <div class="media mb-3">
                                <div class="media-body">
                                    <h6 class="media-heading"><?php echo htmlspecialchars($donation['donor_name']); ?></h6>
                                    <p class="mb-1"><?php echo $donation['currency']; ?> <?php echo number_format($donation['amount'], 2); ?></p>
                                    <small class="text-muted"><?php echo date('M j, Y', strtotime($donation['date'])); ?></small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted">No recent donations</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Navigation -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="card-title">Navigation</h6>
                    </div>
                    <div class="card-body">
                        <a href="donations.php" class="btn btn-info btn-block mb-2">
                            <i class="fa fa-list"></i> View All Donations
                        </a>
                        <a href="donations-reports.php" class="btn btn-success btn-block mb-2">
                            <i class="fa fa-chart-bar"></i> Donation Reports
                        </a>
                        <a href="donations-settings.php" class="btn btn-warning btn-block">
                            <i class="fa fa-cog"></i> Donation Settings
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!--**********************************
    Content body end
***********************************-->

<script>
$(document).ready(function() {
    // Initialize Summernote
    $('#notes').summernote({
        height: 120,
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'italic']],
            ['para', ['ul', 'ol']],
            ['view', ['codeview']]
        ]
    });
    
    // Form validation
    $('#addDonationForm').on('submit', function(e) {
        var donorName = $('#donor_name').val().trim();
        var amount = parseFloat($('#amount').val());
        var email = $('#donor_email').val().trim();
        
        if (!donorName) {
            e.preventDefault();
            alert('Please enter the donor name.');
            return false;
        }
        
        if (!amount || amount <= 0) {
            e.preventDefault();
            alert('Please enter a valid donation amount.');
            return false;
        }
        
        if (email && !isValidEmail(email)) {
            e.preventDefault();
            alert('Please enter a valid email address.');
            return false;
        }
        
        return true;
    });
    
    // Email validation function
    function isValidEmail(email) {
        var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
    
    // Auto-format amount
    $('#amount').on('blur', function() {
        var value = parseFloat($(this).val());
        if (!isNaN(value)) {
            $(this).val(value.toFixed(2));
        }
    });
});
</script>

<?php include 'components/footer.php'; ?>

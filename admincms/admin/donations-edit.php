<?php
/**
 * Edit/View Donation - Form Interface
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

// Get donation ID from URL
$donation_id = intval($_GET['id'] ?? 0);
$view_only = isset($_GET['view']) && $_GET['view'] === 'true';

if ($donation_id <= 0) {
    header('Location: donations.php?error=' . urlencode('Invalid donation ID'));
    exit;
}

// Fetch donation data
$stmt = $conn->prepare("SELECT * FROM donations WHERE id = ?");
$stmt->bind_param("i", $donation_id);
$stmt->execute();
$result = $stmt->get_result();
$donation = $result->fetch_assoc();

if (!$donation) {
    header('Location: donations.php?error=' . urlencode('Donation not found'));
    exit;
}
$stmt->close();

// Handle form submission for editing
if (!$view_only && $_POST && isset($_POST['update_donation'])) {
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
    $donation_date = $_POST['donation_date'];
    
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
        $stmt = $conn->prepare("UPDATE donations SET donor_name = ?, donor_email = ?, donor_phone = ?, amount = ?, currency = ?, payment_method = ?, transaction_id = ?, purpose = ?, notes = ?, status = ?, is_anonymous = ?, donation_date = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("sssdssssssssi", $donor_name, $donor_email, $donor_phone, $amount, $currency, $payment_method, $transaction_id, $purpose, $notes, $status, $is_anonymous, $donation_date, $donation_id);
        
        if ($stmt->execute()) {
            $success_message = "Donation updated successfully!";
            // Refresh donation data
            $stmt2 = $conn->prepare("SELECT * FROM donations WHERE id = ?");
            $stmt2->bind_param("i", $donation_id);
            $stmt2->execute();
            $result = $stmt2->get_result();
            $donation = $result->fetch_assoc();
            $stmt2->close();
        } else {
            $error_message = "Error updating donation: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error_message = implode('<br>', $errors);
    }
}

// Handle delete action
if (isset($_POST['delete_donation'])) {
    $stmt = $conn->prepare("DELETE FROM donations WHERE id = ?");
    $stmt->bind_param("i", $donation_id);
    
    if ($stmt->execute()) {
        header('Location: donations.php?success=' . urlencode('Donation deleted successfully'));
        exit;
    } else {
        $error_message = "Error deleting donation: " . $stmt->error;
    }
    $stmt->close();
}

$conn->close();

// Page variables
$page_title = ($view_only ? "View Donation #$donation_id" : "Edit Donation #$donation_id") . " - " . ADMIN_TITLE;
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
                    <li class="breadcrumb-item active"><?php echo $view_only ? 'View' : 'Edit'; ?> Donation</li>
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

        <!-- Donation Form -->
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">
                            <?php echo $view_only ? 'Donation Details' : 'Edit Donation'; ?>
                            <span class="badge badge-<?php 
                                echo $donation['status'] === 'completed' ? 'success' : 
                                    ($donation['status'] === 'pending' ? 'warning' : 
                                    ($donation['status'] === 'failed' ? 'danger' : 'secondary'));
                            ?> ml-2">
                                <?php echo ucfirst($donation['status']); ?>
                            </span>
                        </h4>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="donationForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="donor_name">Donor Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="donor_name" name="donor_name" 
                                               value="<?php echo htmlspecialchars($donation['donor_name']); ?>" 
                                               <?php echo $view_only ? 'readonly' : 'required'; ?>>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="donor_email">Email Address</label>
                                        <input type="email" class="form-control" id="donor_email" name="donor_email" 
                                               value="<?php echo htmlspecialchars($donation['donor_email'] ?? ''); ?>"
                                               <?php echo $view_only ? 'readonly' : ''; ?>>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="donor_phone">Phone Number</label>
                                        <input type="text" class="form-control" id="donor_phone" name="donor_phone" 
                                               value="<?php echo htmlspecialchars($donation['donor_phone'] ?? ''); ?>"
                                               <?php echo $view_only ? 'readonly' : ''; ?>>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" id="is_anonymous" name="is_anonymous" 
                                                   <?php echo $donation['is_anonymous'] ? 'checked' : ''; ?>
                                                   <?php echo $view_only ? 'disabled' : ''; ?>>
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
                                               value="<?php echo $donation['amount']; ?>" 
                                               <?php echo $view_only ? 'readonly' : 'required'; ?>>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="currency">Currency</label>
                                        <select class="form-control" id="currency" name="currency" <?php echo $view_only ? 'disabled' : ''; ?>>
                                            <option value="TZS" <?php echo $donation['currency'] === 'TZS' ? 'selected' : ''; ?>>TZS (Tanzanian Shilling)</option>
                                            <option value="USD" <?php echo $donation['currency'] === 'USD' ? 'selected' : ''; ?>>USD (US Dollar)</option>
                                            <option value="EUR" <?php echo $donation['currency'] === 'EUR' ? 'selected' : ''; ?>>EUR (Euro)</option>
                                            <option value="GBP" <?php echo $donation['currency'] === 'GBP' ? 'selected' : ''; ?>>GBP (British Pound)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="status">Status <span class="text-danger">*</span></label>
                                        <select class="form-control" id="status" name="status" <?php echo $view_only ? 'disabled' : 'required'; ?>>
                                            <option value="pending" <?php echo $donation['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="completed" <?php echo $donation['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                            <option value="failed" <?php echo $donation['status'] === 'failed' ? 'selected' : ''; ?>>Failed</option>
                                            <option value="refunded" <?php echo $donation['status'] === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="payment_method">Payment Method</label>
                                        <select class="form-control" id="payment_method" name="payment_method" <?php echo $view_only ? 'disabled' : ''; ?>>
                                            <option value="">Select payment method</option>
                                            <option value="M-Pesa" <?php echo $donation['payment_method'] === 'M-Pesa' ? 'selected' : ''; ?>>M-Pesa</option>
                                            <option value="Airtel Money" <?php echo $donation['payment_method'] === 'Airtel Money' ? 'selected' : ''; ?>>Airtel Money</option>
                                            <option value="Halo Pesa" <?php echo $donation['payment_method'] === 'Halo Pesa' ? 'selected' : ''; ?>>Halo Pesa</option>
                                            <option value="Bank Transfer" <?php echo $donation['payment_method'] === 'Bank Transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                                            <option value="Cash" <?php echo $donation['payment_method'] === 'Cash' ? 'selected' : ''; ?>>Cash</option>
                                            <option value="Check" <?php echo $donation['payment_method'] === 'Check' ? 'selected' : ''; ?>>Check</option>
                                            <option value="Online Transfer" <?php echo $donation['payment_method'] === 'Online Transfer' ? 'selected' : ''; ?>>Online Transfer</option>
                                            <option value="Other" <?php echo $donation['payment_method'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="transaction_id">Transaction ID</label>
                                        <input type="text" class="form-control" id="transaction_id" name="transaction_id" 
                                               value="<?php echo htmlspecialchars($donation['transaction_id'] ?? ''); ?>"
                                               placeholder="Payment reference or transaction ID"
                                               <?php echo $view_only ? 'readonly' : ''; ?>>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="donation_date">Donation Date</label>
                                <input type="date" class="form-control" id="donation_date" name="donation_date" 
                                       value="<?php echo $donation['donation_date']; ?>" 
                                       <?php echo $view_only ? 'readonly' : ''; ?>>
                            </div>

                            <div class="form-group">
                                <label for="purpose">Purpose/Campaign</label>
                                <input type="text" class="form-control" id="purpose" name="purpose" 
                                       value="<?php echo htmlspecialchars($donation['purpose'] ?? ''); ?>"
                                       placeholder="e.g., Education Support, Healthcare, General Fund"
                                       <?php echo $view_only ? 'readonly' : ''; ?>>
                            </div>

                            <div class="form-group">
                                <label for="notes">Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="4"
                                          placeholder="Additional notes or comments about this donation"
                                          <?php echo $view_only ? 'readonly' : ''; ?>><?php echo htmlspecialchars($donation['notes'] ?? ''); ?></textarea>
                            </div>

                            <?php if (!$view_only): ?>
                            <div class="form-group">
                                <button type="submit" name="update_donation" class="btn btn-primary btn-lg">
                                    <i class="fa fa-save"></i> Update Donation
                                </button>
                                <a href="donations.php" class="btn btn-secondary btn-lg ml-2">
                                    <i class="fa fa-times"></i> Cancel
                                </a>
                                <button type="button" class="btn btn-danger btn-lg ml-2" id="deleteBtn">
                                    <i class="fa fa-trash"></i> Delete
                                </button>
                            </div>
                            <?php else: ?>
                            <div class="form-group">
                                <a href="donations-edit.php?id=<?php echo $donation_id; ?>" class="btn btn-primary btn-lg">
                                    <i class="fa fa-edit"></i> Edit Donation
                                </a>
                                <a href="donations.php" class="btn btn-secondary btn-lg ml-2">
                                    <i class="fa fa-arrow-left"></i> Back to List
                                </a>
                            </div>
                            <?php endif; ?>
                        </form>

                        <!-- Delete Form (hidden) -->
                        <form method="POST" id="deleteForm" style="display: none;">
                            <input type="hidden" name="delete_donation" value="1">
                        </form>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Donation Summary -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Donation Summary</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>ID:</strong></td>
                                <td>#<?php echo $donation['id']; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Amount:</strong></td>
                                <td class="text-success">
                                    <strong><?php echo $donation['currency']; ?> <?php echo number_format($donation['amount'], 2); ?></strong>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Status:</strong></td>
                                <td>
                                    <span class="badge badge-<?php 
                                        echo $donation['status'] === 'completed' ? 'success' : 
                                            ($donation['status'] === 'pending' ? 'warning' : 
                                            ($donation['status'] === 'failed' ? 'danger' : 'secondary'));
                                    ?>">
                                        <?php echo ucfirst($donation['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Date:</strong></td>
                                <td><?php echo date('M j, Y', strtotime($donation['donation_date'])); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Created:</strong></td>
                                <td><?php echo date('M j, Y H:i', strtotime($donation['created_at'])); ?></td>
                            </tr>
                            <?php if ($donation['updated_at'] !== $donation['created_at']): ?>
                            <tr>
                                <td><strong>Updated:</strong></td>
                                <td><?php echo date('M j, Y H:i', strtotime($donation['updated_at'])); ?></td>
                            </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>

                <!-- Donor Information -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="card-title">Donor Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="media">
                            <div class="media-body">
                                <h6 class="media-heading">
                                    <?php echo $donation['is_anonymous'] ? 'Anonymous Donor' : htmlspecialchars($donation['donor_name']); ?>
                                </h6>
                                <?php if (!$donation['is_anonymous']): ?>
                                    <?php if ($donation['donor_email']): ?>
                                    <p class="mb-1">
                                        <i class="fa fa-envelope mr-1"></i>
                                        <a href="mailto:<?php echo htmlspecialchars($donation['donor_email']); ?>">
                                            <?php echo htmlspecialchars($donation['donor_email']); ?>
                                        </a>
                                    </p>
                                    <?php endif; ?>
                                    
                                    <?php if ($donation['donor_phone']): ?>
                                    <p class="mb-1">
                                        <i class="fa fa-phone mr-1"></i>
                                        <a href="tel:<?php echo htmlspecialchars($donation['donor_phone']); ?>">
                                            <?php echo htmlspecialchars($donation['donor_phone']); ?>
                                        </a>
                                    </p>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Navigation -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="card-title">Actions</h6>
                    </div>
                    <div class="card-body">
                        <a href="donations.php" class="btn btn-info btn-block mb-2">
                            <i class="fa fa-list"></i> View All Donations
                        </a>
                        <a href="donations-add.php" class="btn btn-success btn-block mb-2">
                            <i class="fa fa-plus"></i> Add New Donation
                        </a>
                        <a href="donations-reports.php" class="btn btn-warning btn-block">
                            <i class="fa fa-chart-bar"></i> Donation Reports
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

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this donation?</p>
                <div class="alert alert-warning">
                    <strong>Warning:</strong> This action cannot be undone!
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDelete">Delete Donation</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    <?php if (!$view_only): ?>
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
    $('#donationForm').on('submit', function(e) {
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
    
    // Delete button click
    $('#deleteBtn').on('click', function() {
        $('#deleteModal').modal('show');
    });
    
    // Confirm delete
    $('#confirmDelete').on('click', function() {
        $('#deleteForm').submit();
    });
    
    // Auto-format amount
    $('#amount').on('blur', function() {
        var value = parseFloat($(this).val());
        if (!isNaN(value)) {
            $(this).val(value.toFixed(2));
        }
    });
    <?php endif; ?>
    
    // Email validation function
    function isValidEmail(email) {
        var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
});
</script>

<?php include 'components/footer.php'; ?>

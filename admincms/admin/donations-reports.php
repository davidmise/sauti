<?php
/**
 * Donations Reports - Analytics & Statistics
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

// Get report parameters
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$status_filter = $_GET['status'] ?? '';
$currency_filter = $_GET['currency'] ?? '';

// Build WHERE clause
$where_conditions = [];
$params = [];
$param_types = '';

$where_conditions[] = "donation_date BETWEEN ? AND ?";
$params[] = $start_date;
$params[] = $end_date;
$param_types .= 'ss';

if ($status_filter) {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
    $param_types .= 's';
}

if ($currency_filter) {
    $where_conditions[] = "currency = ?";
    $params[] = $currency_filter;
    $param_types .= 's';
}

$where_sql = implode(' AND ', $where_conditions);

// Get summary statistics
$summary_sql = "SELECT 
    COUNT(*) as total_donations,
    SUM(amount) as total_amount,
    AVG(amount) as average_amount,
    MIN(amount) as min_amount,
    MAX(amount) as max_amount,
    COUNT(DISTINCT donor_email) as unique_donors
FROM donations 
WHERE $where_sql";

$stmt = $conn->prepare($summary_sql);
if ($params) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$summary = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get donations by status
$status_sql = "SELECT status, COUNT(*) as count, SUM(amount) as total_amount 
FROM donations 
WHERE $where_sql 
GROUP BY status 
ORDER BY total_amount DESC";

$stmt = $conn->prepare($status_sql);
if ($params) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$status_breakdown = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get donations by currency
$currency_sql = "SELECT currency, COUNT(*) as count, SUM(amount) as total_amount 
FROM donations 
WHERE $where_sql 
GROUP BY currency 
ORDER BY total_amount DESC";

$stmt = $conn->prepare($currency_sql);
if ($params) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$currency_breakdown = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get donations by payment method
$payment_sql = "SELECT payment_method, COUNT(*) as count, SUM(amount) as total_amount 
FROM donations 
WHERE $where_sql AND payment_method IS NOT NULL AND payment_method != '' 
GROUP BY payment_method 
ORDER BY total_amount DESC";

$stmt = $conn->prepare($payment_sql);
if ($params) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$payment_breakdown = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get monthly trends
$monthly_sql = "SELECT 
    DATE_FORMAT(donation_date, '%Y-%m') as month,
    COUNT(*) as count,
    SUM(amount) as total_amount
FROM donations 
WHERE $where_sql 
GROUP BY DATE_FORMAT(donation_date, '%Y-%m')
ORDER BY month DESC 
LIMIT 12";

$stmt = $conn->prepare($monthly_sql);
if ($params) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$monthly_trends = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get top donors
$donors_sql = "SELECT 
    donor_name,
    donor_email,
    COUNT(*) as donation_count,
    SUM(amount) as total_donated,
    MAX(donation_date) as last_donation
FROM donations 
WHERE $where_sql AND is_anonymous = 0
GROUP BY donor_name, donor_email
ORDER BY total_donated DESC 
LIMIT 10";

$stmt = $conn->prepare($donors_sql);
if ($params) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$top_donors = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();

// Page variables
$page_title = "Donations Reports - " . ADMIN_TITLE;
$additional_css = [get_admin_plugin_url('chartist', 'dist/chartist.min.css'),
    'assets/css/emergency-fix.css'];
$additional_js = [
    get_admin_plugin_url('chartist', 'dist/chartist.min.js')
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
                    <li class="breadcrumb-item active">Reports</li>
                </ol>
            </div>
        </div>

        <!-- Filters -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Report Filters</h4>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="form-inline">
                            <div class="form-group mr-3">
                                <label for="start_date" class="mr-2">Start Date:</label>
                                <input type="date" class="form-control" id="start_date" name="start_date" 
                                       value="<?php echo htmlspecialchars($start_date); ?>">
                            </div>
                            <div class="form-group mr-3">
                                <label for="end_date" class="mr-2">End Date:</label>
                                <input type="date" class="form-control" id="end_date" name="end_date" 
                                       value="<?php echo htmlspecialchars($end_date); ?>">
                            </div>
                            <div class="form-group mr-3">
                                <label for="status" class="mr-2">Status:</label>
                                <select class="form-control" id="status" name="status">
                                    <option value="">All Statuses</option>
                                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="failed" <?php echo $status_filter === 'failed' ? 'selected' : ''; ?>>Failed</option>
                                    <option value="refunded" <?php echo $status_filter === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                                </select>
                            </div>
                            <div class="form-group mr-3">
                                <label for="currency" class="mr-2">Currency:</label>
                                <select class="form-control" id="currency" name="currency">
                                    <option value="">All Currencies</option>
                                    <option value="TZS" <?php echo $currency_filter === 'TZS' ? 'selected' : ''; ?>>TZS</option>
                                    <option value="USD" <?php echo $currency_filter === 'USD' ? 'selected' : ''; ?>>USD</option>
                                    <option value="EUR" <?php echo $currency_filter === 'EUR' ? 'selected' : ''; ?>>EUR</option>
                                    <option value="GBP" <?php echo $currency_filter === 'GBP' ? 'selected' : ''; ?>>GBP</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-search"></i> Generate Report
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Summary Statistics -->
        <div class="row">
            <div class="col-lg-3 col-md-6">
                <div class="card gradient-1">
                    <div class="card-body">
                        <h3 class="card-title text-white">Total Donations</h3>
                        <div class="d-inline-block">
                            <h2 class="text-white"><?php echo number_format($summary['total_donations'] ?? 0); ?></h2>
                            <p class="text-white mb-0"><?php echo date('M j', strtotime($start_date)); ?> - <?php echo date('M j, Y', strtotime($end_date)); ?></p>
                        </div>
                        <span class="float-right display-5 opacity-5"><i class="fa fa-heart"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card gradient-2">
                    <div class="card-body">
                        <h3 class="card-title text-white">Total Amount</h3>
                        <div class="d-inline-block">
                            <h2 class="text-white"><?php echo number_format($summary['total_amount'] ?? 0, 2); ?></h2>
                            <p class="text-white mb-0">Mixed Currencies</p>
                        </div>
                        <span class="float-right display-5 opacity-5"><i class="fa fa-money"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card gradient-3">
                    <div class="card-body">
                        <h3 class="card-title text-white">Average Donation</h3>
                        <div class="d-inline-block">
                            <h2 class="text-white"><?php echo number_format($summary['average_amount'] ?? 0, 2); ?></h2>
                            <p class="text-white mb-0">Per donation</p>
                        </div>
                        <span class="float-right display-5 opacity-5"><i class="fa fa-calculator"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card gradient-4">
                    <div class="card-body">
                        <h3 class="card-title text-white">Unique Donors</h3>
                        <div class="d-inline-block">
                            <h2 class="text-white"><?php echo number_format($summary['unique_donors'] ?? 0); ?></h2>
                            <p class="text-white mb-0">Different donors</p>
                        </div>
                        <span class="float-right display-5 opacity-5"><i class="fa fa-users"></i></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Status Breakdown -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Donations by Status</h4>
                    </div>
                    <div class="card-body">
                        <div id="statusChart"></div>
                        <div class="mt-3">
                            <?php foreach ($status_breakdown as $status): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge badge-<?php 
                                    echo $status['status'] === 'completed' ? 'success' : 
                                        ($status['status'] === 'pending' ? 'warning' : 
                                        ($status['status'] === 'failed' ? 'danger' : 'secondary'));
                                ?> mr-2">
                                    <?php echo ucfirst($status['status']); ?>
                                </span>
                                <span><?php echo $status['count']; ?> donations (<?php echo number_format($status['total_amount'], 2); ?>)</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Currency Breakdown -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Donations by Currency</h4>
                    </div>
                    <div class="card-body">
                        <div id="currencyChart"></div>
                        <div class="mt-3">
                            <?php foreach ($currency_breakdown as $currency): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge badge-info mr-2"><?php echo $currency['currency']; ?></span>
                                <span><?php echo $currency['count']; ?> donations (<?php echo number_format($currency['total_amount'], 2); ?> <?php echo $currency['currency']; ?>)</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Monthly Trends -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Monthly Donation Trends</h4>
                    </div>
                    <div class="card-body">
                        <div id="monthlyChart"></div>
                    </div>
                </div>
            </div>

            <!-- Payment Methods -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Payment Methods</h4>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($payment_breakdown)): ?>
                            <?php foreach ($payment_breakdown as $payment): ?>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <strong><?php echo htmlspecialchars($payment['payment_method']); ?></strong>
                                    <br><small class="text-muted"><?php echo $payment['count']; ?> donations</small>
                                </div>
                                <span class="text-success"><?php echo number_format($payment['total_amount'], 2); ?></span>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted">No payment method data available</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Donors -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Top Donors</h4>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($top_donors)): ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Rank</th>
                                        <th>Donor</th>
                                        <th>Email</th>
                                        <th>Total Donated</th>
                                        <th>Donation Count</th>
                                        <th>Last Donation</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($top_donors as $index => $donor): ?>
                                    <tr>
                                        <td>
                                            <?php if ($index === 0): ?>
                                                <i class="fa fa-trophy text-warning"></i> #1
                                            <?php elseif ($index === 1): ?>
                                                <i class="fa fa-medal text-secondary"></i> #2
                                            <?php elseif ($index === 2): ?>
                                                <i class="fa fa-medal text-warning"></i> #3
                                            <?php else: ?>
                                                #<?php echo $index + 1; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($donor['donor_name']); ?></td>
                                        <td><?php echo htmlspecialchars($donor['donor_email'] ?? 'N/A'); ?></td>
                                        <td class="text-success"><strong><?php echo number_format($donor['total_donated'], 2); ?></strong></td>
                                        <td><?php echo $donor['donation_count']; ?></td>
                                        <td><?php echo date('M j, Y', strtotime($donor['last_donation'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="text-muted">No donor data available for the selected period</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Export Options -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Export Reports</h4>
                    </div>
                    <div class="card-body">
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-success" onclick="exportReport('excel')">
                                <i class="fa fa-file-excel"></i> Export to Excel
                            </button>
                            <button type="button" class="btn btn-danger" onclick="exportReport('pdf')">
                                <i class="fa fa-file-pdf"></i> Export to PDF
                            </button>
                            <button type="button" class="btn btn-info" onclick="printReport()">
                                <i class="fa fa-print"></i> Print Report
                            </button>
                        </div>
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
    // Status Chart
    <?php if (!empty($status_breakdown)): ?>
    var statusChart = new Chartist.Pie('#statusChart', {
        series: [<?php echo implode(',', array_column($status_breakdown, 'total_amount')); ?>],
        labels: [<?php echo "'" . implode("','", array_map('ucfirst', array_column($status_breakdown, 'status'))) . "'"; ?>]
    });
    <?php endif; ?>

    // Currency Chart
    <?php if (!empty($currency_breakdown)): ?>
    var currencyChart = new Chartist.Pie('#currencyChart', {
        series: [<?php echo implode(',', array_column($currency_breakdown, 'total_amount')); ?>],
        labels: [<?php echo "'" . implode("','", array_column($currency_breakdown, 'currency')) . "'"; ?>]
    });
    <?php endif; ?>

    // Monthly Trends Chart
    <?php if (!empty($monthly_trends)): ?>
    var monthlyChart = new Chartist.Line('#monthlyChart', {
        labels: [<?php echo "'" . implode("','", array_reverse(array_column($monthly_trends, 'month'))) . "'"; ?>],
        series: [
            [<?php echo implode(',', array_reverse(array_column($monthly_trends, 'total_amount'))); ?>]
        ]
    }, {
        fullWidth: true,
        chartPadding: {
            right: 40
        }
    });
    <?php endif; ?>
});

function exportReport(format) {
    var params = new URLSearchParams(window.location.search);
    params.set('export', format);
    window.open('?' + params.toString(), '_blank');
}

function printReport() {
    window.print();
}
</script>

<?php include 'components/footer.php'; ?>

<?php
/**
 * Contacts Overview - Main Contact Management Hub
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

// Create tables if they don't exist (fallback)
$create_messages_table_sql = "CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    subject VARCHAR(255),
    message TEXT NOT NULL,
    status ENUM('unread', 'read', 'replied', 'archived') DEFAULT 'unread',
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    admin_notes TEXT,
    replied_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
$conn->query($create_messages_table_sql);

// Get recent unread messages
function get_recent_unread_messages($conn, $limit = 5) {
    $stmt = $conn->prepare("SELECT * FROM contact_messages WHERE status = 'unread' ORDER BY created_at DESC LIMIT ?");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $messages = [];
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
    $stmt->close();
    
    return $messages;
}

// Get urgent messages
function get_urgent_messages($conn, $limit = 5) {
    $stmt = $conn->prepare("SELECT * FROM contact_messages WHERE priority = 'urgent' AND status != 'archived' ORDER BY created_at DESC LIMIT ?");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $messages = [];
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
    $stmt->close();
    
    return $messages;
}

$stats = get_contact_statistics();
$recent_unread = get_recent_unread_messages($conn);
$urgent_messages = get_urgent_messages($conn);

$conn->close();

// Page variables
$page_title = "Contact Management - " . ADMIN_TITLE;
$additional_css = ['assets/css/emergency-fix.css'];
$additional_js = [
    get_admin_plugin_url('chart.js', 'Chart.bundle.min.js')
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
                    <li class="breadcrumb-item active">Contact Management</li>
                </ol>
            </div>
        </div>

        <!-- Contact Statistics Cards -->
        <div class="row">
            <div class="col-lg-3 col-sm-6">
                <div class="card gradient-1">
                    <div class="card-body">
                        <h3 class="card-title text-white">Total Messages</h3>
                        <div class="d-inline-block">
                            <h2 class="text-white"><?php echo number_format($stats['total_messages']); ?></h2>
                            <p class="text-white mb-0">All time</p>
                        </div>
                        <span class="float-right display-5 opacity-5"><i class="fa fa-envelope"></i></span>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-sm-6">
                <div class="card gradient-2">
                    <div class="card-body">
                        <h3 class="card-title text-white">Unread Messages</h3>
                        <div class="d-inline-block">
                            <h2 class="text-white"><?php echo number_format($stats['unread_messages']); ?></h2>
                            <p class="text-white mb-0">Need attention</p>
                        </div>
                        <span class="float-right display-5 opacity-5"><i class="fa fa-exclamation-circle"></i></span>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-sm-6">
                <div class="card gradient-3">
                    <div class="card-body">
                        <h3 class="card-title text-white">Replied Messages</h3>
                        <div class="d-inline-block">
                            <h2 class="text-white"><?php echo number_format($stats['replied_messages']); ?></h2>
                            <p class="text-white mb-0">Completed</p>
                        </div>
                        <span class="float-right display-5 opacity-5"><i class="fa fa-reply"></i></span>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-sm-6">
                <div class="card gradient-4">
                    <div class="card-body">
                        <h3 class="card-title text-white">Urgent Messages</h3>
                        <div class="d-inline-block">
                            <h2 class="text-white"><?php echo number_format($stats['urgent_messages']); ?></h2>
                            <p class="text-white mb-0">High priority</p>
                        </div>
                        <span class="float-right display-5 opacity-5"><i class="fa fa-fire"></i></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Time-based Statistics -->
        <div class="row">
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body text-center">
                        <div class="text-center">
                            <span class="display-5"><i class="fa fa-calendar-day text-primary"></i></span>
                            <h2 class="mt-3"><?php echo number_format($stats['today_messages']); ?></h2>
                            <p>Messages Today</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body text-center">
                        <div class="text-center">
                            <span class="display-5"><i class="fa fa-calendar-week text-success"></i></span>
                            <h2 class="mt-3"><?php echo number_format($stats['this_week_messages']); ?></h2>
                            <p>Messages This Week</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body text-center">
                        <div class="text-center">
                            <span class="display-5"><i class="fa fa-calendar-month text-info"></i></span>
                            <h2 class="mt-3"><?php echo number_format($stats['this_month_messages']); ?></h2>
                            <p>Messages This Month</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions & Management -->
        <div class="row">
            <div class="col-lg-8">
                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Quick Actions</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <a href="contact-messages.php" class="btn btn-primary btn-lg btn-block">
                                    <i class="fa fa-envelope mr-2"></i> View All Messages
                                </a>
                            </div>
                            <div class="col-md-6 mb-3">
                                <a href="contact-messages.php?status=unread" class="btn btn-warning btn-lg btn-block">
                                    <i class="fa fa-exclamation-circle mr-2"></i> Unread Messages (<?php echo $stats['unread_messages']; ?>)
                                </a>
                            </div>
                            <div class="col-md-6 mb-3">
                                <a href="contact-messages.php?priority=urgent" class="btn btn-danger btn-lg btn-block">
                                    <i class="fa fa-fire mr-2"></i> Urgent Messages (<?php echo $stats['urgent_messages']; ?>)
                                </a>
                            </div>
                            <div class="col-md-6 mb-3">
                                <a href="contact-settings.php" class="btn btn-info btn-lg btn-block">
                                    <i class="fa fa-cog mr-2"></i> Contact Settings
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Unread Messages -->
                <?php if (!empty($recent_unread)): ?>
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Recent Unread Messages</h4>
                        <a href="contact-messages.php?status=unread" class="btn btn-outline-primary btn-sm">View All</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Subject</th>
                                        <th>Priority</th>
                                        <th>Received</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_unread as $message): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($message['name']); ?></strong>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($message['email']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars(substr($message['subject'], 0, 50)) . (strlen($message['subject']) > 50 ? '...' : ''); ?></td>
                                        <td>
                                            <?php
                                            $priority_colors = [
                                                'urgent' => 'badge-danger',
                                                'high' => 'badge-warning',
                                                'medium' => 'badge-info',
                                                'low' => 'badge-secondary'
                                            ];
                                            ?>
                                            <span class="badge <?php echo $priority_colors[$message['priority']]; ?>">
                                                <?php echo ucfirst($message['priority']); ?>
                                            </span>
                                        </td>
                                        <td class="small text-muted">
                                            <?php 
                                            $time_diff = time() - strtotime($message['created_at']);
                                            if ($time_diff < 3600) {
                                                echo floor($time_diff / 60) . 'm ago';
                                            } elseif ($time_diff < 86400) {
                                                echo floor($time_diff / 3600) . 'h ago';
                                            } else {
                                                echo floor($time_diff / 86400) . 'd ago';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <a href="contact-message-view.php?id=<?php echo $message['id']; ?>" class="btn btn-primary btn-sm">
                                                <i class="fa fa-eye"></i>
                                            </a>
                                            <a href="contact-message-reply.php?id=<?php echo $message['id']; ?>" class="btn btn-success btn-sm">
                                                <i class="fa fa-reply"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Message Status Chart -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Message Status Distribution</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="messageStatusChart" width="400" height="400"></canvas>
                    </div>
                </div>

                <!-- Urgent Messages Alert -->
                <?php if (!empty($urgent_messages)): ?>
                <div class="card border-danger">
                    <div class="card-header bg-danger text-white">
                        <h6 class="card-title mb-0"><i class="fa fa-fire"></i> Urgent Messages</h6>
                    </div>
                    <div class="card-body">
                        <?php foreach ($urgent_messages as $message): ?>
                        <div class="border-bottom mb-2 pb-2">
                            <div class="font-weight-bold"><?php echo htmlspecialchars($message['name']); ?></div>
                            <div class="small text-muted"><?php echo htmlspecialchars(substr($message['subject'], 0, 40)) . '...'; ?></div>
                            <div class="small text-muted"><?php echo date('M j, g:i A', strtotime($message['created_at'])); ?></div>
                            <div class="mt-1">
                                <a href="contact-message-view.php?id=<?php echo $message['id']; ?>" class="btn btn-sm btn-danger">View</a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Contact Information Summary -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="card-title">Contact Management</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="contact-messages.php" class="btn btn-outline-primary btn-sm mb-2">
                                <i class="fa fa-envelope"></i> Manage Messages
                            </a>
                            <a href="contact-settings.php" class="btn btn-outline-info btn-sm mb-2">
                                <i class="fa fa-cog"></i> Contact Settings
                            </a>
                            <a href="../contact.php" target="_blank" class="btn btn-outline-success btn-sm">
                                <i class="fa fa-eye"></i> Preview Contact Page
                            </a>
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
    // Message Status Chart
    var ctx = document.getElementById('messageStatusChart').getContext('2d');
    var messageStatusChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Unread', 'Read', 'Replied', 'Archived'],
            datasets: [{
                data: [
                    <?php echo $stats['unread_messages']; ?>,
                    <?php echo $stats['read_messages']; ?>,
                    <?php echo $stats['replied_messages']; ?>,
                    <?php echo $stats['archived_messages']; ?>
                ],
                backgroundColor: [
                    '#ff7675', // Unread - Red
                    '#74b9ff', // Read - Blue
                    '#00b894', // Replied - Green
                    '#6c757d'  // Archived - Gray
                ],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            legend: {
                position: 'bottom'
            },
            animation: {
                animateScale: true
            }
        }
    });
});
</script>

<?php include 'components/footer.php'; ?>

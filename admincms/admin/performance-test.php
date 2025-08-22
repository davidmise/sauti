<?php
/**
 * Performance Test Page - Admin Panel Optimization Test
 * This page helps verify the performance improvements
 */

require_once 'auth.php';
require_admin_auth();

// Start measuring performance
$start_time = microtime(true);
$start_memory = memory_get_usage(true);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Performance Test - Admin Panel</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/all.min.css" rel="stylesheet">
    <style>
        .performance-badge {
            font-size: 1.1em;
            padding: 10px 15px;
            border-radius: 8px;
            margin: 5px 0;
        }
        .metric-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin: 15px 0;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .performance-good { background-color: #28a745; color: white; }
        .performance-ok { background-color: #ffc107; color: black; }
        .performance-poor { background-color: #dc3545; color: white; }
    </style>
</head>
<body>

<?php include 'components/header.php'; ?>
<?php include 'components/sidebar.php'; ?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1><i class="fas fa-tachometer-alt"></i> Performance Test</h1>
                    <p class="text-muted">Testing admin panel performance optimizations</p>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            
            <!-- Performance Metrics -->
            <div class="row">
                <div class="col-md-6">
                    <div class="metric-card">
                        <h4><i class="fas fa-clock"></i> Page Load Time</h4>
                        <h2 id="load-time">Calculating...</h2>
                        <p>Target: < 500ms for optimal performance</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="metric-card">
                        <h4><i class="fas fa-memory"></i> Memory Usage</h4>
                        <h2 id="memory-usage">Calculating...</h2>
                        <p>PHP memory consumption for this page</p>
                    </div>
                </div>
            </div>

            <!-- Permission System Test -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-shield-alt"></i> Permission System Performance</h3>
                        </div>
                        <div class="card-body">
                            <?php
                            $perm_start = microtime(true);
                            
                            // Test common permission checks (these should be very fast now)
                            $test_permissions = ['admin.view', 'users.manage', 'content.edit', 'system.settings', 'reports.view'];
                            $permission_results = [];
                            
                            foreach ($test_permissions as $perm) {
                                $perm_test_start = microtime(true);
                                $has_perm = has_permission($perm);
                                $perm_test_time = (microtime(true) - $perm_test_start) * 1000;
                                
                                $permission_results[] = [
                                    'permission' => $perm,
                                    'has_permission' => $has_perm,
                                    'time_ms' => $perm_test_time
                                ];
                            }
                            
                            $perm_total_time = (microtime(true) - $perm_start) * 1000;
                            ?>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <h5>Permission Check Results:</h5>
                                    <ul class="list-group">
                                        <?php foreach ($permission_results as $result): ?>
                                        <li class="list-group-item d-flex justify-content-between">
                                            <span>
                                                <?php echo htmlspecialchars($result['permission']); ?>
                                                <?php if ($result['has_permission']): ?>
                                                    <i class="fas fa-check text-success"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-times text-danger"></i>
                                                <?php endif; ?>
                                            </span>
                                            <span class="badge badge-info"><?php echo number_format($result['time_ms'], 2); ?>ms</span>
                                        </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h5>Performance Summary:</h5>
                                    <?php
                                    $avg_perm_time = $perm_total_time / count($test_permissions);
                                    $performance_class = 'performance-good';
                                    $performance_text = 'Excellent';
                                    
                                    if ($avg_perm_time > 5) {
                                        $performance_class = 'performance-poor';
                                        $performance_text = 'Needs Optimization';
                                    } elseif ($avg_perm_time > 2) {
                                        $performance_class = 'performance-ok';
                                        $performance_text = 'Good';
                                    }
                                    ?>
                                    <div class="performance-badge <?php echo $performance_class; ?>">
                                        <strong>Performance: <?php echo $performance_text; ?></strong><br>
                                        Total Time: <?php echo number_format($perm_total_time, 2); ?>ms<br>
                                        Average: <?php echo number_format($avg_perm_time, 2); ?>ms per check
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Database Performance Test -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-database"></i> Database Connection Performance</h3>
                        </div>
                        <div class="card-body">
                            <?php
                            require_once dirname(dirname(__DIR__)) . '/app/database/config.php';
                            
                            $db_tests = [];
                            
                            // Test 1: Connection time
                            $conn_start = microtime(true);
                            $conn = get_db_connection();
                            $conn_time = (microtime(true) - $conn_start) * 1000;
                            
                            // Test 2: Simple query
                            $query_start = microtime(true);
                            $result = $conn->query("SELECT 1 as test");
                            $query_time = (microtime(true) - $query_start) * 1000;
                            
                            // Test 3: User lookup (common operation)
                            $user_start = microtime(true);
                            $user_query = $conn->prepare("SELECT COUNT(*) as count FROM admin_users WHERE status = 'active'");
                            if ($user_query) {
                                $user_query->execute();
                                $user_result = $user_query->get_result();
                                $user_count = $user_result->fetch_assoc()['count'];
                                $user_query->close();
                            }
                            $user_time = (microtime(true) - $user_start) * 1000;
                            
                            $db_tests = [
                                ['test' => 'Database Connection', 'time_ms' => $conn_time],
                                ['test' => 'Simple Query (SELECT 1)', 'time_ms' => $query_time],
                                ['test' => 'User Count Query', 'time_ms' => $user_time]
                            ];
                            ?>
                            
                            <div class="row">
                                <div class="col-12">
                                    <h5>Database Performance Tests:</h5>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Test</th>
                                                    <th>Time (ms)</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($db_tests as $test): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($test['test']); ?></td>
                                                    <td><?php echo number_format($test['time_ms'], 2); ?>ms</td>
                                                    <td>
                                                        <?php if ($test['time_ms'] < 5): ?>
                                                            <span class="badge badge-success">Excellent</span>
                                                        <?php elseif ($test['time_ms'] < 20): ?>
                                                            <span class="badge badge-warning">Good</span>
                                                        <?php else: ?>
                                                            <span class="badge badge-danger">Slow</span>
                                                        <?php endif; ?>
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
                </div>
            </div>

            <!-- Session Cache Test -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-bolt"></i> Session Cache Status</h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h5>Cached Data:</h5>
                                    <ul class="list-group">
                                        <li class="list-group-item d-flex justify-content-between">
                                            <span>User Permissions</span>
                                            <?php if (isset($_SESSION['admin_permissions'])): ?>
                                                <span class="badge badge-success">✓ Cached (<?php echo count($_SESSION['admin_permissions']); ?> permissions)</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">Not Cached</span>
                                            <?php endif; ?>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between">
                                            <span>User Profile</span>
                                            <?php if (isset($_SESSION['admin_user_id'])): ?>
                                                <span class="badge badge-success">✓ Cached</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">Not Cached</span>
                                            <?php endif; ?>
                                        </li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h5>Cache Benefits:</h5>
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i>
                                        <strong>Session caching reduces database queries by up to 90%!</strong><br>
                                        Permissions are loaded once during login and reused throughout the session.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>
</div>

<?php include 'components/footer.php'; ?>

<script>
// Calculate and display final performance metrics
document.addEventListener('DOMContentLoaded', function() {
    <?php
    $end_time = microtime(true);
    $end_memory = memory_get_usage(true);
    $total_time = ($end_time - $start_time) * 1000; // Convert to milliseconds
    $memory_used = $end_memory - $start_memory;
    ?>
    
    const loadTime = <?php echo number_format($total_time, 2); ?>;
    const memoryUsed = <?php echo $memory_used; ?>;
    
    document.getElementById('load-time').textContent = loadTime + ' ms';
    document.getElementById('memory-usage').textContent = formatBytes(memoryUsed);
    
    // Update load time badge color
    const loadTimeElement = document.getElementById('load-time').parentElement;
    if (loadTime < 500) {
        loadTimeElement.style.background = 'linear-gradient(135deg, #28a745, #20c997)';
    } else if (loadTime < 1000) {
        loadTimeElement.style.background = 'linear-gradient(135deg, #ffc107, #fd7e14)';
    } else {
        loadTimeElement.style.background = 'linear-gradient(135deg, #dc3545, #e83e8c)';
    }
});

function formatBytes(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}
</script>

</body>
</html>

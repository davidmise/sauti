<?php
/**
 * Temporary Admin Dashboard Test - No Auth
 */

// Set page variables
$page_title = "Dashboard - Sauti Yetu Foundation Admin";
$description = "Admin dashboard for managing Sauti Yetu Foundation website content";

// Include database config
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

// Get dashboard data (simplified)
$conn = get_db_connection();

$dashboard_stats = [];
$stats_queries = [
    'news_count' => "SELECT COUNT(*) as count FROM news WHERE is_published = 1",
    'total_news' => "SELECT COUNT(*) as count FROM news",
    'team_count' => "SELECT COUNT(*) as count FROM team_members",
    'gallery_count' => "SELECT COUNT(*) as count FROM gallery_images",
    'messages_count' => "SELECT COUNT(*) as count FROM contact_messages",
    'events_count' => "SELECT COUNT(*) as count FROM events"
];

foreach ($stats_queries as $key => $query) {
    $result = $conn->query($query);
    $dashboard_stats[$key] = $result ? $result->fetch_assoc()['count'] : 0;
}

// Include admin head component
include_once 'components/head.php';
?>

        <?php include_once 'components/header.php'; ?>
        <?php include_once 'components/sidebar.php'; ?>

        <!--**********************************
            Content body start
        ***********************************-->
        <div class="content-body">
            <div class="container-fluid mt-3">
                <div class="row page-titles mx-0">
                    <div class="col p-md-0">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="javascript:void(0)">Dashboard</a></li>
                            <li class="breadcrumb-item active"><a href="javascript:void(0)">Home</a></li>
                        </ol>
                    </div>
                </div>

                <!-- Simple Dashboard Test -->
                <div class="row">
                    <div class="col-lg-12">
                        <div class="card">
                            <div class="card-body">
                                <h4 class="card-title">Dashboard Test - No Authentication</h4>
                                <p>This page loaded successfully!</p>
                                <ul>
                                    <li>News Articles: <?php echo $dashboard_stats['news_count']; ?></li>
                                    <li>Team Members: <?php echo $dashboard_stats['team_count']; ?></li>
                                    <li>Gallery Images: <?php echo $dashboard_stats['gallery_count']; ?></li>
                                    <li>Contact Messages: <?php echo $dashboard_stats['messages_count']; ?></li>
                                </ul>
                                <p><a href="index.php" class="btn btn-primary">Go to Full Dashboard</a></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!--**********************************
            Content body end
        ***********************************-->

<?php 
$conn->close();
include_once 'components/footer.php'; 
?>

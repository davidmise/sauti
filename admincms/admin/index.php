<?php
/**
 * Admin Dashboard - Sauti Yetu Foundation
 * Main admin panel with CMS content summary
 */

// Include authentication first
require_once 'auth.php';
require_admin_auth();

// Check required permissions
if (!has_permission('dashboard.view')) { 
    require_permission('dashboard.view'); 
}

require_once '../../app/config.php';

// Set page variables
$page_title = "Dashboard - Sauti Yetu Foundation Admin";
$description = "Admin dashboard for managing Sauti Yetu Foundation website content";

// Include database config ONLY AFTER auth check
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

// Get dashboard data
$conn = get_db_connection();

// Get counts for dashboard cards
$dashboard_stats = [];
$stats_queries = [
    'news_count' => "SELECT COUNT(*) as count FROM news WHERE is_published = 1",
    'total_news' => "SELECT COUNT(*) as count FROM news",
    'team_count' => "SELECT COUNT(*) as count FROM team_members",
    'gallery_count' => "SELECT COUNT(*) as count FROM gallery_images",
    'messages_count' => "SELECT COUNT(*) as count FROM contact_messages",
    'events_count' => "SELECT COUNT(*) as count FROM events",
    'users_count' => "SELECT COUNT(*) as count FROM users"
];

foreach ($stats_queries as $key => $query) {
    $result = $conn->query($query);
    $dashboard_stats[$key] = $result ? $result->fetch_assoc()['count'] : 0;
}

// Get recent news
$recent_news = [];
$news_result = $conn->query("SELECT id, title, created_at, is_published, is_featured FROM news ORDER BY created_at DESC LIMIT 5");
if ($news_result && $news_result->num_rows > 0) {
    while($row = $news_result->fetch_assoc()) {
        $recent_news[] = $row;
    }
}

// Get recent contact messages
$recent_messages = [];
$messages_result = $conn->query("SELECT name, email, subject, created_at FROM contact_messages ORDER BY created_at DESC LIMIT 5");
if ($messages_result && $messages_result->num_rows > 0) {
    while($row = $messages_result->fetch_assoc()) {
        $recent_messages[] = $row;
    }
}

// Get recent team members
$recent_team = [];
$team_result = $conn->query("SELECT name, position, created_at FROM team_members ORDER BY created_at DESC LIMIT 3");
if ($team_result && $team_result->num_rows > 0) {
    while($row = $team_result->fetch_assoc()) {
        $recent_team[] = $row;
    }
}

// Dashboard scripts disabled for now to prevent errors
// $load_dashboard_scripts = true;

// Add emergency CSS for consistent styling
$additional_css = ['assets/css/emergency-fix.css'];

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
                <!-- Page Header -->
                <div class="row page-titles mx-0">
                    <div class="col p-md-0">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="javascript:void(0)">Dashboard</a></li>
                            <li class="breadcrumb-item active"><a href="javascript:void(0)">Home</a></li>
                        </ol>
                    </div>
                </div>
                <!-- End Page Header -->

                <!-- Dashboard Summary Cards -->
                <div class="row">
                    <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12 mb-3">
                        <div class="card gradient-1 h-100">
                            <div class="stat-widget-two card-body">
                                <div class="stat-content">
                                    <div class="stat-text text-white">Published News</div>
                                    <div class="stat-digit text-white"><?php echo $dashboard_stats['news_count']; ?></div>
                                </div>
                                <div class="stat-icon">
                                    <i class="fa fa-newspaper text-white"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12 mb-3">
                        <div class="card gradient-2 h-100">
                            <div class="stat-widget-two card-body">
                                <div class="stat-content">
                                    <div class="stat-text text-white">Team Members</div>
                                    <div class="stat-digit text-white"><?php echo $dashboard_stats['team_count']; ?></div>
                                </div>
                                <div class="stat-icon">
                                    <i class="fa fa-users text-white"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12 mb-3">
                        <div class="card gradient-3 h-100">
                            <div class="stat-widget-two card-body">
                                <div class="stat-content">
                                    <div class="stat-text text-white">Gallery Images</div>
                                    <div class="stat-digit text-white"><?php echo $dashboard_stats['gallery_count']; ?></div>
                                </div>
                                <div class="stat-icon">
                                    <i class="fa fa-camera text-white"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12 mb-3">
                        <div class="card gradient-4 h-100">
                            <div class="stat-widget-two card-body">
                                <div class="stat-content">
                                    <div class="stat-text text-white">Contact Messages</div>
                                    <div class="stat-digit text-white"><?php echo $dashboard_stats['messages_count']; ?></div>
                                </div>
                                <div class="stat-icon">
                                    <i class="fa fa-envelope text-white"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Dashboard Content Sections -->
                <div class="row mt-4">
                    <!-- Recent News -->
                    <div class="col-xl-6 col-lg-12">
                        <div class="card border-left-primary shadow-sm">
                            <div class="card-header bg-light border-0 d-flex justify-content-between align-items-center">
                                <h4 class="card-title text-primary mb-0">
                                    <i class="fa fa-newspaper mr-2"></i>Recent News Articles
                                </h4>
                                <a href="news.php" class="btn btn-primary btn-sm">
                                    <i class="fa fa-plus mr-1"></i>Manage News
                                </a>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($recent_news)): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($recent_news as $news): ?>
                                            <div class="list-group-item border-0 px-0 d-flex justify-content-between align-items-start">
                                                <div class="ms-2 me-auto">
                                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($news['title']); ?></div>
                                                    <small class="text-muted">
                                                        <i class="fa fa-calendar mr-1"></i><?php echo date('M j, Y', strtotime($news['created_at'])); ?>
                                                    </small>
                                                </div>
                                                <span class="badge <?php echo $news['is_published'] ? 'badge-success' : 'badge-warning'; ?> rounded-pill">
                                                    <?php echo $news['is_published'] ? 'Published' : 'Draft'; ?>
                                                    <?php if ($news['is_featured']): ?>
                                                        <i class="fa fa-star ml-1"></i>
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <div class="mb-3">
                                            <i class="fa fa-newspaper fa-4x text-muted"></i>
                                        </div>
                                        <h5 class="text-muted mb-2">No news articles yet</h5>
                                        <p class="text-muted mb-3">Start sharing your foundation's stories and updates</p>
                                        <a href="news.php" class="btn btn-primary">
                                            <i class="fa fa-plus mr-1"></i>Add First Article
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Contact Messages -->
                    <div class="col-xl-6 col-lg-12">
                        <div class="card border-left-success shadow-sm">
                            <div class="card-header bg-light border-0 d-flex justify-content-between align-items-center">
                                <h4 class="card-title text-success mb-0">
                                    <i class="fa fa-envelope mr-2"></i>Recent Contact Messages
                                </h4>
                                <a href="contact-messages.php" class="btn btn-success btn-sm">
                                    <i class="fa fa-eye mr-1"></i>View All
                                </a>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($recent_messages)): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($recent_messages as $message): ?>
                                            <div class="list-group-item border-0 px-0">
                                                <div class="d-flex w-100 justify-content-between align-items-start">
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-1 text-dark">
                                                            <i class="fa fa-user-circle mr-1 text-success"></i>
                                                            <?php echo htmlspecialchars($message['name']); ?>
                                                        </h6>
                                                        <p class="mb-1 text-muted"><?php echo htmlspecialchars($message['subject']); ?></p>
                                                        <small class="text-muted">
                                                            <i class="fa fa-envelope mr-1"></i><?php echo htmlspecialchars($message['email']); ?>
                                                        </small>
                                                    </div>
                                                    <small class="text-muted">
                                                        <i class="fa fa-clock mr-1"></i><?php echo date('M j, Y', strtotime($message['created_at'])); ?>
                                                    </small>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <div class="mb-3">
                                            <i class="fa fa-envelope fa-4x text-muted"></i>
                                        </div>
                                        <h5 class="text-muted mb-2">No contact messages yet</h5>
                                        <p class="text-muted">Messages from your website visitors will appear here</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-4">
                    <!-- Quick Actions -->
                    <div class="col-xl-4 col-lg-12">
                        <div class="card border-left-info shadow-sm">
                            <div class="card-header bg-light border-0">
                                <h4 class="card-title text-info mb-0">
                                    <i class="fa fa-bolt mr-2"></i>Quick Actions
                                </h4>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-3">
                                    <a href="news.php" class="btn btn-outline-primary btn-lg">
                                        <i class="fa fa-plus mr-2"></i>Add News Article
                                    </a>
                                    <a href="team.php" class="btn btn-outline-success btn-lg">
                                        <i class="fa fa-user-plus mr-2"></i>Add Team Member
                                    </a>
                                    <a href="gallery.php" class="btn btn-outline-info btn-lg">
                                        <i class="fa fa-image mr-2"></i>Upload Gallery Image
                                    </a>
                                    <a href="events.php" class="btn btn-outline-warning btn-lg">
                                        <i class="fa fa-calendar-plus mr-2"></i>Create Event
                                    </a>
                                    <a href="settings.php" class="btn btn-outline-secondary btn-lg">
                                        <i class="fa fa-cogs mr-2"></i>Site Settings
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Team Overview -->
                    <div class="col-xl-8 col-lg-12">
                        <div class="card border-left-warning shadow-sm">
                            <div class="card-header bg-light border-0 d-flex justify-content-between align-items-center">
                                <h4 class="card-title text-warning mb-0">
                                    <i class="fa fa-users mr-2"></i>Recent Team Members
                                </h4>
                                <a href="team.php" class="btn btn-warning btn-sm">
                                    <i class="fa fa-users mr-1"></i>Manage Team
                                </a>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($recent_team)): ?>
                                    <div class="row">
                                        <?php foreach ($recent_team as $index => $member): ?>
                                            <div class="col-md-4 col-sm-6 mb-4">
                                                <div class="card bg-gradient-light border-0 shadow-sm h-100">
                                                    <div class="card-body text-center">
                                                        <div class="avatar mx-auto mb-3 shadow-sm" 
                                                             style="width: 60px; height: 60px; line-height: 60px; 
                                                                    background: linear-gradient(45deg, 
                                                                    <?php echo ['#667eea, #764ba2', '#f093fb, #f5576c', '#4facfe, #00f2fe'][$index % 3]; ?>);
                                                                    color: white; border-radius: 50%; font-size: 1.5rem; font-weight: bold;">
                                                            <?php echo strtoupper(substr($member['name'], 0, 2)); ?>
                                                        </div>
                                                        <h6 class="mb-1 text-dark font-weight-bold"><?php echo htmlspecialchars($member['name']); ?></h6>
                                                        <small class="text-muted d-block mb-2"><?php echo htmlspecialchars($member['position']); ?></small>
                                                        <small class="text-success">
                                                            <i class="fa fa-calendar mr-1"></i>
                                                            <?php echo date('M Y', strtotime($member['created_at'])); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <div class="mb-3">
                                            <i class="fa fa-users fa-4x text-muted"></i>
                                        </div>
                                        <h5 class="text-muted mb-2">No team members yet</h5>
                                        <p class="text-muted mb-3">Start building your team profile</p>
                                        <a href="team.php" class="btn btn-warning">
                                            <i class="fa fa-plus mr-1"></i>Add First Member
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- System Overview -->
                <div class="row mt-4">
                    <div class="col-lg-12">
                        <div class="card">
                            <div class="card-body">
                                <h4 class="card-title">System Overview</h4>
                                <div class="row">
                                    <div class="col-xl-3 col-lg-6 col-sm-6 col-xxl-5 col-md-6">
                                        <div class="widget-stat card bg-success">
                                            <div class="card-body p-4">
                                                <div class="media">
                                                    <span class="mr-3">
                                                        <i class="fa fa-newspaper"></i>
                                                    </span>
                                                    <div class="media-body text-white">
                                                        <p class="mb-1">Total News</p>
                                                        <h3 class="text-white"><?php echo $dashboard_stats['total_news']; ?></h3>
                                                        <div class="progress mb-2 bg-secondary">
                                                            <div class="progress-bar progress-animated bg-light" style="width: <?php echo ($dashboard_stats['news_count'] / max($dashboard_stats['total_news'], 1)) * 100; ?>%"></div>
                                                        </div>
                                                        <small><?php echo $dashboard_stats['news_count']; ?> published</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-xl-3 col-lg-6 col-sm-6 col-xxl-5 col-md-6">
                                        <div class="widget-stat card bg-primary">
                                            <div class="card-body p-4">
                                                <div class="media">
                                                    <span class="mr-3">
                                                        <i class="fa fa-users"></i>
                                                    </span>
                                                    <div class="media-body text-white">
                                                        <p class="mb-1">Team Members</p>
                                                        <h3 class="text-white"><?php echo $dashboard_stats['team_count']; ?></h3>
                                                        <div class="progress mb-2 bg-secondary">
                                                            <div class="progress-bar progress-animated bg-light" style="width: 90%"></div>
                                                        </div>
                                                        <small>Active team</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-xl-3 col-lg-6 col-sm-6 col-xxl-5 col-md-6">
                                        <div class="widget-stat card bg-info">
                                            <div class="card-body p-4">
                                                <div class="media">
                                                    <span class="mr-3">
                                                        <i class="fa fa-calendar"></i>
                                                    </span>
                                                    <div class="media-body text-white">
                                                        <p class="mb-1">Events</p>
                                                        <h3 class="text-white"><?php echo $dashboard_stats['events_count']; ?></h3>
                                                        <div class="progress mb-2 bg-secondary">
                                                            <div class="progress-bar progress-animated bg-light" style="width: 75%"></div>
                                                        </div>
                                                        <small>Total events</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-xl-3 col-lg-6 col-sm-6 col-xxl-5 col-md-6">
                                        <div class="widget-stat card bg-warning">
                                            <div class="card-body p-4">
                                                <div class="media">
                                                    <span class="mr-3">
                                                        <i class="fa fa-envelope"></i>
                                                    </span>
                                                    <div class="media-body text-white">
                                                        <p class="mb-1">Messages</p>
                                                        <h3 class="text-white"><?php echo $dashboard_stats['messages_count']; ?></h3>
                                                        <div class="progress mb-2 bg-secondary">
                                                            <div class="progress-bar progress-animated bg-light" style="width: 60%"></div>
                                                        </div>
                                                        <small>Contact inquiries</small>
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

                <!-- Recent Content Table -->
                <div class="row mt-4">
                    <div class="col-lg-12">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <h4 class="card-title text-dark mb-0">
                                        <i class="fa fa-list-alt mr-2 text-primary"></i>Recent Content Activity
                                    </h4>
                                    <div class="btn-group" role="group">
                                        <a href="news.php" class="btn btn-outline-primary btn-sm">
                                            <i class="fa fa-newspaper mr-1"></i>News
                                        </a>
                                        <a href="team.php" class="btn btn-outline-success btn-sm">
                                            <i class="fa fa-users mr-1"></i>Team
                                        </a>
                                        <a href="events.php" class="btn btn-outline-info btn-sm">
                                            <i class="fa fa-calendar mr-1"></i>Events
                                        </a>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="bg-light">
                                            <tr>
                                                <th class="border-0 text-muted">Type</th>
                                                <th class="border-0 text-muted">Title</th>
                                                <th class="border-0 text-muted">Created</th>
                                                <th class="border-0 text-muted">Status</th>
                                                <th class="border-0 text-muted text-center">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($recent_news)): ?>
                                                <?php foreach (array_slice($recent_news, 0, 3) as $news): ?>
                                                    <tr class="border-bottom">
                                                        <td>
                                                            <span class="badge badge-primary px-3 py-2">
                                                                <i class="fa fa-newspaper mr-1"></i>News
                                                            </span>
                                                        </td>
                                                        <td class="font-weight-medium text-dark"><?php echo htmlspecialchars($news['title']); ?></td>
                                                        <td class="text-muted">
                                                            <i class="fa fa-calendar mr-1"></i>
                                                            <?php echo date('M j, Y', strtotime($news['created_at'])); ?>
                                                        </td>
                                                        <td>
                                                            <span class="badge <?php echo $news['is_published'] ? 'badge-success' : 'badge-warning'; ?> px-3 py-2">
                                                                <i class="fa fa-<?php echo $news['is_published'] ? 'check' : 'clock'; ?> mr-1"></i>
                                                                <?php echo $news['is_published'] ? 'Published' : 'Draft'; ?>
                                                            </span>
                                                            <?php if ($news['is_featured']): ?>
                                                                <span class="badge badge-info px-2 py-1 ml-1">
                                                                    <i class="fa fa-star"></i> Featured
                                                                </span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td class="text-center">
                                                            <div class="dropdown">
                                                                <button class="btn btn-light btn-sm dropdown-toggle shadow-sm" type="button" data-toggle="dropdown">
                                                                    <i class="fa fa-ellipsis-v"></i>
                                                                </button>
                                                                <div class="dropdown-menu dropdown-menu-right shadow">
                                                                    <a class="dropdown-item" href="news.php?edit=<?php echo $news['id']; ?>">
                                                                        <i class="fa fa-edit mr-2 text-primary"></i>Edit
                                                                    </a>
                                                                    <a class="dropdown-item" href="../news-detail.php?id=<?php echo $news['id']; ?>" target="_blank">
                                                                        <i class="fa fa-eye mr-2 text-info"></i>View
                                                                    </a>
                                                                    <div class="dropdown-divider"></div>
                                                                    <a class="dropdown-item text-danger" href="news.php?delete=<?php echo $news['id']; ?>" onclick="return confirm('Are you sure?')">
                                                                        <i class="fa fa-trash mr-2"></i>Delete
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                            
                                            <?php if (!empty($recent_team)): ?>
                                                <?php foreach (array_slice($recent_team, 0, 2) as $member): ?>
                                                    <tr class="border-bottom">
                                                        <td>
                                                            <span class="badge badge-success px-3 py-2">
                                                                <i class="fa fa-user mr-1"></i>Team
                                                            </span>
                                                        </td>
                                                        <td class="font-weight-medium text-dark"><?php echo htmlspecialchars($member['name']); ?></td>
                                                        <td class="text-muted">
                                                            <i class="fa fa-calendar mr-1"></i>
                                                            <?php echo date('M j, Y', strtotime($member['created_at'])); ?>
                                                        </td>
                                                        <td>
                                                            <span class="badge badge-success px-3 py-2">
                                                                <i class="fa fa-check mr-1"></i>Active
                                                            </span>
                                                        </td>
                                                        <td class="text-center">
                                                            <div class="dropdown">
                                                                <button class="btn btn-light btn-sm dropdown-toggle shadow-sm" type="button" data-toggle="dropdown">
                                                                    <i class="fa fa-ellipsis-v"></i>
                                                                </button>
                                                                <div class="dropdown-menu dropdown-menu-right shadow">
                                                                    <a class="dropdown-item" href="team.php">
                                                                        <i class="fa fa-edit mr-2 text-primary"></i>Edit
                                                                    </a>
                                                                    <a class="dropdown-item" href="../our-team.php" target="_blank">
                                                                        <i class="fa fa-eye mr-2 text-info"></i>View
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                            
                                            <?php if (empty($recent_news) && empty($recent_team)): ?>
                                                <tr>
                                                    <td colspan="5" class="text-center py-5">
                                                        <div class="mb-3">
                                                            <i class="fa fa-folder-open fa-3x text-muted"></i>
                                                        </div>
                                                        <h5 class="text-muted mb-2">No recent content found</h5>
                                                        <p class="text-muted mb-4">Start creating content to see activity here</p>
                                                        <div class="btn-group">
                                                            <a href="news.php" class="btn btn-primary">
                                                                <i class="fa fa-plus mr-1"></i>Add News
                                                            </a>
                                                            <a href="team.php" class="btn btn-success">
                                                                <i class="fa fa-user-plus mr-1"></i>Add Team Member
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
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

<?php 
// Close database connection
// $conn->close(); // Removed to use persistent connection
include_once 'components/footer.php'; 
?>

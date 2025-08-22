<?php
/**
 * Recent Activity Component
 * Displays recent activities in the CMS
 */

$recent_activity = get_recent_activity();
?>

<div class="col-lg-6 col-xl-4">
    <div class="card">
        <div class="card-body">
            <h4 class="card-title">Recent Activity</h4>
            <div class="timeline-with-icons">
                <?php if (empty($recent_activity)): ?>
                <div class="text-center text-muted py-4">
                    <i class="fa fa-clock fa-2x mb-3"></i>
                    <p>No recent activity</p>
                </div>
                <?php else: ?>
                    <?php foreach(array_slice($recent_activity, 0, 8) as $activity): ?>
                    <div class="timeline-item d-flex">
                        <div class="timeline-icon">
                            <i class="<?php echo htmlspecialchars($activity['icon']); ?> text-primary"></i>
                        </div>
                        <div class="timeline-content ml-3">
                            <h6 class="timeline-title"><?php echo htmlspecialchars($activity['title']); ?></h6>
                            <p class="timeline-text text-muted small">
                                <i class="fa fa-clock mr-1"></i>
                                <?php echo date('M j, Y g:i A', strtotime($activity['date'])); ?>
                            </p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="text-center mt-3">
                <a href="activity.php" class="btn btn-outline-primary btn-sm">View All Activity</a>
            </div>
        </div>
    </div>
</div>

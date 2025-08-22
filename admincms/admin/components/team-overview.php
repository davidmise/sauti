<?php
/**
 * Team Overview Component
 * Displays detailed team statistics and recent additions
 */

$team_stats = get_team_statistics();
?>

<div class="col-lg-6 col-md-12">
    <div class="card">
        <div class="card-body">
            <h4 class="card-title">Team Overview</h4>
            
            <!-- Team Statistics -->
            <div class="row mb-4">
                <div class="col-6">
                    <div class="d-flex align-items-center">
                        <div class="icon-box bg-primary text-white mr-3">
                            <i class="fa fa-users"></i>
                        </div>
                        <div>
                            <h5 class="mb-0"><?php echo $team_stats['total']; ?></h5>
                            <small class="text-muted">Total Members</small>
                        </div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="d-flex align-items-center">
                        <div class="icon-box bg-success text-white mr-3">
                            <i class="fa fa-user-check"></i>
                        </div>
                        <div>
                            <h5 class="mb-0"><?php echo $team_stats['active']; ?></h5>
                            <small class="text-muted">Active Members</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mb-4">
                <div class="col-6">
                    <div class="d-flex align-items-center">
                        <div class="icon-box bg-info text-white mr-3">
                            <i class="fa fa-building"></i>
                        </div>
                        <div>
                            <h5 class="mb-0"><?php echo $team_stats['departments']; ?></h5>
                            <small class="text-muted">Departments</small>
                        </div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="d-flex align-items-center">
                        <div class="icon-box bg-warning text-white mr-3">
                            <i class="fa fa-share-alt"></i>
                        </div>
                        <div>
                            <h5 class="mb-0"><?php echo $team_stats['with_social']; ?></h5>
                            <small class="text-muted">With Social Links</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Team Members -->
            <?php if (!empty($team_stats['recent'])): ?>
            <div class="border-top pt-3">
                <h6 class="mb-3">Recent Team Additions</h6>
                <?php foreach (array_slice($team_stats['recent'], 0, 3) as $member): ?>
                <div class="d-flex align-items-center mb-2">
                    <div class="icon-box bg-light text-primary mr-3" style="width: 40px; height: 40px;">
                        <i class="fa fa-user"></i>
                    </div>
                    <div class="flex-grow-1">
                        <h6 class="mb-0"><?php echo htmlspecialchars($member['name']); ?></h6>
                        <small class="text-muted">
                            <?php echo htmlspecialchars($member['position']); ?> - <?php echo htmlspecialchars($member['department']); ?>
                            <?php if ($member['is_active']): ?>
                                <span class="badge badge-success badge-sm ml-1">Active</span>
                            <?php else: ?>
                                <span class="badge badge-secondary badge-sm ml-1">Inactive</span>
                            <?php endif; ?>
                        </small>
                    </div>
                    <small class="text-muted">
                        <?php echo date('M j', strtotime($member['date'])); ?>
                    </small>
                </div>
                <?php endforeach; ?>
                
                <div class="text-center mt-3">
                    <a href="team.php" class="btn btn-primary btn-sm">
                        <i class="fa fa-users"></i> Manage Team
                    </a>
                </div>
            </div>
            <?php else: ?>
            <div class="text-center py-4">
                <i class="fa fa-users fa-3x text-muted mb-3"></i>
                <p class="text-muted">No team members yet</p>
                <a href="team-add.php" class="btn btn-primary">
                    <i class="fa fa-plus"></i> Add First Member
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.icon-box {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
}
.icon-box.bg-light {
    background-color: #f8f9fa !important;
}
</style>

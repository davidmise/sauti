<?php
/**
 * Content Overview Component
 * Shows content distribution and statistics
 */

$cms_summary = get_cms_summary();
?>

<div class="col-lg-12 col-xl-4">
    <div class="card">
        <div class="card-body">
            <h4 class="card-title">Content Overview</h4>
            
            <!-- Content Distribution Chart -->
            <div class="text-center mb-4">
                <canvas id="contentChart" width="200" height="200"></canvas>
            </div>
            
            <!-- Content Stats -->
            <div class="content-stats">
                <div class="stat-item d-flex justify-content-between align-items-center py-2 border-bottom">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-primary text-white rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 30px; height: 30px; font-size: 12px;">
                            <i class="fa fa-newspaper"></i>
                        </div>
                        <span>News Articles</span>
                    </div>
                    <span class="font-weight-bold"><?php echo $cms_summary['total_news']; ?></span>
                </div>
                
                <div class="stat-item d-flex justify-content-between align-items-center py-2 border-bottom">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-success text-white rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 30px; height: 30px; font-size: 12px;">
                            <i class="fa fa-project-diagram"></i>
                        </div>
                        <span>Programs</span>
                    </div>
                    <span class="font-weight-bold"><?php echo $cms_summary['total_programs']; ?></span>
                </div>
                
                <div class="stat-item d-flex justify-content-between align-items-center py-2 border-bottom">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-info text-white rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 30px; height: 30px; font-size: 12px;">
                            <i class="fa fa-users"></i>
                        </div>
                        <span>Team Members</span>
                    </div>
                    <span class="font-weight-bold"><?php echo $cms_summary['total_team_members']; ?></span>
                </div>
                
                <div class="stat-item d-flex justify-content-between align-items-center py-2 border-bottom">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-warning text-white rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 30px; height: 30px; font-size: 12px;">
                            <i class="fa fa-images"></i>
                        </div>
                        <span>Gallery Items</span>
                    </div>
                    <span class="font-weight-bold"><?php echo $cms_summary['total_gallery_items']; ?></span>
                </div>
                
                <div class="stat-item d-flex justify-content-between align-items-center py-2">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-danger text-white rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 30px; height: 30px; font-size: 12px;">
                            <i class="fa fa-heart"></i>
                        </div>
                        <span>Donations</span>
                    </div>
                    <span class="font-weight-bold"><?php echo $cms_summary['total_donations']; ?></span>
                </div>
            </div>
            
            <div class="text-center mt-3">
                <small class="text-muted">Last updated: <?php echo date('M j, Y g:i A'); ?></small>
            </div>
        </div>
    </div>
</div>

<script>
// Content distribution chart
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('contentChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['News', 'Programs', 'Team', 'Gallery', 'Donations'],
            datasets: [{
                data: [
                    <?php echo $cms_summary['total_news']; ?>,
                    <?php echo $cms_summary['total_programs']; ?>,
                    <?php echo $cms_summary['total_team_members']; ?>,
                    <?php echo $cms_summary['total_gallery_items']; ?>,
                    <?php echo $cms_summary['total_donations']; ?>
                ],
                backgroundColor: [
                    '#007bff',
                    '#28a745',
                    '#17a2b8',
                    '#ffc107',
                    '#dc3545'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            legend: {
                display: false
            },
            tooltips: {
                callbacks: {
                    label: function(tooltipItem, data) {
                        const label = data.labels[tooltipItem.index];
                        const value = data.datasets[0].data[tooltipItem.index];
                        return label + ': ' + value;
                    }
                }
            }
        }
    });
});
</script>

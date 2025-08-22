<?php
/**
 * Quick Actions Component
 * Provides quick access to common admin tasks
 */
?>

<div class="col-lg-6 col-xl-4">
    <div class="card">
        <div class="card-body">
            <h4 class="card-title">Quick Actions</h4>
            <div class="row">
                <div class="col-6 mb-3">
                    <a href="news-add.php" class="btn btn-primary btn-block">
                        <i class="fa fa-plus mr-2"></i>
                        Add News
                    </a>
                </div>
                <div class="col-6 mb-3">
                    <a href="programs-add.php" class="btn btn-success btn-block">
                        <i class="fa fa-plus mr-2"></i>
                        Add Program
                    </a>
                </div>
                <div class="col-6 mb-3">
                    <a href="team-add.php" class="btn btn-info btn-block">
                        <i class="fa fa-user-plus mr-2"></i>
                        Add Team Member
                    </a>
                </div>
                <div class="col-6 mb-3">
                    <a href="gallery.php" class="btn btn-warning btn-block">
                        <i class="fa fa-upload mr-2"></i>
                        Upload Media
                    </a>
                </div>
                <div class="col-6 mb-3">
                    <a href="contacts.php" class="btn btn-secondary btn-block">
                        <i class="fa fa-envelope mr-2"></i>
                        View Messages
                    </a>
                </div>
                <div class="col-6 mb-3">
                    <a href="backup.php" class="btn btn-dark btn-block">
                        <i class="fa fa-download mr-2"></i>
                        Backup Data
                    </a>
                </div>
            </div>
            
            <hr>
            
            <h5 class="mb-3">System Status</h5>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span>Database</span>
                <span class="badge badge-success">Online</span>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span>File System</span>
                <span class="badge badge-success">OK</span>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span>Email Service</span>
                <span class="badge badge-success">Active</span>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <span>Backup Status</span>
                <span class="badge badge-info">Daily</span>
            </div>
        </div>
    </div>
</div>

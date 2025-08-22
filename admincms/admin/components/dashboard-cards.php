<?php
/**
 * Dashboard Summary Cards Component
 * Displays CMS content summary in cards
 */

$cms_summary = get_cms_summary();
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="row">
                <div class="col-lg-3 col-sm-6">
                    <div class="card gradient-1">
                        <div class="card-body">
                            <h3 class="card-title text-white">News Articles</h3>
                            <div class="d-inline-block">
                                <h2 class="text-white"><?php echo number_format($cms_summary['total_news']); ?></h2>
                                <p class="text-white mb-0">Published Articles</p>
                            </div>
                            <span class="float-right display-5 opacity-5"><i class="fa fa-newspaper"></i></span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="card gradient-2">
                        <div class="card-body">
                            <h3 class="card-title text-white">Programs</h3>
                            <div class="d-inline-block">
                                <h2 class="text-white"><?php echo number_format($cms_summary['total_programs']); ?></h2>
                                <p class="text-white mb-0">Active Programs</p>
                            </div>
                            <span class="float-right display-5 opacity-5"><i class="fa fa-project-diagram"></i></span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="card gradient-3">
                        <div class="card-body">
                            <h3 class="card-title text-white">Team Members</h3>
                            <div class="d-inline-block">
                                <h2 class="text-white"><?php echo number_format($cms_summary['total_team_members']); ?></h2>
                                <p class="text-white mb-0">Active Members</p>
                            </div>
                            <span class="float-right display-5 opacity-5"><i class="fa fa-users"></i></span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="card gradient-4">
                        <div class="card-body">
                            <h3 class="card-title text-white">Gallery Items</h3>
                            <div class="d-inline-block">
                                <h2 class="text-white"><?php echo number_format($cms_summary['total_gallery_items']); ?></h2>
                                <p class="text-white mb-0">Images & Videos</p>
                            </div>
                            <span class="float-right display-5 opacity-5"><i class="fa fa-images"></i></span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-lg-3 col-sm-6">
                    <div class="card gradient-5">
                        <div class="card-body">
                            <h3 class="card-title text-white">Recent Contacts</h3>
                            <div class="d-inline-block">
                                <h2 class="text-white"><?php echo number_format($cms_summary['recent_contacts']); ?></h2>
                                <p class="text-white mb-0">Last 30 Days</p>
                            </div>
                            <span class="float-right display-5 opacity-5"><i class="fa fa-envelope"></i></span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="card gradient-6">
                        <div class="card-body">
                            <h3 class="card-title text-white">Donations</h3>
                            <div class="d-inline-block">
                                <h2 class="text-white"><?php echo number_format($cms_summary['total_donations']); ?></h2>
                                <p class="text-white mb-0">Completed</p>
                            </div>
                            <span class="float-right display-5 opacity-5"><i class="fa fa-heart"></i></span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="card gradient-7">
                        <div class="card-body">
                            <h3 class="card-title text-white">Website Visitors</h3>
                            <div class="d-inline-block">
                                <h2 class="text-white">1,247</h2>
                                <p class="text-white mb-0">This Month</p>
                            </div>
                            <span class="float-right display-5 opacity-5"><i class="fa fa-eye"></i></span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="card gradient-8">
                        <div class="card-body">
                            <h3 class="card-title text-white">System Status</h3>
                            <div class="d-inline-block">
                                <h2 class="text-white">Online</h2>
                                <p class="text-white mb-0">All Systems</p>
                            </div>
                            <span class="float-right display-5 opacity-5"><i class="fa fa-check-circle"></i></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

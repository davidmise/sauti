<?php
/**
 * Gallery Overview Component
 * Displays detailed gallery statistics and recent uploads
 */

$gallery_stats = get_gallery_statistics();
?>

<div class="col-lg-6 col-md-12">
    <div class="card">
        <div class="card-body">
            <h4 class="card-title">Gallery Overview</h4>
            
            <!-- Gallery Statistics -->
            <div class="row mb-4">
                <div class="col-6">
                    <div class="d-flex align-items-center">
                        <div class="icon-box bg-primary text-white mr-3">
                            <i class="fa fa-images"></i>
                        </div>
                        <div>
                            <h5 class="mb-0"><?php echo $gallery_stats['total']; ?></h5>
                            <small class="text-muted">Total Images</small>
                        </div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="d-flex align-items-center">
                        <div class="icon-box bg-success text-white mr-3">
                            <i class="fa fa-eye"></i>
                        </div>
                        <div>
                            <h5 class="mb-0"><?php echo $gallery_stats['active']; ?></h5>
                            <small class="text-muted">Active Images</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mb-4">
                <div class="col-6">
                    <div class="d-flex align-items-center">
                        <div class="icon-box bg-info text-white mr-3">
                            <i class="fa fa-tags"></i>
                        </div>
                        <div>
                            <h5 class="mb-0"><?php echo $gallery_stats['categories']; ?></h5>
                            <small class="text-muted">Categories</small>
                        </div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="d-flex align-items-center">
                        <div class="icon-box bg-warning text-white mr-3">
                            <i class="fa fa-upload"></i>
                        </div>
                        <div>
                            <h5 class="mb-0"><?php echo $gallery_stats['recent_uploads']; ?></h5>
                            <small class="text-muted">This Week</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Gallery Images -->
            <?php if (!empty($gallery_stats['recent'])): ?>
            <div class="border-top pt-3">
                <h6 class="mb-3">Recent Gallery Uploads</h6>
                <?php foreach (array_slice($gallery_stats['recent'], 0, 3) as $image): ?>
                <div class="d-flex align-items-center mb-2">
                    <div class="icon-box bg-light text-primary mr-3" style="width: 40px; height: 40px;">
                        <i class="fa fa-image"></i>
                    </div>
                    <div class="flex-grow-1">
                        <h6 class="mb-0"><?php echo htmlspecialchars($image['title']); ?></h6>
                        <small class="text-muted">
                            <span class="badge badge-secondary badge-sm"><?php echo htmlspecialchars($image['category']); ?></span>
                            <?php if ($image['is_active']): ?>
                                <span class="badge badge-success badge-sm ml-1">Active</span>
                            <?php else: ?>
                                <span class="badge badge-secondary badge-sm ml-1">Inactive</span>
                            <?php endif; ?>
                        </small>
                    </div>
                    <small class="text-muted">
                        <?php echo date('M j', strtotime($image['date'])); ?>
                    </small>
                </div>
                <?php endforeach; ?>
                
                <div class="text-center mt-3">
                    <a href="gallery.php" class="btn btn-primary btn-sm mr-2">
                        <i class="fa fa-images"></i> View Gallery
                    </a>
                    <a href="gallery-add.php" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> Add Image
                    </a>
                </div>
            </div>
            <?php else: ?>
            <div class="text-center py-4">
                <i class="fa fa-images fa-3x text-muted mb-3"></i>
                <p class="text-muted">No gallery images yet</p>
                <a href="gallery-add.php" class="btn btn-primary">
                    <i class="fa fa-plus"></i> Upload First Image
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

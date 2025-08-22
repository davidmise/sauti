        <!--**********************************
            Nav header start
        ***********************************-->
        <div class="nav-header">
            <div class="brand-logo">
                <a href="index.php">
                    <?php
                    // Include image helper for cache-busting URLs
                    require_once __DIR__ . '/../includes/image-helper.php';
                    
                    // Prefer a saved logo (logo_url) from site_settings. Fallback to icon and site_name text.
                    $logo_file = '';
                    $site_name = 'Sauti Yetu Foundation';
                    try {
                        if (function_exists('get_db_connection')) {
                            $conn = get_db_connection();
                            $r1 = $conn->query("SELECT setting_value FROM site_settings WHERE setting_key = 'logo_url' LIMIT 1");
                            if ($r1) { $row1 = $r1->fetch_assoc(); if ($row1 && !empty($row1['setting_value'])) $logo_file = $row1['setting_value']; }
                            $r2 = $conn->query("SELECT setting_value FROM site_settings WHERE setting_key = 'site_name' LIMIT 1");
                            if ($r2) { $row2 = $r2->fetch_assoc(); if ($row2 && !empty($row2['setting_value'])) $site_name = $row2['setting_value']; }
                            if ($conn) $conn->close();
                        }
                    } catch (Exception $e) {
                        // ignore
                    }

                    if (!empty($logo_file)):
                        $imageHelper = new ImageHelper();
                        $logo_src = $imageHelper->getImageUrl($logo_file);
                    ?>
                        <b class="logo-abbr">
                            <img src="<?php echo $logo_src; ?>" alt="<?php echo htmlspecialchars($site_name); ?>" style="height:36px; width:auto; object-fit: contain;">
                        </b>
                        <span class="logo-compact">
                            <img src="<?php echo $logo_src; ?>" alt="<?php echo htmlspecialchars($site_name); ?>" style="height:28px; width:auto; object-fit: contain;">
                        </span>
                        <span class="brand-title">
                            <span style="color: #f2f3f7ff; font-weight: bold; font-size: 16px;"><?php echo htmlspecialchars($site_name); ?></span>
                        </span>
                    <?php else: ?>
                        <b class="logo-abbr">
                            <i class="fa fa-heart text-primary" style="font-size: 24px;"></i>
                        </b>
                        <span class="logo-compact">
                            <i class="fa fa-heart text-primary" style="font-size: 20px;"></i>
                        </span>
                        <span class="brand-title">
                            <span style="color: #667eea; font-weight: bold; font-size: 16px;"><?php echo htmlspecialchars($site_name); ?></span>
                        </span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
        <!--**********************************
            Nav header end
        ***********************************-->

        <?php
        // Get current admin user (auth.php should be included in calling page)
        $current_user = function_exists('get_current_admin_user') ? get_current_admin_user() : null;
        
        // Get contact notifications for header with safe loading
        $header_notifications = [];
        $unread_count = 0;
        
        // Only try to load notifications on specific admin pages to avoid conflicts
        $current_file = basename($_SERVER['PHP_SELF']);
        $notification_pages = ['contact-notifications.php', 'contact-messages.php', 'contact-message-view.php', 'contact-message-reply.php'];
        
        if (in_array($current_file, $notification_pages)) {
            try {
                if (file_exists(__DIR__ . '/../includes/notification-handler.php')) {
                    require_once __DIR__ . '/../includes/notification-handler.php';
                    $header_notifications = get_recent_notifications(3);
                    $unread_count = get_unread_notifications_count();
                }
            } catch (Exception $e) {
                // Log the error for debugging
                error_log("Notification system error in header: " . $e->getMessage());
            }
        }
        ?>

        <!--**********************************
            Header start
        ***********************************-->
        <div class="header">    
            <div class="header-content clearfix">
                
                <div class="nav-control">
                    <div class="hamburger">
                        <span class="toggle-icon"><i class="icon-menu"></i></span>
                    </div>
                </div>
                <div class="header-left">
                    <div class="input-group icons">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-transparent border-0 pr-2 pr-sm-3" id="basic-addon1"><i class="mdi mdi-magnify"></i></span>
                        </div>
                        <input type="search" class="form-control" placeholder="Search Dashboard" aria-label="Search Dashboard">
                        <div class="drop-down animated flipInX d-md-none">
                            <form action="#">
                                <input type="text" class="form-control" placeholder="Search">
                            </form>
                        </div>
                    </div>
                </div>
                <div class="header-right">
                    <ul class="clearfix">
                        <li class="icons dropdown"><a href="javascript:void(0)" data-toggle="dropdown">
                                <i class="mdi mdi-email-outline"></i>
                                <span class="badge badge-pill gradient-1" id="header-notification-count"><?php echo $unread_count; ?></span>
                            </a>
                            <div class="drop-down animated fadeIn dropdown-menu">
                                <div class="dropdown-content-heading d-flex justify-content-between">
                                    <span class=""><?php echo $unread_count; ?> New Notifications</span>  
                                    <a href="contact-notifications.php" class="d-inline-block">
                                        <span class="badge badge-pill gradient-1"><?php echo $unread_count; ?></span>
                                    </a>
                                </div>
                                <div class="dropdown-content-body">
                                    <ul id="header-notifications-list">
                                        <?php if (!empty($header_notifications)): ?>
                                            <?php foreach ($header_notifications as $notification): ?>
                                            <li class="<?php echo !$notification['is_read'] ? 'notification-unread' : ''; ?>">
                                                <a href="<?php echo $notification['contact_message_id'] ? 'contact-message-view.php?id=' . $notification['contact_message_id'] : 'contact-notifications.php'; ?>">
                                                    <div class="notification-icon mr-3">
                                                        <i class="fa fa-<?php 
                                                            echo $notification['notification_type'] === 'new_message' ? 'envelope' : 
                                                                ($notification['notification_type'] === 'reply_sent' ? 'reply' : 'exchange'); 
                                                        ?> text-primary"></i>
                                                    </div>
                                                    <div class="notification-content">
                                                        <div class="notification-heading"><?php echo htmlspecialchars($notification['sender_name'] ?? 'System'); ?></div>
                                                        <div class="notification-timestamp"><?php echo time_ago($notification['created_at']); ?></div>
                                                        <div class="notification-text"><?php echo htmlspecialchars(substr($notification['message'], 0, 50)) . '...'; ?></div>
                                                    </div>
                                                </a>
                                            </li>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <li class="text-center py-3">
                                                <div class="text-muted">
                                                    <i class="fa fa-bell-slash fa-2x"></i>
                                                    <p class="mt-2">No notifications</p>
                                                </div>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                    
                                </div>
                                <div class="dropdown-content-footer">
                                    <a href="contact-notifications.php">View All Notifications</a>
                                </div>
                            </div>
                        </li>
                        <li class="icons dropdown"><a href="javascript:void(0)" data-toggle="dropdown">
                                <i class="mdi mdi-bell-outline"></i>
                                <span class="badge badge-pill gradient-2">3</span>
                            </a>
                            <div class="drop-down animated fadeIn dropdown-menu dropdown-notfication">
                                <div class="dropdown-content-heading d-flex justify-content-between">
                                    <span class="">2 New Notifications</span>  
                                    <a href="javascript:void()" class="d-inline-block">
                                        <span class="badge badge-pill gradient-2">2</span>
                                    </a>
                                </div>
                                <div class="dropdown-content-body">
                                    <ul>
                                        <li>
                                            <a href="javascript:void()">
                                                <span class="mr-3 avatar-icon bg-success-lighten-2"><i class="icon-present"></i></span>
                                                <div class="notification-content">
                                                    <h6 class="notification-heading">Events near you</h6>
                                                    <span class="notification-text">Within next 5 days</span> 
                                                </div>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="javascript:void()">
                                                <span class="mr-3 avatar-icon bg-danger-lighten-2"><i class="icon-present"></i></span>
                                                <div class="notification-content">
                                                    <h6 class="notification-heading">Event Started</h6>
                                                    <span class="notification-text">One hour ago</span> 
                                                </div>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="javascript:void()">
                                                <span class="mr-3 avatar-icon bg-success-lighten-2"><i class="icon-present"></i></span>
                                                <div class="notification-content">
                                                    <h6 class="notification-heading">Event Ended Successfully</h6>
                                                    <span class="notification-text">One hour ago</span> 
                                                </div>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="javascript:void()">
                                                <span class="mr-3 avatar-icon bg-danger-lighten-2"><i class="icon-present"></i></span>
                                                <div class="notification-content">
                                                    <h6 class="notification-heading">Events to Join</h6>
                                                    <span class="notification-text">After two days</span> 
                                                </div>
                                            </a>
                                        </li>
                                    </ul>
                                    
                                </div>
                            </div>
                        </li>
                        <li class="icons dropdown d-none d-md-flex">
                            <a href="javascript:void(0)" class="log-user"  data-toggle="dropdown">
                                <span>English</span>  <i class="fa fa-angle-down f-s-14" aria-hidden="true"></i>
                            </a>
                            <div class="drop-down dropdown-language animated fadeIn  dropdown-menu">
                                <div class="dropdown-content-body">
                                    <ul>
                                        <li><a href="javascript:void()">English</a></li>
                                        <li><a href="javascript:void()">Dutch</a></li>
                                    </ul>
                                </div>
                            </div>
                        </li>
                        <li class="icons dropdown">
                            <div class="user-img c-pointer position-relative" data-toggle="dropdown">
                                <span class="activity active"></span>
                                <?php if ($current_user): ?>
                                    <div class="avatar-initial bg-primary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; border-radius: 50%; color: white; font-weight: 600;">
                                        <?php 
                                        $name_parts = explode(' ', $current_user['name']);
                                        $initials = '';
                                        foreach ($name_parts as $part) {
                                            $initials .= strtoupper(substr($part, 0, 1));
                                        }
                                        echo substr($initials, 0, 2);
                                        ?>
                                    </div>
                                <?php else: ?>
                                    <img src="<?php echo get_admin_image_url('user/1.png'); ?>" height="40" width="40" alt="">
                                <?php endif; ?>
                            </div>
                            <div class="drop-down dropdown-profile animated fadeIn dropdown-menu">
                                <div class="dropdown-content-body">
                                    <?php if ($current_user): ?>
                                    <div class="dropdown-header text-center py-3 border-bottom">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($current_user['name']); ?></h6>
                                        <small class="text-muted">@<?php echo htmlspecialchars($current_user['username']); ?></small>
                                    </div>
                                    <?php endif; ?>
                                    <ul>
                                        <li>
                                            <a href="profile.php"><i class="fa fa-user"></i> <span>My Profile</span></a>
                                        </li>
                                        <li>
                                            <a href="users.php"><i class="fa fa-users"></i> <span>User Management</span></a>
                                        </li>
                                        <li>
                                            <a href="settings.php"><i class="fa fa-cog"></i> <span>Settings</span></a>
                                        </li>
                                        
                                        <hr class="my-2">
                                        <li>
                                            <a href="profile.php?tab=security"><i class="fa fa-key"></i> <span>Change Password</span></a>
                                        </li>
                                        <li><a href="logout.php"><i class="fa fa-sign-out-alt"></i> <span>Logout</span></a></li>
                                    </ul>
                                </div>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <!--**********************************
            Header end ti-comment-alt
        ***********************************-->

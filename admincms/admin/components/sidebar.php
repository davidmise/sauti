        <!--**********************************
            Sidebar start
        ***********************************-->
        <div class="nk-sidebar">           
            <div class="nk-nav-scroll">
                <ul class="metismenu" id="menu">
                    <li>
                        <a href="index.php" aria-expanded="false">
                            <i class="icon-speedometer menu-icon"></i><span class="nav-text">Dashboard</span>
                        </a>
                    </li>
                    
                    <li class="nav-label">Content Management</li>
                    <li><a class="has-arrow" href="javascript:void()" aria-expanded="false"><i class="icon-note menu-icon"></i><span class="nav-text">News</span></a>
                        <ul aria-expanded="false">
                            <li><a href="news.php">All News</a></li>
                            <li><a href="news-add.php">Add News</a></li>
                            <li><a href="news-categories.php">Categories</a></li>
                        </ul>
                    </li>
                    <li><a class="has-arrow" href="javascript:void()" aria-expanded="false"><i class="icon-screen-tablet menu-icon"></i><span class="nav-text">Programs</span></a>
                        <ul aria-expanded="false">
                            <li><a href="programs.php">All Programs</a></li>
                            <li><a href="programs-add.php">Add Program</a></li>
                        </ul>
                    </li>
                    <li><a class="has-arrow" href="javascript:void()" aria-expanded="false"><i class="icon-grid menu-icon"></i><span class="nav-text">Team</span></a>
                        <ul aria-expanded="false">
                            <li><a href="team.php">All Members</a></li>
                            <li><a href="team-add.php">Add Member</a></li>
                        </ul>
                    </li>
                    <li><a href="gallery.php" aria-expanded="false"><i class="icon-picture menu-icon"></i><span class="nav-text">Gallery</span></a></li>
                    
                    <li class="nav-label">Communication</li>
                    <li><a class="has-arrow" href="javascript:void()" aria-expanded="false"><i class="icon-envelope menu-icon"></i><span class="nav-text">Contacts</span></a>
                        <ul aria-expanded="false">
                            <li><a href="contacts.php">Overview</a></li>
                            <li><a href="contact-messages.php">Messages</a></li>
                            <li><a href="contact-notifications.php">Notifications <span id="sidebar-notification-badge" class="badge badge-danger badge-sm ml-1" style="display: none;">0</span></a></li>
                            <li><a href="contact-settings.php">Settings</a></li>
                        </ul>
                    </li>
                    <!-- <li><a href="newsletter.php" aria-expanded="false"><i class="icon-speech menu-icon"></i><span class="nav-text">Newsletter</span></a></li> -->
                    
                    <li class="nav-label">Finance</li>
                    <?php if (function_exists('has_permission') ? has_permission('donations.view') : true): ?>
                    <li><a class="has-arrow" href="javascript:void()" aria-expanded="false"><i class="icon-heart menu-icon"></i><span class="nav-text">Donations</span></a>
                        <ul aria-expanded="false">
                            <li><a href="donations.php">All Donations</a></li>
                            <?php if (!function_exists('has_permission') || has_permission('donations.manage')): ?>
                            <li><a href="donations-add.php">Add Donation</a></li>
                            <li><a href="donations-reports.php">Reports</a></li>
                            <!-- <li><a href="donations-settings.php">Settings</a></li> -->
                            <li><a href="website-donations.php">Website Content</a></li>
                            <?php endif; ?>
                        </ul>
                    </li>
                    <?php endif; ?>
                    
                    <li class="nav-label">User Management</li>
                    <li><a class="has-arrow" href="javascript:void()" aria-expanded="false"><i class="fa fa-user-shield menu-icon"></i><span class="nav-text">Users & Access</span></a>
                        <ul aria-expanded="false">
                            <?php if (!function_exists('has_permission') || has_permission('users.view')): ?>
                            <li><a href="users.php">Admin Users</a></li>
                            <?php endif; ?>
                            <?php if (!function_exists('has_permission') || has_permission('roles.view')): ?>
                            <li><a href="roles.php">Roles & Permissions</a></li>
                            <?php endif; ?>
                            <li><a href="profile.php">My Profile</a></li>
                        </ul>
                    </li>
                    
                    <li class="nav-label">System</li>
                    <?php if (!function_exists('has_permission') || has_permission('settings.view')): ?>
                    <li><a class="has-arrow" href="javascript:void()" aria-expanded="false"><i class="icon-settings menu-icon"></i><span class="nav-text">Settings</span></a>
                        <ul aria-expanded="false">
                            <li><a href="settings.php">Configuration</a></li>
                            <li><a href="image-previewer.php">Image Manager</a></li>
                        </ul>
                    </li>
                    <?php endif; ?>
                    <?php if (!function_exists('has_permission') || has_permission('settings.view')): ?>
                    <li><a href="backup.php" aria-expanded="false"><i class="icon-cloud-download menu-icon"></i><span class="nav-text">Backup</span></a></li>
                    <?php endif; ?>
                </ul>
                
                <!-- Organization Branding -->
            </div>
        </div>
        <!--**********************************
            Sidebar end
        ***********************************-->

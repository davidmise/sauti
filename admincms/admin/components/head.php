<?php
/**
 * Admin Head Component for Sauti Yetu Foundation
 * @param string $page_title - Page title (set in calling file)
 * @param string $description - Meta description (optional)
 * @param array $additional_css - Array of additional CSS files (optional)
 * @param array $additional_js - Array of additional JS files (optional)
 */

// Include admin configuration
require_once dirname(__DIR__) . '/config.php';

// Set defaults if variables aren't defined
$page_title = $page_title ?? "Dashboard - " . ADMIN_TITLE;
$meta_description = $description ?? "Admin dashboard for Sauti Yetu Foundation website management";
$additional_css = $additional_css ?? [];
$additional_js = $additional_js ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="description" content="<?php echo htmlspecialchars($meta_description); ?>">
    
    <!-- Theme meta -->
    <meta name="theme-name" content="quixlab" />
    
    <title><?php echo htmlspecialchars($page_title); ?></title>
    
    <!-- Favicon icon (from site_settings if set) -->
    <?php
    $favicon = '';
    try {
        if (function_exists('get_db_connection')) {
            require_once __DIR__ . '/../includes/image-helper.php';
            
            $conn = get_db_connection();
            $res = $conn->query("SELECT setting_value FROM site_settings WHERE setting_key = 'favicon_url' LIMIT 1");
            if ($res) {
                $row = $res->fetch_assoc();
                if ($row && !empty($row['setting_value'])) {
                    $favicon = $row['setting_value'];
                }
            }
            if ($conn) $conn->close();
        }
    } catch (Exception $e) {
        $favicon = '';
    }
    
    if (!empty($favicon)) {
        $imageHelper = new ImageHelper();
        $favicon_href = $imageHelper->getImageUrl($favicon);
    } else {
        $favicon_href = get_admin_image_url('favicon.png');
    }
    ?>
    <link rel="icon" type="image/png" sizes="16x16" href="<?php echo $favicon_href; ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo $favicon_href; ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?php echo $favicon_href; ?>">
    
    <!-- Pignose Calendar -->
    <link href="<?php echo get_admin_plugin_url('pg-calendar', 'css/pignose.calendar.min.css'); ?>" rel="stylesheet">
    
    <!-- Chartist -->
    <link rel="stylesheet" href="<?php echo get_admin_plugin_url('chartist', 'css/chartist.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo get_admin_plugin_url('chartist-plugin-tooltips', 'css/chartist-plugin-tooltip.css'); ?>">
    
    <!-- Custom Stylesheet -->
    <link href="<?php echo get_admin_css_url('style.css'); ?>" rel="stylesheet">
    
    <!-- Admin Custom Styles -->
    <link href="<?php echo get_admin_css_url('admin-custom.css'); ?>" rel="stylesheet">
    
    <!-- Additional CSS files -->
    <?php foreach($additional_css as $css_file): ?>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($css_file); ?>">
    <?php endforeach; ?>

    <!-- Dashboard Color Enhancements -->
    <style>
        /* Gradient Cards */
        .gradient-1 { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .gradient-2 { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .gradient-3 { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .gradient-4 { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
        
        /* Card Border Enhancements */
        .border-left-primary {
            border-left: 4px solid #667eea !important;
        }
        .border-left-success {
            border-left: 4px solid #28a745 !important;
        }
        .border-left-info {
            border-left: 4px solid #17a2b8 !important;
        }
        .border-left-warning {
            border-left: 4px solid #ffc107 !important;
        }
        
        /* Responsive Card Fixes */
        .stat-widget-two {
            min-height: 120px;
            max-height: 150px;
        }
        
        .stat-widget-two .card-body {
            padding: 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .stat-content {
            flex: 1;
        }
        
        .stat-digit {
            font-size: 2rem;
            font-weight: 700;
            margin-top: 0.5rem;
        }
        
        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.8;
            flex-shrink: 0;
            margin-left: 1rem;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .stat-digit {
                font-size: 1.8rem;
            }
            .stat-icon {
                font-size: 2rem;
            }
            .stat-widget-two .card-body {
                padding: 1rem;
            }
        }
        
        @media (max-width: 576px) {
            .stat-widget-two {
                min-height: 100px;
                max-height: 120px;
            }
            
            /* Stack cards vertically on mobile */
            .row .col-xl-3, .row .col-lg-6, .row .col-md-6 {
                margin-bottom: 1rem;
            }
        }
        
        /* Large screen adjustments */
        @media (min-width: 1200px) {
            .stat-widget-two {
                min-height: 130px;
                max-height: 160px;
            }
        }
        
        /* Prevent content from overflowing */
        .stat-content {
            max-width: calc(100% - 4rem);
            overflow: hidden;
        }
        
        .stat-text {
            font-size: 0.9rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        /* Shadow Enhancements */
        .shadow-sm {
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075) !important;
        }
        
        /* Background Gradient for Team Cards */
        .bg-gradient-light {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }
        
        /* Hover Effects */
        .card:hover {
            transform: translateY(-2px);
            transition: all 0.3s ease;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
        }
        
        /* Button Enhancements */
        .btn-lg {
            padding: 0.75rem 1.5rem;
            font-size: 1rem;
            border-radius: 0.5rem;
        }
        
        /* Table Enhancements */
        .table-hover tbody tr:hover {
            background-color: rgba(102, 126, 234, 0.05);
        }
        
        /* Badge Enhancements */
        .badge {
            font-weight: 500;
            letter-spacing: 0.5px;
        }
        
        /* Text Color Enhancements */
        .text-primary { color: #667eea !important; }
        .text-success { color: #28a745 !important; }
        .text-info { color: #17a2b8 !important; }
        .text-warning { color: #ffc107 !important; }
        
        /* Avatar Gradient Backgrounds */
        .avatar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        /* Card Header Enhancements */
        .card-header.bg-light {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%) !important;
            border-bottom: 1px solid rgba(0,0,0,0.1);
        }
        
        /* List Group Enhancements */
        .list-group-flush .list-group-item {
            border-left: 0;
            border-right: 0;
        }
        
        .list-group-flush .list-group-item:hover {
            background-color: rgba(102, 126, 234, 0.05);
            transition: background-color 0.2s ease;
        }
        
        /* Dropdown Menu Enhancements */
        .dropdown-menu {
            border-radius: 0.5rem;
            border: 1px solid rgba(0,0,0,0.1);
        }
        
        .dropdown-item:hover {
            background-color: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }
        
        /* Empty State Enhancements */
        .text-center .fa {
            opacity: 0.6;
        }
        
        /* Preloader Styles */
        #preloader {
            position: fixed;
            left: 0;
            top: 0;
            z-index: 999999;
            width: 100%;
            height: 100%;
            overflow: visible;
            background: #fff;
        }
        
        .sk-three-bounce {
            margin: 40px auto;
            width: 80px;
            text-align: center;
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
        }
        
        .sk-three-bounce .sk-child {
            width: 20px;
            height: 20px;
            background-color: #667eea;
            border-radius: 100%;
            display: inline-block;
            animation: sk-three-bounce 1.4s ease-in-out 0s infinite both;
        }
        
        .sk-three-bounce .sk-bounce1 {
            animation-delay: -0.32s;
        }
        
        .sk-three-bounce .sk-bounce2 {
            animation-delay: -0.16s;
        }
        
        @keyframes sk-three-bounce {
            0%, 80%, 100% { 
                transform: scale(0);
            } 40% { 
                transform: scale(1.0);
            }
        }
    </style>

</head>

<body data-header-position="fixed" data-sidebar-position="fixed" data-layout="vertical">

    <!--*******************
        Preloader start
    ********************-->
    <div id="preloader">
        <div class="sk-three-bounce">
            <div class="sk-child sk-bounce1"></div>
            <div class="sk-child sk-bounce2"></div>
            <div class="sk-child sk-bounce3"></div>
        </div>
    </div>
    <!--*******************
        Preloader end
    ********************-->

    <!--**********************************
        Main wrapper start
    ***********************************-->
    <div id="main-wrapper" class="show">

<?php
/**
 * System Settings Management (PERFORMANCE OPTIMIZED)
 * Sauti Yetu Foundation Admin Panel
 */

// Include authentication
require_once 'auth.php';
require_admin_auth();

// Check permissions
if (!has_permission('settings.view')) { 
    require_permission('settings.view'); 
}

// Set page variables
$page_title = "System Settings - Sauti Yetu Foundation Admin";
$description = "Manage system settings and configuration";

// Additional CSS and JS files needed for this page
$additional_css = ['https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs4.min.css',
    'https://cdnjs.cloudflare.com/ajax/libs/bootstrap-colorpicker/3.4.0/css/bootstrap-colorpicker.min.css',
    'assets/css/emergency-fix.css'];

$additional_js = [
    'https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs4.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/bootstrap-colorpicker/3.4.0/js/bootstrap-colorpicker.min.js'
];

// Include database config
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

$message = '';
$error = '';

// Handle AJAX requests for resource monitoring (REDIRECT TO API)
if (isset($_GET['action']) && $_GET['action'] === 'get_resources') {
    header('Location: api/server-resources.php');
    exit;
}

// Get database connection
$conn = get_db_connection();

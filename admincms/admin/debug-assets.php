<?php
/**
 * Debug Asset Loading - Test Page
 * To check if JavaScript and CSS assets are loading properly
 */

// Include authentication
require_once 'auth.php';
require_once 'config.php';

if (!is_admin_authenticated()) {
    header('Location: login.php');
    exit;
}

$page_title = "Debug Asset Loading - " . ADMIN_TITLE;
$additional_css = [
    get_admin_plugin_url('datatables.net-bs4', 'css/dataTables.bootstrap4.min.css'),
    get_admin_plugin_url('lightbox2', 'css/lightbox.min.css'),
    'assets/css/emergency-fix.css'
];
$additional_js = [
    get_admin_plugin_url('datatables', 'js/jquery.dataTables.min.js'),
    get_admin_plugin_url('datatables.net-bs4', 'js/dataTables.bootstrap4.min.js'),
    get_admin_plugin_url('lightbox2', 'js/lightbox.min.js')
];
?>

<?php include 'components/head.php'; ?>
<?php include 'components/header.php'; ?>
<?php include 'components/sidebar.php'; ?>

<!--**********************************
    Content body start
***********************************-->
<div class="content-body">
    <div class="container-fluid mt-3">
        <!-- Page Header -->
        <div class="row page-titles mx-0">
            <div class="col p-md-0">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                    <li class="breadcrumb-item active">Debug Asset Loading</li>
                </ol>
            </div>
        </div>

        <!-- Debug Information -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Asset Loading Debug</h4>
                        
                        <div class="alert alert-info">
                            <strong>Testing JavaScript and CSS Asset Loading</strong>
                            <p>This page will help identify if assets are loading correctly.</p>
                        </div>

                        <!-- jQuery Test -->
                        <div class="mb-4">
                            <h5>jQuery Test</h5>
                            <button type="button" class="btn btn-primary" id="jqueryTest">Test jQuery</button>
                            <div id="jqueryResult" class="mt-2"></div>
                        </div>

                        <!-- DataTables Test -->
                        <div class="mb-4">
                            <h5>DataTables Test</h5>
                            <table id="testTable" class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Value</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>Test Item 1</td>
                                        <td>100</td>
                                        <td>Active</td>
                                    </tr>
                                    <tr>
                                        <td>Test Item 2</td>
                                        <td>200</td>
                                        <td>Inactive</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- View Toggle Test (Gallery Style) -->
                        <div class="mb-4">
                            <h5>View Toggle Test (Gallery Style)</h5>
                            <div class="mb-3">
                                <div class="btn-group" role="group">
                                    <button type="button" class="btn btn-outline-primary active" id="tableView">
                                        <i class="fa fa-list"></i> Table View
                                    </button>
                                    <button type="button" class="btn btn-outline-primary" id="gridView">
                                        <i class="fa fa-th"></i> Grid View
                                    </button>
                                </div>
                            </div>

                            <!-- Table View Content -->
                            <div id="tableViewContent">
                                <div class="alert alert-success">
                                    <i class="fa fa-list"></i> Table View is Active
                                </div>
                            </div>

                            <!-- Grid View Content -->
                            <div id="gridViewContent" style="display: none;">
                                <div class="alert alert-warning">
                                    <i class="fa fa-th"></i> Grid View is Active
                                </div>
                            </div>
                        </div>

                        <!-- Lightbox Test -->
                        <div class="mb-4">
                            <h5>Lightbox Test</h5>
                            <a href="assets/images/favicon.png" data-lightbox="test" data-title="Test Image">
                                <img src="assets/images/favicon.png" alt="Test" style="width: 50px; height: 50px;">
                                Click to test lightbox
                            </a>
                        </div>

                        <!-- Console Information -->
                        <div>
                            <h5>Console Information</h5>
                            <div id="consoleInfo" class="alert alert-secondary">
                                <p><strong>Check browser console (F12) for errors.</strong></p>
                                <ul>
                                    <li>jQuery version: <span id="jqueryVersion"></span></li>
                                    <li>DataTables available: <span id="datatablesAvailable"></span></li>
                                    <li>Lightbox available: <span id="lightboxAvailable"></span></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!--**********************************
    Content body end
***********************************-->

<script>
$(document).ready(function() {
    console.log('Document ready fired');
    
    // Test jQuery
    $('#jqueryVersion').text(typeof $ !== 'undefined' ? $.fn.jquery : 'Not loaded');
    
    // Test DataTables
    $('#datatablesAvailable').text(typeof $.fn.dataTable !== 'undefined' ? 'Yes' : 'No');
    
    // Test Lightbox
    $('#lightboxAvailable').text(typeof lightbox !== 'undefined' ? 'Yes' : 'No');
    
    // jQuery Test Button
    $('#jqueryTest').click(function() {
        $('#jqueryResult').html('<div class="alert alert-success">jQuery is working! Version: ' + $.fn.jquery + '</div>');
    });
    
    // Initialize DataTable
    try {
        $('#testTable').DataTable({
            "pageLength": 5,
            "searching": false,
            "info": false
        });
        console.log('DataTable initialized successfully');
    } catch(e) {
        console.error('DataTable initialization failed:', e);
    }
    
    // View toggle functionality (same as gallery)
    $('#tableView').click(function() {
        console.log('Table view clicked');
        $(this).addClass('active');
        $('#gridView').removeClass('active');
        $('#tableViewContent').show();
        $('#gridViewContent').hide();
    });
    
    $('#gridView').click(function() {
        console.log('Grid view clicked');
        $(this).addClass('active');
        $('#tableView').removeClass('active');
        $('#tableViewContent').hide();
        $('#gridViewContent').show();
    });
    
    // Initialize lightbox if available
    if (typeof lightbox !== 'undefined') {
        lightbox.option({
            'resizeDuration': 200,
            'wrapAround': true
        });
        console.log('Lightbox initialized');
    } else {
        console.warn('Lightbox not available');
    }
});

// Test without document ready
console.log('Script loaded - jQuery available:', typeof $ !== 'undefined');
</script>

<?php include 'components/footer.php'; ?>

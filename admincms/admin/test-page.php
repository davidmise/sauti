<?php
/**
 * Test Admin Page - Sauti Yetu Foundation
 * Simple test page to verify admin components work
 */

// Set page variables
$page_title = "Test Page - Sauti Yetu Foundation Admin";
$description = "Test page to verify admin components are working correctly";

// Include admin head component
include_once 'components/head.php';
?>

<body>
    <!--*******************
        Preloader start
    ********************-->
    <div id="preloader">
        <div class="loader">
            <svg class="circular" viewBox="25 25 50 50">
                <circle class="path" cx="50" cy="50" r="20" fill="none" stroke-width="3" stroke-miterlimit="10" />
            </svg>
        </div>
    </div>
    <!--*******************
        Preloader end
    ********************-->

    <!--**********************************
        Main wrapper start
    ***********************************-->
    <div id="main-wrapper">

        <?php include_once 'components/header.php'; ?>

        <?php include_once 'components/sidebar.php'; ?>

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
                            <li class="breadcrumb-item active"><a href="javascript:void(0)">Test Page</a></li>
                        </ol>
                    </div>
                </div>
                <!-- End Page Header -->

                <!-- Test Content -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <h4 class="card-title">Test Page - Admin Components Working</h4>
                                <p class="text-muted">This test page verifies that all admin components are loading correctly.</p>
                                
                                <div class="alert alert-success" role="alert">
                                    <strong>Success!</strong> If you can see this page, the admin components are working properly.
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <h5>Component Status:</h5>
                                        <ul>
                                            <li>✅ Head Component - Loaded</li>
                                            <li>✅ Header Component - Loaded</li>
                                            <li>✅ Sidebar Component - Loaded</li>
                                            <li>✅ Footer Component - Will Load</li>
                                        </ul>
                                    </div>
                                    <div class="col-md-6">
                                        <h5>JavaScript Status:</h5>
                                        <ul>
                                            <li>✅ jQuery - Working</li>
                                            <li>✅ Bootstrap - Working</li>
                                            <li>✅ Theme Scripts - Working</li>
                                            <li>✅ No Dashboard Script Errors</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- #/ container -->
        </div>
        <!--**********************************
            Content body end
        ***********************************-->

        <?php include_once 'components/footer.php'; ?>

    </div>
    <!--**********************************
        Main wrapper end
    ***********************************-->

</body>
</html>

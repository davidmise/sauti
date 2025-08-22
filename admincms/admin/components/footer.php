        <!--**********************************
            Footer start
        ***********************************-->
        <div class="footer">
            <div class="copyright">
                <p>Copyright &copy; <?php echo date('Y'); ?> Designed &amp; Developed by <a href="https://pamojainc.co.tz/">Pamoja INC</a></p>
            </div>
        </div>
        <!--**********************************
            Footer end
        ***********************************-->
    </div>
    <!--**********************************
        Main wrapper end
    ***********************************-->

    <!--**********************************
        Scripts
    ***********************************-->
    <script src="<?php echo get_admin_plugin_url('common', 'common.min.js'); ?>"></script>
    <script src="<?php echo get_admin_js_url('custom.min.js'); ?>"></script>
    <script src="<?php echo get_admin_js_url('settings.js'); ?>"></script>
    <script src="<?php echo get_admin_js_url('gleek.js'); ?>"></script>
    <script src="<?php echo get_admin_js_url('styleSwitcher.js'); ?>"></script>

    <!-- Chartjs -->
    <script src="<?php echo get_admin_plugin_url('chart.js', 'Chart.bundle.min.js'); ?>"></script>
    
    <!-- Circle progress -->
    <script src="<?php echo get_admin_plugin_url('circle-progress', 'circle-progress.min.js'); ?>"></script>
    
    <!-- Load dashboard-specific scripts only on dashboard pages -->
    <?php if(isset($load_dashboard_scripts) && $load_dashboard_scripts): ?>
    <!-- Datamap -->
    <!-- Use correct D3 path (plugins/d3/d3.min.js) -->
    <script src="<?php echo get_admin_plugin_url('d3', 'd3.min.js'); ?>"></script>
    <script src="<?php echo get_admin_plugin_url('topojson', 'topojson.min.js'); ?>"></script>
    <script src="<?php echo get_admin_plugin_url('datamaps', 'datamaps.world.min.js'); ?>"></script>
    
    <!-- Morrisjs -->
    <script src="<?php echo get_admin_plugin_url('raphael', 'raphael.min.js'); ?>"></script>
    <script src="<?php echo get_admin_plugin_url('morris', 'morris.min.js'); ?>"></script>
    
    <!-- Pignose Calendar -->
    <script src="<?php echo get_admin_plugin_url('moment', 'moment.min.js'); ?>"></script>
    <script src="<?php echo get_admin_plugin_url('pg-calendar', 'js/pignose.calendar.min.js'); ?>"></script>
    
    <!-- ChartistJS -->
    <script src="<?php echo get_admin_plugin_url('chartist', 'js/chartist.min.js'); ?>"></script>
    <script src="<?php echo get_admin_plugin_url('chartist-plugin-tooltips', 'js/chartist-plugin-tooltip.min.js'); ?>"></script>

    <!-- Dashboard Scripts -->
    <script src="<?php echo get_admin_js_url('dashboard/dashboard-safe.js'); ?>"></script>
    <?php endif; ?>
    
    <!-- Additional JavaScript files -->
    <?php if(isset($additional_js) && is_array($additional_js)): ?>
        <?php foreach($additional_js as $js_file): ?>
        <script src="<?php echo htmlspecialchars($js_file); ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- Fix for removed preloader and ensure main wrapper is visible -->
    <script>
    $(document).ready(function() {
        // Debug information
        console.log('Admin assets loaded:');
        console.log('- jQuery:', typeof $ !== 'undefined' ? $.fn.jquery : 'Not loaded');
        console.log('- DataTables:', typeof $.fn.dataTable !== 'undefined' ? 'Available' : 'Not available');
        console.log('- Main wrapper visible:', $('#main-wrapper').is(':visible'));
    });
    </script>

</body>
</html>

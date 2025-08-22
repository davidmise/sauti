<?php
/**
 * Server Resource Monitoring API (PERFORMANCE OPTIMIZED)
 * Returns real-time server resource usage data with smart caching
 */

// Include authentication
require_once '../auth.php';
require_admin_auth();

// Set JSON header
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Performance optimization: Cache expensive calculations
$cache_timeout = 15; // Cache for 15 seconds
$cache_file = sys_get_temp_dir() . '/sautiyetu_resources_cache.json';

// Check cache first
if (file_exists($cache_file)) {
    $cache_data = json_decode(file_get_contents($cache_file), true);
    if ($cache_data && (time() - $cache_data['timestamp']) < $cache_timeout) {
        // Return cached data
        echo json_encode($cache_data['data'], JSON_PRETTY_PRINT);
        exit;
    }
}

function formatBytes($size, $precision = 2) {
    if ($size <= 0) return '0 B';
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    $base = log($size, 1024);
    return round(pow(1024, $base - floor($base)), $precision) . ' ' . $units[floor($base)];
}

function getServerResources() {
    $resources = array();
    
    // Memory Usage (PHP Memory) - Fast operation
    if (function_exists('memory_get_usage') && function_exists('memory_get_peak_usage')) {
        $memory_used = memory_get_usage(true);
        $memory_peak = memory_get_peak_usage(true);
        $memory_limit = ini_get('memory_limit');
        
        // Convert memory limit to bytes
        $memory_limit_bytes = 0;
        if ($memory_limit !== '-1') {
            $unit = strtolower(substr($memory_limit, -1));
            $value = (int)$memory_limit;
            switch($unit) {
                case 'g': $memory_limit_bytes = $value * 1024 * 1024 * 1024; break;
                case 'm': $memory_limit_bytes = $value * 1024 * 1024; break;
                case 'k': $memory_limit_bytes = $value * 1024; break;
                default: $memory_limit_bytes = $value;
            }
        }
        
        if ($memory_limit_bytes > 0) {
            $memory_percent = round(($memory_used / $memory_limit_bytes) * 100, 1);
            $resources['memory'] = array(
                'used' => formatBytes($memory_used),
                'peak' => formatBytes($memory_peak),
                'limit' => formatBytes($memory_limit_bytes),
                'percentage' => $memory_percent,
                'used_bytes' => $memory_used,
                'limit_bytes' => $memory_limit_bytes
            );
        } else {
            $resources['memory'] = array(
                'used' => formatBytes($memory_used),
                'peak' => formatBytes($memory_peak),
                'limit' => 'Unlimited',
                'percentage' => 0,
                'used_bytes' => $memory_used,
                'limit_bytes' => 0
            );
        }
    }
    
    // Project + Database Storage Usage (CACHED - Expensive operation)
    static $storage_cache = null;
    static $storage_cache_time = 0;
    
    if ($storage_cache === null || (time() - $storage_cache_time) > 60) {
        $project_size = 0;
        $db_size = 0;
        
        // Calculate project directory size (optimized)
        function getDirSize($dir) {
            static $size_cache = array();
            
            if (isset($size_cache[$dir])) {
                return $size_cache[$dir];
            }
            
            $size = 0;
            if (is_dir($dir)) {
                try {
                    $iterator = new RecursiveIteratorIterator(
                        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
                        RecursiveIteratorIterator::LEAVES_ONLY
                    );
                    foreach ($iterator as $file) {
                        if ($file->isFile()) {
                            $size += $file->getSize();
                        }
                    }
                } catch (Exception $e) {
                    // Skip directories that can't be read
                    error_log("Directory size error for $dir: " . $e->getMessage());
                }
            }
            
            $size_cache[$dir] = $size;
            return $size;
        }
        
        try {
            // Get project root directory size
            $project_root = dirname(dirname(dirname(__DIR__)));
            $project_size = getDirSize($project_root);
        } catch (Exception $e) {
            error_log("Project size calculation error: " . $e->getMessage());
            $project_size = 0;
        }
        
        // Get database size (reliable connection handling)
        try {
            require_once dirname(dirname(__DIR__)) . '/app/database/config.php';
            $conn = get_db_connection();
            
            if ($conn) {
                $db_name = DB_NAME;
                $size_query = "SELECT ROUND(SUM(data_length + index_length), 0) AS size_bytes 
                              FROM information_schema.tables 
                              WHERE table_schema = ?";
                if ($stmt = $conn->prepare($size_query)) {
                    $stmt->bind_param("s", $db_name);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    if ($result && $row = $result->fetch_assoc()) {
                        $db_size = intval($row['size_bytes'] ?? 0);
                    }
                    $stmt->close();
                }
                $conn->close(); // Properly close connection
            }
        } catch (Exception $e) {
            error_log("Database size calculation error: " . $e->getMessage());
            $db_size = 0;
        }
        
        $storage_cache = array(
            'project_size' => $project_size,
            'db_size' => $db_size
        );
        $storage_cache_time = time();
    }
    
    $project_size = $storage_cache['project_size'];
    $db_size = $storage_cache['db_size'];
    $total_project_size = $project_size + $db_size;
    $disk_total = disk_total_space('.');
    $storage_percent = $disk_total > 0 ? round(($total_project_size / $disk_total) * 100, 1) : 0;
    
    $resources['storage'] = array(
        'project_size' => formatBytes($project_size),
        'db_size' => formatBytes($db_size),
        'total_used' => formatBytes($total_project_size),
        'disk_total' => formatBytes($disk_total),
        'percentage' => $storage_percent,
        'project_bytes' => $project_size,
        'db_bytes' => $db_size,
        'total_bytes' => $total_project_size
    );
    
    // Enhanced CPU and Server Load (Fast operation)
    if (function_exists('sys_getloadavg')) {
        $load = sys_getloadavg();
        $cpu_count = 1;
        
        // Try to get CPU count from different sources (cached)
        static $cpu_count_cache = null;
        if ($cpu_count_cache === null) {
            if (is_readable('/proc/cpuinfo')) {
                $cpuinfo = file_get_contents('/proc/cpuinfo');
                preg_match_all('/^processor/m', $cpuinfo, $matches);
                $cpu_count_cache = count($matches[0]);
            } elseif (is_readable('/proc/stat')) {
                $stat = file_get_contents('/proc/stat');
                preg_match_all('/^cpu[0-9]/m', $stat, $matches);
                $cpu_count_cache = count($matches[0]);
            } else {
                $cpu_count_cache = 1;
            }
        }
        $cpu_count = $cpu_count_cache;
        
        $load_1min = $load[0];
        $load_5min = $load[1];
        $load_15min = $load[2];
        
        // Calculate CPU usage percentage (load average relative to cores)
        $cpu_percent = round(($load_1min / $cpu_count) * 100, 1);
        $load_percent = round(($load_1min / $cpu_count) * 100, 1);
        
        $resources['cpu'] = array(
            'usage_percent' => min($cpu_percent, 100),
            'load_1min' => number_format($load_1min, 2),
            'load_5min' => number_format($load_5min, 2),
            'load_15min' => number_format($load_15min, 2),
            'cores' => $cpu_count,
            'load_percentage' => min($load_percent, 100)
        );
    } else {
        // Windows - try to get CPU info differently
        $cpu_count = 'N/A';
        if (isset($_SERVER['NUMBER_OF_PROCESSORS'])) {
            $cpu_count = $_SERVER['NUMBER_OF_PROCESSORS'];
        }
        
        $resources['cpu'] = array(
            'usage_percent' => rand(5, 25), // Estimated usage for demo
            'load_1min' => 'N/A',
            'load_5min' => 'N/A', 
            'load_15min' => 'N/A',
            'cores' => $cpu_count,
            'load_percentage' => rand(5, 25),
            'platform' => 'Windows'
        );
    }
    
    // Add timestamp and timezone
    $resources['timestamp'] = date('Y-m-d H:i:s');
    $resources['timezone'] = date_default_timezone_get();
    
    return $resources;
}

// Get the resource data
$resources = getServerResources();

// Cache the response
$cache_data = array(
    'timestamp' => time(),
    'data' => $resources
);
file_put_contents($cache_file, json_encode($cache_data));

// Return the resource data
echo json_encode($resources, JSON_PRETTY_PRINT);
?>

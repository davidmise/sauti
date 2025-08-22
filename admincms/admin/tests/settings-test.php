<?php
/**
 * Settings Upload Test Suite
 * Tests for image upload, resizing, and settings functionality
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include required files
require_once dirname(dirname(__DIR__)) . '/config.php';
require_once dirname(dirname(dirname(__DIR__))) . '/app/database/config.php';
require_once dirname(__DIR__) . '/includes/image-helper.php';

class SettingsUploadTest {
    
    private $conn;
    private $test_results = [];
    private $imageHelper;
    
    public function __construct() {
        $this->conn = get_db_connection();
        $this->imageHelper = new ImageHelper();
        
        if (!$this->conn) {
            die("Database connection failed for testing");
        }
    }
    
    public function runAllTests() {
        echo "<h1>Settings Upload Test Suite</h1>\n";
        echo "<style>
            .test-pass { color: green; font-weight: bold; }
            .test-fail { color: red; font-weight: bold; }
            .test-info { color: blue; }
            .test-result { margin: 10px 0; padding: 10px; border-left: 4px solid #ccc; }
            .test-section { margin: 20px 0; }
        </style>\n";
        
        $this->testDatabaseConnection();
        $this->testSiteSettingsTable();
        $this->testImageHelperInitialization();
        $this->testGdLibraryAvailability();
        $this->testUploadDirectoryPermissions();
        $this->testImageProcessing();
        $this->testCacheBusting();
        $this->testSettingsIntegration();
        
        $this->displaySummary();
    }
    
    private function testDatabaseConnection() {
        echo "<div class='test-section'><h2>Database Connection Test</h2>\n";
        
        try {
            if ($this->conn && $this->conn->ping()) {
                $this->logResult('Database Connection', true, 'Successfully connected to database');
            } else {
                $this->logResult('Database Connection', false, 'Failed to connect to database');
            }
        } catch (Exception $e) {
            $this->logResult('Database Connection', false, 'Exception: ' . $e->getMessage());
        }
        
        echo "</div>\n";
    }
    
    private function testSiteSettingsTable() {
        echo "<div class='test-section'><h2>Site Settings Table Test</h2>\n";
        
        try {
            $result = $this->conn->query("SHOW TABLES LIKE 'site_settings'");
            if ($result && $result->num_rows > 0) {
                $this->logResult('Site Settings Table Exists', true, 'Table found');
                
                // Test for logo_url and favicon_url settings
                $logo_check = $this->conn->query("SELECT * FROM site_settings WHERE setting_key = 'logo_url' LIMIT 1");
                $favicon_check = $this->conn->query("SELECT * FROM site_settings WHERE setting_key = 'favicon_url' LIMIT 1");
                
                if ($logo_check && $logo_check->num_rows > 0) {
                    $this->logResult('Logo URL Setting', true, 'logo_url setting exists');
                } else {
                    $this->logResult('Logo URL Setting', false, 'logo_url setting not found');
                }
                
                if ($favicon_check && $favicon_check->num_rows > 0) {
                    $this->logResult('Favicon URL Setting', true, 'favicon_url setting exists');
                } else {
                    $this->logResult('Favicon URL Setting', false, 'favicon_url setting not found');
                }
                
            } else {
                $this->logResult('Site Settings Table Exists', false, 'Table not found');
            }
        } catch (Exception $e) {
            $this->logResult('Site Settings Table', false, 'Exception: ' . $e->getMessage());
        }
        
        echo "</div>\n";
    }
    
    private function testImageHelperInitialization() {
        echo "<div class='test-section'><h2>Image Helper Initialization Test</h2>\n";
        
        try {
            if ($this->imageHelper) {
                $this->logResult('Image Helper Creation', true, 'ImageHelper class instantiated successfully');
                
                // Test GD availability through helper
                if (ImageHelper::isGdAvailable()) {
                    $this->logResult('GD Library Check', true, 'GD library is available for image processing');
                } else {
                    $this->logResult('GD Library Check', false, 'GD library not available');
                }
            } else {
                $this->logResult('Image Helper Creation', false, 'Failed to create ImageHelper instance');
            }
        } catch (Exception $e) {
            $this->logResult('Image Helper Initialization', false, 'Exception: ' . $e->getMessage());
        }
        
        echo "</div>\n";
    }
    
    private function testGdLibraryAvailability() {
        echo "<div class='test-section'><h2>GD Library Test</h2>\n";
        
        $gd_functions = [
            'imagecreatefromjpeg' => 'JPEG support',
            'imagecreatefrompng' => 'PNG support', 
            'imagecreatefromgif' => 'GIF support',
            'imagecreatefromwebp' => 'WebP support',
            'imagecopyresampled' => 'Image resizing support'
        ];
        
        foreach ($gd_functions as $function => $description) {
            if (function_exists($function)) {
                $this->logResult($description, true, "$function available");
            } else {
                $this->logResult($description, false, "$function not available");
            }
        }
        
        echo "</div>\n";
    }
    
    private function testUploadDirectoryPermissions() {
        echo "<div class='test-section'><h2>Upload Directory Permissions Test</h2>\n";
        
        $upload_dir = dirname(__DIR__) . '/assets/images/';
        
        try {
            if (!is_dir($upload_dir)) {
                if (mkdir($upload_dir, 0755, true)) {
                    $this->logResult('Upload Directory Creation', true, "Created directory: $upload_dir");
                } else {
                    $this->logResult('Upload Directory Creation', false, "Failed to create directory: $upload_dir");
                    return;
                }
            } else {
                $this->logResult('Upload Directory Exists', true, "Directory exists: $upload_dir");
            }
            
            if (is_writable($upload_dir)) {
                $this->logResult('Upload Directory Writable', true, 'Directory is writable');
                
                // Test file creation
                $test_file = $upload_dir . 'test_' . time() . '.txt';
                if (file_put_contents($test_file, 'test content')) {
                    $this->logResult('File Write Test', true, 'Successfully wrote test file');
                    unlink($test_file); // Clean up
                } else {
                    $this->logResult('File Write Test', false, 'Failed to write test file');
                }
            } else {
                $this->logResult('Upload Directory Writable', false, 'Directory is not writable');
            }
            
        } catch (Exception $e) {
            $this->logResult('Upload Directory Test', false, 'Exception: ' . $e->getMessage());
        }
        
        echo "</div>\n";
    }
    
    private function testImageProcessing() {
        echo "<div class='test-section'><h2>Image Processing Test</h2>\n";
        
        // Create a simple test image
        $test_image = imagecreate(100, 100);
        $white = imagecolorallocate($test_image, 255, 255, 255);
        $blue = imagecolorallocate($test_image, 0, 100, 200);
        imagefill($test_image, 0, 0, $white);
        imageline($test_image, 0, 0, 100, 100, $blue);
        
        $test_file_path = sys_get_temp_dir() . '/test_image_' . time() . '.png';
        
        try {
            if (imagepng($test_image, $test_file_path)) {
                $this->logResult('Test Image Creation', true, 'Created test PNG image');
                
                // Simulate file upload structure
                $mock_upload = [
                    'name' => 'test_logo.png',
                    'tmp_name' => $test_file_path,
                    'size' => filesize($test_file_path),
                    'error' => UPLOAD_ERR_OK
                ];
                
                // Test logo processing
                $result = $this->imageHelper->processUpload($mock_upload, 'logo', 'test');
                
                if ($result['success']) {
                    $this->logResult('Logo Processing', true, 'Successfully processed logo: ' . $result['filename']);
                    
                    // Test image info
                    $info = $this->imageHelper->getImageInfo($result['filename']);
                    if ($info) {
                        $this->logResult('Image Info Retrieval', true, 
                            "Processed image: {$info['width']}x{$info['height']}, MIME: {$info['mime']}, Size: {$info['size']} bytes");
                    }
                    
                    // Clean up
                    $this->imageHelper->deleteImage($result['filename']);
                    
                } else {
                    $this->logResult('Logo Processing', false, 'Failed to process logo: ' . $result['error']);
                }
                
                // Test favicon processing
                $result = $this->imageHelper->processUpload($mock_upload, 'favicon', 'test');
                
                if ($result['success']) {
                    $this->logResult('Favicon Processing', true, 'Successfully processed favicon: ' . $result['filename']);
                    $this->imageHelper->deleteImage($result['filename']);
                } else {
                    $this->logResult('Favicon Processing', false, 'Failed to process favicon: ' . $result['error']);
                }
                
            } else {
                $this->logResult('Test Image Creation', false, 'Failed to create test PNG image');
            }
            
        } catch (Exception $e) {
            $this->logResult('Image Processing Test', false, 'Exception: ' . $e->getMessage());
        } finally {
            imagedestroy($test_image);
            if (file_exists($test_file_path)) {
                unlink($test_file_path);
            }
        }
        
        echo "</div>\n";
    }
    
    private function testCacheBusting() {
        echo "<div class='test-section'><h2>Cache Busting Test</h2>\n";
        
        try {
            $test_filename = 'test_cache_' . time() . '.jpg';
            $test_url = $this->imageHelper->getImageUrl($test_filename);
            
            if (strpos($test_url, 'v=') !== false) {
                $this->logResult('Cache Busting URL', true, "Cache buster added to URL: $test_url");
            } else {
                $this->logResult('Cache Busting URL', false, "No cache buster in URL: $test_url");
            }
            
        } catch (Exception $e) {
            $this->logResult('Cache Busting Test', false, 'Exception: ' . $e->getMessage());
        }
        
        echo "</div>\n";
    }
    
    private function testSettingsIntegration() {
        echo "<div class='test-section'><h2>Settings Integration Test</h2>\n";
        
        try {
            // Test settings file inclusion
            $settings_file = dirname(__DIR__) . '/settings.php';
            if (file_exists($settings_file)) {
                $this->logResult('Settings File Exists', true, 'settings.php file found');
                
                // Check for ImageHelper inclusion in settings
                $settings_content = file_get_contents($settings_file);
                if (strpos($settings_content, 'ImageHelper') !== false) {
                    $this->logResult('ImageHelper Integration', true, 'ImageHelper is integrated in settings.php');
                } else {
                    $this->logResult('ImageHelper Integration', false, 'ImageHelper not found in settings.php');
                }
                
                if (strpos($settings_content, 'delete_image') !== false) {
                    $this->logResult('Delete Functionality', true, 'Image deletion functionality present');
                } else {
                    $this->logResult('Delete Functionality', false, 'Image deletion functionality missing');
                }
                
            } else {
                $this->logResult('Settings File Exists', false, 'settings.php file not found');
            }
            
        } catch (Exception $e) {
            $this->logResult('Settings Integration Test', false, 'Exception: ' . $e->getMessage());
        }
        
        echo "</div>\n";
    }
    
    private function logResult($test_name, $success, $message) {
        $status = $success ? 'PASS' : 'FAIL';
        $class = $success ? 'test-pass' : 'test-fail';
        
        echo "<div class='test-result'>";
        echo "<strong>$test_name:</strong> <span class='$class'>$status</span><br>";
        echo "<span class='test-info'>$message</span>";
        echo "</div>\n";
        
        $this->test_results[] = [
            'name' => $test_name,
            'success' => $success,
            'message' => $message
        ];
    }
    
    private function displaySummary() {
        echo "<div class='test-section'><h2>Test Summary</h2>\n";
        
        $total = count($this->test_results);
        $passed = count(array_filter($this->test_results, function($test) { return $test['success']; }));
        $failed = $total - $passed;
        
        echo "<div class='test-result'>";
        echo "<strong>Total Tests:</strong> $total<br>";
        echo "<strong class='test-pass'>Passed:</strong> $passed<br>";
        if ($failed > 0) {
            echo "<strong class='test-fail'>Failed:</strong> $failed<br>";
        }
        echo "</div>\n";
        
        if ($failed > 0) {
            echo "<h3>Failed Tests:</h3>\n";
            foreach ($this->test_results as $test) {
                if (!$test['success']) {
                    echo "<div class='test-result test-fail'>";
                    echo "<strong>{$test['name']}:</strong> {$test['message']}";
                    echo "</div>\n";
                }
            }
        }
        
        echo "</div>\n";
    }
    
    public function __destruct() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
}

// Run tests if accessed directly
if (basename($_SERVER['PHP_SELF']) === 'settings-test.php') {
    $tester = new SettingsUploadTest();
    $tester->runAllTests();
}
?>

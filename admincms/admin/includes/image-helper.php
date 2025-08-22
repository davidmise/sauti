<?php
/**
 * Image Management Helper for Sauti Yetu Foundation Admin
 * Handles image upload, resizing, optimization, and cache-busting
 */

class ImageHelper {
    
    private $upload_dir;
    private $max_size = 3 * 1024 * 1024; // 3MB
    private $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    
    // Standard dimensions for different image types
    private $dimensions = [
        'logo' => ['width' => 200, 'height' => 80, 'quality' => 90],
        'favicon' => ['width' => 32, 'height' => 32, 'quality' => 95],
        'default' => ['width' => 300, 'height' => 300, 'quality' => 85]
    ];
    
    public function __construct($upload_directory = null) {
        $this->upload_dir = $upload_directory ?: dirname(__DIR__) . '/assets/images/';
        if (!is_dir($this->upload_dir)) {
            @mkdir($this->upload_dir, 0755, true);
        }
    }
    
    /**
     * Process and save uploaded image with resizing
     */
    public function processUpload($file_info, $type = 'default', $prefix = '') {
        $result = ['success' => false, 'filename' => '', 'error' => ''];
        
        try {
            // Validate upload
            if (!isset($file_info['tmp_name']) || empty($file_info['tmp_name'])) {
                throw new Exception('No file uploaded');
            }
            
            if ($file_info['error'] !== UPLOAD_ERR_OK) {
                throw new Exception('Upload error: ' . $this->getUploadErrorMessage($file_info['error']));
            }
            
            // Check file size
            if ($file_info['size'] > $this->max_size) {
                throw new Exception('File size exceeds 3MB limit');
            }
            
            // Validate file type
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file_info['tmp_name']);
            finfo_close($finfo);
            
            if (!in_array($mime, $this->allowed_types)) {
                throw new Exception('Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed');
            }
            
            // Generate unique filename
            $ext = $this->getExtensionFromMime($mime);
            $base_name = $prefix ? $prefix . '_' : '';
            $base_name .= preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($file_info['name'], PATHINFO_FILENAME));
            $filename = $base_name . '_' . time() . '.' . $ext;
            $target_path = $this->upload_dir . $filename;
            
            // Process and resize image
            if ($this->resizeImage($file_info['tmp_name'], $target_path, $type, $mime)) {
                $result['success'] = true;
                $result['filename'] = $filename;
                
                // Update cache-busting timestamp
                $this->updateCacheBuster($filename);
            } else {
                throw new Exception('Failed to process image');
            }
            
        } catch (Exception $e) {
            $result['error'] = $e->getMessage();
        }
        
        return $result;
    }
    
    /**
     * Resize image using GD library
     */
    private function resizeImage($source_path, $target_path, $type, $mime) {
        $dimensions = $this->dimensions[$type] ?? $this->dimensions['default'];
        
        // Create image resource from source
        switch ($mime) {
            case 'image/jpeg':
                $source = imagecreatefromjpeg($source_path);
                break;
            case 'image/png':
                $source = imagecreatefrompng($source_path);
                break;
            case 'image/gif':
                $source = imagecreatefromgif($source_path);
                break;
            case 'image/webp':
                if (function_exists('imagecreatefromwebp')) {
                    $source = imagecreatefromwebp($source_path);
                } else {
                    return false;
                }
                break;
            default:
                return false;
        }
        
        if (!$source) return false;
        
        // Get original dimensions
        $orig_width = imagesx($source);
        $orig_height = imagesy($source);
        
        // Calculate new dimensions maintaining aspect ratio
        $target_width = $dimensions['width'];
        $target_height = $dimensions['height'];
        
        // For logos, maintain aspect ratio and fit within bounds
        if ($type === 'logo') {
            $ratio = min($target_width / $orig_width, $target_height / $orig_height);
            $new_width = (int)($orig_width * $ratio);
            $new_height = (int)($orig_height * $ratio);
        } else {
            // For favicons and others, use exact dimensions
            $new_width = $target_width;
            $new_height = $target_height;
        }
        
        // Create new image
        $target = imagecreatetruecolor($new_width, $new_height);
        
        // Preserve transparency for PNG and GIF
        if ($mime === 'image/png' || $mime === 'image/gif') {
            imagealphablending($target, false);
            imagesavealpha($target, true);
            $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
            imagefill($target, 0, 0, $transparent);
        }
        
        // Resize image
        imagecopyresampled($target, $source, 0, 0, 0, 0, $new_width, $new_height, $orig_width, $orig_height);
        
        // Save image
        $quality = $dimensions['quality'];
        switch ($mime) {
            case 'image/jpeg':
                $result = imagejpeg($target, $target_path, $quality);
                break;
            case 'image/png':
                // PNG quality is 0-9, convert from 0-100
                $png_quality = 9 - round(($quality / 100) * 9);
                $result = imagepng($target, $target_path, $png_quality);
                break;
            case 'image/gif':
                $result = imagegif($target, $target_path);
                break;
            case 'image/webp':
                if (function_exists('imagewebp')) {
                    $result = imagewebp($target, $target_path, $quality);
                } else {
                    $result = false;
                }
                break;
            default:
                $result = false;
        }
        
        // Cleanup
        imagedestroy($source);
        imagedestroy($target);
        
        return $result;
    }
    
    /**
     * Delete an uploaded image file
     */
    public function deleteImage($filename) {
        if (empty($filename)) return true;
        
        $file_path = $this->upload_dir . $filename;
        if (file_exists($file_path)) {
            return unlink($file_path);
        }
        return true;
    }
    
    /**
     * Get URL with cache-busting parameter
     */
    public function getImageUrl($filename, $admin_helper = true) {
        if (empty($filename)) return '';
        
        $base_url = $admin_helper && function_exists('get_admin_image_url') ? 
                   get_admin_image_url($filename) : 
                   'assets/images/' . $filename;
        
        // Add cache-busting parameter
        $cache_buster = $this->getCacheBuster($filename);
        $separator = strpos($base_url, '?') !== false ? '&' : '?';
        
        return $base_url . $separator . 'v=' . $cache_buster;
    }
    
    /**
     * Update cache-busting timestamp for a file
     */
    private function updateCacheBuster($filename) {
        $cache_file = $this->upload_dir . '.cache_busters';
        $cache_data = [];
        
        if (file_exists($cache_file)) {
            $cache_data = json_decode(file_get_contents($cache_file), true) ?: [];
        }
        
        $cache_data[$filename] = time();
        file_put_contents($cache_file, json_encode($cache_data, JSON_PRETTY_PRINT));
    }
    
    /**
     * Get cache-busting timestamp for a file
     */
    private function getCacheBuster($filename) {
        $cache_file = $this->upload_dir . '.cache_busters';
        
        if (file_exists($cache_file)) {
            $cache_data = json_decode(file_get_contents($cache_file), true) ?: [];
            return $cache_data[$filename] ?? filemtime($this->upload_dir . $filename);
        }
        
        $file_path = $this->upload_dir . $filename;
        return file_exists($file_path) ? filemtime($file_path) : time();
    }
    
    /**
     * Get file extension from MIME type
     */
    private function getExtensionFromMime($mime) {
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp'
        ];
        
        return $extensions[$mime] ?? 'jpg';
    }
    
    /**
     * Get user-friendly upload error message
     */
    private function getUploadErrorMessage($error_code) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds the upload_max_filesize directive',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds the MAX_FILE_SIZE directive',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload'
        ];
        
        return $errors[$error_code] ?? 'Unknown upload error';
    }
    
    /**
     * Check if GD library is available
     */
    public static function isGdAvailable() {
        return extension_loaded('gd') && function_exists('imagecreatefromjpeg');
    }
    
    /**
     * Get image info
     */
    public function getImageInfo($filename) {
        $file_path = $this->upload_dir . $filename;
        if (!file_exists($file_path)) {
            return null;
        }
        
        $info = getimagesize($file_path);
        if (!$info) return null;
        
        return [
            'width' => $info[0],
            'height' => $info[1],
            'mime' => $info['mime'],
            'size' => filesize($file_path),
            'modified' => filemtime($file_path)
        ];
    }
}

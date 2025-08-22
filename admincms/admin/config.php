<?php
/**
 * Admin Configuration File
 * Sauti Yetu Foundation - Admin Panel
 */

// Include main configuration
require_once dirname(dirname(__DIR__)) . '/app/config.php';

// Admin-specific configurations
// Use SITE_URL (from app/config.php) so asset URLs include the site's base path
// e.g. if SITE_URL is http://localhost/SautiyetuFoundation/public
// ADMIN_BASE_URL becomes http://localhost/SautiyetuFoundation/public/admin/
if (!defined('SITE_URL')) {
    // fallback: compute from server variables
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script_name = $_SERVER['SCRIPT_NAME'] ?? '';
    $base_path = dirname($script_name);
    $base_path = $base_path === '/' ? '' : $base_path;
    define('SITE_URL', $protocol . '://' . $host . $base_path);
}

// Compute admin base URL safely (avoid double '/admin/admin')
$site_trim = rtrim(SITE_URL, '/');
if (preg_match('#/admin$#i', $site_trim)) {
    $admin_base = $site_trim . '/';
} else {
    $admin_base = $site_trim . '/admin/';
}

define('ADMIN_BASE_URL', $admin_base);
define('ADMIN_ASSETS_URL', ADMIN_BASE_URL . 'assets/');
define('ADMIN_TITLE', 'Sauti Yetu Foundation - Admin Dashboard');

// Function to get admin asset URLs
// Asset helper functions return relative paths so they resolve correctly
// regardless of the public document root mapping.
function get_admin_css_url($file) {
    return 'assets/css/' . ltrim($file, '/');
}

function get_admin_js_url($file) {
    return 'assets/js/' . ltrim($file, '/');
}

function get_admin_image_url($file) {
    return 'assets/images/' . ltrim($file, '/');
}

function get_site_url() {
    if (defined('SITE_URL')) {
        return SITE_URL;
    }
    
    // Fallback to compute from server variables
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script_name = $_SERVER['SCRIPT_NAME'] ?? '';
    $base_path = dirname(dirname($script_name)); // Go up two levels from admin
    $base_path = $base_path === '/' ? '' : $base_path;
    return $protocol . '://' . $host . $base_path;
}

function get_admin_plugin_url($plugin, $file) {
    return 'assets/plugins/' . trim($plugin, '/') . '/' . ltrim($file, '/');
}

// Admin navigation items
$admin_nav_items = [
    ['url' => 'index.php', 'icon' => 'fa-home', 'label' => 'Dashboard', 'active' => true],
    ['url' => 'news.php', 'icon' => 'fa-newspaper', 'label' => 'News Management'],
    ['url' => 'programs.php', 'icon' => 'fa-project-diagram', 'label' => 'Programs'],
    ['url' => 'team.php', 'icon' => 'fa-users-cog', 'label' => 'Team Management'],
    ['url' => 'gallery.php', 'icon' => 'fa-images', 'label' => 'Gallery'],
    ['url' => 'contacts.php', 'icon' => 'fa-envelope', 'label' => 'Contact Messages'],
    ['url' => 'donations.php', 'icon' => 'fa-heart', 'label' => 'Donations'],
    [
        'label' => 'User Management',
        'icon' => 'fa-user-shield',
        'submenu' => [
            ['url' => 'users.php', 'icon' => 'fa-users', 'label' => 'Admin Users'],
            ['url' => 'roles.php', 'icon' => 'fa-shield-alt', 'label' => 'Roles & Permissions'],
            ['url' => 'profile.php', 'icon' => 'fa-user-edit', 'label' => 'My Profile']
        ]
    ],
    ['url' => 'settings.php', 'icon' => 'fa-cog', 'label' => 'Settings'],
];

// Authentication helper is provided in auth.php. Do not declare auth functions here to avoid redeclaration.

// Utility: check if a table exists in the current database
function admin_table_exists(mysqli $conn, string $table): bool {
    $table = $conn->real_escape_string($table);
    $sql = "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$table}'";
    if ($res = $conn->query($sql)) {
        $count = $res->fetch_row()[0] ?? 0;
        $res->close();
        return (int)$count > 0;
    }
    return false;
}

// Function to get CMS content summary
function get_cms_summary() {
    try {
        // Include database configuration
        require_once dirname(dirname(__DIR__)) . '/app/database/config.php';
        
        $summary = [
            'total_news' => 0,
            'total_programs' => 0,
            'total_team_members' => 0,
            'total_gallery_items' => 0,
            'recent_contacts' => 0,
            'total_donations' => 0
        ];
        
        // Get database connection
        $conn = get_db_connection();
        
        // Count news articles
        $stmt = $conn->query("SELECT COUNT(*) FROM news WHERE is_published = 1");
        if ($stmt) {
            $summary['total_news'] = $stmt->fetch_row()[0];
        }
        
        // Count programs
        // In current schema, programs/services are stored in `services`
        $stmt = $conn->query("SELECT COUNT(*) FROM services");
        if ($stmt) {
            $summary['total_programs'] = $stmt->fetch_row()[0];
        }
        
        // Count team members
        $stmt = $conn->query("SELECT COUNT(*) FROM team_members WHERE is_active = 1");
        if ($stmt) {
            $summary['total_team_members'] = $stmt->fetch_row()[0];
        }
        
        // Count gallery items
        // In current schema, gallery images are stored in `gallery_images`
        $stmt = $conn->query("SELECT COUNT(*) FROM gallery_images WHERE is_active = 1");
        if ($stmt) {
            $summary['total_gallery_items'] = $stmt->fetch_row()[0];
        }
        
        // Count recent contacts/messages (last 30 days)
        if (admin_table_exists($conn, 'contact_messages')) {
            $stmt = $conn->query("SELECT COUNT(*) FROM contact_messages WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
            if ($stmt) {
                $summary['recent_contacts'] = $stmt->fetch_row()[0];
            }
        } elseif (admin_table_exists($conn, 'contacts')) {
            $stmt = $conn->query("SELECT COUNT(*) FROM contacts WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
            if ($stmt) {
                $summary['recent_contacts'] = $stmt->fetch_row()[0];
            }
        } else {
            $summary['recent_contacts'] = 0; // no messages table yet
        }
        
        // Count total donations
        if (admin_table_exists($conn, 'donations')) {
            $stmt = $conn->query("SELECT COUNT(*) FROM donations WHERE status = 'completed'");
            if ($stmt) {
                $summary['total_donations'] = $stmt->fetch_row()[0];
            }
        } else {
            $summary['total_donations'] = 0; // no donations transactions table yet
        }
        
        $conn->close();
        
        return $summary;
        
    } catch (Exception $e) {
        // Return default values if database is not available
        return [
            'total_news' => 0,
            'total_programs' => 0,
            'total_team_members' => 0,
            'total_gallery_items' => 0,
            'recent_contacts' => 0,
            'total_donations' => 0
        ];
    }
}

// Function to get programs statistics
function get_programs_statistics() {
    try {
        require_once dirname(dirname(__DIR__)) . '/app/database/config.php';
        $conn = get_db_connection();
        
        $stats = [
            'total' => 0,
            'recent' => []
        ];
        
        // Get total count
        $result = $conn->query("SELECT COUNT(*) as total FROM services");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['total'] = (int)$row['total'];
        }
        
        // Get recent programs
        $result = $conn->query("SELECT title, display_order FROM services ORDER BY display_order ASC LIMIT 5");
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $stats['recent'][] = [
                    'title' => $row['title'],
                    'order' => (int)$row['display_order']
                ];
            }
        }
        
        $conn->close();
        return $stats;
        
    } catch (Exception $e) {
        return [
            'total' => 0,
            'recent' => []
        ];
    }
}

// Function to get news statistics
function get_news_statistics() {
    try {
        require_once dirname(dirname(__DIR__)) . '/app/database/config.php';
        $conn = get_db_connection();
        
        $stats = [
            'total' => 0,
            'published' => 0,
            'draft' => 0,
            'featured' => 0,
            'recent' => []
        ];
        
        // Get total counts
        $result = $conn->query("SELECT 
            COUNT(*) as total,
            SUM(is_published) as published,
            SUM(CASE WHEN is_published = 0 THEN 1 ELSE 0 END) as draft,
            SUM(is_featured) as featured
            FROM news");
        
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['total'] = (int)$row['total'];
            $stats['published'] = (int)$row['published'];
            $stats['draft'] = (int)$row['draft'];
            $stats['featured'] = (int)$row['featured'];
        }
        
        // Get recent articles
        $result = $conn->query("SELECT title, created_at, is_published FROM news ORDER BY created_at DESC LIMIT 5");
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $stats['recent'][] = [
                    'title' => $row['title'],
                    'date' => $row['created_at'],
                    'is_published' => (bool)$row['is_published']
                ];
            }
        }
        
        $conn->close();
        return $stats;
        
    } catch (Exception $e) {
        return [
            'total' => 0,
            'published' => 0,
            'draft' => 0,
            'featured' => 0,
            'recent' => []
        ];
    }
}

// Function to get gallery statistics
function get_gallery_statistics() {
    try {
        require_once dirname(dirname(__DIR__)) . '/app/database/config.php';
        $conn = get_db_connection();
        
        $stats = [
            'total' => 0,
            'active' => 0,
            'categories' => 0,
            'recent_uploads' => 0,
            'recent' => []
        ];
        
        // Get total counts
        $result = $conn->query("SELECT 
            COUNT(*) as total,
            SUM(is_active) as active,
            COUNT(DISTINCT category) as categories,
            SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as recent_uploads
            FROM gallery_images");
        
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['total'] = (int)$row['total'];
            $stats['active'] = (int)$row['active'];
            $stats['categories'] = (int)$row['categories'];
            $stats['recent_uploads'] = (int)$row['recent_uploads'];
        }
        
        // Get recent gallery images
        $result = $conn->query("SELECT title, category, created_at, is_active FROM gallery_images ORDER BY created_at DESC LIMIT 5");
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $stats['recent'][] = [
                    'title' => $row['title'],
                    'category' => $row['category'],
                    'date' => $row['created_at'],
                    'is_active' => (bool)$row['is_active']
                ];
            }
        }
        
        $conn->close();
        return $stats;
        
    } catch (Exception $e) {
        return [
            'total' => 0,
            'active' => 0,
            'categories' => 0,
            'recent_uploads' => 0,
            'recent' => []
        ];
    }
}

// Function to get team statistics
function get_team_statistics() {
    try {
        require_once dirname(dirname(__DIR__)) . '/app/database/config.php';
        $conn = get_db_connection();
        
        $stats = [
            'total' => 0,
            'active' => 0,
            'departments' => 0,
            'with_social' => 0,
            'recent' => []
        ];
        
        // Get total counts
        $result = $conn->query("SELECT 
            COUNT(*) as total,
            SUM(is_active) as active,
            COUNT(DISTINCT department) as departments,
            SUM(CASE WHEN facebook_url != '' OR instagram_url != '' OR linkedin_url != '' OR twitter_url != '' OR youtube_url != '' THEN 1 ELSE 0 END) as with_social
            FROM team_members");
        
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['total'] = (int)$row['total'];
            $stats['active'] = (int)$row['active'];
            $stats['departments'] = (int)$row['departments'];
            $stats['with_social'] = (int)$row['with_social'];
        }
        
        // Get recent team members
        $result = $conn->query("SELECT name, position, department, created_at, is_active FROM team_members ORDER BY created_at DESC LIMIT 5");
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $stats['recent'][] = [
                    'name' => $row['name'],
                    'position' => $row['position'],
                    'department' => $row['department'],
                    'date' => $row['created_at'],
                    'is_active' => (bool)$row['is_active']
                ];
            }
        }
        
        $conn->close();
        return $stats;
        
    } catch (Exception $e) {
        return [
            'total' => 0,
            'active' => 0,
            'departments' => 0,
            'with_social' => 0,
            'recent' => []
        ];
    }
}

// Function to get recent activity
function get_recent_activity() {
    try {
        require_once dirname(dirname(__DIR__)) . '/app/database/config.php';
        $conn = get_db_connection();
        
        $activities = [];
        
        // Get recent news
        $stmt = $conn->query("SELECT title, created_at FROM news ORDER BY created_at DESC LIMIT 3");
        if ($stmt) {
            while ($row = $stmt->fetch_assoc()) {
                $activities[] = [
                    'type' => 'news',
                    'title' => $row['title'],
                    'date' => $row['created_at'],
                    'icon' => 'fa-newspaper'
                ];
            }
        }
        
        // Get recent gallery images
        $stmt = $conn->query("SELECT title, category, created_at FROM gallery_images ORDER BY created_at DESC LIMIT 3");
        if ($stmt) {
            while ($row = $stmt->fetch_assoc()) {
                $activities[] = [
                    'type' => 'gallery',
                    'title' => 'New gallery image: ' . $row['title'] . ' (' . $row['category'] . ')',
                    'date' => $row['created_at'],
                    'icon' => 'fa-image'
                ];
            }
        }
        
        // Get recent team members
        $stmt = $conn->query("SELECT name, position, created_at FROM team_members ORDER BY created_at DESC LIMIT 2");
        if ($stmt) {
            while ($row = $stmt->fetch_assoc()) {
                $activities[] = [
                    'type' => 'team',
                    'title' => 'New team member: ' . $row['name'] . ' (' . $row['position'] . ')',
                    'date' => $row['created_at'],
                    'icon' => 'fa-user-plus'
                ];
            }
        }
        
        // Get recent contacts/messages
        if (admin_table_exists($conn, 'contact_messages')) {
            $stmt = $conn->query("SELECT name, email, subject, created_at FROM contact_messages WHERE status != 'archived' ORDER BY created_at DESC LIMIT 2");
            if ($stmt) {
                while ($row = $stmt->fetch_assoc()) {
                    $activities[] = [
                        'type' => 'contact',
                        'title' => 'New message from ' . $row['name'] . ': ' . substr($row['subject'], 0, 30),
                        'date' => $row['created_at'],
                        'icon' => 'fa-envelope'
                    ];
                }
            }
        } elseif (admin_table_exists($conn, 'contacts')) {
            $stmt = $conn->query("SELECT name, email, created_at FROM contacts ORDER BY created_at DESC LIMIT 2");
            if ($stmt) {
                while ($row = $stmt->fetch_assoc()) {
                    $activities[] = [
                        'type' => 'contact',
                        'title' => 'New message from ' . $row['name'],
                        'date' => $row['created_at'],
                        'icon' => 'fa-envelope'
                    ];
                }
            }
        }
        
        $conn->close();
        
        // Sort by date
        usort($activities, function($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });
        
        return array_slice($activities, 0, 10);
        
    } catch (Exception $e) {
        return [];
    }
}

// Function to get contact statistics
function get_contact_statistics() {
    try {
        require_once dirname(dirname(__DIR__)) . '/app/database/config.php';
        $conn = get_db_connection();
        
        // Create table if it doesn't exist (fallback)
        $create_table_sql = "CREATE TABLE IF NOT EXISTS contact_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL,
            phone VARCHAR(20),
            subject VARCHAR(255),
            message TEXT NOT NULL,
            status ENUM('unread', 'read', 'replied', 'archived') DEFAULT 'unread',
            priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
            admin_notes TEXT,
            replied_at TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        $conn->query($create_table_sql);
        
        $stats = [
            'total_messages' => 0,
            'unread_messages' => 0,
            'read_messages' => 0,
            'replied_messages' => 0,
            'archived_messages' => 0,
            'urgent_messages' => 0,
            'today_messages' => 0,
            'this_week_messages' => 0,
            'this_month_messages' => 0,
            'recent' => []
        ];
        
        // Get total counts
        $result = $conn->query("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'unread' THEN 1 ELSE 0 END) as unread,
            SUM(CASE WHEN status = 'read' THEN 1 ELSE 0 END) as `read`,
            SUM(CASE WHEN status = 'replied' THEN 1 ELSE 0 END) as replied,
            SUM(CASE WHEN status = 'archived' THEN 1 ELSE 0 END) as archived,
            SUM(CASE WHEN priority = 'urgent' AND status != 'archived' THEN 1 ELSE 0 END) as urgent,
            SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today,
            SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as this_week,
            SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as this_month
            FROM contact_messages");
        
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['total_messages'] = (int)$row['total'];
            $stats['unread_messages'] = (int)$row['unread'];
            $stats['read_messages'] = (int)$row['read'];
            $stats['replied_messages'] = (int)$row['replied'];
            $stats['archived_messages'] = (int)$row['archived'];
            $stats['urgent_messages'] = (int)$row['urgent'];
            $stats['today_messages'] = (int)$row['today'];
            $stats['this_week_messages'] = (int)$row['this_week'];
            $stats['this_month_messages'] = (int)$row['this_month'];
        }
        
        // Get recent messages
        $result = $conn->query("SELECT name, email, subject, status, priority, created_at FROM contact_messages ORDER BY created_at DESC LIMIT 5");
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $stats['recent'][] = [
                    'name' => $row['name'],
                    'email' => $row['email'],
                    'subject' => $row['subject'],
                    'status' => $row['status'],
                    'priority' => $row['priority'],
                    'date' => $row['created_at']
                ];
            }
        }
        
        $conn->close();
        return $stats;
        
    } catch (Exception $e) {
        return [
            'total_messages' => 0,
            'unread_messages' => 0,
            'read_messages' => 0,
            'replied_messages' => 0,
            'archived_messages' => 0,
            'urgent_messages' => 0,
            'today_messages' => 0,
            'this_week_messages' => 0,
            'this_month_messages' => 0,
            'recent' => []
        ];
    }
}

// Function to get donation statistics
function get_donation_statistics() {
    try {
        require_once dirname(dirname(__DIR__)) . '/app/database/config.php';
        $conn = get_db_connection();
        
        // Create table if it doesn't exist (fallback)
        $create_table_sql = "CREATE TABLE IF NOT EXISTS donations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            donor_name VARCHAR(255) NOT NULL,
            donor_email VARCHAR(255),
            donor_phone VARCHAR(20),
            amount DECIMAL(12,2) NOT NULL,
            currency VARCHAR(10) DEFAULT 'TZS',
            payment_method VARCHAR(50),
            transaction_id VARCHAR(100),
            purpose VARCHAR(255),
            notes TEXT,
            status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
            is_anonymous BOOLEAN DEFAULT FALSE,
            donation_date DATE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_status (status),
            INDEX idx_donation_date (donation_date),
            INDEX idx_amount (amount)
        )";
        $conn->query($create_table_sql);
        
        $stats = [
            'total_donations' => 0,
            'total_amount' => 0,
            'monthly_amount' => 0,
            'pending_donations' => 0,
            'completed_donations' => 0,
            'failed_donations' => 0,
            'recent_donations' => []
        ];
        
        // Get total counts and amounts
        $result = $conn->query("SELECT 
            COUNT(*) as total_donations,
            COALESCE(SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END), 0) as total_amount,
            COALESCE(SUM(CASE WHEN status = 'completed' AND MONTH(donation_date) = MONTH(CURDATE()) AND YEAR(donation_date) = YEAR(CURDATE()) THEN amount ELSE 0 END), 0) as monthly_amount,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_donations,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_donations,
            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_donations
            FROM donations");
        
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['total_donations'] = (int)$row['total_donations'];
            $stats['total_amount'] = (float)$row['total_amount'];
            $stats['monthly_amount'] = (float)$row['monthly_amount'];
            $stats['pending_donations'] = (int)$row['pending_donations'];
            $stats['completed_donations'] = (int)$row['completed_donations'];
            $stats['failed_donations'] = (int)$row['failed_donations'];
        }
        
        // Get recent donations
        $result = $conn->query("SELECT donor_name, amount, currency, status, donation_date, created_at FROM donations ORDER BY created_at DESC LIMIT 5");
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $stats['recent_donations'][] = [
                    'donor_name' => $row['donor_name'],
                    'amount' => $row['amount'],
                    'currency' => $row['currency'],
                    'status' => $row['status'],
                    'date' => $row['donation_date'] ?: $row['created_at']
                ];
            }
        }
        
        $conn->close();
        return $stats;
        
    } catch (Exception $e) {
        return [
            'total_donations' => 0,
            'total_amount' => 0,
            'monthly_amount' => 0,
            'pending_donations' => 0,
            'completed_donations' => 0,
            'failed_donations' => 0,
            'recent_donations' => []
        ];
    }
}

/**
 * Format timestamp to human-readable time ago format
 */
function time_ago($timestamp) {
    $time = time() - strtotime($timestamp);
    
    if ($time < 60) {
        return 'Just now';
    } elseif ($time < 3600) {
        $minutes = floor($time / 60);
        return $minutes . 'm ago';
    } elseif ($time < 86400) {
        $hours = floor($time / 3600);
        return $hours . 'h ago';
    } elseif ($time < 604800) {
        $days = floor($time / 86400);
        return $days . 'd ago';
    } elseif ($time < 2592000) {
        $weeks = floor($time / 604800);
        return $weeks . 'w ago';
    } else {
        return date('M j, Y', strtotime($timestamp));
    }
}
?>

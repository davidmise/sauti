<?php
/**
 * Website Donations Content Management
 * Manage content that appears on the public donations page
 * Sauti Yetu Foundation Admin Panel
 */

// Set page variables
$page_title = "Donation Page Content - Sauti Yetu Foundation Admin";
$description = "Manage content sections and payment methods for the donation page";

// Additional CSS and JS files needed for this page
$additional_css = ['https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap4.min.css',
    'https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs4.min.css',
    'assets/css/emergency-fix.css'];

$additional_js = [
    'https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js',
    'https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap4.min.js',
    'https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs4.min.js'
];

// Include admin head component
include_once 'components/head.php';

// Include database config
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

$conn = get_db_connection();
$message = '';
$error = '';

// Create donation_content table if it doesn't exist (matching donate.php structure)
$create_content_table = "CREATE TABLE IF NOT EXISTS donation_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section_name VARCHAR(50) NOT NULL,
    title VARCHAR(255),
    subtitle VARCHAR(255),
    content TEXT,
    image_url VARCHAR(255),
    button_text VARCHAR(100),
    button_link VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    sort_order INT DEFAULT 0,
    meta_title VARCHAR(255),
    meta_description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_section (section_name)
)";
$conn->query($create_content_table);

// Create donation_methods table if it doesn't exist
$create_methods_table = "CREATE TABLE IF NOT EXISTS donation_methods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    method_name VARCHAR(50) NOT NULL,
    display_name VARCHAR(100) NOT NULL,
    description TEXT,
    instructions TEXT,
    account_number VARCHAR(50),
    is_active BOOLEAN DEFAULT TRUE,
    sort_order INT DEFAULT 0,
    card_class VARCHAR(50),
    color_class VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
$conn->query($create_methods_table);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_content') {
        $id = (int)$_POST['id'];
        $section_name = $_POST['section_name'];
        $title = $_POST['title'];
        $subtitle = $_POST['subtitle'];
        $content = $_POST['content'];
        $image_url = $_POST['image_url'];
        $button_text = $_POST['button_text'];
        $button_link = $_POST['button_link'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $sort_order = (int)$_POST['sort_order'];
        $meta_title = $_POST['meta_title'];
        $meta_description = $_POST['meta_description'];
        
        if ($id > 0) {
            // Update existing content
            $stmt = $conn->prepare("UPDATE donation_content SET section_name = ?, title = ?, subtitle = ?, content = ?, image_url = ?, button_text = ?, button_link = ?, is_active = ?, sort_order = ?, meta_title = ?, meta_description = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("sssssssisssi", $section_name, $title, $subtitle, $content, $image_url, $button_text, $button_link, $is_active, $sort_order, $meta_title, $meta_description, $id);
        } else {
            // Create new content
            $stmt = $conn->prepare("INSERT INTO donation_content (section_name, title, subtitle, content, image_url, button_text, button_link, is_active, sort_order, meta_title, meta_description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE title = VALUES(title), subtitle = VALUES(subtitle), content = VALUES(content), image_url = VALUES(image_url), button_text = VALUES(button_text), button_link = VALUES(button_link), is_active = VALUES(is_active), sort_order = VALUES(sort_order), meta_title = VALUES(meta_title), meta_description = VALUES(meta_description)");
            $stmt->bind_param("sssssssiiss", $section_name, $title, $subtitle, $content, $image_url, $button_text, $button_link, $is_active, $sort_order, $meta_title, $meta_description);
        }
        
        if ($stmt->execute()) {
            $message = 'Content updated successfully!';
        } else {
            $error = 'Error updating content: ' . $stmt->error;
        }
        $stmt->close();
    }
    
    if ($action === 'update_method') {
        $id = (int)$_POST['method_id'];
        $method_name = $_POST['method_name'];
        $display_name = $_POST['display_name'];
        $description = $_POST['description'];
        $instructions = $_POST['instructions'];
        $account_number = $_POST['account_number'];
        $is_active = isset($_POST['method_active']) ? 1 : 0;
        $card_class = $_POST['card_class'];
        $color_class = $_POST['color_class'];
        
        if ($id > 0) {
            // Update existing method
            $stmt = $conn->prepare("UPDATE donation_methods SET method_name = ?, display_name = ?, description = ?, instructions = ?, account_number = ?, is_active = ?, card_class = ?, color_class = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("ssssssssi", $method_name, $display_name, $description, $instructions, $account_number, $is_active, $card_class, $color_class, $id);
        } else {
            // Create new method
            $stmt = $conn->prepare("INSERT INTO donation_methods (method_name, display_name, description, instructions, account_number, is_active, card_class, color_class) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssss", $method_name, $display_name, $description, $instructions, $account_number, $is_active, $card_class, $color_class);
        }
        
        if ($stmt->execute()) {
            $message = 'Payment method updated successfully!';
        } else {
            $error = 'Error updating payment method: ' . $stmt->error;
        }
        $stmt->close();
    }
}

// Insert default content if tables are empty
$content_check = $conn->query("SELECT COUNT(*) as count FROM donation_content");
if ($content_check && $content_check->fetch_assoc()['count'] == 0) {
    $default_content = [
        ['hero', 'Make a Difference Today', 'Your donation helps us transform lives and build stronger communities', 'Every contribution, no matter the size, creates lasting impact. Join us in our mission to provide education, healthcare, and opportunities to those who need it most.', 'assets/images/smile.jpg', 'Learn More', '#impact', 1, 1, 'Donate to Sauti Yetu Foundation | Make a Difference', 'Support our mission to transform communities through education, healthcare, and empowerment programs.'],
        ['bank_section', 'Donate Funds', 'Direct Bank Transfer', 'You can make direct donations to our bank account using the details below or through mobile money services.', 'assets/images/nmb.jpeg', null, null, 1, 2, null, null],
        ['mobile_section', 'Mobile Money Donations', 'HOW TO DONATE USING MOBILE NETWORKS', 'Choose your preferred mobile money provider and follow the simple steps to make your donation.', null, null, null, 1, 3, null, null],
        ['impact_section', 'Your Impact', 'See how your donations are making a difference', 'Since our founding, we have been able to achieve remarkable milestones thanks to generous donors like you.', 'assets/images/teach.jpg', 'View Programs', 'programs.php', 1, 4, null, null],
        ['cta_section', 'Ready to Make a Difference?', 'Join thousands of donors supporting our mission', 'Your donation today will help us continue providing essential services and creating opportunities for those who need them most.', null, 'Contact Us', 'contact.php', 1, 5, null, null]
    ];

    foreach ($default_content as $content) {
        $stmt = $conn->prepare("INSERT INTO donation_content (section_name, title, subtitle, content, image_url, button_text, button_link, is_active, sort_order, meta_title, meta_description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssssiiss", $content[0], $content[1], $content[2], $content[3], $content[4], $content[5], $content[6], $content[7], $content[8], $content[9], $content[10]);
        $stmt->execute();
        $stmt->close();
    }
}

// Insert default donation methods if table is empty
$methods_check = $conn->query("SELECT COUNT(*) as count FROM donation_methods");
if ($methods_check && $methods_check->fetch_assoc()['count'] == 0) {
    $default_methods = [
        ['mpesa', 'M-Pesa', 'Jinsi Ya Kulipia', "Dial *150*00#\nSelect 1 > Send Money\nSelect 3 > To Bank\nSelect 2 > NMB\nSelect 1> Enter Reference\nAccount No. 51710082625\nEnter Amount\nEnter PIN\nPress 1 To Accept", '51710082625', 1, 1, 'd-front', 'm-pesa'],
        ['airtel', 'Airtel Money', 'Jinsi Ya Kulipia', "Dial *150*60#\nSelect 5 > Bank Transfer\nSelect 2 > NMB Bank\nAccount No. 51710082625\nEnter Amount\nEnter PIN\nConfirm Transaction", '51710082625', 1, 2, 'd-front2', 'airtel'],
        ['tigo', 'Tigo Pesa', 'Jinsi Ya Kulipia', "Dial *150*71#\nSelect 4 > Bank\nSelect 2 > NMB\nAccount No. 51710082625\nEnter Amount\nEnter PIN\nConfirm Transfer", '51710082625', 1, 3, 'd-front3', 'tigo'],
        ['halopesa', 'HaloPesa', 'Jinsi Ya Kulipia', "Dial *150*88#\nSelect 4 > Bank Transfer\nSelect 2 > NMB Bank\nAccount No. 51710082625\nEnter Amount\nEnter PIN\nConfirm Transaction", '51710082625', 1, 4, 'd-front4', 'halopesa']
    ];

    foreach ($default_methods as $method) {
        $stmt = $conn->prepare("INSERT INTO donation_methods (method_name, display_name, description, instructions, account_number, is_active, sort_order, card_class, color_class) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssiiss", $method[0], $method[1], $method[2], $method[3], $method[4], $method[5], $method[6], $method[7], $method[8]);
        $stmt->execute();
        $stmt->close();
    }
}

// Get all content sections
$content_sections = [];
$content_query = "SELECT * FROM donation_content ORDER BY section_name";
$content_result = $conn->query($content_query);
if ($content_result && $content_result->num_rows > 0) {
    while ($row = $content_result->fetch_assoc()) {
        $content_sections[] = $row;
    }
}

// Get all payment methods
$payment_methods = [];
$methods_query = "SELECT * FROM donation_methods ORDER BY id";
$methods_result = $conn->query($methods_query);
if ($methods_result && $methods_result->num_rows > 0) {
    while ($row = $methods_result->fetch_assoc()) {
        $payment_methods[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Website Content Management - Sauti Yetu Foundation Admin</title>
    <!-- Favicon icon -->
    <link rel="icon" type="image/png" sizes="16x16" href="../../theme/images/favicon.png">
    <!-- Custom Stylesheet -->
    <link href="../../theme/css/style.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- DataTables -->
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap4.min.css" rel="stylesheet">
    <!-- Summernote -->
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs4.min.css" rel="stylesheet">
</head>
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
                            <li class="breadcrumb-item active"><a href="javascript:void(0)">Donation Page Content</a></li>
                        </ol>
                    </div>
                </div>
                <!-- End Page Header -->

                <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong>Success!</strong> <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="close" data-dismiss="alert">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Error!</strong> <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="close" data-dismiss="alert">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <?php endif; ?>

                <!-- Content Management Tabs -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <h4 class="card-title">Donation Page Content Management</h4>
                                <p class="text-muted m-b-15">Manage all content sections and payment methods for the donation page</p>

                                <!-- Tab Navigation -->
                                <div class="default-tab">
                                    <ul class="nav nav-tabs mb-3" role="tablist">
                                        <li class="nav-item">
                                            <a class="nav-link active" data-toggle="tab" href="#content-sections">
                                                <i class="fa fa-file-text-o"></i> Page Content Sections
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" data-toggle="tab" href="#payment-methods">
                                                <i class="fa fa-credit-card"></i> Payment Methods
                                            </a>
                                        </li>
                                    </ul>

                                    <div class="tab-content">
                                        <!-- Content Sections Tab -->
                                        <div class="tab-pane fade show active" id="content-sections">
                                            <div class="row">
                                                <div class="col-12">
                                                    <div class="card">
                                                        <div class="card-header">
                                                            <h5 class="card-title mb-0">Page Content Sections</h5>
                                                            <div class="card-actions">
                                                                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#contentModal">
                                                                    <i class="fa fa-plus"></i> Add Section
                                                                </button>
                                                            </div>
                                                        </div>
                                                        <div class="card-body">
                                                            <div class="table-responsive">
                                                                <table class="table table-striped table-responsive-sm" id="contentTable">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>Section</th>
                                                                            <th>Title</th>
                                                                            <th>Status</th>
                                                                            <th>Last Updated</th>
                                                                            <th>Actions</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        <?php foreach ($content_sections as $section): ?>
                                                                        <tr>
                                                                            <td>
                                                                                <span class="badge badge-primary"><?php echo htmlspecialchars($section['section_name']); ?></span>
                                                                            </td>
                                                                            <td><?php echo htmlspecialchars($section['title'] ?? ''); ?></td>
                                                                            <td>
                                                                                <span class="badge <?php echo $section['is_active'] ? 'badge-success' : 'badge-warning'; ?>">
                                                                                    <?php echo $section['is_active'] ? 'Active' : 'Inactive'; ?>
                                                                                </span>
                                                                            </td>
                                                                            <td><?php echo date('M j, Y g:i A', strtotime($section['updated_at'])); ?></td>
                                                                            <td>
                                                                                <button class="btn btn-primary btn-sm edit-content-btn" 
                                                                                        data-id="<?php echo $section['id']; ?>">
                                                                                    <i class="fa fa-pencil"></i>
                                                                                </button>
                                                                            </td>
                                                                        </tr>
                                                                        <?php endforeach; ?>
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Payment Methods Tab -->
                                        <div class="tab-pane fade" id="payment-methods">
                                            <div class="row">
                                                <div class="col-12">
                                                    <div class="card">
                                                        <div class="card-header">
                                                            <h5 class="card-title mb-0">Mobile Payment Methods</h5>
                                                            <div class="card-actions">
                                                                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#methodModal">
                                                                    <i class="fa fa-plus"></i> Add Payment Method
                                                                </button>
                                                            </div>
                                                        </div>
                                                        <div class="card-body">
                                                            <div class="row">
                                                                <?php foreach ($payment_methods as $method): ?>
                                                                <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
                                                                    <div class="card h-100 <?php echo htmlspecialchars($method['card_class'] ?? ''); ?>">
                                                                        <div class="card-body text-white">
                                                                            <div class="media">
                                                                                <div class="media-body">
                                                                                    <h5 class="card-title text-white"><?php echo htmlspecialchars($method['display_name'] ?? ''); ?></h5>
                                                                                    <p class="card-text"><?php echo htmlspecialchars($method['description'] ?? ''); ?></p>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                        <div class="card-footer bg-transparent">
                                                                            <div class="d-flex justify-content-between align-items-center">
                                                                                <span class="badge <?php echo $method['is_active'] ? 'badge-light' : 'badge-warning'; ?> text-dark">
                                                                                    <?php echo $method['is_active'] ? 'Active' : 'Inactive'; ?>
                                                                                </span>
                                                                                <button class="btn btn-light btn-sm edit-method-btn" 
                                                                                        data-id="<?php echo $method['id']; ?>">
                                                                                    <i class="fa fa-pencil"></i> Edit
                                                                                </button>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

    <!-- Content Section Modal -->
    <div class="modal fade" id="contentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="contentForm">
                    <input type="hidden" name="action" value="update_content">
                    <input type="hidden" name="id" id="contentId" value="0">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="contentModalTitle">Add Content Section</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="sectionName" class="form-label">Section Name</label>
                                    <select class="form-select" name="section_name" id="sectionName" required>
                                        <option value="hero">Hero Section</option>
                                        <option value="bank_section">Bank Section</option>
                                        <option value="mobile_section">Mobile Section</option>
                                        <option value="impact_section">Impact Section</option>
                                        <option value="cta_section">CTA Section</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="sortOrder" class="form-label">Sort Order</label>
                                    <input type="number" class="form-control" name="sort_order" id="sortOrder" value="1" min="1">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <div class="form-check form-switch mt-4">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="isActive" checked>
                                        <label class="form-check-label" for="isActive">Active</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="title" class="form-label">Title</label>
                            <input type="text" class="form-control" name="title" id="title">
                        </div>

                        <div class="mb-3">
                            <label for="subtitle" class="form-label">Subtitle</label>
                            <input type="text" class="form-control" name="subtitle" id="subtitle">
                        </div>

                        <div class="mb-3">
                            <label for="content" class="form-label">Content</label>
                            <textarea class="form-control summernote" name="content" id="content" rows="4"></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="imageUrl" class="form-label">Image URL</label>
                                    <input type="text" class="form-control" name="image_url" id="imageUrl" placeholder="assets/images/example.jpg">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="buttonText" class="form-label">Button Text</label>
                                    <input type="text" class="form-control" name="button_text" id="buttonText">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="buttonLink" class="form-label">Button Link</label>
                                    <input type="text" class="form-control" name="button_link" id="buttonLink">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="metaTitle" class="form-label">Meta Title (SEO)</label>
                            <input type="text" class="form-control" name="meta_title" id="metaTitle">
                        </div>

                        <div class="mb-3">
                            <label for="metaDescription" class="form-label">Meta Description (SEO)</label>
                            <textarea class="form-control" name="meta_description" id="metaDescription" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Payment Method Modal -->
    <div class="modal fade" id="methodModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="methodForm">
                    <input type="hidden" name="action" value="update_method">
                    <input type="hidden" name="method_id" id="methodId" value="0">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="methodModalTitle">Add Payment Method</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Payment Method Modal -->
    <div class="modal fade" id="methodModal">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <form method="POST" id="methodForm">
                    <input type="hidden" name="action" value="update_method">
                    <input type="hidden" name="method_id" id="methodId" value="0">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="methodModalTitle">Add Payment Method</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="basic-form">
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="methodName">Method Name</label>
                                    <input type="text" class="form-control" name="method_name" id="methodName" required>
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="displayName">Display Name</label>
                                    <input type="text" class="form-control" name="display_name" id="displayName" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="methodDescription">Description</label>
                                <input type="text" class="form-control" name="description" id="methodDescription">
                            </div>

                            <div class="form-group">
                                <label for="instructions">Instructions</label>
                                <textarea class="form-control" name="instructions" id="instructions" rows="6" 
                                          placeholder="Enter each step on a new line"></textarea>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="accountNumber">Account Number</label>
                                    <input type="text" class="form-control" name="account_number" id="accountNumber">
                                </div>
                                <div class="form-group col-md-6">
                                    <div class="form-check mt-4 pt-2">
                                        <input class="form-check-input" type="checkbox" name="method_active" id="methodActive" checked>
                                        <label class="form-check-label" for="methodActive">Active</label>
                                    </div>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="cardClass">Card CSS Class</label>
                                    <select class="form-control" name="card_class" id="cardClass">
                                        <option value="d-front">Default Green (M-Pesa)</option>
                                        <option value="d-front2">Red (Airtel)</option>
                                        <option value="d-front3">Blue (Tigo)</option>
                                        <option value="d-front4">Orange (HaloPesa)</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="colorClass">Color Theme</label>
                                    <select class="form-control" name="color_class" id="colorClass">
                                        <option value="m-pesa">M-Pesa Green</option>
                                        <option value="airtel">Airtel Red</option>
                                        <option value="tigo">Tigo Blue</option>
                                        <option value="halopesa">HaloPesa Orange</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="../../theme/plugins/common/common.min.js"></script>
    <script src="../../theme/js/custom.min.js"></script>
    <script src="../../theme/js/settings.js"></script>
    <script src="../../theme/js/gleek.js"></script>
    <script src="../../theme/js/styleSwitcher.js"></script>

    <!-- External Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs4.min.js"></script>

    <script>
    $(document).ready(function() {
        // Initialize DataTable
        $('#contentTable').DataTable({
            "pageLength": 25,
            "ordering": true,
            "order": [[3, 'desc']],
            "responsive": true
        });

        // Initialize Summernote
        $('.summernote').summernote({
            height: 150,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'underline', 'clear']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['insert', ['link']],
                ['view', ['fullscreen', 'codeview', 'help']]
            ]
        });

        // Edit content button
        $('.edit-content-btn').click(function() {
            const id = $(this).data('id');
            
            // Find the content data
            const contentData = <?php echo json_encode($content_sections); ?>;
            const content = contentData.find(c => c.id == id);
            
            if (content) {
                $('#contentModalTitle').text('Edit Content Section');
                $('#contentId').val(content.id);
                $('#sectionName').val(content.section_name).prop('disabled', true);
                $('#title').val(content.title || '');
                $('#subtitle').val(content.subtitle || '');
                $('#content').summernote('code', content.content || '');
                $('#imageUrl').val(content.image_url || '');
                $('#buttonText').val(content.button_text || '');
                $('#buttonLink').val(content.button_link || '');
                $('#sortOrder').val(content.sort_order || 1);
                $('#isActive').prop('checked', content.is_active == 1);
                $('#metaTitle').val(content.meta_title || '');
                $('#metaDescription').val(content.meta_description || '');
                
                $('#contentModal').modal('show');
            }
        });

        // Edit method button
        $('.edit-method-btn').click(function() {
            const id = $(this).data('id');
            
            // Find the method data
            const methodData = <?php echo json_encode($payment_methods); ?>;
            const method = methodData.find(m => m.id == id);
            
            if (method) {
                $('#methodModalTitle').text('Edit Payment Method');
                $('#methodId').val(method.id);
                $('#methodName').val(method.method_name || '');
                $('#displayName').val(method.display_name || '');
                $('#methodDescription').val(method.description || '');
                $('#instructions').val(method.instructions || '');
                $('#accountNumber').val(method.account_number || '');
                $('#methodActive').prop('checked', method.is_active == 1);
                $('#cardClass').val(method.card_class || 'd-front');
                $('#colorClass').val(method.color_class || 'm-pesa');
                
                $('#methodModal').modal('show');
            }
        });

        // Reset forms when modals are closed
        $('#contentModal').on('hidden.bs.modal', function() {
            $('#contentModalTitle').text('Add Content Section');
            $('#contentForm')[0].reset();
            $('#contentId').val(0);
            $('#sectionName').prop('disabled', false);
            $('.summernote').summernote('code', '');
        });

        $('#methodModal').on('hidden.bs.modal', function() {
            $('#methodModalTitle').text('Add Payment Method');
            $('#methodForm')[0].reset();
            $('#methodId').val(0);
        });
    });
    </script>

    <style>
    .d-front { 
        background: linear-gradient(135deg, #00a651, #007a3d);
        color: white;
    }
    .d-front2 { 
        background: linear-gradient(135deg, #ff0000, #cc0000);
        color: white;
    }
    .d-front3 { 
        background: linear-gradient(135deg, #00b8d4, #0288d1);
        color: white;
    }
    .d-front4 { 
        background: linear-gradient(135deg, #ff9800, #f57c00);
        color: white;
    }
    
    .card-actions {
        margin-left: auto;
    }
    
    .card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    </style>
</body>
</html>



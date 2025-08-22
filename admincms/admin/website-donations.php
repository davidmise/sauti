<?php
    /**
     * Website Donations Content Management
     * Manage content that appears on the public donations page
     * Sauti Yetu Foundation Admin Panel
     */

    // Include authentication
    require_once 'auth.php';
    require_admin_auth();

    // Set page variables
    $page_title  = "Donation Page Content - Sauti Yetu Foundation Admin";
    $description = "Manage content sections and payment methods for the donation page";

    // Additional CSS and JS files needed for this page
    $additional_css = ['https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap4.min.css',
        'https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs4.min.css',
        'assets/css/emergency-fix.css'];

    $additional_js = [
        'https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js',
        'https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap4.min.js',
        'https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs4.min.js',
    ];

    // Include database config
    require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

    $conn    = get_db_connection();
    $message = '';
    $error   = '';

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

    // Create donation_bank_info table if it doesn't exist
    $create_bank_table = "CREATE TABLE IF NOT EXISTS donation_bank_info (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bank_name VARCHAR(100),
    account_number VARCHAR(50),
    account_name VARCHAR(100),
    bank_logo VARCHAR(255),
    branch_info TEXT,
    swift_code VARCHAR(20),
    additional_info TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
    $conn->query($create_bank_table);

    // Ensure required columns exist in donation_methods (handle older tables)
    $ensure_column = function (mysqli $conn, string $table, string $column, string $definition) {
        $t   = $conn->real_escape_string($table);
        $c   = $conn->real_escape_string($column);
        $sql = "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$t}' AND COLUMN_NAME = '{$c}'";
        $res = $conn->query($sql);
        if ($res) {
            $exists = (int) ($res->fetch_row()[0] ?? 0);
            $res->close();
            if ($exists === 0) {
                // Add missing column with safe nullable default to avoid migration failures
                $conn->query("ALTER TABLE `{$t}` ADD COLUMN {$definition}");
            }
        }
    };

    // Sync schema for donation_methods
    $ensure_column($conn, 'donation_methods', 'method_name', "method_name VARCHAR(50) NULL DEFAULT NULL");
    $ensure_column($conn, 'donation_methods', 'display_name', "display_name VARCHAR(100) NULL DEFAULT NULL");
    $ensure_column($conn, 'donation_methods', 'description', "description TEXT NULL");
    $ensure_column($conn, 'donation_methods', 'instructions', "instructions TEXT NULL");
    $ensure_column($conn, 'donation_methods', 'account_number', "account_number VARCHAR(50) NULL DEFAULT NULL");
    $ensure_column($conn, 'donation_methods', 'is_active', "is_active TINYINT(1) NULL DEFAULT 1");
    $ensure_column($conn, 'donation_methods', 'sort_order', "sort_order INT NULL DEFAULT 0");
    $ensure_column($conn, 'donation_methods', 'card_class', "card_class VARCHAR(50) NULL DEFAULT NULL");
    $ensure_column($conn, 'donation_methods', 'color_class', "color_class VARCHAR(50) NULL DEFAULT NULL");

    // Sync schema for donation_content
    $ensure_column($conn, 'donation_content', 'meta_title', "meta_title VARCHAR(255) NULL DEFAULT NULL");
    $ensure_column($conn, 'donation_content', 'meta_description', "meta_description TEXT NULL");

    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_content') {
            try {
                $id               = (int) ($_POST['id'] ?? 0);
                $section_name     = trim($_POST['section_name'] ?? '');
                $title            = trim($_POST['title'] ?? '');
                $subtitle         = trim($_POST['subtitle'] ?? '');
                $content          = $_POST['content'] ?? '';
                $image_url        = trim($_POST['image_url'] ?? '');
                $button_text      = trim($_POST['button_text'] ?? '');
                $button_link      = trim($_POST['button_link'] ?? '');
                $is_active        = isset($_POST['is_active']) ? 1 : 0;
                $sort_order       = (int) ($_POST['sort_order'] ?? 1);
                $meta_title       = trim($_POST['meta_title'] ?? '');
                $meta_description = trim($_POST['meta_description'] ?? '');

                // Validate required fields
                if (empty($section_name)) {
                    throw new Exception('Section name is required and cannot be empty.');
                }

                if (empty($title)) {
                    throw new Exception('Title is required and cannot be empty.');
                }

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

            } catch (Exception $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }

        if ($action === 'save_method') {
            try {
                $id             = (int) ($_POST['id'] ?? 0);
                $method_name    = trim($_POST['method_name'] ?? '');
                $display_name   = trim($_POST['display_name'] ?? '');
                $description    = $_POST['description'] ?? '';
                $instructions   = $_POST['instructions'] ?? '';
                $account_number = trim($_POST['account_number'] ?? '');
                $is_active      = isset($_POST['is_active']) ? 1 : 0;
                $sort_order     = (int) ($_POST['sort_order'] ?? 1);
                $card_class     = trim($_POST['card_class'] ?? '');
                $color_class    = trim($_POST['color_class'] ?? '');

                // Validate required fields
                if (empty($method_name)) {
                    throw new Exception('Method name is required and cannot be empty.');
                }

                if (empty($display_name)) {
                    throw new Exception('Display name is required and cannot be empty.');
                }

                if ($id > 0) {
                    // Update existing method - no updated_at column
                    $stmt = $conn->prepare("UPDATE donation_methods SET method_name = ?, display_name = ?, description = ?, instructions = ?, account_number = ?, is_active = ?, sort_order = ?, card_class = ?, color_class = ? WHERE id = ?");
                    $stmt->bind_param("ssssssissi", $method_name, $display_name, $description, $instructions, $account_number, $is_active, $sort_order, $card_class, $color_class, $id);
                } else {
                    // Create new method
                    $stmt = $conn->prepare("INSERT INTO donation_methods (method_name, display_name, description, instructions, account_number, is_active, sort_order, card_class, color_class) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("ssssssiis", $method_name, $display_name, $description, $instructions, $account_number, $is_active, $sort_order, $card_class, $color_class);
                }

                if ($stmt && $stmt->execute()) {
                    $message = 'Payment method saved successfully!';
                } else {
                    $error = 'Error saving payment method: ' . ($stmt ? $stmt->error : $conn->error);
                }
                if ($stmt) {
                    $stmt->close();
                }

            } catch (Exception $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }

        if ($action === 'delete_method') {
            try {
                $id = (int) ($_POST['id'] ?? 0);

                if ($id <= 0) {
                    throw new Exception('Invalid payment method ID provided.');
                }

                $stmt = $conn->prepare("DELETE FROM donation_methods WHERE id = ?");
                $stmt->bind_param("i", $id);

                if ($stmt->execute()) {
                    $message = 'Payment method deleted successfully!';
                } else {
                    throw new Exception('Database error: ' . $stmt->error);
                }
                $stmt->close();
            } catch (Exception $e) {
                $error = 'Error deleting payment method: ' . $e->getMessage();
            }
        }

        if ($action === 'save_bank_info') {
            try {
                $id              = (int) ($_POST['id'] ?? 0);
                $bank_name       = trim($_POST['bank_name'] ?? '');
                $account_number  = trim($_POST['account_number'] ?? '');
                $account_name    = trim($_POST['account_name'] ?? '');
                $bank_logo       = trim($_POST['bank_logo'] ?? '');
                $branch_info     = trim($_POST['branch_info'] ?? '');
                $swift_code      = trim($_POST['swift_code'] ?? '');
                $additional_info = trim($_POST['additional_info'] ?? '');
                $is_active       = isset($_POST['is_active']) ? 1 : 0;

                // Validate required fields
                if (empty($bank_name) || empty($account_number) || empty($account_name)) {
                    throw new Exception('Bank name, account number, and account name are required fields.');
                }

                if ($id > 0) {
                    // Update existing bank info
                    $stmt = $conn->prepare("UPDATE donation_bank_info SET bank_name = ?, account_number = ?, account_name = ?, bank_logo = ?, branch_info = ?, swift_code = ?, additional_info = ?, is_active = ? WHERE id = ?");
                    $stmt->bind_param("sssssssii", $bank_name, $account_number, $account_name, $bank_logo, $branch_info, $swift_code, $additional_info, $is_active, $id);
                } else {
                    // Create new bank info
                    $stmt = $conn->prepare("INSERT INTO donation_bank_info (bank_name, account_number, account_name, bank_logo, branch_info, swift_code, additional_info, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("sssssssi", $bank_name, $account_number, $account_name, $bank_logo, $branch_info, $swift_code, $additional_info, $is_active);
                }

                if ($stmt->execute()) {
                    $message = 'Bank information saved successfully!';
                } else {
                    throw new Exception('Database error: ' . $stmt->error);
                }
                $stmt->close();
            } catch (Exception $e) {
                $error = 'Error saving bank information: ' . $e->getMessage();
            }
        }

        if ($action === 'delete_bank') {
            try {
                $id = (int) ($_POST['id'] ?? 0);

                if ($id <= 0) {
                    throw new Exception('Invalid bank account ID provided.');
                }

                $stmt = $conn->prepare("DELETE FROM donation_bank_info WHERE id = ?");
                $stmt->bind_param("i", $id);

                if ($stmt->execute()) {
                    $message = 'Bank account deleted successfully!';
                } else {
                    throw new Exception('Database error: ' . $stmt->error);
                }
                $stmt->close();
            } catch (Exception $e) {
                $error = 'Error deleting bank account: ' . $e->getMessage();
            }
        }
    }

    // Insert default content if tables are empty
    $content_check = $conn->query("SELECT COUNT(*) as count FROM donation_content");
    if ($content_check && $content_check->fetch_assoc()['count'] == 0) {
        $default_content = [
            ['hero', 'Make a Difference Today', 'Your donation helps us transform lives and build stronger communities', 'Every contribution, no matter the size, creates lasting impact. Join us in our mission to provide education, healthcare, and opportunities to those who need it most.', 'assets/images/smile.jpg', 'Learn More', '#impact', 1, 1, 'Donate to Sauti Yetu Foundation | Make a Difference', 'Support our mission to transform communities through education, healthcare, and empowerment programs.'],
            ['bank_section', 'Donate Funds', 'Direct Bank Transfer', 'You can make direct donations to our bank account using the details below or through mobile money services.', '../assets/images/nmb.jpeg', null, null, 1, 2, null, null],
            ['mobile_section', 'Mobile Money Donations', 'HOW TO DONATE USING MOBILE NETWORKS', 'Choose your preferred mobile money provider and follow the simple steps to make your donation.', null, null, null, 1, 3, null, null],
            ['impact_section', 'Your Impact', 'See how your donations are making a difference', 'Since our founding, we have been able to achieve remarkable milestones thanks to generous donors like you.', 'assets/images/teach.jpg', 'View Programs', 'programs.php', 1, 4, null, null],
            ['cta_section', 'Ready to Make a Difference?', 'Join thousands of donors supporting our mission', 'Your donation today will help us continue providing essential services and creating opportunities for those who need them most.', null, 'Contact Us', 'contact.php', 1, 5, null, null],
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
            ['halopesa', 'HaloPesa', 'Jinsi Ya Kulipia', "Dial *150*88#\nSelect 4 > Bank Transfer\nSelect 2 > NMB Bank\nAccount No. 51710082625\nEnter Amount\nEnter PIN\nConfirm Transaction", '51710082625', 1, 4, 'd-front4', 'halopesa'],
        ];

        foreach ($default_methods as $method) {
            $stmt = $conn->prepare("INSERT INTO donation_methods (method_name, display_name, description, instructions, account_number, is_active, sort_order, card_class, color_class) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssiiss", $method[0], $method[1], $method[2], $method[3], $method[4], $method[5], $method[6], $method[7], $method[8]);
            $stmt->execute();
            $stmt->close();
        }
    }

    // Insert default bank accounts if table is empty
    $bank_check = $conn->query("SELECT COUNT(*) as count FROM donation_bank_info");
    if ($bank_check && $bank_check->fetch_assoc()['count'] == 0) {
        $default_banks = [
            ['NMB Bank', '51710082625', 'Sauti Yetu Foundation', '', 'Dar es Salaam Branch', 'NMIBTZTZ', 'Primary donation account for all contributions', 1],
            ['CRDB Bank', '0152501234567', 'Sauti Yetu Foundation', '', 'Mwanza Branch', 'CORUTZTZ', 'Alternative donation account', 1],
        ];

        foreach ($default_banks as $bank) {
            $stmt = $conn->prepare("INSERT INTO donation_bank_info (bank_name, account_number, account_name, bank_logo, branch_info, swift_code, additional_info, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssi", $bank[0], $bank[1], $bank[2], $bank[3], $bank[4], $bank[5], $bank[6], $bank[7]);
            $stmt->execute();
            $stmt->close();
        }
    }

    // Get all content sections
    $content_sections = [];
    $content_query    = "SELECT * FROM donation_content ORDER BY section_name";
    $content_result   = $conn->query($content_query);
    if ($content_result && $content_result->num_rows > 0) {
        while ($row = $content_result->fetch_assoc()) {
            $content_sections[] = $row;
        }
    }

    // Get all payment methods
    $payment_methods = [];
    $methods_query   = "SELECT * FROM donation_methods ORDER BY sort_order, id";
    $methods_result  = $conn->query($methods_query);
    if ($methods_result && $methods_result->num_rows > 0) {
        while ($row = $methods_result->fetch_assoc()) {
            $payment_methods[] = $row;
        }
    }

    // Get all bank accounts
    $bank_accounts = [];
    $bank_query    = "SELECT * FROM donation_bank_info ORDER BY id";
    $bank_result   = $conn->query($bank_query);
    if ($bank_result && $bank_result->num_rows > 0) {
        while ($row = $bank_result->fetch_assoc()) {
            $bank_accounts[] = $row;
        }
    }

    // Include admin head component (opens <html>, <body>, and #main-wrapper)
    include_once 'components/head.php';
?>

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
                    <strong>Success!</strong>                                              <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="close" data-dismiss="alert">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Error!</strong>                                            <?php echo htmlspecialchars($error); ?>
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
                                            <a class="nav-link active" data-toggle="tab" href="#content-sections" role="tab">
                                                <i class="fa fa-file-text-o"></i> Page Content Sections
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" data-toggle="tab" href="#payment-methods" role="tab">
                                                <i class="fa fa-credit-card"></i> Payment Methods & Bank Settings
                                            </a>
                                        </li>
                                    </ul>

                                    <div class="tab-content">
                                        <!-- Content Sections Tab -->
                                        <div class="tab-pane fade show active" id="content-sections" role="tabpanel">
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
                                                                                <span class="badge                                                                                                   <?php echo $section['is_active'] ? 'badge-success' : 'badge-warning'; ?>">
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
                                        <div class="tab-pane fade show active" id="payment-methods" role="tabpanel">
                                            <div class="row">
                                                <!-- Payment Methods Section -->
                                                <div class="col-md-6">
                                                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                                                        <h1 class="h4">Payment Methods Management</h1>
                                                        <div class="btn-toolbar mb-2 mb-md-0">
                                                            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#methodModal">
                                                                <i class="fa fa-plus"></i> Add New Method
                                                            </button>
                                                        </div>
                                                    </div>

                                                    <!-- Payment Methods Table -->
                                                    <div class="card">
                                                        <div class="card-header">
                                                            <h5 class="mb-0">Mobile Payment Methods</h5>
                                                        </div>
                                                        <div class="card-body">
                                                            <div class="table-responsive">
                                                                <table class="table table-striped" id="methodsTable">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>Method</th>
                                                                            <th>Display Name</th>
                                                                            <th>Account Number</th>
                                                                            <th>Status</th>
                                                                            <th>Actions</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        <?php foreach ($payment_methods as $method): ?>
                                                                        <tr>
                                                                            <td>
                                                                                <span class="badge badge-info"><?php echo htmlspecialchars($method['method_name'] ?? ''); ?></span>
                                                                            </td>
                                                                            <td><?php echo htmlspecialchars($method['display_name'] ?? ''); ?></td>
                                                                            <td><?php echo htmlspecialchars($method['account_number'] ?? ''); ?></td>
                                                                            <td>
                                                                                <span class="badge <?php echo $method['is_active'] ? 'badge-success' : 'badge-warning'; ?>">
                                                                                    <?php echo $method['is_active'] ? 'Active' : 'Inactive'; ?>
                                                                                </span>
                                                                            </td>
                                                                            <td>
                                                                                <button class="btn btn-sm btn-primary edit-method-btn"
                                                                                        data-id="<?php echo $method['id']; ?>">
                                                                                    <i class="fa fa-edit"></i>
                                                                                </button>
                                                                                <button class="btn btn-sm btn-danger"
                                                                                        onclick="deletePaymentMethod(<?php echo $method['id']; ?>)">
                                                                                    <i class="fa fa-trash"></i>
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

                                                <!-- Bank Account Information Section -->
                                                <div class="col-md-6">
                                                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                                                        <h1 class="h4">Bank Account Information</h1>
                                                        <div class="btn-toolbar mb-2 mb-md-0">
                                                            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#bankModal">
                                                                <i class="fa fa-plus"></i> Add Bank Account
                                                            </button>
                                                        </div>
                                                    </div>

                                                    <div class="card">
                                                        <div class="card-header">
                                                            <h5 class="card-title mb-0">Bank Accounts</h5>
                                                        </div>
                                                        <div class="card-body">
                                                            <div class="table-responsive">
                                                                <table class="table table-striped table-bordered">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>Bank Name</th>
                                                                            <th>Account Number</th>
                                                                            <th>Account Name</th>
                                                                            <th>Status</th>
                                                                            <th>Actions</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        <?php foreach ($bank_accounts as $bank): ?>
                                                                        <tr>
                                                                            <td>
                                                                                <?php if ($bank['bank_logo']): ?>
                                                                                    <img src="<?php echo htmlspecialchars($bank['bank_logo']); ?>"
                                                                                         alt="<?php echo htmlspecialchars($bank['bank_name'] ?: ''); ?>"
                                                                                         class="bank-logo mr-2" style="width: 24px; height: 24px;">
                                                                                <?php endif; ?>
                                                                                <?php echo htmlspecialchars($bank['bank_name'] ?: ''); ?>
                                                                            </td>
                                                                            <td><?php echo htmlspecialchars($bank['account_number'] ?: ''); ?></td>
                                                                            <td><?php echo htmlspecialchars($bank['account_name'] ?: ''); ?></td>
                                                                            <td>
                                                                                <span class="badge <?php echo $bank['is_active'] ? 'badge-success' : 'badge-danger'; ?>">
                                                                                    <?php echo $bank['is_active'] ? 'Active' : 'Inactive'; ?>
                                                                                </span>
                                                                            </td>
                                                                            <td>
                                                                                <button class="btn btn-primary btn-sm edit-bank-btn"
                                                                                        data-id="<?php echo $bank['id']; ?>">
                                                                                    <i class="fa fa-pencil"></i>
                                                                                </button>
                                                                                <button class="btn btn-danger btn-sm"
                                                                                        onclick="deleteBankAccount(<?php echo $bank['id']; ?>)">
                                                                                    <i class="fa fa-trash"></i>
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

                                            <!-- Payment Methods Preview -->
                                            <div class="row mt-4">
                                                <div class="col-12">
                                                    <div class="card">
                                                        <div class="card-header">
                                                            <h5 class="mb-0">Payment Methods Preview</h5>
                                                        </div>
                                                        <div class="card-body">
                                                            <div class="row">
                                                                <?php foreach ($payment_methods as $method): ?>
<?php if ($method['is_active']): ?>
                                                                    <div class="col-lg-6 col-xl-3 mb-3">
                                                                        <div class="card h-100 text-white <?php echo htmlspecialchars($method['card_class'] ?? ''); ?>"
                                                                            style="background: linear-gradient(135deg,
                                                                                <?php
                                                                                    switch ($method['color_class'] ?? '') {
                                                                                        case 'm-pesa':echo '#00a651, #007a3d';
                                                                                            break;
                                                                                        case 'airtel':echo '#ff0000, #cc0000';
                                                                                            break;
                                                                                        case 'tigo':echo '#00b8d4, #0288d1';
                                                                                            break;
                                                                                        case 'halopesa':echo '#ff9800, #f57c00';
                                                                                            break;
                                                                                        default: echo '#6c757d, #495057';
                                                                                }
                                                                                ?>);">
                                                                            <div class="card-body">
                                                                                <h6 class="card-title"><?php echo htmlspecialchars($method['display_name'] ?? ''); ?></h6>
                                                                                <p class="card-text small"><?php echo htmlspecialchars($method['description'] ?? ''); ?></p>
                                                                                <div class="instructions">
                                                                                    <?php
                                                                                        $instructions = explode("\n", $method['instructions'] ?? '');
                                                                                        foreach (array_slice($instructions, 0, 3) as $instruction):
                                                                                        if (trim($instruction)): ?>
	                                                                                            <p class="mb-0 small"><?php echo htmlspecialchars($instruction); ?></p>
	                                                                                        <?php endif;
                                                                                            endforeach; ?>
<?php if (count($instructions) > 3): ?>
                                                                                        <p class="mb-0 small">...</p>
                                                                                    <?php endif; ?>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                    <?php endif; ?>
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
                </div>
            </div>
            <!-- #/ container -->
        </div>
        <!--**********************************
            Content body end
        ***********************************-->

        <!-- Content Section Modal -->
        <div class="modal fade" id="contentModal">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <form method="POST" id="contentForm">
                        <input type="hidden" name="action" value="update_content">
                        <input type="hidden" name="id" id="contentId" value="0">

                        <div class="modal-header">
                            <h5 class="modal-title" id="contentModalTitle">Add Content Section</h5>
                            <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                        </div>
                        <div class="modal-body">
                            <div class="basic-form">
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="sectionName">Section Name</label>
                                        <select class="form-control" name="section_name" id="sectionName" required>
                                            <option value="hero">Hero Section</option>
                                            <option value="bank_section">Bank Section</option>
                                            <option value="mobile_section">Mobile Section</option>
                                            <option value="impact_section">Impact Section</option>
                                            <option value="cta_section">CTA Section</option>
                                        </select>
                                    </div>
                                    <div class="form-group col-md-3">
                                        <label for="sortOrder">Sort Order</label>
                                        <input type="number" class="form-control" name="sort_order" id="sortOrder" value="1" min="1">
                                    </div>
                                    <div class="form-group col-md-3">
                                        <div class="form-check mt-4 pt-2">
                                            <input class="form-check-input" type="checkbox" name="is_active" id="isActive" checked>
                                            <label class="form-check-label" for="isActive">Active</label>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="title">Title</label>
                                    <input type="text" class="form-control" name="title" id="title">
                                </div>

                                <div class="form-group">
                                    <label for="subtitle">Subtitle</label>
                                    <input type="text" class="form-control" name="subtitle" id="subtitle">
                                </div>

                                <div class="form-group">
                                    <label for="content">Content</label>
                                    <textarea class="form-control summernote" name="content" id="content" rows="4"></textarea>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="imageUrl">Image URL</label>
                                        <input type="text" class="form-control" name="image_url" id="imageUrl" placeholder="assets/images/example.jpg">
                                    </div>
                                    <div class="form-group col-md-3">
                                        <label for="buttonText">Button Text</label>
                                        <input type="text" class="form-control" name="button_text" id="buttonText">
                                    </div>
                                    <div class="form-group col-md-3">
                                        <label for="buttonLink">Button Link</label>
                                        <input type="text" class="form-control" name="button_link" id="buttonLink">
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="metaTitle">Meta Title (SEO)</label>
                                    <input type="text" class="form-control" name="meta_title" id="metaTitle">
                                </div>

                                <div class="form-group">
                                    <label for="metaDescription">Meta Description (SEO)</label>
                                    <textarea class="form-control" name="meta_description" id="metaDescription" rows="2"></textarea>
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

        <!-- Payment Method Modal -->
        <div class="modal fade" id="methodModal">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <form method="POST" id="methodForm">
                        <input type="hidden" name="action" value="save_method">
                        <input type="hidden" name="id" id="methodId" value="0">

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
                                            <input class="form-check-input" type="checkbox" name="is_active" id="methodActive" checked>
                                            <label class="form-check-label" for="methodActive">Active</label>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="sortOrder">Sort Order</label>
                                        <input type="number" class="form-control" name="sort_order" id="sortOrder" value="0">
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

        <!-- Bank Modal -->
        <div class="modal fade" id="bankModal">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <form method="POST" id="bankForm">
                        <input type="hidden" name="action" value="save_bank_info">
                        <input type="hidden" name="id" id="bankId" value="0">

                        <div class="modal-header">
                            <h5 class="modal-title" id="bankModalTitle">Add Bank Account</h5>
                            <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                        </div>
                        <div class="modal-body">
                            <div class="basic-form">
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="bankName">Bank Name *</label>
                                        <input type="text" class="form-control" name="bank_name" id="bankName" required>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="bankAccountNumber">Account Number *</label>
                                        <input type="text" class="form-control" name="account_number" id="bankAccountNumber" required>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="bankAccountName">Account Name *</label>
                                        <input type="text" class="form-control" name="account_name" id="bankAccountName" required>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="bankLogo">Bank Logo URL</label>
                                        <input type="url" class="form-control" name="bank_logo" id="bankLogo"
                                               placeholder="https://example.com/logo.png">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="branchInfo">Branch Information</label>
                                        <input type="text" class="form-control" name="branch_info" id="branchInfo"
                                               placeholder="Branch name or location">
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="swiftCode">SWIFT Code</label>
                                        <input type="text" class="form-control" name="swift_code" id="swiftCode"
                                               placeholder="For international transfers">
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="additionalInfo">Additional Information</label>
                                    <textarea class="form-control" name="additional_info" id="additionalInfo" rows="3"
                                              placeholder="Any additional notes or instructions"></textarea>
                                </div>

                                <div class="form-group">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="bankActive" checked>
                                        <label class="form-check-label" for="bankActive">
                                            Active (Display this bank account to donors)
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save Bank Account</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    <?php include_once 'components/footer.php'; ?>

    <!-- Custom Page Scripts -->
    <script>
    $(document).ready(function() {
        // Tab persistence - remember active tab after page refresh
        var activeTab = localStorage.getItem('activeDonationsTab');
        if (activeTab) {
            $('.nav-tabs a[href="' + activeTab + '"]').tab('show');
        }
        
        // Save active tab to localStorage when tab is clicked
        $('.nav-tabs a').on('shown.bs.tab', function (e) {
            localStorage.setItem('activeDonationsTab', $(e.target).attr('href'));
        });

        // Wait for all scripts to load
        setTimeout(function() {
            // Initialize DataTable
            if ($.fn.DataTable) {
                $('#contentTable').DataTable({
                    "pageLength": 25,
                    "ordering": true,
                    "order": [[3, 'desc']],
                    "responsive": true
                });

                // Initialize methods table if it exists
                $('#methodsTable').DataTable({
                    "pageLength": 25,
                    "ordering": true,
                    "order": [[4, 'asc']],
                    "responsive": true
                });

                // Initialize bank accounts table if it exists
                $('.zero-configuration').DataTable({
                    "pageLength": 25,
                    "ordering": true,
                    "responsive": true
                });
            }

            // Initialize Summernote - wait for Bootstrap to load
            if ($.fn.summernote) {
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
            }
        }, 500);

        // Edit content button
        $(document).on('click', '.edit-content-btn', function() {
            const id = $(this).data('id');

            // Find the content data
            const contentData =                                <?php echo json_encode($content_sections); ?>;
            const content = contentData.find(c => c.id == id);

            if (content) {
                $('#contentModalTitle').text('Edit Content Section');
                $('#contentId').val(content.id);
                $('#sectionName').val(content.section_name).prop('disabled', true);
                $('#title').val(content.title || '');
                $('#subtitle').val(content.subtitle || '');
                if ($.fn.summernote) {
                    $('#content').summernote('code', content.content || '');
                }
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
        $(document).on('click', '.edit-method-btn', function() {
            const id = $(this).data('id');

            // Find the method data
            const methodData =                               <?php echo json_encode($payment_methods); ?>;
            const method = methodData.find(m => m.id == id);

            if (method) {
                $('#methodModalTitle').text('Edit Payment Method');
                $('#methodId').val(method.id);
                $('#methodName').val(method.method_name || '');
                $('#displayName').val(method.display_name || '');
                $('#methodDescription').val(method.description || '');
                $('#instructions').val(method.instructions || '');
                $('#accountNumber').val(method.account_number || '');
                $('#sortOrder').val(method.sort_order || 0);
                $('#methodActive').prop('checked', method.is_active == 1);
                $('#cardClass').val(method.card_class || 'd-front');
                $('#colorClass').val(method.color_class || 'm-pesa');

                $('#methodModal').modal('show');
            }
        });

        // Edit bank account button
        $(document).on('click', '.edit-bank-btn', function() {
            const id = $(this).data('id');

            // Find the bank data
            const bankData =                             <?php echo json_encode($bank_accounts); ?>;
            const bank = bankData.find(b => b.id == id);

            if (bank) {
                $('#bankModalTitle').text('Edit Bank Account');
                $('#bankId').val(bank.id);
                $('#bankName').val(bank.bank_name || '');
                $('#bankAccountNumber').val(bank.account_number || '');
                $('#bankAccountName').val(bank.account_name || '');
                $('#bankLogo').val(bank.bank_logo || '');
                $('#branchInfo').val(bank.branch_info || '');
                $('#swiftCode').val(bank.swift_code || '');
                $('#additionalInfo').val(bank.additional_info || '');
                $('#bankActive').prop('checked', bank.is_active == 1);

                $('#bankModal').modal('show');
            }
        });

        // Reset forms when modals are closed
        $('#contentModal').on('hidden.bs.modal', function() {
            $('#contentModalTitle').text('Add Content Section');
            $('#contentForm')[0].reset();
            $('#contentId').val(0);
            $('#sectionName').prop('disabled', false);
            if ($.fn.summernote) {
                $('.summernote').summernote('code', '');
            }
        });

        $('#methodModal').on('hidden.bs.modal', function() {
            $('#methodModalTitle').text('Add Payment Method');
            $('#methodForm')[0].reset();
            $('#methodId').val(0);
        });

        $('#bankModal').on('hidden.bs.modal', function() {
            $('#bankModalTitle').text('Add Bank Account');
            $('#bankForm')[0].reset();
            $('#bankId').val(0);
        });
    });

    // Delete bank account function
    function deleteBankAccount(id) {
        if (confirm('Are you sure you want to delete this bank account? This action cannot be undone.')) {
            // Create a form and submit it
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';

            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'delete_bank';

            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'id';
            idInput.value = id;

            form.appendChild(actionInput);
            form.appendChild(idInput);
            document.body.appendChild(form);
            form.submit();
        }
    }

    function deletePaymentMethod(id) {
        if (confirm('Are you sure you want to delete this payment method? This action cannot be undone.')) {
            // Create a form and submit it
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';

            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'delete_method';

            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'id';
            idInput.value = id;

            form.appendChild(actionInput);
            form.appendChild(idInput);
            document.body.appendChild(form);
            form.submit();
        }
    }
    </script>

    <style>
    /* Tab styling identical to settings page */
    .nav-tabs .nav-link {
        border-radius: 8px 8px 0 0;
        transition: all 0.15s ease-in-out;
    }
    
    .nav-tabs .nav-link.active {
        background-color: #667eea;
        color: white;
        border-color: #667eea;
    }
    
    .nav-tabs .nav-link:hover:not(.active) {
        background-color: rgba(102, 126, 234, 0.1);
        border-color: transparent;
    }
    
    /* Tab content styling */
    .tab-content {
        background: #fff;
        border: 1px solid #dee2e6;
        border-top: none;
        border-radius: 0 0 0.375rem 0.375rem;
        padding: 1.5rem;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }
    
    .tab-pane {
        min-height: 400px;
    }

    /* Card styling enhancements */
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

    /* Enhanced button styling */
    .btn-sm {
        padding: 0.375rem 0.75rem;
        font-size: 0.875rem;
        border-radius: 0.25rem;
    }
    
    .btn-primary {
        background-color: #667eea;
        border-color: #667eea;
    }
    
    .btn-primary:hover {
        background-color: #5a6fd8;
        border-color: #5a6fd8;
    }
    
    /* Badge styling */
    .badge {
        font-size: 0.75rem;
        padding: 0.375rem 0.5rem;
        border-radius: 0.25rem;
    }
    
    .badge-primary {
        background-color: #667eea;
    }
    
    .badge-info {
        background-color: #17a2b8;
    }
    
    /* Table styling improvements */
    .table th {
        font-weight: 600;
        color: #495057;
        border-bottom: 2px solid #dee2e6;
        background-color: #f8f9fa;
    }
    
    .table td {
        vertical-align: middle;
    }
    
    /* Modal styling */
    .modal-header {
        background-color: #667eea;
        color: white;
        border-radius: 0.375rem 0.375rem 0 0;
    }
    
    .modal-header .close {
        color: white;
        opacity: 0.8;
    }
    
    .modal-header .close:hover {
        opacity: 1;
    }
    </style>


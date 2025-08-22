<?php
/**
 * Donation Page Content Management
 * Admin interface for managing dynamic content on the donation page
 */

// Include database configuration
require_once dirname(__DIR__, 2) . '/app/database/config.php';

// Start session for authentication (add your auth check here)
session_start();

$conn = get_db_connection();
$message = '';
$error = '';

// Create donation_content table if it doesn't exist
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
            $stmt = $conn->prepare("UPDATE donation_content SET title = ?, subtitle = ?, content = ?, image_url = ?, button_text = ?, button_link = ?, is_active = ?, sort_order = ?, meta_title = ?, meta_description = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("sssssssissi", $title, $subtitle, $content, $image_url, $button_text, $button_link, $is_active, $sort_order, $meta_title, $meta_description, $id);
        } else {
            // Create new content
            $stmt = $conn->prepare("INSERT INTO donation_content (section_name, title, subtitle, content, image_url, button_text, button_link, is_active, sort_order, meta_title, meta_description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE title = VALUES(title), subtitle = VALUES(subtitle), content = VALUES(content), image_url = VALUES(image_url), button_text = VALUES(button_text), button_link = VALUES(button_link), is_active = VALUES(is_active), sort_order = VALUES(sort_order), meta_title = VALUES(meta_title), meta_description = VALUES(meta_description)");
            $stmt->bind_param("sssssssssss", $section_name, $title, $subtitle, $content, $image_url, $button_text, $button_link, $is_active, $sort_order, $meta_title, $meta_description);
        }
        
        if ($stmt->execute()) {
            $message = 'Content updated successfully!';
        } else {
            $error = 'Error updating content: ' . $stmt->error;
        }
        $stmt->close();
    }
}

// Get all content sections
$content_sections = [];
$content_query = "SELECT * FROM donation_content ORDER BY sort_order, section_name";
$content_result = $conn->query($content_query);
if ($content_result && $content_result->num_rows > 0) {
    while ($row = $content_result->fetch_assoc()) {
        $content_sections[] = $row;
    }
}

// Insert default content if no content exists
if (empty($content_sections)) {
    $default_content = [
        ['hero', 'Make a Difference Today', 'Your donation helps us transform lives and build stronger communities', 'Every contribution, no matter the size, creates lasting impact. Join us in our mission to provide education, healthcare, and opportunities to those who need it most.', 'assets/images/smile.jpg', 'Learn More', '#impact', 1, 1, 'Donate to Sauti Yetu Foundation | Make a Difference', 'Support our mission to transform communities through education, healthcare, and empowerment programs.'],
        ['bank_section', 'Donate Funds', 'Direct Bank Transfer', 'You can make direct donations to our bank account using the details below or through mobile money services.', 'assets/images/nmb.jpeg', null, null, 1, 2, null, null],
        ['mobile_section', 'Mobile Money Donations', 'HOW TO DONATE USING MOBILE NETWORKS', 'Choose your preferred mobile money provider and follow the simple steps to make your donation.', null, null, null, 1, 3, null, null],
        ['impact_section', 'Your Impact', 'See how your donations are making a difference', 'Since our founding, we have been able to achieve remarkable milestones thanks to generous donors like you.', 'assets/images/teach.jpg', 'View Programs', 'programs.php', 1, 4, null, null],
        ['cta_section', 'Ready to Make a Difference?', 'Join thousands of donors supporting our mission', 'Your donation today will help us continue providing essential services and creating opportunities for those who need them most.', null, 'Contact Us', 'contact.php', 1, 5, null, null]
    ];

    foreach ($default_content as $content) {
        $stmt = $conn->prepare("INSERT INTO donation_content (section_name, title, subtitle, content, image_url, button_text, button_link, is_active, sort_order, meta_title, meta_description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssssisss", $content[0], $content[1], $content[2], $content[3], $content[4], $content[5], $content[6], $content[7], $content[8], $content[9], $content[10]);
        $stmt->execute();
        $stmt->close();
    }
    
    // Refresh the content sections
    $content_result = $conn->query($content_query);
    if ($content_result && $content_result->num_rows > 0) {
        while ($row = $content_result->fetch_assoc()) {
            $content_sections[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donation Page Content Management - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="contacts.php">
                                <i class="fas fa-envelope"></i> Contact Messages
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="donations.php">
                                <i class="fas fa-heart"></i> Donations
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="donation-content.php">
                                <i class="fas fa-edit"></i> Donation Page Content
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="donation-methods.php">
                                <i class="fas fa-credit-card"></i> Payment Methods
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="bank-settings.php">
                                <i class="fas fa-university"></i> Bank Settings
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="donation-page-settings.php">
                                <i class="fas fa-cogs"></i> Page Settings
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../donate.php" target="_blank">
                                <i class="fas fa-external-link-alt"></i> View Donation Page
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Donation Page Content Management</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addContentModal">
                            <i class="fas fa-plus"></i> Add New Section
                        </button>
                    </div>
                </div>

                <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Content Sections Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Content Sections</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped" id="contentTable">
                                <thead>
                                    <tr>
                                        <th>Section</th>
                                        <th>Title</th>
                                        <th>Status</th>
                                        <th>Sort Order</th>
                                        <th>Last Updated</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($content_sections as $section): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars($section['section_name']); ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars($section['title'] ?? ''); ?></td>
                                        <td>
                                            <span class="badge <?php echo $section['is_active'] ? 'bg-success' : 'bg-warning'; ?>">
                                                <?php echo $section['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td><?php echo $section['sort_order']; ?></td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($section['updated_at'])); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary edit-content-btn" 
                                                    data-id="<?php echo $section['id']; ?>">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Add/Edit Content Modal -->
    <div class="modal fade" id="addContentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="contentForm">
                    <input type="hidden" name="action" value="update_content">
                    <input type="hidden" name="id" id="contentId" value="0">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Add New Content Section</h5>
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

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.js"></script>

    <script>
    $(document).ready(function() {
        // Initialize DataTable
        $('#contentTable').DataTable({
            "pageLength": 25,
            "ordering": true,
            "order": [[3, 'asc']]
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
                $('#modalTitle').text('Edit Content Section');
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
                
                $('#addContentModal').modal('show');
            }
        });

        // Reset form when modal is closed
        $('#addContentModal').on('hidden.bs.modal', function() {
            $('#modalTitle').text('Add New Content Section');
            $('#contentForm')[0].reset();
            $('#contentId').val(0);
            $('#sectionName').prop('disabled', false);
            $('.summernote').summernote('code', '');
        });
    });
    </script>
</body>
</html>



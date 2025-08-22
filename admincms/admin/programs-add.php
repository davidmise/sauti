<?php
/**
 * Programs Management - Add/Edit Program
 * Sauti Yetu Foundation Admin Panel
 */

// Include authentication first
require_once 'auth.php';
// Then config and DB
require_once 'config.php';
require_once dirname(dirname(__DIR__)) . '/app/database/config.php';

// Check authentication
if (!is_admin_authenticated()) {
    header('Location: login.php');
    exit;
}

$conn = get_db_connection();
$edit_mode = isset($_GET['id']) && is_numeric($_GET['id']);
$program_id = $edit_mode ? (int)$_GET['id'] : null;
$program_data = [];

// Get program data for editing
if ($edit_mode) {
    $stmt = $conn->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->bind_param("i", $program_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $program_data = $result->fetch_assoc();
    $stmt->close();
    
    if (!$program_data) {
        header('Location: programs.php');
        exit;
    }
}

// Get the next display order for new programs
$next_order = 1;
if (!$edit_mode) {
    $result = $conn->query("SELECT MAX(display_order) as max_order FROM services");
    if ($result) {
        $row = $result->fetch_assoc();
        $next_order = ((int)$row['max_order']) + 1;
    }
}

// Common Font Awesome icon classes for programs
$icon_options = [
    'fa-solid fa-user-graduate' => 'Education/Graduate',
    'fa-solid fa-user-doctor' => 'Health/Medical',
    'fa-solid fa-wheelchair' => 'Accessibility/Disability',
    'fa-solid fa-scale-balanced' => 'Legal/Justice',
    'fa-solid fa-user-tie' => 'Employment/Business',
    'fa-regular fa-handshake' => 'Partnership/Collaboration',
    'fa-solid fa-heart' => 'Care/Support',
    'fa-solid fa-users' => 'Community/Group',
    'fa-solid fa-home' => 'Housing/Shelter',
    'fa-solid fa-leaf' => 'Environment/Green',
    'fa-solid fa-child' => 'Children/Youth',
    'fa-solid fa-female' => 'Women/Gender',
    'fa-solid fa-utensils' => 'Food/Nutrition',
    'fa-solid fa-book' => 'Education/Learning',
    'fa-solid fa-laptop' => 'Technology/Digital',
    'fa-solid fa-microphone' => 'Advocacy/Voice',
    'fa-solid fa-running' => 'Sports/Recreation',
    'fa-solid fa-paint-brush' => 'Arts/Creative',
    'fa-solid fa-tools' => 'Skills/Vocational',
    'fa-solid fa-globe' => 'Global/International'
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $icon_class = trim($_POST['icon_class'] ?? '');
    $display_order = (int)($_POST['display_order'] ?? $next_order);
    
    // Validation
    $errors = [];
    if (empty($title)) $errors[] = "Title is required.";
    if (empty($description)) $errors[] = "Description is required.";
    if (empty($icon_class)) $errors[] = "Icon class is required.";
    
    // Validate display order uniqueness
    $order_check_sql = $edit_mode 
        ? "SELECT id FROM services WHERE display_order = ? AND id != ?" 
        : "SELECT id FROM services WHERE display_order = ?";
    $order_stmt = $conn->prepare($order_check_sql);
    
    if ($edit_mode) {
        $order_stmt->bind_param("ii", $display_order, $program_id);
    } else {
        $order_stmt->bind_param("i", $display_order);
    }
    
    $order_stmt->execute();
    $order_result = $order_stmt->get_result();
    if ($order_result->fetch_assoc()) {
        $errors[] = "Display order $display_order is already used by another program.";
    }
    $order_stmt->close();
    
    // If no errors, save to database
    if (empty($errors)) {
        if ($edit_mode) {
            // Update existing program
            $stmt = $conn->prepare("UPDATE services SET title=?, description=?, icon_class=?, display_order=? WHERE id=?");
            $stmt->bind_param("sssii", $title, $description, $icon_class, $display_order, $program_id);
        } else {
            // Insert new program
            $stmt = $conn->prepare("INSERT INTO services (title, description, icon_class, display_order) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", $title, $description, $icon_class, $display_order);
        }
        
        if ($stmt->execute()) {
            $success_message = $edit_mode ? "Program updated successfully!" : "Program created successfully!";
            if (!$edit_mode) {
                $program_id = $conn->insert_id;
            }
        } else {
            $errors[] = "Database error: " . $conn->error;
        }
        $stmt->close();
    }
}

$conn->close();

// Page variables
$page_title = ($edit_mode ? "Edit Program" : "Add New Program") . " - " . ADMIN_TITLE;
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
                    <li class="breadcrumb-item"><a href="programs.php">Programs Management</a></li>
                    <li class="breadcrumb-item active"><?php echo $edit_mode ? 'Edit Program' : 'Add New Program'; ?></li>
                </ol>
            </div>
        </div>

        <!-- Messages -->
        <?php if (isset($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>Success!</strong> <?php echo htmlspecialchars($success_message); ?>
            <a href="programs.php" class="alert-link">Back to Programs List</a>
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Please fix the following errors:</strong>
            <ul class="mb-0 mt-2">
                <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
        <?php endif; ?>

        <!-- Form -->
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="card-title">
                                <i class="fa fa-project-diagram"></i> 
                                <?php echo $edit_mode ? 'Edit Program' : 'Add New Program'; ?>
                            </h4>
                            <a href="programs.php" class="btn btn-secondary">
                                <i class="fa fa-arrow-left"></i> Back to List
                            </a>
                        </div>

                        <form method="POST" id="programForm">
                            <div class="form-group">
                                <label for="title"><strong>Program Title <span class="text-danger">*</span></strong></label>
                                <input type="text" class="form-control" id="title" name="title" 
                                       value="<?php echo htmlspecialchars($program_data['title'] ?? ''); ?>" 
                                       placeholder="e.g., Educational Support" required>
                                <small class="form-text text-muted">Keep it concise and descriptive</small>
                            </div>

                            <div class="form-group">
                                <label for="description"><strong>Description <span class="text-danger">*</span></strong></label>
                                <textarea class="form-control" id="description" name="description" rows="4" 
                                          placeholder="Describe what this program offers and how it helps people..." required><?php echo htmlspecialchars($program_data['description'] ?? ''); ?></textarea>
                                <small class="form-text text-muted">This will be displayed on the programs page</small>
                            </div>

                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label for="icon_class"><strong>Icon <span class="text-danger">*</span></strong></label>
                                        <select class="form-control" id="icon_class" name="icon_class" required>
                                            <option value="">Select an icon...</option>
                                            <?php foreach ($icon_options as $class => $label): ?>
                                            <option value="<?php echo htmlspecialchars($class); ?>" 
                                                    <?php echo ($program_data['icon_class'] ?? '') === $class ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($label); ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small class="form-text text-muted">Choose an icon that represents your program</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="display_order"><strong>Display Order</strong></label>
                                        <input type="number" class="form-control" id="display_order" name="display_order" 
                                               value="<?php echo (int)($program_data['display_order'] ?? $next_order); ?>" 
                                               min="1" max="100">
                                        <small class="form-text text-muted">Order on the website (1 = first)</small>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group mt-4">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fa fa-save"></i> 
                                    <?php echo $edit_mode ? 'Update Program' : 'Create Program'; ?>
                                </button>
                                <a href="programs.php" class="btn btn-secondary btn-lg ml-2">
                                    <i class="fa fa-times"></i> Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Preview Card -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Preview</h5>
                    </div>
                    <div class="card-body text-center" id="previewCard">
                        <div class="mb-3">
                            <i id="previewIcon" class="fa fa-question-circle fa-3x text-muted"></i>
                        </div>
                        <h5 id="previewTitle" class="card-title text-muted">Program Title</h5>
                        <p id="previewDescription" class="card-text text-muted">Program description will appear here...</p>
                        <div class="mt-3">
                            <small class="text-muted">Order: <span id="previewOrder">1</span></small>
                        </div>
                    </div>
                    <div class="card-footer bg-light">
                        <small class="text-muted">This is how your program will appear on the website</small>
                    </div>
                </div>

                <!-- Icon Reference -->
                <div class="card mt-3">
                    <div class="card-header">
                        <h5 class="mb-0">Icon Reference</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php $count = 0; foreach ($icon_options as $class => $label): if ($count >= 8) break; ?>
                            <div class="col-6 mb-2">
                                <div class="text-center p-2 border rounded">
                                    <i class="<?php echo $class; ?> fa-lg text-primary"></i>
                                    <br>
                                    <small><?php echo explode('/', $label)[0]; ?></small>
                                </div>
                            </div>
                            <?php $count++; endforeach; ?>
                        </div>
                        <div class="text-center mt-2">
                            <small class="text-muted">Select from dropdown for more options</small>
                        </div>
                    </div>
                </div>

                <!-- Existing Programs Order -->
                <?php if ($edit_mode): ?>
                <div class="card mt-3">
                    <div class="card-header">
                        <h5 class="mb-0">Existing Order</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $conn = get_db_connection();
                        $existing = $conn->query("SELECT title, display_order FROM services WHERE id != $program_id ORDER BY display_order");
                        ?>
                        <small class="text-muted">Current program order:</small>
                        <ul class="list-unstyled mt-2">
                            <?php while ($row = $existing->fetch_assoc()): ?>
                            <li><span class="badge badge-secondary"><?php echo $row['display_order']; ?></span> <?php echo htmlspecialchars($row['title']); ?></li>
                            <?php endwhile; ?>
                        </ul>
                        
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<!--**********************************
    Content body end
***********************************-->

<script>
$(document).ready(function() {
    // Update preview in real-time
    function updatePreview() {
        const title = $('#title').val() || 'Program Title';
        const description = $('#description').val() || 'Program description will appear here...';
        const iconClass = $('#icon_class').val() || 'fa fa-question-circle';
        const order = $('#display_order').val() || '1';
        
        $('#previewTitle').text(title);
        $('#previewDescription').text(description);
        $('#previewIcon').attr('class', iconClass + ' fa-3x text-primary');
        $('#previewOrder').text(order);
        
        // Update colors based on content
        if (title !== 'Program Title') {
            $('#previewTitle').removeClass('text-muted');
        }
        if (description !== 'Program description will appear here...') {
            $('#previewDescription').removeClass('text-muted');
        }
    }
    
    // Bind events
    $('#title, #description, #icon_class, #display_order').on('input change', updatePreview);
    
    // Initial preview update
    updatePreview();
    
    // Form validation
    $('#programForm').on('submit', function(e) {
        let valid = true;
        const title = $('#title').val().trim();
        const description = $('#description').val().trim();
        const iconClass = $('#icon_class').val();
        
        if (!title || !description || !iconClass) {
            alert('Please fill in all required fields.');
            valid = false;
        }
        
        if (!valid) {
            e.preventDefault();
        }
    });
});
</script>

<?php include 'components/footer.php'; ?>

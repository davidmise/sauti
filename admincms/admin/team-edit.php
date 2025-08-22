<?php
/**
 * Team Management - Edit Team Member Alias
 * Redirects to team-add.php with edit mode
 */

// Check if ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: team.php?error=Invalid team member ID');
    exit;
}

// Include the add/edit form
include 'team-add.php';
?>

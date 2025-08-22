<?php
/**
 * Gallery Management - Edit Gallery Image Alias
 * Redirects to gallery-add.php with edit mode
 */

// Check if ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: gallery.php?error=Invalid gallery image ID');
    exit;
}

// Include the add/edit form
include 'gallery-add.php';
?>

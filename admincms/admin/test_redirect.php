<?php
echo "Admin root access test - " . date('Y-m-d H:i:s') . "\n";
echo "Current URL: " . $_SERVER['REQUEST_URI'] . "\n";
echo "Script Name: " . $_SERVER['SCRIPT_NAME'] . "\n";
echo "PHP Self: " . $_SERVER['PHP_SELF'] . "\n";

// Check if this is a directory access (ending with /)
if (substr($_SERVER['REQUEST_URI'], -1) === '/') {
    echo "Directory access detected\n";
    echo "Should redirect to index.php\n";
    
    // Manual redirect
    header('Location: index.php');
    exit;
}

echo "Direct file access\n";
?>

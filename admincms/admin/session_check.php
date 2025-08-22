<?php
// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: text/plain');
echo "=== SESSION STATUS CHECK ===\n\n";
echo "Current Time: " . date('Y-m-d H:i:s') . "\n";
echo "Session Status: " . session_status() . " (2 means active)\n";
echo "Session ID: " . session_id() . "\n\n";

echo "--- SESSION DATA ---\n";
if (empty($_SESSION)) {
    echo "Session is empty.\n";
} else {
    print_r($_SESSION);
}
echo "--------------------\n\n";

require_once 'auth.php';
echo "Authentication Status: " . (is_admin_authenticated() ? "LOGGED IN" : "LOGGED OUT") . "\n";
?>
<hr>
<p>
    <a href="login.php">Go to Login</a><br>
    <a href="index.php">Go to Dashboard</a><br>
    <a href="session_check.php" onclick="location.reload()">Refresh</a>
</p>

<?php
require_once '../config.php';
require_once '../../app/database/config.php';

$conn = get_db_connection();

$updates = [
    ['hero', 'assets/images/smile.jpg'],
    ['impact', 'assets/images/teach.jpg'],
    ['methods', null],
    ['testimonials', null],
    ['transparency', 'assets/images/bill.jpg'],
    ['cta', null]
];

foreach ($updates as $update) {
    $stmt = $conn->prepare("UPDATE donation_page_content SET image_url = ? WHERE content_section = ?");
    $stmt->bind_param("ss", $update[1], $update[0]);
    if ($stmt->execute()) {
        echo "Updated " . $update[0] . " section image URL to: " . ($update[1] ?? 'null') . "\n";
    }
    $stmt->close();
}

$conn->close();
echo "Image URL updates completed successfully!\n";
?>

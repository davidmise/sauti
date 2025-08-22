<?php
// Create a placeholder image
$img = imagecreate(100, 100);
$bg = imagecolorallocate($img, 240, 240, 240);
$border = imagecolorallocate($img, 200, 200, 200);
$text = imagecolorallocate($img, 120, 120, 120);
imagerectangle($img, 0, 0, 99, 99, $border);
imagestring($img, 3, 25, 40, 'No Image', $text);
imagepng($img, 'placeholder.png');
imagedestroy($img);
echo 'Placeholder image created successfully.';
?>

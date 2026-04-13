<?php
// get_file_content.php - Get file content for text preview
require_once 'db.php';
redirectIfNotLoggedIn();

$file_path = isset($_GET['file_path']) ? $_GET['file_path'] : '';

if (!empty($file_path) && file_exists($file_path)) {
    $content = file_get_contents($file_path);
    // Limit content size for large files
    if (strlen($content) > 500000) {
        echo "File is too large to preview. Maximum 500KB allowed for text preview.";
    } else {
        echo htmlspecialchars($content);
    }
} else {
    echo "File not found or cannot be read.";
}
?>
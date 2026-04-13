<?php
// download.php - File Download Handler
require_once 'db.php';
redirectIfNotLoggedIn();

$id = (int)$_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM files WHERE id = ?");
$stmt->execute([$id]);
$file = $stmt->fetch();

if ($file && file_exists($file['file_path'])) {
    header('Content-Type: ' . $file['file_type']);
    header('Content-Disposition: attachment; filename="' . $file['original_name'] . '"');
    header('Content-Length: ' . $file['file_size']);
    readfile($file['file_path']);
    exit();
} else {
    header('Location: dashboard.php');
    exit();
}
?>
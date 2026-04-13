<?php
// get_stats.php - Get statistics for landing page
require_once 'db.php';

$total_files = getTotalFiles($pdo);
$total_folders = getTotalFolders($pdo);
$total_storage = getTotalStorageUsed($pdo);

// Count admin users
$stmt = $pdo->query("SELECT COUNT(*) FROM admin");
$total_admins = $stmt->fetchColumn();

echo json_encode([
    'total_files' => $total_files,
    'total_folders' => $total_folders,
    'total_storage' => $total_storage,
    'total_admins' => $total_admins
]);
?>
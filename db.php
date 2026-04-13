<?php
// db.php - Database Connection
session_start();

$host = 'localhost';
$dbname = 'file_storage_system';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['admin_id']);
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header('Location: index.php');
        exit();
    }
}

function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } elseif ($bytes > 1) {
        return $bytes . ' bytes';
    } elseif ($bytes == 1) {
        return '1 byte';
    } else {
        return '0 bytes';
    }
}

function getTotalFiles($pdo, $folder_id = null) {
    if ($folder_id === null) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM files");
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM files WHERE folder_id = ?");
        $stmt->execute([$folder_id]);
    }
    return $stmt->fetchColumn();
}

function getTotalFolders($pdo, $parent_id = null) {
    if ($parent_id === null) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM folders");
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM folders WHERE parent_id = ?");
        $stmt->execute([$parent_id]);
    }
    return $stmt->fetchColumn();
}

function getTotalStorageUsed($pdo) {
    $stmt = $pdo->query("SELECT SUM(file_size) FROM files");
    return $stmt->fetchColumn() ?: 0;
}
?>
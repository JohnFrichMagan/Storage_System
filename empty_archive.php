<?php
// empty_archive.php - Empty entire archive
require_once 'db.php';
redirectIfNotLoggedIn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get all archived files and delete from filesystem
        $stmt = $pdo->prepare("SELECT file_path FROM files WHERE deleted_at IS NOT NULL");
        $stmt->execute();
        $files = $stmt->fetchAll();
        
        foreach ($files as $file) {
            if (file_exists($file['file_path'])) {
                unlink($file['file_path']);
            }
        }
        
        // Delete all archived files from database
        $stmt = $pdo->prepare("DELETE FROM files WHERE deleted_at IS NOT NULL");
        $stmt->execute();
        
        // Delete all archived folders from database
        $stmt = $pdo->prepare("DELETE FROM folders WHERE deleted_at IS NOT NULL");
        $stmt->execute();
        
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>
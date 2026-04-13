<?php
// permanent_delete.php - Permanently delete from archive
require_once 'db.php';
redirectIfNotLoggedIn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'];
    $id = (int)$_POST['id'];
    
    if ($type === 'file') {
        // Get file path first
        $stmt = $pdo->prepare("SELECT file_path FROM files WHERE id = ? AND deleted_at IS NOT NULL");
        $stmt->execute([$id]);
        $file = $stmt->fetch();
        
        if ($file && file_exists($file['file_path'])) {
            unlink($file['file_path']);
        }
        
        $stmt = $pdo->prepare("DELETE FROM files WHERE id = ? AND deleted_at IS NOT NULL");
        $stmt->execute([$id]);
        echo json_encode(['success' => true]);
    } elseif ($type === 'folder') {
        // Permanently delete folder and all its archived contents
        function permanentDeleteFolderContents($pdo, $folder_id) {
            // Get and delete all files in this folder
            $stmt = $pdo->prepare("SELECT file_path FROM files WHERE folder_id = ? AND deleted_at IS NOT NULL");
            $stmt->execute([$folder_id]);
            $files = $stmt->fetchAll();
            foreach ($files as $file) {
                if (file_exists($file['file_path'])) {
                    unlink($file['file_path']);
                }
            }
            
            // Delete files from database
            $stmt = $pdo->prepare("DELETE FROM files WHERE folder_id = ? AND deleted_at IS NOT NULL");
            $stmt->execute([$folder_id]);
            
            // Process subfolders recursively
            $stmt = $pdo->prepare("SELECT id FROM folders WHERE parent_id = ? AND deleted_at IS NOT NULL");
            $stmt->execute([$folder_id]);
            $subfolders = $stmt->fetchAll();
            foreach ($subfolders as $subfolder) {
                permanentDeleteFolderContents($pdo, $subfolder['id']);
                $stmt2 = $pdo->prepare("DELETE FROM folders WHERE id = ?");
                $stmt2->execute([$subfolder['id']]);
            }
        }
        
        permanentDeleteFolderContents($pdo, $id);
        
        // Delete the folder itself
        $stmt = $pdo->prepare("DELETE FROM folders WHERE id = ? AND deleted_at IS NOT NULL");
        $stmt->execute([$id]);
        
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
}
?>
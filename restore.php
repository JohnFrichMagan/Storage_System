<?php
// restore.php - Restore from archive
require_once 'db.php';
redirectIfNotLoggedIn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'];
    $id = (int)$_POST['id'];
    
    if ($type === 'file') {
        $stmt = $pdo->prepare("UPDATE files SET deleted_at = NULL WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true]);
    } elseif ($type === 'folder') {
        // Restore folder and all its contents recursively
        function restoreFolderContents($pdo, $folder_id) {
            // Restore all files in this folder
            $stmt = $pdo->prepare("UPDATE files SET deleted_at = NULL WHERE folder_id = ?");
            $stmt->execute([$folder_id]);
            
            // Restore subfolders recursively
            $stmt = $pdo->prepare("SELECT id FROM folders WHERE parent_id = ? AND deleted_at IS NOT NULL");
            $stmt->execute([$folder_id]);
            $subfolders = $stmt->fetchAll();
            foreach ($subfolders as $subfolder) {
                restoreFolderContents($pdo, $subfolder['id']);
            }
        }
        
        // Restore all contents first
        restoreFolderContents($pdo, $id);
        
        // Then restore the folder itself
        $stmt = $pdo->prepare("UPDATE folders SET deleted_at = NULL WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
}
?>
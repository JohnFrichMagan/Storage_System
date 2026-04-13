<?php
// Updated delete.php - Move to archive instead of permanent delete
require_once 'db.php';
redirectIfNotLoggedIn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'];
    $id = (int)$_POST['id'];
    
    if ($type === 'file') {
        // Move file to archive (soft delete)
        $stmt = $pdo->prepare("UPDATE files SET deleted_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'File moved to archive']);
    } elseif ($type === 'folder') {
        // Move folder and all its contents to archive recursively
        function archiveFolderContents($pdo, $folder_id) {
            // Archive all files in this folder
            $stmt = $pdo->prepare("UPDATE files SET deleted_at = NOW() WHERE folder_id = ?");
            $stmt->execute([$folder_id]);
            
            // Archive subfolders recursively
            $stmt = $pdo->prepare("SELECT id FROM folders WHERE parent_id = ?");
            $stmt->execute([$folder_id]);
            $subfolders = $stmt->fetchAll();
            foreach ($subfolders as $subfolder) {
                archiveFolderContents($pdo, $subfolder['id']);
            }
        }
        
        // Archive all contents first
        archiveFolderContents($pdo, $id);
        
        // Then archive the folder itself
        $stmt = $pdo->prepare("UPDATE folders SET deleted_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode(['success' => true, 'message' => 'Folder and contents moved to archive']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid type']);
    }
}
?>
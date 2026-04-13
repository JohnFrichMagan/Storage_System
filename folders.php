<?php
// folders.php - Folder Management
require_once 'db.php';
redirectIfNotLoggedIn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $folder_name = trim($_POST['folder_name']);
        $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
        
        if (empty($folder_name)) {
            echo json_encode(['success' => false, 'message' => 'Folder name is required']);
            exit();
        }
        
        $stmt = $pdo->prepare("INSERT INTO folders (folder_name, parent_id) VALUES (?, ?)");
        $stmt->execute([$folder_name, $parent_id]);
        
        echo json_encode(['success' => true, 'message' => 'Folder created successfully']);
    }
}
?>
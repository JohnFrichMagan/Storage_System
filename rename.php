<?php
// rename.php - Rename Files/Folders
require_once 'db.php';
redirectIfNotLoggedIn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'];
    $id = (int)$_POST['id'];
    $new_name = trim($_POST['name']);
    
    if (empty($new_name)) {
        echo json_encode(['success' => false, 'message' => 'Name cannot be empty']);
        exit();
    }
    
    if ($type === 'file') {
        $stmt = $pdo->prepare("UPDATE files SET original_name = ? WHERE id = ?");
        $stmt->execute([$new_name, $id]);
        echo json_encode(['success' => true]);
    } elseif ($type === 'folder') {
        $stmt = $pdo->prepare("UPDATE folders SET folder_name = ? WHERE id = ?");
        $stmt->execute([$new_name, $id]);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
}
?>
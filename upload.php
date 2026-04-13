<?php
// upload.php - File Upload Handler
require_once 'db.php';
redirectIfNotLoggedIn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $folder_id = isset($_POST['folder_id']) && $_POST['folder_id'] !== 'null' ? (int)$_POST['folder_id'] : null;
    $upload_dir = 'uploads/admin/';
    
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $uploaded_files = [];
    $errors = [];
    
    foreach ($_FILES['files']['tmp_name'] as $key => $tmp_name) {
        $file_name = $_FILES['files']['name'][$key];
        $file_size = $_FILES['files']['size'][$key];
        $file_type = $_FILES['files']['type'][$key];
        $file_error = $_FILES['files']['error'][$key];
        
        if ($file_error === UPLOAD_ERR_OK) {
            // Validate file size (max 50MB)
            if ($file_size > 50 * 1024 * 1024) {
                $errors[] = "$file_name exceeds 50MB limit";
                continue;
            }
            
            // Generate unique filename
            $file_ext = pathinfo($file_name, PATHINFO_EXTENSION);
            $base_name = pathinfo($file_name, PATHINFO_FILENAME);
            $unique_name = $base_name . '_' . time() . '_' . uniqid() . '.' . $file_ext;
            $file_path = $upload_dir . $unique_name;
            
            if (move_uploaded_file($tmp_name, $file_path)) {
                $stmt = $pdo->prepare("INSERT INTO files (file_name, original_name, file_path, file_size, file_type, folder_id) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$unique_name, $file_name, $file_path, $file_size, $file_type, $folder_id]);
                $uploaded_files[] = $file_name;
            } else {
                $errors[] = "Failed to upload $file_name";
            }
        } else {
            $errors[] = "Error uploading $file_name";
        }
    }
    
    if (count($uploaded_files) > 0) {
        echo json_encode(['success' => true, 'message' => 'Uploaded ' . count($uploaded_files) . ' files', 'files' => $uploaded_files]);
    } else {
        echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
    }
}
?>
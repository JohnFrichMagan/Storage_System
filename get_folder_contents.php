<?php
// get_folder_contents.php - Get folder contents via AJAX (for modal view)
require_once 'db.php';
redirectIfNotLoggedIn();

$folder_id = isset($_GET['folder_id']) ? (int)$_GET['folder_id'] : 0;

// Get folder info
$stmt = $pdo->prepare("SELECT folder_name FROM folders WHERE id = ?");
$stmt->execute([$folder_id]);
$folder = $stmt->fetch();

if (!$folder) {
    echo '<div class="alert alert-danger">Folder not found</div>';
    exit();
}

// Get subfolders
$stmt = $pdo->prepare("SELECT * FROM folders WHERE parent_id = ? ORDER BY folder_name");
$stmt->execute([$folder_id]);
$subfolders = $stmt->fetchAll();

// Get files
$stmt = $pdo->prepare("SELECT * FROM files WHERE folder_id = ? ORDER BY created_at DESC");
$stmt->execute([$folder_id]);
$files = $stmt->fetchAll();
?>

<div class="folder-contents">
    <div class="mb-3">
        <strong>Path:</strong> 
        <i class="fas fa-folder text-warning"></i> <?php echo htmlspecialchars($folder['folder_name']); ?>
    </div>
    
    <?php if (empty($subfolders) && empty($files)): ?>
        <div class="text-center py-5">
            <i class="fas fa-folder-open fa-4x text-muted mb-3"></i>
            <p>This folder is empty</p>
        </div>
    <?php else: ?>
        
        <?php if (!empty($subfolders)): ?>
            <h6 class="mb-3"><i class="fas fa-folder-tree me-2"></i>Subfolders (<?php echo count($subfolders); ?>)</h6>
            <div class="row mb-4">
                <?php foreach($subfolders as $subfolder): 
                    $file_count_stmt = $pdo->prepare("SELECT COUNT(*) FROM files WHERE folder_id = ?");
                    $file_count_stmt->execute([$subfolder['id']]);
                    $file_cnt = $file_count_stmt->fetchColumn();
                ?>
                <div class="col-md-4 col-sm-6 mb-2">
                    <div class="d-flex align-items-center p-2 border rounded">
                        <i class="fas fa-folder text-warning me-2 fa-lg"></i>
                        <div class="flex-grow-1">
                            <strong><?php echo htmlspecialchars($subfolder['folder_name']); ?></strong>
                            <br><small><?php echo $file_cnt; ?> files</small>
                        </div>
                        <button class="btn btn-sm btn-outline-primary" onclick="parent.window.location.href='dashboard.php?folder=<?php echo $subfolder['id']; ?>'">
                            <i class="fas fa-external-link-alt"></i>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($files)): ?>
            <h6 class="mb-3"><i class="fas fa-file-alt me-2"></i>Files (<?php echo count($files); ?>)</h6>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr><th>File Name</th><th>Size</th><th>Date</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($files as $file): 
                            $icon = 'fa-file';
                            if (strpos($file['file_type'], 'image') !== false) $icon = 'fa-file-image';
                            elseif (strpos($file['file_type'], 'pdf') !== false) $icon = 'fa-file-pdf';
                            elseif (strpos($file['file_type'], 'word') !== false) $icon = 'fa-file-word';
                            elseif (strpos($file['file_type'], 'excel') !== false) $icon = 'fa-file-excel';
                        ?>
                        <tr>
                            <td><i class="fas <?php echo $icon; ?> me-2 text-primary"></i><?php echo htmlspecialchars($file['original_name']); ?></td>
                            <td><?php echo formatFileSize($file['file_size']); ?></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($file['created_at'])); ?></td>
                            <td>
                                <button class="btn btn-sm btn-success" onclick="window.location.href='download.php?id=<?php echo $file['id']; ?>'">
                                    <i class="fas fa-download"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        
    <?php endif; ?>
    
    <div class="mt-3 text-muted small">
        <i class="fas fa-info-circle"></i> Click on folder names to open in full dashboard view
    </div>
</div>
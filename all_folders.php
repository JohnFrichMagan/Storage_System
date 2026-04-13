<?php
// all_folders.php - Fixed Grid/List View with Proper Button Alignment for Long Names
require_once 'db.php';
redirectIfNotLoggedIn();

// Get admin data for profile picture
$stmt = $pdo->prepare("SELECT * FROM admin WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch();

// Get current folder from URL
$current_folder_id = isset($_GET['folder']) ? (int)$_GET['folder'] : null;

// Get archived items count
$stmt = $pdo->query("SELECT COUNT(*) FROM files WHERE deleted_at IS NOT NULL");
$archived_files_count = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM folders WHERE deleted_at IS NOT NULL");
$archived_folders_count = $stmt->fetchColumn();
$total_archived = $archived_files_count + $archived_folders_count;

// Get current folder contents
$current_subfolders = [];
$current_files = [];

if ($current_folder_id) {
    $stmt = $pdo->prepare("SELECT * FROM folders WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$current_folder_id]);
    $current_folder = $stmt->fetch();
    
    $stmt = $pdo->prepare("SELECT * FROM folders WHERE parent_id = ? AND deleted_at IS NULL ORDER BY folder_name");
    $stmt->execute([$current_folder_id]);
    $current_subfolders = $stmt->fetchAll();
    
    $stmt = $pdo->prepare("SELECT * FROM files WHERE folder_id = ? AND deleted_at IS NULL ORDER BY created_at DESC");
    $stmt->execute([$current_folder_id]);
    $current_files = $stmt->fetchAll();
} else {
    $current_folder = null;
    $stmt = $pdo->query("SELECT * FROM folders WHERE parent_id IS NULL AND deleted_at IS NULL ORDER BY folder_name");
    $current_subfolders = $stmt->fetchAll();
    
    $stmt = $pdo->query("SELECT * FROM files WHERE folder_id IS NULL AND deleted_at IS NULL ORDER BY created_at DESC");
    $current_files = $stmt->fetchAll();
}

// Get breadcrumb
$breadcrumb = [];
if ($current_folder_id) {
    $folder_id = $current_folder_id;
    while ($folder_id) {
        $stmt = $pdo->prepare("SELECT id, folder_name, parent_id FROM folders WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([$folder_id]);
        $folder = $stmt->fetch();
        if ($folder) {
            array_unshift($breadcrumb, $folder);
            $folder_id = $folder['parent_id'];
        } else {
            break;
        }
    }
}

// Get all folders for tree view
$stmt = $pdo->query("SELECT f1.*, 
                     (SELECT COUNT(*) FROM files WHERE folder_id = f1.id AND deleted_at IS NULL) as file_count,
                     (SELECT COUNT(*) FROM folders WHERE parent_id = f1.id AND deleted_at IS NULL) as subfolder_count
                     FROM folders f1 
                     WHERE f1.deleted_at IS NULL
                     ORDER BY f1.folder_name");
$all_folders = $stmt->fetchAll();

function buildFolderTree($folders, $parent_id = null, $depth = 0) {
    $tree = [];
    foreach ($folders as $folder) {
        if ($folder['parent_id'] == $parent_id) {
            $folder['depth'] = $depth;
            $folder['children'] = buildFolderTree($folders, $folder['id'], $depth + 1);
            $tree[] = $folder;
        }
    }
    return $tree;
}

$folder_tree = buildFolderTree($all_folders);

$total_folders = count($all_folders);
$total_files_root = $pdo->query("SELECT COUNT(*) FROM files WHERE folder_id IS NULL AND deleted_at IS NULL")->fetchColumn();
$total_storage = getTotalStorageUsed($pdo);

$display_name = !empty($admin['fullname']) ? $admin['fullname'] : $admin['email'];
$first_letter = strtoupper(substr($display_name, 0, 1));

// Calculate storage percentage
$storage_limit = 100 * 1024 * 1024 * 1024;
$storage_percentage = ($total_storage / $storage_limit) * 100;
$storage_percentage = min($storage_percentage, 100);

$used_storage_formatted = formatFileSize($total_storage);
$free_storage = $storage_limit - $total_storage;
$free_storage_formatted = formatFileSize($free_storage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Folders - File Storage System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3730a3;
            --secondary: #3f37c9;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #3b82f6;
            --dark: #1e293b;
            --light: #f8fafc;
            --sidebar-width: 280px;
            --fab-bg: #4361ee;
            --fab-hover: #3730a3;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #f1f5f9;
            font-family: 'Inter', sans-serif;
        }
        
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #e2e8f0;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #94a3b8;
            border-radius: 10px;
        }
        
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: white;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1000;
            box-shadow: 4px 0 20px rgba(0,0,0,0.1);
        }
        
        .sidebar.active {
            left: -280px;
        }
        
        .sidebar .logo {
            padding: 25px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar .logo h4 {
            font-weight: 700;
            letter-spacing: -0.5px;
        }
        
        .sidebar .nav {
            padding: 20px 0;
        }
        
        .sidebar .nav-link {
            color: rgba(255,255,255,0.7);
            padding: 12px 24px;
            margin: 5px 15px;
            border-radius: 12px;
            transition: all 0.3s;
            font-weight: 500;
        }
        
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: linear-gradient(135deg, rgba(67, 97, 238, 0.2), rgba(67, 97, 238, 0.1));
            color: white;
            transform: translateX(5px);
        }
        
        .sidebar .nav-link i {
            width: 28px;
            margin-right: 12px;
            font-size: 1.2rem;
        }
        
        .storage-widget {
            background: rgba(255,255,255,0.08);
            border-radius: 16px;
            padding: 15px;
            margin: 15px;
        }
        
        .storage-progress {
            height: 6px;
            border-radius: 10px;
            background: rgba(255,255,255,0.2);
            overflow: hidden;
        }
        
        .storage-progress-bar {
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            border-radius: 10px;
            transition: width 0.5s ease;
            height: 100%;
        }
        
        .content {
            margin-left: var(--sidebar-width);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            min-height: 100vh;
        }
        
        .content.expanded {
            margin-left: 0;
        }
        
        .top-navbar {
            background: white;
            padding: 15px 30px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            position: sticky;
            top: 0;
            z-index: 99;
        }
        
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            transition: all 0.3s;
            border: none;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -12px rgba(0,0,0,0.1);
        }
        
        .stat-icon {
            width: 55px;
            height: 55px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }
        
        /* Folder Tree Item Styles */
        .folder-tree-item {
            background: white;
            border-radius: 10px;
            padding: 8px 12px;
            margin-bottom: 6px;
            transition: background 0.2s ease;
            border: 1px solid #e2e8f0;
        }
        
        .folder-tree-item:hover {
            background: #f8fafc;
            border-color: var(--primary);
        }
        
        .folder-tree-item.active-folder {
            background: rgba(67, 97, 238, 0.08);
            border-left: 3px solid var(--primary);
        }
        
        /* Content Items - Grid View */
        .file-item, .folder-item {
            background: white;
            border-radius: 12px;
            padding: 15px;
            transition: box-shadow 0.2s ease;
            border: 1px solid #e2e8f0;
            height: 100%;
        }
        
        .file-item:hover, .folder-item:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            border-color: var(--primary);
        }
        
        .file-item .item-content, .folder-item .item-content {
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        
        .file-item .item-info, .folder-item .item-info {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
            flex: 1;
        }
        
        .file-item .item-info i, .folder-item .item-info i {
            font-size: 32px;
            flex-shrink: 0;
        }
        
        .file-item .item-details, .folder-item .item-details {
            flex: 1;
            min-width: 0;
        }
        
        .file-item .item-details p, .folder-item .item-details p {
            margin-bottom: 4px;
            font-weight: 600;
            word-break: break-word;
            overflow-wrap: break-word;
        }
        
        .file-item .item-details small, .folder-item .item-details small {
            font-size: 11px;
            color: #64748b;
        }
        
        .file-item .btn-group, .folder-item .btn-group {
            display: flex;
            gap: 6px;
            justify-content: flex-end;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #e2e8f0;
        }
        
        .dark-mode .file-item .btn-group,
        .dark-mode .folder-item .btn-group {
            border-top-color: #334155;
        }
        
        /* List View Styles */
        .list-view .folder-item,
        .list-view .file-item {
            padding: 12px 15px;
        }
        
        .list-view .folder-item .item-content,
        .list-view .file-item .item-content {
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
        }
        
        .list-view .folder-item .item-info,
        .list-view .file-item .item-info {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 0;
            flex: 1;
        }
        
        .list-view .folder-item .item-info i,
        .list-view .file-item .item-info i {
            font-size: 24px;
        }
        
        .list-view .folder-item .btn-group,
        .list-view .file-item .btn-group {
            margin-top: 0;
            padding-top: 0;
            border-top: none;
            flex-shrink: 0;
        }
        
        /* Buttons */
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
            transition: background-color 0.2s ease;
        }
        
        .btn-sm:hover {
            transform: none;
        }
        
        .fab-main:hover {
            transform: scale(1.1);
        }
        
        .badge-custom {
            background: #e9ecef;
            color: #495057;
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 500;
        }
        
        .fab-container {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 999;
        }
        
        .fab-main {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, var(--fab-bg), var(--fab-hover));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.3);
            transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            color: white;
            font-size: 24px;
        }
        
        .fab-main.active i {
            transform: rotate(45deg);
        }
        
        .fab-options {
            position: absolute;
            bottom: 75px;
            right: 0;
            display: flex;
            flex-direction: column;
            gap: 12px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(20px);
            transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        }
        
        .fab-options.active {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        .fab-option {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            transition: all 0.3s;
            color: white;
            font-size: 20px;
        }
        
        .fab-option:hover {
            transform: scale(1.1);
        }
        
        .fab-option-upload {
            background: linear-gradient(135deg, #10b981, #059669);
        }
        
        .fab-option-folder {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }
        
        .fab-tooltip {
            position: absolute;
            right: 60px;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(0,0,0,0.85);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            white-space: nowrap;
            pointer-events: none;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .fab-option:hover .fab-tooltip {
            opacity: 1;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                left: -280px;
            }
            .sidebar.active {
                left: 0;
            }
            .content {
                margin-left: 0;
            }
            .hamburger {
                display: block;
                position: fixed;
                top: 15px;
                left: 15px;
                z-index: 1001;
                background: var(--primary);
                color: white;
                border: none;
                padding: 12px 15px;
                border-radius: 12px;
            }
            .fab-container {
                bottom: 20px;
                right: 20px;
            }
            .fab-main {
                width: 48px;
                height: 48px;
                font-size: 20px;
            }
            .fab-option {
                width: 42px;
                height: 42px;
                font-size: 18px;
            }
        }
        
        .hamburger {
            display: none;
        }
        
        .dark-mode {
            background: #0f172a;
        }
        
        .dark-mode .top-navbar,
        .dark-mode .stat-card,
        .dark-mode .folder-tree-item,
        .dark-mode .file-item,
        .dark-mode .folder-item,
        .dark-mode .card,
        .dark-mode .breadcrumb-nav {
            background: #1e293b;
            color: #f1f5f9;
            border-color: #334155;
        }
        
        .dark-mode .text-muted {
            color: #94a3b8 !important;
        }
        
        .dark-mode .badge-custom {
            background: #334155;
            color: #cbd5e1;
        }
        
        .dark-mode .search-box input {
            background: #1e293b;
            border-color: #334155;
            color: white;
        }
        
        .dark-mode .folder-tree-item:hover {
            background: #334155;
        }
        
        .dark-mode .file-item .btn-group,
        .dark-mode .folder-item .btn-group {
            border-top-color: #334155;
        }
        
        .toast-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            animation: slideInRight 0.3s ease-out;
        }
        
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        .search-box {
            position: relative;
            margin-bottom: 20px;
        }
        
        .search-box input {
            padding-left: 40px;
            border-radius: 25px;
            padding: 10px 15px 10px 40px;
            border: 1px solid #e2e8f0;
            font-size: 14px;
        }
        
        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 14px;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }
        
        .empty-state i {
            font-size: 64px;
            color: #cbd5e1;
            margin-bottom: 20px;
        }
        
        .upload-area {
            border: 2px dashed #cbd5e1;
            border-radius: 20px;
            padding: 50px;
            text-align: center;
            background: #f8fafc;
            transition: all 0.3s;
        }
        
        .upload-area.drag-over {
            border-color: var(--primary);
            background: #eff6ff;
        }
        
        .progress {
            height: 8px;
            border-radius: 10px;
        }
        
        .expand-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 20px;
            height: 20px;
            cursor: pointer;
            transition: transform 0.2s ease;
        }
        
        .expand-icon.rotated {
            transform: rotate(90deg);
        }
        
        .folder-children {
            margin-left: 28px;
            padding-left: 8px;
            border-left: 1px dashed #cbd5e1;
        }
        
        .dark-mode .folder-children {
            border-left-color: #334155;
        }
        
        .badge-archived-count {
            background: #dc3545;
            color: white;
            border-radius: 10px;
            padding: 2px 8px;
            font-size: 11px;
            margin-left: 8px;
        }
        
        .tree-column {
            border-right: 1px solid #e2e8f0;
            max-height: calc(100vh - 200px);
            overflow-y: auto;
        }
        
        .content-column {
            max-height: calc(100vh - 200px);
            overflow-y: auto;
        }
        
        .dark-mode .tree-column {
            border-right-color: #334155;
        }
        
        .breadcrumb-nav {
            background: white;
            padding: 12px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        
        /* Facebook-style Profile Dropdown */
        .profile-avatar-wrapper {
            position: relative;
            display: inline-block;
        }
        
        .avatar-status-dot {
            position: absolute;
            top: 2px;
            right: 2px;
            width: 10px;
            height: 10px;
            background: #ef4444;
            border-radius: 50%;
            border: 2px solid white;
            z-index: 1;
        }
        
        .picture-arrow {
            position: absolute;
            bottom: -2px;
            right: -2px;
            background: #e4e6eb;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            color: #1e293b;
            border: 2px solid white;
            cursor: pointer;
            transition: all 0.2s;
            z-index: 2;
        }
        
        .dark-mode .picture-arrow {
            background: #3a3b3c;
            color: white;
            border-color: #1e293b;
        }
        
        .picture-arrow:hover {
            background: var(--primary);
            color: white;
        }
        
        body.dark-mode .avatar-status-dot {
            border-color: #1e293b;
        }
        
        .profile-avatar-small {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            display: block;
        }
        
        .profile-avatar-placeholder-small {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 18px;
        }
        
        .profile-dropdown-toggle {
            display: flex;
            align-items: center;
            background: transparent;
            border: none;
            padding: 0;
            border-radius: 50px;
            transition: all 0.2s;
            cursor: pointer;
        }
        
        .dropdown-menu-facebook {
            border: none;
            border-radius: 16px;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.2);
            padding: 8px 0;
            margin-top: 8px;
            min-width: 320px;
            overflow: hidden;
        }
        
        .dropdown-menu-facebook .dropdown-header {
            padding: 12px 16px;
            border-bottom: 1px solid #e4e6eb;
        }
        
        .dark-mode .dropdown-menu-facebook .dropdown-header {
            border-bottom-color: #3e4042;
        }
        
        .dropdown-menu-facebook .dropdown-item {
            padding: 10px 16px;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.2s;
        }
        
        .dropdown-menu-facebook .dropdown-item i {
            width: 20px;
            font-size: 16px;
        }
        
        .dropdown-menu-facebook .dropdown-item:hover {
            background-color: #f0f2f5;
        }
        
        .dark-mode .dropdown-menu-facebook .dropdown-item:hover {
            background-color: #3a3b3c;
        }
        
        .dropdown-menu-facebook .dropdown-divider {
            margin: 6px 0;
            background-color: #e4e6eb;
        }
        
        .dark-mode .dropdown-menu-facebook .dropdown-divider {
            background-color: #3e4042;
        }
        
        .dropdown-menu-facebook .text-danger:hover {
            background-color: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
        }
        
        .user-info-dropdown {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 0;
        }
        
        .user-info-dropdown .avatar-large {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .user-info-dropdown .avatar-placeholder-large {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }
        
        .user-info-dropdown .user-details {
            flex: 1;
        }
        
        .user-info-dropdown .user-name {
            font-weight: 600;
            font-size: 15px;
            margin-bottom: 2px;
        }
        
        .user-info-dropdown .user-email {
            font-size: 12px;
            color: #65676b;
        }
        
        .dark-mode .user-info-dropdown .user-email {
            color: #b0b3b8;
        }
        
        /* View Toggle Buttons */
        .view-toggle-group {
            display: inline-flex;
            gap: 5px;
        }
        
        .view-toggle-btn {
            padding: 5px 12px;
            border-radius: 8px;
            font-size: 12px;
            transition: all 0.3s;
            cursor: pointer;
            border: 1px solid #e2e8f0;
            background: white;
            color: #64748b;
        }
        
        .view-toggle-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .dark-mode .view-toggle-btn {
            background: #1e293b;
            border-color: #334155;
            color: #94a3b8;
        }
        
        .dark-mode .view-toggle-btn.active {
            background: var(--primary);
            color: white;
        }
        
        .file-preview-modal .modal-content {
            border-radius: 20px;
            overflow: hidden;
        }
        
        .file-preview-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            padding: 20px;
            color: white;
        }
        
        .file-preview-body {
            padding: 25px;
            max-height: 70vh;
            overflow-y: auto;
        }
        
        .file-preview-image {
            max-width: 100%;
            max-height: 60vh;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .file-preview-pdf {
            width: 100%;
            height: 70vh;
            border: none;
            border-radius: 12px;
        }
        
        .file-info-card {
            background: #f8fafc;
            border-radius: 12px;
            padding: 15px;
            margin-top: 20px;
        }
        
        body.dark-mode .file-info-card {
            background: #334155;
        }
        
        .animate-fade-in {
            animation: fadeInUp 0.5s ease-out;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <button class="hamburger" id="hamburger">
        <i class="fas fa-bars"></i>
    </button>
    
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="logo">
            <h4><i class="fas fa-cloud-upload-alt me-2"></i>FileStorage</h4>
            <p class="small text-white-50 mb-0">Secure Cloud Storage</p>
        </div>
        <nav class="nav flex-column">
            <a href="dashboard.php" class="nav-link">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="all_folders.php" class="nav-link active">
                <i class="fas fa-folder-tree"></i> All Folders
            </a>
            <a href="archive.php" class="nav-link">
                <i class="fas fa-archive"></i> Archive
                <?php if($total_archived > 0): ?>
                <span class="badge-archived-count"><?php echo $total_archived; ?></span>
                <?php endif; ?>
            </a>
        </nav>
        
        <div class="position-absolute bottom-0 w-100 p-3">
            <div class="storage-widget">
                <div class="d-flex justify-content-between mb-2">
                    <span class="small">Storage Used</span>
                    <span class="small fw-bold"><?php echo round($storage_percentage, 1); ?>%</span>
                </div>
                <div class="storage-progress mb-2">
                    <div class="storage-progress-bar" style="width: <?php echo $storage_percentage; ?>%"></div>
                </div>
                <div class="d-flex justify-content-between small text-white-50">
                    <span><?php echo $used_storage_formatted; ?></span>
                    <span>of 100 GB</span>
                </div>
                <div class="mt-2 pt-1">
                    <small class="text-white-50"><i class="fas fa-info-circle me-1"></i>Free: <?php echo $free_storage_formatted; ?></small>
                </div>
            </div>
            <button class="btn btn-sm btn-outline-light w-100 mt-2" id="darkModeToggle">
                <i class="fas fa-moon me-2"></i> Dark Mode
            </button>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="content" id="content">
        <nav class="top-navbar">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0 fw-semibold">
                        <i class="fas fa-folder-tree text-primary me-2"></i> All Folders
                    </h5>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <!-- Facebook-style Profile Dropdown with Arrow on Picture -->
                    <div class="dropdown">
                        <button class="profile-dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                            <div class="profile-avatar-wrapper">
                                <?php if (!empty($admin['profile_pic']) && file_exists($admin['profile_pic'])): ?>
                                    <img src="<?php echo $admin['profile_pic']; ?>" class="profile-avatar-small" alt="Profile">
                                <?php else: ?>
                                    <div class="profile-avatar-placeholder-small">
                                        <?php echo $first_letter; ?>
                                    </div>
                                <?php endif; ?>
                                <span class="avatar-status-dot"></span>
                                <div class="picture-arrow">
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                            </div>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-facebook dropdown-menu-end">
                            <li class="dropdown-header">
                                <div class="user-info-dropdown">
                                    <?php if (!empty($admin['profile_pic']) && file_exists($admin['profile_pic'])): ?>
                                        <img src="<?php echo $admin['profile_pic']; ?>" class="avatar-large" alt="Profile">
                                    <?php else: ?>
                                        <div class="avatar-placeholder-large">
                                            <?php echo $first_letter; ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="user-details">
                                        <div class="user-name"><?php echo htmlspecialchars($display_name); ?></div>
                                        <div class="user-email"><?php echo htmlspecialchars($admin['email']); ?></div>
                                    </div>
                                </div>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-circle fa-fw"></i> My Profile</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog fa-fw"></i> Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt fa-fw"></i> Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>
        
        <div class="p-4">
            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-4 mb-3">
                    <div class="stat-card animate-fade-in">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-1">Total Folders</p>
                                <h3 class="mb-0 fw-bold"><?php echo number_format($total_folders); ?></h3>
                            </div>
                            <div class="stat-icon bg-primary bg-opacity-10">
                                <i class="fas fa-folder-tree text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="stat-card animate-fade-in" style="animation-delay: 0.1s">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-1">Files in Root</p>
                                <h3 class="mb-0 fw-bold"><?php echo number_format($total_files_root); ?></h3>
                            </div>
                            <div class="stat-icon bg-success bg-opacity-10">
                                <i class="fas fa-file-alt text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="stat-card animate-fade-in" style="animation-delay: 0.2s">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-1">Total Storage Used</p>
                                <h3 class="mb-0 fw-bold"><?php echo formatFileSize($total_storage); ?></h3>
                            </div>
                            <div class="stat-icon bg-info bg-opacity-10">
                                <i class="fas fa-database text-info"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Two Column Layout -->
            <div class="row">
                <!-- Left Column: Folder Tree -->
                <div class="col-md-4 col-lg-3 tree-column">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchFolders" class="form-control" placeholder="Search folders...">
                    </div>
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-0 py-3">
                            <h6 class="mb-0 fw-semibold"><i class="fas fa-folder-tree me-2 text-primary"></i>Folder Structure</h6>
                        </div>
                        <div class="card-body p-2">
                            <?php if (empty($folder_tree)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-folder-open fa-3x text-muted mb-2"></i>
                                    <p class="small text-muted">No folders found</p>
                                </div>
                            <?php else: ?>
                                <?php echo renderFolderTree($folder_tree, $pdo, $current_folder_id); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Right Column: Current Folder Contents -->
                <div class="col-md-8 col-lg-9 content-column">
                    <!-- Breadcrumb -->
                    <div class="breadcrumb-nav">
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb mb-0">
                                <li class="breadcrumb-item"><a href="all_folders.php" class="text-decoration-none">Root</a></li>
                                <?php foreach($breadcrumb as $crumb): ?>
                                <li class="breadcrumb-item">
                                    <a href="all_folders.php?folder=<?php echo $crumb['id']; ?>" class="text-decoration-none">
                                        <?php echo htmlspecialchars($crumb['folder_name']); ?>
                                    </a>
                                </li>
                                <?php endforeach; ?>
                            </ol>
                        </nav>
                    </div>
                    
                    <!-- Current Folder Content Card with Grid/List Toggle -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <h5 class="mb-0 fw-semibold">
                                <i class="fas fa-folder-open text-warning me-2"></i>
                                <?php echo $current_folder ? htmlspecialchars($current_folder['folder_name']) : 'Root Directory'; ?>
                            </h5>
                            <div class="view-toggle-group">
                                <button class="view-toggle-btn active" id="gridViewBtn">
                                    <i class="fas fa-th-large me-1"></i> Grid
                                </button>
                                <button class="view-toggle-btn" id="listViewBtn">
                                    <i class="fas fa-list me-1"></i> List
                                </button>
                            </div>
                        </div>
                        <div class="card-body" id="contentContainer">
                            <div class="row" id="itemsContainer">
                                <?php if(empty($current_subfolders) && empty($current_files)): ?>
                                    <div class="empty-state">
                                        <i class="fas fa-folder-open"></i>
                                        <h5>This folder is empty</h5>
                                        <p class="text-muted">Upload files or create a new folder</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach($current_subfolders as $subfolder): ?>
                                    <div class="col-md-3 col-sm-6 mb-3 folder-item-col">
                                        <div class="folder-item" onclick="navigateToFolder(<?php echo $subfolder['id']; ?>)">
                                            <div class="item-content">
                                                <div class="item-info">
                                                    <i class="fas fa-folder fa-2x text-warning"></i>
                                                    <div class="item-details">
                                                        <p class="mb-0 fw-semibold"><?php echo htmlspecialchars($subfolder['folder_name']); ?></p>
                                                        <small class="text-muted">Folder</small>
                                                    </div>
                                                </div>
                                                <div class="btn-group">
                                                    <button class="btn btn-sm btn-outline-primary" onclick="event.stopPropagation(); renameItem('folder', <?php echo $subfolder['id']; ?>, '<?php echo htmlspecialchars($subfolder['folder_name']); ?>')">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-warning" onclick="event.stopPropagation(); deleteItem('folder', <?php echo $subfolder['id']; ?>)">
                                                        <i class="fas fa-archive"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                    
                                    <?php foreach($current_files as $file): ?>
                                    <div class="col-md-3 col-sm-6 mb-3 file-item-col">
                                        <div class="file-item" onclick="previewFile(<?php echo $file['id']; ?>, '<?php echo htmlspecialchars($file['original_name']); ?>', '<?php echo $file['file_type']; ?>', '<?php echo $file['file_path']; ?>')">
                                            <div class="item-content">
                                                <div class="item-info">
                                                    <?php
                                                    $icon = 'fa-file';
                                                    $color = 'text-primary';
                                                    if (strpos($file['file_type'], 'image') !== false) {
                                                        $icon = 'fa-file-image';
                                                        $color = 'text-success';
                                                    } elseif (strpos($file['file_type'], 'pdf') !== false) {
                                                        $icon = 'fa-file-pdf';
                                                        $color = 'text-danger';
                                                    } elseif (strpos($file['file_type'], 'word') !== false) {
                                                        $icon = 'fa-file-word';
                                                        $color = 'text-primary';
                                                    } elseif (strpos($file['file_type'], 'excel') !== false) {
                                                        $icon = 'fa-file-excel';
                                                        $color = 'text-success';
                                                    } elseif (strpos($file['file_type'], 'zip') !== false) {
                                                        $icon = 'fa-file-archive';
                                                        $color = 'text-warning';
                                                    }
                                                    ?>
                                                    <i class="fas <?php echo $icon; ?> fa-2x <?php echo $color; ?>"></i>
                                                    <div class="item-details">
                                                        <p class="mb-0 fw-semibold"><?php echo htmlspecialchars($file['original_name']); ?></p>
                                                        <small class="text-muted"><?php echo formatFileSize($file['file_size']); ?></small>
                                                    </div>
                                                </div>
                                                <div class="btn-group">
                                                    <button class="btn btn-sm btn-success" onclick="event.stopPropagation(); downloadFile(<?php echo $file['id']; ?>)">
                                                        <i class="fas fa-download"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-primary" onclick="event.stopPropagation(); renameItem('file', <?php echo $file['id']; ?>, '<?php echo htmlspecialchars($file['original_name']); ?>')">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-warning" onclick="event.stopPropagation(); deleteItem('file', <?php echo $file['id']; ?>)">
                                                        <i class="fas fa-archive"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- File Preview Modal -->
    <div class="modal fade file-preview-modal" id="filePreviewModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="file-preview-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0" id="previewFileName">File Preview</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                </div>
                <div class="file-preview-body" id="previewContent">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="mt-2">Loading preview...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Floating Action Button -->
    <div class="fab-container">
        <div class="fab-options" id="fabOptions">
            <div class="fab-option fab-option-upload" onclick="openUploadModalInFolder(<?php echo json_encode($current_folder_id); ?>)">
                <i class="fas fa-cloud-upload-alt"></i>
                <span class="fab-tooltip">Upload File</span>
            </div>
            <div class="fab-option fab-option-folder" onclick="openFolderModalInFolder(<?php echo json_encode($current_folder_id); ?>)">
                <i class="fas fa-folder-plus"></i>
                <span class="fab-tooltip">Create Folder</span>
            </div>
        </div>
        <div class="fab-main" id="fabMain">
            <i class="fas fa-plus"></i>
        </div>
    </div>
    
    <!-- Upload Modal -->
    <div class="modal fade" id="uploadModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <div class="modal-header bg-primary text-white border-0 rounded-top-4">
                    <h5 class="modal-title"><i class="fas fa-cloud-upload-alt me-2"></i>Upload Files</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="upload-area" id="dropZone">
                        <i class="fas fa-cloud-upload-alt fa-4x text-primary mb-3"></i>
                        <h5>Drag & Drop Files Here</h5>
                        <p class="text-muted">or click to select files</p>
                        <input type="file" id="fileInput" multiple style="display: none;">
                        <button class="btn btn-primary mt-2" onclick="$('#fileInput').click()">
                            <i class="fas fa-folder-open me-2"></i>Browse Files
                        </button>
                    </div>
                    <div id="uploadProgress" class="mt-3" style="display: none;">
                        <div class="progress">
                            <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%"></div>
                        </div>
                        <p class="mt-2 text-center" id="progressText">Uploading...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Create Folder Modal -->
    <div class="modal fade" id="folderModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <div class="modal-header bg-success text-white border-0 rounded-top-4">
                    <h5 class="modal-title"><i class="fas fa-folder-plus me-2"></i>Create New Folder</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <form id="createFolderForm">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Folder Name</label>
                            <input type="text" class="form-control form-control-lg" id="folderName" placeholder="Enter folder name" required autocomplete="off">
                        </div>
                        <input type="hidden" id="parentFolderId" value="">
                        <button type="submit" class="btn btn-success w-100 py-2">
                            <i class="fas fa-folder-plus me-2"></i>Create Folder
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    let currentFolderId = <?php echo json_encode($current_folder_id); ?>;
    let isGridView = true;
    
    function previewFile(fileId, fileName, fileType, filePath) {
        const modal = new bootstrap.Modal(document.getElementById('filePreviewModal'));
        const previewContent = document.getElementById('previewContent');
        const previewFileName = document.getElementById('previewFileName');
        
        previewFileName.textContent = fileName;
        
        if (fileType.includes('image')) {
            previewContent.innerHTML = `
                <div class="text-center">
                    <img src="${filePath}" class="file-preview-image" alt="${fileName}" onerror="this.src='https://via.placeholder.com/500x400?text=Image+Not+Found'">
                    <div class="file-info-card">
                        <div class="row">
                            <div class="col-sm-6"><small class="text-muted">File Name:</small><p class="mb-0">${fileName}</p></div>
                            <div class="col-sm-6"><small class="text-muted">File Type:</small><p class="mb-0">${fileType}</p></div>
                        </div>
                    </div>
                </div>
            `;
        } else if (fileType.includes('pdf')) {
            previewContent.innerHTML = `
                <iframe src="${filePath}" class="file-preview-pdf"></iframe>
                <div class="file-info-card mt-3">
                    <div class="row">
                        <div class="col-sm-6"><small class="text-muted">File Name:</small><p class="mb-0">${fileName}</p></div>
                        <div class="col-sm-6"><small class="text-muted">File Type:</small><p class="mb-0">PDF Document</p></div>
                    </div>
                </div>
            `;
        } else {
            previewContent.innerHTML = `
                <div class="text-center py-5">
                    <i class="fas fa-file-alt fa-5x text-muted mb-3"></i>
                    <h5>Preview not available</h5>
                    <p class="text-muted">This file type cannot be previewed in the browser.</p>
                    <button class="btn btn-primary mt-2" onclick="downloadFile(${fileId})">
                        <i class="fas fa-download me-2"></i>Download File
                    </button>
                </div>
                <div class="file-info-card">
                    <div class="row">
                        <div class="col-sm-6"><small class="text-muted">File Name:</small><p class="mb-0">${fileName}</p></div>
                        <div class="col-sm-6"><small class="text-muted">File Type:</small><p class="mb-0">${fileType}</p></div>
                    </div>
                </div>
            `;
        }
        modal.show();
    }
    
    const fabMain = document.getElementById('fabMain');
    const fabOptions = document.getElementById('fabOptions');
    
    if (fabMain) {
        fabMain.addEventListener('click', () => {
            fabMain.classList.toggle('active');
            fabOptions.classList.toggle('active');
        });
    }
    
    document.addEventListener('click', (e) => {
        if (fabMain && fabOptions && !fabMain.contains(e.target) && !fabOptions.contains(e.target)) {
            fabMain.classList.remove('active');
            fabOptions.classList.remove('active');
        }
    });
    
    function openUploadModalInFolder(folderId) {
        currentFolderId = folderId;
        if (fabMain) fabMain.classList.remove('active');
        if (fabOptions) fabOptions.classList.remove('active');
        const uploadModal = new bootstrap.Modal(document.getElementById('uploadModal'));
        uploadModal.show();
    }
    
    function openFolderModalInFolder(folderId) {
        currentFolderId = folderId;
        $('#parentFolderId').val(folderId || '');
        if (fabMain) fabMain.classList.remove('active');
        if (fabOptions) fabOptions.classList.remove('active');
        const folderModal = new bootstrap.Modal(document.getElementById('folderModal'));
        folderModal.show();
    }
    
    function showNotification(message, type = 'success') {
        const toast = $(`
            <div class="toast-notification">
                <div class="alert alert-${type} alert-dismissible fade show shadow-lg border-0" role="alert">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} me-2"></i>
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        `);
        $('body').append(toast);
        setTimeout(() => toast.fadeOut(() => toast.remove()), 3000);
    }
    
    function navigateToFolder(folderId) {
        window.location.href = 'all_folders.php?folder=' + folderId;
    }
    
    $('#searchFolders').on('keyup', function() {
        const searchTerm = $(this).val().toLowerCase();
        $('.folder-tree-item').each(function() {
            const folderName = $(this).find('.folder-name').text().toLowerCase();
            if (folderName.includes(searchTerm)) {
                $(this).show();
                $(this).parents('.folder-children').show();
                $(this).parents('.folder-children').prev('.folder-tree-item').find('.expand-icon').addClass('rotated');
            } else {
                $(this).hide();
            }
        });
    });
    
    function toggleSubfolders(element, folderId) {
        event.stopPropagation();
        const expandIcon = element;
        const childrenContainer = document.getElementById('subfolder-container-' + folderId);
        
        if (childrenContainer) {
            if (childrenContainer.style.display === 'none' || childrenContainer.style.display === '') {
                childrenContainer.style.display = 'block';
                expandIcon.classList.add('rotated');
            } else {
                childrenContainer.style.display = 'none';
                expandIcon.classList.remove('rotated');
            }
        }
    }
    
    // Grid/List View Toggle
    $('#gridViewBtn').click(function() {
        if (!isGridView) {
            isGridView = true;
            $('#contentContainer').removeClass('list-view');
            $('#itemsContainer').removeClass('flex-column').addClass('row');
            $('.folder-item-col, .file-item-col').removeClass('w-100').addClass('col-md-3 col-sm-6');
            $(this).addClass('active');
            $('#listViewBtn').removeClass('active');
        }
    });
    
    $('#listViewBtn').click(function() {
        if (isGridView) {
            isGridView = false;
            $('#contentContainer').addClass('list-view');
            $('#itemsContainer').removeClass('row').addClass('flex-column');
            $('.folder-item-col, .file-item-col').removeClass('col-md-3 col-sm-6').addClass('w-100');
            $(this).addClass('active');
            $('#gridViewBtn').removeClass('active');
        }
    });
    
    const dropZone = document.getElementById('dropZone');
    const fileInput = document.getElementById('fileInput');
    
    if (dropZone) {
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('drag-over');
        });
        
        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('drag-over');
        });
        
        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('drag-over');
            const files = e.dataTransfer.files;
            uploadFiles(files);
        });
    }
    
    if (fileInput) {
        fileInput.addEventListener('change', (e) => {
            uploadFiles(e.target.files);
        });
    }
    
    function uploadFiles(files) {
        const formData = new FormData();
        for(let file of files) {
            formData.append('files[]', file);
        }
        formData.append('folder_id', currentFolderId);
        
        $('#uploadProgress').show();
        $('.upload-area').hide();
        
        $.ajax({
            url: 'upload.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            xhr: function() {
                const xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener('progress', function(e) {
                    if (e.lengthComputable) {
                        const percent = (e.loaded / e.total) * 100;
                        $('.progress-bar').css('width', percent + '%');
                        $('#progressText').text(Math.round(percent) + '% uploaded...');
                    }
                });
                return xhr;
            },
            success: function(response) {
                const res = JSON.parse(response);
                if (res.success) {
                    showNotification('Files uploaded successfully!');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showNotification('Upload failed: ' + res.message, 'danger');
                    $('#uploadProgress').hide();
                    $('.upload-area').show();
                }
            },
            error: function() {
                showNotification('Upload failed!', 'danger');
                $('#uploadProgress').hide();
                $('.upload-area').show();
            }
        });
    }
    
    $('#createFolderForm').on('submit', function(e) {
        e.preventDefault();
        const folderName = $('#folderName').val();
        const parentId = $('#parentFolderId').val();
        
        if (!folderName.trim()) {
            showNotification('Please enter a folder name', 'danger');
            return;
        }
        
        $.ajax({
            url: 'folders.php',
            type: 'POST',
            data: {
                action: 'create',
                folder_name: folderName,
                parent_id: parentId
            },
            success: function(response) {
                const res = JSON.parse(response);
                if (res.success) {
                    showNotification('Folder created successfully!');
                    $('#folderModal').modal('hide');
                    $('#folderName').val('');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification('Failed to create folder', 'danger');
                }
            }
        });
    });
    
    function renameItem(type, id, currentName) {
        event.stopPropagation();
        const newName = prompt('Enter new name:', currentName);
        if (newName && newName !== currentName) {
            $.ajax({
                url: 'rename.php',
                type: 'POST',
                data: {
                    type: type,
                    id: id,
                    name: newName
                },
                success: function(response) {
                    const res = JSON.parse(response);
                    if (res.success) {
                        showNotification('Renamed successfully!');
                        location.reload();
                    } else {
                        showNotification('Rename failed!', 'danger');
                    }
                }
            });
        }
    }
    
    function deleteItem(type, id) {
        event.stopPropagation();
        if (confirm('Are you sure you want to move this ' + type + ' to archive? You can restore it later from the Archive section.')) {
            $.ajax({
                url: 'delete.php',
                type: 'POST',
                data: {
                    type: type,
                    id: id
                },
                success: function(response) {
                    const res = JSON.parse(response);
                    if (res.success) {
                        showNotification('Moved to archive successfully!');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showNotification('Move to archive failed!', 'danger');
                    }
                }
            });
        }
    }
    
    function downloadFile(id) {
        window.location.href = 'download.php?id=' + id;
    }
    
    $('#hamburger').click(function() {
        $('#sidebar').toggleClass('active');
        $('#content').toggleClass('expanded');
    });
    
    let darkMode = localStorage.getItem('darkMode_allfolders') === 'true';
    if (darkMode) {
        $('body').addClass('dark-mode');
        $('#darkModeToggle i').removeClass('fa-moon').addClass('fa-sun');
    }
    
    $('#darkModeToggle').click(function() {
        $('body').toggleClass('dark-mode');
        const icon = $(this).find('i');
        const isDark = $('body').hasClass('dark-mode');
        if (isDark) {
            icon.removeClass('fa-moon').addClass('fa-sun');
            localStorage.setItem('darkMode_allfolders', 'true');
        } else {
            icon.removeClass('fa-sun').addClass('fa-moon');
            localStorage.setItem('darkMode_allfolders', 'false');
        }
    });
    
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.key === 'u') {
            e.preventDefault();
            openUploadModalInFolder(currentFolderId);
        }
        if (e.ctrlKey && e.key === 'f') {
            e.preventDefault();
            openFolderModalInFolder(currentFolderId);
        }
        if (e.key === 'Escape' && fabMain) {
            fabMain.classList.remove('active');
            if (fabOptions) fabOptions.classList.remove('active');
        }
    });
    
    console.log('💡 Keyboard Shortcuts: Ctrl+U (Upload), Ctrl+F (New Folder)');
    console.log('💡 Click on any file name to preview it in a modal');
    </script>
</body>
</html>

<?php
function renderFolderTree($folders, $pdo, $current_folder_id = null, $level = 0) {
    $html = '';
    foreach ($folders as $folder) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM files WHERE folder_id = ? AND deleted_at IS NULL");
        $stmt->execute([$folder['id']]);
        $file_count = $stmt->fetchColumn();
        
        $hasChildren = !empty($folder['children']);
        $marginLeft = $level * 24;
        $isActive = ($current_folder_id == $folder['id']);
        $activeClass = $isActive ? 'active-folder' : '';
        
        $html .= '<div class="folder-tree-item ' . $activeClass . '" data-folder-id="' . $folder['id'] . '" style="margin-left: ' . $marginLeft . 'px;">';
        $html .= '<div class="d-flex justify-content-between align-items-center">';
        $html .= '<div class="flex-grow-1 d-flex align-items-center gap-2">';
        
        if ($hasChildren) {
            $html .= '<span class="expand-icon" onclick="toggleSubfolders(this, ' . $folder['id'] . ')">';
            $html .= '<i class="fas fa-chevron-right fa-xs"></i>';
            $html .= '</span>';
        } else {
            $html .= '<span style="width: 20px;"></span>';
        }
        
        $html .= '<div class="folder-content-wrapper d-flex align-items-center gap-2 flex-wrap" onclick="navigateToFolder(' . $folder['id'] . ')">';
        $html .= '<i class="fas fa-folder text-warning"></i>';
        $html .= '<span class="folder-name fw-semibold small">' . htmlspecialchars($folder['folder_name']) . '</span>';
        $html .= '<span class="badge-custom"><i class="fas fa-file-alt me-1"></i>' . $file_count . '</span>';
        if ($folder['subfolder_count'] > 0) {
            $html .= '<span class="badge-custom"><i class="fas fa-folder me-1"></i>' . $folder['subfolder_count'] . '</span>';
        }
        $html .= '</div>';
        
        $html .= '</div>';
        $html .= '<div class="btn-group" style="gap: 4px;">';
        $html .= '<button class="btn btn-sm btn-outline-primary" onclick="event.stopPropagation(); renameItem(\'folder\', ' . $folder['id'] . ', \'' . htmlspecialchars($folder['folder_name']) . '\')">';
        $html .= '<i class="fas fa-edit"></i>';
        $html .= '</button>';
        $html .= '<button class="btn btn-sm btn-outline-warning" onclick="event.stopPropagation(); deleteItem(\'folder\', ' . $folder['id'] . ')">';
        $html .= '<i class="fas fa-archive"></i>';
        $html .= '</button>';
        $html .= '</div>';
        $html .= '</div>';
        $html .= '</div>';
        
        if ($hasChildren) {
            $html .= '<div id="subfolder-container-' . $folder['id'] . '" class="folder-children" style="display: none;">';
            $html .= renderFolderTree($folder['children'], $pdo, $current_folder_id, $level + 1);
            $html .= '</div>';
        }
    }
    return $html;
}
?>
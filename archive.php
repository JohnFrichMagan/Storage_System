<?php
// archive.php - Updated with Mobile-Responsive Sidebar (DeepSeek Style)
require_once 'db.php';
redirectIfNotLoggedIn();

// Get admin data for profile picture
$stmt = $pdo->prepare("SELECT * FROM admin WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch();

// Get archived items count for sidebar badge
$stmt = $pdo->prepare("SELECT COUNT(*) FROM files WHERE deleted_at IS NOT NULL");
$stmt->execute();
$archived_files_count = $stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT COUNT(*) FROM folders WHERE deleted_at IS NOT NULL");
$stmt->execute();
$archived_folders_count = $stmt->fetchColumn();
$total_archived = $archived_files_count + $archived_folders_count;

// Get archived files
$stmt = $pdo->prepare("SELECT * FROM files WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC");
$stmt->execute();
$archived_files = $stmt->fetchAll();

// Get archived folders
$stmt = $pdo->prepare("SELECT * FROM folders WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC");
$stmt->execute();
$archived_folders = $stmt->fetchAll();

// Get total archive size
$stmt = $pdo->prepare("SELECT SUM(file_size) FROM files WHERE deleted_at IS NOT NULL");
$total_archive_size = $stmt->fetchColumn() ?: 0;

// Get display name
$display_name = !empty($admin['fullname']) ? $admin['fullname'] : $admin['email'];
$first_letter = strtoupper(substr($display_name, 0, 1));

// Calculate storage percentage for archive
$storage_limit = 100 * 1024 * 1024 * 1024;
$storage_percentage = ($total_archive_size / $storage_limit) * 100;
$storage_percentage = min($storage_percentage, 100);

$used_storage_formatted = formatFileSize($total_archive_size);
$free_storage = $storage_limit - $total_archive_size;
$free_storage_formatted = formatFileSize($free_storage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archive - File Storage System</title>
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
            --sidebar-collapsed-width: 80px;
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
        
        /* Sidebar Styles - DeepSeek Mobile Style */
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
        
        /* Mobile Sidebar - Collapsed by default on mobile */
        @media (max-width: 768px) {
            .sidebar {
                left: -280px;
                width: 280px;
            }
            
            .sidebar.mobile-open {
                left: 0;
            }
            
            .sidebar-overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.5);
                z-index: 999;
                opacity: 0;
                visibility: hidden;
                transition: all 0.3s;
            }
            
            .sidebar-overlay.active {
                opacity: 1;
                visibility: visible;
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
                padding: 10px 12px;
                border-radius: 10px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                cursor: pointer;
            }
            
            .content {
                margin-left: 0;
                width: 100%;
            }
        }
        
        /* Desktop Sidebar - Always visible */
        @media (min-width: 769px) {
            .hamburger, .sidebar-overlay {
                display: none;
            }
            
            .sidebar {
                left: 0;
            }
            
            .content {
                margin-left: var(--sidebar-width);
            }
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
            display: flex;
            align-items: center;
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
        
        .sidebar .nav-link .nav-text {
            flex: 1;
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
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            min-height: 100vh;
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
        
        /* Folder Grid Card */
        .folder-grid-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            transition: all 0.3s;
            border: 1px solid #e2e8f0;
            height: 100%;
            position: relative;
        }
        
        .folder-grid-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);
            border-color: var(--primary);
        }
        
        .folder-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
        }
        
        .folder-icon i {
            font-size: 28px;
            color: #d97706;
        }
        
        .action-buttons {
            position: absolute;
            top: 15px;
            right: 15px;
            display: flex;
            gap: 6px;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .folder-grid-card:hover .action-buttons {
            opacity: 1;
        }
        
        @media (max-width: 768px) {
            .action-buttons {
                opacity: 1;
            }
        }
        
        .btn-icon-sm {
            width: 28px;
            height: 28px;
            padding: 0;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            transition: all 0.2s;
        }
        
        .btn-icon-sm:hover {
            transform: scale(1.1);
        }
        
        .table-action-btn {
            width: 30px;
            height: 30px;
            padding: 0;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            margin: 0 3px;
            transition: all 0.2s;
        }
        
        .table-action-btn:hover {
            transform: scale(1.1);
        }
        
        .badge-archived-count {
            background: #dc3545;
            color: white;
            border-radius: 10px;
            padding: 2px 8px;
            font-size: 11px;
            margin-left: 8px;
        }
        
        .dark-mode {
            background: #0f172a;
        }
        
        .dark-mode .top-navbar,
        .dark-mode .stat-card,
        .dark-mode .folder-grid-card,
        .dark-mode .card {
            background: #1e293b;
            color: #f1f5f9;
            border-color: #334155;
        }
        
        .dark-mode .text-muted {
            color: #94a3b8 !important;
        }
        
        .dark-mode .folder-icon {
            background: linear-gradient(135deg, #334155, #475569);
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
        
        .empty-state {
            text-align: center;
            padding: 80px 20px;
        }
        
        .empty-state i {
            font-size: 80px;
            color: #cbd5e1;
            margin-bottom: 20px;
        }
        
        /* Profile Dropdown */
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
        
        .animate-fade-in {
            animation: fadeInUp 0.5s ease-out;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            border: none;
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(239, 68, 68, 0.3);
        }
        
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
        
        .deleted-date {
            font-size: 11px;
            color: #94a3b8;
            margin-top: 8px;
        }
        
        .folder-name {
            font-weight: 600;
            font-size: 15px;
            margin-bottom: 4px;
            word-break: break-word;
        }
        
        /* Close sidebar button on mobile */
        .close-sidebar {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(255,255,255,0.1);
            border: none;
            color: white;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .close-sidebar:hover {
            background: rgba(255,255,255,0.2);
        }
        
        @media (min-width: 769px) {
            .close-sidebar {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Hamburger Menu Button (Mobile Only) -->
    <button class="hamburger" id="hamburgerBtn">
        <i class="fas fa-bars"></i>
    </button>
    
    <!-- Sidebar Overlay (Mobile Only) -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <button class="close-sidebar" id="closeSidebarBtn">
            <i class="fas fa-times"></i>
        </button>
        <div class="logo">
            <h4><i class="fas fa-cloud-upload-alt me-2"></i>FileStorage</h4>
            <p class="small text-white-50 mb-0">Secure Cloud Storage</p>
        </div>
        <nav class="nav flex-column">
            <a href="dashboard.php" class="nav-link">
                <i class="fas fa-tachometer-alt"></i>
                <span class="nav-text">Dashboard</span>
            </a>
            <a href="all_folders.php" class="nav-link">
                <i class="fas fa-folder-tree"></i>
                <span class="nav-text">All Folders</span>
            </a>
            <a href="archive.php" class="nav-link active">
                <i class="fas fa-archive"></i>
                <span class="nav-text">Archive</span>
                <?php if($total_archived > 0): ?>
                <span class="badge-archived-count"><?php echo $total_archived; ?></span>
                <?php endif; ?>
            </a>
        </nav>
        
        <div class="position-absolute bottom-0 w-100 p-3">
            <div class="storage-widget">
                <div class="d-flex justify-content-between mb-2">
                    <span class="small">Archive Size</span>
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
                        <i class="fas fa-archive text-warning me-2"></i> Archive
                    </h5>
                </div>
                <div class="d-flex align-items-center gap-3">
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
                                <p class="text-muted mb-1">Archived Files</p>
                                <h3 class="mb-0 fw-bold"><?php echo number_format(count($archived_files)); ?></h3>
                            </div>
                            <div class="stat-icon bg-primary bg-opacity-10">
                                <i class="fas fa-file-alt text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="stat-card animate-fade-in" style="animation-delay: 0.1s">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-1">Archived Folders</p>
                                <h3 class="mb-0 fw-bold"><?php echo number_format(count($archived_folders)); ?></h3>
                            </div>
                            <div class="stat-icon bg-success bg-opacity-10">
                                <i class="fas fa-folder text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="stat-card animate-fade-in" style="animation-delay: 0.2s">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-1">Archive Size</p>
                                <h3 class="mb-0 fw-bold"><?php echo formatFileSize($total_archive_size); ?></h3>
                            </div>
                            <div class="stat-icon bg-info bg-opacity-10">
                                <i class="fas fa-database text-info"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Empty Archive Button -->
            <?php if(count($archived_files) > 0 || count($archived_folders) > 0): ?>
            <div class="mb-3 text-end">
                <button class="btn btn-danger" onclick="emptyArchive()">
                    <i class="fas fa-trash-alt me-2"></i> Empty Archive
                </button>
            </div>
            <?php endif; ?>
            
            <!-- Archived Folders Card -->
            <?php if(!empty($archived_folders)): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0 fw-semibold">
                        <i class="fas fa-folder me-2 text-warning"></i>Archived Folders (<?php echo count($archived_folders); ?>)
                    </h5>
                    <div class="view-toggle-group">
                        <button class="view-toggle-btn active" id="folderGridViewBtn">
                            <i class="fas fa-th-large me-1"></i> Grid
                        </button>
                        <button class="view-toggle-btn" id="folderListViewBtn">
                            <i class="fas fa-list me-1"></i> List
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div id="foldersGridView">
                        <div class="row" id="foldersGridContainer">
                            <?php foreach($archived_folders as $folder): ?>
                            <div class="col-md-3 col-sm-4 col-6 mb-3 folder-grid-item">
                                <div class="folder-grid-card">
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-success btn-icon-sm" onclick="restoreItem('folder', <?php echo $folder['id']; ?>)" title="Restore">
                                            <i class="fas fa-trash-restore"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger btn-icon-sm" onclick="permanentDelete('folder', <?php echo $folder['id']; ?>)" title="Delete Permanently">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                    <div class="folder-icon">
                                        <i class="fas fa-folder"></i>
                                    </div>
                                    <div class="folder-name"><?php echo htmlspecialchars($folder['folder_name']); ?></div>
                                    <div class="deleted-date">
                                        <i class="fas fa-calendar-alt me-1"></i> <?php echo date('M d, Y', strtotime($folder['deleted_at'])); ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div id="foldersListView" style="display: none;">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr><th>Folder Name</th><th>Deleted Date</th><th class="text-end">Actions</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach($archived_folders as $folder): ?>
                                    <tr>
                                        <td><i class="fas fa-folder text-warning me-2"></i><?php echo htmlspecialchars($folder['folder_name']); ?></td>
                                        <td><?php echo date('M d, Y H:i:s', strtotime($folder['deleted_at'])); ?></td>
                                        <td class="text-end">
                                            <button class="btn btn-sm btn-success table-action-btn me-1" onclick="restoreItem('folder', <?php echo $folder['id']; ?>)" title="Restore">
                                                <i class="fas fa-trash-restore"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger table-action-btn" onclick="permanentDelete('folder', <?php echo $folder['id']; ?>)" title="Delete Permanently">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Archived Files -->
            <?php if(!empty($archived_files)): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="mb-0 fw-semibold"><i class="fas fa-file-alt me-2 text-primary"></i>Archived Files (<?php echo count($archived_files); ?>)</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr><th>File Name</th><th>Size</th><th>Deleted Date</th><th class="text-end">Actions</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach($archived_files as $file): 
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
                                <tr>
                                    <td><i class="fas <?php echo $icon; ?> <?php echo $color; ?> me-2"></i><?php echo htmlspecialchars($file['original_name']); ?></td>
                                    <td><?php echo formatFileSize($file['file_size']); ?></td>
                                    <td><?php echo date('M d, Y H:i:s', strtotime($file['deleted_at'])); ?></td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-success table-action-btn me-1" onclick="restoreItem('file', <?php echo $file['id']; ?>)" title="Restore">
                                            <i class="fas fa-trash-restore"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger table-action-btn" onclick="permanentDelete('file', <?php echo $file['id']; ?>)" title="Delete Permanently">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                         </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if(empty($archived_files) && empty($archived_folders)): ?>
            <div class="empty-state">
                <i class="fas fa-archive"></i>
                <h5>Archive is empty</h5>
                <p class="text-muted">Deleted files and folders will appear here. You can restore them or delete permanently.</p>
                <a href="dashboard.php" class="btn btn-primary mt-3">
                    <i class="fas fa-folder-open me-2"></i>Go to Dashboard
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    let isFolderGridView = true;
    
    // Mobile Sidebar Toggle
    const hamburgerBtn = document.getElementById('hamburgerBtn');
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const closeSidebarBtn = document.getElementById('closeSidebarBtn');
    
    function openSidebar() {
        sidebar.classList.add('mobile-open');
        if (sidebarOverlay) sidebarOverlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    function closeSidebar() {
        sidebar.classList.remove('mobile-open');
        if (sidebarOverlay) sidebarOverlay.classList.remove('active');
        document.body.style.overflow = '';
    }
    
    if (hamburgerBtn) {
        hamburgerBtn.addEventListener('click', openSidebar);
    }
    
    if (closeSidebarBtn) {
        closeSidebarBtn.addEventListener('click', closeSidebar);
    }
    
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', closeSidebar);
    }
    
    // Close sidebar on window resize if open
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            closeSidebar();
        }
    });
    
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
    
    function restoreItem(type, id) {
        if (confirm(`Are you sure you want to restore this ${type}? It will reappear in your dashboard.`)) {
            $.ajax({
                url: 'restore.php',
                type: 'POST',
                data: {
                    type: type,
                    id: id
                },
                success: function(response) {
                    const res = JSON.parse(response);
                    if (res.success) {
                        showNotification(`${type} restored successfully!`);
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showNotification('Restore failed!', 'danger');
                    }
                }
            });
        }
    }
    
    function permanentDelete(type, id) {
        if (confirm(`WARNING: This will permanently delete this ${type}. This action CANNOT be undone! Are you absolutely sure?`)) {
            $.ajax({
                url: 'permanent_delete.php',
                type: 'POST',
                data: {
                    type: type,
                    id: id
                },
                success: function(response) {
                    const res = JSON.parse(response);
                    if (res.success) {
                        showNotification(`${type} permanently deleted!`);
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showNotification('Delete failed!', 'danger');
                    }
                }
            });
        }
    }
    
    function emptyArchive() {
        if (confirm('WARNING: This will permanently delete ALL items in the archive. This action CANNOT be undone! Are you absolutely sure?')) {
            $.ajax({
                url: 'empty_archive.php',
                type: 'POST',
                success: function(response) {
                    const res = JSON.parse(response);
                    if (res.success) {
                        showNotification('Archive emptied successfully!');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showNotification('Failed to empty archive!', 'danger');
                    }
                }
            });
        }
    }
    
    // Toggle between Grid and List for Folders
    $('#folderGridViewBtn').click(function() {
        if (!isFolderGridView) {
            isFolderGridView = true;
            $('#foldersGridView').show();
            $('#foldersListView').hide();
            $(this).addClass('active');
            $('#folderListViewBtn').removeClass('active');
        }
    });
    
    $('#folderListViewBtn').click(function() {
        if (isFolderGridView) {
            isFolderGridView = false;
            $('#foldersGridView').hide();
            $('#foldersListView').show();
            $(this).addClass('active');
            $('#folderGridViewBtn').removeClass('active');
        }
    });
    
    // Dark mode with localStorage
    let darkMode = localStorage.getItem('darkMode_archive') === 'true';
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
            localStorage.setItem('darkMode_archive', 'true');
        } else {
            icon.removeClass('fa-sun').addClass('fa-moon');
            localStorage.setItem('darkMode_archive', 'false');
        }
    });
    </script>
</body>
</html>
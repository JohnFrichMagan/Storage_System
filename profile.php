<?php
// profile.php - Ultimate Professional Profile Page with Clean Card Layout
require_once 'db.php';
redirectIfNotLoggedIn();

// Get admin data
$stmt = $pdo->prepare("SELECT * FROM admin WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch();

// Get statistics
$total_files = getTotalFiles($pdo);
$total_folders = getTotalFolders($pdo);
$total_storage = getTotalStorageUsed($pdo);
$storage_limit = 100 * 1024 * 1024 * 1024;
$storage_percentage = ($total_storage / $storage_limit) * 100;
$storage_percentage = min($storage_percentage, 100);

// Get file type distribution
$stmt = $pdo->query("SELECT 
    SUM(CASE WHEN file_type LIKE '%image%' THEN 1 ELSE 0 END) as images,
    SUM(CASE WHEN file_type LIKE '%pdf%' THEN 1 ELSE 0 END) as pdfs,
    SUM(CASE WHEN file_type LIKE '%video%' THEN 1 ELSE 0 END) as videos,
    SUM(CASE WHEN file_type LIKE '%audio%' THEN 1 ELSE 0 END) as audios,
    SUM(CASE WHEN file_type LIKE '%zip%' OR file_type LIKE '%rar%' OR file_type LIKE '%7z%' THEN 1 ELSE 0 END) as archives,
    SUM(CASE WHEN file_type NOT LIKE '%image%' AND file_type NOT LIKE '%pdf%' AND file_type NOT LIKE '%video%' AND file_type NOT LIKE '%audio%' AND file_type NOT LIKE '%zip%' AND file_type NOT LIKE '%rar%' AND file_type NOT LIKE '%7z%' THEN 1 ELSE 0 END) as others
    FROM files WHERE deleted_at IS NULL");
$file_types = $stmt->fetch();

$display_name = !empty($admin['fullname']) ? $admin['fullname'] : $admin['email'];
$first_letter = strtoupper(substr($display_name, 0, 1));
$joined_date = date('F d, Y', strtotime($admin['created_at']));
$email_domain = explode('@', $admin['email'])[1];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - FileStorage Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Light Mode Variables */
        :root {
            --primary: #4361ee;
            --primary-dark: #3730a3;
            --secondary: #3f37c9;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #3b82f6;
            --purple: #8b5cf6;
        }
        
        /* Light Mode */
        body.light-mode {
            --bg-gradient-start: #f8fafc;
            --bg-gradient-end: #e2e8f0;
            --card-bg: #ffffff;
            --card-border: #e2e8f0;
            --text-primary: #1e293b;
            --text-secondary: #475569;
            --text-muted: #64748b;
            --nav-bg: #ffffff;
            --nav-border: #e2e8f0;
            --nav-text: #1e293b;
            --stat-bg: #f8fafc;
            --security-bg: #f8fafc;
            --btn-hover-bg: #4361ee;
            --btn-hover-text: white;
            --shadow: 0 1px 3px rgba(0,0,0,0.05);
            --shadow-hover: 0 10px 25px -5px rgba(0,0,0,0.1);
        }
        
        /* Dark Mode */
        body.dark-mode {
            --bg-gradient-start: #0f172a;
            --bg-gradient-end: #1e293b;
            --card-bg: #1e293b;
            --card-border: #334155;
            --text-primary: #f1f5f9;
            --text-secondary: #cbd5e1;
            --text-muted: #94a3b8;
            --nav-bg: #1e293b;
            --nav-border: #334155;
            --nav-text: #f1f5f9;
            --stat-bg: #0f172a;
            --security-bg: #0f172a;
            --btn-hover-bg: #4361ee;
            --btn-hover-text: white;
            --shadow: 0 1px 3px rgba(0,0,0,0.3);
            --shadow-hover: 0 10px 25px -5px rgba(0,0,0,0.3);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, var(--bg-gradient-start) 0%, var(--bg-gradient-end) 100%);
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            transition: all 0.3s ease;
        }
        
        .profile-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        /* Navigation Buttons */
        .nav-buttons {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
        }
        
        .nav-left {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .btn-nav {
            background: var(--nav-bg);
            border: 1px solid var(--nav-border);
            padding: 10px 20px;
            border-radius: 12px;
            color: var(--nav-text);
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn-nav:hover {
            background: var(--btn-hover-bg);
            color: var(--btn-hover-text);
            transform: translateY(-2px);
            border-color: var(--primary);
        }
        
        /* Dark Mode Toggle Button */
        .theme-toggle-btn {
            background: var(--nav-bg);
            border: 1px solid var(--nav-border);
            padding: 10px 20px;
            border-radius: 12px;
            color: var(--nav-text);
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .theme-toggle-btn:hover {
            background: var(--btn-hover-bg);
            color: var(--btn-hover-text);
            transform: translateY(-2px);
        }
        
        /* Profile Header Card */
        .profile-header-card {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 32px;
            margin-bottom: 30px;
            border: 1px solid var(--card-border);
            box-shadow: var(--shadow);
            transition: all 0.3s;
        }
        
        .profile-header-card:hover {
            box-shadow: var(--shadow-hover);
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary);
            box-shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.2);
            transition: transform 0.3s;
        }
        
        .profile-avatar-placeholder {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            color: white;
            border: 3px solid var(--primary);
            box-shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.2);
        }
        
        .profile-avatar:hover {
            transform: scale(1.02);
        }
        
        /* Stats Cards */
        .stat-card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 20px;
            border: 1px solid var(--card-border);
            transition: all 0.3s;
            height: 100%;
            box-shadow: var(--shadow);
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
            border-color: var(--primary);
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 4px;
        }
        
        /* Info Cards */
        .info-card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 24px;
            border: 1px solid var(--card-border);
            transition: all 0.3s;
            height: 100%;
            box-shadow: var(--shadow);
        }
        
        .info-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }
        
        .info-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            margin-bottom: 8px;
        }
        
        .info-value {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-primary);
            word-break: break-word;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-top: 20px;
        }
        
        .stat-item {
            text-align: center;
            padding: 12px;
            background: var(--stat-bg);
            border-radius: 12px;
            transition: all 0.3s;
        }
        
        .stat-item:hover {
            transform: translateY(-2px);
        }
        
        .stat-number {
            font-size: 20px;
            font-weight: 700;
            color: var(--primary);
        }
        
        .stat-label {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 4px;
        }
        
        /* Progress Bar */
        .progress-wrapper {
            margin-bottom: 20px;
        }
        
        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 13px;
            color: var(--text-muted);
        }
        
        .progress-bar-custom {
            height: 6px;
            background: var(--stat-bg);
            border-radius: 10px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            border-radius: 10px;
            transition: width 0.5s ease;
        }
        
        /* Security Items */
        .security-item {
            background: var(--security-bg);
            border-radius: 12px;
            padding: 14px;
            margin-bottom: 10px;
            transition: all 0.3s;
            border: 1px solid var(--card-border);
        }
        
        .security-item:hover {
            background: rgba(67, 97, 238, 0.08);
            border-color: var(--primary);
        }
        
        .security-item strong {
            color: var(--text-primary);
            font-size: 14px;
        }
        
        /* Button */
        .btn-edit {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
            padding: 10px 24px;
            border-radius: 40px;
            font-weight: 600;
            transition: all 0.3s;
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }
        
        .btn-edit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px -5px rgba(67, 97, 238, 0.4);
            color: white;
        }
        
        /* Badge */
        .badge-custom {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        
        /* Text Colors */
        .text-muted-custom {
            color: var(--text-muted);
        }
        
        h2, h5, h6 {
            color: var(--text-primary);
        }
        
        /* Chart Container */
        .chart-container {
            margin-top: 20px;
        }
        
        canvas {
            max-height: 200px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .profile-container {
                padding: 20px 15px;
            }
            .profile-header-card {
                padding: 20px;
            }
            .profile-avatar,
            .profile-avatar-placeholder {
                width: 70px;
                height: 70px;
                font-size: 28px;
            }
            .stat-value {
                font-size: 24px;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .nav-buttons {
                flex-direction: column;
            }
            .nav-left {
                width: 100%;
                justify-content: space-between;
            }
            .theme-toggle-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body class="dark-mode">
    <div class="profile-container">
        <!-- Navigation Buttons -->
        <div class="nav-buttons">
            <div class="nav-left">
                <button class="btn-nav" onclick="goBack()">
                    <i class="fas fa-arrow-left"></i> Back
                </button>
            </div>
            <button class="theme-toggle-btn" id="themeToggle">
                <i class="fas fa-moon" id="themeIcon"></i>
                <span id="themeText">Dark Mode</span>
            </button>
        </div>
        
        <!-- Profile Header Card -->
        <div class="profile-header-card">
            <div class="d-flex flex-column flex-md-row align-items-center gap-4">
                <div>
                    <?php if (!empty($admin['profile_pic']) && file_exists($admin['profile_pic'])): ?>
                        <img src="<?php echo $admin['profile_pic']; ?>" class="profile-avatar" alt="Profile Picture">
                    <?php else: ?>
                        <div class="profile-avatar-placeholder">
                            <i class="fas fa-user"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="flex-grow-1 text-center text-md-start">
                    <h2 class="fw-bold mb-1"><?php echo htmlspecialchars($display_name); ?></h2>
                    <p class="text-muted-custom mb-1">
                        <i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($admin['email']); ?>
                    </p>
                    <p class="text-muted-custom mb-0">
                        <i class="fas fa-calendar-alt me-2"></i>Member since <?php echo $joined_date; ?>
                    </p>
                </div>
                <div>
                    <a href="settings.php" class="btn-edit">
                        <i class="fas fa-edit"></i> Edit Profile
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Stats Cards Row - 3 columns -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="text-muted-custom mb-1">Total Files</p>
                            <div class="stat-value"><?php echo number_format($total_files); ?></div>
                        </div>
                        <div class="bg-primary bg-opacity-10 p-2 rounded">
                            <i class="fas fa-file-alt fa-xl text-primary"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <small class="text-success"><i class="fas fa-chart-line me-1"></i> +12% this month</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="text-muted-custom mb-1">Total Folders</p>
                            <div class="stat-value"><?php echo number_format($total_folders); ?></div>
                        </div>
                        <div class="bg-success bg-opacity-10 p-2 rounded">
                            <i class="fas fa-folder fa-xl text-success"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <small class="text-success"><i class="fas fa-folder-tree me-1"></i> Organized structure</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="text-muted-custom mb-1">Storage Used</p>
                            <div class="stat-value"><?php echo formatFileSize($total_storage); ?></div>
                        </div>
                        <div class="bg-info bg-opacity-10 p-2 rounded">
                            <i class="fas fa-database fa-xl text-info"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <small class="text-warning"><i class="fas fa-chart-pie me-1"></i> <?php echo round($storage_percentage, 1); ?>% of 100GB</small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Two Column Layout -->
        <div class="row g-4 mb-4">
            <!-- Personal Information -->
            <div class="col-lg-5">
                <div class="info-card">
                    <h5 class="fw-semibold mb-3">
                        <i class="fas fa-user me-2 text-primary"></i>Personal Information
                    </h5>
                    <div class="mb-3">
                        <div class="info-label">Full Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($admin['fullname'] ?? 'Not set'); ?></div>
                    </div>
                    <div class="mb-3">
                        <div class="info-label">Email Address</div>
                        <div class="info-value"><?php echo htmlspecialchars($admin['email']); ?></div>
                    </div>
                    <div class="mb-3">
                        <div class="info-label">Email Domain</div>
                        <div class="info-value">
                            <span class="badge-custom" style="background: rgba(67, 97, 238, 0.15); color: var(--primary);"><?php echo $email_domain; ?></span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="info-label">Account Type</div>
                        <div class="info-value">
                            <span class="badge-custom" style="background: linear-gradient(135deg, var(--primary), var(--secondary)); color: white;">Administrator</span>
                            <span class="badge-custom ms-2" style="background: rgba(16, 185, 129, 0.2); color: #10b981;">Verified</span>
                        </div>
                    </div>
                    <div class="mb-0">
                        <div class="info-label">Member Since</div>
                        <div class="info-value"><?php echo $joined_date; ?></div>
                    </div>
                </div>
            </div>
            
            <!-- Storage Information -->
            <div class="col-lg-7">
                <div class="info-card">
                    <h5 class="fw-semibold mb-3">
                        <i class="fas fa-database me-2 text-primary"></i>Storage Information
                    </h5>
                    <div class="progress-wrapper">
                        <div class="progress-label">
                            <span>Storage Usage</span>
                            <span><?php echo round($storage_percentage, 1); ?>%</span>
                        </div>
                        <div class="progress-bar-custom">
                            <div class="progress-fill" style="width: <?php echo $storage_percentage; ?>%"></div>
                        </div>
                    </div>
                    <div class="stats-grid">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo formatFileSize($total_storage); ?></div>
                            <div class="stat-label">Used Space</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo formatFileSize(100 * 1024 * 1024 * 1024 - $total_storage); ?></div>
                            <div class="stat-label">Available Space</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo round($storage_percentage, 1); ?>%</div>
                            <div class="stat-label">Usage Rate</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- File Statistics Row -->
        <div class="row g-4 mb-4">
            <!-- File Type Distribution -->
            <div class="col-lg-6">
                <div class="info-card">
                    <h5 class="fw-semibold mb-3">
                        <i class="fas fa-chart-pie me-2 text-primary"></i>File Type Distribution
                    </h5>
                    <canvas id="fileTypeChart" style="max-height: 200px;"></canvas>
                    <div class="row mt-3 g-2">
                        <div class="col-6 col-md-4">
                            <small class="text-muted-custom"><i class="fas fa-image text-success me-1"></i> Images: <?php echo $file_types['images']; ?></small>
                        </div>
                        <div class="col-6 col-md-4">
                            <small class="text-muted-custom"><i class="fas fa-file-pdf text-danger me-1"></i> PDFs: <?php echo $file_types['pdfs']; ?></small>
                        </div>
                        <div class="col-6 col-md-4">
                            <small class="text-muted-custom"><i class="fas fa-video text-info me-1"></i> Videos: <?php echo $file_types['videos']; ?></small>
                        </div>
                        <div class="col-6 col-md-4">
                            <small class="text-muted-custom"><i class="fas fa-music text-purple me-1"></i> Audios: <?php echo $file_types['audios']; ?></small>
                        </div>
                        <div class="col-6 col-md-4">
                            <small class="text-muted-custom"><i class="fas fa-file-archive text-warning me-1"></i> Archives: <?php echo $file_types['archives']; ?></small>
                        </div>
                        <div class="col-6 col-md-4">
                            <small class="text-muted-custom"><i class="fas fa-file text-secondary me-1"></i> Others: <?php echo $file_types['others']; ?></small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Account Security -->
            <div class="col-lg-6">
                <div class="info-card">
                    <h5 class="fw-semibold mb-3">
                        <i class="fas fa-shield-alt me-2 text-primary"></i>Account Security
                    </h5>
                    <div class="security-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-lock text-primary me-2"></i>
                                <strong>Password</strong>
                                <p class="text-muted-custom small mb-0">Last changed: Recently</p>
                            </div>
                            <a href="settings.php" class="btn btn-sm" style="background: rgba(67, 97, 238, 0.15); color: var(--text-primary); border-radius: 8px; text-decoration: none; padding: 5px 12px; font-size: 12px;">Change</a>
                        </div>
                    </div>
                    <div class="security-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-envelope text-primary me-2"></i>
                                <strong>Email Address</strong>
                                <p class="text-muted-custom small mb-0"><?php echo htmlspecialchars($admin['email']); ?></p>
                            </div>
                            <a href="settings.php" class="btn btn-sm" style="background: rgba(67, 97, 238, 0.15); color: var(--text-primary); border-radius: 8px; text-decoration: none; padding: 5px 12px; font-size: 12px;">Update</a>
                        </div>
                    </div>
                    <div class="security-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-user-circle text-primary me-2"></i>
                                <strong>Profile Picture</strong>
                                <p class="text-muted-custom small mb-0">Customize your avatar</p>
                            </div>
                            <a href="settings.php" class="btn btn-sm" style="background: rgba(67, 97, 238, 0.15); color: var(--text-primary); border-radius: 8px; text-decoration: none; padding: 5px 12px; font-size: 12px;">Change</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Quick Stats Row -->
        <div class="row">
            <div class="col-12">
                <div class="info-card">
                    <h5 class="fw-semibold mb-3">
                        <i class="fas fa-chart-simple me-2 text-primary"></i>Quick Statistics
                    </h5>
                    <div class="row g-3">
                        <div class="col-md-3 col-6">
                            <div class="text-center p-3" style="background: var(--stat-bg); border-radius: 16px;">
                                <i class="fas fa-cloud-upload-alt fa-2x text-primary mb-2"></i>
                                <h6 class="mb-0 fw-bold" style="color: var(--text-primary);"><?php echo number_format($total_files); ?></h6>
                                <small class="text-muted-custom">Total Files</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="text-center p-3" style="background: var(--stat-bg); border-radius: 16px;">
                                <i class="fas fa-folder-open fa-2x text-success mb-2"></i>
                                <h6 class="mb-0 fw-bold" style="color: var(--text-primary);"><?php echo number_format($total_folders); ?></h6>
                                <small class="text-muted-custom">Total Folders</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="text-center p-3" style="background: var(--stat-bg); border-radius: 16px;">
                                <i class="fas fa-chart-line fa-2x text-info mb-2"></i>
                                <h6 class="mb-0 fw-bold" style="color: var(--text-primary);"><?php echo round($storage_percentage, 1); ?>%</h6>
                                <small class="text-muted-custom">Storage Used</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="text-center p-3" style="background: var(--stat-bg); border-radius: 16px;">
                                <i class="fas fa-calendar-week fa-2x text-warning mb-2"></i>
                                <h6 class="mb-0 fw-bold" style="color: var(--text-primary);"><?php echo date('M Y'); ?></h6>
                                <small class="text-muted-custom">Current Period</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Theme Toggle Functionality
    function setTheme(theme) {
        if (theme === 'light') {
            document.body.classList.remove('dark-mode');
            document.body.classList.add('light-mode');
            localStorage.setItem('theme', 'light');
            const themeIcon = document.getElementById('themeIcon');
            const themeText = document.getElementById('themeText');
            if (themeIcon) themeIcon.className = 'fas fa-sun';
            if (themeText) themeText.textContent = 'Light Mode';
        } else {
            document.body.classList.remove('light-mode');
            document.body.classList.add('dark-mode');
            localStorage.setItem('theme', 'dark');
            const themeIcon = document.getElementById('themeIcon');
            const themeText = document.getElementById('themeText');
            if (themeIcon) themeIcon.className = 'fas fa-moon';
            if (themeText) themeText.textContent = 'Dark Mode';
        }
    }
    
    // Check for saved theme preference
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme === 'light') {
        setTheme('light');
    } else {
        setTheme('dark');
    }
    
    // Theme toggle button event
    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            const isDark = document.body.classList.contains('dark-mode');
            if (isDark) {
                setTheme('light');
            } else {
                setTheme('dark');
            }
        });
    }
    
    // File Type Chart
    const ctx = document.getElementById('fileTypeChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Images', 'PDFs', 'Videos', 'Audios', 'Archives', 'Others'],
            datasets: [{
                data: [
                    <?php echo $file_types['images']; ?>,
                    <?php echo $file_types['pdfs']; ?>,
                    <?php echo $file_types['videos']; ?>,
                    <?php echo $file_types['audios']; ?>,
                    <?php echo $file_types['archives']; ?>,
                    <?php echo $file_types['others']; ?>
                ],
                backgroundColor: [
                    '#10b981',
                    '#ef4444',
                    '#3b82f6',
                    '#8b5cf6',
                    '#f59e0b',
                    '#64748b'
                ],
                borderWidth: 0,
                cutout: '65%'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 10,
                        font: { size: 10, color: getComputedStyle(document.body).getPropertyValue('--text-muted').trim() || '#94a3b8' }
                    }
                }
            }
        }
    });
    
    function goBack() {
        const referer = document.referrer;
        if (referer && (referer.includes('dashboard.php') || referer.includes('all_folders.php') || referer.includes('archive.php') || referer.includes('settings.php'))) {
            window.location.href = referer;
        } else {
            window.location.href = 'dashboard.php';
        }
    }
    </script>
</body>
</html>

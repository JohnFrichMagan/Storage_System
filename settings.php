<?php
// settings.php - Ultimate Professional Settings Page with Working Dark/Light Mode Toggle
require_once 'db.php';
redirectIfNotLoggedIn();

// Create uploads directory if not exists
if (!file_exists('uploads/admin/')) {
    mkdir('uploads/admin/', 0777, true);
}
if (!file_exists('uploads/profile_pics/')) {
    mkdir('uploads/profile_pics/', 0777, true);
}

// Get admin data
$stmt = $pdo->prepare("SELECT * FROM admin WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch();

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['change_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        if (password_verify($current, $admin['password'])) {
            if ($new === $confirm && strlen($new) >= 6) {
                $hashed = password_hash($new, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE admin SET password = ? WHERE id = ?");
                $stmt->execute([$hashed, $_SESSION['admin_id']]);
                $success = "Password changed successfully!";
            } elseif (strlen($new) < 6) {
                $error = "New password must be at least 6 characters";
            } else {
                $error = "New passwords do not match";
            }
        } else {
            $error = "Current password is incorrect";
        }
    }
    
    // Update profile (name)
    if (isset($_POST['update_profile'])) {
        $fullname = trim($_POST['fullname']);
        $email = trim($_POST['email']);
        
        if (!empty($fullname)) {
            $stmt = $pdo->prepare("UPDATE admin SET fullname = ?, email = ? WHERE id = ?");
            $stmt->execute([$fullname, $email, $_SESSION['admin_id']]);
            $_SESSION['admin_email'] = $email;
            $success_profile = "Profile updated successfully!";
            // Refresh admin data
            $stmt = $pdo->prepare("SELECT * FROM admin WHERE id = ?");
            $stmt->execute([$_SESSION['admin_id']]);
            $admin = $stmt->fetch();
        } else {
            $error_profile = "Name cannot be empty";
        }
    }
    
    // Upload profile picture
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $file_ext = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_ext, $allowed)) {
            $max_size = 5 * 1024 * 1024;
            if ($_FILES['profile_pic']['size'] <= $max_size) {
                if (!empty($admin['profile_pic']) && file_exists($admin['profile_pic'])) {
                    unlink($admin['profile_pic']);
                }
                
                $new_filename = 'user_' . $_SESSION['admin_id'] . '_' . time() . '.' . $file_ext;
                $upload_path = 'uploads/profile_pics/' . $new_filename;
                
                if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $upload_path)) {
                    $stmt = $pdo->prepare("UPDATE admin SET profile_pic = ? WHERE id = ?");
                    $stmt->execute([$upload_path, $_SESSION['admin_id']]);
                    $success_pic = "Profile picture updated successfully!";
                    $stmt = $pdo->prepare("SELECT * FROM admin WHERE id = ?");
                    $stmt->execute([$_SESSION['admin_id']]);
                    $admin = $stmt->fetch();
                } else {
                    $error_pic = "Failed to upload image";
                }
            } else {
                $error_pic = "File too large. Maximum 5MB";
            }
        } else {
            $error_pic = "Invalid file type. Allowed: JPG, PNG, GIF, WEBP";
        }
    }
    
    // Remove profile picture
    if (isset($_POST['remove_pic'])) {
        if (!empty($admin['profile_pic']) && file_exists($admin['profile_pic'])) {
            unlink($admin['profile_pic']);
        }
        $stmt = $pdo->prepare("UPDATE admin SET profile_pic = NULL WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $success_pic = "Profile picture removed successfully!";
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $admin = $stmt->fetch();
    }
}

$display_name = !empty($admin['fullname']) ? $admin['fullname'] : $admin['email'];
$first_letter = strtoupper(substr($display_name, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - FileStorage Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
        }
        
        /* Light Mode */
        body.light-mode {
            --bg-gradient-start: #f8fafc;
            --bg-gradient-end: #e2e8f0;
            --card-bg: rgba(255, 255, 255, 0.95);
            --card-border: rgba(0, 0, 0, 0.08);
            --text-primary: #1e293b;
            --text-secondary: #475569;
            --input-bg: rgba(0, 0, 0, 0.03);
            --input-border: rgba(0, 0, 0, 0.1);
            --input-text: #1e293b;
            --stat-bg: #f1f5f9;
            --security-bg: rgba(0, 0, 0, 0.03);
            --nav-bg: rgba(255, 255, 255, 0.9);
            --nav-border: rgba(0, 0, 0, 0.08);
            --nav-text: #1e293b;
        }
        
        /* Dark Mode */
        body.dark-mode {
            --bg-gradient-start: #0f172a;
            --bg-gradient-end: #1e293b;
            --card-bg: rgba(255, 255, 255, 0.05);
            --card-border: rgba(255, 255, 255, 0.08);
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --input-bg: rgba(255, 255, 255, 0.08);
            --input-border: rgba(255, 255, 255, 0.15);
            --input-text: white;
            --stat-bg: rgba(255, 255, 255, 0.05);
            --security-bg: rgba(255, 255, 255, 0.03);
            --nav-bg: rgba(15, 23, 42, 0.9);
            --nav-border: rgba(255, 255, 255, 0.1);
            --nav-text: white;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, var(--bg-gradient-start) 0%, var(--bg-gradient-end) 100%);
            min-height: 100vh;
            font-family: 'Plus Jakarta Sans', sans-serif;
            transition: all 0.3s ease;
        }
        
        .settings-container {
            max-width: 1200px;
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
            backdrop-filter: blur(10px);
            border: 1px solid var(--nav-border);
            padding: 12px 24px;
            border-radius: 14px;
            color: var(--nav-text);
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            cursor: pointer;
        }
        
        .btn-nav:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
            border-color: var(--primary);
        }
        
        /* Dark Mode Toggle Button */
        .theme-toggle-btn {
            background: var(--nav-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--nav-border);
            padding: 12px 20px;
            border-radius: 14px;
            color: var(--nav-text);
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }
        
        .theme-toggle-btn:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }
        
        /* Cards */
        .settings-card {
            background: var(--card-bg);
            backdrop-filter: blur(10px);
            border-radius: 28px;
            border: 1px solid var(--card-border);
            margin-bottom: 25px;
            overflow: hidden;
            transition: all 0.3s;
        }
        
        .settings-card:hover {
            transform: translateY(-3px);
            border-color: var(--primary);
        }
        
        .card-header-custom {
            background: linear-gradient(135deg, rgba(67, 97, 238, 0.15), rgba(63, 55, 201, 0.08));
            padding: 22px 28px;
            border-bottom: 1px solid var(--card-border);
        }
        
        .card-header-custom h5 {
            color: var(--text-primary);
            font-weight: 700;
            margin: 0;
            font-size: 1.2rem;
        }
        
        .card-header-custom i {
            margin-right: 10px;
            color: var(--primary);
        }
        
        .card-body-custom {
            padding: 28px;
        }
        
        /* Profile Section */
        .profile-wrapper {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .profile-avatar-wrapper {
            position: relative;
            margin-bottom: 20px;
        }
        
        .profile-avatar {
            width: 130px;
            height: 130px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary);
            box-shadow: 0 15px 30px -10px rgba(0, 0, 0, 0.2);
            transition: transform 0.3s;
        }
        
        .profile-avatar-placeholder {
            width: 130px;
            height: 130px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 52px;
            color: white;
            border: 3px solid var(--primary);
            box-shadow: 0 15px 30px -10px rgba(0, 0, 0, 0.2);
        }
        
        .profile-avatar:hover {
            transform: scale(1.03);
        }
        
        .profile-actions {
            display: flex;
            gap: 12px;
            justify-content: center;
            margin-top: 15px;
        }
        
        .btn-outline-custom {
            padding: 8px 20px;
            border-radius: 40px;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.3s;
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            color: var(--text-primary);
        }
        
        .btn-outline-custom:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }
        
        /* Form Styles */
        .form-group {
            margin-bottom: 24px;
            position: relative;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .form-control-modern {
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: 16px;
            padding: 14px 18px;
            font-size: 14px;
            transition: all 0.3s;
            color: var(--input-text);
            width: 100%;
            padding-right: 50px;
        }
        
        .form-control-modern:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }
        
        .form-control-modern:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        /* Password Toggle Button */
        .password-toggle-btn {
            position: absolute;
            right: 16px;
            bottom: 14px;
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
            transition: color 0.3s;
            font-size: 18px;
            padding: 0;
            z-index: 10;
        }
        
        .password-toggle-btn:hover {
            color: var(--primary);
        }
        
        /* Storage Card */
        .storage-stats {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            margin-top: 20px;
        }
        
        .storage-stat-item {
            flex: 1;
            text-align: center;
            padding: 18px;
            background: var(--stat-bg);
            border-radius: 20px;
            transition: all 0.3s;
        }
        
        .storage-stat-item:hover {
            transform: translateY(-2px);
        }
        
        .storage-stat-number {
            font-size: 24px;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .storage-stat-label {
            font-size: 12px;
            color: var(--text-secondary);
            margin-top: 5px;
        }
        
        .progress-wrapper {
            margin-bottom: 20px;
        }
        
        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 14px;
            color: var(--text-secondary);
        }
        
        .progress-bar-modern {
            height: 8px;
            background: var(--input-bg);
            border-radius: 10px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            border-radius: 10px;
            transition: width 0.5s ease;
        }
        
        /* Button Styles */
        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
            padding: 14px;
            border-radius: 40px;
            font-weight: 600;
            transition: all 0.3s;
            width: 100%;
            color: white;
        }
        
        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -8px rgba(67, 97, 238, 0.4);
        }
        
        /* Toast Notification */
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
        
        /* Alert Styles */
        .alert-custom {
            border-radius: 16px;
            border: none;
            padding: 14px 18px;
            margin-bottom: 20px;
        }
        
        .alert-success-custom {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #10b981;
        }
        
        .alert-danger-custom {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #ef4444;
        }
        
        /* Security Tips */
        .security-tips {
            background: var(--security-bg);
            border-radius: 20px;
            padding: 16px;
            margin-top: 20px;
        }
        
        .security-tips ul {
            margin: 10px 0 0 20px;
            color: var(--text-secondary);
            font-size: 13px;
        }
        
        .security-tips li {
            margin: 5px 0;
        }
        
        /* Strength Meter */
        .strength-meter {
            margin-top: 8px;
        }
        
        .strength-bar {
            height: 4px;
            background: var(--input-bg);
            border-radius: 2px;
            overflow: hidden;
            margin-top: 5px;
        }
        
        .strength-fill {
            height: 100%;
            width: 0%;
            transition: width 0.3s, background 0.3s;
        }
        
        .strength-text {
            font-size: 11px;
            margin-top: 5px;
            color: var(--text-secondary);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .settings-container {
                padding: 20px 15px;
            }
            .storage-stats {
                flex-direction: column;
                gap: 12px;
            }
            .profile-actions {
                flex-direction: column;
            }
            .btn-outline-custom {
                width: 100%;
            }
            .nav-buttons {
                flex-direction: column;
            }
            .nav-left {
                width: 100%;
                justify-content: space-between;
            }
        }
    </style>
</head>
<body class="dark-mode">
    <div class="settings-container">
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
        
        <!-- Profile Picture Card -->
        <div class="settings-card">
            <div class="card-header-custom">
                <h5><i class="fas fa-user-circle"></i> Profile Picture</h5>
            </div>
            <div class="card-body-custom">
                <div class="profile-wrapper">
                    <div class="profile-avatar-wrapper">
                        <?php if (!empty($admin['profile_pic']) && file_exists($admin['profile_pic'])): ?>
                            <img src="<?php echo $admin['profile_pic']; ?>" class="profile-avatar" alt="Profile Picture">
                        <?php else: ?>
                            <div class="profile-avatar-placeholder">
                                <i class="fas fa-user"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="profile-actions">
                        <form method="POST" enctype="multipart/form-data" id="profilePicForm" style="display: inline-block;">
                            <button type="button" class="btn-outline-custom" onclick="document.getElementById('profile_pic_input').click()">
                                <i class="fas fa-camera me-2"></i> Change Photo
                            </button>
                            <input type="file" name="profile_pic" id="profile_pic_input" accept="image/*" style="display: none;">
                        </form>
                        <?php if (!empty($admin['profile_pic'])): ?>
                        <form method="POST" style="display: inline-block;">
                            <button type="submit" name="remove_pic" class="btn-outline-custom">
                                <i class="fas fa-trash-alt me-2"></i> Remove Photo
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                    
                    <?php if(isset($success_pic)): ?>
                        <div class="alert alert-success-custom alert-custom mt-3 mb-0 w-100"><?php echo $success_pic; ?></div>
                    <?php endif; ?>
                    <?php if(isset($error_pic)): ?>
                        <div class="alert alert-danger-custom alert-custom mt-3 mb-0 w-100"><?php echo $error_pic; ?></div>
                    <?php endif; ?>
                    <small class="text-muted mt-3"></small>
                </div>
            </div>
        </div>
        
        <!-- Profile Information Card -->
        <div class="settings-card">
            <div class="card-header-custom">
                <h5><i class="fas fa-info-circle"></i> Profile Information</h5>
            </div>
            <div class="card-body-custom">
                <?php if(isset($success_profile)): ?>
                    <div class="alert alert-success-custom alert-custom alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i> <?php echo $success_profile; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if(isset($error_profile)): ?>
                    <div class="alert alert-danger-custom alert-custom alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error_profile; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <form method="POST" id="profileForm">
                    <div class="form-group">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="fullname" class="form-control-modern" value="<?php echo htmlspecialchars($admin['fullname'] ?? ''); ?>" placeholder="Enter your full name">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control-modern" value="<?php echo htmlspecialchars($admin['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Member Since</label>
                        <input type="text" class="form-control-modern" value="<?php echo date('F d, Y', strtotime($admin['created_at'])); ?>" disabled>
                    </div>
                    <button type="submit" name="update_profile" class="btn-primary-custom">
                        <i class="fas fa-save me-2"></i> Update Profile
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Change Password Card with Eye Toggle -->
        <div class="settings-card">
            <div class="card-header-custom">
                <h5><i class="fas fa-lock"></i> Change Password</h5>
            </div>
            <div class="card-body-custom">
                <?php if(isset($success)): ?>
                    <div class="alert alert-success-custom alert-custom alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i> <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger-custom alert-custom alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <form method="POST" id="settingsForm">
                    <div class="form-group">
                        <label class="form-label">Current Password</label>
                        <div style="position: relative;">
                            <input type="password" name="current_password" id="current_password" class="form-control-modern" required>
                            <button type="button" class="password-toggle-btn" onclick="togglePassword('current_password')">
                                <i class="fas fa-eye-slash"></i>
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">New Password</label>
                        <div style="position: relative;">
                            <input type="password" name="new_password" id="new_password" class="form-control-modern" required>
                            <button type="button" class="password-toggle-btn" onclick="togglePassword('new_password')">
                                <i class="fas fa-eye-slash"></i>
                            </button>
                        </div>
                        <div class="strength-meter">
                            <div class="strength-bar">
                                <div class="strength-fill" id="strengthFill"></div>
                            </div>
                            <div class="strength-text" id="strengthText"></div>
                        </div>
                        <small class="text-muted">Minimum 6 characters</small>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirm New Password</label>
                        <div style="position: relative;">
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control-modern" required>
                            <button type="button" class="password-toggle-btn" onclick="togglePassword('confirm_password')">
                                <i class="fas fa-eye-slash"></i>
                            </button>
                        </div>
                        <div id="passwordMatchError" class="text-danger small mt-1 d-none">Passwords do not match</div>
                    </div>
                    <button type="submit" name="change_password" class="btn-primary-custom">
                        <i class="fas fa-key me-2"></i> Change Password
                    </button>
                </form>
                
                <!-- Security Tips -->
                <div class="security-tips">
                    <small><i class="fas fa-shield-alt me-1 text-primary"></i> <strong>Password Security Tips:</strong></small>
                    <ul>
                        <li>Use at least 8 characters</li>
                        <li>Include uppercase and lowercase letters</li>
                        <li>Add numbers and special characters</li>
                        <li>Avoid using common words or personal information</li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Storage Info Card -->
        <div class="settings-card">
            <div class="card-header-custom">
                <h5><i class="fas fa-database"></i> Storage Information</h5>
            </div>
            <div class="card-body-custom">
                <?php
                $total_space = 100 * 1024 * 1024 * 1024;
                $used_space = getTotalStorageUsed($pdo);
                $free_space = $total_space - $used_space;
                $percentage = ($used_space / $total_space) * 100;
                ?>
                <div class="progress-wrapper">
                    <div class="progress-label">
                        <span>Storage Usage</span>
                        <span><?php echo round($percentage, 1); ?>%</span>
                    </div>
                    <div class="progress-bar-modern">
                        <div class="progress-fill" style="width: <?php echo $percentage; ?>%"></div>
                    </div>
                </div>
                
                <div class="storage-stats">
                    <div class="storage-stat-item">
                        <div class="storage-stat-number"><?php echo formatFileSize($used_space); ?></div>
                        <div class="storage-stat-label">Used Space</div>
                    </div>
                    <div class="storage-stat-item">
                        <div class="storage-stat-number"><?php echo formatFileSize($free_space); ?></div>
                        <div class="storage-stat-label">Available Space</div>
                    </div>
                    <div class="storage-stat-item">
                        <div class="storage-stat-number"><?php echo round($percentage, 1); ?>%</div>
                        <div class="storage-stat-label">Usage Percentage</div>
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
            document.getElementById('themeIcon').className = 'fas fa-sun';
            document.getElementById('themeText').textContent = 'Light Mode';
        } else {
            document.body.classList.remove('light-mode');
            document.body.classList.add('dark-mode');
            localStorage.setItem('theme', 'dark');
            document.getElementById('themeIcon').className = 'fas fa-moon';
            document.getElementById('themeText').textContent = 'Dark Mode';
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
    document.getElementById('themeToggle').addEventListener('click', function() {
        const isDark = document.body.classList.contains('dark-mode');
        if (isDark) {
            setTheme('light');
        } else {
            setTheme('dark');
        }
    });
    
    // Auto-submit profile picture form when file is selected
    document.getElementById('profile_pic_input').addEventListener('change', function() {
        if (this.files.length > 0) {
            document.getElementById('profilePicForm').submit();
        }
    });
    
    // Password toggle function
    function togglePassword(fieldId) {
        const field = document.getElementById(fieldId);
        const btn = field.nextElementSibling;
        const icon = btn.querySelector('i');
        
        if (field.type === 'password') {
            field.type = 'text';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        } else {
            field.type = 'password';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        }
    }
    
    // Password strength checker
    const newPassword = document.getElementById('new_password');
    const strengthFill = document.getElementById('strengthFill');
    const strengthText = document.getElementById('strengthText');
    
    function checkPasswordStrength(password) {
        let strength = 0;
        
        if (password.length >= 6) strength++;
        if (password.length >= 10) strength++;
        if (/[A-Z]/.test(password)) strength++;
        if (/[0-9]/.test(password)) strength++;
        if (/[^A-Za-z0-9]/.test(password)) strength++;
        
        const percentage = (strength / 5) * 100;
        strengthFill.style.width = percentage + '%';
        
        let color, text;
        if (strength <= 1) {
            color = '#ef4444';
            text = 'Weak';
        } else if (strength <= 3) {
            color = '#f59e0b';
            text = 'Medium';
        } else {
            color = '#10b981';
            text = 'Strong';
        }
        
        strengthFill.style.background = color;
        strengthText.textContent = text;
        strengthText.style.color = color;
    }
    
    if (newPassword) {
        newPassword.addEventListener('input', function() {
            checkPasswordStrength(this.value);
        });
    }
    
    // Password match validation
    const confirmPassword = document.getElementById('confirm_password');
    const passwordError = document.getElementById('passwordMatchError');
    
    function validatePasswordMatch() {
        if (newPassword && confirmPassword && newPassword.value !== confirmPassword.value) {
            passwordError.classList.remove('d-none');
            return false;
        } else if (passwordError) {
            passwordError.classList.add('d-none');
            return true;
        }
        return true;
    }
    
    if (newPassword && confirmPassword) {
        newPassword.addEventListener('keyup', validatePasswordMatch);
        confirmPassword.addEventListener('keyup', validatePasswordMatch);
    }
    
    document.getElementById('settingsForm').addEventListener('submit', function(e) {
        if (!validatePasswordMatch()) {
            e.preventDefault();
            showNotification('Passwords do not match!', 'danger');
        } else if (newPassword && newPassword.value.length < 6) {
            e.preventDefault();
            showNotification('Password must be at least 6 characters!', 'danger');
        }
    });
    
    function showNotification(message, type = 'success') {
        const toast = $(`
            <div class="toast-notification">
                <div class="alert alert-${type === 'success' ? 'success-custom' : 'danger-custom'} alert-custom" role="alert" style="background: ${type === 'success' ? 'rgba(16,185,129,0.15)' : 'rgba(239,68,68,0.15)'}; border: 1px solid ${type === 'success' ? 'rgba(16,185,129,0.3)' : 'rgba(239,68,68,0.3)'}; color: ${type === 'success' ? '#10b981' : '#ef4444'}; border-radius: 16px; padding: 12px 16px;">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} me-2"></i>
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        `);
        $('body').append(toast);
        setTimeout(() => toast.fadeOut(() => toast.remove()), 3000);
    }
    
    function goBack() {
        const referer = document.referrer;
        if (referer && (referer.includes('dashboard.php') || referer.includes('all_folders.php') || referer.includes('archive.php') || referer.includes('profile.php'))) {
            window.location.href = referer;
        } else {
            window.location.href = 'dashboard.php';
        }
    }
    
    // Prevent accidental navigation if form has unsaved changes
    let formChanged = false;
    document.querySelectorAll('#settingsForm input, #profileForm input').forEach(input => {
        input.addEventListener('change', () => { formChanged = true; });
        input.addEventListener('input', () => { formChanged = true; });
    });
    
    window.addEventListener('beforeunload', function(e) {
        if (formChanged) {
            e.preventDefault();
            e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
            return e.returnValue;
        }
    });
    
    document.getElementById('settingsForm').addEventListener('submit', () => { formChanged = false; });
    document.getElementById('profileForm').addEventListener('submit', () => { formChanged = false; });
    </script>
</body>
</html>
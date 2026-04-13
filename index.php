<?php
// index.php - Ultimate Professional Landing Page with Premium Features
require_once 'db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FileStorage Pro - Enterprise Cloud Storage Solution</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3730a3;
            --secondary: #3f37c9;
            --accent: #4895ef;
            --success: #10b981;
            --dark: #0f172a;
            --darker: #0b1120;
            --light: #f8fafc;
            --gray: #64748b;
            --border: #e2e8f0;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
            min-height: 100vh;
            color: var(--light);
        }
        
        /* Modern Navbar */
        .navbar-modern {
            padding: 20px 0;
            background: rgba(15, 23, 42, 0.9);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
            transition: all 0.3s;
        }
        
        .navbar-modern.scrolled {
            padding: 12px 0;
            background: rgba(15, 23, 42, 0.98);
        }
        
        .logo {
            font-size: 28px;
            font-weight: 800;
            background: linear-gradient(135deg, #fff, var(--primary));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        /* Hero Section */
        .hero-section {
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding-top: 80px;
            position: relative;
            overflow: hidden;
        }
        
        /* Animated Gradient Background */
        .gradient-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -2;
        }
        
        .gradient-bg::before {
            content: '';
            position: absolute;
            top: 20%;
            left: -20%;
            width: 80%;
            height: 60%;
            background: radial-gradient(circle, rgba(67, 97, 238, 0.3), transparent);
            filter: blur(80px);
            animation: pulse 8s ease-in-out infinite;
        }
        
        .gradient-bg::after {
            content: '';
            position: absolute;
            bottom: 10%;
            right: -10%;
            width: 60%;
            height: 50%;
            background: radial-gradient(circle, rgba(139, 92, 246, 0.3), transparent);
            filter: blur(80px);
            animation: pulse 8s ease-in-out infinite reverse;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 0.5; transform: scale(1); }
            50% { opacity: 1; transform: scale(1.1); }
        }
        
        /* Floating Particles */
        .particles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
        }
        
        .particle {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: floatParticle 15s infinite linear;
        }
        
        @keyframes floatParticle {
            0% {
                transform: translateY(100vh) rotate(0deg);
                opacity: 0;
            }
            10% {
                opacity: 0.5;
            }
            90% {
                opacity: 0.5;
            }
            100% {
                transform: translateY(-100vh) rotate(720deg);
                opacity: 0;
            }
        }
        
        /* Main Hero Card */
        .hero-card {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(20px);
            border-radius: 48px;
            padding: 60px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            animation: fadeInUp 0.8s ease-out;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .badge-premium {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            padding: 8px 20px;
            border-radius: 100px;
            font-size: 14px;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 30px;
            letter-spacing: 0.5px;
            animation: shimmer 2s infinite;
        }
        
        @keyframes shimmer {
            0% { opacity: 1; }
            50% { opacity: 0.8; }
            100% { opacity: 1; }
        }
        
        .hero-title {
            font-size: 64px;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 24px;
            background: linear-gradient(135deg, #fff, #94a3b8);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .hero-subtitle {
            font-size: 18px;
            color: #94a3b8;
            margin-bottom: 32px;
            line-height: 1.6;
        }
        
        /* CTA Button */
        .btn-cta-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
            padding: 16px 40px;
            border-radius: 60px;
            font-weight: 700;
            font-size: 16px;
            transition: all 0.3s;
            box-shadow: 0 10px 25px -5px rgba(67, 97, 238, 0.4);
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .btn-cta-primary::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .btn-cta-primary:hover::before {
            width: 300px;
            height: 300px;
        }
        
        .btn-cta-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 35px -8px rgba(67, 97, 238, 0.5);
            color: white;
        }
        
        .btn-cta-secondary {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 16px 32px;
            border-radius: 60px;
            font-weight: 600;
            transition: all 0.3s;
            color: white;
        }
        
        .btn-cta-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
            color: white;
        }
        
        /* Stat Cards */
        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: 24px;
            padding: 24px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.08);
            transition: all 0.3s;
            animation: fadeInUp 0.6s ease-out;
            animation-fill-mode: both;
        }
        
        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }
        
        .stat-card:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(67, 97, 238, 0.3);
        }
        
        .stat-number {
            font-size: 48px;
            font-weight: 800;
            background: linear-gradient(135deg, #fff, var(--primary));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 8px;
        }
        
        .stat-label {
            font-size: 14px;
            color: #94a3b8;
            font-weight: 500;
        }
        
        /* Feature Cards */
        .feature-card-modern {
            background: rgba(255, 255, 255, 0.04);
            backdrop-filter: blur(10px);
            border-radius: 28px;
            padding: 32px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.06);
            transition: all 0.3s;
            animation: fadeInUp 0.6s ease-out;
            animation-fill-mode: both;
        }
        
        .feature-card-modern:nth-child(1) { animation-delay: 0.1s; }
        .feature-card-modern:nth-child(2) { animation-delay: 0.2s; }
        .feature-card-modern:nth-child(3) { animation-delay: 0.3s; }
        .feature-card-modern:nth-child(4) { animation-delay: 0.4s; }
        .feature-card-modern:nth-child(5) { animation-delay: 0.5s; }
        .feature-card-modern:nth-child(6) { animation-delay: 0.6s; }
        
        .feature-card-modern:hover {
            transform: translateY(-8px);
            background: rgba(255, 255, 255, 0.07);
            border-color: rgba(67, 97, 238, 0.4);
        }
        
        .feature-icon-modern {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, rgba(67, 97, 238, 0.2), rgba(63, 55, 201, 0.2));
            border-radius: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
            border: 1px solid rgba(67, 97, 238, 0.3);
            transition: all 0.3s;
        }
        
        .feature-card-modern:hover .feature-icon-modern {
            transform: scale(1.1) rotate(5deg);
            background: linear-gradient(135deg, rgba(67, 97, 238, 0.3), rgba(63, 55, 201, 0.3));
        }
        
        .feature-icon-modern i {
            font-size: 36px;
            color: var(--primary);
        }
        
        .feature-title {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 12px;
        }
        
        .feature-desc {
            font-size: 14px;
            color: #94a3b8;
            line-height: 1.5;
        }
        
        /* Trust Section */
        .trust-section {
            margin-top: 60px;
            padding-top: 40px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }
        
        .trust-text {
            font-size: 13px;
            color: #64748b;
            letter-spacing: 1px;
        }
        
        /* Premium Login Modal */
        .login-modal .modal-content {
            background: linear-gradient(135deg, #1a1a2e, #16213e);
            border-radius: 32px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            overflow: hidden;
            position: relative;
            animation: modalPop 0.4s ease-out;
        }
        
        @keyframes modalPop {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }
        
        .login-modal .modal-content::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 250px;
            height: 250px;
            background: radial-gradient(circle, rgba(67, 97, 238, 0.2), transparent);
            border-radius: 50%;
        }
        
        .login-modal .modal-content::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -20%;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(139, 92, 246, 0.15), transparent);
            border-radius: 50%;
        }
        
        .modal-header-premium {
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding: 32px 32px 24px;
            background: transparent;
            position: relative;
            z-index: 1;
        }
        
        .modal-header-premium h5 {
            font-weight: 800;
            font-size: 28px;
            background: linear-gradient(135deg, #fff, var(--primary));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        /* Close button positioned at top right */
        .modal-close-btn {
            position: absolute;
            top: 20px;
            right: 24px;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            border: none;
            color: #94a3b8;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
            z-index: 10;
        }
        
        .modal-close-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            transform: rotate(90deg);
        }
        
        .modal-body-premium {
            padding: 32px;
            position: relative;
            z-index: 1;
        }
        
        /* Premium Form Styles */
        .input-group-premium {
            position: relative;
            margin-bottom: 24px;
        }
        
        .input-premium {
            width: 100%;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 16px 20px 16px 52px;
            color: white;
            font-size: 15px;
            transition: all 0.3s;
        }
        
        .input-premium:focus {
            outline: none;
            border-color: var(--primary);
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }
        
        .input-premium::placeholder {
            color: #64748b;
        }
        
        .input-icon-premium {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
            font-size: 18px;
        }
        
        /* Password Field Toggle */
        .password-toggle {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #64748b;
            transition: color 0.3s;
            z-index: 10;
        }
        
        .password-toggle:hover {
            color: var(--primary);
        }
        
        /* Login Button Premium */
        .btn-login-premium {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
            padding: 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 16px;
            transition: all 0.3s;
            width: 100%;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .btn-login-premium::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .btn-login-premium:hover::before {
            width: 300px;
            height: 300px;
        }
        
        .btn-login-premium:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px -8px rgba(67, 97, 238, 0.5);
        }
        
        /* Divider */
        .divider-premium {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 24px 0;
            color: #64748b;
            font-size: 12px;
        }
        
        .divider-premium::before,
        .divider-premium::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        
        .divider-premium::before {
            margin-right: 16px;
        }
        
        .divider-premium::after {
            margin-left: 16px;
        }
        
        /* Alert Styles */
        .alert-premium {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.3);
            border-radius: 16px;
            padding: 12px 16px;
            color: #10b981;
            font-size: 14px;
        }
        
        .alert-premium-danger {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #ef4444;
        }
        
        /* Scroll to Top Button */
        .scroll-top {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
            color: white;
            cursor: pointer;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s;
            z-index: 999;
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }
        
        .scroll-top.show {
            opacity: 1;
            visibility: visible;
        }
        
        .scroll-top:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.4);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .hero-card {
                padding: 32px 24px;
            }
            .hero-title {
                font-size: 36px;
            }
            .stat-number {
                font-size: 32px;
            }
            .feature-card-modern {
                padding: 24px;
            }
            .modal-header-premium h5 {
                font-size: 24px;
            }
            .modal-body-premium {
                padding: 24px;
            }
            .scroll-top {
                bottom: 20px;
                right: 20px;
                width: 40px;
                height: 40px;
            }
        }
    </style>
</head>
<body>
    <!-- Modern Navbar -->
    <nav class="navbar-modern" id="navbar">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="logo"><i class="fas fa-cloud-upload-alt me-2"></i>FileStorage</span>
                </div>
                <div>
                    <button class="btn-cta-secondary" data-bs-toggle="modal" data-bs-target="#loginModal" style="padding: 10px 24px;">
                        <i class="fas fa-lock me-2"></i>Admin Login
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <!-- Animated Background -->
    <div class="gradient-bg"></div>
    <div class="particles" id="particles"></div>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10 text-center">
                    <div class="hero-card">
                        <div class="badge-premium">
                            <i class="fas fa-crown me-2"></i>Enterprise Solution
                        </div>
                        <h1 class="hero-title">
                            Secure Cloud Storage<br>for Modern Enterprises
                        </h1>
                        <p class="hero-subtitle">
                            Manage, organize, and secure your business files with enterprise-grade<br>
                            encryption and real-time collaboration tools.
                        </p>
                        <div class="d-flex gap-3 justify-content-center flex-wrap">
                            <button class="btn-cta-primary" data-bs-toggle="modal" data-bs-target="#loginModal">
                                <i class="fas fa-arrow-right-to-bracket me-2"></i>Get Started
                            </button>
                            <button class="btn-cta-secondary" onclick="window.location.href='#features'">
                                <i class="fas fa-play me-2"></i>Watch Demo
                            </button>
                        </div>
                    </div>
                    
                    <!-- Stats Section -->
                    <div class="row mt-5 g-4">
                        <div class="col-md-3 col-6">
                            <div class="stat-card">
                                <div class="stat-number" id="statFiles">0</div>
                                <div class="stat-label">Files Stored</div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="stat-card">
                                <div class="stat-number" id="statUsers">0</div>
                                <div class="stat-label">Active Admins</div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="stat-card">
                                <div class="stat-number" id="statStorage">0</div>
                                <div class="stat-label">TB Stored</div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="stat-card">
                                <div class="stat-number" id="statFolders">0</div>
                                <div class="stat-label">Folders</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Features Section -->
                    <div id="features" class="row mt-5 g-4">
                        <div class="col-md-4">
                            <div class="feature-card-modern">
                                <div class="feature-icon-modern">
                                    <i class="fas fa-shield-alt"></i>
                                </div>
                                <h3 class="feature-title">Bank-Level Security</h3>
                                <p class="feature-desc">256-bit AES encryption with multi-factor authentication and real-time threat detection.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="feature-card-modern">
                                <div class="feature-icon-modern">
                                    <i class="fas fa-bolt"></i>
                                </div>
                                <h3 class="feature-title">Lightning Fast</h3>
                                <p class="feature-desc">Optimized CDN delivery with sub-second response times for global access.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="feature-card-modern">
                                <div class="feature-icon-modern">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                                <h3 class="feature-title">Analytics Dashboard</h3>
                                <p class="feature-desc">Real-time insights with detailed usage reports and predictive analytics.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="feature-card-modern">
                                <div class="feature-icon-modern">
                                    <i class="fas fa-infinity"></i>
                                </div>
                                <h3 class="feature-title">Scalable Storage</h3>
                                <p class="feature-desc">Scale from 100GB to unlimited storage as your business grows.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="feature-card-modern">
                                <div class="feature-icon-modern">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <h3 class="feature-title">99.9% Uptime</h3>
                                <p class="feature-desc">Enterprise-grade infrastructure with automatic failover and backup.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="feature-card-modern">
                                <div class="feature-icon-modern">
                                    <i class="fas fa-headset"></i>
                                </div>
                                <h3 class="feature-title">24/7 Support</h3>
                                <p class="feature-desc">Dedicated support team with enterprise SLAs and priority response.</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Trust Section -->
                    <div class="trust-section">
                        <p class="trust-text">
                            <i class="fas fa-check-circle me-1"></i> Trusted by leading enterprises worldwide
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Premium Login Modal -->
    <div class="modal fade login-modal" id="loginModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <!-- Close button at top right -->
                <button type="button" class="modal-close-btn" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i>
                </button>
                
                <div class="modal-header-premium">
                    <h5 class="mb-0">
                        <i class="fas fa-shield-alt me-2" style="color: var(--primary);"></i>
                        Secure Access
                    </h5>
                </div>
                <div class="modal-body-premium">
                    <div id="loginAlert"></div>
                    
                    <form id="loginForm">
                        <div class="input-group-premium">
                            <i class="fas fa-envelope input-icon-premium"></i>
                            <input type="email" class="input-premium" id="email" name="email" placeholder="Email Address" required autocomplete="off">
                        </div>
                        
                        <div class="input-group-premium">
                            <i class="fas fa-lock input-icon-premium"></i>
                            <input type="password" class="input-premium" id="password" name="password" placeholder="Password" required>
                            <i class="fas fa-eye-slash password-toggle" id="togglePassword"></i>
                        </div>
                        
                        <button type="submit" class="btn-login-premium" id="loginBtn">
                            <span class="normal-text"><i class="fas fa-arrow-right-to-bracket me-2"></i>Sign In</span>
                            <span class="loading-text d-none"><i class="fas fa-spinner fa-spin me-2"></i>Authenticating...</span>
                        </button>
                    </form>
                    
                    <div class="divider-premium">Secure Connection</div>
                    
                    <div class="text-center mt-4">
                        <small style="color: #64748b !important;">
                            <i class="fas fa-shield-alt me-1"></i> End-to-end encrypted
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scroll to Top Button -->
    <button class="scroll-top" id="scrollTopBtn">
        <i class="fas fa-arrow-up"></i>
    </button>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Navbar scroll effect
    window.addEventListener('scroll', function() {
        const navbar = document.getElementById('navbar');
        if (window.scrollY > 50) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    });
    
    // Scroll to Top Button
    const scrollTopBtn = document.getElementById('scrollTopBtn');
    window.addEventListener('scroll', function() {
        if (window.scrollY > 300) {
            scrollTopBtn.classList.add('show');
        } else {
            scrollTopBtn.classList.remove('show');
        }
    });
    
    scrollTopBtn.addEventListener('click', function() {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
    
    // Create floating particles
    function createParticles() {
        const particlesContainer = document.getElementById('particles');
        const particleCount = 40;
        
        for (let i = 0; i < particleCount; i++) {
            const particle = document.createElement('div');
            particle.className = 'particle';
            const size = Math.random() * 5 + 2;
            particle.style.width = size + 'px';
            particle.style.height = size + 'px';
            particle.style.left = Math.random() * 100 + '%';
            particle.style.animationDelay = Math.random() * 20 + 's';
            particle.style.animationDuration = Math.random() * 15 + 10 + 's';
            particlesContainer.appendChild(particle);
        }
    }
    
    createParticles();
    
    // Password Toggle
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    
    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    }
    
    function showNotification(message, type) {
        const alertDiv = $('#loginAlert');
        const alertClass = type === 'success' ? 'alert-premium' : 'alert-premium-danger';
        alertDiv.html(`<div class="alert ${alertClass} alert-dismissible fade show" role="alert"><i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} me-2"></i>${message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`);
        setTimeout(() => {
            alertDiv.html('');
        }, 3000);
    }
    
    // Animated Counter
    function animateCounter(element, start, end, duration) {
        let startTimestamp = null;
        const step = (timestamp) => {
            if (!startTimestamp) startTimestamp = timestamp;
            const progress = Math.min((timestamp - startTimestamp) / duration, 1);
            const value = Math.floor(progress * (end - start) + start);
            element.textContent = value.toLocaleString();
            if (progress < 1) {
                window.requestAnimationFrame(step);
            }
        };
        window.requestAnimationFrame(step);
    }
    
    // Format bytes to TB
    function bytesToTB(bytes) {
        const tb = bytes / (1024 * 1024 * 1024 * 1024);
        return tb.toFixed(1);
    }
    
    // Fetch stats from server
    function fetchStats() {
        $.ajax({
            url: 'get_stats.php',
            method: 'GET',
            success: function(response) {
                const stats = JSON.parse(response);
                animateCounter(document.getElementById('statFiles'), 0, stats.total_files || 0, 2000);
                animateCounter(document.getElementById('statUsers'), 0, stats.total_admins || 1, 2000);
                const tbValue = bytesToTB(stats.total_storage || 0);
                document.getElementById('statStorage').textContent = tbValue;
                animateCounter(document.getElementById('statFolders'), 0, stats.total_folders || 0, 2000);
            }
        });
    }
    
    fetchStats();
    setInterval(fetchStats, 30000);
    
    // Login Form
    $('#loginForm').on('submit', function(e) {
        e.preventDefault();
        
        const $btn = $('#loginBtn');
        const $normalText = $btn.find('.normal-text');
        const $loadingText = $btn.find('.loading-text');
        
        $btn.prop('disabled', true);
        $normalText.addClass('d-none');
        $loadingText.removeClass('d-none');
        
        $.ajax({
            url: 'login.php',
            method: 'POST',
            data: {
                email: $('#email').val(),
                password: $('#password').val()
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showNotification(response.message, 'success');
                    setTimeout(function() {
                        window.location.href = 'dashboard.php';
                    }, 1000);
                } else {
                    showNotification(response.message, 'danger');
                    $btn.prop('disabled', false);
                    $normalText.removeClass('d-none');
                    $loadingText.addClass('d-none');
                }
            },
            error: function() {
                showNotification('Connection error. Please try again.', 'danger');
                $btn.prop('disabled', false);
                $normalText.removeClass('d-none');
                $loadingText.addClass('d-none');
            }
        });
    });
    
    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });
    
    // Add animation on scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);
    
    document.querySelectorAll('.feature-card-modern, .stat-card').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'all 0.6s ease-out';
        observer.observe(el);
    });
    </script>
</body>
</html>
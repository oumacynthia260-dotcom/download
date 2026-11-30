<?php
/**
 * Change Password Page
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'change-password.php';
    header('Location: login_register.php');
    exit();
}

require_once 'config/database.php';
require_once 'includes/functions.php';

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'];
$userEmail = $_SESSION['user_email'];
$userRole = $_SESSION['user_role'];
$success = '';
$error = '';

// Get user stats for sidebar
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_verifications,
        SUM(CASE WHEN is_authentic = 1 THEN 1 ELSE 0 END) as authentic_count
    FROM verifications 
    WHERE user_id = ?
");
$stmt->execute([$userId]);
$userStats = $stmt->fetch();

// Get notification count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$userId]);
$unreadNotifications = $stmt->fetchColumn();

// Member since
$stmt = $pdo->prepare("SELECT created_at FROM users WHERE id = ?");
$stmt->execute([$userId]);
$memberSince = date('F Y', strtotime($stmt->fetchColumn()));

// Achievement badges data
$badges = [];
if (($userStats['total_verifications'] ?? 0) >= 10) $badges[] = ['name' => 'Verification Novice', 'icon' => 'fa-star', 'color' => '#ffc107'];
if (($userStats['total_verifications'] ?? 0) >= 50) $badges[] = ['name' => 'Verification Expert', 'icon' => 'fa-crown', 'color' => '#ffd700'];
if (($userStats['authentic_count'] ?? 0) >= 20) $badges[] = ['name' => 'Quality Seeker', 'icon' => 'fa-gem', 'color' => '#6f42c1'];

$achievementPercentage = min(100, round((($userStats['total_verifications'] ?? 0) / 100) * 100));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'All fields are required';
    } elseif (strlen($new_password) < 6) {
        $error = 'New password must be at least 6 characters';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New passwords do not match';
    } else {
        // Verify current password
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (password_verify($current_password, $user['password'])) {
            $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
            $updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $updateStmt->execute([$hashedPassword, $userId]);
            $success = 'Password changed successfully!';
            
            // Optional: Log the password change
            $logStmt = $pdo->prepare("
                INSERT INTO user_activity_logs (user_id, action, ip_address, created_at) 
                VALUES (?, 'password_change', ?, NOW())
            ");
            $logStmt->execute([$userId, $_SERVER['REMOTE_ADDR'] ?? null]);
        } else {
            $error = 'Current password is incorrect';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - SoapVerify</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #2c7da0;
            --primary-dark: #1f5e7a;
            --secondary-color: #61a5c2;
            --success-color: #2ecc71;
            --danger-color: #e74c3c;
            --warning-color: #f39c12;
            --info-color: #3498db;
            --dark-color: #2c3e50;
            --light-color: #ecf0f1;
            --gradient-start: #2c7da0;
            --gradient-end: #61a5c2;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: #f0f2f5;
            color: var(--dark-color);
            overflow-x: hidden;
        }
        
        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 260px;
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            transition: all 0.3s ease;
            z-index: 1000;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 25px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-header h3 {
            font-size: 1.3rem;
            font-weight: 700;
            margin: 0;
        }
        
        .sidebar-header p {
            font-size: 0.75rem;
            opacity: 0.8;
            margin: 5px 0 0;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .sidebar-menu .menu-item {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: rgba(255,255,255,0.9);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .sidebar-menu .menu-item:hover {
            background: rgba(255,255,255,0.1);
            border-left-color: white;
        }
        
        .sidebar-menu .menu-item.active {
            background: rgba(255,255,255,0.15);
            border-left-color: white;
        }
        
        .sidebar-menu .menu-item i {
            width: 20px;
            font-size: 1.1rem;
        }
        
        .sidebar-menu .menu-item .badge-count {
            background: var(--danger-color);
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 0.7rem;
            font-weight: 600;
            margin-left: auto;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 260px;
            padding: 20px;
            transition: all 0.3s ease;
        }
        
        /* Top Navbar */
        .top-navbar {
            background: white;
            border-radius: 15px;
            padding: 15px 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-title h2 {
            font-size: 1.5rem;
            font-weight: 600;
            margin: 0;
        }
        
        .page-title p {
            margin: 0;
            color: #7f8c8d;
            font-size: 0.85rem;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }
        
        /* Password Card */
        .password-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .password-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .password-header i {
            font-size: 3rem;
            color: var(--primary-color);
            margin-bottom: 15px;
        }
        
        .password-header h2 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .password-header p {
            color: #7f8c8d;
            font-size: 0.85rem;
        }
        
        /* Form Elements */
        .form-label {
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        .form-control {
            border-radius: 12px;
            border: 1px solid #e0e0e0;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(44,125,160,0.1);
        }
        
        /* Password Strength */
        .password-strength {
            margin-top: 8px;
            font-size: 0.75rem;
        }
        
        .strength-bar {
            height: 4px;
            background: #e0e0e0;
            border-radius: 4px;
            margin-top: 5px;
            overflow: hidden;
        }
        
        .strength-fill {
            height: 100%;
            width: 0;
            transition: width 0.3s ease;
        }
        
        /* Buttons */
        .btn-change {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-change:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(44,125,160,0.4);
        }
        
        .btn-outline-secondary {
            border: 1px solid #6c757d;
            color: #6c757d;
            border-radius: 50px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-outline-secondary:hover {
            background: #6c757d;
            color: white;
            transform: translateY(-2px);
        }
        
        /* Profile Section in Sidebar */
        .profile-section {
            text-align: center;
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .profile-avatar-large {
            width: 70px;
            height: 70px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 2rem;
            color: white;
        }
        
        .profile-name-sidebar {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .profile-email-sidebar {
            font-size: 0.7rem;
            opacity: 0.8;
            word-break: break-all;
        }
        
        .profile-badge-sidebar {
            display: inline-block;
            padding: 4px 12px;
            background: rgba(255,255,255,0.2);
            border-radius: 20px;
            font-size: 0.7rem;
            margin-top: 8px;
        }
        
        .achievement-section {
            padding: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        
        .badge-item-sidebar {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            background: rgba(255,255,255,0.1);
            border-radius: 20px;
            margin: 3px;
            font-size: 0.65rem;
        }
        
        .progress-custom {
            height: 8px;
            border-radius: 10px;
            background: rgba(255,255,255,0.2);
            overflow: hidden;
        }
        
        .progress-bar-custom {
            height: 100%;
            background: linear-gradient(90deg, #fff, rgba(255,255,255,0.8));
            border-radius: 10px;
            transition: width 1s ease;
        }
        
        /* Notification Badge */
        .notification-badge {
            position: relative;
            color: #6c757d;
        }
        
        .badge-count-top {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--danger-color);
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        /* Alert styles */
        .alert {
            border-radius: 12px;
            margin-bottom: 20px;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                margin-left: -260px;
            }
            .sidebar.active {
                margin-left: 0;
            }
            .main-content {
                margin-left: 0;
            }
            .menu-toggle {
                display: block;
            }
        }
        
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--dark-color);
            cursor: pointer;
        }
        
        @media (max-width: 576px) {
            .password-card {
                padding: 20px;
            }
            .btn-change, .btn-outline-secondary {
                padding: 10px 20px;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>

<!-- Sidebar (Same as Dashboard) -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h3><i class="fas fa-soap"></i> SoapVerify</h3>
        <p>User Panel</p>
    </div>
    
    <!-- Profile Section -->
    <div class="profile-section">
        <div class="profile-avatar-large">
            <i class="fas fa-user"></i>
        </div>
        <div class="profile-name-sidebar"><?php echo htmlspecialchars($userName); ?></div>
        <div class="profile-email-sidebar"><?php echo htmlspecialchars($userEmail); ?></div>
        <div class="profile-badge-sidebar">
            <i class="fas fa-tag"></i> <?php echo ucfirst($userRole); ?>
        </div>
        <div class="mt-2">
            <small style="opacity: 0.7;">
                <i class="fas fa-calendar-alt"></i> Member since <?php echo $memberSince; ?>
            </small>
        </div>
    </div>
    
    <div class="sidebar-menu">
        <a href="dashboard.php" class="menu-item">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="verify.php" class="menu-item">
            <i class="fas fa-qrcode"></i> Verify Product
        </a>
        <a href="history.php" class="menu-item">
            <i class="fas fa-history"></i> Verification History
        </a>
        <a href="reports.php" class="menu-item">
            <i class="fas fa-flag"></i> My Reports
        </a>
        <a href="profile.php" class="menu-item">
            <i class="fas fa-user-edit"></i> Edit Profile
        </a>
        <a href="change-password.php" class="menu-item active">
            <i class="fas fa-lock"></i> Change Password
        </a>
        <a href="settings.php" class="menu-item">
            <i class="fas fa-cog"></i> Settings
        </a>
        <a href="notifications.php" class="menu-item">
            <i class="fas fa-bell"></i> Notifications
            <?php if ($unreadNotifications > 0): ?>
                <span class="badge-count"><?php echo $unreadNotifications; ?></span>
            <?php endif; ?>
        </a>

         <a href="delete_account.php" class="menu-item active">
        <i class="fas fa-trash-alt"></i> Delete Account
    </a>
        <a href="help.php" class="menu-item">
            <i class="fas fa-question-circle"></i> Help & Support
        </a>
        <a href="report.php" class="menu-item">
            <i class="fas fa-exclamation-triangle"></i> Report Counterfeit
        </a>
        <a href="logout.php" class="menu-item">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
    
    <!-- Achievement Section -->
    <div class="achievement-section">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <small style="opacity: 0.9;"><i class="fas fa-trophy"></i> Achievement Progress</small>
            <small style="opacity: 0.9;"><?php echo $achievementPercentage; ?>%</small>
        </div>
        <div class="progress-custom">
            <div class="progress-bar-custom" style="width: <?php echo $achievementPercentage; ?>%"></div>
        </div>
        <?php if (!empty($badges)): ?>
            <div class="mt-3">
                <small style="opacity: 0.9;">Earned Badges:</small>
                <div class="mt-2">
                    <?php foreach ($badges as $badge): ?>
                        <span class="badge-item-sidebar">
                            <i class="fas <?php echo $badge['icon']; ?>"></i>
                            <?php echo $badge['name']; ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="mt-3 text-center">
                <small style="opacity: 0.7;">Start verifying to earn badges!</small>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Main Content -->
<div class="main-content" id="mainContent">
    <!-- Top Navbar -->
    <div class="top-navbar">
        <div>
            <button class="menu-toggle btn btn-light" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>
            <div class="page-title">
                <h2>Change Password</h2>
                <p>Update your account password for better security</p>
            </div>
        </div>
        <div class="user-info">
            <a href="notifications.php" class="notification-badge">
                <i class="fas fa-bell fa-lg"></i>
                <?php if ($unreadNotifications > 0): ?>
                    <span class="badge-count-top"><?php echo $unreadNotifications; ?></span>
                <?php endif; ?>
            </a>
            <div class="user-avatar">
                <?php echo strtoupper(substr($userName, 0, 1)); ?>
            </div>
            <div>
                <strong><?php echo htmlspecialchars($userName); ?></strong>
                <br>
                <small class="text-muted"><?php echo ucfirst($userRole); ?></small>
            </div>
        </div>
    </div>
    
    <div class="password-card">
        <div class="password-header">
            <i class="fas fa-lock"></i>
            <h2>Change Password</h2>
            <p>Create a strong and secure password for your account</p>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i> <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="passwordForm">
            <div class="mb-3">
                <label class="form-label">Current Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-key"></i></span>
                    <input type="password" class="form-control" name="current_password" placeholder="Enter current password" required>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">New Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" id="new_password" name="new_password" placeholder="Enter new password" required>
                </div>
                <div class="password-strength">
                    <div class="strength-bar">
                        <div class="strength-fill" id="strengthFill"></div>
                    </div>
                    <small id="strengthText"></small>
                </div>
                <small class="text-muted">Password must be at least 6 characters with uppercase, lowercase, and numbers</small>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Confirm New Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm new password" required>
                </div>
                <div id="passwordMatchMessage" class="mt-1"></div>
            </div>
            
            <div class="alert alert-info mt-3">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Password Tips:</strong>
                <ul class="mb-0 mt-2">
                    <li>Use at least 8 characters</li>
                    <li>Include uppercase and lowercase letters</li>
                    <li>Add numbers and special characters</li>
                    <li>Avoid common words or personal information</li>
                </ul>
            </div>
            
            <div class="text-center mt-4">
                <button type="submit" class="btn btn-change">
                    <i class="fas fa-key me-2"></i> Change Password
                </button>
                <a href="profile.php" class="btn btn-outline-secondary ms-2">
                    <i class="fas fa-times me-2"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Menu toggle for mobile
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    
    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
        });
    }
    
    // Password strength checker
    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');
    const strengthFill = document.getElementById('strengthFill');
    const strengthText = document.getElementById('strengthText');
    const passwordMatchMessage = document.getElementById('passwordMatchMessage');
    
    if (newPassword) {
        newPassword.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            
            if (password.length >= 6) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            
            let width = (strength / 5) * 100;
            let color = '';
            let text = '';
            
            if (strength === 0) {
                width = 0;
                color = '#e0e0e0';
                text = 'No password';
            } else if (strength <= 2) {
                color = '#e74c3c';
                text = 'Weak password';
            } else if (strength <= 3) {
                color = '#f39c12';
                text = 'Fair password';
            } else if (strength <= 4) {
                color = '#3498db';
                text = 'Good password';
            } else {
                color = '#2ecc71';
                text = 'Strong password';
            }
            
            strengthFill.style.width = width + '%';
            strengthFill.style.backgroundColor = color;
            strengthText.textContent = text;
            strengthText.style.color = color;
            
            checkPasswordMatch();
        });
    }
    
    function checkPasswordMatch() {
        if (confirmPassword && confirmPassword.value !== '') {
            if (newPassword.value === confirmPassword.value) {
                passwordMatchMessage.innerHTML = '<i class="fas fa-check-circle text-success"></i> <small class="text-success">Passwords match!</small>';
                confirmPassword.style.borderColor = '#2ecc71';
            } else {
                passwordMatchMessage.innerHTML = '<i class="fas fa-times-circle text-danger"></i> <small class="text-danger">Passwords do not match</small>';
                confirmPassword.style.borderColor = '#e74c3c';
            }
        } else {
            passwordMatchMessage.innerHTML = '';
            if (confirmPassword) confirmPassword.style.borderColor = '#e0e0e0';
        }
    }
    
    if (confirmPassword) {
        confirmPassword.addEventListener('input', function() {
            checkPasswordMatch();
        });
    }
    
    // Auto-dismiss alerts after 3 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            const bsAlert = new bootstrap.Alert(alert);
            setTimeout(function() {
                bsAlert.close();
            }, 3000);
        });
    }, 100);
    
    // Responsive check
    function checkResponsive() {
        if (window.innerWidth <= 992) {
            if (menuToggle) menuToggle.style.display = 'block';
        } else {
            if (menuToggle) menuToggle.style.display = 'none';
            if (sidebar) sidebar.classList.remove('active');
        }
    }
    
    window.addEventListener('resize', checkResponsive);
    checkResponsive();
</script>

</body>
</html>
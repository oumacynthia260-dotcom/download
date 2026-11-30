<?php
/**
 * Delete Account Page - Counterfeit Soap Verification System
 * Users can request account deletion or permanently delete their account
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'delete_account.php';
    header('Location: login_register.php');
    exit();
}

require_once 'config/database.php';
require_once 'includes/functions.php';

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'];
$userEmail = $_SESSION['user_email'];
$userRole = $_SESSION['user_role'];
$error = '';
$success = '';
$showConfirmForm = false;

// Get user stats for sidebar
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_verifications,
        SUM(CASE WHEN is_authentic = 1 THEN 1 ELSE 0 END) as authentic_count,
        SUM(CASE WHEN is_authentic = 0 THEN 1 ELSE 0 END) as counterfeit_count
    FROM verifications 
    WHERE user_id = ?
");
$stmt->execute([$userId]);
$verificationStats = $stmt->fetch();

$stmt = $pdo->prepare("SELECT COUNT(*) as total_reports FROM reports WHERE user_id = ?");
$stmt->execute([$userId]);
$reportStats = $stmt->fetch();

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
if (($verificationStats['total_verifications'] ?? 0) >= 10) $badges[] = ['name' => 'Verification Novice', 'icon' => 'fa-star', 'color' => '#ffc107'];
if (($verificationStats['total_verifications'] ?? 0) >= 50) $badges[] = ['name' => 'Verification Expert', 'icon' => 'fa-crown', 'color' => '#ffd700'];
if (($verificationStats['counterfeit_count'] ?? 0) >= 5) $badges[] = ['name' => 'Counterfeit Hunter', 'icon' => 'fa-shield-alt', 'color' => '#28a745'];
if (($reportStats['total_reports'] ?? 0) >= 3) $badges[] = ['name' => 'Community Guardian', 'icon' => 'fa-flag-checkered', 'color' => '#17a2b8'];
if (($verificationStats['authentic_count'] ?? 0) >= 20) $badges[] = ['name' => 'Quality Seeker', 'icon' => 'fa-gem', 'color' => '#6f42c1'];

$achievementPercentage = min(100, round((($verificationStats['total_verifications'] ?? 0) / 100) * 100));

// Process account deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Step 1: Initial request - show confirmation form
    if (isset($_POST['request_deletion'])) {
        $showConfirmForm = true;
    }
    
    // Step 2: Confirm deletion with password verification
    if (isset($_POST['confirm_deletion'])) {
        $password = $_POST['password'] ?? '';
        $confirmation_text = $_POST['confirmation_text'] ?? '';
        
        // Verify password
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (empty($password)) {
            $error = 'Please enter your password to confirm account deletion';
        } elseif (!password_verify($password, $user['password'])) {
            $error = 'Incorrect password. Please try again.';
        } elseif ($confirmation_text !== 'DELETE MY ACCOUNT') {
            $error = 'Please type "DELETE MY ACCOUNT" exactly as shown to confirm';
        } else {
            try {
                // Start transaction
                $pdo->beginTransaction();
                
                // Log the deletion request for audit
                $logStmt = $pdo->prepare("
                    INSERT INTO user_activity_logs (user_id, action, ip_address, user_agent, created_at) 
                    VALUES (?, 'account_deletion_request', ?, ?, NOW())
                ");
                $logStmt->execute([$userId, $_SERVER['REMOTE_ADDR'] ?? null, $_SERVER['HTTP_USER_AGENT'] ?? null]);
                
                // Anonymize user data instead of deleting (GDPR compliant)
                $anonymizedUsername = 'deleted_user_' . $userId . '_' . time();
                $updateStmt = $pdo->prepare("
                    UPDATE users 
                    SET 
                        username = ?,
                        email = CONCAT('deleted_', ?, '_', UNIX_TIMESTAMP(), '@deleted.soapverify.com'),
                        first_name = 'Deleted',
                        last_name = 'User',
                        phone = NULL,
                        address = NULL,
                        city = NULL,
                        county = NULL,
                        postal_code = NULL,
                        profile_image = NULL,
                        verification_token = NULL,
                        is_active = 0,
                        is_verified = 0,
                        remember_token = NULL,
                        updated_at = NOW()
                    WHERE id = ?
                ");
                $updateStmt->execute([$anonymizedUsername, $userId, $userId]);
                
                // Clear all sessions for this user
                $sessionStmt = $pdo->prepare("DELETE FROM sessions WHERE user_id = ?");
                $sessionStmt->execute([$userId]);
                
                // Anonymize verifications (keep data for statistics but remove user association)
                $anonVerifStmt = $pdo->prepare("
                    UPDATE verifications 
                    SET user_id = NULL, 
                        ip_address = NULL, 
                        user_agent = NULL, 
                        device_info = NULL, 
                        location_data = NULL
                    WHERE user_id = ?
                ");
                $anonVerifStmt->execute([$userId]);
                
                // Anonymize reports (keep for counterfeit tracking but remove user association)
                $anonReportStmt = $pdo->prepare("
                    UPDATE reports 
                    SET user_id = NULL, 
                        ip_address = NULL,
                        images = NULL
                    WHERE user_id = ?
                ");
                $anonReportStmt->execute([$userId]);
                
                // Delete notifications (personal data)
                $notifStmt = $pdo->prepare("DELETE FROM notifications WHERE user_id = ?");
                $notifStmt->execute([$userId]);
                
                // Delete contact messages (personal data)
                $contactStmt = $pdo->prepare("DELETE FROM contact_messages WHERE user_id = ?");
                $contactStmt->execute([$userId]);
                
                // Commit transaction
                $pdo->commit();
                
                // Clear session
                $_SESSION = [];
                session_destroy();
                
                // Set success message in session for home page
                session_start();
                $_SESSION['account_deleted'] = true;
                
                // Redirect to home page
                header('Location: home.php');
                exit();
                
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error = 'An error occurred while deleting your account. Please try again later.';
                error_log("Account deletion error: " . $e->getMessage());
            }
        }
    }
    
    // Cancel deletion
    if (isset($_POST['cancel_deletion'])) {
        header('Location: profile.php');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Account - SoapVerify</title>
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
        
        /* Delete Account Card */
        .delete-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .delete-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .delete-header i {
            font-size: 4rem;
            color: var(--danger-color);
            margin-bottom: 15px;
        }
        
        .delete-header h2 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .delete-header p {
            color: #666;
        }
        
        .warning-box {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
        }
        
        .warning-box h5 {
            color: #856404;
            margin-bottom: 10px;
        }
        
        .warning-box ul {
            margin-bottom: 0;
            padding-left: 20px;
        }
        
        .warning-box li {
            color: #856404;
            margin-bottom: 5px;
        }
        
        .data-summary {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
        }
        
        .data-summary h5 {
            font-weight: 600;
            margin-bottom: 15px;
        }
        
        .data-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .data-item:last-child {
            border-bottom: none;
        }
        
        .data-label {
            font-weight: 500;
        }
        
        .data-value {
            color: var(--primary-color);
            font-weight: 600;
        }
        
        .confirmation-box {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            border-radius: 12px;
            padding: 20px;
            margin-top: 20px;
        }
        
        .form-control {
            border-radius: 12px;
            border: 1px solid #e0e0e0;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--danger-color);
            box-shadow: 0 0 0 3px rgba(231,76,60,0.1);
        }
        
        .btn-danger-custom {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-danger-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(231,76,60,0.4);
        }
        
        .btn-secondary-custom {
            background: #95a5a6;
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-secondary-custom:hover {
            background: #7f8c8d;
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
        
        .alert {
            border-radius: 12px;
            margin-bottom: 20px;
        }
        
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
            .delete-card {
                padding: 20px;
            }
            .delete-header h2 {
                font-size: 1.5rem;
            }
        }
        
        ::-webkit-scrollbar {
            width: 10px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border-radius: 5px;
        }
    </style>
</head>
<body>

<!-- Sidebar -->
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
        <a href="change-password.php" class="menu-item">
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
                <h2>Delete Account</h2>
                <p>Permanently delete your account and all associated data</p>
            </div>
        </div>
        <div class="user-info">
            <a href="notifications.php" class="notification-badge" style="color: #6c757d;">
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
    
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="delete-card">
        <div class="delete-header">
            <i class="fas fa-exclamation-triangle"></i>
            <h2>Delete Your Account</h2>
            <p>This action is permanent and cannot be undone</p>
        </div>
        
        <div class="warning-box">
            <h5><i class="fas fa-exclamation-circle me-2"></i> Warning: Before you proceed</h5>
            <ul>
                <li>All your personal data will be permanently removed</li>
                <li>Your verification history will be anonymized</li>
                <li>Your reports will be kept for counterfeit tracking but anonymized</li>
                <li>You will lose access to your account and all associated benefits</li>
                <li>This action cannot be reversed</li>
            </ul>
        </div>
        
        <div class="data-summary">
            <h5><i class="fas fa-chart-line me-2"></i> Your Account Summary</h5>
            <div class="data-item">
                <span class="data-label"><i class="fas fa-check-circle me-2"></i> Total Verifications</span>
                <span class="data-value"><?php echo number_format($verificationStats['total_verifications'] ?? 0); ?></span>
            </div>
            <div class="data-item">
                <span class="data-label"><i class="fas fa-flag me-2"></i> Reports Filed</span>
                <span class="data-value"><?php echo number_format($reportStats['total_reports'] ?? 0); ?></span>
            </div>
            <div class="data-item">
                <span class="data-label"><i class="fas fa-calendar-alt me-2"></i> Member Since</span>
                <span class="data-value"><?php echo $memberSince; ?></span>
            </div>
            <div class="data-item">
                <span class="data-label"><i class="fas fa-trophy me-2"></i> Achievements</span>
                <span class="data-value"><?php echo count($badges); ?> Badges Earned</span>
            </div>
        </div>
        
        <?php if (!$showConfirmForm): ?>
            <form method="POST" action="">
                <div class="text-center">
                    <button type="submit" name="request_deletion" class="btn btn-danger-custom" onclick="return confirm('Are you sure you want to delete your account? This action cannot be undone.')">
                        <i class="fas fa-trash-alt me-2"></i> Request Account Deletion
                    </button>
                    <a href="profile.php" class="btn btn-secondary-custom ms-2">
                        <i class="fas fa-times me-2"></i> Cancel
                    </a>
                </div>
            </form>
        <?php else: ?>
            <div class="confirmation-box">
                <h5 class="text-danger mb-3"><i class="fas fa-shield-alt me-2"></i> Final Confirmation Required</h5>
                <p class="mb-3">To permanently delete your account, please enter your password and type <strong>"DELETE MY ACCOUNT"</strong> in the field below.</p>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label">Enter Your Password</label>
                        <input type="password" class="form-control" name="password" required placeholder="Enter your password">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Confirmation Text</label>
                        <input type="text" class="form-control" name="confirmation_text" required placeholder="Type: DELETE MY ACCOUNT">
                        <small class="text-muted">Please type exactly: DELETE MY ACCOUNT</small>
                    </div>
                    
                    <div class="text-center mt-4">
                        <button type="submit" name="confirm_deletion" class="btn btn-danger-custom">
                            <i class="fas fa-trash-alt me-2"></i> Permanently Delete Account
                        </button>
                        <button type="submit" name="cancel_deletion" class="btn btn-secondary-custom ms-2">
                            <i class="fas fa-arrow-left me-2"></i> Go Back
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
        
        <hr class="my-4">
        
        <div class="text-center">
            <p class="text-muted small">
                <i class="fas fa-question-circle me-1"></i> 
                Need help? <a href="contact.php">Contact our support team</a> before deleting your account.
            </p>
        </div>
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
    
    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);
    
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
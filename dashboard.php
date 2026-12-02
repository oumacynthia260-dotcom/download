<?php
/**
 * User Dashboard - Counterfeit Soap Verification System
 * Complete dashboard for authenticated users - MATCHING ADMIN STYLE
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'dashboard.php';
    header('Location: login_register.php');
    exit();
}

// Include database configuration and functions
require_once 'config/database.php';
require_once 'includes/functions.php';

// Get user information
$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'];
$userEmail = $_SESSION['user_email'];
$userRole = $_SESSION['user_role'];
$userRoleLabel = $userRole === 'verifier' ? 'Product Registration Administrator' : ucfirst($userRole);

// Fetch dashboard statistics
$stats = [];

try {
    // Total verifications by user
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_verifications,
            SUM(CASE WHEN is_authentic = 1 THEN 1 ELSE 0 END) as authentic_count,
            SUM(CASE WHEN is_authentic = 0 THEN 1 ELSE 0 END) as counterfeit_count
        FROM verifications 
        WHERE user_id = :user_id
    ");
    $stmt->execute(['user_id' => $userId]);
    $stats['verifications'] = $stmt->fetch();
    
    // Total reports submitted
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_reports,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_reports,
            SUM(CASE WHEN status = 'investigating' THEN 1 ELSE 0 END) as investigating_reports,
            SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_reports
        FROM reports 
        WHERE user_id = :user_id
    ");
    $stmt->execute(['user_id' => $userId]);
    $stats['reports'] = $stmt->fetch();
    
    // Today's activity count
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as today_count
        FROM verifications 
        WHERE user_id = :user_id AND DATE(created_at) = CURDATE()
    ");
    $stmt->execute(['user_id' => $userId]);
    $stats['today_activity'] = $stmt->fetch()['today_count'];
    
    // Recent verifications (last 10)
    $stmt = $pdo->prepare("
        SELECT v.*, p.name as product_name, p.product_code, p.barcode, b.name as brand_name
        FROM verifications v
        LEFT JOIN products p ON v.product_id = p.id
        LEFT JOIN brands b ON p.brand_id = b.id
        WHERE v.user_id = :user_id
        ORDER BY v.created_at DESC
        LIMIT 10
    ");
    $stmt->execute(['user_id' => $userId]);
    $recentVerifications = $stmt->fetchAll();
    
    // Recent reports (last 5)
    $stmt = $pdo->prepare("
        SELECT * FROM reports 
        WHERE user_id = :user_id 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $stmt->execute(['user_id' => $userId]);
    $recentReports = $stmt->fetchAll();
    
    // Weekly activity (last 7 days)
    $stmt = $pdo->prepare("
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as count
        FROM verifications
        WHERE user_id = :user_id 
            AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ");
    $stmt->execute(['user_id' => $userId]);
    $weeklyActivity = $stmt->fetchAll();
    
    // Most verified products
    $stmt = $pdo->prepare("
        SELECT 
            p.name as product_name,
            b.name as brand_name,
            COUNT(*) as verification_count
        FROM verifications v
        JOIN products p ON v.product_id = p.id
        JOIN brands b ON p.brand_id = b.id
        WHERE v.user_id = :user_id AND v.product_id IS NOT NULL
        GROUP BY v.product_id, p.name, b.name
        ORDER BY verification_count DESC
        LIMIT 5
    ");
    $stmt->execute(['user_id' => $userId]);
    $topProducts = $stmt->fetchAll();
    
    // User profile data
    $stmt = $pdo->prepare("
        SELECT * FROM users WHERE id = :user_id
    ");
    $stmt->execute(['user_id' => $userId]);
    $userProfile = $stmt->fetch();
    
    // Member since
    $memberSince = date('F Y', strtotime($userProfile['created_at']));
    
    // Notification count
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as unread_count 
        FROM notifications 
        WHERE user_id = :user_id AND is_read = 0
    ");
    $stmt->execute(['user_id' => $userId]);
    $unreadNotifications = $stmt->fetch()['unread_count'];
    
    // Monthly verification trend (last 6 months)
    $stmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(created_at, '%M') as month,
            COUNT(*) as count
        FROM verifications
        WHERE user_id = :user_id 
            AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY created_at ASC
    ");
    $stmt->execute(['user_id' => $userId]);
    $monthlyTrend = $stmt->fetchAll();
    
    // Achievement badges data
    $badges = [];
    if (($stats['verifications']['total_verifications'] ?? 0) >= 10) $badges[] = ['name' => 'Verification Novice', 'icon' => 'fa-star', 'color' => '#ffc107'];
    if (($stats['verifications']['total_verifications'] ?? 0) >= 50) $badges[] = ['name' => 'Verification Expert', 'icon' => 'fa-crown', 'color' => '#ffd700'];
    if (($stats['verifications']['counterfeit_count'] ?? 0) >= 5) $badges[] = ['name' => 'Counterfeit Hunter', 'icon' => 'fa-shield-alt', 'color' => '#28a745'];
    if (($stats['reports']['total_reports'] ?? 0) >= 3) $badges[] = ['name' => 'Community Guardian', 'icon' => 'fa-flag-checkered', 'color' => '#17a2b8'];
    if (($stats['verifications']['authentic_count'] ?? 0) >= 20) $badges[] = ['name' => 'Quality Seeker', 'icon' => 'fa-gem', 'color' => '#6f42c1'];
    
    // Achievement percentage
    $achievementPercentage = min(100, round((($stats['verifications']['total_verifications'] ?? 0) / 100) * 100));
    
} catch (PDOException $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $stats = [];
    $recentVerifications = [];
    $recentReports = [];
    $weeklyActivity = [];
    $topProducts = [];
    $unreadNotifications = 0;
    $monthlyTrend = [];
    $badges = [];
    $achievementPercentage = 0;
}

// Calculate verification rate
$verificationRate = 0;
if (($stats['verifications']['total_verifications'] ?? 0) > 0) {
    $verificationRate = ($stats['verifications']['authentic_count'] / $stats['verifications']['total_verifications']) * 100;
}

// Set page title
$pageTitle = "Dashboard - SoapVerify";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="User dashboard for SoapVerify - Track your verifications, reports, and account activity">
    
    <title><?php echo $pageTitle; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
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
        
        /* Stat Cards */
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .stat-icon.primary { background: rgba(44,125,160,0.1); color: var(--primary-color); }
        .stat-icon.success { background: rgba(46,204,113,0.1); color: var(--success-color); }
        .stat-icon.danger { background: rgba(231,76,60,0.1); color: var(--danger-color); }
        .stat-icon.warning { background: rgba(243,156,18,0.1); color: var(--warning-color); }
        .stat-icon.info { background: rgba(52,152,219,0.1); color: var(--info-color); }
        
        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #7f8c8d;
            font-size: 0.85rem;
        }
        
        .stat-change {
            font-size: 0.75rem;
            margin-top: 10px;
        }
        
        .stat-change.positive { color: var(--success-color); }
        .stat-change.negative { color: var(--danger-color); }
        
        /* Dashboard Cards */
        .dashboard-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .card-header-custom {
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 15px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header-custom h5 {
            margin: 0;
            font-weight: 600;
        }
        
        /* Tables */
        .table-custom {
            margin-bottom: 0;
        }
        
        .table-custom th {
            border-top: none;
            font-weight: 600;
            color: #7f8c8d;
        }
        
        /* Activity List */
        .activity-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
            transition: all 0.3s ease;
        }
        
        .activity-item:hover {
            background: #f8f9fa;
            padding-left: 10px;
            border-radius: 10px;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
        }
        
        .activity-icon.authentic {
            background: rgba(46,204,113,0.15);
            color: var(--success-color);
        }
        
        .activity-icon.counterfeit {
            background: rgba(231,76,60,0.15);
            color: var(--danger-color);
        }
        
        .activity-icon.report {
            background: rgba(243,156,18,0.15);
            color: var(--warning-color);
        }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-title {
            font-weight: 600;
            margin-bottom: 5px;
            font-size: 0.9rem;
        }
        
        .activity-time {
            font-size: 0.7rem;
            color: #7f8c8d;
        }
        
        .activity-status {
            font-size: 0.7rem;
            padding: 4px 10px;
            border-radius: 20px;
            font-weight: 600;
        }
        
        /* Badge styles */
        .badge-status {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 500;
        }
        
        .badge-pending { background: #fff3cd; color: #856404; }
        .badge-investigating { background: #cce5ff; color: #004085; }
        .badge-resolved { background: #d4edda; color: #155724; }
        
        /* Progress Bar */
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
        
        /* Quick Actions */
        .quick-action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 15px;
        }
        
        .quick-action-item {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            text-decoration: none;
            transition: all 0.3s ease;
            display: block;
        }
        
        .quick-action-item:hover {
            background: var(--primary-color);
            transform: translateY(-3px);
        }
        
        .quick-action-item:hover i,
        .quick-action-item:hover span {
            color: white;
        }
        
        .quick-action-item i {
            font-size: 1.5rem;
            color: var(--primary-color);
            margin-bottom: 8px;
        }
        
        .quick-action-item span {
            display: block;
            font-size: 0.8rem;
            color: var(--dark-color);
        }
        
        /* Chart Containers */
        .chart-container {
            position: relative;
            height: 300px;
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
            margin-bottom: 10px;
        }
        
        /* Notification Badge */
        .notification-badge {
            position: relative;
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
        
        /* Button styles */
        .btn-primary {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border: none;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(44,125,160,0.4);
        }
        
        .btn-link {
            text-decoration: none;
            font-weight: 500;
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
            <i class="fas fa-tag"></i> <?php echo htmlspecialchars($userRoleLabel); ?>
        </div>
        <div class="mt-2">
            <small style="opacity: 0.7;">
                <i class="fas fa-calendar-alt"></i> Member since <?php echo $memberSince; ?>
            </small>
        </div>
    </div>
    
    <div class="sidebar-menu">
        <a href="dashboard.php" class="menu-item active">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <?php if ($userRole === 'retailer'): ?>
            <a href="retailer/submit-product.php" class="menu-item">
                <i class="fas fa-box-open"></i> Submit Product
            </a>
            <a href="retailer/my-submissions.php" class="menu-item">
                <i class="fas fa-clipboard-list"></i> My Submissions
            </a>
        <?php endif; ?>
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

        <a href="settings.php" class="menu-item active">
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
                <h2>Dashboard</h2>
                <p>Welcome back, <?php echo htmlspecialchars($userName); ?>!</p>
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
                <small class="text-muted"><?php echo htmlspecialchars($userRoleLabel); ?></small>
            </div>
        </div>
    </div>
    
    <!-- Welcome Card -->
    <div class="dashboard-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h4 class="mb-1">Welcome back, <?php echo htmlspecialchars($userName); ?>! </h4>
                <p class="text-muted mb-0">Here's what's happening with your account today.</p>
            </div>
            <div class="mt-2 mt-sm-0">
                <span class="badge bg-primary">
                    <i class="fas fa-calendar-day"></i> Today: <?php echo $stats['today_activity'] ?? 0; ?> verifications
                </span>
            </div>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-md-3 col-sm-6">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon primary">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo number_format($stats['verifications']['total_verifications'] ?? 0); ?></div>
                <div class="stat-label">Total Verifications</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon success">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo number_format($stats['verifications']['authentic_count'] ?? 0); ?></div>
                <div class="stat-label">Genuine Products</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon danger">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo number_format($stats['verifications']['counterfeit_count'] ?? 0); ?></div>
                <div class="stat-label">Counterfeit Alerts</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon warning">
                        <i class="fas fa-flag"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo number_format($stats['reports']['total_reports'] ?? 0); ?></div>
                <div class="stat-label">Reports Filed</div>
            </div>
        </div>
    </div>
    
    <!-- Verification Rate & Quick Actions -->
    <div class="row">
        <div class="col-md-6">
            <div class="dashboard-card">
                <div class="card-header-custom">
                    <h5><i class="fas fa-chart-pie me-2"></i> Verification Rate</h5>
                </div>
                <div class="text-center">
                    <canvas id="verificationRateChart" style="max-height: 200px;"></canvas>
                    <div class="mt-3">
                        <h3 class="mb-0"><?php echo round($verificationRate); ?>%</h3>
                        <p class="text-muted">Verification Success Rate</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="dashboard-card">
                <div class="card-header-custom">
                    <h5><i class="fas fa-bolt me-2"></i> Quick Actions</h5>
                </div>
                <div class="quick-action-grid">
                    <a href="verify.php" class="quick-action-item">
                        <i class="fas fa-qrcode"></i>
                        <span>Verify Soap</span>
                    </a>
                    <a href="report.php" class="quick-action-item">
                        <i class="fas fa-flag"></i>
                        <span>Report Counterfeit</span>
                    </a>
                    <a href="history.php" class="quick-action-item">
                        <i class="fas fa-history"></i>
                        <span>View History</span>
                    </a>
                    <a href="profile.php" class="quick-action-item">
                        <i class="fas fa-user-edit"></i>
                        <span>Update Profile</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Weekly Activity Chart -->
    <div class="dashboard-card">
        <div class="card-header-custom">
            <h5><i class="fas fa-chart-line me-2"></i> Weekly Activity</h5>
            <small class="text-muted">Last 7 days</small>
        </div>
        <div class="chart-container">
            <canvas id="weeklyActivityChart"></canvas>
        </div>
    </div>
    
    <!-- Monthly Trend Chart -->
    <?php if (!empty($monthlyTrend)): ?>
    <div class="dashboard-card">
        <div class="card-header-custom">
            <h5><i class="fas fa-calendar-alt me-2"></i> Monthly Trend</h5>
            <small class="text-muted">Last 6 months</small>
        </div>
        <div class="chart-container">
            <canvas id="monthlyTrendChart"></canvas>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Recent Verifications & Top Products -->
    <div class="row">
        <div class="col-md-7">
            <div class="dashboard-card">
                <div class="card-header-custom">
                    <h5><i class="fas fa-clock me-2"></i> Recent Verifications</h5>
                    <a href="history.php" class="btn btn-sm btn-link">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                <?php if (!empty($recentVerifications)): ?>
                    <?php foreach ($recentVerifications as $verification): ?>
                        <div class="activity-item">
                            <div class="activity-icon <?php echo $verification['is_authentic'] ? 'authentic' : 'counterfeit'; ?>">
                                <i class="fas <?php echo $verification['is_authentic'] ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                            </div>
                            <div class="activity-content">
                                <div class="activity-title">
                                    <?php if ($verification['is_authentic']): ?>
                                        <span class="text-success">✓ Verified Genuine</span> - 
                                        <?php echo htmlspecialchars($verification['product_name'] ?? 'Unknown Product'); ?>
                                    <?php else: ?>
                                        <span class="text-danger">✗ Counterfeit Detected</span> - 
                                        Code: <?php echo htmlspecialchars($verification['verification_code']); ?>
                                    <?php endif; ?>
                                </div>
                                <div class="activity-time">
                                    <i class="far fa-calendar-alt me-1"></i> 
                                    <?php echo timeAgo($verification['created_at']); ?>
                                </div>
                            </div>
                            <?php if ($verification['is_authentic'] && isset($verification['brand_name'])): ?>
                                <span class="badge bg-light text-dark">
                                    <?php echo htmlspecialchars($verification['brand_name']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-inbox fa-3x mb-3"></i>
                        <p>No verifications yet. Start verifying products now!</p>
                        <a href="verify.php" class="btn btn-primary btn-sm">Verify Your First Product</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-md-5">
            <div class="dashboard-card">
                <div class="card-header-custom">
                    <h5><i class="fas fa-chart-bar me-2"></i> Top Verified Products</h5>
                </div>
                <?php if (!empty($topProducts)): ?>
                    <?php foreach ($topProducts as $index => $product): ?>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <div class="fw-bold"><?php echo htmlspecialchars($product['product_name']); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($product['brand_name']); ?></small>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-primary rounded-pill"><?php echo $product['verification_count']; ?>x</span>
                            </div>
                        </div>
                        <?php if ($index < count($topProducts) - 1): ?>
                            <hr class="my-2">
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-chart-line fa-3x mb-3"></i>
                        <p>No verification data available yet.</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Recent Reports -->
            <div class="dashboard-card">
                <div class="card-header-custom">
                    <h5><i class="fas fa-flag me-2"></i> Recent Reports</h5>
                    <a href="reports.php" class="btn btn-sm btn-link">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                <?php if (!empty($recentReports)): ?>
                    <?php foreach ($recentReports as $report): ?>
                        <div class="activity-item">
                            <div class="activity-icon report">
                                <i class="fas fa-flag"></i>
                            </div>
                            <div class="activity-content">
                                <div class="activity-title">
                                    <?php echo htmlspecialchars($report['product_name']); ?>
                                    <?php if ($report['brand_name']): ?>
                                        <small class="text-muted">(<?php echo htmlspecialchars($report['brand_name']); ?>)</small>
                                    <?php endif; ?>
                                </div>
                                <div class="activity-time">
                                    <i class="fas fa-map-marker-alt me-1"></i> <?php echo htmlspecialchars($report['location']); ?>
                                    <i class="far fa-calendar-alt ms-2 me-1"></i> 
                                    <?php echo timeAgo($report['created_at']); ?>
                                </div>
                            </div>
                            <span class="badge-status badge-<?php echo $report['status']; ?>">
                                <?php echo ucfirst($report['status']); ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-shield-alt fa-3x mb-3"></i>
                        <p>No reports filed yet.</p>
                        <a href="report.php" class="btn btn-warning btn-sm">Report a Product</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Tips Section -->
    <div class="dashboard-card bg-primary text-white">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h5 class="mb-2"><i class="fas fa-lightbulb me-2"></i> Pro Tip</h5>
                <p class="mb-0">Always scan the barcode or enter the product code before purchasing. If a product doesn't verify, report it immediately to help protect other consumers!</p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <a href="verify.php" class="btn btn-light">
                    <i class="fas fa-qrcode me-2"></i> Verify Now
                </a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
    // Menu toggle for mobile
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    
    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
        });
    }
    
    // Verification Rate Chart (Doughnut)
    const verificationRateCtx = document.getElementById('verificationRateChart').getContext('2d');
    const verificationRate = <?php echo $verificationRate; ?>;
    const counterfeitRate = 100 - verificationRate;
    
    new Chart(verificationRateCtx, {
        type: 'doughnut',
        data: {
            labels: ['Genuine Products', 'Counterfeit Detected'],
            datasets: [{
                data: [verificationRate, counterfeitRate],
                backgroundColor: ['#2ecc71', '#e74c3c'],
                borderWidth: 0,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        font: { size: 11, family: 'Poppins' },
                        padding: 15
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.label + ': ' + context.raw.toFixed(1) + '%';
                        }
                    }
                }
            },
            cutout: '65%'
        }
    });
    
    // Weekly Activity Chart (Line)
    const weeklyActivityCtx = document.getElementById('weeklyActivityChart').getContext('2d');
    const weeklyData = <?php echo json_encode($weeklyActivity); ?>;
    
    // Prepare data for chart
    const labels = [];
    const data = [];
    
    // Get last 7 days
    for (let i = 6; i >= 0; i--) {
        const date = new Date();
        date.setDate(date.getDate() - i);
        const dateStr = date.toISOString().split('T')[0];
        const found = weeklyData.find(item => item.date === dateStr);
        labels.push(date.toLocaleDateString('en-US', { weekday: 'short' }));
        data.push(found ? parseInt(found.count) : 0);
    }
    
    new Chart(weeklyActivityCtx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Verifications',
                data: data,
                borderColor: '#2c7da0',
                backgroundColor: 'rgba(44, 125, 160, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#2c7da0',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.raw + ' verifications';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1, font: { size: 11 } },
                    title: {
                        display: true,
                        text: 'Number of Verifications',
                        font: { size: 11, weight: 'bold' }
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Day',
                        font: { size: 11, weight: 'bold' }
                    },
                    ticks: { font: { size: 11 } }
                }
            }
        }
    });
    
    <?php if (!empty($monthlyTrend)): ?>
    // Monthly Trend Chart (Bar)
    const monthlyTrendCtx = document.getElementById('monthlyTrendChart').getContext('2d');
    const monthlyData = <?php echo json_encode($monthlyTrend); ?>;
    const monthLabels = monthlyData.map(item => item.month);
    const monthCounts = monthlyData.map(item => item.count);
    
    new Chart(monthlyTrendCtx, {
        type: 'bar',
        data: {
            labels: monthLabels,
            datasets: [{
                label: 'Verifications',
                data: monthCounts,
                backgroundColor: 'rgba(44, 125, 160, 0.7)',
                borderColor: '#2c7da0',
                borderWidth: 1,
                borderRadius: 8,
                hoverBackgroundColor: 'rgba(44, 125, 160, 0.9)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.raw + ' verifications';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1, font: { size: 11 } },
                    title: {
                        display: true,
                        text: 'Number of Verifications',
                        font: { size: 11, weight: 'bold' }
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Month',
                        font: { size: 11, weight: 'bold' }
                    },
                    ticks: { font: { size: 11 } }
                }
            }
        }
    });
    <?php endif; ?>
    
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
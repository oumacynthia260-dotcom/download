<?php
/**
 * Notifications Page
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'notifications.php';
    header('Location: login_register.php');
    exit();
}

require_once 'config/database.php';
require_once 'includes/functions.php';

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'];
$userEmail = $_SESSION['user_email'];
$userRole = $_SESSION['user_role'];

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // Mark single as read (AJAX)
    if (isset($_POST['action']) && $_POST['action'] === 'mark_read' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND user_id = ?");
        $result = $stmt->execute([$id, $userId]);
        echo json_encode(['success' => $result]);
        exit();
    }
    
    // Mark all as read (AJAX)
    if (isset($_POST['action']) && $_POST['action'] === 'mark_all_read') {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = ? AND is_read = 0");
        $result = $stmt->execute([$userId]);
        echo json_encode(['success' => $result]);
        exit();
    }
    
    // Delete notification (AJAX)
    if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
        $result = $stmt->execute([$id, $userId]);
        echo json_encode(['success' => $result]);
        exit();
    }
    
    // Reply to admin (AJAX)
    if (isset($_POST['action']) && $_POST['action'] === 'reply_admin' && isset($_POST['message']) && isset($_POST['subject'])) {
        $subject = trim($_POST['subject']);
        $message = trim($_POST['message']);
        
        if (empty($message)) {
            echo json_encode(['success' => false, 'error' => 'Message cannot be empty']);
            exit();
        }
        
        // Save to contact_messages table (without user_id column)
        $stmt = $pdo->prepare("
            INSERT INTO contact_messages (name, email, subject, message, status, created_at) 
            VALUES (?, ?, ?, ?, 'unread', NOW())
        ");
        $result = $stmt->execute([$userName, $userEmail, $subject, $message]);
        
        echo json_encode(['success' => $result]);
        exit();
    }
    
    echo json_encode(['success' => false]);
    exit();
}

// Get notifications from notifications table
$stmt = $pdo->prepare("
    SELECT 
        id,
        user_id,
        type,
        title,
        message,
        is_read,
        read_at,
        created_at,
        'notification' as source
    FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 50
");
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();

// Get contact message replies from admin (using email instead of user_id)
$contactReplies = [];
try {
    // First check if contact_messages table exists
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'contact_messages'");
    if ($tableCheck->rowCount() > 0) {
        // Get messages where admin has replied (admin_notes is not empty)
        $stmt = $pdo->prepare("
            SELECT 
                id,
                'contact_reply' as type,
                CONCAT('Reply to: ', subject) as title,
                CONCAT('Admin responded to your message: \"', LEFT(message, 100), '\"') as message,
                created_at,
                0 as is_read,
                NULL as read_at,
                admin_notes as reply_content,
                subject as original_subject,
                'contact' as source
            FROM contact_messages 
            WHERE email = ? AND admin_notes IS NOT NULL AND admin_notes != ''
            ORDER BY created_at DESC
        ");
        $stmt->execute([$userEmail]);
        $contactReplies = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    error_log("Contact replies error: " . $e->getMessage());
}

// Also get messages the user sent to admin (to show as notifications)
$userMessages = [];
try {
    $stmt = $pdo->prepare("
        SELECT 
            id,
            'user_message' as type,
            subject as title,
            CONCAT('You sent a message to admin: \"', LEFT(message, 100), '\"') as message,
            created_at,
            1 as is_read,
            created_at as read_at,
            NULL as reply_content,
            subject as original_subject,
            'contact' as source
        FROM contact_messages 
        WHERE email = ? AND (admin_notes IS NULL OR admin_notes = '')
        ORDER BY created_at DESC
    ");
    $stmt->execute([$userEmail]);
    $userMessages = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("User messages error: " . $e->getMessage());
}

// Merge all notifications
$allNotifications = array_merge($notifications, $contactReplies, $userMessages);

// Sort by created date (newest first)
usort($allNotifications, function($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});

// Recalculate unread count from merged array
$unreadCount = 0;
foreach ($allNotifications as $notif) {
    if (!$notif['is_read']) $unreadCount++;
}

// Get member since
$stmt = $pdo->prepare("SELECT created_at FROM users WHERE id = :user_id");
$stmt->execute(['user_id' => $userId]);
$userProfile = $stmt->fetch();
$memberSince = date('F Y', strtotime($userProfile['created_at']));

// Get user stats for badges
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_verifications,
        SUM(CASE WHEN is_authentic = 1 THEN 1 ELSE 0 END) as authentic_count,
        SUM(CASE WHEN is_authentic = 0 THEN 1 ELSE 0 END) as counterfeit_count
    FROM verifications 
    WHERE user_id = :user_id
");
$stmt->execute(['user_id' => $userId]);
$verificationStats = $stmt->fetch();

$stmt = $pdo->prepare("SELECT COUNT(*) as total_reports FROM reports WHERE user_id = :user_id");
$stmt->execute(['user_id' => $userId]);
$reportStats = $stmt->fetch();

// Achievement badges
$badges = [];
if (($verificationStats['total_verifications'] ?? 0) >= 10) $badges[] = ['name' => 'Verification Novice', 'icon' => 'fa-star', 'color' => '#ffc107'];
if (($verificationStats['total_verifications'] ?? 0) >= 50) $badges[] = ['name' => 'Verification Expert', 'icon' => 'fa-crown', 'color' => '#ffd700'];
if (($verificationStats['counterfeit_count'] ?? 0) >= 5) $badges[] = ['name' => 'Counterfeit Hunter', 'icon' => 'fa-shield-alt', 'color' => '#28a745'];
if (($reportStats['total_reports'] ?? 0) >= 3) $badges[] = ['name' => 'Community Guardian', 'icon' => 'fa-flag-checkered', 'color' => '#17a2b8'];
if (($verificationStats['authentic_count'] ?? 0) >= 20) $badges[] = ['name' => 'Quality Seeker', 'icon' => 'fa-gem', 'color' => '#6f42c1'];

$achievementPercentage = min(100, round((($verificationStats['total_verifications'] ?? 0) / 100) * 100));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - SoapVerify</title>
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
        
        /* Notifications Card */
        .notifications-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .notification-item {
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
            transition: all 0.3s ease;
            cursor: pointer;
            border-radius: 10px;
            margin-bottom: 5px;
        }
        
        .notification-item:hover {
            background: #f8f9fa;
            transform: translateX(5px);
        }
        
        .notification-item.unread {
            background: linear-gradient(135deg, #e8f4f8, #f0f7fa);
            border-left: 3px solid var(--primary-color);
        }
        
        .notification-icon {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }
        
        .notification-icon.verification {
            background: rgba(46,204,113,0.15);
            color: var(--success-color);
        }
        
        .notification-icon.report {
            background: rgba(243,156,18,0.15);
            color: var(--warning-color);
        }
        
        .notification-icon.alert {
            background: rgba(231,76,60,0.15);
            color: var(--danger-color);
        }
        
        .notification-icon.system {
            background: rgba(44,125,160,0.15);
            color: var(--primary-color);
        }
        
        .notification-icon.reply {
            background: rgba(46,204,113,0.15);
            color: #2ecc71;
        }
        
        .notification-icon.message {
            background: rgba(52,152,219,0.15);
            color: #3498db;
        }
        
        .notification-content {
            flex: 1;
        }
        
        .notification-title {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .notification-time {
            font-size: 0.7rem;
            color: #999;
        }
        
        .notification-body {
            padding: 15px;
            margin-top: 10px;
            background: #f8f9fa;
            border-radius: 10px;
            display: none;
        }
        
        .notification-body.show {
            display: block;
        }
        
        .reply-content {
            background: #e8f4f8;
            padding: 12px;
            border-radius: 8px;
            margin-top: 10px;
            border-left: 3px solid var(--primary-color);
        }
        
        .notification-actions {
            margin-top: 12px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        /* Modal Styles */
        .modal-content {
            border-radius: 15px;
        }
        
        .modal-header {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            border-radius: 15px 15px 0 0;
        }
        
        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border: none;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(44,125,160,0.4);
        }
        
        .btn-outline-primary {
            border-color: var(--primary-color);
            color: var(--primary-color);
            transition: all 0.3s ease;
        }
        
        .btn-outline-primary:hover {
            background: var(--primary-color);
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }
        
        .btn-sm {
            padding: 4px 12px;
            font-size: 0.75rem;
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
        
        /* Toast Message */
        .toast-message {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #28a745;
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            z-index: 9999;
            animation: slideIn 0.3s ease;
        }
        
        .toast-message.error {
            background: #dc3545;
        }
        
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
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
        <a href="notifications.php" class="menu-item active">
            <i class="fas fa-bell"></i> Notifications
            <?php if ($unreadCount > 0): ?>
                <span class="badge-count"><?php echo $unreadCount; ?></span>
            <?php endif; ?>
        </a>
        <a href="delete_account.php" class="menu-item">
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
                <h2>Notifications</h2>
                <p>Stay updated with your account activity</p>
            </div>
        </div>
        <div class="user-info">
            <a href="notifications.php" class="notification-badge" style="color: #6c757d;">
                <i class="fas fa-bell fa-lg"></i>
                <?php if ($unreadCount > 0): ?>
                    <span class="badge-count-top"><?php echo $unreadCount; ?></span>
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
    
    <div class="notifications-card">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <h4><i class="fas fa-bell me-2" style="color: var(--primary-color);"></i> Your Notifications</h4>
            <?php if ($unreadCount > 0): ?>
                <button onclick="markAllAsRead()" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-check-double me-2"></i> Mark all as read
                </button>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($allNotifications)): ?>
            <div id="notifications-list">
                <?php foreach ($allNotifications as $notification): ?>
                    <?php
                    // Determine notification type for icon
                    $notifType = isset($notification['type']) ? $notification['type'] : (isset($notification['source']) && $notification['source'] === 'contact' ? 'contact_reply' : 'system');
                    $iconClass = '';
                    $iconName = '';
                    
                    if ($notifType === 'contact_reply') {
                        $iconClass = 'reply';
                        $iconName = 'fa-reply-all';
                    } elseif ($notifType === 'user_message') {
                        $iconClass = 'message';
                        $iconName = 'fa-paper-plane';
                    } elseif (strpos($notification['type'] ?? '', 'verification') !== false) {
                        $iconClass = 'verification';
                        $iconName = 'fa-check-circle';
                    } elseif (strpos($notification['type'] ?? '', 'report') !== false) {
                        $iconClass = 'report';
                        $iconName = 'fa-flag';
                    } elseif (strpos($notification['type'] ?? '', 'alert') !== false) {
                        $iconClass = 'alert';
                        $iconName = 'fa-exclamation-triangle';
                    } else {
                        $iconClass = 'system';
                        $iconName = 'fa-bell';
                    }
                    ?>
                    <div class="notification-item <?php echo !$notification['is_read'] ? 'unread' : ''; ?>" id="notification-<?php echo $notification['id']; ?>" data-id="<?php echo $notification['id']; ?>">
                        <div class="d-flex align-items-start gap-3">
                            <div class="notification-icon <?php echo $iconClass; ?>">
                                <i class="fas <?php echo $iconName; ?>"></i>
                            </div>
                            <div class="notification-content">
                                <div class="notification-title"><?php echo htmlspecialchars($notification['title']); ?></div>
                                <div class="notification-time">
                                    <i class="far fa-clock me-1"></i> <?php echo timeAgo($notification['created_at']); ?>
                                </div>
                                <div class="notification-body" id="notification-body-<?php echo $notification['id']; ?>">
                                    <div class="notification-message">
                                        <?php echo nl2br(htmlspecialchars($notification['message'])); ?>
                                        
                                        <?php if (($notifType === 'contact_reply') && isset($notification['reply_content'])): ?>
                                            <div class="reply-content">
                                                <strong><i class="fas fa-reply-all me-2"></i> Admin Response:</strong><br>
                                                <?php echo nl2br(htmlspecialchars($notification['reply_content'])); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="notification-actions">
                                        <?php if (!$notification['is_read'] && $notifType !== 'user_message'): ?>
                                            <button onclick="markAsRead(<?php echo $notification['id']; ?>)" class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-check"></i> Mark as Read
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($notifType !== 'user_message'): ?>
                                            <button onclick="deleteNotification(<?php echo $notification['id']; ?>)" class="btn btn-outline-danger btn-sm">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($notifType === 'contact_reply'): ?>
                                            <button onclick="openReplyModal('<?php echo htmlspecialchars($notification['original_subject'] ?? 'Reply to Admin'); ?>')" class="btn btn-outline-success btn-sm">
                                                <i class="fas fa-reply"></i> Reply to Admin
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="text-end">
                                <?php if (!$notification['is_read']): ?>
                                    <span class="badge bg-primary">New</span>
                                <?php endif; ?>
                                <button class="btn btn-link btn-sm text-muted p-0 mt-1" onclick="event.stopPropagation(); toggleNotificationBody(<?php echo $notification['id']; ?>)">
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-bell-slash fa-4x text-muted mb-3"></i>
                <h4 class="text-muted">No Notifications</h4>
                <p class="text-muted">You're all caught up! Check back later for updates.</p>
                <a href="dashboard.php" class="btn btn-primary mt-3">
                    <i class="fas fa-home me-2"></i> Go to Dashboard
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Reply Modal -->
<div class="modal fade" id="replyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-reply me-2"></i>Reply to Admin</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Subject</label>
                    <input type="text" class="form-control" id="replySubject" placeholder="Enter subject" value="Re: ">
                </div>
                <div class="mb-3">
                    <label class="form-label">Message</label>
                    <textarea class="form-control" id="replyMessage" rows="5" placeholder="Type your message here..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="sendReply()">Send Reply</button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-trash me-2"></i>Delete Notification</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this notification? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    let deleteId = null;
    let replyModal = null;
    let deleteModal = null;
    
    // Menu toggle for mobile
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    
    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
        });
    }
    
    // Toggle notification body
    function toggleNotificationBody(id) {
        const body = document.getElementById(`notification-body-${id}`);
        if (body) {
            body.classList.toggle('show');
        }
    }
    
    // Show toast message
    function showToast(message, isError = false) {
        const toast = document.createElement('div');
        toast.className = 'toast-message' + (isError ? ' error' : '');
        toast.innerHTML = '<i class="fas ' + (isError ? 'fa-exclamation-circle' : 'fa-check-circle') + ' me-2"></i>' + message;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.remove();
        }, 3000);
    }
    
    // Mark single notification as read
    function markAsRead(id) {
        fetch('notifications.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=mark_read&id=' + id
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const notification = document.getElementById(`notification-${id}`);
                if (notification) {
                    notification.classList.remove('unread');
                    const newBadge = notification.querySelector('.badge.bg-primary');
                    if (newBadge) newBadge.remove();
                    
                    // Update unread count
                    const unreadBadges = document.querySelectorAll('.notification-item.unread');
                    const newUnreadCount = unreadBadges.length;
                    
                    // Update sidebar badge
                    const sidebarBadge = document.querySelector('.sidebar-menu .badge-count');
                    if (sidebarBadge) {
                        if (newUnreadCount > 0) {
                            sidebarBadge.textContent = newUnreadCount;
                        } else {
                            sidebarBadge.remove();
                        }
                    }
                    
                    // Update top navbar badge
                    const topBadge = document.querySelector('.badge-count-top');
                    if (topBadge) {
                        if (newUnreadCount > 0) {
                            topBadge.textContent = newUnreadCount;
                        } else {
                            topBadge.remove();
                        }
                    }
                    
                    showToast('Notification marked as read');
                }
            }
        });
    }
    
    // Mark all notifications as read
    function markAllAsRead() {
        fetch('notifications.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=mark_all_read'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.querySelectorAll('.notification-item.unread').forEach(item => {
                    item.classList.remove('unread');
                    const badge = item.querySelector('.badge.bg-primary');
                    if (badge) badge.remove();
                });
                
                // Remove all unread badges
                const sidebarBadge = document.querySelector('.sidebar-menu .badge-count');
                if (sidebarBadge) sidebarBadge.remove();
                
                const topBadge = document.querySelector('.badge-count-top');
                if (topBadge) topBadge.remove();
                
                showToast('All notifications marked as read');
            }
        });
    }
    
    // Delete notification (show confirmation modal)
    function deleteNotification(id) {
        deleteId = id;
        if (deleteModal) {
            deleteModal.show();
        }
    }
    
    // Confirm delete
    document.getElementById('confirmDeleteBtn')?.addEventListener('click', function() {
        if (deleteId) {
            fetch('notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=delete&id=' + deleteId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const notification = document.getElementById(`notification-${deleteId}`);
                    if (notification) {
                        notification.remove();
                        showToast('Notification deleted successfully');
                        
                        // Check if no notifications left
                        const remainingNotifications = document.querySelectorAll('.notification-item');
                        if (remainingNotifications.length === 0) {
                            location.reload();
                        }
                    }
                }
                if (deleteModal) deleteModal.hide();
            });
        }
    });
    
    // Open reply modal
    function openReplyModal(subject) {
        document.getElementById('replySubject').value = 'Re: ' + subject;
        document.getElementById('replyMessage').value = '';
        if (replyModal) replyModal.show();
    }
    
    // Send reply to admin
    function sendReply() {
        const subject = document.getElementById('replySubject').value;
        const message = document.getElementById('replyMessage').value;
        
        if (!message.trim()) {
            showToast('Please enter a message', true);
            return;
        }
        
        fetch('notifications.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=reply_admin&subject=' + encodeURIComponent(subject) + '&message=' + encodeURIComponent(message)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Reply sent successfully! Admin will get back to you soon.');
                if (replyModal) replyModal.hide();
                document.getElementById('replySubject').value = '';
                document.getElementById('replyMessage').value = '';
            } else {
                showToast(data.error || 'Failed to send reply', true);
            }
        })
        .catch(error => {
            showToast('An error occurred', true);
        });
    }
    
    // Initialize modals
    document.addEventListener('DOMContentLoaded', function() {
        replyModal = new bootstrap.Modal(document.getElementById('replyModal'));
        deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
    });
    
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
    
    // Auto-open notification body for unread notifications on page load
    document.querySelectorAll('.notification-item.unread').forEach(item => {
        const id = item.id.split('-')[1];
        if (id) {
            const body = document.getElementById(`notification-body-${id}`);
            if (body && !body.classList.contains('show')) {
                body.classList.add('show');
            }
        }
    });
</script>

</body>
</html>
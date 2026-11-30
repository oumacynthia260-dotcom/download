<?php
/**
 * Verification History Page
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'history.php';
    header('Location: login_register.php');
    exit();
}

require_once 'config/database.php';
require_once 'includes/functions.php';

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'];
$userEmail = $_SESSION['user_email'];
$userRole = $_SESSION['user_role'];
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Get total count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM verifications WHERE user_id = ?");
$stmt->execute([$userId]);
$total = $stmt->fetchColumn();
$totalPages = ceil($total / $limit);

// Get verifications
$stmt = $pdo->prepare("
    SELECT v.*, p.name as product_name, p.product_code, p.barcode, b.name as brand_name
    FROM verifications v
    LEFT JOIN products p ON v.product_id = p.id
    LEFT JOIN brands b ON p.brand_id = b.id
    WHERE v.user_id = ?
    ORDER BY v.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->bindValue(1, $userId, PDO::PARAM_INT);
$stmt->bindValue(2, $limit, PDO::PARAM_INT);
$stmt->bindValue(3, $offset, PDO::PARAM_INT);
$stmt->execute();
$verifications = $stmt->fetchAll();

// Get notification count
$stmt = $pdo->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE user_id = :user_id AND is_read = 0");
$stmt->execute(['user_id' => $userId]);
$unreadNotifications = $stmt->fetch()['unread_count'];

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
    <title>Verification History - SoapVerify</title>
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
        
        /* History Card */
        .history-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .table-custom {
            border-radius: 15px;
            overflow: hidden;
        }
        
        .table-custom th {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            font-weight: 600;
            border: none;
            padding: 12px;
        }
        
        .table-custom td {
            padding: 12px;
            vertical-align: middle;
        }
        
        .badge-authentic {
            background: var(--success-color);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .badge-counterfeit {
            background: var(--danger-color);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .pagination .page-link {
            color: var(--primary-color);
            border-radius: 10px;
            margin: 0 3px;
        }
        
        .pagination .active .page-link {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border-color: transparent;
            color: white;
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
        
        .btn-warning {
            transition: all 0.3s ease;
        }
        
        .btn-warning:hover {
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
        <a href="history.php" class="menu-item active">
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
        <a href="../logout.php" class="menu-item">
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
                <h2>Verification History</h2>
                <p>View all your product verification records</p>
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
    
    <div class="history-card">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <h4><i class="fas fa-history me-2" style="color: var(--primary-color);"></i> Your Verification Records</h4>
            <a href="verify.php" class="btn btn-primary btn-sm">
                <i class="fas fa-qrcode me-2"></i> New Verification
            </a>
        </div>
        
        <?php if (!empty($verifications)): ?>
            <div class="table-responsive">
                <table class="table table-custom table-hover">
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Product/Code</th>
                            <th>Result</th>
                            <th>Method</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($verifications as $verification): ?>
                            <tr>
                                <td>
                                    <?php echo date('M d, Y H:i', strtotime($verification['created_at'])); ?>
                                    <br>
                                    <small class="text-muted"><?php echo timeAgo($verification['created_at']); ?></small>
                                </td>
                                <td>
                                    <?php if ($verification['is_authentic']): ?>
                                        <strong><?php echo htmlspecialchars($verification['product_name']); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo htmlspecialchars($verification['brand_name']); ?></small>
                                    <?php else: ?>
                                        <code><?php echo htmlspecialchars($verification['verification_code']); ?></code>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($verification['is_authentic']): ?>
                                        <span class="badge-authentic"><i class="fas fa-check-circle me-1"></i> Genuine</span>
                                    <?php else: ?>
                                        <span class="badge-counterfeit"><i class="fas fa-times-circle me-1"></i> Counterfeit</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-secondary">
                                        <?php echo ucfirst($verification['verification_method']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!$verification['is_authentic']): ?>
                                        <a href="report.php?code=<?php echo urlencode($verification['verification_code']); ?>" 
                                           class="btn btn-sm btn-warning">
                                            <i class="fas fa-flag"></i> Report
                                        </a>
                                    <?php else: ?>
                                        <a href="verify.php?code=<?php echo urlencode($verification['verification_code']); ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-redo"></i> Verify Again
                                        </a>
                                    <?php endif; ?>
                                 </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($totalPages > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>">Previous</a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                <h4 class="text-muted">No Verifications Yet</h4>
                <p class="text-muted">Start verifying soap products to build your history.</p>
                <a href="verify.php" class="btn btn-primary mt-3">
                    <i class="fas fa-qrcode me-2"></i> Verify Now
                </a>
            </div>
        <?php endif; ?>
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
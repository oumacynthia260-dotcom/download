<?php
/**
 * Edit Profile Page
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'profile.php';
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

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Get member since
$memberSince = date('F Y', strtotime($user['created_at']));

// Get notification count
$stmt = $pdo->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE user_id = :user_id AND is_read = 0");
$stmt->execute(['user_id' => $userId]);
$unreadNotifications = $stmt->fetch()['unread_count'];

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

// Update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name = sanitize($_POST['first_name'] ?? '');
    $last_name = sanitize($_POST['last_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    $country = sanitize($_POST['country'] ?? '');
    $postal_code = sanitize($_POST['postal_code'] ?? '');
    
    try {
        $stmt = $pdo->prepare("
            UPDATE users 
            SET first_name = ?, last_name = ?, phone = ?, address = ?, city = ?, country = ?, postal_code = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$first_name, $last_name, $phone, $address, $city, $country, $postal_code, $userId]);
        
        $_SESSION['user_name'] = $first_name ? $first_name . ' ' . $last_name : $_SESSION['user_name'];
        $success = 'Profile updated successfully!';
        
        // Refresh user data
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
    } catch (PDOException $e) {
        $error = 'Failed to update profile. Please try again.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - SoapVerify</title>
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
        
        /* Profile Card */
        .profile-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .avatar-section {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .avatar {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            font-size: 3rem;
            color: white;
            box-shadow: 0 5px 15px rgba(44,125,160,0.3);
            transition: all 0.3s ease;
        }
        
        .avatar:hover {
            transform: scale(1.05);
        }
        
        .btn-save {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(44,125,160,0.4);
        }
        
        .btn-outline-secondary {
            transition: all 0.3s ease;
        }
        
        .btn-outline-secondary:hover {
            transform: translateY(-2px);
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(44,125,160,0.25);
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
        <a href="history.php" class="menu-item">
            <i class="fas fa-history"></i> Verification History
        </a>
        <a href="reports.php" class="menu-item">
            <i class="fas fa-flag"></i> My Reports
        </a>
        <a href="profile.php" class="menu-item active">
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
                <h2>Edit Profile</h2>
                <p>Update your personal information</p>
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
    
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="profile-card">
                <div class="avatar-section">
                    <div class="avatar">
                        <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                    </div>
                    <h3 class="mt-3"><?php echo htmlspecialchars($_SESSION['user_name']); ?></h3>
                    <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                    <span class="badge bg-primary"><?php echo ucfirst($userRole); ?></span>
                </div>
                
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i> <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">First Name</label>
                            <input type="text" class="form-control" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Name</label>
                            <input type="text" class="form-control" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                            <small class="text-muted">Username cannot be changed</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                            <small class="text-muted">Email cannot be changed</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Postal Code</label>
                            <input type="text" class="form-control" name="postal_code" value="<?php echo htmlspecialchars($user['postal_code']); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea class="form-control" name="address" rows="2"><?php echo htmlspecialchars($user['address']); ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">City</label>
                            <input type="text" class="form-control" name="city" value="<?php echo htmlspecialchars($user['city']); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Country</label>
                            <input type="text" class="form-control" name="country" value="<?php echo htmlspecialchars($user['country'] ?: 'Kenya'); ?>">
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="text-center">
                        <button type="submit" name="update_profile" class="btn btn-save">
                            <i class="fas fa-save me-2"></i> Save Changes
                        </button>
                        <a href="change-password.php" class="btn btn-outline-secondary ms-2">
                            <i class="fas fa-lock me-2"></i> Change Password
                        </a>
                        <a href="dashboard.php" class="btn btn-outline-secondary ms-2">
                            <i class="fas fa-times me-2"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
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
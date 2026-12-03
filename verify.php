<?php
/**
 * Product Verification Page - Counterfeit Soap Verification System
 * With QR Code Scanning Capability
 */

session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'verify.php';
    header('Location: login_register.php');
    exit();
}

require_once 'config/database.php';
require_once 'includes/functions.php';

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'];
$userEmail = $_SESSION['user_email'];
$userRole = $_SESSION['user_role'];
$verificationResult = null;
$error = null;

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

// Handle verification submission (from form input)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify'])) {
    $verificationCode = trim($_POST['verification_code'] ?? '');
    $verificationMethod = $_POST['verification_method'] ?? 'barcode';
    
    if (empty($verificationCode)) {
        $error = 'Please enter a barcode or product code';
    } elseif (!in_array($verificationMethod, ['barcode', 'product_code'], true)) {
        $error = 'Choose a valid verification method';
    } else {
        try {
            // Search for product
            if ($verificationMethod === 'barcode') {
                $stmt = $pdo->prepare("
                    SELECT p.*, b.name as brand_name 
                    FROM products p 
                    LEFT JOIN brands b ON p.brand_id = b.id 
                    WHERE p.barcode = :code AND p.is_active = 1
                ");
            } else {
                $stmt = $pdo->prepare("
                    SELECT p.*, b.name as brand_name 
                    FROM products p 
                    LEFT JOIN brands b ON p.brand_id = b.id 
                    WHERE p.product_code = :code AND p.is_active = 1
                ");
            }
            
            $stmt->execute(['code' => $verificationCode]);
            $product = $stmt->fetch();
            
            // Record verification
            $isAuthentic = ($product !== false);
            $productId = $product ? $product['id'] : null;
            
            $insertStmt = $pdo->prepare("
                INSERT INTO verifications (user_id, product_id, verification_code, verification_method, is_authentic, created_at)
                VALUES (:user_id, :product_id, :code, :method, :authentic, NOW())
            ");
            $insertStmt->execute([
                'user_id' => $userId,
                'product_id' => $productId,
                'code' => $verificationCode,
                'method' => $verificationMethod,
                'authentic' => $isAuthentic ? 1 : 0
            ]);
            
            $verificationResult = [
                'is_authentic' => $isAuthentic,
                'product' => $product,
                'code' => $verificationCode,
                'method' => $verificationMethod
            ];
            
        } catch (PDOException $e) {
            $error = 'Verification failed. Please try again.';
            error_log("Verification error: " . $e->getMessage());
        }
    }
}

// Handle QR/Barcode scanning via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['scan_verify'])) {
    header('Content-Type: application/json');
    $verificationCode = trim($_POST['scanned_code'] ?? '');
    
    if (empty($verificationCode)) {
        echo json_encode(['success' => false, 'error' => 'No code detected']);
        exit();
    }
    
    try {
        // Try barcode first, then product code
        $stmt = $pdo->prepare("
            SELECT p.*, b.name as brand_name 
            FROM products p 
            LEFT JOIN brands b ON p.brand_id = b.id 
            WHERE (p.barcode = :barcode_code OR p.product_code = :product_code) AND p.is_active = 1
        ");
        $stmt->execute([
            'barcode_code' => $verificationCode,
            'product_code' => $verificationCode
        ]);
        $product = $stmt->fetch();
        
        $isAuthentic = ($product !== false);
        $productId = $product ? $product['id'] : null;
        
        $insertStmt = $pdo->prepare("
            INSERT INTO verifications (user_id, product_id, verification_code, verification_method, is_authentic, created_at)
            VALUES (:user_id, :product_id, :code, 'qr_code', :authentic, NOW())
        ");
        $insertStmt->execute([
            'user_id' => $userId,
            'product_id' => $productId,
            'code' => $verificationCode,
            'authentic' => $isAuthentic ? 1 : 0
        ]);
        
        if ($product) {
            echo json_encode([
                'success' => true,
                'is_authentic' => true,
                'product' => [
                    'name' => $product['name'],
                    'brand_name' => $product['brand_name'],
                    'product_code' => $product['product_code'],
                    'barcode' => $product['barcode'],
                    'manufacture_date' => $product['manufacture_date'],
                    'expiry_date' => $product['expiry_date'],
                    'description' => $product['description']
                ],
                'code' => $verificationCode
            ]);
        } else {
            echo json_encode([
                'success' => true,
                'is_authentic' => false,
                'code' => $verificationCode
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Verification failed']);
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Verify Product - SoapVerify</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- html5-qrcode library for QR/Barcode scanning -->
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    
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
        
        /* Verification Card */
        .verification-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        
        .verification-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .verification-header i {
            font-size: 3rem;
            color: var(--primary-color);
            margin-bottom: 15px;
        }
        
        .verification-header h2 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .verification-header p {
            color: #7f8c8d;
            font-size: 0.85rem;
        }
        
        /* Scanner Card */
        .scanner-card {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .scanner-header {
            margin-bottom: 15px;
        }
        
        .scanner-header i {
            font-size: 2rem;
            color: var(--primary-color);
        }
        
        .scanner-header h4 {
            font-size: 1.2rem;
            font-weight: 600;
            margin: 10px 0 5px;
        }
        
        .scanner-container {
            position: relative;
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
            border-radius: 16px;
            overflow: hidden;
            background: #000;
            aspect-ratio: 1 / 0.8;
        }
        
        #qr-reader {
            width: 100%;
            height: 100%;
        }
        
        #qr-reader video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .scanner-controls {
            margin-top: 15px;
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn-scanner {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-scanner:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(44,125,160,0.4);
        }
        
        .btn-scanner-outline {
            background: transparent;
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
            padding: 8px 18px;
            border-radius: 50px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-scanner-outline:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .scanner-status {
            margin-top: 10px;
            font-size: 0.85rem;
            color: #6c757d;
        }
        
        /* Result Card */
        .result-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-top: 20px;
            animation: fadeIn 0.5s ease;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .result-authentic {
            border-left: 4px solid var(--success-color);
            background: linear-gradient(135deg, #f8f9fa, #e8f5e9);
        }
        
        .result-counterfeit {
            border-left: 4px solid var(--danger-color);
            background: linear-gradient(135deg, #f8f9fa, #ffebee);
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Form Elements */
        .form-label {
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        .form-control, .form-select {
            border-radius: 12px;
            border: 1px solid #e0e0e0;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(44,125,160,0.1);
        }
        
        .btn-verify {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border: none;
            padding: 14px 30px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-verify:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(44,125,160,0.4);
        }
        
        .product-detail {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 12px;
            margin-bottom: 10px;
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
        
        /* Loading spinner */
        .scan-loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.6s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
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
        
        /* Alert styles */
        .alert {
            border-radius: 12px;
        }
        
        /* Camera permission warning */
        .camera-warning {
            background: #fff3cd;
            border-radius: 12px;
            padding: 15px;
            margin-top: 15px;
        }
        
        @media (max-width: 576px) {
            .scanner-container {
                max-width: 100%;
                aspect-ratio: 1 / 0.9;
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
        <a href="verify.php" class="menu-item active">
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
                <h2>Verify Product</h2>
                <p>Scan QR code, barcode, or enter product code to check authenticity</p>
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
    
    <!-- QR/Barcode Scanner Card -->
    <div class="scanner-card">
        <div class="scanner-header">
            <i class="fas fa-camera"></i>
            <h4>Scan QR Code or Barcode</h4>
            <p>Use your device camera to scan product QR code or barcode</p>
        </div>
        <div class="scanner-container" id="scanner-container">
            <div id="qr-reader" style="width: 100%; height: 100%;"></div>
        </div>
        <div class="scanner-controls">
            <button type="button" class="btn-scanner" id="start-scanner">
                <i class="fas fa-play"></i> Start Camera
            </button>
            <button type="button" class="btn-scanner-outline" id="stop-scanner">
                <i class="fas fa-stop"></i> Stop Camera
            </button>
        </div>
        <div class="scanner-status" id="scanner-status">
            <i class="fas fa-info-circle"></i> Click "Start Camera" to begin scanning
        </div>
    </div>
    
    <div class="verification-card">
        <div class="verification-header">
            <i class="fas fa-keyboard"></i>
            <h2>Or Enter Code Manually</h2>
            <p>Enter barcode number or product code to verify authenticity</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i> <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">Verification Method</label>
                <select name="verification_method" class="form-select" required>
                    <option value="barcode">📱 Barcode Number</option>
                    <option value="product_code">🔑 Product Code</option>
                </select>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Enter Code</label>
                <input type="text" 
                       class="form-control" 
                       name="verification_code" 
                       id="manual-code-input"
                       placeholder="Enter barcode number or product code"
                       required>
                <small class="text-muted">Enter the barcode number or unique product code found on the packaging</small>
            </div>
            
            <button type="submit" name="verify" class="btn btn-verify w-100">
                <i class="fas fa-search me-2"></i> Verify Product
            </button>
        </form>
    </div>
    
    <!-- Dynamic Result Container -->
    <div id="result-container">
        <?php if ($verificationResult): ?>
            <div class="result-card <?php echo $verificationResult['is_authentic'] ? 'result-authentic' : 'result-counterfeit'; ?>" id="result-card">
                <?php if ($verificationResult['is_authentic']): ?>
                    <div class="text-center mb-3">
                        <i class="fas fa-check-circle fa-4x text-success"></i>
                        <h3 class="text-success mt-2">✓ Genuine Product</h3>
                        <p class="text-muted">This product has been verified as authentic</p>
                    </div>
                    
                    <div class="product-detail">
                        <h5><?php echo htmlspecialchars($verificationResult['product']['name']); ?></h5>
                        <p class="mb-1"><strong>Brand:</strong> <?php echo htmlspecialchars($verificationResult['product']['brand_name']); ?></p>
                        <p class="mb-1"><strong>Product Code:</strong> <?php echo htmlspecialchars($verificationResult['product']['product_code']); ?></p>
                        <p class="mb-1"><strong>Barcode:</strong> <?php echo htmlspecialchars($verificationResult['product']['barcode']); ?></p>
                        <?php if ($verificationResult['product']['manufacture_date']): ?>
                            <p class="mb-1"><strong>Manufactured:</strong> <?php echo date('M d, Y', strtotime($verificationResult['product']['manufacture_date'])); ?></p>
                        <?php endif; ?>
                        <?php if ($verificationResult['product']['expiry_date']): ?>
                            <p class="mb-1"><strong>Expiry Date:</strong> <?php echo date('M d, Y', strtotime($verificationResult['product']['expiry_date'])); ?></p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center mb-3">
                        <i class="fas fa-times-circle fa-4x text-danger"></i>
                        <h3 class="text-danger mt-2">⚠ Counterfeit Alert</h3>
                        <p class="text-muted">This product could not be verified as genuine</p>
                    </div>
                    
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        The code <strong><?php echo htmlspecialchars($verificationResult['code']); ?></strong> does not match any registered genuine product.
                    </div>
                    
                    <div class="text-center mt-3">
                        <a href="report.php?code=<?php echo urlencode($verificationResult['code']); ?>" class="btn btn-danger">
                            <i class="fas fa-flag me-2"></i> Report Counterfeit
                        </a>
                    </div>
                <?php endif; ?>
                
                <hr class="my-4">
                <div class="text-center">
                    <small class="text-muted">
                        <i class="fas fa-clock me-1"></i> Verified on <?php echo date('F d, Y H:i:s'); ?>
                    </small>
                </div>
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
    
    // QR/Barcode Scanner Implementation
    let html5QrCode = null;
    let isScanning = false;
    
    function onScanSuccess(decodedText, decodedResult) {
        if (!isScanning) return;
        
        // Stop scanning after successful detection to avoid multiple submissions
        if (html5QrCode) {
            html5QrCode.stop().catch(err => console.log('Stop error:', err));
            isScanning = false;
        }
        
        // Update status
        const statusDiv = document.getElementById('scanner-status');
        statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying product...';
        
        // Send scanned code to server for verification
        fetch(window.location.href, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'scan_verify=1&scanned_code=' + encodeURIComponent(decodedText)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayScanResult(data);
                // Fill manual input as well
                document.getElementById('manual-code-input').value = decodedText;
            } else {
                statusDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Verification failed: ' + (data.error || 'Unknown error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            statusDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Error verifying product';
        });
    }
    
    function onScanError(errorMessage) {
        // Only log non-critical errors
        if (!errorMessage.includes('NotFoundException')) {
            console.warn('Scan error:', errorMessage);
        }
    }
    
    function displayScanResult(data) {
        const resultContainer = document.getElementById('result-container');
        const statusDiv = document.getElementById('scanner-status');
        
        if (data.is_authentic && data.product) {
            // Build product details HTML
            let productDetails = `
                <div class="product-detail">
                    <h5>${escapeHtml(data.product.name)}</h5>
                    <p class="mb-1"><strong>Brand:</strong> ${escapeHtml(data.product.brand_name || 'N/A')}</p>
                    <p class="mb-1"><strong>Product Code:</strong> ${escapeHtml(data.product.product_code)}</p>
                    <p class="mb-1"><strong>Barcode:</strong> ${escapeHtml(data.product.barcode)}</p>`;
            
            if (data.product.manufacture_date) {
                productDetails += `<p class="mb-1"><strong>Manufactured:</strong> ${new Date(data.product.manufacture_date).toLocaleDateString()}</p>`;
            }
            if (data.product.expiry_date) {
                productDetails += `<p class="mb-1"><strong>Expiry Date:</strong> ${new Date(data.product.expiry_date).toLocaleDateString()}</p>`;
            }
            
            productDetails += `</div>`;
            
            resultContainer.innerHTML = `
                <div class="result-card result-authentic" id="result-card">
                    <div class="text-center mb-3">
                        <i class="fas fa-check-circle fa-4x text-success"></i>
                        <h3 class="text-success mt-2">✓ Genuine Product</h3>
                        <p class="text-muted">This product has been verified as authentic</p>
                    </div>
                    ${productDetails}
                    <hr class="my-4">
                    <div class="text-center">
                        <small class="text-muted">
                            <i class="fas fa-clock me-1"></i> Verified on ${new Date().toLocaleString()}
                        </small>
                    </div>
                </div>
            `;
            statusDiv.innerHTML = '<i class="fas fa-check-circle text-success"></i> Product verified! ✓ Genuine';
        } else {
            resultContainer.innerHTML = `
                <div class="result-card result-counterfeit" id="result-card">
                    <div class="text-center mb-3">
                        <i class="fas fa-times-circle fa-4x text-danger"></i>
                        <h3 class="text-danger mt-2">⚠ Counterfeit Alert</h3>
                        <p class="text-muted">This product could not be verified as genuine</p>
                    </div>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        The code <strong>${escapeHtml(data.code)}</strong> does not match any registered genuine product.
                    </div>
                    <div class="text-center mt-3">
                        <a href="report.php?code=${encodeURIComponent(data.code)}" class="btn btn-danger">
                            <i class="fas fa-flag me-2"></i> Report Counterfeit
                        </a>
                    </div>
                    <hr class="my-4">
                    <div class="text-center">
                        <small class="text-muted">
                            <i class="fas fa-clock me-1"></i> Verified on ${new Date().toLocaleString()}
                        </small>
                    </div>
                </div>
            `;
            statusDiv.innerHTML = '<i class="fas fa-exclamation-triangle text-warning"></i> Counterfeit detected!';
        }
        
        // Scroll to result
        document.getElementById('result-card').scrollIntoView({ behavior: 'smooth', block: 'start' });
        
        // Auto-hide status after 5 seconds
        setTimeout(() => {
            if (statusDiv.innerHTML.includes('verified')) {
                statusDiv.innerHTML = '<i class="fas fa-camera"></i> Camera ready - scan another product';
            }
        }, 5000);
    }
    
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    document.getElementById('start-scanner').addEventListener('click', function() {
        const statusDiv = document.getElementById('scanner-status');
        statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Requesting camera access...';
        
        if (html5QrCode) {
            html5QrCode.stop().catch(err => console.log('Stop error:', err));
        }
        
        html5QrCode = new Html5Qrcode("qr-reader");
        
        const config = {
            fps: 10,
            qrbox: { width: 250, height: 250 },
            aspectRatio: 1.0
        };
        
        html5QrCode.start(
            { facingMode: "environment" }, // Use back camera
            config,
            onScanSuccess,
            onScanError
        ).then(() => {
            isScanning = true;
            statusDiv.innerHTML = '<i class="fas fa-camera"></i> Camera active - scanning for QR codes/barcodes';
        }).catch(err => {
            console.error('Camera start error:', err);
            statusDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Unable to access camera. Please ensure camera permissions are granted.';
            
            // Try with default camera as fallback
            html5QrCode.start(
                { facingMode: "user" },
                config,
                onScanSuccess,
                onScanError
            ).then(() => {
                isScanning = true;
                statusDiv.innerHTML = '<i class="fas fa-camera"></i> Using front camera - scanning for QR codes/barcodes';
            }).catch(err2 => {
                statusDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Camera access denied. Please use manual entry or enable camera permissions.';
            });
        });
    });
    
    document.getElementById('stop-scanner').addEventListener('click', function() {
        if (html5QrCode && isScanning) {
            html5QrCode.stop().then(() => {
                isScanning = false;
                document.getElementById('scanner-status').innerHTML = '<i class="fas fa-info-circle"></i> Camera stopped. Click "Start Camera" to resume scanning.';
            }).catch(err => {
                console.error('Stop error:', err);
            });
        }
    });
    
    // Auto-dismiss alerts after 3 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert:not(.alert-warning)');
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
    
    // Clean up scanner on page unload
    window.addEventListener('beforeunload', function() {
        if (html5QrCode && isScanning) {
            html5QrCode.stop().catch(err => console.log('Cleanup error:', err));
        }
    });
</script>

</body>
</html>
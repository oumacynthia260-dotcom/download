<?php
/**
 * Admin Dashboard - Counterfeit Soap Verification System
 * Complete administration panel with full system control
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'admin/dashboard.php';
    header('Location: ../login_register.php');
    exit();
}

// Check if user is admin
if ($_SESSION['user_role'] !== 'admin') {
    header('Location: ../dashboard.php');
    exit();
}

// Include database configuration
require_once '../config/database.php';

// Get admin information
$adminId = $_SESSION['user_id'];
$adminName = $_SESSION['user_name'];

// Fetch all statistics
$stats = [];

try {
    // User statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_users,
            SUM(CASE WHEN role_id = 1 THEN 1 ELSE 0 END) as admins,
            SUM(CASE WHEN role_id = 2 THEN 1 ELSE 0 END) as retailers,
            SUM(CASE WHEN role_id = 3 THEN 1 ELSE 0 END) as consumers,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_users,
            SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as new_today
        FROM users
    ");
    $stats['users'] = $stmt->fetch();
    
    // Product statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_products,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_products,
            SUM(CASE WHEN is_featured = 1 THEN 1 ELSE 0 END) as featured_products,
            COUNT(DISTINCT brand_id) as total_brands,
            SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as added_today
        FROM products
        WHERE deleted_at IS NULL
    ");
    $stats['products'] = $stmt->fetch();
    
    // Verification statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_verifications,
            SUM(CASE WHEN is_authentic = 1 THEN 1 ELSE 0 END) as authentic,
            SUM(CASE WHEN is_authentic = 0 THEN 1 ELSE 0 END) as counterfeit,
            SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today,
            COUNT(DISTINCT user_id) as unique_users
        FROM verifications
    ");
    $stats['verifications'] = $stmt->fetch();
    
    // Report statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_reports,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'investigating' THEN 1 ELSE 0 END) as investigating,
            SUM(CASE WHEN status = 'verified_counterfeit' THEN 1 ELSE 0 END) as verified,
            SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
            SUM(CASE WHEN status = 'dismissed' THEN 1 ELSE 0 END) as dismissed,
            SUM(CASE WHEN severity = 'critical' THEN 1 ELSE 0 END) as critical,
            SUM(CASE WHEN severity = 'high' THEN 1 ELSE 0 END) as high,
            SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today
        FROM reports
    ");
    $stats['reports'] = $stmt->fetch();
    
    // Revenue/Value statistics (if products have prices)
    $stmt = $pdo->query("
        SELECT 
            COALESCE(SUM(price), 0) as total_value,
            COALESCE(AVG(price), 0) as avg_price,
            COALESCE(MAX(price), 0) as max_price
        FROM products
        WHERE deleted_at IS NULL AND price IS NOT NULL
    ");
    $stats['value'] = $stmt->fetch();
    
    // Monthly verification trend (last 12 months)
    $stmt = $pdo->query("
        SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            COUNT(*) as total,
            SUM(CASE WHEN is_authentic = 1 THEN 1 ELSE 0 END) as authentic,
            SUM(CASE WHEN is_authentic = 0 THEN 1 ELSE 0 END) as counterfeit
        FROM verifications
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month ASC
    ");
    $monthlyTrend = $stmt->fetchAll();
    
    // Recent users (last 10)
    $stmt = $pdo->query("
        SELECT u.*, r.name as role_name, r.display_name as role_display
        FROM users u
        LEFT JOIN roles r ON u.role_id = r.id
        ORDER BY u.created_at DESC
        LIMIT 10
    ");
    $recentUsers = $stmt->fetchAll();
    
    // Recent verifications (last 10)
    $stmt = $pdo->query("
        SELECT v.*, u.username, p.name as product_name, b.name as brand_name
        FROM verifications v
        LEFT JOIN users u ON v.user_id = u.id
        LEFT JOIN products p ON v.product_id = p.id
        LEFT JOIN brands b ON p.brand_id = b.id
        ORDER BY v.created_at DESC
        LIMIT 10
    ");
    $recentVerifications = $stmt->fetchAll();
    
    // Pending reports with full details
    $stmt = $pdo->query("
        SELECT r.*, u.username, u.email, u.phone
        FROM reports r
        LEFT JOIN users u ON r.user_id = u.id
        WHERE r.status = 'pending' OR r.status = 'investigating'
        ORDER BY 
            CASE WHEN r.severity = 'critical' THEN 1
                 WHEN r.severity = 'high' THEN 2
                 WHEN r.severity = 'medium' THEN 3
                 ELSE 4 END,
            r.created_at ASC
        LIMIT 15
    ");
    $pendingReports = $stmt->fetchAll();
    
    // Top brands by verification
    $stmt = $pdo->query("
        SELECT 
            b.name,
            b.logo,
            COUNT(v.id) as verification_count,
            COUNT(DISTINCT v.user_id) as unique_verifiers,
            COUNT(DISTINCT p.id) as product_count
        FROM brands b
        LEFT JOIN products p ON b.id = p.brand_id AND p.deleted_at IS NULL
        LEFT JOIN verifications v ON p.id = v.product_id
        WHERE b.is_active = 1
        GROUP BY b.id, b.name, b.logo
        ORDER BY verification_count DESC
        LIMIT 10
    ");
    $topBrands = $stmt->fetchAll();
    
    // System health metrics
    $stmt = $pdo->query("
        SELECT 
            (SELECT COUNT(*) FROM users WHERE last_login_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as active_last_week,
            (SELECT COUNT(*) FROM verifications WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) as verifications_last_24h,
            (SELECT COUNT(*) FROM reports WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) as reports_last_24h,
            (SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()) as new_users_today
    ");
    $healthMetrics = $stmt->fetch();
    
    // Counterfeit hotspots
    $stmt = $pdo->query("
        SELECT 
            location,
            COUNT(*) as report_count,
            COUNT(DISTINCT product_name) as unique_products
        FROM reports
        WHERE status != 'dismissed'
        GROUP BY location
        ORDER BY report_count DESC
        LIMIT 10
    ");
    $hotspots = $stmt->fetchAll();
    
    // Recent alerts
    $stmt = $pdo->query("
        SELECT a.*, p.name as product_name, b.name as brand_name
        FROM alerts a
        LEFT JOIN products p ON a.product_id = p.id
        LEFT JOIN brands b ON a.brand_id = b.id
        WHERE a.is_active = 1
        ORDER BY a.created_at DESC
        LIMIT 10
    ");
    $recentAlerts = $stmt->fetchAll();
    
    // Database size
    $stmt = $pdo->query("
        SELECT 
            ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as size_mb
        FROM information_schema.tables
        WHERE table_schema = 'soap_verification_system'
    ");
    $dbSize = $stmt->fetch()['size_mb'] ?? 0;
    
} catch (PDOException $e) {
    error_log("Admin Dashboard error: " . $e->getMessage());
    $stats = [];
}

// Set page title
$pageTitle = "Admin Dashboard - SoapVerify";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Administrator dashboard for SoapVerify - Manage users, products, reports, and system settings">
    <title>Admin Dashboard - SoapVerify</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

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
            --sidebar-width: 260px;
            --sidebar-collapsed: 0px;
            --header-height: 70px;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: #f0f2f5;
            color: var(--dark-color);
            overflow-x: hidden;
            width: 100%;
            min-height: 100vh;
        }
        
        /* Sidebar Styles - Enhanced Responsive */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1), width 0.3s ease;
            z-index: 1050;
            overflow-y: auto;
            overflow-x: hidden;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
        /* Hide scrollbar for cleaner look on mobile */
        .sidebar::-webkit-scrollbar {
            width: 5px;
        }
        .sidebar::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.1);
        }
        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.3);
            border-radius: 5px;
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
            white-space: nowrap;
        }
        
        .sidebar-header p {
            font-size: 0.75rem;
            opacity: 0.8;
            margin: 5px 0 0;
            white-space: nowrap;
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
            font-size: 0.95rem;
            white-space: nowrap;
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
            flex-shrink: 0;
        }
        
        .sidebar-menu .menu-item .badge {
            margin-left: auto;
            font-size: 0.7rem;
        }
        
        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            min-height: 100vh;
            width: calc(100% - var(--sidebar-width));
        }
        
        /* Top Navbar - responsive */
        .top-navbar {
            background: white;
            border-radius: 15px;
            padding: 15px 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }
        
        .navbar-left {
            flex: 1;
            min-width: 150px;
        }
        
        .page-title h2 {
            font-size: 1.5rem;
            font-weight: 600;
            margin: 0;
            word-break: break-word;
        }
        
        .page-title p {
            margin: 0;
            color: #7f8c8d;
            font-size: 0.85rem;
        }
        
        .admin-info {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-shrink: 0;
        }
        
        .admin-avatar {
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
        
        /* Stat Cards - fully responsive grid */
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            height: 100%;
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
            word-break: break-word;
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
            height: 100%;
        }
        
        .card-header-custom {
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 15px;
            margin-bottom: 20px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        
        .card-header-custom h5 {
            margin: 0;
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        /* Tables - horizontal scroll on mobile */
        .table-responsive-custom {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .table-custom {
            margin-bottom: 0;
            min-width: 500px;
        }
        
        .table-custom th {
            border-top: none;
            font-weight: 600;
            color: #7f8c8d;
            white-space: nowrap;
        }
        
        .table-custom td {
            vertical-align: middle;
            word-break: break-word;
        }
        
        .badge-status {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 500;
            white-space: nowrap;
        }
        
        .badge-pending { background: #fff3cd; color: #856404; }
        .badge-investigating { background: #cce5ff; color: #004085; }
        .badge-resolved { background: #d4edda; color: #155724; }
        .badge-verified { background: #d1ecf1; color: #0c5460; }
        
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
        
        .detail-label {
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 5px;
        }
        
        .detail-value {
            color: #555;
            margin-bottom: 15px;
            word-break: break-word;
        }
        
        /* Chart Containers - responsive */
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
        
        /* Quick Actions Grid - responsive */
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
        
        /* Menu Toggle Button */
        .menu-toggle {
            display: none;
            background: white;
            border: none;
            font-size: 1.5rem;
            color: var(--dark-color);
            cursor: pointer;
            margin-right: 15px;
            padding: 8px 12px;
            border-radius: 10px;
            transition: all 0.3s;
        }
        
        .menu-toggle:hover {
            background: #e9ecef;
        }
        
        /* Loading Animation */
        .loader {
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
        
        /* ========== FULLY RESPONSIVE BREAKPOINTS ========== */
        
        /* Tablet and smaller desktops */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
            }
            .sidebar.active {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 15px;
            }
            .menu-toggle {
                display: inline-block;
            }
            .top-navbar {
                flex-direction: row;
                flex-wrap: wrap;
            }
            .stat-value {
                font-size: 1.5rem;
            }
        }
        
        /* Mobile devices */
        @media (max-width: 768px) {
            .main-content {
                padding: 12px;
            }
            .top-navbar {
                padding: 12px 15px;
            }
            .page-title h2 {
                font-size: 1.2rem;
            }
            .page-title p {
                font-size: 0.75rem;
            }
            .admin-info strong {
                font-size: 0.9rem;
            }
            .stat-card {
                padding: 15px;
            }
            .stat-value {
                font-size: 1.3rem;
            }
            .stat-icon {
                width: 40px;
                height: 40px;
                font-size: 1.2rem;
            }
            .card-header-custom h5 {
                font-size: 1rem;
            }
            .chart-container {
                height: 250px;
            }
            .quick-action-grid {
                grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
                gap: 10px;
            }
            .quick-action-item {
                padding: 10px;
            }
            .quick-action-item i {
                font-size: 1.2rem;
            }
            .quick-action-item span {
                font-size: 0.7rem;
            }
            /* Adjust modal for mobile */
            .modal-dialog {
                margin: 10px;
            }
        }
        
        /* Small mobile devices */
        @media (max-width: 480px) {
            .main-content {
                padding: 10px;
            }
            .stat-value {
                font-size: 1.2rem;
            }
            .stat-label {
                font-size: 0.7rem;
            }
            .stat-change {
                font-size: 0.65rem;
            }
            .card-header-custom {
                flex-direction: column;
                align-items: flex-start;
            }
            .admin-info {
                gap: 8px;
            }
            .admin-avatar {
                width: 35px;
                height: 35px;
                font-size: 0.9rem;
            }
            .btn-sm {
                padding: 0.25rem 0.5rem;
                font-size: 0.7rem;
            }
            .badge-status {
                font-size: 0.6rem;
                padding: 3px 8px;
            }
            .table-custom td, .table-custom th {
                font-size: 0.75rem;
            }
            .modal-body {
                padding: 15px;
            }
        }
        
        /* Large screens optimization */
        @media (min-width: 1400px) {
            .container-fluid {
                max-width: 1400px;
                margin: 0 auto;
            }
            .stat-value {
                font-size: 2rem;
            }
        }
        
        /* Print styles - maintain readability */
        @media print {
            .sidebar, .menu-toggle, .quick-action-grid, .top-navbar .admin-info .btn {
                display: none;
            }
            .main-content {
                margin-left: 0;
                padding: 0;
            }
            .stat-card, .dashboard-card {
                break-inside: avoid;
                box-shadow: none;
                border: 1px solid #ddd;
            }
        }
        
        /* Touch-friendly buttons for mobile */
        @media (hover: none) and (pointer: coarse) {
            .menu-item, .quick-action-item, .btn {
                cursor: pointer;
                -webkit-tap-highlight-color: transparent;
            }
            .stat-card:hover {
                transform: none;
            }
        }
        
        /* Landscape orientation adjustments */
        @media (max-width: 900px) and (orientation: landscape) {
            .sidebar {
                overflow-y: auto;
            }
            .stat-card {
                margin-bottom: 15px;
            }
            .chart-container {
                height: 200px;
            }
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h3><i class="fas fa-soap"></i> SoapVerify</h3>
        <p>Admin Panel</p>
    </div>
    <div class="sidebar-menu">
        <a href="dashboard.php" class="menu-item active">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="users.php" class="menu-item">
            <i class="fas fa-users"></i> Users Management
        </a>
        <a href="products.php" class="menu-item">
            <i class="fas fa-box"></i> Products
        </a>
        <a href="brands.php" class="menu-item">
            <i class="fas fa-tag"></i> Brands
        </a>
        <a href="reports.php" class="menu-item">
            <i class="fas fa-flag"></i> Reports
            <?php if (($stats['reports']['pending'] ?? 0) > 0): ?>
                <span class="badge bg-danger ms-2"><?php echo $stats['reports']['pending']; ?></span>
            <?php endif; ?>
        </a>
        <a href="verifications.php" class="menu-item">
            <i class="fas fa-check-circle"></i> Verifications
        </a>
        <a href="messages.php" class="menu-item">
            <i class="fas fa-message"></i> User Messages
        </a>
        <a href="alerts.php" class="menu-item">
            <i class="fas fa-bell"></i> Alerts
        </a>
        <a href="settings.php" class="menu-item">
            <i class="fas fa-cog"></i> Settings
        </a>
        <a href="../logout.php" class="menu-item">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>

<!-- Main Content -->
<div class="main-content" id="mainContent">
    <!-- Top Navbar -->
    <div class="top-navbar">
        <div class="navbar-left d-flex align-items-center">
            <button class="menu-toggle btn btn-light" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>
            <div class="page-title">
                <h2>Dashboard</h2>
                <p>Welcome back, <?php echo htmlspecialchars($adminName); ?>!</p>
            </div>
        </div>
        <div class="admin-info">
            <div class="admin-avatar">
                <?php echo strtoupper(substr($adminName, 0, 1)); ?>
            </div>
            <div>
                <strong><?php echo htmlspecialchars($adminName); ?></strong>
                <br>
                <small class="text-muted">Administrator</small>
            </div>
        </div>
    </div>
    
    <!-- Quick Stats Row 1 -->
    <div class="row g-3 g-md-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon primary"><i class="fas fa-users"></i></div>
                </div>
                <div class="stat-value"><?php echo number_format($stats['users']['total_users'] ?? 0); ?></div>
                <div class="stat-label">Total Users</div>
                <div class="stat-change positive"><i class="fas fa-arrow-up"></i> <?php echo $stats['users']['new_today'] ?? 0; ?> new today</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-header"><div class="stat-icon success"><i class="fas fa-box"></i></div></div>
                <div class="stat-value"><?php echo number_format($stats['products']['total_products'] ?? 0); ?></div>
                <div class="stat-label">Total Products</div>
                <div class="stat-change positive"><i class="fas fa-arrow-up"></i> <?php echo $stats['products']['added_today'] ?? 0; ?> added today</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-header"><div class="stat-icon warning"><i class="fas fa-qrcode"></i></div></div>
                <div class="stat-value"><?php echo number_format($stats['verifications']['total_verifications'] ?? 0); ?></div>
                <div class="stat-label">Verifications</div>
                <div class="stat-change positive"><i class="fas fa-calendar"></i> <?php echo $stats['verifications']['today'] ?? 0; ?> today</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-header"><div class="stat-icon danger"><i class="fas fa-flag"></i></div></div>
                <div class="stat-value"><?php echo number_format($stats['reports']['total_reports'] ?? 0); ?></div>
                <div class="stat-label">Reports</div>
                <div class="stat-change negative"><i class="fas fa-clock"></i> <?php echo $stats['reports']['pending'] ?? 0; ?> pending</div>
            </div>
        </div>
    </div>
    
    <!-- Quick Stats Row 2 -->
    <div class="row g-3 g-md-4 mt-1">
        <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-header"><div class="stat-icon info"><i class="fas fa-store"></i></div></div><div class="stat-value"><?php echo number_format($stats['products']['total_brands'] ?? 0); ?></div><div class="stat-label">Brands</div><div class="stat-label">Registered Manufacturers</div></div></div>
        <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-header"><div class="stat-icon success"><i class="fas fa-check-circle"></i></div></div><div class="stat-value"><?php echo number_format($stats['verifications']['authentic'] ?? 0); ?></div><div class="stat-label">Genuine Products</div><div class="stat-change positive"><?php $authPercent = ($stats['verifications']['total_verifications'] ?? 1) > 0 ? round(($stats['verifications']['authentic'] / $stats['verifications']['total_verifications']) * 100) : 0; ?><i class="fas fa-chart-line"></i> <?php echo $authPercent; ?>% success rate</div></div></div>
        <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-header"><div class="stat-icon danger"><i class="fas fa-exclamation-triangle"></i></div></div><div class="stat-value"><?php echo number_format($stats['verifications']['counterfeit'] ?? 0); ?></div><div class="stat-label">Counterfeit Detected</div><div class="stat-change negative"><i class="fas fa-chart-line"></i> Needs attention</div></div></div>
        <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-header"><div class="stat-icon primary"><i class="fas fa-database"></i></div></div><div class="stat-value"><?php echo number_format($dbSize, 2); ?> MB</div><div class="stat-label">Database Size</div><div class="stat-label">System Health: Good</div></div></div>
    </div>
    
    <!-- Charts Row -->
    <div class="row g-3 g-md-4 mt-1">
        <div class="col-12 col-lg-8"><div class="dashboard-card"><div class="card-header-custom"><h5><i class="fas fa-chart-line me-2"></i> Monthly Verification Trend</h5><small class="text-muted">Last 12 months</small></div><div class="chart-container"><canvas id="monthlyTrendChart"></canvas></div></div></div>
        <div class="col-12 col-lg-4"><div class="dashboard-card"><div class="card-header-custom"><h5><i class="fas fa-chart-pie me-2"></i> Report Status</h5></div><div class="chart-container" style="height: 250px;"><canvas id="reportStatusChart"></canvas></div></div></div>
    </div>
    
    <!-- Pending Reports & Top Brands -->
    <div class="row g-3 g-md-4 mt-1">
        <div class="col-12 col-lg-7"><div class="dashboard-card"><div class="card-header-custom"><h5><i class="fas fa-flag me-2"></i> Pending Reports</h5><a href="reports.php" class="btn btn-sm btn-primary">View All</a></div><div class="table-responsive-custom"><table class="table table-custom table-hover"><thead><tr><th>Product</th><th>Location</th><th>Severity</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach (array_slice($pendingReports, 0, 8) as $report): ?><tr><td><strong><?php echo htmlspecialchars($report['product_name']); ?></strong><br><small class="text-muted">By: <?php echo htmlspecialchars($report['username']); ?></small></td><td><?php echo htmlspecialchars($report['location']); ?></td><td><span class="badge bg-<?php echo $report['severity'] === 'critical' ? 'danger' : ($report['severity'] === 'high' ? 'warning' : ($report['severity'] === 'medium' ? 'info' : 'secondary')); ?>"><?php echo ucfirst($report['severity']); ?></span></td><td><span class="badge-status badge-<?php echo $report['status']; ?>"><?php echo ucfirst($report['status']); ?></span></td><td><button class="btn btn-sm btn-outline-primary" onclick="viewReportDetails(<?php echo htmlspecialchars(json_encode($report)); ?>)"><i class="fas fa-eye"></i> View</button></td></tr><?php endforeach; ?></tbody></table></div></div></div>
        <div class="col-12 col-lg-5"><div class="dashboard-card"><div class="card-header-custom"><h5><i class="fas fa-chart-bar me-2"></i> Top Brands</h5><a href="brands.php" class="btn btn-sm btn-link">Manage</a></div><?php foreach (array_slice($topBrands, 0, 5) as $index => $brand): ?><div class="d-flex justify-content-between align-items-center mb-3"><div><strong><?php echo htmlspecialchars($brand['name']); ?></strong><br><small class="text-muted"><?php echo $brand['product_count']; ?> products</small></div><div class="text-end"><span class="badge bg-primary rounded-pill"><?php echo $brand['verification_count']; ?> verifications</span><br><small class="text-muted"><?php echo $brand['unique_verifiers']; ?> users</small></div></div><?php if ($index < 4): ?><hr class="my-2"><?php endif; ?><?php endforeach; ?></div><div class="dashboard-card mt-3"><div class="card-header-custom"><h5><i class="fas fa-heartbeat me-2"></i> System Health</h5></div><div class="row text-center"><div class="col-6 mb-3"><div class="h4 mb-0"><?php echo $healthMetrics['active_last_week'] ?? 0; ?></div><small class="text-muted">Active Users (7d)</small></div><div class="col-6 mb-3"><div class="h4 mb-0"><?php echo $healthMetrics['verifications_last_24h'] ?? 0; ?></div><small class="text-muted">Verifications (24h)</small></div><div class="col-6"><div class="h4 mb-0"><?php echo $healthMetrics['reports_last_24h'] ?? 0; ?></div><small class="text-muted">Reports (24h)</small></div><div class="col-6"><div class="h4 mb-0"><?php echo $healthMetrics['new_users_today'] ?? 0; ?></div><small class="text-muted">New Users Today</small></div></div></div></div>
    </div>
    
    <!-- Recent Verifications & Counterfeit Hotspots -->
    <div class="row g-3 g-md-4 mt-1">
        <div class="col-12 col-lg-7"><div class="dashboard-card"><div class="card-header-custom"><h5><i class="fas fa-clock me-2"></i> Recent Verifications</h5><a href="verifications.php" class="btn btn-sm btn-link">View All</a></div><div class="table-responsive-custom"><table class="table table-custom table-hover"><thead><tr><th>User</th><th>Product/Code</th><th>Result</th><th>Date</th></tr></thead><tbody><?php foreach (array_slice($recentVerifications, 0, 8) as $verification): ?><tr><td><?php echo htmlspecialchars($verification['username'] ?? 'Anonymous'); ?></td><td><?php if ($verification['is_authentic']): ?><?php echo htmlspecialchars($verification['product_name'] ?? 'Unknown'); ?><?php if ($verification['brand_name']): ?><br><small class="text-muted"><?php echo htmlspecialchars($verification['brand_name']); ?></small><?php endif; ?><?php else: ?><code><?php echo htmlspecialchars($verification['verification_code']); ?></code><?php endif; ?></td><td><?php if ($verification['is_authentic']): ?><span class="badge bg-success">✓ Genuine</span><?php else: ?><span class="badge bg-danger">✗ Counterfeit</span><?php endif; ?></td><td><?php echo date('M d, H:i', strtotime($verification['created_at'])); ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
        <div class="col-12 col-lg-5"><div class="dashboard-card"><div class="card-header-custom"><h5><i class="fas fa-map-marker-alt me-2"></i> Counterfeit Hotspots</h5></div><?php foreach ($hotspots as $hotspot): ?><div class="d-flex justify-content-between align-items-center mb-3"><div><i class="fas fa-map-pin text-danger me-2"></i><strong><?php echo htmlspecialchars($hotspot['location']); ?></strong></div><div><span class="badge bg-warning"><?php echo $hotspot['report_count']; ?> reports</span></div></div><div class="progress mb-3" style="height: 5px;"><div class="progress-bar bg-danger" style="width: <?php echo min(100, ($hotspot['report_count'] / ($hotspots[0]['report_count'] ?? 1)) * 100); ?>%"></div></div><?php endforeach; ?></div><div class="dashboard-card mt-3"><div class="card-header-custom"><h5><i class="fas fa-bell me-2"></i> Recent Alerts</h5><a href="alerts.php" class="btn btn-sm btn-link">Manage</a></div><?php foreach (array_slice($recentAlerts, 0, 4) as $alert): ?><div class="alert alert-<?php echo $alert['severity'] === 'critical' ? 'danger' : ($alert['severity'] === 'high' ? 'warning' : 'info'); ?> alert-dismissible fade show mb-2 p-2 small"><i class="fas fa-exclamation-circle"></i> <strong><?php echo htmlspecialchars($alert['title']); ?></strong><br><small><?php echo htmlspecialchars(substr($alert['description'], 0, 100)); ?>...</small></div><?php endforeach; ?></div></div>
    </div>
    
    <!-- Quick Actions -->
    <div class="dashboard-card mt-2"><div class="card-header-custom"><h5><i class="fas fa-bolt me-2"></i> Quick Actions</h5></div><div class="quick-action-grid"><a href="products.php" class="quick-action-item"><i class="fas fa-plus-circle"></i><span>Add Product</span></a><a href="brands.php" class="quick-action-item"><i class="fas fa-tag"></i><span>Add Brand</span></a><a href="add-user.php" class="quick-action-item"><i class="fas fa-user-plus"></i><span>Add User</span></a><a href="reports.php" class="quick-action-item"><i class="fas fa-check-double"></i><span>Review Reports</span></a><a href="reports.php" class="quick-action-item"><i class="fas fa-file-alt"></i><span>Generate Report</span></a><a href="settings.php" class="quick-action-item"><i class="fas fa-cog"></i><span>System Settings</span></a></div></div>
</div>

<!-- Report Details Modal -->
<div class="modal fade" id="reportDetailsModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header"><h5 class="modal-title"><i class="fas fa-file-alt me-2"></i>Report Details</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row"><div class="col-md-6"><div class="detail-label">Report ID</div><div class="detail-value" id="detail_id"></div></div><div class="col-md-6"><div class="detail-label">Status</div><div class="detail-value" id="detail_status"></div></div></div><div class="row"><div class="col-md-6"><div class="detail-label">Product Name</div><div class="detail-value" id="detail_product"></div></div><div class="col-md-6"><div class="detail-label">Brand Name</div><div class="detail-value" id="detail_brand"></div></div></div><div class="row"><div class="col-md-6"><div class="detail-label">Barcode/Code</div><div class="detail-value" id="detail_barcode"></div></div><div class="col-md-6"><div class="detail-label">Severity</div><div class="detail-value" id="detail_severity"></div></div></div><div class="row"><div class="col-md-6"><div class="detail-label">Location</div><div class="detail-value" id="detail_location"></div></div><div class="col-md-6"><div class="detail-label">Purchase Date</div><div class="detail-value" id="detail_purchase_date"></div></div></div><div class="row"><div class="col-md-6"><div class="detail-label">Reported By</div><div class="detail-value" id="detail_reported_by"></div></div><div class="col-md-6"><div class="detail-label">Email</div><div class="detail-value" id="detail_email"></div></div></div><div class="row"><div class="col-12"><div class="detail-label">Description</div><div class="detail-value" id="detail_description"></div></div></div><div class="row"><div class="col-12"><div class="detail-label">Admin Notes</div><div class="detail-value" id="detail_admin_notes"></div></div></div><div class="row"><div class="col-md-6"><div class="detail-label">Reported Date</div><div class="detail-value" id="detail_created_at"></div></div><div class="col-md-6"><div class="detail-label">Last Updated</div><div class="detail-value" id="detail_updated_at"></div></div></div></div><div class="modal-footer"><a href="reports.php" class="btn btn-primary"><i class="fas fa-flag me-2"></i>Go to Reports Management</a><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button></div></div></div></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    if(menuToggle) menuToggle.addEventListener('click', () => sidebar.classList.toggle('active'));
    document.addEventListener('click', function(e) { if(window.innerWidth <= 992 && sidebar.classList.contains('active') && !sidebar.contains(e.target) && e.target !== menuToggle && !menuToggle.contains(e.target)) sidebar.classList.remove('active'); });
    function viewReportDetails(report) {
        document.getElementById('detail_id').innerHTML = '<span class="badge bg-secondary">#' + report.id + '</span>';
        let statusBadge = ''; if (report.status === 'pending') statusBadge = '<span class="badge bg-warning">Pending</span>'; else if (report.status === 'investigating') statusBadge = '<span class="badge bg-info">Investigating</span>'; else if (report.status === 'verified_counterfeit') statusBadge = '<span class="badge bg-danger">Verified Counterfeit</span>'; else if (report.status === 'resolved') statusBadge = '<span class="badge bg-success">Resolved</span>'; else statusBadge = '<span class="badge bg-secondary">Dismissed</span>';
        document.getElementById('detail_status').innerHTML = statusBadge;
        let severityBadge = ''; if (report.severity === 'critical') severityBadge = '<span class="badge bg-danger">Critical</span>'; else if (report.severity === 'high') severityBadge = '<span class="badge bg-warning">High</span>'; else if (report.severity === 'medium') severityBadge = '<span class="badge bg-info">Medium</span>'; else severityBadge = '<span class="badge bg-secondary">Low</span>';
        document.getElementById('detail_severity').innerHTML = severityBadge;
        document.getElementById('detail_product').innerHTML = report.product_name || 'N/A'; document.getElementById('detail_brand').innerHTML = report.brand_name || 'N/A'; document.getElementById('detail_barcode').innerHTML = report.barcode_or_code || 'N/A'; document.getElementById('detail_location').innerHTML = report.location || 'N/A'; document.getElementById('detail_purchase_date').innerHTML = report.purchase_date || 'Not specified'; document.getElementById('detail_reported_by').innerHTML = report.username || 'Anonymous'; document.getElementById('detail_email').innerHTML = report.email || 'N/A'; document.getElementById('detail_description').innerHTML = report.description || 'N/A'; document.getElementById('detail_admin_notes').innerHTML = report.admin_notes || 'No notes added yet'; document.getElementById('detail_created_at').innerHTML = report.created_at ? new Date(report.created_at).toLocaleString() : 'N/A'; document.getElementById('detail_updated_at').innerHTML = report.updated_at ? new Date(report.updated_at).toLocaleString() : 'N/A';
        new bootstrap.Modal(document.getElementById('reportDetailsModal')).show();
    }
    const monthlyCtx = document.getElementById('monthlyTrendChart').getContext('2d');
    const monthlyData = <?php echo json_encode($monthlyTrend); ?>;
    const months = monthlyData.map(item => { const [year, month] = item.month.split('-'); return new Date(year, month - 1).toLocaleString('default', { month: 'short', year: 'numeric' }); });
    const authenticData = monthlyData.map(item => item.authentic); const counterfeitData = monthlyData.map(item => item.counterfeit);
    new Chart(monthlyCtx, { type: 'line', data: { labels: months, datasets: [{ label: 'Genuine Products', data: authenticData, borderColor: '#2ecc71', backgroundColor: 'rgba(46, 204, 113, 0.1)', borderWidth: 2, fill: true, tension: 0.4 }, { label: 'Counterfeit Detected', data: counterfeitData, borderColor: '#e74c3c', backgroundColor: 'rgba(231, 76, 60, 0.1)', borderWidth: 2, fill: true, tension: 0.4 }] }, options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, title: { display: true, text: 'Number of Verifications' } } } } });
    const reportCtx = document.getElementById('reportStatusChart').getContext('2d');
    new Chart(reportCtx, { type: 'doughnut', data: { labels: ['Pending', 'Investigating', 'Verified Counterfeit', 'Resolved', 'Dismissed'], datasets: [{ data: [<?php echo $stats['reports']['pending'] ?? 0; ?>, <?php echo $stats['reports']['investigating'] ?? 0; ?>, <?php echo $stats['reports']['verified'] ?? 0; ?>, <?php echo $stats['reports']['resolved'] ?? 0; ?>, <?php echo $stats['reports']['dismissed'] ?? 0; ?>], backgroundColor: ['#f39c12', '#3498db', '#e74c3c', '#2ecc71', '#95a5a6'], borderWidth: 0 }] }, options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'bottom', labels: { font: { size: 10 } } } } } });
    let refreshInterval = setInterval(() => location.reload(), 60000);
    document.addEventListener('click', () => { clearInterval(refreshInterval); refreshInterval = setInterval(() => location.reload(), 60000); });
    window.addEventListener('resize', function() { if(window.innerWidth > 992) sidebar.classList.remove('active'); });
</script>
</body>
</html>
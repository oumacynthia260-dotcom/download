<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login_register.php');
    exit();
}
require_once '../config/database.php';

$adminName = $_SESSION['user_name'];

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $reportId = (int)$_POST['report_id'];
    $status = $_POST['status'];
    $adminNotes = trim($_POST['admin_notes']);
    
    $stmt = $pdo->prepare("UPDATE reports SET status = ?, admin_notes = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$status, $adminNotes, $reportId]);
    
    header('Location: reports.php?updated=1');
    exit();
}

// Handle Generate Report
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_report'])) {
    $report_type = $_POST['report_type'];
    $date_from = $_POST['date_from'];
    $date_to = $_POST['date_to'];
    $format = $_POST['format'];
    
    // Build query based on report type
    $query = "";
    $title = "";
    
    if ($report_type == 'reports_summary') {
        $query = "SELECT r.*, u.username, u.email FROM reports r LEFT JOIN users u ON r.user_id = u.id";
        if ($date_from && $date_to) {
            $query .= " WHERE DATE(r.created_at) BETWEEN '$date_from' AND '$date_to'";
        }
        $query .= " ORDER BY r.created_at DESC";
        $title = "Reports Summary Report";
    } elseif ($report_type == 'verifications_summary') {
        $query = "SELECT v.*, u.username, p.name as product_name FROM verifications v LEFT JOIN users u ON v.user_id = u.id LEFT JOIN products p ON v.product_id = p.id";
        if ($date_from && $date_to) {
            $query .= " WHERE DATE(v.created_at) BETWEEN '$date_from' AND '$date_to'";
        }
        $query .= " ORDER BY v.created_at DESC LIMIT 1000";
        $title = "Verifications Summary Report";
    } elseif ($report_type == 'users_summary') {
        $query = "SELECT u.*, r.name as role_name FROM users u LEFT JOIN roles r ON u.role_id = r.id";
        if ($date_from && $date_to) {
            $query .= " WHERE DATE(u.created_at) BETWEEN '$date_from' AND '$date_to'";
        }
        $query .= " ORDER BY u.created_at DESC";
        $title = "Users Summary Report";
    } elseif ($report_type == 'products_summary') {
        $query = "SELECT p.*, b.name as brand_name FROM products p LEFT JOIN brands b ON p.brand_id = b.id WHERE p.deleted_at IS NULL";
        if ($date_from && $date_to) {
            $query .= " AND DATE(p.created_at) BETWEEN '$date_from' AND '$date_to'";
        }
        $query .= " ORDER BY p.created_at DESC";
        $title = "Products Summary Report";
    } elseif ($report_type == 'counterfeit_hotspots') {
        $query = "SELECT location, COUNT(*) as report_count, COUNT(DISTINCT product_name) as unique_products, MAX(severity) as max_severity FROM reports WHERE status != 'dismissed'";
        if ($date_from && $date_to) {
            $query .= " AND DATE(created_at) BETWEEN '$date_from' AND '$date_to'";
        }
        $query .= " GROUP BY location ORDER BY report_count DESC LIMIT 50";
        $title = "Counterfeit Hotspots Report";
    } elseif ($report_type == 'brand_performance') {
        $query = "SELECT b.name, COUNT(p.id) as product_count, COUNT(v.id) as verification_count FROM brands b LEFT JOIN products p ON b.id = p.brand_id LEFT JOIN verifications v ON p.id = v.product_id WHERE b.is_active = 1 GROUP BY b.id ORDER BY verification_count DESC";
        $title = "Brand Performance Report";
    }
    
    $stmt = $pdo->query($query);
    $report_data = $stmt->fetchAll();
    
    // Generate report based on format
    if ($format == 'html') {
        // Display HTML report
        echo generateHTMLReport($report_data, $title, $report_type, $date_from, $date_to);
        exit();
    } elseif ($format == 'csv') {
        // Generate CSV download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . str_replace(' ', '_', $title) . '_' . date('Y-m-d') . '.csv"');
        $output = fopen('php://output', 'w');
        
        // Add headers
        if (!empty($report_data)) {
            fputcsv($output, array_keys($report_data[0]));
            // Add data
            foreach ($report_data as $row) {
                fputcsv($output, $row);
            }
        }
        fclose($output);
        exit();
    } elseif ($format == 'excel') {
        // Generate Excel download (using CSV format but with .xls extension)
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="' . str_replace(' ', '_', $title) . '_' . date('Y-m-d') . '.xls"');
        echo '<table border="1">';
        if (!empty($report_data)) {
            echo '<tr>';
            foreach (array_keys($report_data[0]) as $header) {
                echo '<th>' . htmlspecialchars($header) . '</th>';
            }
            echo '</tr>';
            foreach ($report_data as $row) {
                echo '<tr>';
                foreach ($row as $cell) {
                    echo '<td>' . htmlspecialchars($cell) . '</td>';
                }
                echo '</tr>';
            }
        }
        echo '</table>';
        exit();
    }
}

function generateHTMLReport($data, $title, $report_type, $date_from, $date_to) {
    $html = '<!DOCTYPE html>
    <html>
    <head>
        <title>' . $title . '</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .report-header { text-align: center; margin-bottom: 30px; }
            .report-title { font-size: 24px; font-weight: bold; color: #2c7da0; }
            .report-date { color: #666; margin-top: 10px; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th { background: #2c7da0; color: white; padding: 10px; text-align: left; }
            td { padding: 8px; border-bottom: 1px solid #ddd; }
            tr:hover { background: #f5f5f5; }
            .summary-box { background: #f0f2f5; padding: 15px; border-radius: 10px; margin-bottom: 20px; }
            .btn-print { background: #2c7da0; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin-bottom: 20px; }
            .btn-print:hover { background: #1f5e7a; }
        </style>
    </head>
    <body>
        <button class="btn-print" onclick="window.print()"><i class="fas fa-print"></i> Print Report</button>
        <div class="report-header">
            <div class="report-title">' . $title . '</div>
            <div class="report-date">Generated on: ' . date('F d, Y H:i:s') . '</div>';
            if ($date_from && $date_to) {
                $html .= '<div class="report-date">Period: ' . date('F d, Y', strtotime($date_from)) . ' to ' . date('F d, Y', strtotime($date_to)) . '</div>';
            }
        $html .= '</div>';
    
    // Add summary statistics
    if ($report_type == 'reports_summary') {
        $total = count($data);
        $pending = count(array_filter($data, function($item) { return $item['status'] == 'pending'; }));
        $resolved = count(array_filter($data, function($item) { return $item['status'] == 'resolved'; }));
        $critical = count(array_filter($data, function($item) { return $item['severity'] == 'critical'; }));
        
        $html .= '<div class="summary-box">
            <h3>Summary Statistics</h3>
            <p><strong>Total Reports:</strong> ' . $total . '</p>
            <p><strong>Pending Reports:</strong> ' . $pending . '</p>
            <p><strong>Resolved Reports:</strong> ' . $resolved . '</p>
            <p><strong>Critical Severity:</strong> ' . $critical . '</p>
        </div>';
    }
    
    $html .= '<table>
        <thead><tr>';
    
    if (!empty($data)) {
        foreach (array_keys($data[0]) as $header) {
            $html .= '<th>' . htmlspecialchars(ucfirst(str_replace('_', ' ', $header))) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($data as $row) {
            $html .= '<tr>';
            foreach ($row as $cell) {
                $html .= '<td>' . htmlspecialchars($cell) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody>';
    } else {
        $html .= '<tr><td colspan="100" style="text-align: center;">No data available for the selected period</td></tr>';
    }
    
    $html .= '</table>
        <div style="text-align: center; margin-top: 30px; color: #666;">
            <p>Generated by SoapVerify Admin Panel</p>
        </div>
    </body>
    </html>';
    
    return $html;
}

$stmt = $pdo->query("SELECT r.*, u.username, u.email FROM reports r LEFT JOIN users u ON r.user_id = u.id ORDER BY FIELD(r.status, 'pending', 'investigating', 'verified_counterfeit', 'resolved', 'dismissed'), r.created_at DESC");
$reports = $stmt->fetchAll();

$stmt = $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'pending'");
$pendingReports = $stmt->fetchColumn();

// Get statistics for report generation
$stmt = $pdo->query("SELECT COUNT(*) as total_reports FROM reports");
$totalReports = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) as total_verifications FROM verifications");
$totalVerifications = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) as total_users FROM users");
$totalUsers = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) as total_products FROM products WHERE deleted_at IS NULL");
$totalProducts = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Admin reports management for SoapVerify - Review and manage user reports">
    <title>Reports - Admin | SoapVerify</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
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
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: #f0f2f5;
            color: var(--dark-color);
            overflow-x: hidden;
            width: 100%;
            min-height: 100vh;
        }
        
        /* Sidebar Styles - Fully Responsive */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1050;
            overflow-y: auto;
            overflow-x: hidden;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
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
        
        .sidebar-menu .menu-item:hover,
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
        
        /* Top Navbar */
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
        
        /* Card Styles */
        .card {
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: none;
            margin-bottom: 20px;
        }
        
        .card-body {
            padding: 20px;
        }
        
        /* Buttons */
        .btn-primary {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border: none;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(44,125,160,0.3);
        }
        
        /* Modal Styles */
        .modal-content {
            border-radius: 15px;
            overflow: hidden;
        }
        
        .modal-header {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            border-radius: 0;
            padding: 15px 20px;
        }
        
        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }
        
        .modal-body {
            padding: 20px;
            max-height: 70vh;
            overflow-y: auto;
        }
        
        /* Table Responsive */
        .table-responsive-custom {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .table {
            min-width: 650px;
            margin-bottom: 0;
        }
        
        .table th {
            font-weight: 600;
            color: #7f8c8d;
            border-top: none;
            white-space: nowrap;
        }
        
        .table td {
            vertical-align: middle;
            word-break: break-word;
        }
        
        /* Form Elements */
        .form-label {
            font-weight: 500;
            font-size: 0.85rem;
            margin-bottom: 5px;
            color: var(--dark-color);
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            border: 1px solid #e0e0e0;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(44,125,160,0.25);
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
        
        /* Badge Styles */
        .badge {
            padding: 5px 10px;
            font-weight: 500;
            border-radius: 20px;
        }
        
        /* Stats Cards Row */
        .stats-row {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            flex: 1;
            min-width: 200px;
            border-radius: 15px;
            overflow: hidden;
        }
        
        /* Generate Report Form - Responsive */
        .report-form-row {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: flex-end;
        }
        
        .report-form-group {
            flex: 1;
            min-width: 150px;
        }
        
        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
        }
        
        .empty-state i {
            font-size: 3rem;
            color: #cbd5e0;
            margin-bottom: 15px;
        }
        
        /* ========== FULLY RESPONSIVE BREAKPOINTS ========== */
        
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
        }
        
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
            .card-body {
                padding: 15px;
            }
            .modal-body {
                padding: 15px;
            }
            .table {
                font-size: 0.85rem;
            }
            .btn-sm {
                padding: 0.25rem 0.5rem;
                font-size: 0.7rem;
            }
            .stats-row {
                gap: 12px;
            }
            .stat-card {
                min-width: calc(50% - 12px);
            }
            .report-form-group {
                min-width: 100%;
            }
            .modal-dialog {
                margin: 10px;
            }
            .modal-lg {
                max-width: calc(100% - 20px);
                margin: 10px auto;
            }
        }
        
        @media (max-width: 480px) {
            .main-content {
                padding: 10px;
            }
            .top-navbar {
                flex-direction: column;
                align-items: flex-start;
            }
            .admin-info {
                width: 100%;
                justify-content: flex-end;
            }
            .navbar-left {
                width: 100%;
            }
            .page-title h2 {
                font-size: 1.1rem;
            }
            .stat-card {
                min-width: 100%;
            }
            .table td, .table th {
                font-size: 0.7rem;
                padding: 0.5rem;
            }
            .form-label {
                font-size: 0.75rem;
            }
            .modal-header h5 {
                font-size: 1rem;
            }
            .badge {
                font-size: 0.65rem;
                padding: 3px 8px;
            }
        }
        
        @media (min-width: 1400px) {
            .container-fluid {
                max-width: 1400px;
                margin: 0 auto;
            }
        }
        
        @media print {
            .sidebar, .menu-toggle, .top-navbar .admin-info .btn, .btn-primary, .stats-row {
                display: none;
            }
            .main-content {
                margin-left: 0;
                padding: 0;
            }
            .card {
                break-inside: avoid;
                box-shadow: none;
                border: 1px solid #ddd;
            }
        }
        
        @media (hover: none) and (pointer: coarse) {
            .menu-item, .btn, .page-link {
                cursor: pointer;
                -webkit-tap-highlight-color: transparent;
            }
        }
        
        @media (max-width: 900px) and (orientation: landscape) {
            .sidebar {
                overflow-y: auto;
            }
            .modal-body {
                max-height: 60vh;
            }
        }
        
        /* Readonly fields styling */
        input:read-only, textarea:read-only {
            background-color: #f8f9fa;
        }
        
        /* Scrollable table container */
        .table-wrapper {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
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
        <a href="dashboard.php" class="menu-item"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="users.php" class="menu-item"><i class="fas fa-users"></i> Users Management</a>
        <a href="add-user.php" class="menu-item"><i class="fas fa-user-plus"></i> Add New User</a>
        <a href="products.php" class="menu-item"><i class="fas fa-box"></i> Products</a>
        <a href="brands.php" class="menu-item"><i class="fas fa-tag"></i> Brands</a>
        <a href="reports.php" class="menu-item active">
            <i class="fas fa-flag"></i> Reports 
            <?php if($pendingReports > 0): ?>
                <span class="badge bg-danger ms-2"><?php echo $pendingReports; ?></span>
            <?php endif; ?>
        </a>
        <a href="verifications.php" class="menu-item"><i class="fas fa-check-circle"></i> Verifications</a>
        <a href="alerts.php" class="menu-item"><i class="fas fa-bell"></i> Alerts</a>
        <a href="settings.php" class="menu-item"><i class="fas fa-cog"></i> Settings</a>
        <hr style="margin: 15px 20px; border-color: rgba(255,255,255,0.1);">
        <a href="../logout.php" class="menu-item"><i class="fas fa-sign-out-alt"></i> Logout</a>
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
                <h2>Counterfeit Reports</h2>
                <p>Review and manage user reports</p>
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
    
    <!-- Generate Report Card -->
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="mb-3"><i class="fas fa-chart-line me-2"></i> Generate Reports</h5>
            <form method="POST" action="">
                <div class="report-form-row">
                    <div class="report-form-group">
                        <label class="form-label">Report Type</label>
                        <select name="report_type" class="form-select" required>
                            <option value="reports_summary">Reports Summary</option>
                            <option value="verifications_summary">Verifications Summary</option>
                            <option value="users_summary">Users Summary</option>
                            <option value="products_summary">Products Summary</option>
                            <option value="counterfeit_hotspots">Counterfeit Hotspots</option>
                            <option value="brand_performance">Brand Performance</option>
                        </select>
                    </div>
                    <div class="report-form-group">
                        <label class="form-label">From Date</label>
                        <input type="date" name="date_from" class="form-control">
                    </div>
                    <div class="report-form-group">
                        <label class="form-label">To Date</label>
                        <input type="date" name="date_to" class="form-control">
                    </div>
                    <div class="report-form-group">
                        <label class="form-label">Format</label>
                        <select name="format" class="form-select" required>
                            <option value="html">HTML (View Online)</option>
                            <option value="csv">CSV (Download)</option>
                            <option value="excel">Excel (Download)</option>
                        </select>
                    </div>
                    <div class="report-form-group">
                        <button type="submit" name="generate_report" class="btn btn-primary w-100">
                            <i class="fas fa-download me-2"></i> Generate Report
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Quick Stats -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="card bg-primary text-white h-100">
                <div class="card-body">
                    <h6 class="card-subtitle mb-2 text-white-50">Total Reports</h6>
                    <h3 class="card-title mb-0"><?php echo number_format($totalReports); ?></h3>
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="card bg-success text-white h-100">
                <div class="card-body">
                    <h6 class="card-subtitle mb-2 text-white-50">Total Verifications</h6>
                    <h3 class="card-title mb-0"><?php echo number_format($totalVerifications); ?></h3>
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="card bg-info text-white h-100">
                <div class="card-body">
                    <h6 class="card-subtitle mb-2 text-white-50">Total Users</h6>
                    <h3 class="card-title mb-0"><?php echo number_format($totalUsers); ?></h3>
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="card bg-warning text-white h-100">
                <div class="card-body">
                    <h6 class="card-subtitle mb-2 text-white-50">Total Products</h6>
                    <h3 class="card-title mb-0"><?php echo number_format($totalProducts); ?></h3>
                </div>
            </div>
        </div>
    </div>
    
    <!-- All Reports Table -->
    <div class="card">
        <div class="card-body">
            <h5 class="mb-3"><i class="fas fa-flag me-2"></i> All Reports</h5>
            <div class="table-wrapper">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Product</th>
                            <th>Location</th>
                            <th>Severity</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($reports) > 0): ?>
                            <?php foreach($reports as $report): ?>
                            <tr>
                                <td><?php echo $report['id']; ?></td>
                                <td><?php echo htmlspecialchars($report['username'] ?? 'Anonymous'); ?></td>
                                <td><strong><?php echo htmlspecialchars($report['product_name'] ?? 'Unknown'); ?></strong></td>
                                <td><?php echo htmlspecialchars($report['location'] ?? 'N/A'); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $report['severity'] === 'critical' ? 'danger' : 
                                            ($report['severity'] === 'high' ? 'warning' : 
                                            ($report['severity'] === 'medium' ? 'info' : 'secondary')); 
                                    ?>">
                                        <?php echo ucfirst($report['severity'] ?? 'Low'); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $report['status'] === 'pending' ? 'warning' : 
                                            ($report['status'] === 'investigating' ? 'info' : 
                                            ($report['status'] === 'verified_counterfeit' ? 'danger' : 
                                            ($report['status'] === 'resolved' ? 'success' : 'secondary'))); 
                                    ?>">
                                        <?php echo ucfirst($report['status'] ?? 'Pending'); ?>
                                    </span>
                                </td>
                                <td class="text-nowrap"><?php echo date('M d, Y', strtotime($report['created_at'])); ?></td>
                                <td class="text-nowrap">
                                    <button onclick='viewReport(<?php echo json_encode($report); ?>);' class="btn btn-sm btn-primary">
                                        <i class="fas fa-eye"></i> Review
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <div class="empty-state">
                                        <i class="fas fa-flag-checkered"></i>
                                        <p class="mb-0 text-muted">No reports found.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Review Report Modal -->
<div class="modal fade" id="reportModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-flag me-2"></i> Review Report</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="report_id" id="report_id">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Product Name</label>
                            <input type="text" id="product_name" class="form-control" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Location</label>
                            <input type="text" id="location" class="form-control" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Reported By</label>
                            <input type="text" id="username" class="form-control" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Severity</label>
                            <input type="text" id="severity" class="form-control" readonly>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea id="description" class="form-control" rows="4" readonly></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status" id="status" class="form-select">
                                <option value="pending">Pending</option>
                                <option value="investigating">Investigating</option>
                                <option value="verified_counterfeit">Verified Counterfeit</option>
                                <option value="resolved">Resolved</option>
                                <option value="dismissed">Dismissed</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Report Date</label>
                            <input type="text" id="created_at" class="form-control" readonly>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Admin Notes</label>
                            <textarea name="admin_notes" id="admin_notes" class="form-control" rows="3" placeholder="Add your notes here..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Menu toggle for mobile/responsive
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    
    if(menuToggle) {
        menuToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            sidebar.classList.toggle('active');
        });
    }
    
    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(event) {
        if(window.innerWidth <= 992 && sidebar.classList.contains('active')) {
            if(!sidebar.contains(event.target) && event.target !== menuToggle && !menuToggle.contains(event.target)) {
                sidebar.classList.remove('active');
            }
        }
    });
    
    // Handle window resize - remove active class when resizing to desktop
    window.addEventListener('resize', function() {
        if(window.innerWidth > 992) {
            sidebar.classList.remove('active');
        }
    });
    
    // View report function - updated to handle full report data
    function viewReport(report) {
        document.getElementById('report_id').value = report.id;
        document.getElementById('product_name').value = report.product_name || 'N/A';
        document.getElementById('location').value = report.location || 'N/A';
        document.getElementById('username').value = report.username || 'Anonymous';
        
        // Format severity display
        let severityText = (report.severity || 'Low').charAt(0).toUpperCase() + (report.severity || 'low').slice(1);
        document.getElementById('severity').value = severityText;
        
        document.getElementById('description').value = report.description || 'No description provided';
        document.getElementById('status').value = report.status || 'pending';
        document.getElementById('admin_notes').value = report.admin_notes || '';
        
        // Format date
        if(report.created_at) {
            let date = new Date(report.created_at);
            document.getElementById('created_at').value = date.toLocaleString();
        } else {
            document.getElementById('created_at').value = 'N/A';
        }
        
        new bootstrap.Modal(document.getElementById('reportModal')).show();
    }
    
    // Auto-close modal on success message
    <?php if(isset($_GET['updated']) && $_GET['updated'] == 1): ?>
        setTimeout(function() {
            const modal = document.querySelector('.modal.show');
            if(modal) {
                const bsModal = bootstrap.Modal.getInstance(modal);
                if(bsModal) bsModal.hide();
            }
        }, 2000);
    <?php endif; ?>
</script>
</body>
</html>
<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login_register.php');
    exit();
}
require_once '../config/database.php';

$adminName = $_SESSION['user_name'];

// Handle adding new alert
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_alert'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $alert_type = $_POST['alert_type'];
    $severity = $_POST['severity'];
    $expires_at = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;
    
    $stmt = $pdo->prepare("INSERT INTO alerts (title, description, alert_type, severity, expires_at, is_active, created_at) VALUES (?, ?, ?, ?, ?, 1, NOW())");
    $stmt->execute([$title, $description, $alert_type, $severity, $expires_at]);
    header('Location: alerts.php?added=1');
    exit();
}

// Handle dismissing alert
if (isset($_GET['dismiss'])) {
    $id = (int)$_GET['dismiss'];
    $stmt = $pdo->prepare("UPDATE alerts SET is_active = 0 WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: alerts.php');
    exit();
}

$stmt = $pdo->query("SELECT * FROM alerts WHERE is_active = 1 ORDER BY FIELD(severity, 'critical', 'high', 'medium', 'low'), created_at DESC");
$activeAlerts = $stmt->fetchAll();

$stmt = $pdo->query("SELECT * FROM alerts WHERE is_active = 0 ORDER BY created_at DESC LIMIT 20");
$inactiveAlerts = $stmt->fetchAll();

$stmt = $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'pending'");
$pendingReports = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Admin alerts management for SoapVerify - Create and manage system-wide alerts">
    <title>Alerts - Admin | SoapVerify</title>
    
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
        
        hr {
            margin: 15px 20px;
            border-color: rgba(255,255,255,0.1);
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
        
        .card-header {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 15px 20px;
            border: none;
        }
        
        .card-header.bg-primary {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end)) !important;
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
        
        /* Alert Styles */
        .alert {
            border-radius: 12px;
            border: none;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            border-left: 4px solid var(--danger-color);
            color: #991b1b;
        }
        
        .alert-warning {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            border-left: 4px solid var(--warning-color);
            color: #92400e;
        }
        
        .alert-info {
            background: linear-gradient(135deg, #dbeafe, #bfdbfe);
            border-left: 4px solid var(--info-color);
            color: #1e40af;
        }
        
        .alert-secondary {
            background: #f3f4f6;
            border-left: 4px solid #9ca3af;
            color: #374151;
        }
        
        /* Two column layout responsive */
        .two-column-layout {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .left-column {
            flex: 1;
            min-width: 280px;
        }
        
        .right-column {
            flex: 2;
            min-width: 280px;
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
        
        /* Alert item spacing */
        .alert-item {
            margin-bottom: 12px;
            transition: all 0.3s ease;
        }
        
        .alert-item:hover {
            transform: translateX(5px);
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
            .card-header h5 {
                font-size: 1rem;
            }
            .form-label {
                font-size: 0.75rem;
            }
            .left-column, .right-column {
                min-width: 100%;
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
            .page-title p {
                font-size: 0.7rem;
            }
            .btn-primary {
                font-size: 0.85rem;
                padding: 8px 12px;
            }
            .alert {
                font-size: 0.8rem;
            }
            .alert strong {
                font-size: 0.85rem;
            }
            .btn-sm {
                padding: 0.2rem 0.4rem;
                font-size: 0.65rem;
            }
        }
        
        @media (min-width: 1400px) {
            .container-fluid {
                max-width: 1400px;
                margin: 0 auto;
            }
        }
        
        @media print {
            .sidebar, .menu-toggle, .top-navbar .admin-info, .btn-primary, .btn-outline-secondary {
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
            .menu-item, .btn {
                cursor: pointer;
                -webkit-tap-highlight-color: transparent;
            }
        }
        
        @media (max-width: 900px) and (orientation: landscape) {
            .sidebar {
                overflow-y: auto;
            }
            .two-column-layout {
                flex-direction: row;
            }
            .left-column, .right-column {
                min-width: 45%;
            }
        }
        
        /* Success alert styling */
        .alert-success-custom {
            background: #d1fae5;
            border-left: 4px solid var(--success-color);
            color: #065f46;
        }
        
        /* Fade animation */
        .fade-out {
            animation: fadeOut 0.5s ease;
        }
        
        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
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
        <a href="reports.php" class="menu-item">
            <i class="fas fa-flag"></i> Reports 
            <?php if($pendingReports > 0): ?>
                <span class="badge bg-danger ms-2"><?php echo $pendingReports; ?></span>
            <?php endif; ?>
        </a>
        <a href="verifications.php" class="menu-item"><i class="fas fa-check-circle"></i> Verifications</a>
        <a href="alerts.php" class="menu-item active"><i class="fas fa-bell"></i> Alerts</a>
        <a href="settings.php" class="menu-item"><i class="fas fa-cog"></i> Settings</a>
        <hr>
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
                <h2>System Alerts</h2>
                <p>Create and manage system-wide alerts</p>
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
    
    <!-- Success Message -->
    <?php if(isset($_GET['added'])): ?>
        <div class="alert alert-success-custom alert-dismissible fade show mb-3" role="alert" style="background: #d1fae5; border-left: 4px solid #2ecc71; border-radius: 12px;">
            <i class="fas fa-check-circle me-2"></i> Alert created successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if(isset($_GET['dismissed'])): ?>
        <div class="alert alert-info alert-dismissible fade show mb-3" role="alert">
            <i class="fas fa-info-circle me-2"></i> Alert dismissed successfully.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Two Column Responsive Layout -->
    <div class="two-column-layout">
        <!-- Left Column - Create Alert Form -->
        <div class="left-column">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-plus me-2"></i> Create New Alert</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">Title *</label>
                            <input type="text" name="title" class="form-control" required placeholder="Enter alert title">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description *</label>
                            <textarea name="description" class="form-control" rows="3" required placeholder="Describe the alert details..."></textarea>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Alert Type</label>
                                <select name="alert_type" class="form-select">
                                    <option value="danger">🔴 Danger</option>
                                    <option value="warning">🟡 Warning</option>
                                    <option value="info">🔵 Info</option>
                                    <option value="success">🟢 Success</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Severity</label>
                                <select name="severity" class="form-select">
                                    <option value="critical">⚠️ Critical</option>
                                    <option value="high">🔺 High</option>
                                    <option value="medium">🟠 Medium</option>
                                    <option value="low">🔵 Low</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Expires At (Optional)</label>
                            <input type="datetime-local" name="expires_at" class="form-control">
                        </div>
                        <button type="submit" name="add_alert" class="btn btn-primary w-100">
                            <i class="fas fa-bell me-2"></i> Create Alert
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Right Column - Active and Past Alerts -->
        <div class="right-column">
            <!-- Active Alerts -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-bell me-2"></i> Active Alerts (<?php echo count($activeAlerts); ?>)</h5>
                </div>
                <div class="card-body">
                    <?php if(empty($activeAlerts)): ?>
                        <div class="empty-state">
                            <i class="fas fa-check-circle fa-3x mb-2 text-success"></i>
                            <p class="mb-0 text-muted">No active alerts</p>
                            <small class="text-muted">All clear! System is running smoothly.</small>
                        </div>
                    <?php else: ?>
                        <?php foreach($activeAlerts as $alert): ?>
                            <div class="alert alert-item alert-<?php 
                                echo $alert['severity'] === 'critical' ? 'danger' : 
                                    ($alert['severity'] === 'high' ? 'warning' : 'info'); 
                            ?> mb-3">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                    <div class="flex-grow-1">
                                        <strong class="d-block mb-1">
                                            <i class="fas fa-<?php 
                                                echo $alert['severity'] === 'critical' ? 'exclamation-triangle' : 
                                                    ($alert['severity'] === 'high' ? 'exclamation-circle' : 'info-circle'); 
                                            ?> me-2"></i>
                                            <?php echo htmlspecialchars($alert['title']); ?>
                                        </strong>
                                        <p class="mb-1 small"><?php echo htmlspecialchars($alert['description']); ?></p>
                                        <small class="text-muted">
                                            <i class="far fa-calendar-alt me-1"></i> Created: <?php echo date('M d, Y H:i', strtotime($alert['created_at'])); ?>
                                            <?php if(!empty($alert['expires_at'])): ?>
                                                <br><i class="far fa-clock me-1"></i> Expires: <?php echo date('M d, Y H:i', strtotime($alert['expires_at'])); ?>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                    <a href="?dismiss=<?php echo $alert['id']; ?>" class="btn btn-sm btn-outline-secondary" onclick="return confirm('Are you sure you want to dismiss this alert?')">
                                        <i class="fas fa-check me-1"></i> Dismiss
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Past Alerts -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-history me-2"></i> Past Alerts</h5>
                </div>
                <div class="card-body">
                    <?php if(empty($inactiveAlerts)): ?>
                        <div class="empty-state">
                            <i class="fas fa-archive fa-3x mb-2 text-muted"></i>
                            <p class="mb-0 text-muted">No past alerts</p>
                            <small class="text-muted">Dismissed alerts will appear here.</small>
                        </div>
                    <?php else: ?>
                        <?php foreach($inactiveAlerts as $alert): ?>
                            <div class="alert alert-secondary alert-item mb-2 opacity-75">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                    <div>
                                        <strong class="d-block mb-1">
                                            <i class="fas fa-bell-slash me-2"></i>
                                            <?php echo htmlspecialchars($alert['title']); ?>
                                        </strong>
                                        <p class="mb-1 small"><?php echo htmlspecialchars($alert['description']); ?></p>
                                        <small class="text-muted">
                                            <i class="far fa-calendar-alt me-1"></i> 
                                            <?php if(!empty($alert['updated_at']) && $alert['updated_at'] != '0000-00-00 00:00:00'): ?>
                                                Dismissed: <?php echo date('M d, Y H:i', strtotime($alert['updated_at'])); ?>
                                            <?php else: ?>
                                                Expired: <?php echo date('M d, Y H:i', strtotime($alert['created_at'])); ?>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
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
    
    // Auto-dismiss alerts after 5 seconds (success messages)
    setTimeout(function() {
        const successAlerts = document.querySelectorAll('.alert-success-custom, .alert-info');
        successAlerts.forEach(alert => {
            if(alert.classList.contains('alert-dismissible')) {
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            }
        });
    }, 1000);
</script>
</body>
</html>
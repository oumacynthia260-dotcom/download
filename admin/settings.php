<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login_register.php');
    exit();
}
require_once '../config/database.php';

$adminName = $_SESSION['user_name'];

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'setting_') === 0) {
            $settingKey = substr($key, 8);
            $stmt = $pdo->prepare("UPDATE system_settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?");
            $stmt->execute([$value, $settingKey]);
        }
    }
    header('Location: settings.php?updated=1');
    exit();
}

$stmt = $pdo->query("SELECT * FROM system_settings ORDER BY group_name, setting_key");
$settings = $stmt->fetchAll();

$settingsByGroup = [];
foreach ($settings as $setting) {
    $settingsByGroup[$setting['group_name']][] = $setting;
}

$stmt = $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'pending'");
$pendingReports = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Admin system settings for SoapVerify - Configure application settings">
    <title>Settings - Admin | SoapVerify</title>
    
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
        
        .card-body {
            padding: 20px;
        }
        
        /* Buttons */
        .btn-primary {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border: none;
            transition: all 0.3s ease;
            padding: 10px 24px;
            font-weight: 500;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(44,125,160,0.3);
        }
        
        /* Form Elements */
        .form-label {
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 5px;
            color: var(--dark-color);
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            border: 1px solid #e0e0e0;
            transition: all 0.3s ease;
            padding: 10px 12px;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(44,125,160,0.25);
        }
        
        .form-text {
            font-size: 0.7rem;
            margin-top: 5px;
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
        
        /* Settings Section Styling */
        .settings-section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .settings-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .section-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-color);
            display: inline-block;
        }
        
        .section-icon {
            margin-right: 10px;
        }
        
        /* Settings Grid for larger screens */
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }
        
        .setting-item {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 15px;
            transition: all 0.3s ease;
        }
        
        .setting-item:hover {
            background: #ffffff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        /* Alert styling */
        .alert-success-custom {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            border-left: 4px solid var(--success-color);
            border-radius: 12px;
            color: #065f46;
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
            .settings-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            .section-title {
                font-size: 1rem;
            }
            .form-label {
                font-size: 0.8rem;
            }
            .btn-primary {
                width: 100%;
                padding: 10px;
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
            .section-title {
                font-size: 0.9rem;
            }
            .setting-item {
                padding: 12px;
            }
            .form-control, .form-select {
                padding: 8px 10px;
                font-size: 0.85rem;
            }
            .form-text {
                font-size: 0.65rem;
            }
        }
        
        @media (min-width: 1400px) {
            .container-fluid {
                max-width: 1400px;
                margin: 0 auto;
            }
            .settings-grid {
                grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            }
        }
        
        @media print {
            .sidebar, .menu-toggle, .top-navbar .admin-info, .btn-primary {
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
            .setting-item {
                break-inside: avoid;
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
            .settings-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            }
        }
        
        /* Toggle switch styling for boolean settings */
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: 0.3s;
            border-radius: 24px;
        }
        
        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: 0.3s;
            border-radius: 50%;
        }
        
        input:checked + .toggle-slider {
            background-color: var(--primary-color);
        }
        
        input:checked + .toggle-slider:before {
            transform: translateX(26px);
        }
        
        /* Better select styling */
        .form-select {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23343a40' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            background-size: 16px 12px;
            appearance: none;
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
        <a href="alerts.php" class="menu-item"><i class="fas fa-bell"></i> Alerts</a>
        <a href="settings.php" class="menu-item active"><i class="fas fa-cog"></i> Settings</a>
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
                <h2>System Settings</h2>
                <p>Configure application settings and preferences</p>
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
    <?php if(isset($_GET['updated'])): ?>
        <div class="alert alert-success-custom alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i> Settings updated successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Settings Form -->
    <div class="card">
        <div class="card-body">
            <form method="POST" action="">
                <?php foreach($settingsByGroup as $group => $groupSettings): ?>
                    <div class="settings-section">
                        <h3 class="section-title">
                            <i class="fas fa-<?php 
                                echo $group === 'general' ? 'sliders-h' : 
                                    ($group === 'security' ? 'shield-alt' : 
                                    ($group === 'verification' ? 'qrcode' : 
                                    ($group === 'notifications' ? 'bell' : 'cog'))); 
                            ?> section-icon"></i>
                            <?php echo ucfirst($group); ?> Settings
                        </h3>
                        <div class="settings-grid">
                            <?php foreach($groupSettings as $setting): ?>
                                <div class="setting-item">
                                    <label class="form-label">
                                        <?php echo ucfirst(str_replace('_', ' ', $setting['setting_key'])); ?>
                                    </label>
                                    
                                    <?php if($setting['setting_type'] === 'boolean'): ?>
                                        <select name="setting_<?php echo $setting['setting_key']; ?>" class="form-select">
                                            <option value="true" <?php echo $setting['setting_value'] === 'true' ? 'selected' : ''; ?>>
                                                <i class="fas fa-check-circle"></i> Enabled
                                            </option>
                                            <option value="false" <?php echo $setting['setting_value'] === 'false' ? 'selected' : ''; ?>>
                                                <i class="fas fa-ban"></i> Disabled
                                            </option>
                                        </select>
                                    <?php elseif($setting['setting_type'] === 'integer'): ?>
                                        <input type="number" name="setting_<?php echo $setting['setting_key']; ?>" 
                                               class="form-control" value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                    <?php elseif($setting['setting_type'] === 'email'): ?>
                                        <input type="email" name="setting_<?php echo $setting['setting_key']; ?>" 
                                               class="form-control" value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                    <?php elseif($setting['setting_type'] === 'url'): ?>
                                        <input type="url" name="setting_<?php echo $setting['setting_key']; ?>" 
                                               class="form-control" value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                    <?php else: ?>
                                        <input type="text" name="setting_<?php echo $setting['setting_key']; ?>" 
                                               class="form-control" value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                    <?php endif; ?>
                                    
                                    <?php if(!empty($setting['description'])): ?>
                                        <div class="form-text text-muted">
                                            <i class="fas fa-info-circle me-1"></i> <?php echo htmlspecialchars($setting['description']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <div class="mt-4 d-flex justify-content-end">
                    <button type="submit" name="update_settings" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i> Save All Settings
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- System Info Card -->
    <div class="card mt-3">
        <div class="card-body">
            <h5 class="mb-3"><i class="fas fa-info-circle me-2"></i> System Information</h5>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">PHP Version:</span>
                        <strong><?php echo phpversion(); ?></strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Server Time:</span>
                        <strong><?php echo date('Y-m-d H:i:s'); ?></strong>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Time Zone:</span>
                        <strong><?php echo date_default_timezone_get(); ?></strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Max Upload Size:</span>
                        <strong><?php echo ini_get('upload_max_filesize'); ?></strong>
                    </div>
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
    
    // Auto-dismiss success alert after 5 seconds
    setTimeout(function() {
        const successAlert = document.querySelector('.alert-success-custom');
        if(successAlert) {
            setTimeout(() => {
                const bsAlert = new bootstrap.Alert(successAlert);
                bsAlert.close();
            }, 5000);
        }
    }, 1000);
    
    // Add confirmation before leaving unsaved changes
    let formChanged = false;
    const form = document.querySelector('form');
    const inputs = form.querySelectorAll('input, select, textarea');
    
    inputs.forEach(input => {
        input.addEventListener('change', function() {
            formChanged = true;
        });
    });
    
    window.addEventListener('beforeunload', function(e) {
        if(formChanged) {
            e.preventDefault();
            e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
            return e.returnValue;
        }
    });
    
    form.addEventListener('submit', function() {
        formChanged = false;
    });
</script>
</body>
</html>
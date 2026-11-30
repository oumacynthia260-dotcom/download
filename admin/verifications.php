<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login_register.php');
    exit();
}
require_once '../config/database.php';

$adminName = $_SESSION['user_name'];
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 50;
$offset = ($page - 1) * $limit;

$stmt = $pdo->prepare("
    SELECT v.*, u.username, p.name as product_name, p.product_code, b.name as brand_name
    FROM verifications v
    LEFT JOIN users u ON v.user_id = u.id
    LEFT JOIN products p ON v.product_id = p.id
    LEFT JOIN brands b ON p.brand_id = b.id
    ORDER BY v.created_at DESC
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue('limit', $limit, PDO::PARAM_INT);
$stmt->bindValue('offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$verifications = $stmt->fetchAll();

$stmt = $pdo->query("SELECT COUNT(*) FROM verifications");
$total = $stmt->fetchColumn();
$totalPages = ceil($total / $limit);

$stmt = $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'pending'");
$pendingReports = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Admin verifications log for SoapVerify - View all product verification attempts">
    <title>Verifications - Admin | SoapVerify</title>
    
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
        
        /* Table Responsive */
        .table-wrapper {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-top: 15px;
        }
        
        .table {
            min-width: 800px;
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
        
        /* Code styling */
        code {
            background: #f8f9fa;
            padding: 2px 6px;
            border-radius: 5px;
            font-size: 0.75rem;
            font-family: monospace;
        }
        
        /* Pagination */
        .pagination {
            margin-top: 20px;
            margin-bottom: 0;
            flex-wrap: wrap;
            justify-content: center;
        }
        
        .page-link {
            border-radius: 8px;
            margin: 0 3px;
            color: var(--primary-color);
        }
        
        .page-item.active .page-link {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border-color: var(--primary-color);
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
            .card-body {
                padding: 15px;
            }
            .table {
                font-size: 0.8rem;
                min-width: 700px;
            }
            .table td, .table th {
                padding: 0.5rem;
            }
            .badge {
                font-size: 0.65rem;
                padding: 3px 8px;
            }
            code {
                font-size: 0.65rem;
            }
            .page-link {
                padding: 0.375rem 0.65rem;
                font-size: 0.8rem;
            }
        }
        
        /* Small mobile devices */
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
            .card-body h5 {
                font-size: 1rem;
            }
            .table {
                font-size: 0.7rem;
                min-width: 620px;
            }
            .table td, .table th {
                padding: 0.4rem;
            }
            .badge {
                font-size: 0.6rem;
                padding: 2px 6px;
            }
            code {
                font-size: 0.6rem;
                padding: 1px 4px;
            }
        }
        
        /* Large screens optimization */
        @media (min-width: 1400px) {
            .container-fluid {
                max-width: 1400px;
                margin: 0 auto;
            }
        }
        
        /* Print styles */
        @media print {
            .sidebar, .menu-toggle, .top-navbar .admin-info, .pagination {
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
            .table td, .table th {
                border: 1px solid #ddd;
            }
        }
        
        /* Touch-friendly for mobile */
        @media (hover: none) and (pointer: coarse) {
            .menu-item, .btn, .page-link {
                cursor: pointer;
                -webkit-tap-highlight-color: transparent;
            }
        }
        
        /* Landscape orientation */
        @media (max-width: 900px) and (orientation: landscape) {
            .sidebar {
                overflow-y: auto;
            }
            .table-wrapper {
                max-height: 60vh;
            }
        }
        
        /* Small text for verification method */
        .method-text {
            font-size: 0.7rem;
            color: #7f8c8d;
        }
        
        /* Product name styling */
        .product-name {
            font-weight: 500;
        }
        
        .brand-name {
            font-size: 0.7rem;
            color: #7f8c8d;
        }
        
        /* IP address styling */
        .ip-address {
            font-family: monospace;
            font-size: 0.75rem;
        }
        
        /* Date styling */
        .date-text {
            font-size: 0.75rem;
            white-space: nowrap;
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
        <a href="verifications.php" class="menu-item active"><i class="fas fa-check-circle"></i> Verifications</a>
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
                <h2>Verifications Log</h2>
                <p>All product verification attempts</p>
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
    
    <!-- Verifications Card -->
    <div class="card">
        <div class="card-body">
            <h5 class="mb-3"><i class="fas fa-check-circle me-2"></i> All Verifications</h5>
            
            <div class="table-wrapper">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Code/Method</th>
                            <th>Product</th>
                            <th>Result</th>
                            <th>IP Address</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($verifications) > 0): ?>
                            <?php foreach($verifications as $v): ?>
                                <tr>
                                    <td class="text-nowrap"><?php echo $v['id']; ?></td>
                                    <td>
                                        <?php if(!empty($v['username'])): ?>
                                            <strong><?php echo htmlspecialchars($v['username']); ?></strong>
                                        <?php else: ?>
                                            <span class="text-muted">Anonymous</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <code><?php echo htmlspecialchars($v['verification_code']); ?></code>
                                        <?php if(!empty($v['verification_method'])): ?>
                                            <br><span class="method-text"><?php echo htmlspecialchars($v['verification_method']); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if(!empty($v['product_name'])): ?>
                                            <span class="product-name"><?php echo htmlspecialchars($v['product_name']); ?></span>
                                            <?php if(!empty($v['brand_name'])): ?>
                                                <br><span class="brand-name"><?php echo htmlspecialchars($v['brand_name']); ?></span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">Product not found</span>
                                            <br><span class="brand-name">Code: <?php echo htmlspecialchars($v['product_code'] ?? 'N/A'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($v['is_authentic']): ?>
                                            <span class="badge bg-success">
                                                <i class="fas fa-check-circle me-1"></i> Genuine
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">
                                                <i class="fas fa-exclamation-triangle me-1"></i> Counterfeit
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="ip-address"><?php echo htmlspecialchars($v['ip_address'] ?? 'N/A'); ?></span>
                                    </td>
                                    <td class="date-text">
                                        <?php echo date('M d, Y H:i', strtotime($v['created_at'])); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4">
                                    <div class="empty-state">
                                        <i class="fas fa-clipboard-list"></i>
                                        <p class="mb-0 text-muted">No verification records found.</p>
                                        <small class="text-muted">Verifications will appear here when users scan products.</small>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if($totalPages > 1): ?>
                <nav aria-label="Verification pagination">
                    <ul class="pagination">
                        <?php for($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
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
</script>
</body>
</html>
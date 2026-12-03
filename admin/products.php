<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login_register.php');
    exit();
}
require_once '../config/database.php';

$adminName = $_SESSION['user_name'];

// Get brands and categories for dropdowns
$stmt = $pdo->query("SELECT * FROM brands WHERE is_active = 1 ORDER BY name");
$brands = $stmt->fetchAll();

$stmt = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name");
$categories = $stmt->fetchAll();

// Handle Add Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $product_code = trim($_POST['product_code']);
    $barcode = trim($_POST['barcode']);
    $name = trim($_POST['name']);
    $brand_id = (int)$_POST['brand_id'];
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $batch_number = trim($_POST['batch_number']);
    $manufacture_date = trim($_POST['manufacture_date'] ?? '') ?: null;
    $expiry_date = trim($_POST['expiry_date'] ?? '') ?: null;
    $description = trim($_POST['description']);
    $ingredients = trim($_POST['ingredients']);
    $weight = floatval($_POST['weight']);
    $price = floatval($_POST['price']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $error = '';
    $success = '';
    
    if (empty($product_code) || empty($barcode) || empty($name)) {
        $error = 'Product code, barcode, and name are required';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM products WHERE product_code = ?");
            $stmt->execute([$product_code]);
            if ($stmt->fetch()) {
                $error = 'Product code already exists';
            } else {
                $stmt = $pdo->prepare("SELECT id FROM products WHERE barcode = ?");
                $stmt->execute([$barcode]);
                if ($stmt->fetch()) {
                    $error = 'Barcode already exists';
                } else {
                    $slugBase = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
                    $slug = substr($slugBase ?: 'product', 0, 205) . '-' . substr(hash('sha256', $product_code), 0, 12);
                    $stmt = $pdo->prepare("INSERT INTO products (product_code, barcode, name, slug, brand_id, category_id, batch_number, manufacture_date, expiry_date, description, ingredients, weight, price, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([$product_code, $barcode, $name, $slug, $brand_id, $category_id, $batch_number, $manufacture_date, $expiry_date, $description, $ingredients, $weight, $price, $is_active]);
                    $success = 'Product added successfully!';
                }
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
    
    if ($success) {
        echo "<script>alert('$success'); window.location.href='products.php';</script>";
    } elseif ($error) {
        echo "<script>alert('$error');</script>";
    }
}

// Handle Edit Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_product'])) {
    $product_id = (int)$_POST['product_id'];
    $product_code = trim($_POST['product_code']);
    $barcode = trim($_POST['barcode']);
    $name = trim($_POST['name']);
    $brand_id = (int)$_POST['brand_id'];
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $batch_number = trim($_POST['batch_number']);
    $manufacture_date = trim($_POST['manufacture_date'] ?? '') ?: null;
    $expiry_date = trim($_POST['expiry_date'] ?? '') ?: null;
    $description = trim($_POST['description']);
    $ingredients = trim($_POST['ingredients']);
    $weight = floatval($_POST['weight']);
    $price = floatval($_POST['price']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $error = '';
    $success = '';
    
    if (empty($product_code) || empty($barcode) || empty($name)) {
        $error = 'Product code, barcode, and name are required';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM products WHERE product_code = ? AND id != ?");
            $stmt->execute([$product_code, $product_id]);
            if ($stmt->fetch()) {
                $error = 'Product code already exists';
            } else {
                $stmt = $pdo->prepare("SELECT id FROM products WHERE barcode = ? AND id != ?");
                $stmt->execute([$barcode, $product_id]);
                if ($stmt->fetch()) {
                    $error = 'Barcode already exists';
                } else {
                    $slugBase = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
                    $slug = substr($slugBase ?: 'product', 0, 205) . '-' . substr(hash('sha256', $product_code), 0, 12);
                    $stmt = $pdo->prepare("UPDATE products SET product_code = ?, barcode = ?, name = ?, slug = ?, brand_id = ?, category_id = ?, batch_number = ?, manufacture_date = ?, expiry_date = ?, description = ?, ingredients = ?, weight = ?, price = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$product_code, $barcode, $name, $slug, $brand_id, $category_id, $batch_number, $manufacture_date, $expiry_date, $description, $ingredients, $weight, $price, $is_active, $product_id]);
                    $success = 'Product updated successfully!';
                }
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
    
    if ($success) {
        echo "<script>alert('$success'); window.location.href='products.php';</script>";
    } elseif ($error) {
        echo "<script>alert('$error');</script>";
    }
}

// Handle Delete Product
if (isset($_GET['delete_id'])) {
    $product_id = (int)$_GET['delete_id'];
    $error = '';
    $success = '';
    
    try {
        // Check if product has verifications
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM verifications WHERE product_id = ?");
        $stmt->execute([$product_id]);
        $verificationCount = $stmt->fetchColumn();
        
        if ($verificationCount > 0) {
            // Soft delete instead of hard delete
            $stmt = $pdo->prepare("UPDATE products SET deleted_at = NOW(), is_active = 0 WHERE id = ?");
            $stmt->execute([$product_id]);
            $success = 'Product has been archived (has verification records).';
        } else {
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $success = 'Product deleted successfully!';
        }
    } catch (PDOException $e) {
        $error = 'Database error: ' . $e->getMessage();
    }
    
    if ($success) {
        echo "<script>alert('$success'); window.location.href='products.php';</script>";
    } elseif ($error) {
        echo "<script>alert('$error'); window.location.href='products.php';</script>";
    }
}

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$stmt = $pdo->prepare("
    SELECT p.*, b.name as brand_name, c.name as category_name
    FROM products p
    LEFT JOIN brands b ON p.brand_id = b.id
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.deleted_at IS NULL
    ORDER BY p.created_at DESC
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue('limit', $limit, PDO::PARAM_INT);
$stmt->bindValue('offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();

$stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE deleted_at IS NULL");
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
    <meta name="description" content="Admin product management for SoapVerify - Manage all soap products">
    <title>Products - Admin | SoapVerify</title>
    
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
        }
        
        .btn-primary:hover,
        .btn-outline-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(44,125,160,0.3);
        }
        
        .btn-outline-primary {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }
        
        .btn-outline-primary:hover {
            background: var(--primary-color);
            border-color: var(--primary-color);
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
            min-width: 600px;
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
        
        /* Pagination */
        .pagination {
            margin-top: 20px;
            margin-bottom: 0;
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
        
        /* Badge Styles */
        .badge {
            padding: 5px 10px;
            font-weight: 500;
            border-radius: 20px;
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
            .modal-dialog {
                margin: 10px;
            }
            .modal-xl {
                max-width: calc(100% - 20px);
                margin: 10px auto;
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
            .btn-primary.btn-sm {
                font-size: 0.7rem;
                padding: 0.3rem 0.6rem;
            }
            .table td, .table th {
                font-size: 0.75rem;
                padding: 0.5rem;
            }
            .form-label {
                font-size: 0.75rem;
            }
            .modal-header h5 {
                font-size: 1rem;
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
            .sidebar, .menu-toggle, .top-navbar .admin-info .btn, .btn-primary, .btn-outline-danger {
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
            .modal-body {
                max-height: 60vh;
            }
        }
        
        /* Code styling */
        code {
            background: #f8f9fa;
            padding: 2px 6px;
            border-radius: 5px;
            font-size: 0.8rem;
        }
        
        /* Header actions row */
        .header-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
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
        <a href="products.php" class="menu-item active"><i class="fas fa-box"></i> Products</a>
        <a href="brands.php" class="menu-item"><i class="fas fa-tag"></i> Brands</a>
        <a href="reports.php" class="menu-item">
            <i class="fas fa-flag"></i> Reports 
            <?php if($pendingReports>0): ?>
                <span class="badge bg-danger ms-2"><?php echo $pendingReports; ?></span>
            <?php endif; ?>
        </a>
        <a href="verifications.php" class="menu-item"><i class="fas fa-check-circle"></i> Verifications</a>
        <a href="alerts.php" class="menu-item"><i class="fas fa-bell"></i> Alerts</a>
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
                <h2>Products Management</h2>
                <p>Manage all soap products, add, edit, or remove products</p>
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
    
    <!-- Products Card -->
    <div class="card">
        <div class="card-body">
            <div class="header-actions">
                <h5 class="mb-0"><i class="fas fa-box me-2"></i> All Products</h5>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addProductModal">
                    <i class="fas fa-plus"></i> Add Product
                </button>
            </div>
            
            <div class="table-responsive-custom">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Product Code</th>
                            <th>Name</th>
                            <th>Brand</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($products) > 0): ?>
                            <?php foreach($products as $product): ?>
                            <tr>
                                <td><?php echo $product['id']; ?></td>
                                <td><code><?php echo htmlspecialchars($product['product_code']); ?></code></td>
                                <td><strong><?php echo htmlspecialchars($product['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($product['brand_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></td>
                                <td>
                                    <?php if($product['is_active']): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary me-1" onclick='editProduct(<?php echo json_encode($product); ?>)' data-bs-toggle="modal" data-bs-target="#editProductModal">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick='deleteProduct(<?php echo $product['id']; ?>, "<?php echo htmlspecialchars($product['name']); ?>")' data-bs-toggle="modal" data-bs-target="#deleteProductModal">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    <i class="fas fa-box-open fa-2x mb-2 d-block"></i>
                                    No products found. Click "Add Product" to create your first product.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if($totalPages > 1): ?>
                <nav aria-label="Product pagination">
                    <ul class="pagination justify-content-center flex-wrap">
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

<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Add New Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Product Code *</label>
                            <input type="text" name="product_code" class="form-control" required placeholder="e.g., DOVE-001-2024">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Barcode *</label>
                            <input type="text" name="barcode" class="form-control" required placeholder="e.g., 8901030800001">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Product Name *</label>
                            <input type="text" name="name" class="form-control" required placeholder="Enter product name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Brand *</label>
                            <select name="brand_id" class="form-select" required>
                                <option value="">Select Brand</option>
                                <?php foreach($brands as $brand): ?>
                                    <option value="<?php echo $brand['id']; ?>"><?php echo htmlspecialchars($brand['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Category</label>
                            <select name="category_id" class="form-select">
                                <option value="">Select Category</option>
                                <?php foreach($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Batch Number</label>
                            <input type="text" name="batch_number" class="form-control" placeholder="e.g., BATCH-001">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Manufacture Date</label>
                            <input type="date" name="manufacture_date" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Expiry Date</label>
                            <input type="date" name="expiry_date" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Weight (g)</label>
                            <input type="number" step="0.01" name="weight" class="form-control" placeholder="e.g., 100">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Price (KES)</label>
                            <input type="number" step="0.01" name="price" class="form-control" placeholder="e.g., 150.00">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Product description..."></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Ingredients</label>
                            <textarea name="ingredients" class="form-control" rows="2" placeholder="List of ingredients..."></textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="add_is_active" name="is_active" checked>
                                <label class="form-check-label" for="add_is_active">Active Product</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_product" class="btn btn-primary">Add Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Product Modal -->
<div class="modal fade" id="editProductModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="product_id" id="edit_product_id">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Product Code *</label>
                            <input type="text" name="product_code" id="edit_product_code" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Barcode *</label>
                            <input type="text" name="barcode" id="edit_barcode" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Product Name *</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Brand *</label>
                            <select name="brand_id" id="edit_brand_id" class="form-select" required>
                                <option value="">Select Brand</option>
                                <?php foreach($brands as $brand): ?>
                                    <option value="<?php echo $brand['id']; ?>"><?php echo htmlspecialchars($brand['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Category</label>
                            <select name="category_id" id="edit_category_id" class="form-select">
                                <option value="">Select Category</option>
                                <?php foreach($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Batch Number</label>
                            <input type="text" name="batch_number" id="edit_batch_number" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Manufacture Date</label>
                            <input type="date" name="manufacture_date" id="edit_manufacture_date" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Expiry Date</label>
                            <input type="date" name="expiry_date" id="edit_expiry_date" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Weight (g)</label>
                            <input type="number" step="0.01" name="weight" id="edit_weight" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Price (KES)</label>
                            <input type="number" step="0.01" name="price" id="edit_price" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Ingredients</label>
                            <textarea name="ingredients" id="edit_ingredients" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="edit_is_active" name="is_active">
                                <label class="form-check-label" for="edit_is_active">Active Product</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_product" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Product Modal -->
<div class="modal fade" id="deleteProductModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i>Confirm Delete</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete product <strong id="delete_product_name"></strong>?</p>
                <p class="text-danger mb-0"><small>This action cannot be undone. Products with verification records will be archived instead of permanently deleted.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDeleteBtn" class="btn btn-danger">Delete Product</a>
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
    
    // Edit product function
    function editProduct(product) {
        document.getElementById('edit_product_id').value = product.id;
        document.getElementById('edit_product_code').value = product.product_code || '';
        document.getElementById('edit_barcode').value = product.barcode || '';
        document.getElementById('edit_name').value = product.name || '';
        document.getElementById('edit_brand_id').value = product.brand_id || '';
        document.getElementById('edit_category_id').value = product.category_id || '';
        document.getElementById('edit_batch_number').value = product.batch_number || '';
        document.getElementById('edit_manufacture_date').value = product.manufacture_date || '';
        document.getElementById('edit_expiry_date').value = product.expiry_date || '';
        document.getElementById('edit_description').value = product.description || '';
        document.getElementById('edit_ingredients').value = product.ingredients || '';
        document.getElementById('edit_weight').value = product.weight || '';
        document.getElementById('edit_price').value = product.price || '';
        document.getElementById('edit_is_active').checked = (product.is_active == 1);
    }
    
    // Delete product function
    function deleteProduct(id, name) {
        document.getElementById('delete_product_name').textContent = name;
        document.getElementById('confirmDeleteBtn').href = '?delete_id=' + id;
    }
    
    // Close modal on success message (prevents stuck modal)
    <?php if(isset($success) && $success): ?>
        setTimeout(function() {
            const modals = document.querySelectorAll('.modal.show');
            modals.forEach(modal => {
                const bsModal = bootstrap.Modal.getInstance(modal);
                if(bsModal) bsModal.hide();
            });
        }, 2000);
    <?php endif; ?>
    
    // Handle window resize - remove active class when resizing to desktop
    window.addEventListener('resize', function() {
        if(window.innerWidth > 992) {
            sidebar.classList.remove('active');
        }
    });
</script>
</body>
</html>
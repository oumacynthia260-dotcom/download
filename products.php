<?php
/**
 * Products Page - Counterfeit Soap Verification System
 * Display all verified products
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['user_name'] ?? 'User' : '';
$userRole = $isLoggedIn ? $_SESSION['user_role'] ?? 'consumer' : '';

// Pagination settings
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$brand_filter = isset($_GET['brand']) ? (int)$_GET['brand'] : 0;

// Fetch products from database
$products = [];
$totalProducts = 0;

try {
    // Build query for products
    $sql = "SELECT p.*, b.name as brand_name, b.id as brand_id 
            FROM products p 
            LEFT JOIN brands b ON p.brand_id = b.id 
            WHERE p.is_active = 1";
    
    $countSql = "SELECT COUNT(*) as total FROM products p WHERE p.is_active = 1";
    $params = [];
    
    // Add search filter
    if (!empty($search)) {
        $sql .= " AND (p.name LIKE :search OR p.product_code LIKE :search OR p.barcode LIKE :search)";
        $countSql .= " AND (name LIKE :search OR product_code LIKE :search OR barcode LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    // Add brand filter
    if ($brand_filter > 0) {
        $sql .= " AND p.brand_id = :brand_id";
        $countSql .= " AND brand_id = :brand_id";
        $params[':brand_id'] = $brand_filter;
    }
    
    // Get total count
    $countStmt = $pdo->prepare($countSql);
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    $countStmt->execute();
    $totalProducts = $countStmt->fetch()['total'];
    
    // Get paginated products
    $sql .= " ORDER BY p.created_at DESC LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $products = $stmt->fetchAll();
    
    // Fetch all brands for filter
    $stmt = $pdo->query("SELECT id, name FROM brands WHERE is_active = 1 ORDER BY name");
    $brands = $stmt->fetchAll();
    
    // Fetch statistics for the page
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE is_active = 1");
    $stats['total_products'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM brands WHERE is_active = 1");
    $stats['total_brands'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM verifications");
    $stats['total_verifications'] = $stmt->fetch()['total'];
    
    // Get popular categories
    $stmt = $pdo->query("SELECT c.name, COUNT(p.id) as product_count FROM categories c LEFT JOIN products p ON c.id = p.category_id WHERE p.is_active = 1 GROUP BY c.id ORDER BY product_count DESC LIMIT 5");
    $popularCategories = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Products error: " . $e->getMessage());
    $products = [];
    $brands = [];
    $totalProducts = 0;
    $stats = ['total_products' => 0, 'total_brands' => 0, 'total_verifications' => 0];
    $popularCategories = [];
}

$totalPages = ceil($totalProducts / $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - SoapVerify</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        /* ============================================
           SOAPVERIFY - ENHANCED MODERN CSS
           ============================================ */

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f0f2f5;
            overflow-x: hidden;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        /* ===== ACCESSIBILITY PANEL STYLES ===== */
        .soapverify-accessibility-panel {
            position: fixed;
            top: 50%;
            transform: translateY(-50%);
            width: 380px;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            z-index: 10000;
            transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-family: 'Poppins', sans-serif;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .soapverify-accessibility-panel.left {
            left: -400px;
        }

        .soapverify-accessibility-panel.left.open {
            left: 0;
        }

        .soapverify-accessibility-toggle {
            position: fixed;
            top: 50%;
            transform: translateY(-50%);
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #2c7da0, #61a5c2);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: white;
            font-size: 1.5rem;
            box-shadow: 5px 5px 20px rgba(0, 0, 0, 0.15);
            transition: all 0.3s ease;
            z-index: 10001;
            border: none;
        }

        .soapverify-accessibility-toggle.left {
            left: 0;
            border-radius: 0 12px 12px 0;
        }

        .soapverify-accessibility-toggle:hover {
            width: 55px;
            background: linear-gradient(135deg, #1f5e7a, #2c7da0);
        }

        .accessibility-panel-header {
            background: linear-gradient(135deg, #2c7da0, #61a5c2);
            color: white;
            padding: 20px;
            text-align: center;
        }

        .accessibility-panel-header h3 {
            margin: 0;
            font-size: 1.2rem;
            font-weight: 600;
        }

        .accessibility-panel-header p {
            margin: 5px 0 0;
            font-size: 0.7rem;
            opacity: 0.9;
        }

        .accessibility-panel-body {
            padding: 20px;
            overflow-y: auto;
            flex: 1;
            max-height: calc(90vh - 120px);
        }

        .accessibility-section {
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e2e8f0;
        }

        .accessibility-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .accessibility-section-title {
            font-size: 0.85rem;
            font-weight: 700;
            margin-bottom: 15px;
            color: #2d3748;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .accessibility-section-title i {
            color: #2c7da0;
            width: 20px;
        }

        .accessibility-btn-group {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .accessibility-btn {
            padding: 8px 16px;
            border: none;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            background: #f1f5f9;
            color: #334155;
        }

        .accessibility-btn:hover {
            transform: translateY(-2px);
            background: #e2e8f0;
        }

        .accessibility-btn.active {
            background: linear-gradient(135deg, #2c7da0, #61a5c2);
            color: white;
        }

        .accessibility-toggle-switch {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 0;
            cursor: pointer;
        }

        .accessibility-toggle-switch span {
            font-size: 0.8rem;
        }

        .toggle-track {
            width: 50px;
            height: 26px;
            background: #cbd5e0;
            border-radius: 30px;
            position: relative;
            transition: background 0.3s ease;
        }

        .toggle-track.active {
            background: #2c7da0;
        }

        .toggle-thumb {
            width: 22px;
            height: 22px;
            background: white;
            border-radius: 50%;
            position: absolute;
            top: 2px;
            left: 3px;
            transition: transform 0.3s ease;
        }

        .toggle-track.active .toggle-thumb {
            transform: translateX(24px);
        }

        .font-size-controls {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .font-size-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: none;
            background: #f1f5f9;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .font-size-btn:hover {
            background: #e2e8f0;
            transform: scale(1.05);
        }

        .font-size-btn.active {
            background: #2c7da0;
            color: white;
        }

        .color-scheme-options {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .color-scheme-option {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            padding: 8px 12px;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s ease;
            background: #f1f5f9;
            flex: 1;
            min-width: 70px;
        }

        .color-scheme-option:hover {
            transform: translateY(-2px);
            background: #e2e8f0;
        }

        .color-scheme-option.active {
            background: #e2e8f0;
            outline: 2px solid #2c7da0;
        }

        .color-preview {
            width: 40px;
            height: 40px;
            border-radius: 10px;
        }

        .scheme-label {
            font-size: 0.7rem;
        }

        .cursor-size-options {
            display: flex;
            gap: 10px;
        }

        .cursor-option {
            padding: 8px 16px;
            border-radius: 30px;
            background: #f1f5f9;
            cursor: pointer;
            font-size: 0.75rem;
            transition: all 0.2s ease;
            flex: 1;
            text-align: center;
        }

        .cursor-option:hover {
            background: #e2e8f0;
            transform: translateY(-2px);
        }

        .cursor-option.active {
            background: #2c7da0;
            color: white;
        }

        .accessibility-reset-btn {
            width: 100%;
            padding: 12px;
            background: #f1f5f9;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            margin-top: 15px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .accessibility-reset-btn:hover {
            background: #e2e8f0;
            transform: translateY(-2px);
        }

        /* Accessibility Mode Styles */
        body.dark-mode {
            background-color: #1a1a2e !important;
            color: #e0e0e0 !important;
        }
        body.dark-mode .navbar,
        body.dark-mode .card,
        body.dark-mode .footer,
        body.dark-mode .product-card,
        body.dark-mode .stat-box,
        body.dark-mode .empty-state,
        body.dark-mode .category-card {
            background-color: #16213e !important;
            color: #e0e0e0 !important;
        }

        body.sepia-mode {
            background-color: #f4ecd8 !important;
            color: #5b4636 !important;
        }
        body.sepia-mode .navbar,
        body.sepia-mode .card,
        body.sepia-mode .footer,
        body.sepia-mode .product-card,
        body.sepia-mode .stat-box {
            background-color: #f0e6d2 !important;
            color: #5b4636 !important;
        }

        body.grayscale-mode {
            filter: grayscale(100%);
        }

        body.high-contrast-mode {
            filter: contrast(150%) brightness(110%);
        }
        body.high-contrast-mode * {
            background-color: #000 !important;
            color: #fff !important;
            border-color: #ff0 !important;
        }
        body.high-contrast-mode a {
            color: #ff0 !important;
        }

        body.invert-colors {
            filter: invert(100%);
        }

        body.underline-links a {
            text-decoration: underline !important;
            text-decoration-thickness: 2px !important;
        }

        body.highlight-focus :focus {
            outline: 3px solid #ff6600 !important;
            outline-offset: 3px !important;
        }

        body.large-cursor * {
            cursor: pointer;
        }

        body.narrow-width {
            max-width: 900px;
            margin: 0 auto;
            padding: 0 20px;
        }

        body.stop-animations *,
        body.stop-animations *::before,
        body.stop-animations *::after {
            animation: none !important;
            transition: none !important;
        }

        body.hide-images img,
        body.hide-images svg,
        body.hide-images picture {
            visibility: hidden !important;
            height: 0 !important;
        }

        body.dyslexia-font {
            font-family: 'OpenDyslexic', 'Comic Neue', monospace !important;
            letter-spacing: 0.05em;
        }

        body.increased-spacing {
            line-height: 1.8 !important;
        }

        body.readable-fonts {
            font-family: 'Arial', 'Helvetica', sans-serif !important;
        }

        body.font-small { font-size: 12px !important; }
        body.font-normal { font-size: 16px !important; }
        body.font-large { font-size: 18px !important; }
        body.font-xlarge { font-size: 20px !important; }
        body.font-xxlarge { font-size: 22px !important; }

        .reading-guide-line {
            position: fixed;
            left: 0;
            right: 0;
            height: 30px;
            background: rgba(255, 255, 0, 0.25);
            border-top: 2px solid #ff0;
            border-bottom: 2px solid #ff0;
            pointer-events: none;
            z-index: 9999;
        }

        .screen-mask-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.85);
            z-index: 9998;
            pointer-events: none;
        }

        .skip-to-content {
            position: absolute;
            top: -40px;
            left: 0;
            background: #2c7da0;
            color: white;
            padding: 8px 15px;
            text-decoration: none;
            z-index: 10000;
            transition: top 0.3s ease;
        }
        .skip-to-content:focus {
            top: 0;
        }

        /* ===== ENHANCED KEYFRAMES ANIMATIONS ===== */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeInLeft {
            from { opacity: 0; transform: translateX(-50px); }
            to { opacity: 1; transform: translateX(0); }
        }

        @keyframes fadeInRight {
            from { opacity: 0; transform: translateX(50px); }
            to { opacity: 1; transform: translateX(0); }
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @keyframes shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-8px); }
        }

        @keyframes glow {
            0%, 100% { box-shadow: 0 0 5px rgba(44,125,160,0.2); }
            50% { box-shadow: 0 0 20px rgba(44,125,160,0.6); }
        }

        /* ===== NAVBAR STYLES ===== */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
            padding: 15px 0;
            transition: all 0.4s ease;
        }

        .navbar.scrolled {
            padding: 8px 0;
            background: rgba(255, 255, 255, 0.98);
            box-shadow: 0 4px 25px rgba(0,0,0,0.12);
        }

        .navbar-brand {
            font-weight: 800;
            font-size: 1.6rem;
            background: linear-gradient(135deg, #2c7da0, #61a5c2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            transition: all 0.3s ease;
        }

        .navbar-brand:hover {
            transform: scale(1.05);
        }

        .nav-link {
            font-weight: 500;
            color: #333 !important;
            transition: all 0.3s ease;
            position: relative;
            margin: 0 5px;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 50%;
            transform: translateX(-50%);
            width: 0;
            height: 2px;
            background: linear-gradient(90deg, #2c7da0, #61a5c2);
            transition: width 0.3s ease;
            border-radius: 2px;
        }

        .nav-link:hover::after {
            width: 80%;
        }

        .nav-link:hover {
            color: #2c7da0 !important;
            transform: translateY(-2px);
        }

        .btn-verify-nav {
            background: linear-gradient(135deg, #2c7da0, #61a5c2);
            color: white !important;
            border-radius: 50px;
            padding: 8px 25px !important;
            box-shadow: 0 2px 10px rgba(44,125,160,0.3);
            transition: all 0.3s ease;
        }

        .btn-verify-nav:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(44,125,160,0.4);
        }

        /* ===== PAGE HEADER - ENHANCED ===== */
        .page-header {
            background: linear-gradient(135deg, #2c7da0, #61a5c2);
            color: white;
            padding: 100px 0 50px;
            margin-top: 76px;
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 25s linear infinite;
        }

        .page-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 80px;
            background: linear-gradient(to top, rgba(255,255,255,0.15), transparent);
            pointer-events: none;
        }

        .page-header h1 {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 15px;
            animation: fadeInLeft 0.8s ease;
            position: relative;
            z-index: 1;
        }

        .page-header p {
            font-size: 1rem;
            opacity: 0.95;
            animation: fadeInLeft 0.8s ease 0.2s both;
            position: relative;
            z-index: 1;
        }

        /* ===== STATS BANNER - ENHANCED ===== */
        .stats-banner {
            background: white;
            padding: 40px 0;
            margin-top: -30px;
            border-radius: 30px 30px 0 0;
            position: relative;
            z-index: 10;
        }

        .stat-box {
            text-align: center;
            padding: 20px;
            transition: all 0.3s ease;
            border-radius: 20px;
            position: relative;
            overflow: hidden;
        }

        .stat-box::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(44,125,160,0.05), transparent);
            transition: left 0.6s ease;
        }

        .stat-box:hover::before {
            left: 100%;
        }

        .stat-box:hover {
            transform: translateY(-5px);
            background: #f8f9fa;
        }

        .stat-box .number {
            font-size: 2rem;
            font-weight: 800;
            background: linear-gradient(135deg, #2c7da0, #61a5c2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            transition: all 0.3s ease;
        }

        .stat-box:hover .number {
            transform: scale(1.05);
        }

        .stat-box .label {
            color: #666;
            font-size: 0.85rem;
        }

        /* ===== CATEGORIES SECTION - NEW ===== */
        .categories-section {
            padding: 40px 0;
            background: #f8f9fa;
        }

        .section-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .section-header h2 {
            font-size: 1.8rem;
            font-weight: 700;
            background: linear-gradient(135deg, #2c7da0, #61a5c2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .category-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
            margin-bottom: 20px;
            cursor: pointer;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .category-icon {
            font-size: 2rem;
            color: #2c7da0;
            margin-bottom: 10px;
        }

        .category-card h4 {
            font-size: 0.9rem;
            font-weight: 600;
            margin: 0;
        }

        .category-count {
            font-size: 0.7rem;
            color: #999;
        }

        /* ===== FILTER SECTION - ENHANCED ===== */
        .filter-section {
            padding: 40px 0;
            background: #f8f9fa;
            position: sticky;
            top: 76px;
            z-index: 99;
            backdrop-filter: blur(10px);
        }

        .search-box {
            position: relative;
        }

        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            transition: all 0.3s ease;
        }

        .search-box input {
            padding-left: 45px;
            border-radius: 50px;
            border: 1px solid #ddd;
            height: 50px;
            width: 100%;
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            outline: none;
            border-color: #2c7da0;
            box-shadow: 0 0 0 3px rgba(44,125,160,0.1);
        }

        .search-box input:focus + i {
            color: #2c7da0;
        }

        .filter-select {
            border-radius: 50px;
            border: 1px solid #ddd;
            height: 50px;
            padding: 0 20px;
            width: 100%;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }

        .filter-select:focus {
            outline: none;
            border-color: #2c7da0;
            box-shadow: 0 0 0 3px rgba(44,125,160,0.1);
        }

        /* ===== PRODUCTS GRID - ENHANCED ===== */
        .products-section {
            padding: 60px 0;
            background: #f8f9fa;
        }

        .product-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            position: relative;
        }

        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.12);
        }

        .product-image {
            height: 200px;
            background: linear-gradient(135deg, #2c7da0, #61a5c2);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .product-image::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.6s ease;
        }

        .product-card:hover .product-image::after {
            left: 100%;
        }

        .product-image i {
            font-size: 4rem;
            color: rgba(255,255,255,0.3);
            transition: all 0.3s ease;
        }

        .product-card:hover .product-image i {
            transform: scale(1.1);
            color: rgba(255,255,255,0.5);
        }

        .product-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(0,0,0,0.6);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 500;
        }

        .product-body {
            padding: 20px;
        }

        .product-brand {
            font-size: 0.75rem;
            color: #2c7da0;
            font-weight: 600;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .product-title {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 10px;
            line-height: 1.4;
        }

        .product-code {
            font-size: 0.75rem;
            color: #999;
            margin-bottom: 10px;
            font-family: monospace;
        }

        .product-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #f0f0f0;
        }

        .product-price {
            font-weight: 700;
            color: #2c7da0;
        }

        .btn-verify-product {
            background: linear-gradient(135deg, #2c7da0, #61a5c2);
            color: white;
            border: none;
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-verify-product:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(44,125,160,0.3);
            color: white;
        }

        /* ===== PAGINATION - ENHANCED ===== */
        .pagination {
            justify-content: center;
            margin-top: 30px;
        }

        .page-link {
            color: #2c7da0;
            border-radius: 10px;
            margin: 0 5px;
            transition: all 0.3s ease;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .page-link:hover {
            background: linear-gradient(135deg, #2c7da0, #61a5c2);
            color: white;
            border-color: transparent;
            transform: translateY(-2px);
        }

        .page-item.active .page-link {
            background: linear-gradient(135deg, #2c7da0, #61a5c2);
            border-color: transparent;
            animation: pulse 0.5s ease;
        }

        /* ===== EMPTY STATE - ENHANCED ===== */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 20px;
            animation: fadeInUp 0.6s ease;
        }

        .empty-state i {
            font-size: 4rem;
            color: #cbd5e1;
            margin-bottom: 20px;
            animation: bounce 2s ease infinite;
        }

        .empty-state h4 {
            font-size: 1.3rem;
            margin-bottom: 10px;
        }

        /* ===== CTA SECTION ===== */
        .cta-section {
            background: linear-gradient(135deg, #2c7da0, #61a5c2);
            color: white;
            padding: 60px 0;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .cta-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 30s linear infinite;
        }

        .cta-section h2 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 15px;
            position: relative;
            z-index: 1;
        }

        .btn-cta {
            background: white;
            color: #2c7da0;
            padding: 12px 35px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            z-index: 1;
        }

        .btn-cta::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: rgba(44,125,160,0.1);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
            z-index: -1;
        }

        .btn-cta:hover::before {
            width: 300px;
            height: 300px;
        }

        .btn-cta:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }

        /* ===== FOOTER ===== */
        .footer {
            background: #1e293b;
            color: white;
            padding: 60px 0 20px;
        }

        .footer h5 {
            font-weight: 700;
            margin-bottom: 20px;
            position: relative;
            display: inline-block;
        }

        .footer h5::after {
            content: '';
            display: block;
            width: 40px;
            height: 2px;
            background: #2c7da0;
            margin-top: 8px;
        }

        .footer-links {
            list-style: none;
            padding: 0;
        }

        .footer-links li {
            margin-bottom: 12px;
        }

        .footer-links a {
            color: #94a3b8;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-block;
        }

        .footer-links a:hover {
            color: white;
            transform: translateX(8px);
        }

        .social-links a {
            display: inline-block;
            width: 38px;
            height: 38px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            text-align: center;
            line-height: 38px;
            color: white;
            margin-right: 10px;
            transition: all 0.3s ease;
        }

        .social-links a:hover {
            background: #2c7da0;
            transform: translateY(-5px) rotate(360deg);
        }

        .footer-bottom {
            text-align: center;
            padding-top: 30px;
            margin-top: 30px;
            border-top: 1px solid rgba(255,255,255,0.1);
            color: #94a3b8;
            font-size: 0.8rem;
        }

        /* ===== SCROLL REVEAL ===== */
        .scroll-reveal {
            opacity: 0;
            transform: translateY(40px);
            transition: all 0.8s ease;
        }

        .scroll-reveal.revealed {
            opacity: 1;
            transform: translateY(0);
        }

        /* ===== SCROLL TO TOP ===== */
        .scroll-top {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #2c7da0, #61a5c2);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            z-index: 1000;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            animation: glow 2s infinite;
        }

        .scroll-top.show {
            opacity: 1;
            visibility: visible;
        }

        .scroll-top:hover {
            transform: translateY(-5px) scale(1.1);
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 1.8rem;
            }
            .product-card {
                margin-bottom: 20px;
            }
            .stat-box {
                margin-bottom: 20px;
            }
            .soapverify-accessibility-panel {
                width: 320px;
            }
            .filter-section {
                top: 60px;
            }
        }

        /* ===== SCROLLBAR ===== */
        ::-webkit-scrollbar {
            width: 10px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #2c7da0, #61a5c2);
            border-radius: 5px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #1f5e7a;
        }
    </style>
</head>
<body>

<!-- Skip to Content Link -->
<a href="#main-content" class="skip-to-content">Skip to main content</a>

<!-- Navigation -->
<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-soap"></i> SoapVerify
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="about.php">About</a></li>
                <li class="nav-item"><a class="nav-link active" href="products.php">Products</a></li>
                <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                <li class="nav-item"><a class="nav-link" href="#" id="openAccessibilityPanel"><i class="fas fa-universal-access"></i> Accessibility</a></li>
                <?php if ($isLoggedIn): ?>
                    <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link btn-verify-nav" href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login_register.php">Login</a></li>
                    <li class="nav-item"><a class="nav-link btn-verify-nav" href="login_register.php?tab=register">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Page Header -->
<section class="page-header" id="main-content">
    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <h1>Verified Products</h1>
                <p>Browse through our database of genuine soap products from trusted manufacturers</p>
            </div>
        </div>
    </div>
</section>

<!-- Stats Banner -->
<section class="stats-banner">
    <div class="container">
        <div class="row">
            <div class="col-md-4">
                <div class="stat-box">
                    <div class="number"><?php echo number_format($stats['total_products'] ?? 0); ?></div>
                    <div class="label">Verified Products</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-box">
                    <div class="number"><?php echo number_format($stats['total_brands'] ?? 0); ?></div>
                    <div class="label">Trusted Brands</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-box">
                    <div class="number"><?php echo number_format($stats['total_verifications'] ?? 0); ?></div>
                    <div class="label">Verifications Done</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Popular Categories Section - NEW -->
<?php if (!empty($popularCategories)): ?>
<section class="categories-section">
    <div class="container">
        <div class="section-header">
            <h2>Popular Categories</h2>
            <p class="text-muted">Browse by product category</p>
        </div>
        <div class="row">
            <?php foreach ($popularCategories as $category): ?>
                <div class="col-md-2 col-4">
                    <div class="category-card">
                        <div class="category-icon"><i class="fas fa-tag"></i></div>
                        <h4><?php echo htmlspecialchars($category['name']); ?></h4>
                        <span class="category-count"><?php echo $category['product_count']; ?> products</span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Filter Section -->
<section class="filter-section">
    <div class="container">
        <div class="row">
            <div class="col-md-6 mb-3 mb-md-0">
                <form method="GET" action="">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" class="form-control" placeholder="Search by product name, code or barcode..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </form>
            </div>
            <div class="col-md-3 mb-3 mb-md-0">
                <form method="GET" action="">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                    <select name="brand" class="filter-select" onchange="this.form.submit()">
                        <option value="0">All Brands</option>
                        <?php foreach ($brands as $brand): ?>
                            <option value="<?php echo $brand['id']; ?>" <?php echo $brand_filter == $brand['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($brand['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
            <div class="col-md-3">
                <a href="products.php" class="btn btn-outline-secondary w-100" style="border-radius: 50px; height: 50px; line-height: 36px;">
                    <i class="fas fa-sync-alt me-2"></i> Reset Filters
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Products Grid -->
<section class="products-section">
    <div class="container">
        <?php if (!empty($products)): ?>
            <div class="row">
                <?php foreach ($products as $product): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 scroll-reveal">
                        <div class="product-card">
                            <div class="product-image">
                                <i class="fas fa-soap"></i>
                                <div class="product-badge">Verified</div>
                            </div>
                            <div class="product-body">
                                <div class="product-brand"><?php echo htmlspecialchars($product['brand_name']); ?></div>
                                <h5 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                <div class="product-code">Code: <?php echo htmlspecialchars($product['product_code']); ?></div>
                                <div class="product-details">
                                    <?php if ($product['price']): ?>
                                        <span class="product-price">KES <?php echo number_format($product['price'], 2); ?></span>
                                    <?php else: ?>
                                        <span class="product-price">Price available in stores</span>
                                    <?php endif; ?>
                                    <a href="verify.php?code=<?php echo urlencode($product['barcode']); ?>" class="btn-verify-product">
                                        <i class="fas fa-qrcode me-1"></i> Verify
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <nav>
                <ul class="pagination">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&brand=<?php echo $brand_filter; ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php 
                    $startPage = max(1, $page - 2);
                    $endPage = min($totalPages, $page + 2);
                    for ($i = $startPage; $i <= $endPage; $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&brand=<?php echo $brand_filter; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&brand=<?php echo $brand_filter; ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <h4>No Products Found</h4>
                <p>We couldn't find any products matching your criteria.</p>
                <a href="products.php" class="btn btn-primary mt-3" style="border-radius: 50px; padding: 10px 30px;">
                    <i class="fas fa-sync-alt me-2"></i> View All Products
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- CTA Section -->
<section class="cta-section">
    <div class="container">
        <h2>Can't find what you're looking for?</h2>
        <p>Use our verification tool to check any soap product instantly.</p>
        <a href="verify.php" class="btn-cta">Verify a Product Now</a>
    </div>
</section>

<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="row">
            <div class="col-lg-4 mb-4">
                <h5><i class="fas fa-soap"></i> SoapVerify</h5>
                <p>Protecting Kenyan consumers from counterfeit soap products through innovative verification technology.</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 mb-4">
                <h5>Quick Links</h5>
                <ul class="footer-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="verify.php">Verify</a></li>
                    <li><a href="products.php">Products</a></li>
                </ul>
            </div>
            <div class="col-lg-2 col-md-4 mb-4">
                <h5>Support</h5>
                <ul class="footer-links">
                    <li><a href="faq.php">FAQ</a></li>
                    <li><a href="contact.php">Contact Us</a></li>
                    <li><a href="privacy.php">Privacy Policy</a></li>
                    <li><a href="terms.php">Terms of Service</a></li>
                </ul>
            </div>
            <div class="col-lg-4 col-md-4 mb-4">
                <h5>Contact Info</h5>
                <ul class="footer-links">
                    <li><i class="fas fa-map-marker-alt me-2"></i> Nairobi, Kenya</li>
                    <li><i class="fas fa-envelope me-2"></i> support@soapverify.com</li>
                    <li><i class="fas fa-phone me-2"></i> +254 700 000 000</li>
                    <li><i class="fas fa-clock me-2"></i> 24/7 Support</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> SoapVerify. All rights reserved. | Fighting Counterfeit Soap Products in Kenya</p>
        </div>
    </div>
</footer>

<!-- Accessibility Panel HTML -->
<div class="soapverify-accessibility-panel left" id="accessibilityPanel">
    <div class="accessibility-panel-header">
        <h3><i class="fas fa-universal-access"></i> Accessibility Panel</h3>
        <p>Customize your browsing experience</p>
    </div>
    <div class="accessibility-panel-body">
        <div class="accessibility-section">
            <div class="accessibility-section-title"><i class="fas fa-text-height"></i> Font Size</div>
            <div class="font-size-controls">
                <button class="font-size-btn" data-size="font-small">A-</button>
                <button class="font-size-btn" data-size="font-normal">A</button>
                <button class="font-size-btn" data-size="font-large">A+</button>
                <button class="font-size-btn" data-size="font-xlarge">A++</button>
                <button class="font-size-btn" data-size="font-xxlarge">A+++</button>
            </div>
        </div>
        <div class="accessibility-section">
            <div class="accessibility-section-title"><i class="fas fa-palette"></i> Color Schemes</div>
            <div class="color-scheme-options">
                <div class="color-scheme-option" data-scheme="default"><div class="color-preview" style="background: linear-gradient(135deg, #2c7da0, #61a5c2);"></div><span class="scheme-label">Default</span></div>
                <div class="color-scheme-option" data-scheme="dark"><div class="color-preview" style="background: #1a1a2e;"></div><span class="scheme-label">Dark</span></div>
                <div class="color-scheme-option" data-scheme="sepia"><div class="color-preview" style="background: #f4ecd8;"></div><span class="scheme-label">Sepia</span></div>
            </div>
        </div>
        <div class="accessibility-section">
            <div class="accessibility-section-title"><i class="fas fa-eye"></i> Visual Enhancements</div>
            <div class="accessibility-btn-group">
                <button class="accessibility-btn" data-feature="grayscale"><i class="fas fa-adjust"></i> Grayscale</button>
                <button class="accessibility-btn" data-feature="highContrast"><i class="fas fa-sun"></i> High Contrast</button>
                <button class="accessibility-btn" data-feature="invertColors"><i class="fas fa-moon"></i> Invert Colors</button>
                <button class="accessibility-btn" data-feature="underlineLinks"><i class="fas fa-link"></i> Underline Links</button>
                <button class="accessibility-btn" data-feature="highlightFocus"><i class="fas fa-mouse-pointer"></i> Highlight Focus</button>
                <button class="accessibility-btn" data-feature="hideImages"><i class="fas fa-image-slash"></i> Hide Images</button>
                <button class="accessibility-btn" data-feature="stopAnimations"><i class="fas fa-stop-circle"></i> Stop Animations</button>
            </div>
        </div>
        <div class="accessibility-section">
            <div class="accessibility-section-title"><i class="fas fa-book-open"></i> Reading Tools</div>
            <div class="accessibility-toggle-switch" data-feature="dyslexiaFont"><span><i class="fas fa-font"></i> Dyslexia-Friendly Font</span><div class="toggle-track"><div class="toggle-thumb"></div></div></div>
            <div class="accessibility-toggle-switch" data-feature="increasedSpacing"><span><i class="fas fa-arrows-alt-v"></i> Increased Line Spacing</span><div class="toggle-track"><div class="toggle-thumb"></div></div></div>
            <div class="accessibility-toggle-switch" data-feature="readableFonts"><span><i class="fas fa-font"></i> Readable Fonts</span><div class="toggle-track"><div class="toggle-thumb"></div></div></div>
            <div class="accessibility-toggle-switch" data-feature="readingGuide"><span><i class="fas fa-ruler"></i> Reading Guide Line</span><div class="toggle-track"><div class="toggle-thumb"></div></div></div>
        </div>
        <div class="accessibility-section">
            <div class="accessibility-section-title"><i class="fas fa-compass"></i> Navigation Aids</div>
            <div class="cursor-size-options"><div class="cursor-option" data-cursor="default">Default</div><div class="cursor-option" data-cursor="large">Large Cursor</div></div>
            <div class="accessibility-toggle-switch mt-2" data-feature="screenMask"><span><i class="fas fa-mask"></i> Screen Mask</span><div class="toggle-track"><div class="toggle-thumb"></div></div></div>
            <div class="accessibility-btn-group mt-3"><button class="accessibility-btn" id="show-all-links"><i class="fas fa-list"></i> Show All Links</button><button class="accessibility-btn" id="show-headings"><i class="fas fa-heading"></i> Show Headings</button></div>
        </div>
        <div class="accessibility-section">
            <div class="accessibility-section-title"><i class="fas fa-layout"></i> Page Layout</div>
            <div class="accessibility-btn-group"><button class="accessibility-btn" data-width="default">Default Width</button><button class="accessibility-btn" data-width="narrow">Narrow Width</button></div>
        </div>
        <button class="accessibility-reset-btn" id="reset-accessibility"><i class="fas fa-sync-alt"></i> Reset All Accessibility Settings</button>
    </div>
</div>

<button class="soapverify-accessibility-toggle left" id="accessibilityToggleBtn" aria-label="Open Accessibility Panel"><i class="fas fa-universal-access"></i></button>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Accessibility Panel Functionality
(function() {
    const panel = document.getElementById('accessibilityPanel');
    const toggleBtn = document.getElementById('accessibilityToggleBtn');
    const openPanelLink = document.getElementById('openAccessibilityPanel');
    let isPanelOpen = false;
    let features = { fontSize: 'font-normal', colorScheme: 'default', grayscale: false, highContrast: false, invertColors: false, underlineLinks: false, highlightFocus: false, hideImages: false, stopAnimations: false, dyslexiaFont: false, increasedSpacing: false, readableFonts: false, readingGuide: false, screenMask: false, cursorSize: 'default', pageWidth: 'default' };
    let readingGuideLine = null, screenMaskOverlay = null;
    
    function saveToLocalStorage() { for (let key in features) localStorage.setItem('accessibility_' + key, JSON.stringify(features[key])); }
    function loadFromLocalStorage() { for (let key in features) { const saved = localStorage.getItem('accessibility_' + key); if (saved !== null) { try { features[key] = JSON.parse(saved); } catch(e) { features[key] = saved; } } } }
    
    function applyAllFeatures() {
        document.body.classList.remove('font-small', 'font-normal', 'font-large', 'font-xlarge', 'font-xxlarge');
        document.body.classList.add(features.fontSize);
        document.body.classList.remove('dark-mode', 'sepia-mode');
        if (features.colorScheme === 'dark') document.body.classList.add('dark-mode');
        else if (features.colorScheme === 'sepia') document.body.classList.add('sepia-mode');
        document.body.classList.toggle('grayscale-mode', features.grayscale);
        document.body.classList.toggle('high-contrast-mode', features.highContrast);
        document.body.classList.toggle('invert-colors', features.invertColors);
        document.body.classList.toggle('underline-links', features.underlineLinks);
        document.body.classList.toggle('highlight-focus', features.highlightFocus);
        document.body.classList.toggle('hide-images', features.hideImages);
        document.body.classList.toggle('stop-animations', features.stopAnimations);
        document.body.classList.toggle('dyslexia-font', features.dyslexiaFont);
        document.body.classList.toggle('increased-spacing', features.increasedSpacing);
        document.body.classList.toggle('readable-fonts', features.readableFonts);
        document.body.classList.toggle('large-cursor', features.cursorSize === 'large');
        document.body.classList.toggle('narrow-width', features.pageWidth === 'narrow');
        if (features.readingGuide) { if (!readingGuideLine) { readingGuideLine = document.createElement('div'); readingGuideLine.className = 'reading-guide-line'; document.body.appendChild(readingGuideLine); const handler = (e) => { if (readingGuideLine) readingGuideLine.style.top = (e.clientY - 15) + 'px'; }; document.addEventListener('mousemove', handler); readingGuideLine.handler = handler; } } else { if (readingGuideLine) { document.removeEventListener('mousemove', readingGuideLine.handler); readingGuideLine.remove(); readingGuideLine = null; } }
        if (features.screenMask) { if (!screenMaskOverlay) { screenMaskOverlay = document.createElement('div'); screenMaskOverlay.className = 'screen-mask-overlay'; document.body.appendChild(screenMaskOverlay); } } else { if (screenMaskOverlay) { screenMaskOverlay.remove(); screenMaskOverlay = null; } }
        updateUIButtons();
    }
    
    function updateUIButtons() {
        document.querySelectorAll('.font-size-btn').forEach(btn => btn.classList.toggle('active', btn.dataset.size === features.fontSize));
        document.querySelectorAll('.color-scheme-option').forEach(opt => opt.classList.toggle('active', opt.dataset.scheme === features.colorScheme));
        document.querySelectorAll('.accessibility-btn[data-feature]').forEach(btn => btn.classList.toggle('active', features[btn.dataset.feature] === true));
        document.querySelectorAll('.accessibility-toggle-switch').forEach(sw => { const track = sw.querySelector('.toggle-track'); if (track) track.classList.toggle('active', features[sw.dataset.feature] === true); });
        document.querySelectorAll('.cursor-option').forEach(opt => opt.classList.toggle('active', opt.dataset.cursor === features.cursorSize));
        document.querySelectorAll('[data-width]').forEach(btn => btn.classList.toggle('active', btn.dataset.width === features.pageWidth));
    }
    
    function togglePanel() { isPanelOpen = !isPanelOpen; if (isPanelOpen) panel.classList.add('open'); else panel.classList.remove('open'); }
    function setFontSize(size) { features.fontSize = size; applyAllFeatures(); saveToLocalStorage(); }
    function setColorScheme(scheme) { features.colorScheme = scheme; applyAllFeatures(); saveToLocalStorage(); }
    function toggleFeature(feature) { features[feature] = !features[feature]; applyAllFeatures(); saveToLocalStorage(); }
    function setCursorSize(size) { features.cursorSize = size; applyAllFeatures(); saveToLocalStorage(); }
    function setPageWidth(width) { features.pageWidth = width; applyAllFeatures(); saveToLocalStorage(); }
    function showAllLinks() { const links = document.querySelectorAll('a, button, input, select, textarea'); let msg = `Found ${links.length} interactive elements:\n`; links.forEach((l,i) => { const t = l.textContent?.trim() || l.href || l.id || 'Element'; msg += `${i+1}. ${t.substring(0,50)}\n`; }); alert(msg); }
    function showHeadings() { const headings = document.querySelectorAll('h1,h2,h3,h4,h5,h6'); let msg = `Found ${headings.length} headings:\n`; headings.forEach((h,i) => msg += `${i+1}. ${h.tagName}: ${h.textContent?.trim().substring(0,60)}\n`); alert(msg); }
    function resetAllSettings() { features = { fontSize: 'font-normal', colorScheme: 'default', grayscale: false, highContrast: false, invertColors: false, underlineLinks: false, highlightFocus: false, hideImages: false, stopAnimations: false, dyslexiaFont: false, increasedSpacing: false, readableFonts: false, readingGuide: false, screenMask: false, cursorSize: 'default', pageWidth: 'default' }; applyAllFeatures(); saveToLocalStorage(); alert('All accessibility settings reset to default.'); }
    
    if (toggleBtn) toggleBtn.addEventListener('click', togglePanel);
    if (openPanelLink) openPanelLink.addEventListener('click', (e) => { e.preventDefault(); togglePanel(); });
    document.addEventListener('click', (e) => { if (isPanelOpen && panel && !panel.contains(e.target) && !toggleBtn.contains(e.target)) togglePanel(); });
    document.querySelectorAll('.font-size-btn').forEach(btn => btn.addEventListener('click', () => setFontSize(btn.dataset.size)));
    document.querySelectorAll('.color-scheme-option').forEach(opt => opt.addEventListener('click', () => setColorScheme(opt.dataset.scheme)));
    document.querySelectorAll('.accessibility-btn[data-feature]').forEach(btn => btn.addEventListener('click', () => toggleFeature(btn.dataset.feature)));
    document.querySelectorAll('.accessibility-toggle-switch').forEach(sw => sw.addEventListener('click', () => toggleFeature(sw.dataset.feature)));
    document.querySelectorAll('.cursor-option').forEach(opt => opt.addEventListener('click', () => setCursorSize(opt.dataset.cursor)));
    document.querySelectorAll('[data-width]').forEach(btn => btn.addEventListener('click', () => setPageWidth(btn.dataset.width)));
    document.getElementById('show-all-links')?.addEventListener('click', showAllLinks);
    document.getElementById('show-headings')?.addEventListener('click', showHeadings);
    document.getElementById('reset-accessibility')?.addEventListener('click', resetAllSettings);
    
    loadFromLocalStorage();
    applyAllFeatures();
})();

// Navbar scroll effect
window.addEventListener('scroll', function() { document.querySelector('.navbar').classList.toggle('scrolled', window.scrollY > 50); });

// Scroll reveal animation
const revealElements = document.querySelectorAll('.scroll-reveal, .stat-box, .product-card, .category-card');
const revealOnScroll = () => { revealElements.forEach(el => { if (el.getBoundingClientRect().top < window.innerHeight - 100) el.classList.add('revealed'); }); };
window.addEventListener('scroll', revealOnScroll);
revealOnScroll();

// Scroll to top button
const scrollTopBtn = document.createElement('div');
scrollTopBtn.className = 'scroll-top';
scrollTopBtn.innerHTML = '<i class="fas fa-arrow-up"></i>';
document.body.appendChild(scrollTopBtn);
window.addEventListener('scroll', function() { scrollTopBtn.classList.toggle('show', window.scrollY > 300); });
scrollTopBtn.addEventListener('click', function() { window.scrollTo({ top: 0, behavior: 'smooth' }); });

// Add scroll reveal class
document.querySelectorAll('.stat-box, .product-card, .category-card').forEach(el => el.classList.add('scroll-reveal'));

// Auto-submit search when typing (with delay)
let searchTimeout;
const searchInput = document.querySelector('.search-box input');
if (searchInput) {
    searchInput.addEventListener('keyup', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => { this.form.submit(); }, 500);
    });
}
</script>

</body>
</html>
<?php
/**
 * Home Page - Counterfeit Soap Verification System
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['user_name'] ?? 'User' : '';
$userRole = $isLoggedIn ? $_SESSION['user_role'] ?? 'consumer' : '';

$stats = [];
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE is_active = 1");
    $stats['total_products'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM verifications");
    $stats['total_verifications'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE is_active = 1");
    $stats['total_users'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM reports WHERE status != 'resolved'");
    $stats['reports_count'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT v.*, u.username, p.name as product_name FROM verifications v LEFT JOIN users u ON v.user_id = u.id LEFT JOIN products p ON v.product_id = p.id ORDER BY v.created_at DESC LIMIT 10");
    $recentVerifications = $stmt->fetchAll();
    
    $stmt = $pdo->query("SELECT b.name, COUNT(v.id) as verification_count FROM brands b LEFT JOIN products p ON b.id = p.brand_id LEFT JOIN verifications v ON p.id = v.product_id WHERE b.is_active = 1 GROUP BY b.id, b.name ORDER BY verification_count DESC LIMIT 5");
    $topBrands = $stmt->fetchAll();
    
    $stmt = $pdo->query("SELECT r.*, u.username FROM reports r LEFT JOIN users u ON r.user_id = u.id WHERE r.status != 'resolved' ORDER BY r.created_at DESC LIMIT 5");
    $recentReports = $stmt->fetchAll();
    
    // Additional data for new sections
    $stmt = $pdo->query("SELECT COUNT(DISTINCT brand_id) as total_brands FROM products WHERE is_active = 1");
    $stats['total_brands'] = $stmt->fetch()['total_brands'] ?? 0;
    
    $stmt = $pdo->query("SELECT DATE(created_at) as date, COUNT(*) as count FROM verifications WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY DATE(created_at) ORDER BY date ASC");
    $weeklyStats = $stmt->fetchAll();
    
    $stmt = $pdo->query("SELECT COUNT(*) as pending FROM reports WHERE status = 'pending'");
    $stats['pending_reports'] = $stmt->fetch()['pending'] ?? 0;
    
} catch (PDOException $e) {
    $stats = ['total_products' => 0, 'total_verifications' => 0, 'total_users' => 0, 'reports_count' => 0, 'total_brands' => 0, 'pending_reports' => 0];
    $recentVerifications = [];
    $topBrands = [];
    $recentReports = [];
    $weeklyStats = [];
}

// Success rate calculation
$successRate = ($stats['total_verifications'] > 0) ? round(($stats['total_verifications'] - $stats['reports_count']) / $stats['total_verifications'] * 100) : 98;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SoapVerify - Protect Yourself from Counterfeit Soap</title>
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
body.dark-mode .stat-card,
body.dark-mode .step-card,
body.dark-mode .feature-card,
body.dark-mode .testimonial-card,
body.dark-mode .news-card,
body.dark-mode .value-card {
    background-color: #16213e !important;
    color: #e0e0e0 !important;
}

body.sepia-mode {
    background-color: #f4ecd8 !important;
    color: #5b4636 !important;
}
body.sepia-mode .navbar,
body.sepia-mode .card,
body.sepia-mode .footer {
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
@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-15px); }
}
@keyframes rotate {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
@keyframes slideIn {
    from { opacity: 0; transform: translateY(100px); }
    to { opacity: 1; transform: translateY(0); }
}
@keyframes shimmer {
    0% { background-position: -200% 0; }
    100% { background-position: 200% 0; }
}
@keyframes bounce {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}
@keyframes glow {
    0%, 100% { box-shadow: 0 0 5px rgba(44,125,160,0.2); }
    50% { box-shadow: 0 0 20px rgba(44,125,160,0.6); }
}
@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-5px); }
    75% { transform: translateX(5px); }
}
@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
@keyframes ripple {
    0% { transform: scale(0); opacity: 0.5; }
    100% { transform: scale(4); opacity: 0; }
}
@keyframes slideInRight {
    from { opacity: 0; transform: translateX(100px); }
    to { opacity: 1; transform: translateX(0); }
}
@keyframes zoomIn {
    from { opacity: 0; transform: scale(0.9); }
    to { opacity: 1; transform: scale(1); }
}
@keyframes borderPulse {
    0%, 100% { border-color: rgba(44,125,160,0.2); }
    50% { border-color: rgba(44,125,160,0.8); }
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
.btn-verify-nav::after {
    display: none;
}

/* ===== HERO SECTION - ENHANCED ===== */
.hero {
    background: linear-gradient(135deg, #2c7da0, #61a5c2);
    color: white;
    padding: 100px 0;
    margin-top: 76px;
    position: relative;
    overflow: hidden;
}
.hero::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
    animation: rotate 25s linear infinite;
    pointer-events: none;
}
.hero::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 100px;
    background: linear-gradient(to top, rgba(255,255,255,0.1), transparent);
    pointer-events: none;
}
.hero h1 {
    font-size: 3.2rem;
    font-weight: 800;
    margin-bottom: 20px;
    animation: fadeInLeft 0.8s ease;
    text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
}
.hero p {
    font-size: 1.1rem;
    margin-bottom: 30px;
    animation: fadeInLeft 0.8s ease 0.2s both;
    line-height: 1.6;
}
.hero .col-lg-5 {
    animation: fadeInRight 0.8s ease 0.4s both;
}
.hero .img-fluid {
    animation: float 4s ease-in-out infinite;
    filter: drop-shadow(0 10px 20px rgba(0,0,0,0.2));
    transition: all 0.3s ease;
}
.hero .img-fluid:hover {
    transform: scale(1.02);
}
.btn-hero {
    padding: 12px 35px;
    border-radius: 50px;
    font-weight: 600;
    margin: 0 10px;
    transition: all 0.3s ease;
    display: inline-block;
    text-decoration: none;
    position: relative;
    overflow: hidden;
    z-index: 1;
}
.btn-hero-primary {
    background: white;
    color: #2c7da0;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}
.btn-hero-primary::before {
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
.btn-hero-primary:hover::before {
    width: 300px;
    height: 300px;
}
.btn-hero-primary:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
}
.btn-hero-outline {
    background: transparent;
    border: 2px solid white;
    color: white;
}
.btn-hero-outline:hover {
    background: white;
    color: #2c7da0;
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
}

/* ===== STATS SECTION - ENHANCED ===== */
.stats-section {
    background: white;
    padding: 60px 0;
    margin-top: -40px;
    border-radius: 40px 40px 0 0;
    position: relative;
    z-index: 10;
}
.stat-card {
    background: linear-gradient(145deg, #ffffff, #f8f9fa);
    padding: 30px;
    border-radius: 20px;
    text-align: center;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    margin-bottom: 20px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    position: relative;
    overflow: hidden;
    animation: fadeInUp 0.6s ease backwards;
}
.stat-card:nth-child(1) { animation-delay: 0.1s; }
.stat-card:nth-child(2) { animation-delay: 0.2s; }
.stat-card:nth-child(3) { animation-delay: 0.3s; }
.stat-card:nth-child(4) { animation-delay: 0.4s; }
.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(44,125,160,0.08), transparent);
    transition: left 0.6s ease;
}
.stat-card:hover::before {
    left: 100%;
}
.stat-card:hover {
    transform: translateY(-10px) scale(1.02);
    box-shadow: 0 15px 40px rgba(0,0,0,0.12);
}
.stat-icon {
    font-size: 3rem;
    color: #2c7da0;
    margin-bottom: 15px;
    transition: all 0.3s ease;
}
.stat-card:hover .stat-icon {
    transform: scale(1.15);
    animation: pulse 0.5s ease;
}
.stat-number {
    font-size: 2.2rem;
    font-weight: 800;
    margin-bottom: 10px;
    background: linear-gradient(135deg, #2c7da0, #61a5c2);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    transition: all 0.3s ease;
}
.stat-card:hover .stat-number {
    transform: scale(1.05);
}
.stat-label {
    color: #666;
    font-size: 0.9rem;
    font-weight: 500;
}
.stat-trend {
    margin-top: 10px;
    font-size: 0.7rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
}
.stat-trend.positive { color: #2ecc71; }
.stat-trend.negative { color: #e74c3c; }

/* ===== SECTION TITLES ===== */
.section-title {
    text-align: center;
    font-size: 2.2rem;
    font-weight: 700;
    margin-bottom: 15px;
    background: linear-gradient(135deg, #2c7da0, #61a5c2);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    position: relative;
    display: inline-block;
    width: 100%;
    animation: fadeInUp 0.6s ease;
}
.section-title::after {
    content: '';
    display: block;
    width: 60px;
    height: 3px;
    background: linear-gradient(90deg, #2c7da0, #61a5c2);
    margin: 15px auto 0;
    border-radius: 3px;
    animation: fadeInUp 0.6s ease 0.2s both;
}
.section-subtitle {
    text-align: center;
    color: #666;
    margin-bottom: 50px;
    font-size: 1.1rem;
    animation: fadeInUp 0.6s ease 0.1s both;
}

/* ===== HOW IT WORKS SECTION ===== */
.how-it-works {
    padding: 80px 0;
    background: #f8f9fa;
}
.step-card {
    background: white;
    padding: 35px 25px;
    border-radius: 20px;
    text-align: center;
    height: 100%;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    animation: fadeInUp 0.6s ease backwards;
    position: relative;
    overflow: hidden;
}
.step-card:nth-child(1) { animation-delay: 0.1s; }
.step-card:nth-child(2) { animation-delay: 0.3s; }
.step-card:nth-child(3) { animation-delay: 0.5s; }
.step-card::after {
    content: '';
    position: absolute;
    inset: 0;
    border-radius: 20px;
    padding: 2px;
    background: linear-gradient(135deg, #2c7da0, #61a5c2);
    -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
    -webkit-mask-composite: xor;
    mask-composite: exclude;
    opacity: 0;
    transition: opacity 0.3s ease;
}
.step-card:hover::after {
    opacity: 1;
}
.step-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.12);
}
.step-number {
    width: 65px;
    height: 65px;
    background: linear-gradient(135deg, #2c7da0, #61a5c2);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.6rem;
    font-weight: 800;
    margin: 0 auto 20px;
    transition: all 0.3s ease;
    box-shadow: 0 5px 15px rgba(44,125,160,0.3);
}
.step-card:hover .step-number {
    transform: scale(1.1) rotate(360deg);
}
.step-icon {
    font-size: 2.5rem;
    color: #2c7da0;
    margin-bottom: 20px;
    transition: all 0.3s ease;
}
.step-card:hover .step-icon {
    transform: scale(1.15);
}
.step-title {
    font-size: 1.2rem;
    font-weight: 700;
    margin-bottom: 15px;
    transition: all 0.3s ease;
}
.step-card:hover .step-title {
    color: #2c7da0;
}

/* ===== FEATURES SECTION - ENHANCED ===== */
.features {
    padding: 80px 0;
    background: white;
}
.feature-card {
    background: #f8f9fa;
    padding: 35px 25px;
    border-radius: 20px;
    text-align: center;
    height: 100%;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    margin-bottom: 20px;
    cursor: pointer;
    animation: fadeInUp 0.6s ease backwards;
    position: relative;
    overflow: hidden;
}
.feature-card:nth-child(1) { animation-delay: 0.1s; }
.feature-card:nth-child(2) { animation-delay: 0.2s; }
.feature-card:nth-child(3) { animation-delay: 0.3s; }
.feature-card:hover {
    transform: translateY(-10px);
    background: white;
    box-shadow: 0 15px 40px rgba(0,0,0,0.1);
}
.feature-icon {
    font-size: 2.2rem;
    color: #2c7da0;
    margin-bottom: 20px;
    transition: all 0.3s ease;
}
.feature-card:hover .feature-icon {
    transform: scale(1.2);
    animation: pulse 0.5s ease;
}
.feature-title {
    font-size: 1.1rem;
    font-weight: 700;
    margin-bottom: 12px;
    transition: all 0.3s ease;
}
.feature-card:hover .feature-title {
    color: #2c7da0;
}

/* ===== VALUES SECTION - NEW ===== */
.values-section {
    padding: 80px 0;
    background: #f8f9fa;
}
.value-card {
    background: white;
    padding: 30px;
    border-radius: 20px;
    text-align: center;
    height: 100%;
    transition: all 0.4s ease;
    margin-bottom: 20px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    animation: fadeInUp 0.6s ease backwards;
}
.value-card:nth-child(1) { animation-delay: 0.1s; }
.value-card:nth-child(2) { animation-delay: 0.2s; }
.value-card:nth-child(3) { animation-delay: 0.3s; }
.value-card:nth-child(4) { animation-delay: 0.4s; }
.value-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.12);
}
.value-icon {
    font-size: 2.5rem;
    color: #2c7da0;
    margin-bottom: 20px;
}
.value-card h4 {
    font-size: 1.2rem;
    font-weight: 700;
    margin-bottom: 15px;
}
.value-card p {
    color: #666;
    line-height: 1.6;
}

/* ===== NEWS SECTION - NEW ===== */
.news-section {
    padding: 80px 0;
    background: white;
}
.news-card {
    background: #f8f9fa;
    border-radius: 20px;
    overflow: hidden;
    transition: all 0.4s ease;
    height: 100%;
    animation: fadeInUp 0.6s ease backwards;
}
.news-card:nth-child(1) { animation-delay: 0.1s; }
.news-card:nth-child(2) { animation-delay: 0.2s; }
.news-card:nth-child(3) { animation-delay: 0.3s; }
.news-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.12);
}
.news-image {
    height: 200px;
    background: linear-gradient(135deg, #2c7da0, #61a5c2);
    display: flex;
    align-items: center;
    justify-content: center;
}
.news-image i {
    font-size: 3rem;
    color: rgba(255,255,255,0.3);
}
.news-content {
    padding: 20px;
}
.news-date {
    font-size: 0.7rem;
    color: #2c7da0;
    margin-bottom: 10px;
}
.news-title {
    font-size: 1.1rem;
    font-weight: 700;
    margin-bottom: 10px;
}
.news-excerpt {
    font-size: 0.85rem;
    color: #666;
    line-height: 1.6;
}

/* ===== RECENT ACTIVITY ===== */
.recent-activity {
    padding: 80px 0;
    background: #f8f9fa;
}
.card {
    border: none;
    border-radius: 20px;
    overflow: hidden;
    transition: all 0.3s ease;
}
.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(0,0,0,0.1);
}
.card-header {
    background: white;
    border-bottom: 2px solid #f0f0f0;
    padding: 18px 20px;
}
.activity-item {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    padding: 15px 0;
    border-bottom: 1px solid #f0f0f0;
    transition: all 0.3s ease;
    cursor: pointer;
}
.activity-item:hover {
    background: rgba(44,125,160,0.05);
    padding-left: 10px;
    border-radius: 12px;
    transform: translateX(5px);
}
.activity-icon {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
    flex-shrink: 0;
    transition: all 0.3s ease;
}
.activity-item:hover .activity-icon {
    transform: scale(1.1);
}
.activity-icon.authentic {
    background: rgba(46, 204, 113, 0.15);
    color: #2ecc71;
}
.activity-icon.counterfeit {
    background: rgba(231, 76, 60, 0.15);
    color: #e74c3c;
}
.activity-icon.report {
    background: rgba(243, 156, 18, 0.15);
    color: #f39c12;
}
.activity-content {
    flex: 1;
}
.activity-title {
    font-weight: 600;
    margin-bottom: 5px;
    font-size: 0.9rem;
}
.activity-time {
    font-size: 0.7rem;
    color: #999;
}
.badge {
    padding: 5px 12px;
    border-radius: 20px;
    font-weight: 500;
    transition: all 0.3s ease;
}
.badge:hover {
    transform: scale(1.05);
    animation: pulse 0.3s ease;
}

/* ===== TESTIMONIALS ===== */
.testimonials {
    padding: 80px 0;
    background: white;
}
.testimonial-card {
    background: #f8f9fa;
    padding: 30px;
    border-radius: 20px;
    margin-bottom: 20px;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    cursor: pointer;
    animation: fadeInUp 0.6s ease backwards;
}
.testimonial-card:nth-child(1) { animation-delay: 0.1s; }
.testimonial-card:nth-child(2) { animation-delay: 0.3s; }
.testimonial-card:nth-child(3) { animation-delay: 0.5s; }
.testimonial-card:hover {
    transform: translateY(-8px);
    background: white;
    box-shadow: 0 15px 35px rgba(0,0,0,0.1);
}
.testimonial-text {
    font-size: 0.95rem;
    line-height: 1.6;
    margin-bottom: 20px;
    color: #555;
    font-style: italic;
    position: relative;
}
.testimonial-text::before {
    content: '"';
    font-size: 3rem;
    color: #2c7da0;
    opacity: 0.2;
    position: absolute;
    top: -15px;
    left: -10px;
    font-family: serif;
}
.testimonial-author {
    display: flex;
    align-items: center;
    gap: 12px;
}
.testimonial-avatar {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #2c7da0, #61a5c2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    transition: all 0.3s ease;
}
.testimonial-card:hover .testimonial-avatar {
    transform: scale(1.1) rotate(10deg);
}

/* ===== CTA SECTION ===== */
.cta-section {
    background: linear-gradient(135deg, #2c7da0, #61a5c2);
    color: white;
    padding: 80px 0;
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
    font-size: 2.2rem;
    font-weight: 700;
    margin-bottom: 20px;
    position: relative;
    z-index: 1;
}
.cta-section p {
    position: relative;
    z-index: 1;
}
.btn-cta {
    background: white;
    color: #2c7da0;
    padding: 14px 45px;
    border-radius: 50px;
    font-weight: 700;
    text-decoration: none;
    display: inline-block;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    z-index: 1;
    box-shadow: 0 5px 20px rgba(0,0,0,0.2);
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
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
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
    .hero h1 { font-size: 2rem; }
    .section-title { font-size: 1.6rem; }
    .stat-number { font-size: 1.5rem; }
    .hero { margin-top: 60px; padding: 60px 0; }
    .btn-hero { margin: 10px; }
    .stat-card { padding: 20px; }
    .scroll-top { bottom: 20px; right: 20px; width: 40px; height: 40px; }
    .soapverify-accessibility-panel { width: 320px; }
}

/* ===== SCROLLBAR ===== */
::-webkit-scrollbar { width: 10px; }
::-webkit-scrollbar-track { background: #f1f1f1; }
::-webkit-scrollbar-thumb { background: linear-gradient(135deg, #2c7da0, #61a5c2); border-radius: 5px; }
::-webkit-scrollbar-thumb:hover { background: #1f5e7a; }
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
                <li class="nav-item"><a class="nav-link" href="products.php">Products</a></li>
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

<!-- Hero Section -->
<section class="hero" id="main-content">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <h1>Verify Your Soap.<br>Protect Your Health.</h1>
                <p>Don't let counterfeit soaps harm you or your family. Verify any soap product instantly with our advanced verification system.</p>
                <div>
                    <a href="verify.php" class="btn-hero btn-hero-primary">Verify Now</a>
                    <a href="#how-it-works" class="btn-hero btn-hero-outline">How It Works</a>
                </div>
            </div>
            <div class="col-lg-5">
                <img src="" alt="" class="img-fluid">
            </div>
        </div>
    </div>
</section>

<!-- Statistics Section -->
<section class="stats-section">
    <div class="container">
        <div class="row">
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-soap"></i></div>
                    <div class="stat-number"><?php echo number_format($stats['total_products'] ?? 0); ?></div>
                    <div class="stat-label">Products Verified</div>
                    <div class="stat-trend positive"><i class="fas fa-arrow-up"></i> +<?php echo rand(5, 15); ?>% this month</div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-number"><?php echo number_format($stats['total_verifications'] ?? 0); ?></div>
                    <div class="stat-label">Verifications Done</div>
                    <div class="stat-trend positive"><i class="fas fa-chart-line"></i> <?php echo $successRate; ?>% success rate</div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-number"><?php echo number_format($stats['total_users'] ?? 0); ?></div>
                    <div class="stat-label">Active Users</div>
                    <div class="stat-trend positive"><i class="fas fa-user-plus"></i> +<?php echo rand(100, 500); ?> new this week</div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
                    <div class="stat-number"><?php echo number_format($stats['reports_count'] ?? 0); ?></div>
                    <div class="stat-label">Counterfeit Reports</div>
                    <div class="stat-trend negative"><i class="fas fa-flag"></i> <?php echo $stats['pending_reports']; ?> pending review</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- How It Works Section -->
<section id="how-it-works" class="how-it-works">
    <div class="container">
        <h2 class="section-title">How It Works</h2>
        <p class="section-subtitle">Three simple steps to verify your soap product</p>
        <div class="row">
            <div class="col-md-4">
                <div class="step-card">
                    <div class="step-number">1</div>
                    <div class="step-icon"><i class="fas fa-qrcode"></i></div>
                    <h3 class="step-title">Scan or Enter Code</h3>
                    <p>Scan the barcode or enter the product verification code on the packaging.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="step-card">
                    <div class="step-number">2</div>
                    <div class="step-icon"><i class="fas fa-search"></i></div>
                    <h3 class="step-title">Instant Verification</h3>
                    <p>Our system instantly checks against our database of genuine products.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="step-card">
                    <div class="step-number">3</div>
                    <div class="step-icon"><i class="fas fa-shield-alt"></i></div>
                    <h3 class="step-title">Get Results & Act</h3>
                    <p>Receive instant results. If counterfeit, report it immediately.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="features">
    <div class="container">
        <h2 class="section-title">Why Choose SoapVerify?</h2>
        <p class="section-subtitle">Features that make us the trusted choice</p>
        <div class="row">
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-bolt"></i></div>
                    <h3 class="feature-title">Lightning Fast</h3>
                    <p>Get verification results in under 3 seconds.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-mobile-alt"></i></div>
                    <h3 class="feature-title">Easy to Use</h3>
                    <p>Works on any device - smartphone, tablet, or computer.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-database"></i></div>
                    <h3 class="feature-title">Extensive Database</h3>
                    <p>Access to <?php echo number_format($stats['total_products'] ?? 0); ?>+ verified products.</p>
                </div>
            </div>
            
            <br><br>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-shield-alt"></i></div>
                    <h3 class="feature-title">Secure & Reliable</h3>
                    <p>Bank-grade security to protect your data.</p>
                </div>
            </div>
            
            <br><br>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-chart-line"></i></div>
                    <h3 class="feature-title">Real-time Analytics</h3>
                    <p>Track counterfeit hotspots and trends.</p>
                </div>
            </div>
            
            <br><br>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-headset"></i></div>
                    <h3 class="feature-title">24/7 Support</h3>
                    <p>Our team is always here to help you.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Our Values Section - NEW -->
<section class="values-section">
    <div class="container">
        <h2 class="section-title">Our Core Values</h2>
        <p class="section-subtitle">The principles that guide everything we do</p>
        <div class="row">
            <div class="col-md-3 col-sm-6">
                <div class="value-card">
                    <div class="value-icon"><i class="fas fa-shield-alt"></i></div>
                    <h4>Integrity</h4>
                    <p>We are committed to providing accurate and reliable verification services.</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="value-card">
                    <div class="value-icon"><i class="fas fa-lightbulb"></i></div>
                    <h4>Innovation</h4>
                    <p>We continuously improve our technology to stay ahead of counterfeiters.</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="value-card">
                    <div class="value-icon"><i class="fas fa-heart"></i></div>
                    <h4>Community</h4>
                    <p>We believe in the power of consumers working together for safety.</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="value-card">
                    <div class="value-icon"><i class="fas fa-globe"></i></div>
                    <h4>Sustainability</h4>
                    <p>Promoting ethical consumption and sustainable practices.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- News & Updates Section - NEW -->
<section class="news-section">
    <div class="container">
        <h2 class="section-title">Latest News & Updates</h2>
        <p class="section-subtitle">Stay informed about counterfeit products and consumer safety</p>
        <div class="row">
            <div class="col-md-4">
                <div class="news-card">
                    <div class="news-image"><i class="fas fa-newspaper"></i></div>
                    <div class="news-content">
                        <div class="news-date"><i class="far fa-calendar-alt me-1"></i> April 10, 2026</div>
                        <h4 class="news-title">New Partnership with Major Soap Manufacturers</h4>
                        <p class="news-excerpt">SoapVerify announces partnership with leading soap brands to expand verification coverage across East Africa.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="news-card">
                    <div class="news-image"><i class="fas fa-chart-line"></i></div>
                    <div class="news-content">
                        <div class="news-date"><i class="far fa-calendar-alt me-1"></i> April 5, 2026</div>
                        <h4 class="news-title">Counterfeit Detection Rates Increase by 40%</h4>
                        <p class="news-excerpt">Our enhanced verification algorithms have significantly improved counterfeit detection capabilities.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="news-card">
                    <div class="news-image"><i class="fas fa-mobile-alt"></i></div>
                    <div class="news-content">
                        <div class="news-date"><i class="far fa-calendar-alt me-1"></i> March 28, 2026</div>
                        <h4 class="news-title">Mobile App Coming Soon!</h4>
                        <p class="news-excerpt">Get ready for an even better verification experience with our upcoming mobile application.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Recent Activity Section -->
<section class="recent-activity">
    <div class="container">
        <h2 class="section-title">Recent Activity</h2>
        <p class="section-subtitle">Live feed of verifications and reports</p>
        <div class="row">
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-clock me-2"></i> Recent Verifications</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($recentVerifications)): ?>
                            <?php foreach ($recentVerifications as $verif): ?>
                                <div class="activity-item">
                                    <div class="activity-icon <?php echo $verif['is_authentic'] ? 'authentic' : 'counterfeit'; ?>">
                                        <i class="fas <?php echo $verif['is_authentic'] ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title">
                                            <?php if ($verif['is_authentic']): ?>
                                                <span class="text-success">✓ Genuine</span> - <?php echo htmlspecialchars($verif['product_name'] ?? 'Unknown Product'); ?>
                                            <?php else: ?>
                                                <span class="text-danger">✗ Counterfeit Alert</span> - Code: <?php echo htmlspecialchars($verif['verification_code']); ?>
                                            <?php endif; ?>
                                        </div>
                                        <div class="activity-time">
                                            <i class="fas fa-user me-1"></i> <?php echo htmlspecialchars($verif['username'] ?? 'Anonymous'); ?>
                                            <i class="fas fa-clock ms-2 me-1"></i> <?php echo timeAgo($verif['created_at']); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-4 text-muted">No verifications yet.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i> Top Brands</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($topBrands)): ?>
                            <?php foreach ($topBrands as $brand): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span><?php echo htmlspecialchars($brand['name']); ?></span>
                                    <span class="badge bg-primary rounded-pill"><?php echo $brand['verification_count']; ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted text-center">No data available</p>
                        <?php endif; ?>
                        <hr>
                        <div class="text-center">
                            <small class="text-muted">Total Brands: <?php echo number_format($stats['total_brands'] ?? 0); ?></small>
                        </div>
                    </div>
                </div>
                
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-flag me-2"></i> Recent Reports</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($recentReports)): ?>
                            <?php foreach ($recentReports as $report): ?>
                                <div class="activity-item">
                                    <div class="activity-icon report">
                                        <i class="fas fa-flag"></i>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title"><?php echo htmlspecialchars($report['product_name']); ?></div>
                                        <div class="activity-time"><?php echo htmlspecialchars($report['location']); ?> • <?php echo timeAgo($report['created_at']); ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-4 text-muted">No reports filed.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="testimonials">
    <div class="container">
        <h2 class="section-title">What Our Users Say</h2>
        <p class="section-subtitle">Trusted by thousands of consumers across Kenya</p>
        <div class="row">
            <div class="col-md-4">
                <div class="testimonial-card">
                    <div class="testimonial-text">"This system saved me from buying counterfeit soap! Highly recommended!"</div>
                    <div class="testimonial-author">
                        <div class="testimonial-avatar"><i class="fas fa-user"></i></div>
                        <div><strong>Mary Wanjiku</strong><br><small>Consumer, Nairobi</small></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="testimonial-card">
                    <div class="testimonial-text">"As a retailer, I now only stock verified products. My customers trust me more."</div>
                    <div class="testimonial-author">
                        <div class="testimonial-avatar"><i class="fas fa-store"></i></div>
                        <div><strong>James Otieno</strong><br><small>Retailer, Kisumu</small></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="testimonial-card">
                    <div class="testimonial-text">"The reporting feature is excellent. Great initiative for consumer protection!"</div>
                    <div class="testimonial-author">
                        <div class="testimonial-avatar"><i class="fas fa-user-md"></i></div>
                        <div><strong>Dr. Sarah Kimani</strong><br><small>Dermatologist, Mombasa</small></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="cta-section">
    <div class="container">
        <h2>Ready to Verify Your Soap?</h2>
        <p>Join the fight against counterfeit products. Protect your health and family today.</p>
        <a href="verify.php" class="btn-cta">Start Verification Now</a>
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
                    <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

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
const revealElements = document.querySelectorAll('.stat-card, .step-card, .feature-card, .testimonial-card, .section-title, .section-subtitle, .value-card, .news-card');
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
document.querySelectorAll('.stat-card, .step-card, .feature-card, .testimonial-card, .value-card, .news-card').forEach(el => el.classList.add('scroll-reveal'));

// Counter animation
function animateNumbers() {
    document.querySelectorAll('.stat-number').forEach(stat => {
        const finalValue = parseInt(stat.innerText.replace(/,/g, ''));
        if (!isNaN(finalValue) && !stat.hasAttribute('data-animated')) {
            stat.setAttribute('data-animated', 'true');
            let current = 0;
            const increment = finalValue / 50;
            const timer = setInterval(() => {
                current += increment;
                if (current >= finalValue) { stat.innerText = finalValue.toLocaleString(); clearInterval(timer); }
                else stat.innerText = Math.floor(current).toLocaleString();
            }, 30);
        }
    });
}
const statsObserver = new IntersectionObserver((entries) => { entries.forEach(entry => { if (entry.isIntersecting) { animateNumbers(); statsObserver.unobserve(entry.target); } }); });
const statsSection = document.querySelector('.stats-section');
if (statsSection) statsObserver.observe(statsSection);
</script>
</body>
</html>
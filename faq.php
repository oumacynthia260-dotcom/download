<?php
/**
 * FAQ Page - Counterfeit Soap Verification System
 * Frequently Asked Questions
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['user_name'] ?? 'User' : '';
$userRole = $isLoggedIn ? $_SESSION['user_role'] ?? 'consumer' : '';

// Fetch statistics for the page
$stats = [];
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE is_active = 1");
    $stats['total_products'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE is_active = 1");
    $stats['total_users'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM verifications");
    $stats['total_verifications'] = $stmt->fetch()['total'];
    
} catch (PDOException $e) {
    $stats = ['total_products' => 0, 'total_users' => 0, 'total_verifications' => 0];
}

// FAQ Categories
$faqCategories = [
    'general' => ['name' => 'General Questions', 'icon' => 'fa-question-circle'],
    'verification' => ['name' => 'Verification Process', 'icon' => 'fa-qrcode'],
    'security' => ['name' => 'Security & Privacy', 'icon' => 'fa-shield-alt'],
    'reporting' => ['name' => 'Reporting Counterfeits', 'icon' => 'fa-flag'],
    'account' => ['name' => 'Account & Profile', 'icon' => 'fa-user-circle'],
    'technical' => ['name' => 'Technical Support', 'icon' => 'fa-laptop-code']
];

// FAQ Data
$faqs = [
    'general' => [
        ['question' => 'What is SoapVerify?', 
         'answer' => 'SoapVerify is a counterfeit soap verification system that allows consumers to verify the authenticity of soap products by scanning barcodes or entering product codes. Our mission is to protect Kenyan consumers from harmful counterfeit soap products.'],
        
        ['question' => 'Is SoapVerify free to use?', 
         'answer' => 'Yes! SoapVerify is completely free for consumers. We believe everyone deserves access to product verification to protect themselves from counterfeit goods. There are no hidden fees or subscriptions.'],
        
        ['question' => 'How accurate is the verification?', 
         'answer' => 'Our system is 99.9% accurate for products registered in our database. We work directly with manufacturers to ensure their product information is up-to-date and accurate. If a product is not in our database, it will be flagged as unverified.'],
        
        ['question' => 'Which products can I verify?', 
         'answer' => 'Currently, SoapVerify focuses on soap products including bar soaps, liquid soaps, and body washes. We are continuously expanding our database to include more personal care products.'],
        
        ['question' => 'Do I need to create an account to verify products?', 
         'answer' => 'No, you can verify products without an account. However, creating a free account allows you to track your verification history, report counterfeit products, and receive notifications about product recalls.']
    ],
    
    'verification' => [
        ['question' => 'How do I verify a soap product?', 
         'answer' => 'You can verify a product in two ways: 1) Scan the barcode using your phone\'s camera, or 2) Manually enter the product code found on the packaging. Click the "Verify" button and our system will instantly check the product against our database.'],
        
        ['question' => 'What information do I need to verify a product?', 
         'answer' => 'You need either the product\'s barcode number (usually found on the back or side of the packaging) or the unique product code printed on the product. Both can be found on most soap packaging.'],
        
        ['question' => 'What happens if a product is counterfeit?', 
         'answer' => 'If a product is detected as counterfeit, you will receive an immediate alert. You will have the option to report the product, which helps us track counterfeit hotspots and take appropriate action.'],
        
        ['question' => 'How long does verification take?', 
         'answer' => 'Verification is instant! Our system processes your request in under 3 seconds, providing you with immediate results about the product\'s authenticity.'],
        
        ['question' => 'Can I verify products purchased outside Kenya?', 
         'answer' => 'Currently, our database focuses on products available in the Kenyan market. We are working on expanding to include products from other East African countries.'],
        
        ['question' => 'What if my product is not in the database?', 
         'answer' => 'If a product is not found in our database, it will be marked as "Unverified." This could mean the manufacturer hasn\'t registered the product yet. You can still report it if you suspect it\'s counterfeit.']
    ],
    
    'security' => [
        ['question' => 'Is my personal information safe?', 
         'answer' => 'Absolutely! We take your privacy seriously. Your personal information is encrypted and never shared with third parties. We only use your data to improve our verification services and send you important updates.'],
        
        ['question' => 'How do you protect against fake verifications?', 
         'answer' => 'Our system uses advanced encryption and secure databases to prevent tampering. Each product code is uniquely generated and cannot be duplicated by counterfeiters.'],
        
        ['question' => 'Do you share my verification history?', 
         'answer' => 'No, your verification history is private and only accessible to you when you log into your account. We never share your personal verification data with anyone.'],
        
        ['question' => 'What data do you collect?', 
         'answer' => 'We collect basic information like product codes scanned, verification timestamps, and (if you have an account) your name and email. This helps us improve our service and detect counterfeit patterns.']
    ],
    
    'reporting' => [
        ['question' => 'How do I report a counterfeit product?', 
         'answer' => 'After verifying a product, if it is flagged as counterfeit or unverified, you will see a "Report Counterfeit" button. Click it, fill in the details about where you purchased the product, and submit the report.'],
        
        ['question' => 'What happens after I report a product?', 
         'answer' => 'Our team reviews each report within 24-48 hours. We investigate the claim, contact the manufacturer if needed, and take appropriate action. You will receive updates on the status of your report.'],
        
        ['question' => 'Can I report anonymously?', 
         'answer' => 'Yes, you can report counterfeit products without creating an account. However, creating an account allows you to track your report status and receive updates.'],
        
        ['question' => 'What information should I include in my report?', 
         'answer' => 'Please include the product name, barcode or product code, where you purchased it (shop name and location), and any details about why you suspect it\'s counterfeit (packaging differences, unusual smell, skin reactions, etc.).'],
        
        ['question' => 'Do you follow up on reports?', 
         'answer' => 'Yes! Our team actively investigates each report. We may contact you for additional information, and we work with regulatory authorities to take action against counterfeit sellers.']
    ],
    
    'account' => [
        ['question' => 'How do I create an account?', 
         'answer' => 'Click the "Register" button in the top navigation menu. Fill in your name, email, and create a password. You\'ll receive a confirmation email to verify your account.'],
        
        ['question' => 'I forgot my password. How do I reset it?', 
         'answer' => 'Click the "Forgot Password" link on the login page. Enter your email address, and we\'ll send you a link to reset your password. Follow the instructions in the email to create a new password.'],
        
        ['question' => 'How do I update my profile information?', 
         'answer' => 'Log into your account and go to the "Profile" section. You can update your name, phone number, address, and other personal information. Don\'t forget to save your changes.'],
        
        ['question' => 'Can I delete my account?', 
         'answer' => 'Yes, you can request account deletion by contacting our support team. Please note that deleting your account will remove all your verification history and saved data.'],
        
        ['question' => 'How do I change my email address?', 
         'answer' => 'You can change your email address in the Profile section of your account. After changing, you\'ll need to verify the new email address to continue receiving notifications.']
    ],
    
    'technical' => [
        ['question' => 'The barcode scanner isn\'t working. What should I do?', 
         'answer' => 'First, ensure you\'ve granted camera permissions to your browser. If it still doesn\'t work, try manually entering the product code instead. You can also try using a different browser or device.'],
        
        ['question' => 'Is there a mobile app available?', 
         'answer' => 'Our web-based application works perfectly on all mobile devices. Simply visit our website from your phone\'s browser. Native mobile apps for iOS and Android are currently in development and will be released soon!'],
        
        ['question' => 'The website is loading slowly. What can I do?', 
         'answer' => 'Check your internet connection. If the issue persists, try clearing your browser cache or using a different browser. You can also contact our support team for assistance.'],
        
        ['question' => 'Which browsers are supported?', 
         'answer' => 'SoapVerify works on all modern browsers including Google Chrome, Mozilla Firefox, Safari, Microsoft Edge, and Opera. We recommend using the latest version of your preferred browser for the best experience.'],
        
        ['question' => 'How do I enable camera access for barcode scanning?', 
         'answer' => 'When you click the "Verify" button, your browser will ask for permission to access your camera. Click "Allow" to enable scanning. If you previously denied access, you can change this in your browser settings.']
    ]
];

// Get active category from URL
$activeCategory = isset($_GET['category']) ? $_GET['category'] : 'general';
if (!isset($faqCategories[$activeCategory])) {
    $activeCategory = 'general';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ - SoapVerify</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        /* ============================================
           SOAPVERIFY - COMPLETE MODERN CSS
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
        body.dark-mode .faq-item,
        body.dark-mode .category-card,
        body.dark-mode .stat-box {
            background-color: #16213e !important;
            color: #e0e0e0 !important;
        }
        body.dark-mode .faq-question:hover {
            background-color: rgba(255,255,255,0.05) !important;
        }

        body.sepia-mode {
            background-color: #f4ecd8 !important;
            color: #5b4636 !important;
        }
        body.sepia-mode .navbar,
        body.sepia-mode .card,
        body.sepia-mode .footer,
        body.sepia-mode .faq-item,
        body.sepia-mode .category-card {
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

        /* ===== KEYFRAMES ANIMATIONS ===== */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeInLeft {
            from { opacity: 0; transform: translateX(-50px); }
            to { opacity: 1; transform: translateX(0); }
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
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

        /* ===== PAGE HEADER ===== */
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

        /* ===== FAQ CATEGORIES ===== */
        .faq-categories {
            padding: 40px 0;
            background: white;
        }

        .category-card {
            text-align: center;
            padding: 20px;
            border-radius: 15px;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            display: block;
        }

        .category-card:hover {
            transform: translateY(-5px);
            background: #f8f9fa;
        }

        .category-card.active {
            background: linear-gradient(135deg, #2c7da0, #61a5c2);
            color: white;
        }

        .category-card.active i,
        .category-card.active h4,
        .category-card.active p {
            color: white;
        }

        .category-icon {
            font-size: 2rem;
            color: #2c7da0;
            margin-bottom: 15px;
        }

        .category-card h4 {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
        }

        .category-card p {
            font-size: 0.7rem;
            color: #666;
            margin: 0;
        }

        /* ===== FAQ SECTION ===== */
        .faq-section {
            padding: 60px 0;
            background: #f8f9fa;
        }

        .faq-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .faq-header h2 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #2c7da0, #61a5c2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .faq-header p {
            color: #666;
        }

        .faq-item {
            background: white;
            border-radius: 15px;
            margin-bottom: 20px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .faq-item:hover {
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .faq-question {
            padding: 20px 25px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .faq-question:hover {
            background: rgba(44,125,160,0.05);
        }

        .faq-question span {
            flex: 1;
            font-size: 1rem;
        }

        .faq-question i {
            transition: all 0.3s ease;
            color: #2c7da0;
        }

        .faq-answer {
            padding: 0 25px;
            max-height: 0;
            overflow: hidden;
            transition: all 0.3s ease;
            color: #666;
            line-height: 1.6;
        }

        .faq-item.active .faq-answer {
            padding: 0 25px 20px;
            max-height: 500px;
        }

        .faq-item.active .faq-question i {
            transform: rotate(180deg);
        }

        /* ===== CONTACT SECTION ===== */
        .contact-section {
            padding: 60px 0;
            background: white;
            text-align: center;
        }

        .contact-section h3 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 15px;
        }

        .contact-section p {
            color: #666;
            margin-bottom: 20px;
        }

        .btn-contact {
            background: linear-gradient(135deg, #2c7da0, #61a5c2);
            color: white;
            padding: 12px 35px;
            border-radius: 50px;
            text-decoration: none;
            display: inline-block;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-contact:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(44,125,160,0.3);
            color: white;
        }

        /* ===== STATS BANNER ===== */
        .stats-banner {
            background: linear-gradient(135deg, #2c7da0, #61a5c2);
            padding: 50px 0;
            color: white;
        }

        .stat-box {
            text-align: center;
            padding: 20px;
            transition: all 0.3s ease;
        }

        .stat-box:hover {
            transform: translateY(-5px);
        }

        .stat-box .number {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .stat-box .label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        /* ===== SEARCH SECTION ===== */
        .search-section {
            padding: 30px 0;
            background: white;
            border-bottom: 1px solid #e0e0e0;
        }

        .search-box {
            position: relative;
            max-width: 500px;
            margin: 0 auto;
        }

        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
        }

        .search-box input {
            width: 100%;
            padding: 12px 20px 12px 45px;
            border-radius: 50px;
            border: 1px solid #e0e0e0;
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            outline: none;
            border-color: #2c7da0;
            box-shadow: 0 0 0 3px rgba(44,125,160,0.1);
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
            .page-header h1 {
                font-size: 1.8rem;
            }
            .faq-question span {
                font-size: 0.9rem;
            }
            .category-card {
                margin-bottom: 15px;
            }
            .soapverify-accessibility-panel {
                width: 320px;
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
                <li class="nav-item"><a class="nav-link active" href="faq.php">FAQ</a></li>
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
                <h1>Frequently Asked Questions</h1>
                <p>Find answers to common questions about SoapVerify, product verification, and counterfeit reporting.</p>
            </div>
        </div>
    </div>
</section>

<!-- Search Section -->
<section class="search-section">
    <div class="container">
        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" id="faqSearch" placeholder="Search for answers..." class="form-control">
        </div>
    </div>
</section>

<!-- FAQ Categories -->
<section class="faq-categories">
    <div class="container">
        <div class="row">
            <?php foreach ($faqCategories as $key => $category): ?>
                <div class="col-md-2 col-6 scroll-reveal">
                    <a href="?category=<?php echo $key; ?>" class="category-card <?php echo $activeCategory == $key ? 'active' : ''; ?>">
                        <div class="category-icon">
                            <i class="fas <?php echo $category['icon']; ?>"></i>
                        </div>
                        <h4><?php echo $category['name']; ?></h4>
                        <p>Click to view</p>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- FAQ Section -->
<section class="faq-section">
    <div class="container">
        <div class="faq-header">
            <h2><?php echo $faqCategories[$activeCategory]['name']; ?></h2>
            <p>Browse through our frequently asked questions</p>
        </div>
        
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <?php if (isset($faqs[$activeCategory]) && !empty($faqs[$activeCategory])): ?>
                    <?php foreach ($faqs[$activeCategory] as $index => $faq): ?>
                        <div class="faq-item scroll-reveal" data-question="<?php echo strtolower($faq['question']); ?>">
                            <div class="faq-question">
                                <span><?php echo $faq['question']; ?></span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="faq-answer">
                                <p><?php echo nl2br($faq['answer']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-question-circle fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">No FAQs found</h4>
                        <p class="text-muted">Please check back later for more information.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Still Have Questions -->
<section class="contact-section">
    <div class="container">
        <h3>Still Have Questions?</h3>
        <p>Can't find the answer you're looking for? Please contact our support team.</p>
        <a href="contact.php" class="btn-contact">
            <i class="fas fa-envelope me-2"></i> Contact Support
        </a>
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
                    <div class="number"><?php echo number_format($stats['total_users'] ?? 0); ?></div>
                    <div class="label">Happy Users</div>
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
        <!-- Font Size -->
        <div class="accessibility-section">
            <div class="accessibility-section-title">
                <i class="fas fa-text-height"></i> Font Size
            </div>
            <div class="font-size-controls">
                <button class="font-size-btn" data-size="font-small">A-</button>
                <button class="font-size-btn" data-size="font-normal">A</button>
                <button class="font-size-btn" data-size="font-large">A+</button>
                <button class="font-size-btn" data-size="font-xlarge">A++</button>
                <button class="font-size-btn" data-size="font-xxlarge">A+++</button>
            </div>
        </div>

        <!-- Color Schemes -->
        <div class="accessibility-section">
            <div class="accessibility-section-title">
                <i class="fas fa-palette"></i> Color Schemes
            </div>
            <div class="color-scheme-options">
                <div class="color-scheme-option" data-scheme="default">
                    <div class="color-preview" style="background: linear-gradient(135deg, #2c7da0, #61a5c2);"></div>
                    <span class="scheme-label">Default</span>
                </div>
                <div class="color-scheme-option" data-scheme="dark">
                    <div class="color-preview" style="background: #1a1a2e;"></div>
                    <span class="scheme-label">Dark</span>
                </div>
                <div class="color-scheme-option" data-scheme="sepia">
                    <div class="color-preview" style="background: #f4ecd8;"></div>
                    <span class="scheme-label">Sepia</span>
                </div>
            </div>
        </div>

        <!-- Visual Enhancements -->
        <div class="accessibility-section">
            <div class="accessibility-section-title">
                <i class="fas fa-eye"></i> Visual Enhancements
            </div>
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

        <!-- Reading Tools -->
        <div class="accessibility-section">
            <div class="accessibility-section-title">
                <i class="fas fa-book-open"></i> Reading Tools
            </div>
            <div class="accessibility-toggle-switch" data-feature="dyslexiaFont">
                <span><i class="fas fa-font"></i> Dyslexia-Friendly Font</span>
                <div class="toggle-track"><div class="toggle-thumb"></div></div>
            </div>
            <div class="accessibility-toggle-switch" data-feature="increasedSpacing">
                <span><i class="fas fa-arrows-alt-v"></i> Increased Line Spacing</span>
                <div class="toggle-track"><div class="toggle-thumb"></div></div>
            </div>
            <div class="accessibility-toggle-switch" data-feature="readableFonts">
                <span><i class="fas fa-font"></i> Readable Fonts</span>
                <div class="toggle-track"><div class="toggle-thumb"></div></div>
            </div>
            <div class="accessibility-toggle-switch" data-feature="readingGuide">
                <span><i class="fas fa-ruler"></i> Reading Guide Line</span>
                <div class="toggle-track"><div class="toggle-thumb"></div></div>
            </div>
        </div>

        <!-- Navigation Aids -->
        <div class="accessibility-section">
            <div class="accessibility-section-title">
                <i class="fas fa-compass"></i> Navigation Aids
            </div>
            <div class="cursor-size-options">
                <div class="cursor-option" data-cursor="default">Default</div>
                <div class="cursor-option" data-cursor="large">Large Cursor</div>
            </div>
            <div class="accessibility-toggle-switch mt-2" data-feature="screenMask">
                <span><i class="fas fa-mask"></i> Screen Mask (Focus Mode)</span>
                <div class="toggle-track"><div class="toggle-thumb"></div></div>
            </div>
            <div class="accessibility-btn-group mt-3">
                <button class="accessibility-btn" id="show-all-links"><i class="fas fa-list"></i> Show All Links</button>
                <button class="accessibility-btn" id="show-headings"><i class="fas fa-heading"></i> Show Headings</button>
            </div>
        </div>

        <!-- Page Layout -->
        <div class="accessibility-section">
            <div class="accessibility-section-title">
                <i class="fas fa-layout"></i> Page Layout
            </div>
            <div class="accessibility-btn-group">
                <button class="accessibility-btn" data-width="default">Default Width</button>
                <button class="accessibility-btn" data-width="narrow">Narrow Width</button>
            </div>
        </div>

        <!-- Reset Button -->
        <button class="accessibility-reset-btn" id="reset-accessibility">
            <i class="fas fa-sync-alt"></i> Reset All Accessibility Settings
        </button>
    </div>
</div>

<!-- Accessibility Panel Toggle Button -->
<button class="soapverify-accessibility-toggle left" id="accessibilityToggleBtn" aria-label="Open Accessibility Panel">
    <i class="fas fa-universal-access"></i>
</button>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // ============================================
    // ACCESSIBILITY PANEL FUNCTIONALITY
    // ============================================
    
    (function() {
        // DOM Elements
        const panel = document.getElementById('accessibilityPanel');
        const toggleBtn = document.getElementById('accessibilityToggleBtn');
        const openPanelLink = document.getElementById('openAccessibilityPanel');
        
        let isPanelOpen = false;
        
        // Feature state tracking
        let features = {
            fontSize: 'font-normal',
            colorScheme: 'default',
            grayscale: false,
            highContrast: false,
            invertColors: false,
            underlineLinks: false,
            highlightFocus: false,
            hideImages: false,
            stopAnimations: false,
            dyslexiaFont: false,
            increasedSpacing: false,
            readableFonts: false,
            readingGuide: false,
            screenMask: false,
            cursorSize: 'default',
            pageWidth: 'default'
        };
        
        let readingGuideLine = null;
        let screenMaskOverlay = null;
        
        // Helper Functions
        function saveToLocalStorage() {
            for (let key in features) {
                localStorage.setItem('accessibility_' + key, JSON.stringify(features[key]));
            }
        }
        
        function loadFromLocalStorage() {
            for (let key in features) {
                const saved = localStorage.getItem('accessibility_' + key);
                if (saved !== null) {
                    try {
                        features[key] = JSON.parse(saved);
                    } catch(e) {
                        features[key] = saved;
                    }
                }
            }
        }
        
        function applyAllFeatures() {
            // Apply font size
            document.body.classList.remove('font-small', 'font-normal', 'font-large', 'font-xlarge', 'font-xxlarge');
            document.body.classList.add(features.fontSize);
            
            // Apply color scheme
            document.body.classList.remove('dark-mode', 'sepia-mode');
            if (features.colorScheme === 'dark') document.body.classList.add('dark-mode');
            else if (features.colorScheme === 'sepia') document.body.classList.add('sepia-mode');
            
            // Apply visual features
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
            
            // Handle reading guide
            if (features.readingGuide) createReadingGuide();
            else removeReadingGuide();
            
            // Handle screen mask
            if (features.screenMask) createScreenMask();
            else removeScreenMask();
            
            // Update UI buttons
            updateUIButtons();
        }
        
        function updateUIButtons() {
            // Font size buttons
            document.querySelectorAll('.font-size-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.size === features.fontSize);
            });
            
            // Color scheme options
            document.querySelectorAll('.color-scheme-option').forEach(opt => {
                opt.classList.toggle('active', opt.dataset.scheme === features.colorScheme);
            });
            
            // Feature buttons
            document.querySelectorAll('.accessibility-btn[data-feature]').forEach(btn => {
                const feature = btn.dataset.feature;
                btn.classList.toggle('active', features[feature] === true);
            });
            
            // Toggle switches
            document.querySelectorAll('.accessibility-toggle-switch').forEach(sw => {
                const feature = sw.dataset.feature;
                const track = sw.querySelector('.toggle-track');
                if (track) track.classList.toggle('active', features[feature] === true);
            });
            
            // Cursor options
            document.querySelectorAll('.cursor-option').forEach(opt => {
                opt.classList.toggle('active', opt.dataset.cursor === features.cursorSize);
            });
            
            // Width options
            document.querySelectorAll('[data-width]').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.width === features.pageWidth);
            });
        }
        
        function createReadingGuide() {
            removeReadingGuide();
            readingGuideLine = document.createElement('div');
            readingGuideLine.className = 'reading-guide-line';
            document.body.appendChild(readingGuideLine);
            
            const mouseHandler = (e) => {
                if (readingGuideLine) readingGuideLine.style.top = (e.clientY - 15) + 'px';
            };
            document.addEventListener('mousemove', mouseHandler);
            readingGuideLine.mouseHandler = mouseHandler;
        }
        
        function removeReadingGuide() {
            if (readingGuideLine) {
                if (readingGuideLine.mouseHandler) {
                    document.removeEventListener('mousemove', readingGuideLine.mouseHandler);
                }
                readingGuideLine.remove();
                readingGuideLine = null;
            }
        }
        
        function createScreenMask() {
            removeScreenMask();
            screenMaskOverlay = document.createElement('div');
            screenMaskOverlay.className = 'screen-mask-overlay';
            document.body.appendChild(screenMaskOverlay);
        }
        
        function removeScreenMask() {
            if (screenMaskOverlay) {
                screenMaskOverlay.remove();
                screenMaskOverlay = null;
            }
        }
        
        function togglePanel() {
            isPanelOpen = !isPanelOpen;
            if (isPanelOpen) {
                panel.classList.add('open');
            } else {
                panel.classList.remove('open');
            }
        }
        
        // Event Handlers
        function setFontSize(size) {
            features.fontSize = size;
            document.body.classList.remove('font-small', 'font-normal', 'font-large', 'font-xlarge', 'font-xxlarge');
            document.body.classList.add(size);
            updateUIButtons();
            saveToLocalStorage();
        }
        
        function setColorScheme(scheme) {
            features.colorScheme = scheme;
            document.body.classList.remove('dark-mode', 'sepia-mode');
            if (scheme === 'dark') document.body.classList.add('dark-mode');
            else if (scheme === 'sepia') document.body.classList.add('sepia-mode');
            updateUIButtons();
            saveToLocalStorage();
        }
        
        function toggleFeature(feature) {
            features[feature] = !features[feature];
            
            switch(feature) {
                case 'grayscale': document.body.classList.toggle('grayscale-mode', features[feature]); break;
                case 'highContrast': document.body.classList.toggle('high-contrast-mode', features[feature]); break;
                case 'invertColors': document.body.classList.toggle('invert-colors', features[feature]); break;
                case 'underlineLinks': document.body.classList.toggle('underline-links', features[feature]); break;
                case 'highlightFocus': document.body.classList.toggle('highlight-focus', features[feature]); break;
                case 'hideImages': document.body.classList.toggle('hide-images', features[feature]); break;
                case 'stopAnimations': document.body.classList.toggle('stop-animations', features[feature]); break;
                case 'dyslexiaFont': document.body.classList.toggle('dyslexia-font', features[feature]); break;
                case 'increasedSpacing': document.body.classList.toggle('increased-spacing', features[feature]); break;
                case 'readableFonts': document.body.classList.toggle('readable-fonts', features[feature]); break;
                case 'readingGuide':
                    if (features[feature]) createReadingGuide();
                    else removeReadingGuide();
                    break;
                case 'screenMask':
                    if (features[feature]) createScreenMask();
                    else removeScreenMask();
                    break;
            }
            
            updateUIButtons();
            saveToLocalStorage();
        }
        
        function setCursorSize(size) {
            features.cursorSize = size;
            document.body.classList.toggle('large-cursor', size === 'large');
            updateUIButtons();
            saveToLocalStorage();
        }
        
        function setPageWidth(width) {
            features.pageWidth = width;
            document.body.classList.toggle('narrow-width', width === 'narrow');
            updateUIButtons();
            saveToLocalStorage();
        }
        
        function showAllLinks() {
            const links = document.querySelectorAll('a, button, input, select, textarea');
            let message = `Found ${links.length} interactive elements on this page:\n`;
            links.forEach((link, index) => {
                const text = link.textContent?.trim() || link.href || link.id || 'Element';
                message += `${index + 1}. ${text.substring(0, 50)}\n`;
            });
            alert(message);
        }
        
        function showHeadings() {
            const headings = document.querySelectorAll('h1, h2, h3, h4, h5, h6');
            let message = `Found ${headings.length} headings:\n`;
            headings.forEach((heading, index) => {
                message += `${index + 1}. ${heading.tagName}: ${heading.textContent?.trim().substring(0, 60)}\n`;
            });
            alert(message);
        }
        
        function resetAllSettings() {
            // Reset all features to default
            features = {
                fontSize: 'font-normal',
                colorScheme: 'default',
                grayscale: false,
                highContrast: false,
                invertColors: false,
                underlineLinks: false,
                highlightFocus: false,
                hideImages: false,
                stopAnimations: false,
                dyslexiaFont: false,
                increasedSpacing: false,
                readableFonts: false,
                readingGuide: false,
                screenMask: false,
                cursorSize: 'default',
                pageWidth: 'default'
            };
            
            applyAllFeatures();
            saveToLocalStorage();
            alert('All accessibility settings have been reset to default.');
        }
        
        // Initialize Event Listeners
        function initEventListeners() {
            // Panel toggle
            if (toggleBtn) toggleBtn.addEventListener('click', togglePanel);
            if (openPanelLink) openPanelLink.addEventListener('click', (e) => {
                e.preventDefault();
                togglePanel();
            });
            
            // Close panel when clicking outside
            document.addEventListener('click', (e) => {
                if (isPanelOpen && panel && !panel.contains(e.target) && !toggleBtn.contains(e.target)) {
                    togglePanel();
                }
            });
            
            // Font size buttons
            document.querySelectorAll('.font-size-btn').forEach(btn => {
                btn.addEventListener('click', () => setFontSize(btn.dataset.size));
            });
            
            // Color scheme options
            document.querySelectorAll('.color-scheme-option').forEach(opt => {
                opt.addEventListener('click', () => setColorScheme(opt.dataset.scheme));
            });
            
            // Feature buttons
            document.querySelectorAll('.accessibility-btn[data-feature]').forEach(btn => {
                btn.addEventListener('click', () => toggleFeature(btn.dataset.feature));
            });
            
            // Toggle switches
            document.querySelectorAll('.accessibility-toggle-switch').forEach(sw => {
                sw.addEventListener('click', () => toggleFeature(sw.dataset.feature));
            });
            
            // Cursor options
            document.querySelectorAll('.cursor-option').forEach(opt => {
                opt.addEventListener('click', () => setCursorSize(opt.dataset.cursor));
            });
            
            // Width buttons
            document.querySelectorAll('[data-width]').forEach(btn => {
                btn.addEventListener('click', () => setPageWidth(btn.dataset.width));
            });
            
            // Show links and headings
            const showLinksBtn = document.getElementById('show-all-links');
            const showHeadingsBtn = document.getElementById('show-headings');
            if (showLinksBtn) showLinksBtn.addEventListener('click', showAllLinks);
            if (showHeadingsBtn) showHeadingsBtn.addEventListener('click', showHeadings);
            
            // Reset button
            const resetBtn = document.getElementById('reset-accessibility');
            if (resetBtn) resetBtn.addEventListener('click', resetAllSettings);
        }
        
        // Initialize
        loadFromLocalStorage();
        applyAllFeatures();
        initEventListeners();
        
        console.log('Accessibility Panel Initialized');
    })();
    
    // ============================================
    // OTHER SITE FUNCTIONALITY
    // ============================================
    
    // Navbar scroll effect
    window.addEventListener('scroll', function() {
        const navbar = document.querySelector('.navbar');
        if (window.scrollY > 50) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    });
    
    // FAQ accordion functionality
    const faqItems = document.querySelectorAll('.faq-item');
    
    faqItems.forEach(item => {
        const question = item.querySelector('.faq-question');
        question.addEventListener('click', () => {
            item.classList.toggle('active');
        });
    });
    
    // Scroll reveal animation
    const revealElements = document.querySelectorAll('.scroll-reveal');
    
    const revealOnScroll = () => {
        revealElements.forEach(element => {
            const elementTop = element.getBoundingClientRect().top;
            const windowHeight = window.innerHeight;
            
            if (elementTop < windowHeight - 100) {
                element.classList.add('revealed');
            }
        });
    };
    
    window.addEventListener('scroll', revealOnScroll);
    revealOnScroll();
    
    // Search functionality
    const searchInput = document.getElementById('faqSearch');
    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const faqItems = document.querySelectorAll('.faq-item');
            
            faqItems.forEach(item => {
                const questionText = item.getAttribute('data-question') || '';
                if (questionText.includes(searchTerm) || searchTerm === '') {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    }
    
    // Create scroll to top button
    const scrollTopBtn = document.createElement('div');
    scrollTopBtn.className = 'scroll-top';
    scrollTopBtn.innerHTML = '<i class="fas fa-arrow-up"></i>';
    document.body.appendChild(scrollTopBtn);
    
    window.addEventListener('scroll', function() {
        if (window.scrollY > 300) {
            scrollTopBtn.classList.add('show');
        } else {
            scrollTopBtn.classList.remove('show');
        }
    });
    
    scrollTopBtn.addEventListener('click', function() {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
    
    // Open first FAQ item by default
    if (faqItems.length > 0) {
        faqItems[0].classList.add('active');
    }
</script>

</body>
</html>
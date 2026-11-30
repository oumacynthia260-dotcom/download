<?php
/**
 * Help & Support Page
 */

session_start();

// Include database configuration and functions
require_once 'config/database.php';
require_once 'includes/functions.php';

// Get user information if logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['user_name'] : 'Guest';
$userEmail = $isLoggedIn ? $_SESSION['user_email'] : '';
$userRole = $isLoggedIn ? $_SESSION['user_role'] : '';
$userId = $isLoggedIn ? $_SESSION['user_id'] : null;

// Get notification count for logged in users
$unreadNotifications = 0;
if ($isLoggedIn) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE user_id = :user_id AND is_read = 0");
        $stmt->execute(['user_id' => $userId]);
        $unreadNotifications = $stmt->fetch()['unread_count'];
    } catch (PDOException $e) {
        error_log("Notification count error: " . $e->getMessage());
    }
}

// Get member since for logged in users
$memberSince = '';
if ($isLoggedIn) {
    try {
        $stmt = $pdo->prepare("SELECT created_at FROM users WHERE id = :user_id");
        $stmt->execute(['user_id' => $userId]);
        $userProfile = $stmt->fetch();
        $memberSince = date('F Y', strtotime($userProfile['created_at']));
    } catch (PDOException $e) {
        error_log("Member since error: " . $e->getMessage());
    }
}

// Calculate achievement percentage for logged in users
$achievementPercentage = 0;
$badges = [];

if ($isLoggedIn) {
    try {
        // Get user stats for badges
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_verifications,
                SUM(CASE WHEN is_authentic = 1 THEN 1 ELSE 0 END) as authentic_count,
                SUM(CASE WHEN is_authentic = 0 THEN 1 ELSE 0 END) as counterfeit_count
            FROM verifications 
            WHERE user_id = :user_id
        ");
        $stmt->execute(['user_id' => $userId]);
        $verificationStats = $stmt->fetch();
        
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as total_reports
            FROM reports 
            WHERE user_id = :user_id
        ");
        $stmt->execute(['user_id' => $userId]);
        $reportStats = $stmt->fetch();
        
        // Achievement badges
        if (($verificationStats['total_verifications'] ?? 0) >= 10) $badges[] = ['name' => 'Verification Novice', 'icon' => 'fa-star', 'color' => '#ffc107'];
        if (($verificationStats['total_verifications'] ?? 0) >= 50) $badges[] = ['name' => 'Verification Expert', 'icon' => 'fa-crown', 'color' => '#ffd700'];
        if (($verificationStats['counterfeit_count'] ?? 0) >= 5) $badges[] = ['name' => 'Counterfeit Hunter', 'icon' => 'fa-shield-alt', 'color' => '#28a745'];
        if (($reportStats['total_reports'] ?? 0) >= 3) $badges[] = ['name' => 'Community Guardian', 'icon' => 'fa-flag-checkered', 'color' => '#17a2b8'];
        if (($verificationStats['authentic_count'] ?? 0) >= 20) $badges[] = ['name' => 'Quality Seeker', 'icon' => 'fa-gem', 'color' => '#6f42c1'];
        
        $achievementPercentage = min(100, round((($verificationStats['total_verifications'] ?? 0) / 100) * 100));
    } catch (PDOException $e) {
        error_log("Badge error: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Help & Support - SoapVerify</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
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
        
        /* Help Cards */
        .help-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }
        
        .help-card:hover {
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .faq-item {
            margin-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 15px;
        }
        
        .faq-question {
            font-weight: 600;
            color: var(--primary-color);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .faq-question:hover {
            color: var(--primary-dark);
            transform: translateX(5px);
        }
        
        .faq-answer {
            margin-top: 10px;
            padding-left: 25px;
            display: none;
            color: #555;
            line-height: 1.6;
        }
        
        .faq-answer.show {
            display: block;
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .contact-card {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .contact-card a {
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .contact-card a:hover {
            opacity: 0.9;
            text-decoration: underline;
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
        
        .btn-primary {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border: none;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(44,125,160,0.4);
        }
        
        .resource-list {
            list-style: none;
            padding: 0;
        }
        
        .resource-list li {
            margin-bottom: 12px;
        }
        
        .resource-list a {
            color: var(--dark-color);
            text-decoration: none;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .resource-list a:hover {
            color: var(--primary-color);
            transform: translateX(5px);
        }
        
        .resource-list a i {
            width: 20px;
            color: var(--primary-color);
        }
        
        /* Notification Badge */
        .notification-badge {
            position: relative;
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
            margin-bottom: 10px;
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h3><i class="fas fa-soap"></i> SoapVerify</h3>
        <p><?php echo $isLoggedIn ? 'User Panel' : 'Welcome'; ?></p>
    </div>
    
    <?php if ($isLoggedIn): ?>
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
    <?php endif; ?>
    
    <div class="sidebar-menu">
        <a href="dashboard.php" class="menu-item">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="verify.php" class="menu-item">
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

        <a href="settings.php" class="menu-item active">
            <i class="fas fa-cog"></i> Settings
        </a>
        <a href="notifications.php" class="menu-item">
            <i class="fas fa-bell"></i> Notifications
            <?php if ($unreadNotifications > 0): ?>
                <span class="badge-count"><?php echo $unreadNotifications; ?></span>
            <?php endif; ?>
        </a>

         <a href="delete_account.php" class="menu-item active">
        <i class="fas fa-trash-alt"></i> Delete Account
    </a>
        <a href="help.php" class="menu-item active">
            <i class="fas fa-question-circle"></i> Help & Support
        </a>
        <a href="report.php" class="menu-item">
            <i class="fas fa-exclamation-triangle"></i> Report Counterfeit
        </a>
        <a href="../logout.php" class="menu-item">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
    
    <?php if ($isLoggedIn): ?>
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
    <?php endif; ?>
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
                <h2>Help & Support</h2>
                <p>Find answers to your questions and get support</p>
            </div>
        </div>
        <div class="user-info">
            <?php if ($isLoggedIn): ?>
            <a href="notifications.php" class="notification-badge" style="color: #6c757d;">
                <i class="fas fa-bell fa-lg"></i>
                <?php if ($unreadNotifications > 0): ?>
                    <span class="badge-count-top"><?php echo $unreadNotifications; ?></span>
                <?php endif; ?>
            </a>
            <?php endif; ?>
            <div class="user-avatar">
                <?php echo strtoupper(substr($userName, 0, 1)); ?>
            </div>
            <div>
                <strong><?php echo htmlspecialchars($userName); ?></strong>
                <br>
                <small class="text-muted"><?php echo $isLoggedIn ? ucfirst($userRole) : 'Guest'; ?></small>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            <div class="help-card">
                <h4><i class="fas fa-question-circle me-2" style="color: var(--primary-color);"></i> Frequently Asked Questions</h4>
                <p class="text-muted mb-4">Find answers to common questions about SoapVerify</p>
                
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleAnswer(this)">
                        <i class="fas fa-chevron-right me-2"></i> How do I verify a soap product?
                    </div>
                    <div class="faq-answer">
                        <p>To verify a soap product, simply click on the "Verify" button in the navigation menu. You can either scan the barcode using your camera or manually enter the product code printed on the packaging.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleAnswer(this)">
                        <i class="fas fa-chevron-right me-2"></i> What should I do if a product is counterfeit?
                    </div>
                    <div class="faq-answer">
                        <p>If you suspect a product is counterfeit, click the "Report Counterfeit" button on the verification result page. Provide details about where you purchased it and any supporting information. Your report will be investigated by our team.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleAnswer(this)">
                        <i class="fas fa-chevron-right me-2"></i> How accurate is the verification system?
                    </div>
                    <div class="faq-answer">
                        <p>Our verification system uses an official database provided by manufacturers and regulatory authorities. It is 99.9% accurate for registered products. If you believe there's an error, please contact our support team.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleAnswer(this)">
                        <i class="fas fa-chevron-right me-2"></i> Is there a mobile app available?
                    </div>
                    <div class="faq-answer">
                        <p>Yes! Our web-based application works perfectly on all mobile devices. Simply visit our website from your phone's browser for the full experience. Native mobile apps are coming soon!</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleAnswer(this)">
                        <i class="fas fa-chevron-right me-2"></i> How do I report a problem with the website?
                    </div>
                    <div class="faq-answer">
                        <p>Please contact our support team using the contact information on this page. Provide details about the issue you're experiencing, including any error messages.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleAnswer(this)">
                        <i class="fas fa-chevron-right me-2"></i> How can I delete my account?
                    </div>
                    <div class="faq-answer">
                        <p>To delete your account, please go to Settings &gt; Account Management and click on "Delete Account". You will be asked to confirm your password before the account is permanently deleted.</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="contact-card">
                <i class="fas fa-headset fa-3x mb-3"></i>
                <h4>Need Help?</h4>
                <p>Our support team is available 24/7</p>
                <hr class="bg-white">
                <p><i class="fas fa-envelope me-2"></i> <a href="mailto:support@soapverify.com">support@soapverify.com</a></p>
                <p><i class="fas fa-phone me-2"></i> <a href="tel:+254700000000">+254 700 000 000</a></p>
                <p><i class="fas fa-clock me-2"></i> 24/7 Support</p>
            </div>
            
            <div class="help-card">
                <h5><i class="fas fa-video me-2" style="color: var(--primary-color);"></i> Video Tutorials</h5>
                <p class="text-muted">Watch our video guides</p>
                <div class="text-center">
                    <i class="fas fa-play-circle fa-4x" style="color: var(--primary-color); cursor: pointer;"></i>
                    <p class="mt-2 text-muted">Coming Soon</p>
                </div>
            </div>
            
            <div class="help-card">
                <h5><i class="fas fa-download me-2" style="color: var(--primary-color);"></i> Resources</h5>
                <ul class="resource-list">
                    <li><a href="#"><i class="fas fa-file-pdf"></i> User Guide (PDF)</a></li>
                    <li><a href="#"><i class="fas fa-file-alt"></i> API Documentation</a></li>
                    <li><a href="#"><i class="fas fa-shield-alt"></i> Privacy Policy</a></li>
                    <li><a href="#"><i class="fas fa-gavel"></i> Terms of Service</a></li>
                </ul>
            </div>
            
            <div class="help-card">
                <h5><i class="fas fa-clock me-2" style="color: var(--primary-color);"></i> Response Times</h5>
                <div class="d-flex justify-content-between mb-2">
                    <span>Email Support:</span>
                    <span class="fw-bold">&lt; 24 hours</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Phone Support:</span>
                    <span class="fw-bold">Immediate</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span>Emergency:</span>
                    <span class="fw-bold">Priority</span>
                </div>
            </div>
        </div>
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
    
    // Toggle FAQ answers
    function toggleAnswer(element) {
        const answer = element.nextElementSibling;
        const icon = element.querySelector('i');
        
        if (answer.classList.contains('show')) {
            answer.classList.remove('show');
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-right');
        } else {
            answer.classList.add('show');
            icon.classList.remove('fa-chevron-right');
            icon.classList.add('fa-chevron-down');
        }
    }
    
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
</script>

</body>
</html>
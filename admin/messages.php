<?php
/**
 * Admin Messages Management - View and Reply to Contact Messages
 */

session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login_register.php');
    exit();
}

require_once '../config/database.php';
require_once '../includes/functions.php';

$adminId = $_SESSION['user_id'];
$adminName = $_SESSION['user_name'];

// Fetch statistics for sidebar badges
$stmt = $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'pending'");
$pendingReports = $stmt->fetchColumn();

// Get unread message count for badge
$stmt = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'");
$unreadMessages = $stmt->fetchColumn();

// Handle AJAX request for checking user existence
if (isset($_GET['check_user']) && isset($_GET['email'])) {
    header('Content-Type: application/json');
    $email = trim($_GET['email']);
    
    $stmt = $pdo->prepare("SELECT id, username, first_name, last_name, email FROM users WHERE email = ? AND is_active = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user) {
        echo json_encode([
            'exists' => true,
            'user' => [
                'id' => $user['id'],
                'name' => !empty($user['first_name']) ? $user['first_name'] . ' ' . $user['last_name'] : $user['username'],
                'email' => $user['email']
            ]
        ]);
    } else {
        echo json_encode(['exists' => false]);
    }
    exit();
}

// Handle reply submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_reply'])) {
    $message_id = (int)$_POST['message_id'];
    $reply_message = trim($_POST['reply_message'] ?? '');
    $reply_via_email = isset($_POST['reply_via_email']) ? true : false;
    $user_exists = isset($_POST['user_exists']) ? true : false;
    
    if (empty($reply_message)) {
        $error = 'Please enter a reply message';
    } else {
        try {
            // Get original message details
            $stmt = $pdo->prepare("SELECT * FROM contact_messages WHERE id = ?");
            $stmt->execute([$message_id]);
            $original = $stmt->fetch();
            
            if ($original) {
                // If replying via email, we send an email notification
                if ($reply_via_email) {
                    // Send email notification
                    $to = $original['email'];
                    $subject = "Re: " . $original['subject'];
                    $headers = "From: support@soapverify.com\r\n";
                    $headers .= "Reply-To: support@soapverify.com\r\n";
                    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
                    
                    $emailBody = "
                    <html>
                    <head>
                        <title>Response to Your Inquiry</title>
                        <style>
                            body { font-family: Arial, sans-serif; }
                            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                            .header { background: #2c7da0; color: white; padding: 15px; text-align: center; }
                            .content { padding: 20px; border: 1px solid #ddd; }
                            .reply { background: #f8f9fa; padding: 15px; border-left: 4px solid #2c7da0; margin: 15px 0; }
                            .footer { font-size: 12px; color: #666; text-align: center; margin-top: 20px; }
                        </style>
                    </head>
                    <body>
                        <div class=\"container\">
                            <div class=\"header\">
                                <h2>SoapVerify Support Team</h2>
                            </div>
                            <div class=\"content\">
                                <p>Dear {$original['name']},</p>
                                <p>Thank you for contacting SoapVerify. Here is our response to your inquiry:</p>
                                <div class=\"reply\">
                                    {$reply_message}
                                </div>
                                <p>If you have any further questions, please don't hesitate to contact us again.</p>
                                <hr>
                                <p style=\"font-size: 12px; color: #666;\"><strong>Original Message:</strong></p>
                                <div style=\"background: #f0f2f5; padding: 15px; font-size: 12px;\">
                                    <strong>Subject:</strong> {$original['subject']}<br>
                                    <strong>Message:</strong><br>
                                    {$original['message']}
                                </div>
                            </div>
                            <div class=\"footer\">
                                <p>&copy; " . date('Y') . " SoapVerify. All rights reserved.</p>
                            </div>
                        </div>
                    </body>
                    </html>
                    ";
                    
                    // Uncomment to send email (configure your mail server first)
                    // mail($to, $subject, $emailBody, $headers);
                }
                
                // Update message status
                $replyNote = "\n\n--- Reply sent on " . date('Y-m-d H:i:s') . " ---\n";
                $replyNote .= "Reply Method: " . ($reply_via_email ? "Email" : "System Notification") . "\n";
                $replyNote .= "Reply Message:\n" . $reply_message;
                
                $updateStmt = $pdo->prepare("
                    UPDATE contact_messages 
                    SET status = 'replied', 
                        is_read = 1, 
                        read_at = NOW(), 
                        replied_at = NOW(),
                        admin_notes = CONCAT(IFNULL(admin_notes, ''), ?),
                        updated_at = NOW()
                    WHERE id = ?
                ");
                $updateStmt->execute([$replyNote, $message_id]);
                
                // If user exists, create a notification for them
                if ($user_exists) {
                    // Get user ID from email
                    $userStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                    $userStmt->execute([$original['email']]);
                    $userData = $userStmt->fetch();
                    
                    if ($userData) {
                        $notifStmt = $pdo->prepare("
                            INSERT INTO notifications (user_id, type, title, message, created_at) 
                            VALUES (?, 'contact_reply', 'Admin Response', ?, NOW())
                        ");
                        $notifStmt->execute([$userData['id'], "Admin responded to your message: " . substr($original['subject'], 0, 50)]);
                    }
                }
                
                $success = 'Reply sent successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Failed to send reply. Please try again.';
            error_log("Reply error: " . $e->getMessage());
        }
    }
}

// Mark message as read
if (isset($_GET['mark_read']) && isset($_GET['id'])) {
    $message_id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("
            UPDATE contact_messages 
            SET is_read = 1, read_at = NOW(), status = 'read', updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$message_id]);
        header('Location: messages.php');
        exit();
    } catch (PDOException $e) {
        error_log("Mark read error: " . $e->getMessage());
    }
}

// Delete message
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $message_id = (int)$_GET['id'];
    if (isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
        try {
            $stmt = $pdo->prepare("DELETE FROM contact_messages WHERE id = ?");
            $stmt->execute([$message_id]);
            header('Location: messages.php?deleted=1');
            exit();
        } catch (PDOException $e) {
            $error = 'Failed to delete message.';
        }
    } else {
        $delete_id = $message_id;
    }
}

// Archive message
if (isset($_GET['archive']) && isset($_GET['id'])) {
    $message_id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("
            UPDATE contact_messages 
            SET status = 'archived', updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$message_id]);
        header('Location: messages.php?archived=1');
        exit();
    } catch (PDOException $e) {
        $error = 'Failed to archive message.';
    }
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'unread';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$sql = "SELECT * FROM contact_messages WHERE 1=1";
$countSql = "SELECT COUNT(*) FROM contact_messages WHERE 1=1";

if ($status_filter !== 'all') {
    $sql .= " AND status = :status";
    $countSql .= " AND status = :status";
}

if (!empty($search)) {
    $sql .= " AND (name LIKE :search OR email LIKE :search OR subject LIKE :search OR message LIKE :search)";
    $countSql .= " AND (name LIKE :search OR email LIKE :search OR subject LIKE :search OR message LIKE :search)";
}

$sql .= " ORDER BY 
    CASE WHEN status = 'unread' THEN 0 ELSE 1 END,
    created_at DESC 
    LIMIT :limit OFFSET :offset";

// Get total count
$countStmt = $pdo->prepare($countSql);
if ($status_filter !== 'all') {
    $countStmt->bindValue(':status', $status_filter);
}
if (!empty($search)) {
    $countStmt->bindValue(':search', "%$search%");
}
$countStmt->execute();
$totalMessages = $countStmt->fetchColumn();
$totalPages = ceil($totalMessages / $limit);

// Get messages
$stmt = $pdo->prepare($sql);
if ($status_filter !== 'all') {
    $stmt->bindValue(':status', $status_filter);
}
if (!empty($search)) {
    $stmt->bindValue(':search', "%$search%");
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$messages = $stmt->fetchAll();

// Get message counts for badges
$countStmt = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'");
$unreadCount = $countStmt->fetchColumn();

$countStmt = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'read'");
$readCount = $countStmt->fetchColumn();

$countStmt = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'replied'");
$repliedCount = $countStmt->fetchColumn();

$countStmt = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'archived'");
$archivedCount = $countStmt->fetchColumn();

$totalAll = $unreadCount + $readCount + $repliedCount + $archivedCount;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Messages - Admin</title>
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
        
        .admin-info {
            display: flex;
            align-items: center;
            gap: 15px;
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
        
        /* Stats Cards */
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            text-align: center;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: var(--primary-color);
        }
        
        .stat-label {
            color: #7f8c8d;
            font-size: 0.85rem;
        }
        
        /* Message Card */
        .message-card {
            background: white;
            border-radius: 15px;
            margin-bottom: 20px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .message-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .message-card.unread {
            border-left: 4px solid var(--primary-color);
            background: #f8f9fa;
        }
        
        .message-header {
            padding: 20px 20px 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            cursor: pointer;
        }
        
        .message-info h5 {
            margin: 0;
            font-weight: 600;
        }
        
        .message-info small {
            color: #999;
            font-size: 0.75rem;
        }
        
        .message-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .badge-unread {
            background: var(--primary-color);
            color: white;
        }
        
        .badge-read {
            background: #6c757d;
            color: white;
        }
        
        .badge-replied {
            background: var(--success-color);
            color: white;
        }
        
        .badge-archived {
            background: #6c757d;
            color: white;
        }
        
        .message-subject {
            padding: 0 20px;
            font-weight: 500;
            color: var(--primary-color);
        }
        
        .message-body {
            padding: 15px 20px;
            border-top: 1px solid #f0f0f0;
            border-bottom: 1px solid #f0f0f0;
            display: none;
            background: #fafafa;
        }
        
        .message-body.show {
            display: block;
        }
        
        .message-content {
            margin-bottom: 15px;
            line-height: 1.6;
        }
        
        .message-actions {
            padding: 15px 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .reply-form {
            padding: 20px;
            background: #f8f9fa;
            border-top: 1px solid #e0e0e0;
            display: none;
        }
        
        .reply-form.show {
            display: block;
        }
        
        /* User Check Modal */
        .modal-content {
            border-radius: 15px;
        }
        
        .modal-header {
            border-radius: 15px 15px 0 0;
        }
        
        .user-info-card {
            background: #e8f4f8;
            border-left: 4px solid var(--success-color);
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        /* Filter Buttons */
        .filter-buttons {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            padding: 8px 20px;
            border-radius: 50px;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 0.85rem;
        }
        
        .filter-btn.active {
            background: var(--primary-color);
            color: white;
        }
        
        .filter-btn:not(.active) {
            background: white;
            color: var(--dark-color);
            border: 1px solid #ddd;
        }
        
        .filter-btn:not(.active):hover {
            background: #f0f0f0;
            transform: translateY(-2px);
        }
        
        /* Search Box */
        .search-box {
            position: relative;
            max-width: 300px;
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
            padding: 10px 15px 10px 40px;
            border-radius: 50px;
            border: 1px solid #ddd;
            transition: all 0.3s ease;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: var(--primary-color);
        }
        
        /* Pagination */
        .pagination {
            justify-content: center;
            margin-top: 20px;
        }
        
        .page-link {
            color: var(--primary-color);
            border-radius: 10px;
            margin: 0 3px;
        }
        
        .page-item.active .page-link {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border-color: transparent;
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
        }
        
        /* Alert */
        .alert {
            border-radius: 12px;
            margin-bottom: 20px;
        }
        
        /* Dashboard Card */
        .dashboard-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .card-header-custom {
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 15px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header-custom h5 {
            margin: 0;
            font-weight: 600;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border: none;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(44,125,160,0.3);
        }
    </style>
</head>
<body>

<!-- Sidebar (Same as Admin Dashboard) -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h3><i class="fas fa-soap"></i> SoapVerify</h3>
        <p>Admin Panel</p>
    </div>
    <div class="sidebar-menu">
        <a href="dashboard.php" class="menu-item">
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
            <?php if ($pendingReports > 0): ?>
                <span class="badge-count"><?php echo $pendingReports; ?></span>
            <?php endif; ?>
        </a>
        <a href="verifications.php" class="menu-item">
            <i class="fas fa-check-circle"></i> Verifications
        </a>
        <a href="messages.php" class="menu-item active">
            <i class="fas fa-envelope"></i> Contact Messages
            <?php if ($unreadMessages > 0): ?>
                <span class="badge-count"><?php echo $unreadMessages; ?></span>
            <?php endif; ?>
        </a>
        <a href="alerts.php" class="menu-item">
            <i class="fas fa-bell"></i> Alerts
        </a>
        <a href="settings.php" class="menu-item">
            <i class="fas fa-cog"></i> Settings
        </a>
        <hr style="margin: 15px 20px; border-color: rgba(255,255,255,0.1);">
        <a href="../home.php" class="menu-item">
            <i class="fas fa-home"></i> Back to Site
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
        <div>
            <button class="menu-toggle btn btn-light" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>
            <div class="page-title">
                <h2>Contact Messages</h2>
                <p>View and respond to customer inquiries</p>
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
    
    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-md-3 col-sm-6">
            <div class="stat-card">
                <div class="stat-number"><?php echo $unreadCount; ?></div>
                <div class="stat-label">Unread</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat-card">
                <div class="stat-number"><?php echo $readCount + $repliedCount; ?></div>
                <div class="stat-label">Read/Replied</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat-card">
                <div class="stat-number"><?php echo $totalAll; ?></div>
                <div class="stat-label">Total Messages</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat-card">
                <div class="stat-number"><?php echo $archivedCount; ?></div>
                <div class="stat-label">Archived</div>
            </div>
        </div>
    </div>
    
    <!-- Filter and Search -->
    <div class="dashboard-card">
        <div class="card-header-custom">
            <h5><i class="fas fa-filter me-2"></i> Filter Messages</h5>
        </div>
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div class="filter-buttons">
                <a href="?status=unread" class="filter-btn <?php echo $status_filter === 'unread' ? 'active' : ''; ?>">
                    <i class="fas fa-envelope"></i> Unread <?php if($unreadCount > 0): ?>(<?php echo $unreadCount; ?>)<?php endif; ?>
                </a>
                <a href="?status=read" class="filter-btn <?php echo $status_filter === 'read' ? 'active' : ''; ?>">
                    <i class="fas fa-check-circle"></i> Read
                </a>
                <a href="?status=replied" class="filter-btn <?php echo $status_filter === 'replied' ? 'active' : ''; ?>">
                    <i class="fas fa-reply"></i> Replied
                </a>
                <a href="?status=archived" class="filter-btn <?php echo $status_filter === 'archived' ? 'active' : ''; ?>">
                    <i class="fas fa-archive"></i> Archived
                </a>
                <a href="?status=all" class="filter-btn <?php echo $status_filter === 'all' ? 'active' : ''; ?>">
                    <i class="fas fa-list"></i> All
                </a>
            </div>
            
            <div class="search-box">
                <i class="fas fa-search"></i>
                <form method="GET" action="">
                    <input type="hidden" name="status" value="<?php echo $status_filter; ?>">
                    <input type="text" name="search" placeholder="Search messages..." value="<?php echo htmlspecialchars($search); ?>" onchange="this.form.submit()">
                </form>
            </div>
        </div>
    </div>
    
    <!-- Success/Error Messages -->
    <?php if (isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Messages List -->
    <?php if (!empty($messages)): ?>
        <?php foreach ($messages as $message): ?>
            <div class="message-card <?php echo $message['is_read'] == 0 ? 'unread' : ''; ?>" id="message-<?php echo $message['id']; ?>">
                <div class="message-header" onclick="toggleMessageBody(<?php echo $message['id']; ?>)">
                    <div class="message-info">
                        <h5><?php echo htmlspecialchars($message['name']); ?> <small>&lt;<?php echo htmlspecialchars($message['email']); ?>&gt;</small></h5>
                        <small><i class="far fa-calendar-alt me-1"></i> <?php echo date('M d, Y H:i', strtotime($message['created_at'])); ?></small>
                    </div>
                    <div>
                        <span class="message-badge badge-<?php echo $message['status']; ?>">
                            <?php echo ucfirst($message['status']); ?>
                        </span>
                    </div>
                </div>
                <div class="message-subject">
                    <strong>Subject:</strong> <?php echo htmlspecialchars($message['subject']); ?>
                </div>
                <div class="message-body" id="message-body-<?php echo $message['id']; ?>">
                    <div class="message-content">
                        <strong>Message:</strong><br>
                        <?php echo nl2br(htmlspecialchars($message['message'])); ?>
                    </div>
                    <?php if ($message['admin_notes']): ?>
                        <div class="message-content" style="background: #e8f4f8; padding: 10px; border-radius: 8px;">
                            <strong><i class="fas fa-reply-all"></i> Admin Response:</strong><br>
                            <?php echo nl2br(htmlspecialchars($message['admin_notes'])); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="message-actions">
                    <?php if ($message['is_read'] == 0): ?>
                        <a href="?mark_read=1&id=<?php echo $message['id']; ?>" class="btn btn-sm btn-outline-info">
                            <i class="fas fa-check-double"></i> Mark as Read
                        </a>
                    <?php endif; ?>
                    <button class="btn btn-sm btn-outline-primary" onclick="checkUserAndShowReplyForm(<?php echo $message['id']; ?>, '<?php echo htmlspecialchars($message['name']); ?>', '<?php echo htmlspecialchars($message['email']); ?>')">
                        <i class="fas fa-reply"></i> Reply
                    </button>
                    <a href="?archive=1&id=<?php echo $message['id']; ?>" class="btn btn-sm btn-outline-secondary" onclick="return confirm('Archive this message?')">
                        <i class="fas fa-archive"></i> Archive
                    </a>
                    <a href="?delete=1&id=<?php echo $message['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this message? This action cannot be undone.')">
                        <i class="fas fa-trash"></i> Delete
                    </a>
                </div>
                <div class="reply-form" id="reply-form-<?php echo $message['id']; ?>">
                    <!-- Reply form will be dynamically populated via JavaScript -->
                </div>
            </div>
        <?php endforeach; ?>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <nav>
            <ul class="pagination">
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>">
                            Previous
                        </a>
                    </li>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>">
                            Next
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>
        
    <?php else: ?>
        <div class="dashboard-card">
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                <h4 class="text-muted">No messages found</h4>
                <p class="text-muted">There are no contact messages matching your criteria.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- User Check Modal -->
<div class="modal fade" id="userCheckModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-check me-2"></i>User Verification</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="userCheckModalBody">
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2">Checking user information...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    let pendingMessageId = null;
    let pendingMessageName = null;
    let pendingMessageEmail = null;
    let userCheckModal = null;
    let replyFormTimeout = null;
    let activeReplyFormId = null;
    
    // Menu toggle for mobile
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    
    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
        });
    }
    
    // Toggle message body
    function toggleMessageBody(id) {
        const body = document.getElementById(`message-body-${id}`);
        if (body) {
            body.classList.toggle('show');
        }
    }
    
    // Helper function to escape HTML
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    // Function to show temporary notification
    function showTemporaryNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
        notification.style.cssText = `
            bottom: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            animation: slideInRight 0.3s ease;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        `;
        notification.innerHTML = `
            <i class="fas ${type === 'info' ? 'fa-info-circle' : 'fa-check-circle'} me-2"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.style.transition = 'opacity 0.5s ease';
            notification.style.opacity = '0';
            setTimeout(() => notification.remove(), 500);
        }, 3000);
    }
    
    // Function to add timer to reply form
    function addTimerToReplyForm(formDiv, messageId) {
        if (formDiv.querySelector('.form-timer')) return;
        
        const timerDiv = document.createElement('div');
        timerDiv.className = 'form-timer alert alert-info mt-2 mb-0 p-2';
        timerDiv.style.cssText = 'font-size: 12px; display: flex; align-items: center; gap: 8px;';
        timerDiv.innerHTML = `
            <i class="fas fa-hourglass-half"></i>
            <span>This form will remain visible for <strong id="countdown-${messageId}">8</strong> seconds. Type your reply or it will close automatically.</span>
        `;
        
        const form = formDiv.querySelector('form');
        if (form) {
            form.insertBefore(timerDiv, form.firstChild);
        }
        
        let secondsLeft = 8;
        const countdownElement = document.getElementById(`countdown-${messageId}`);
        
        const countdownInterval = setInterval(() => {
            if (!formDiv.classList.contains('show')) {
                clearInterval(countdownInterval);
                return;
            }
            
            secondsLeft--;
            if (countdownElement) countdownElement.textContent = secondsLeft;
            
            if (secondsLeft <= 3 && timerDiv) {
                timerDiv.classList.remove('alert-info');
                timerDiv.classList.add('alert-warning');
                const icon = timerDiv.querySelector('i');
                if (icon) {
                    icon.classList.remove('fa-hourglass-half');
                    icon.classList.add('fa-hourglass-end');
                }
            }
            
            if (secondsLeft <= 0) clearInterval(countdownInterval);
        }, 1000);
    }
    
    // Function to hide reply form after delay
    function hideReplyFormAfterDelay(messageId) {
        const replyFormDiv = document.getElementById(`reply-form-${messageId}`);
        if (replyFormDiv && replyFormDiv.classList.contains('show')) {
            const textarea = replyFormDiv.querySelector('textarea');
            if (textarea && textarea.value.trim().length > 0) {
                console.log('User is typing, form remains visible');
                return;
            }
            
            if (replyFormDiv.querySelector('.alert-success')) {
                return;
            }
            
            replyFormDiv.classList.remove('show');
            
            if (replyFormTimeout) {
                clearTimeout(replyFormTimeout);
                replyFormTimeout = null;
            }
            
            showTemporaryNotification('Reply form closed. Click Reply button again to reopen.', 'info');
        }
    }
    
    // Hide reply form
    function hideReplyForm(id) {
        const form = document.getElementById(`reply-form-${id}`);
        if (form) {
            form.classList.remove('show');
            form.innerHTML = '';
        }
        if (replyFormTimeout) {
            clearTimeout(replyFormTimeout);
            replyFormTimeout = null;
        }
        activeReplyFormId = null;
    }
    
    // Main function to check user and show reply form
    function checkUserAndShowReplyForm(id, name, email) {
        pendingMessageId = id;
        pendingMessageName = name;
        pendingMessageEmail = email;
        
        if (replyFormTimeout) {
            clearTimeout(replyFormTimeout);
            replyFormTimeout = null;
        }
        
        if (userCheckModal) userCheckModal.show();
        
        fetch(`?check_user=1&email=${encodeURIComponent(email)}`)
            .then(response => response.json())
            .then(data => {
                const modalBody = document.getElementById('userCheckModalBody');
                
                if (data.exists) {
                    modalBody.innerHTML = `
                        <div class="user-info-card">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <strong>User Found!</strong>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">User Information:</label>
                            <p class="mb-1"><i class="fas fa-user me-2"></i> Name: ${escapeHtml(data.user.name)}</p>
                            <p class="mb-1"><i class="fas fa-envelope me-2"></i> Email: ${escapeHtml(data.user.email)}</p>
                            <p class="mb-0"><i class="fas fa-id-card me-2"></i> User ID: ${data.user.id}</p>
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            This user has a registered account. The reply will appear in their notifications panel.
                        </div>
                        <form method="POST" action="">
                            <input type="hidden" name="message_id" value="${pendingMessageId}">
                            <input type="hidden" name="user_exists" value="1">
                            <input type="hidden" name="reply_via_email" value="0">
                            <div class="mb-3">
                                <label class="form-label">Reply Message</label>
                                <textarea class="form-control" name="reply_message" rows="4" placeholder="Type your reply here..." required></textarea>
                            </div>
                            <div class="mb-3">
                                <button type="submit" name="send_reply" class="btn btn-primary w-100">
                                    <i class="fas fa-paper-plane"></i> Send Reply (via System Notification)
                                </button>
                            </div>
                        </form>
                    `;
                } else {
                    modalBody.innerHTML = `
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>User Not Found!</strong> This email address is not registered in our system.
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Contact Information:</label>
                            <p class="mb-1"><i class="fas fa-user me-2"></i> Name: ${escapeHtml(name)}</p>
                            <p class="mb-0"><i class="fas fa-envelope me-2"></i> Email: ${escapeHtml(email)}</p>
                        </div>
                        <div class="alert alert-secondary">
                            <i class="fas fa-envelope me-2"></i>
                            Since this user is not registered, the reply will be sent via email.
                        </div>
                        <form method="POST" action="">
                            <input type="hidden" name="message_id" value="${pendingMessageId}">
                            <input type="hidden" name="user_exists" value="0">
                            <input type="hidden" name="reply_via_email" value="1">
                            <div class="mb-3">
                                <label class="form-label">Reply Message</label>
                                <textarea class="form-control" name="reply_message" rows="4" placeholder="Type your reply here..." required></textarea>
                            </div>
                            <div class="mb-3">
                                <button type="submit" name="send_reply" class="btn btn-primary w-100">
                                    <i class="fas fa-envelope"></i> Send Reply via Email
                                </button>
                            </div>
                        </form>
                    `;
                }
                
                setTimeout(() => {
                    if (userCheckModal) userCheckModal.hide();
                    
                    const replyFormDiv = document.getElementById(`reply-form-${pendingMessageId}`);
                    if (replyFormDiv) {
                        replyFormDiv.innerHTML = modalBody.querySelector('form').outerHTML;
                        replyFormDiv.classList.add('show');
                        activeReplyFormId = pendingMessageId;
                        replyFormDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        
                        addTimerToReplyForm(replyFormDiv, pendingMessageId);
                        
                        const randomDelay = Math.floor(Math.random() * (8000 - 5000 + 1)) + 5000;
                        console.log(`Reply form will auto-hide in ${randomDelay/1000} seconds`);
                        
                        replyFormTimeout = setTimeout(() => {
                            if (replyFormDiv && replyFormDiv.classList.contains('show')) {
                                const textarea = replyFormDiv.querySelector('textarea');
                                if (textarea && textarea.value.trim().length > 0) {
                                    console.log('User is typing, keeping form visible');
                                    replyFormTimeout = setTimeout(() => {
                                        hideReplyFormAfterDelay(pendingMessageId);
                                    }, randomDelay);
                                } else {
                                    hideReplyFormAfterDelay(pendingMessageId);
                                }
                            }
                            replyFormTimeout = null;
                        }, randomDelay);
                    }
                }, 500);
            })
            .catch(error => {
                const modalBody = document.getElementById('userCheckModalBody');
                modalBody.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        An error occurred. Please try again.
                    </div>
                `;
                setTimeout(() => {
                    if (userCheckModal) userCheckModal.hide();
                }, 2000);
            });
    }
    
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);
    
    // Initialize modal
    document.addEventListener('DOMContentLoaded', function() {
        userCheckModal = new bootstrap.Modal(document.getElementById('userCheckModal'));
    });
    
    // Monitor typing activity
    setInterval(() => {
        const activeForms = document.querySelectorAll('.reply-form.show');
        activeForms.forEach(form => {
            const textarea = form.querySelector('textarea');
            if (textarea && textarea.value.trim().length > 0) {
                form.classList.add('has-typing');
                if (replyFormTimeout && activeReplyFormId) {
                    clearTimeout(replyFormTimeout);
                    replyFormTimeout = setTimeout(() => {
                        hideReplyFormAfterDelay(activeReplyFormId);
                        replyFormTimeout = null;
                    }, 10000);
                }
            } else {
                form.classList.remove('has-typing');
            }
        });
    }, 2000);
    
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
    
    // Add CSS animations
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        .reply-form { transition: all 0.3s ease; }
        .reply-form.show { animation: slideInRight 0.3s ease; }
        .form-timer { transition: all 0.3s ease; }
        .has-typing textarea {
            border-color: #28a745;
            box-shadow: 0 0 0 2px rgba(40, 167, 69, 0.25);
        }
    `;
    document.head.appendChild(style);
</script>

</body>
</html>
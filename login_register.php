<?php
/**
 * Login & Registration Page - With Forgot Password System
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database
require_once 'config/database.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
        header('Location: admin/dashboard.php');
    } elseif (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'verifier') {
        header('Location: verifier/dashboard.php');
    } else {
        header('Location: dashboard.php');
    }
    exit();
}

// Initialize variables
$activeTab = isset($_GET['tab']) && $_GET['tab'] === 'register' ? 'register' : 'login';
$showForgotPassword = isset($_GET['forgot']) && $_GET['forgot'] === 'true';
$errors = [];
$success = [];
$debug = [];

// Handle Forgot Password Request (Send Reset Link)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['forgot_password'])) {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $errors[] = 'Email address is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address';
    } else {
        try {
            // Check if user exists
            $stmt = $pdo->prepare("SELECT id, username, email FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Generate unique reset token
                $reset_token = bin2hex(random_bytes(32));
                $token_expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Save token in database
                $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE id = ?");
                $stmt->execute([$reset_token, $token_expiry, $user['id']]);
                
                // In a production environment, send email here
                // For now, we'll show the reset link directly for demo purposes
                $reset_link = "login_register.php?reset_token=" . $reset_token;
                
                $_SESSION['reset_link'] = $reset_link;
                $_SESSION['reset_email'] = $email;
                $success[] = 'Password reset link has been generated. Use the link below to reset your password.';
            } else {
                // Don't reveal if email exists for security
                $success[] = 'If an account exists with that email, you will receive a password reset link.';
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

// Handle Password Reset (Set New Password)
if (isset($_GET['reset_token'])) {
    $reset_token = $_GET['reset_token'];
    $valid_token = false;
    $user_id = null;
    
    try {
        $stmt = $pdo->prepare("SELECT id, email FROM users WHERE reset_token = ? AND reset_token_expiry > NOW() AND is_active = 1");
        $stmt->execute([$reset_token]);
        $user = $stmt->fetch();
        
        if ($user) {
            $valid_token = true;
            $user_id = $user['id'];
            $reset_email = $user['email'];
        }
    } catch (PDOException $e) {
        $errors[] = 'Invalid or expired reset link.';
    }
}

// Handle Reset Password Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $reset_token = $_POST['reset_token'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($new_password)) {
        $errors[] = 'New password is required';
    } elseif (strlen($new_password) < 6) {
        $errors[] = 'Password must be at least 6 characters';
    } elseif ($new_password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_token_expiry > NOW() AND is_active = 1");
            $stmt->execute([$reset_token]);
            $user = $stmt->fetch();
            
            if ($user) {
                $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE id = ?");
                $stmt->execute([$hashedPassword, $user['id']]);
                
                $_SESSION['password_reset_success'] = 'Your password has been reset successfully. Please login with your new password.';
                header('Location: login_register.php?tab=login&reset_success=1');
                exit();
            } else {
                $errors[] = 'Invalid or expired reset link. Please request a new one.';
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

// Handle Registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $debug[] = 'Registration form submitted';
    
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $agree_terms = isset($_POST['terms']) ? true : false;
    
    $debug[] = "Username: $username, Email: $email";
    
    // Basic validation
    if (empty($username)) {
        $errors[] = 'Username is required';
    } elseif (strlen($username) < 3) {
        $errors[] = 'Username must be at least 3 characters';
    }
    
    if (empty($email)) {
        $errors[] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address';
    }
    
    if (empty($password)) {
        $errors[] = 'Password is required';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters';
    }
    
    if ($password !== $password_confirm) {
        $errors[] = 'Passwords do not match';
    }
    
    if (!$agree_terms) {
        $errors[] = 'You must agree to the Terms and Conditions';
    }
    
    // If no errors, proceed with registration
    if (empty($errors)) {
        try {
            // Check if username exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $errors[] = 'Username already taken';
                $debug[] = 'Username already exists';
            }
            
            // Check if email exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'Email already registered';
                $debug[] = 'Email already exists';
            }
            
            // If no duplicate errors, create user
            if (empty($errors)) {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $debug[] = 'Hashed password created';
                
                $insertStmt = $pdo->prepare("
                    INSERT INTO users (
                        username, email, password, first_name, last_name, phone, 
                        role_id, is_verified, is_active, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, 3, 1, 1, NOW())
                ");
                
                $result = $insertStmt->execute([
                    $username, $email, $hashedPassword, $first_name, $last_name, $phone
                ]);
                
                if ($result) {
                    $userId = $pdo->lastInsertId();
                    $debug[] = "User created with ID: $userId";
                    
                    // Set success message in session
                    $_SESSION['registration_success'] = [
                        'message' => 'Your account has been created successfully! Please login to continue.',
                        'email' => $email
                    ];
                    
                    // Redirect to login page
                    header('Location: login_register.php?tab=login&success=1');
                    exit();
                } else {
                    $errors[] = 'Failed to create user account';
                    $debug[] = 'Insert failed';
                }
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
            $debug[] = 'PDO Exception: ' . $e->getMessage();
        }
    }
}

// Handle Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $debug[] = 'Login form submitted';
    
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    $debug[] = "Login attempt for email: $email";
    
    if (empty($email)) {
        $errors[] = 'Email is required';
    }
    if (empty($password)) {
        $errors[] = 'Password is required';
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                SELECT u.*, r.name as role_name 
                FROM users u 
                LEFT JOIN roles r ON u.role_id = r.id 
                WHERE u.email = ? AND u.is_active = 1
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            $debug[] = $user ? 'User found' : 'User not found';
            
            if ($user && password_verify($password, $user['password'])) {
                $debug[] = 'Password verified';
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = !empty($user['first_name']) ? $user['first_name'] . ' ' . $user['last_name'] : $user['username'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role_name'];
                $_SESSION['user_role_id'] = $user['role_id'];
                $_SESSION['welcome_message'] = 'Welcome back, ' . $_SESSION['user_name'] . '!';
                
                // Update last login
                $updateStmt = $pdo->prepare("UPDATE users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?");
                $updateStmt->execute([$_SERVER['REMOTE_ADDR'] ?? null, $user['id']]);
                
                $debug[] = 'Redirecting based on role: ' . $user['role_name'];
                
                // Role-based redirect
                if ($user['role_name'] === 'admin') {
                    header('Location: admin/dashboard.php');
                } elseif ($user['role_name'] === 'verifier') {
                    header('Location: verifier/dashboard.php');
                } else {
                    header('Location: dashboard.php');
                }
                exit();
            } else {
                $errors[] = 'Invalid email or password';
                $debug[] = 'Invalid credentials';
            }
        } catch (PDOException $e) {
            $errors[] = 'Login error: ' . $e->getMessage();
            $debug[] = 'PDO Exception: ' . $e->getMessage();
        }
    }
}

// Check for registration success message
$registrationSuccess = null;
if (isset($_SESSION['registration_success'])) {
    $registrationSuccess = $_SESSION['registration_success'];
    unset($_SESSION['registration_success']);
} elseif (isset($_GET['success']) && $_GET['success'] == 1) {
    $registrationSuccess = [
        'message' => 'Your account has been created successfully! Please login to continue.',
        'email' => isset($_GET['email']) ? $_GET['email'] : ''
    ];
}

// Check for password reset success
if (isset($_GET['reset_success']) && $_GET['reset_success'] == 1 && isset($_SESSION['password_reset_success'])) {
    $passwordResetSuccess = $_SESSION['password_reset_success'];
    unset($_SESSION['password_reset_success']);
}

// Get reset link from session if exists
$resetLink = isset($_SESSION['reset_link']) ? $_SESSION['reset_link'] : null;
$resetEmail = isset($_SESSION['reset_email']) ? $_SESSION['reset_email'] : null;
unset($_SESSION['reset_link']);
unset($_SESSION['reset_email']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Login or Register for SoapVerify - Protect yourself from counterfeit soap products">
    <title>SoapVerify - Login or Register</title>
    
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
        }

        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            min-height: 100vh;
            background: linear-gradient(135deg, #1a5f7a 0%, #2c7da0 50%, #61a5c2 100%);
            background-attachment: fixed;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            animation: gradientBG 15s ease infinite;
            background-size: 200% 200%;
        }

        @keyframes gradientBG {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .container {
            max-width: 550px;
            width: 100%;
            margin: 0 auto;
        }

        .card {
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            margin: 0;
            overflow: hidden;
            background: white;
            transition: transform 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .card-header {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            border-radius: 0 !important;
            padding: 30px 20px;
            text-align: center;
        }

        .card-header i {
            font-size: 3rem;
            margin-bottom: 10px;
        }

        .card-header h2 {
            font-size: 1.8rem;
            font-weight: 700;
            margin: 0;
        }

        .card-header p {
            font-size: 0.85rem;
            opacity: 0.9;
            margin: 5px 0 0;
        }

        .card-body {
            padding: 30px;
        }

        /* Form Elements */
        .form-label {
            font-weight: 600;
            font-size: 0.85rem;
            margin-bottom: 8px;
            color: var(--dark-color);
            display: block;
            text-align: left;
        }

        .form-control {
            border-radius: 12px;
            border: 1px solid #e0e0e0;
            padding: 12px 15px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            width: 100%;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(44,125,160,0.2);
            outline: none;
        }

        /* Password Wrapper */
        .password-wrapper {
            position: relative;
            width: 100%;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #7f8c8d;
            z-index: 10;
            transition: color 0.3s ease;
        }

        .toggle-password:hover {
            color: var(--primary-color);
        }

        /* Button Styles */
        .btn-primary {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border: none;
            padding: 14px 20px;
            font-weight: 600;
            font-size: 1rem;
            border-radius: 50px;
            width: 100%;
            transition: all 0.3s ease;
            cursor: pointer;
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(44,125,160,0.4);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        .btn-outline-secondary {
            background: transparent;
            border: 1px solid #cbd5e0;
            padding: 12px 20px;
            font-weight: 500;
            font-size: 0.9rem;
            border-radius: 50px;
            width: 100%;
            transition: all 0.3s ease;
            cursor: pointer;
            color: #4a5568;
        }

        .btn-outline-secondary:hover {
            background: #f7fafc;
            border-color: var(--primary-color);
            color: var(--primary-color);
        }

        /* Tab Buttons */
        .tab-container {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .tab-btn {
            padding: 10px 35px;
            font-size: 1rem;
            font-weight: 600;
            border: none;
            background: transparent;
            color: #7f8c8d;
            border-radius: 50px;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .tab-btn.active {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            box-shadow: 0 4px 15px rgba(44,125,160,0.3);
        }

        .tab-btn:hover:not(.active) {
            background: #ecf0f1;
            color: var(--primary-color);
        }

        /* Alert Styles */
        .alert {
            border-radius: 16px;
            padding: 15px 20px;
            margin-bottom: 20px;
            border: none;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid var(--success-color);
        }

        .alert-danger {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid var(--danger-color);
        }

        .alert-info {
            background: #dbeafe;
            color: #1e40af;
            border-left: 4px solid var(--info-color);
        }

        .alert ul {
            margin-top: 8px;
            margin-bottom: 0;
            padding-left: 20px;
        }

        /* Form Check */
        .form-check {
            text-align: left;
            margin-bottom: 15px;
        }

        .form-check-input {
            margin-right: 8px;
        }

        .form-check-label {
            font-size: 0.85rem;
        }

        /* Divider */
        hr {
            margin: 20px 0;
            border-color: #e0e0e0;
        }

        /* Text Link */
        .text-center a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .text-center a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        /* Password Match Message */
        .password-match-message {
            display: block;
            margin-top: 8px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        /* Validation Styles */
        .form-control.is-valid {
            border-color: var(--success-color);
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 8 8'%3e%3cpath fill='%232ecc71' d='M2.3 6.73L.6 4.53c-.4-1.04.46-1.4 1.1-.8l1.1 1.4 3.4-3.8c.6-.63 1.6-.27 1.2.7l-4 4.6c-.43.5-.8.4-1.1.1z'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 12px center;
            background-size: 16px;
            padding-right: 40px;
        }

        .form-control.is-invalid {
            border-color: var(--danger-color);
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='%23e74c3c' viewBox='-2 -2 7 7'%3e%3cpath stroke='%23e74c3c' d='M0 0l3 3m0-3L0 3'/%3e%3ccircle r='.5'/%3e%3ccircle cx='3' r='.5'/%3e%3ccircle cy='3' r='.5'/%3e%3ccircle cx='3' cy='3' r='.5'/%3e%3c/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            background-size: 16px;
            padding-right: 40px;
        }

        /* Reset Link Box */
        .reset-link-box {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 12px;
            padding: 15px;
            margin-top: 15px;
        }

        .reset-link-box code {
            background: #e2e8f0;
            padding: 8px 12px;
            border-radius: 8px;
            display: block;
            word-break: break-all;
            font-size: 0.8rem;
        }

        /* Back to Login Link */
        .back-to-login {
            text-align: center;
            margin-top: 20px;
        }

        /* Debug Info */
        .debug {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 12px;
            margin-top: 20px;
            font-family: monospace;
            font-size: 0.7rem;
            overflow-x: auto;
            border: 1px solid #e0e0e0;
        }

        /* Responsive Breakpoints */
        @media (max-width: 576px) {
            body {
                padding: 15px;
            }
            
            .card-body {
                padding: 20px;
            }
            
            .card-header {
                padding: 20px 15px;
            }
            
            .card-header h2 {
                font-size: 1.4rem;
            }
            
            .card-header i {
                font-size: 2.5rem;
            }
            
            .tab-btn {
                padding: 8px 25px;
                font-size: 0.9rem;
            }
            
            .btn-primary, .btn-outline-secondary {
                padding: 12px 16px;
                font-size: 0.9rem;
            }
            
            .form-control {
                padding: 10px 12px;
                font-size: 0.85rem;
            }
        }

        @media (max-width: 400px) {
            .tab-btn {
                padding: 6px 20px;
                font-size: 0.85rem;
            }
            
            .card-body {
                padding: 15px;
            }
        }

        /* Print styles */
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .card {
                box-shadow: none;
                border: 1px solid #ddd;
            }
            .btn-primary, .tab-btn, .btn-outline-secondary {
                display: none;
            }
        }

        /* Row layout for name fields */
        .row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -10px;
        }
        
        .col-md-6 {
            flex: 0 0 50%;
            padding: 0 10px;
        }
        
        @media (max-width: 576px) {
            .col-md-6 {
                flex: 0 0 100%;
            }
        }

        /* Small text */
        .text-muted {
            font-size: 0.7rem;
            color: #7f8c8d;
            display: block;
            margin-top: 5px;
        }

        /* Animation for success */
        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(46,204,113,0.4); }
            50% { box-shadow: 0 0 0 10px rgba(46,204,113,0); }
        }
        
        .alert-success {
            animation: pulse 0.5s ease;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-soap"></i>
                        <h2>SoapVerify</h2>
                        <p>Protect yourself from counterfeit soap products</p>
                    </div>
                    
                    <div class="card-body">
                        <!-- Success Message -->
                        <?php if ($registrationSuccess): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                <strong>Registration Successful!</strong> <?php echo htmlspecialchars($registrationSuccess['message']); ?>
                                <?php if ($registrationSuccess['email']): ?>
                                    <br><small>We've pre-filled your email: <?php echo htmlspecialchars($registrationSuccess['email']); ?></small>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Password Reset Success Message -->
                        <?php if (isset($passwordResetSuccess)): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                <strong>Password Reset Successful!</strong> <?php echo htmlspecialchars($passwordResetSuccess); ?>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Error Messages -->
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                <strong>Please fix the following errors:</strong>
                                <ul class="mb-0 mt-2">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?php echo htmlspecialchars($error); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Success Messages from Forgot Password -->
                        <?php if (!empty($success)): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <?php foreach ($success as $s): ?>
                                    <p class="mb-1"><?php echo htmlspecialchars($s); ?></p>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Reset Link Display -->
                        <?php if ($resetLink): ?>
                            <div class="reset-link-box">
                                <i class="fas fa-link me-2"></i>
                                <strong>Password Reset Link (Demo):</strong>
                                <code class="mt-2"><?php echo htmlspecialchars($resetLink); ?></code>
                                <small class="text-muted d-block mt-2">Click this link to reset your password. In production, this would be sent via email.</small>
                                <a href="<?php echo htmlspecialchars($resetLink); ?>" class="btn btn-primary mt-3" style="width: auto; padding: 8px 20px;">
                                    <i class="fas fa-external-link-alt me-2"></i> Proceed to Reset
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Password Reset Form (when reset token is present) -->
                        <?php if (isset($_GET['reset_token']) && $valid_token): ?>
                            <h4 class="text-center mb-4">
                                <i class="fas fa-key me-2"></i>Reset Your Password
                            </h4>
                            <p class="text-center text-muted mb-4">Create a new password for your account.</p>
                            
                            <form method="POST" action="">
                                <input type="hidden" name="reset_token" value="<?php echo htmlspecialchars($reset_token); ?>">
                                
                                <div class="mb-3">
                                    <label for="new_password" class="form-label">New Password *</label>
                                    <div class="password-wrapper">
                                        <input type="password" 
                                               class="form-control" 
                                               id="new_password" 
                                               name="new_password" 
                                               placeholder="Enter new password"
                                               required>
                                        <i class="fas fa-eye toggle-password" data-target="new_password"></i>
                                    </div>
                                    <span class="text-muted">Must be at least 6 characters</span>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirm Password *</label>
                                    <div class="password-wrapper">
                                        <input type="password" 
                                               class="form-control" 
                                               id="confirm_password" 
                                               name="confirm_password" 
                                               placeholder="Confirm your new password"
                                               required>
                                        <i class="fas fa-eye toggle-password" data-target="confirm_password"></i>
                                    </div>
                                </div>
                                
                                <button type="submit" name="reset_password" class="btn-primary">
                                    <i class="fas fa-save me-2"></i>Reset Password
                                </button>
                            </form>
                            
                            <div class="back-to-login">
                                <a href="?tab=login">
                                    <i class="fas fa-arrow-left me-1"></i> Back to Login
                                </a>
                            </div>
                            
                        <!-- Forgot Password Form -->
                        <?php elseif ($showForgotPassword): ?>
                            <h4 class="text-center mb-4">
                                <i class="fas fa-key me-2"></i>Forgot Password?
                            </h4>
                            <p class="text-center text-muted mb-4">Enter your email address and we'll help you reset your password.</p>
                            
                            <form method="POST" action="?forgot=true">
                                <div class="mb-3">
                                    <label for="forgot_email" class="form-label">Email Address</label>
                                    <input type="email" 
                                           class="form-control" 
                                           id="forgot_email" 
                                           name="email" 
                                           placeholder="Enter your registered email"
                                           required>
                                </div>
                                
                                <button type="submit" name="forgot_password" class="btn-primary">
                                    <i class="fas fa-paper-plane me-2"></i>Send Reset Link
                                </button>
                            </form>
                            
                            <div class="back-to-login">
                                <a href="?tab=login">
                                    <i class="fas fa-arrow-left me-1"></i> Back to Login
                                </a>
                            </div>
                            
                        <!-- Tab Links (Login/Register) -->
                        <?php else: ?>
                            <div class="tab-container">
                                <a href="?tab=login" class="tab-btn <?php echo $activeTab === 'login' ? 'active' : ''; ?>">
                                    <i class="fas fa-sign-in-alt me-2"></i>Login
                                </a>
                                <a href="?tab=register" class="tab-btn <?php echo $activeTab === 'register' ? 'active' : ''; ?>">
                                    <i class="fas fa-user-plus me-2"></i>Register
                                </a>
                            </div>
                            
                            <!-- Login Form -->
                            <?php if ($activeTab === 'login'): ?>
                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email Address</label>
                                        <input type="email" 
                                               class="form-control" 
                                               id="email" 
                                               name="email" 
                                               value="<?php echo htmlspecialchars($registrationSuccess['email'] ?? ''); ?>"
                                               placeholder="Enter your email"
                                               required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="password" class="form-label">Password</label>
                                        <div class="password-wrapper">
                                            <input type="password" 
                                                   class="form-control" 
                                                   id="password" 
                                                   name="password" 
                                                   placeholder="Enter your password"
                                                   required>
                                            <i class="fas fa-eye toggle-password" data-target="password"></i>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3 form-check d-flex justify-content-between align-items-center">
                                        <div>
                                            <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                            <label class="form-check-label" for="remember">Remember me</label>
                                        </div>
                                        <div>
                                            <a href="?forgot=true" class="small">Forgot Password?</a>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" name="login" class="btn-primary">
                                        <i class="fas fa-sign-in-alt me-2"></i>Login
                                    </button>
                                </form>
                                <hr>
                                <div class="text-center">
                                    <p class="mb-0">Don't have an account? <a href="?tab=register">Register here</a></p>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Registration Form -->
                            <?php if ($activeTab === 'register'): ?>
                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label for="username" class="form-label">Username *</label>
                                        <input type="text" 
                                               class="form-control" 
                                               id="username" 
                                               name="username" 
                                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                                               placeholder="Choose a username"
                                               required>
                                        <span class="text-muted">Only letters, numbers, and underscores (3-50 characters)</span>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="reg_email" class="form-label">Email Address *</label>
                                        <input type="email" 
                                               class="form-control" 
                                               id="reg_email" 
                                               name="email" 
                                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                               placeholder="Enter your email"
                                               required>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="first_name" class="form-label">First Name</label>
                                            <input type="text" 
                                                   class="form-control" 
                                                   id="first_name" 
                                                   name="first_name" 
                                                   value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>"
                                                   placeholder="First name">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="last_name" class="form-label">Last Name</label>
                                            <input type="text" 
                                                   class="form-control" 
                                                   id="last_name" 
                                                   name="last_name" 
                                                   value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>"
                                                   placeholder="Last name">
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="phone" class="form-label">Phone Number</label>
                                        <input type="tel" 
                                               class="form-control" 
                                               id="phone" 
                                               name="phone" 
                                               value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                                               placeholder="+254 700 000 000">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="reg_password" class="form-label">Password *</label>
                                        <div class="password-wrapper">
                                            <input type="password" 
                                                   class="form-control" 
                                                   id="reg_password" 
                                                   name="password" 
                                                   placeholder="Create a password"
                                                   required>
                                            <i class="fas fa-eye toggle-password" data-target="reg_password"></i>
                                        </div>
                                        <span class="text-muted">Must be at least 6 characters</span>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="password_confirm" class="form-label">Confirm Password *</label>
                                        <div class="password-wrapper">
                                            <input type="password" 
                                                   class="form-control" 
                                                   id="password_confirm" 
                                                   name="password_confirm" 
                                                   placeholder="Confirm your password"
                                                   required>
                                            <i class="fas fa-eye toggle-password" data-target="password_confirm"></i>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="terms" name="terms" required>
                                        <label class="form-check-label" for="terms">
                                            I agree to the <a href="terms.php" target="_blank">Terms and Conditions</a>
                                        </label>
                                    </div>
                                    
                                    <button type="submit" name="register" class="btn-primary">
                                        <i class="fas fa-user-plus me-2"></i>Create Account
                                    </button>
                                </form>
                                <hr>
                                <div class="text-center">
                                    <p class="mb-0">Already have an account? <a href="?tab=login">Login here</a></p>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <!-- Debug Information (Remove in production) -->
                        <?php if (!empty($debug)): ?>
                            <div class="debug">
                                <strong><i class="fas fa-bug me-1"></i> Debug Information:</strong><br>
                                <?php foreach ($debug as $d): ?>
                                    <?php echo htmlspecialchars($d); ?><br>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Toggle password visibility for all password fields
        document.querySelectorAll('.toggle-password').forEach(button => {
            button.addEventListener('click', function() {
                const targetId = this.getAttribute('data-target');
                const input = document.getElementById(targetId);
                
                if (input) {
                    if (input.type === 'password') {
                        input.type = 'text';
                        this.classList.remove('fa-eye');
                        this.classList.add('fa-eye-slash');
                    } else {
                        input.type = 'password';
                        this.classList.remove('fa-eye-slash');
                        this.classList.add('fa-eye');
                    }
                }
            });
        });
        
        // Password Match Validation Logic with Real-time Feedback
        document.addEventListener('DOMContentLoaded', function() {
            const passwordField = document.getElementById('reg_password');
            const confirmPasswordField = document.getElementById('password_confirm');
            
            if (passwordField && confirmPasswordField) {
                // Create message element for password match feedback
                const matchMessage = document.createElement('small');
                matchMessage.className = 'password-match-message';
                
                // Insert after confirm password field's parent wrapper
                const wrapper = confirmPasswordField.closest('.mb-3');
                if (wrapper) {
                    wrapper.appendChild(matchMessage);
                }
                
                // Function to check password match
                function checkPasswordMatch() {
                    const password = passwordField.value;
                    const confirmPassword = confirmPasswordField.value;
                    
                    if (confirmPassword.length === 0) {
                        matchMessage.innerHTML = '';
                        matchMessage.style.color = '';
                        confirmPasswordField.style.borderColor = '';
                        confirmPasswordField.classList.remove('is-valid', 'is-invalid');
                        passwordField.classList.remove('is-valid', 'is-invalid');
                        return;
                    }
                    
                    if (password === confirmPassword) {
                        matchMessage.innerHTML = '<i class="fas fa-check-circle"></i> Passwords match!';
                        matchMessage.style.color = '#2ecc71';
                        confirmPasswordField.classList.remove('is-invalid');
                        confirmPasswordField.classList.add('is-valid');
                        passwordField.classList.remove('is-invalid');
                        passwordField.classList.add('is-valid');
                    } else {
                        matchMessage.innerHTML = '<i class="fas fa-times-circle"></i> Passwords do not match';
                        matchMessage.style.color = '#e74c3c';
                        confirmPasswordField.classList.remove('is-valid');
                        confirmPasswordField.classList.add('is-invalid');
                        passwordField.classList.remove('is-valid');
                        passwordField.classList.add('is-invalid');
                    }
                }
                
                // Add event listeners
                passwordField.addEventListener('input', checkPasswordMatch);
                confirmPasswordField.addEventListener('input', checkPasswordMatch);
                confirmPasswordField.addEventListener('blur', checkPasswordMatch);
            }
            
            // Password match for reset password form
            const newPasswordField = document.getElementById('new_password');
            const confirmNewPasswordField = document.getElementById('confirm_password');
            
            if (newPasswordField && confirmNewPasswordField) {
                const resetMatchMessage = document.createElement('small');
                resetMatchMessage.className = 'password-match-message';
                const resetWrapper = confirmNewPasswordField.closest('.mb-3');
                if (resetWrapper) {
                    resetWrapper.appendChild(resetMatchMessage);
                }
                
                function checkResetPasswordMatch() {
                    const password = newPasswordField.value;
                    const confirmPassword = confirmNewPasswordField.value;
                    
                    if (confirmPassword.length === 0) {
                        resetMatchMessage.innerHTML = '';
                        resetMatchMessage.style.color = '';
                        confirmNewPasswordField.classList.remove('is-valid', 'is-invalid');
                        newPasswordField.classList.remove('is-valid', 'is-invalid');
                        return;
                    }
                    
                    if (password === confirmPassword) {
                        resetMatchMessage.innerHTML = '<i class="fas fa-check-circle"></i> Passwords match!';
                        resetMatchMessage.style.color = '#2ecc71';
                        confirmNewPasswordField.classList.remove('is-invalid');
                        confirmNewPasswordField.classList.add('is-valid');
                        newPasswordField.classList.remove('is-invalid');
                        newPasswordField.classList.add('is-valid');
                    } else {
                        resetMatchMessage.innerHTML = '<i class="fas fa-times-circle"></i> Passwords do not match';
                        resetMatchMessage.style.color = '#e74c3c';
                        confirmNewPasswordField.classList.remove('is-valid');
                        confirmNewPasswordField.classList.add('is-invalid');
                        newPasswordField.classList.remove('is-valid');
                        newPasswordField.classList.add('is-invalid');
                    }
                }
                
                newPasswordField.addEventListener('input', checkResetPasswordMatch);
                confirmNewPasswordField.addEventListener('input', checkResetPasswordMatch);
            }
        });
        
        // Auto redirect after registration success
        <?php if ($registrationSuccess): ?>
            setTimeout(function() {
                window.location.href = '?tab=login';
            }, 3000);
        <?php endif; ?>
        
        // Auto redirect after password reset success
        <?php if (isset($passwordResetSuccess)): ?>
            setTimeout(function() {
                window.location.href = '?tab=login';
            }, 3000);
        <?php endif; ?>
        
        // Smooth fade out for alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transition = 'opacity 0.5s ease';
                    setTimeout(() => {
                        if (alert.parentNode) alert.remove();
                    }, 500);
                }, 4000);
            });
        }, 1000);
    </script>
</body>
</html>
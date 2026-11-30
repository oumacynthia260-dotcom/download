<?php
/**
 * AJAX endpoint to get unread notification count
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    echo '0';
    exit();
}

require_once '../config/database.php';

$userId = $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM notifications 
        WHERE user_id = :user_id AND is_read = 0
    ");
    $stmt->execute(['user_id' => $userId]);
    $result = $stmt->fetch();
    
    echo $result['count'];
} catch (PDOException $e) {
    echo '0';
}
?>
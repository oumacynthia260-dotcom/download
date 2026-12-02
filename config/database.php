<?php
// config/database.php

// Database configuration (InfinityFree)
$db_host = 'localhost';   // MySQL Hostname
$db_name = 'soap_verification_system'; // Your database name
$db_user = 'root';              // MySQL Username
$db_pass = '';                // MySQL Password

try {
    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("Database connection failed. Please try again later.");
}
?>

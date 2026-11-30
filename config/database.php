<?php
// config/database.php

// Database configuration (InfinityFree)
$db_host = 'sql206.infinityfree.com';   // MySQL Hostname
$db_name = 'if0_41677783_soap_verification_system'; // Your database name
$db_user = 'if0_41677783';              // MySQL Username
$db_pass = 'XY5CuAekxu';                // MySQL Password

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

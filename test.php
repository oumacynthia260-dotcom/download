<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Testing Database Connection</h2>";

// Test database connection
require_once 'config/database.php';

if (isset($pdo)) {
    echo "✅ Database connection successful<br>";
    
    // Test query
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $result = $stmt->fetch();
    echo "✅ Total users: " . $result['count'] . "<br>";
    
    // Check admin user
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
    $stmt->execute(['email' => 'admin@soapverify.com']);
    $admin = $stmt->fetch();
    
    if ($admin) {
        echo "✅ Admin user exists<br>";
        echo "Admin username: " . $admin['username'] . "<br>";
    } else {
        echo "❌ Admin user not found. Please run the database schema first.<br>";
    }
    
} else {
    echo "❌ Database connection failed<br>";
}

echo "<h3>POST Test:</h3>";
echo "<form method='POST'>";
echo "<input type='text' name='test' value='test'>";
echo "<button type='submit' name='submit'>Submit</button>";
echo "</form>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "Form submitted successfully!<br>";
    echo "POST data: " . print_r($_POST, true);
}
?>
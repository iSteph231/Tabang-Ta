<?php
require_once __DIR__ . '/includes/config.php';

try {
    $pdo = getDB();
    echo "Connected to database successfully!<br>";
    
    // Check if users table exists
    $result = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($result->rowCount() > 0) {
        echo "✓ Users table exists<br>";
    } else {
        echo "✗ Users table does NOT exist<br>";
        echo "You need to run the database schema first!<br>";
    }
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "<br>";
    if ($e->getCode() == 1049) {
        echo "Database 'tabangta_db' doesn't exist. Please create it first.<br>";
    }
}
?>
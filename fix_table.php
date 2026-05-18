<?php
// ============================================================
// Add Help Points Column to Users Table
// File: add_help_points.php
// ============================================================

require_once __DIR__ . '/includes/config.php';

echo "<pre>";

try {
    $pdo = getDB();
    
    // Check if column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'help_points'");
    $columnExists = $stmt->rowCount() > 0;
    
    if (!$columnExists) {
        echo "Adding help_points column to users table...\n";
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `help_points` INT(11) NOT NULL DEFAULT 0 AFTER `is_muted`");
        echo "✅ Column 'help_points' added successfully!\n";
    } else {
        echo "✅ Column 'help_points' already exists.\n";
    }
    
    // Update any NULL values to 0
    $pdo->exec("UPDATE `users` SET `help_points` = 0 WHERE `help_points` IS NULL");
    echo "✅ Updated NULL values to 0\n";
    
    // Show current users with their points
    $stmt = $pdo->query("SELECT id, username, full_name, help_points FROM users ORDER BY help_points DESC");
    $users = $stmt->fetchAll();
    
    echo "\nCurrent Users and Help Points:\n";
    echo "================================\n";
    foreach ($users as $user) {
        echo "ID: {$user['id']} | Username: {$user['username']} | Name: {$user['full_name']} | Points: {$user['help_points']}\n";
    }
    
    echo "\n✅ Fix complete! The error should now be resolved.\n";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

echo "</pre>";
?>
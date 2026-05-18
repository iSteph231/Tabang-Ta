<?php
// ============================================================
// Debug Password Issues
// File: debug_password.php
// ============================================================

require_once __DIR__ . '/includes/config.php';

echo "<h1>Password Debug Tool</h1>";

try {
    $pdo = getDB();
    
    // Get all users
    $stmt = $pdo->query("SELECT id, username, email, password, LENGTH(password) as pwd_length FROM users");
    $users = $stmt->fetchAll();
    
    echo "<h2>Users in Database:</h2>";
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Password Hash</th><th>Hash Length</th><th>Valid Hash?</th></tr>";
    
    foreach ($users as $user) {
        // Check if password hash is valid
        $isValid = password_get_info($user['password'])['algo'] !== 0;
        
        echo "<tr>";
        echo "<td>{$user['id']}</td>";
        echo "<td>{$user['username']}</td>";
        echo "<td>{$user['email']}</td>";
        echo "<td><small>" . htmlspecialchars(substr($user['password'], 0, 30)) . "...</small></td>";
        echo "<td>{$user['pwd_length']}</td>";
        echo "<td>" . ($isValid ? "✅ Yes" : "❌ No") . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h2>Test Login with Specific User:</h2>";
    echo "<form method='POST'>";
    echo "Username: <input type='text' name='test_user' required><br><br>";
    echo "Password: <input type='text' name='test_pass' required><br><br>";
    echo "<button type='submit'>Test Login</button>";
    echo "</form>";
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_user']) && isset($_POST['test_pass'])) {
        $testUser = $_POST['test_user'];
        $testPass = $_POST['test_pass'];
        
        echo "<h3>Test Results for: $testUser</h3>";
        
        // Find user
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$testUser, $testUser]);
        $user = $stmt->fetch();
        
        if ($user) {
            echo "✅ User found!<br>";
            echo "Username: " . $user['username'] . "<br>";
            echo "Email: " . $user['email'] . "<br>";
            echo "Stored hash: " . $user['password'] . "<br>";
            echo "Hash length: " . strlen($user['password']) . "<br>";
            
            // Test password verification
            $verifyResult = password_verify($testPass, $user['password']);
            echo "Password verify result: " . ($verifyResult ? "✅ SUCCESS" : "❌ FAILED") . "<br>";
            
            if (!$verifyResult) {
                echo "<br><b>🔧 Troubleshooting:</b><br>";
                echo "1. The password in database might not be properly hashed<br>";
                echo "2. The password you're testing might be different<br>";
                echo "3. There might be special characters or spaces<br>";
                
                // Create a new hash for comparison
                $newHash = password_hash($testPass, PASSWORD_BCRYPT);
                echo "<br>New hash for '$testPass': " . $newHash . "<br>";
                echo "This is what the password SHOULD look like in database<br>";
            }
        } else {
            echo "❌ User not found!<br>";
        }
    }
    
    echo "<h2>Fix Password - Reset a User's Password</h2>";
    echo "<form method='POST' action='fix_password.php'>";
    echo "Username: <input type='text' name='fix_user' required><br><br>";
    echo "New Password: <input type='text' name='new_pass' value='admin123' required><br><br>";
    echo "<button type='submit'>Reset Password</button>";
    echo "</form>";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
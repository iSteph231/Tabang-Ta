<?php
// ============================================================
// Fix Password Issues
// File: fix_password.php
// ============================================================

require_once __DIR__ . '/includes/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fix_user']) && isset($_POST['new_pass'])) {
    $username = $_POST['fix_user'];
    $newPassword = $_POST['new_pass'];
    
    try {
        $pdo = getDB();
        
        // Hash the password properly
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        
        // Update the user's password
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
        $result = $stmt->execute([$hashedPassword, $username]);
        
        if ($result && $stmt->rowCount() > 0) {
            echo "<h2 style='color: green'>✅ Password reset successfully for user: $username</h2>";
            echo "New password: <strong>$newPassword</strong><br>";
            echo "New hash: <code>" . $hashedPassword . "</code><br>";
            echo "<br><a href='debug_password.php'>Go back to debug tool</a>";
            echo "<br><a href='login_ajax.php'>Try logging in now</a>";
        } else {
            echo "<h2 style='color: red'>❌ User not found: $username</h2>";
            echo "<a href='debug_password.php'>Go back</a>";
        }
        
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
} else {
    header('Location: debug_password.php');
    exit;
}
?>
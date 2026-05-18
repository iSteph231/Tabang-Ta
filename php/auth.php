<?php
// ============================================================
// TabangTa — Authentication Handler
// File: php/auth.php
// Handles: login, register, forgot password, logout
// ============================================================

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../includes/config.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
$pdo = getDB();

switch ($action) {

    // ── LOGIN ───────────────────────────────────────────────
    case 'login':
        $identifier = trim($_POST['identifier'] ?? '');
        $password   = $_POST['password'] ?? '';

        if (!$identifier || !$password) {
            jsonResponse(false, 'Please enter both username/email and password.');
        }

        // Find user by email or username
        $stmt = $pdo->prepare('SELECT * FROM users WHERE (email = ? OR username = ?) AND role != "guest" LIMIT 1');
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            jsonResponse(false, 'Invalid credentials.');
        }

        if ($user['is_muted']) {
            jsonResponse(false, 'Your account is muted. Please contact an admin.');
        }

        // Initialize Session
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role']      = $user['role'];
        $_SESSION['barangay']  = $user['barangay'];

        jsonResponse(true, "Welcome back, {$user['full_name']}!", [
            'role' => $user['role'],
            'name' => $user['full_name']
        ]);
        break;

    // ── REGISTER ────────────────────────────────────────────
    case 'register':
        $name     = trim($_POST['full_name'] ?? '');
        $user     = trim($_POST['username']  ?? '');
        $email    = trim($_POST['email']     ?? '');
        $phone    = trim($_POST['contact']   ?? '');
        $brgy     = trim($_POST['barangay']  ?? '');
        $pass     = $_POST['password']       ?? '';
        $confirm  = $_POST['confirm']        ?? '';

        // Basic Validations
        if (!$name || !$user || !$email || !$phone || !$brgy || !$pass) {
            jsonResponse(false, 'All fields are required.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(false, 'Invalid email format.');
        }
        if (!preg_match('/^(09|\+639)\d{9}$/', $phone)) {
            jsonResponse(false, 'Invalid PH mobile number (e.g. 09123456789).');
        }
        if (strlen($pass) < 8) {
            jsonResponse(false, 'Password must be at least 8 characters.');
        }
        if ($pass !== $confirm) {
            jsonResponse(false, 'Passwords do not match.');
        }

        // Check for existing User/Email
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1');
        $check->execute([$email, $user]);
        if ($check->fetch()) {
            jsonResponse(false, 'Username or Email already taken.');
        }

        // Insert User
        $hashedPass = password_hash($pass, PASSWORD_BCRYPT);
        $sql = 'INSERT INTO users (full_name, username, email, password, contact, barangay, role) VALUES (?, ?, ?, ?, ?, ?, "member")';
        $pdo->prepare($sql)->execute([$name, $user, $email, $hashedPass, $phone, $brgy]);
        
        $newId = $pdo->lastInsertId();

        // Auto-login after registration
        $_SESSION['user_id']   = $newId;
        $_SESSION['username']  = $user;
        $_SESSION['full_name'] = $name;
        $_SESSION['role']      = 'member';
        $_SESSION['barangay']  = $brgy;

        jsonResponse(true, 'Account created successfully!', ['role' => 'member']);
        break;

    // ── PASSWORD RECOVERY ───────────────────────────────────
    case 'forgot_password':
        $email = $_POST['email'] ?? '';
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) jsonResponse(false, 'No account found with that email.');

        $token = bin2hex(random_bytes(32));
        $expires = date("Y-m-d H:i:s", strtotime("+1 hour"));

        $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE email = ?")
            ->execute([$token, $expires, $email]);

        jsonResponse(true, 'Reset link generated.', ['link' => BASE_URL . "/reset_password.php?token=" . $token]);
        break;

    case 'reset_password':
        $token = $_POST['token'] ?? '';
        $newPass = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()");
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if (!$user) jsonResponse(false, 'Invalid or expired token.');

        $hashed = password_hash($newPass, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password=?, reset_token=NULL, reset_expires=NULL WHERE id=?")
            ->execute([$hashed, $user['id']]);

        jsonResponse(true, 'Password updated successfully.');
        break;

    // ── SESSION MANAGEMENT ──────────────────────────────────
    case 'logout':
        session_unset();
        session_destroy();
        jsonResponse(true, 'Logged out.');
        break;

    case 'check':
        if (isset($_SESSION['user_id'])) {
            jsonResponse(true, 'Session active', ['user_id' => $_SESSION['user_id']]);
        } else {
            jsonResponse(false, 'No active session');
        }
        break;

    default:
        jsonResponse(false, 'Invalid authentication action.');
        break;
}
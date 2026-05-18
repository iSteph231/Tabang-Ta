<?php
// ============================================================
// TabangTa — Core Configuration & Helpers
// File: includes/config.php
// ============================================================

// 1. Database Settings
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'tabangta_db');
define('BASE_URL', 'http://localhost/tabangta');

// 2. Start Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 3. Database Connection (Singleton)
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            // If it's an AJAX request, return JSON. Otherwise, die with a message.
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                jsonResponse(false, 'Database connection error.');
            }
            die("Database Error: " . $e->getMessage());
        }
    }
    return $pdo;
}

// 4. Session Helpers
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
}

// Get basic current user data in one array
function currentUser() {
    if (!isLoggedIn()) return null;
    return [
        'id'       => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'name'     => $_SESSION['full_name'],
        'role'     => $_SESSION['role'],
        'barangay' => $_SESSION['barangay']
    ];
}

// 5. Global Helpers (JSON & Sanitization)
function jsonResponse($success, $message, $extra = []) {
    header('Content-Type: application/json');
    echo json_encode(array_merge([
        'success' => $success, 
        'message' => $message
    ], $extra));
    exit;
}

function clean($str) {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}
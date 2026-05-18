<?php
// ============================================================
// TabangTa — Posts Handler
// File: php/posts.php
// ============================================================

require_once __DIR__ . '/../includes/config.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$pdo = getDB();
$my_id = $_SESSION['user_id'] ?? 0;
$is_admin = isAdmin();

switch ($action) {

    // ── FETCH: Get the community feed ───────────────────────
    case 'fetch':
        $search   = trim($_GET['search']   ?? '');
        $category = trim($_GET['category'] ?? '');
        $type     = trim($_GET['type']     ?? '');
        $brgy     = trim($_GET['barangay'] ?? '');

        // 1. Build the dynamic WHERE clause
        $where = ["p.status = 'active'"];
        $params = [];

        if ($search) {
            $where[] = "(p.title LIKE ? OR p.description LIKE ?)";
            $params[] = "%$search%"; $params[] = "%$search%";
        }
        if ($category) { $where[] = "c.slug = ?"; $params[] = $category; }
        if ($type)     { $where[] = "p.type = ?"; $params[] = $type; }
        if ($brgy)     { $where[] = "p.barangay = ?"; $params[] = $brgy; }

        $whereClause = implode(" AND ", $where);

        // 2. Execute Query
        $sql = "SELECT p.*, u.username, u.full_name, c.name AS category, c.icon AS category_icon, c.color AS category_color
                FROM posts p
                JOIN users u ON p.user_id = u.id
                JOIN categories c ON p.category_id = c.id
                WHERE $whereClause
                ORDER BY p.created_at DESC LIMIT 50";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $posts = $stmt->fetchAll();

        // 3. Add "time ago" string
        foreach ($posts as &$post) {
            $post['time_ago'] = timeAgo($post['created_at']);
        }

        jsonResponse(true, 'OK', ['posts' => $posts]);
        break;

    // ── CREATE: Post a new need or offer ────────────────────
    case 'create':
        if (!isLoggedIn()) jsonResponse(false, 'Please login first.');

        $title = clean($_POST['title'] ?? '');
        $desc  = clean($_POST['description'] ?? '');
        $cat_id = (int)($_POST['category_id'] ?? 0);
        $type   = $_POST['type'] ?? 'need';
        $brgy   = clean($_POST['barangay'] ?? $_SESSION['barangay']);
        $urg    = $_POST['urgency'] ?? 'medium';

        if (!$title || !$desc || !$cat_id) jsonResponse(false, 'Missing required fields.');

        $sql = "INSERT INTO posts (user_id, category_id, type, title, description, barangay, urgency) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $pdo->prepare($sql)->execute([$my_id, $cat_id, $type, $title, $desc, $brgy, $urg]);

        jsonResponse(true, 'Post published!');
        break;

    // ── UPDATE: Edit existing post ──────────────────────────
    case 'update':
        $pid   = (int)($_POST['post_id'] ?? 0);
        $title = clean($_POST['title'] ?? '');
        $desc  = clean($_POST['description'] ?? '');

        // Update only if I own it or I am admin
        $sql = "UPDATE posts SET title = ?, description = ? WHERE id = ? " . ($is_admin ? "" : "AND user_id = $my_id");
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$title, $desc, $pid]);

        jsonResponse($stmt->rowCount() > 0, 'Post updated or no changes made.');
        break;

    // ── DELETE: Remove post (Soft delete) ───────────────────
    case 'delete':
        $pid = (int)($_POST['post_id'] ?? 0);
        $sql = "UPDATE posts SET status = 'removed' WHERE id = ? " . ($is_admin ? "" : "AND user_id = $my_id");
        $pdo->prepare($sql)->execute([$pid]);
        jsonResponse(true, 'Post removed.');
        break;

    // ── RESOLVE: Mark as done and award points ──────────────
    case 'resolve':
        $pid = (int)($_POST['post_id'] ?? 0);
        
        // 1. Mark status as resolved
        $sql = "UPDATE posts SET status = 'resolved' WHERE id = ? AND user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$pid, $my_id]);

        if ($stmt->rowCount() > 0) {
            // 2. Award points
            $pdo->prepare("UPDATE users SET help_points = help_points + 10 WHERE id = ?")->execute([$my_id]);
            jsonResponse(true, 'Resolved! You earned +10 Help Points.');
        }
        jsonResponse(false, 'Could not resolve post.');
        break;

    // ── REPORT: Flag a post for moderation ──────────────────
    case 'report':
        $pid = (int)($_POST['post_id'] ?? 0);
        $reason = clean($_POST['reason'] ?? 'Inappropriate');

        $pdo->prepare("INSERT INTO reports (reporter_id, post_id, reason) VALUES (?, ?, ?)")
            ->execute([$my_id, $pid, $reason]);
        
        $pdo->prepare("UPDATE posts SET is_flagged = 1 WHERE id = ?")->execute([$pid]);
        jsonResponse(true, 'Post reported.');
        break;

    default:
        jsonResponse(false, 'Invalid action.');
}

// ── Simple TimeAgo Helper ───────────────────────────────────
function timeAgo($date) {
    $timestamp = strtotime($date);
    $diff = time() - $timestamp;
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return round($diff / 60) . 'm ago';
    if ($diff < 86400) return round($diff / 3600) . 'h ago';
    return date('M j', $timestamp);
}
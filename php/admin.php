<?php
// ============================================================
// TabangTa — Admin Handler
// File: php/admin.php
// ============================================================

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

// 1. Security Check
if (!isLoggedIn() || !isAdmin()) {
    jsonResponse(false, 'Unauthorized. Admin access required.');
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$pdo = getDB();

switch ($action) {

    // ── ANALYTICS ───────────────────────────────────────────
    case 'analytics':
        // Get Totals (Needs, Offers, Flagged)
        $totals = $pdo->query("
            SELECT 
                COUNT(*) AS total_posts,
                SUM(CASE WHEN type = 'need' THEN 1 ELSE 0 END) AS total_needs,
                SUM(CASE WHEN type = 'offer' THEN 1 ELSE 0 END) AS total_offers,
                SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) AS resolved,
                SUM(CASE WHEN is_flagged = 1 THEN 1 ELSE 0 END) AS flagged
            FROM posts WHERE status != 'removed'
        ")->fetch();

        // Get User Stats
        $users = $pdo->query("SELECT COUNT(*) AS total, SUM(role='admin') AS admins FROM users")->fetch();

        // Get Top Categories
        $topCats = $pdo->query("
            SELECT c.name, c.icon, COUNT(p.id) AS count
            FROM posts p JOIN categories c ON p.category_id = c.id
            WHERE p.status = 'active'
            GROUP BY c.id ORDER BY count DESC LIMIT 5
        ")->fetchAll();

        // Get Pending Reports
        $reports = $pdo->query("
            SELECT r.*, u.full_name AS reporter, p.title AS post_title
            FROM reports r
            JOIN users u ON r.reporter_id = u.id
            LEFT JOIN posts p ON r.post_id = p.id
            WHERE r.status = 'pending'
            ORDER BY r.created_at DESC LIMIT 10
        ")->fetchAll();

        jsonResponse(true, 'OK', [
            'totals'   => $totals,
            'users'    => $users,
            'top_cats' => $topCats,
            'reports'  => $reports
        ]);
        break;

    // ── USER MANAGEMENT ─────────────────────────────────────
    case 'users':
        $users = $pdo->query("SELECT id, full_name, username, email, barangay, role, help_points, is_muted, is_verified, created_at FROM users ORDER BY created_at DESC")->fetchAll();
        jsonResponse(true, 'OK', ['users' => $users]);
        break;

    case 'mute_user':
        $uid  = (int)($_POST['user_id'] ?? 0);
        $mute = (int)($_POST['mute'] ?? 1);
        $pdo->prepare("UPDATE users SET is_muted = ? WHERE id = ?")->execute([$mute, $uid]);
        jsonResponse(true, $mute ? 'User muted.' : 'User unmuted.');
        break;

    case 'verify_user':
        $uid = (int)($_POST['user_id'] ?? 0);
        $pdo->prepare("UPDATE users SET is_verified = 1 WHERE id = ?")->execute([$uid]);
        jsonResponse(true, 'User verified.');
        break;

    case 'reset_password':
        $uid = (int)($_POST['user_id'] ?? 0);
        if (!$uid) jsonResponse(false, 'Invalid user.');

        $tempPass = substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 8);
        $hash = password_hash($tempPass, PASSWORD_BCRYPT);
        
        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $uid]);
        jsonResponse(true, 'Password reset.', ['temp_password' => $tempPass]);
        break;

    // ── CATEGORY MANAGEMENT ─────────────────────────────────
    case 'categories':
        $cats = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name ASC")->fetchAll();
        jsonResponse(true, 'OK', ['categories' => $cats]);
        break;

    case 'add_category':
        $name  = clean($_POST['name'] ?? '');
        $icon  = clean($_POST['icon'] ?? '📦');
        $color = clean($_POST['color'] ?? '#f97316');
        
        if (!$name) jsonResponse(false, 'Name required.');
        $slug = strtolower(preg_replace('/\s+/', '-', $name));

        try {
            $pdo->prepare("INSERT INTO categories (name, slug, color, icon) VALUES (?, ?, ?, ?)")
                ->execute([$name, $slug, $color, $icon]);
            jsonResponse(true, 'Category added.');
        } catch (Exception $e) {
            jsonResponse(false, 'Failed to add. Might already exist.');
        }
        break;

    case 'delete_category':
        $cid = (int)($_POST['cat_id'] ?? 0);
        $pdo->prepare("UPDATE categories SET is_active = 0 WHERE id = ?")->execute([$cid]);
        jsonResponse(true, 'Category removed.');
        break;

    // ── POST MODERATION ─────────────────────────────────────
    case 'remove_post':
        $pid = (int)($_POST['post_id'] ?? 0);
        $pdo->prepare("UPDATE posts SET status = 'removed' WHERE id = ?")->execute([$pid]);
        jsonResponse(true, 'Post removed.');
        break;

    case 'dismiss_report':
        $rid = (int)($_POST['report_id'] ?? 0);
        $pdo->prepare("UPDATE reports SET status = 'dismissed' WHERE id = ?")->execute([$rid]);
        jsonResponse(true, 'Report dismissed.');
        break;

    default:
        jsonResponse(false, 'Invalid action.');
        break;
}
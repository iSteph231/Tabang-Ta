<?php
// ============================================================
// TabangTa — Messages Handler
// File: php/messages.php
// ============================================================

require_once __DIR__ . '/../includes/config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) jsonResponse(false, 'Login required.');

$my_id = $_SESSION['user_id'];
$my_name = $_SESSION['full_name'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$pdo = getDB();

switch ($action) {

    // ── INBOX: List all conversations ───────────────────────
    case 'inbox':
        /** 
         * We fetch all messages involving the user, 
         * join with the 'users' table to get the partner's name,
         * then deduplicate in PHP to show only the latest message per partner.
         */
        $sql = "SELECT m.*, 
                u.full_name AS partner_name, 
                u.barangay AS partner_barangay,
                IF(m.sender_id = ?, m.receiver_id, m.sender_id) AS partner_id
                FROM messages m
                JOIN users u ON u.id = IF(m.sender_id = ?, m.receiver_id, m.sender_id)
                WHERE m.sender_id = ? OR m.receiver_id = ?
                ORDER BY m.created_at DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$my_id, $my_id, $my_id, $my_id]);
        $rows = $stmt->fetchAll();

        $conversations = [];
        $seen_partners = [];

        foreach ($rows as $row) {
            if (!in_array($row['partner_id'], $seen_partners)) {
                $seen_partners[] = $row['partner_id'];
                $conversations[] = $row;
            }
        }

        jsonResponse(true, 'OK', ['conversations' => $conversations]);
        break;

    // ── CONVERSATION: Get chat history with one person ──────
    case 'conversation':
        $partner_id = (int)($_GET['partner_id'] ?? 0);
        if (!$partner_id) jsonResponse(false, 'Invalid partner.');

        // 1. Mark incoming messages as read
        $pdo->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?")
            ->execute([$partner_id, $my_id]);

        // 2. Fetch the thread
        $stmt = $pdo->prepare("
            SELECT m.*, u.full_name AS sender_name 
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE (m.sender_id = ? AND m.receiver_id = ?)
               OR (m.sender_id = ? AND m.receiver_id = ?)
            ORDER BY m.created_at ASC
        ");
        $stmt->execute([$my_id, $partner_id, $partner_id, $my_id]);

        jsonResponse(true, 'OK', ['messages' => $stmt->fetchAll()]);
        break;

    // ── SEND: Send a new message ────────────────────────────
    case 'send':
        $to_id   = (int)($_POST['receiver_id'] ?? 0);
        $message = clean($_POST['body'] ?? '');
        $post_id = (int)($_POST['post_id'] ?? 0) ?: null;

        if (!$to_id || !$message) jsonResponse(false, 'Receiver and message body required.');
        if ($to_id === $my_id) jsonResponse(false, 'You cannot message yourself.');

        // 1. Save Message
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, body, post_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$my_id, $to_id, $message, $post_id]);
        $msg_id = $pdo->lastInsertId();

        // 2. Create Notification for the receiver
        $pdo->prepare("INSERT INTO notifications (user_id, type, message, ref_id) VALUES (?, 'message', ?, ?)")
            ->execute([$to_id, "$my_name sent you a message.", $msg_id]);

        jsonResponse(true, 'Message sent.');
        break;

    // ── UNREAD COUNT: For the red badge on the icon ─────────
    case 'unread_count':
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
        $stmt->execute([$my_id]);
        $count = $stmt->fetchColumn();

        jsonResponse(true, 'OK', ['count' => (int)$count]);
        break;

    default:
        jsonResponse(false, 'Invalid action.');
        break;
}
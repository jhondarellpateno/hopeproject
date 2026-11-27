<?php
include "mental-health-db.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$roleKey = strtolower(str_replace([' ', '-', '_'], '', (string) ($_SESSION['user_type'] ?? '')));

// Ensure is_read column exists on messages table (idempotent)
$colCheck = mysqli_query($conn, "SHOW COLUMNS FROM messages LIKE 'is_read'");
if ($colCheck && mysqli_num_rows($colCheck) === 0) {
    mysqli_query($conn, "ALTER TABLE messages ADD COLUMN is_read TINYINT(1) NOT NULL DEFAULT 0");
    mysqli_query($conn, "UPDATE messages SET is_read = 1");
}

// Update current user's last_activity
mysqli_query($conn, "UPDATE users SET last_activity = NOW() WHERE user_id = '$user_id'");

$action = $_GET['action'] ?? '';
if ($action === 'mark_read' && isset($_GET['user_id'])) {
    $peer_id = (int) $_GET['user_id'];
    if ($peer_id > 0) {
        mysqli_query($conn, "UPDATE messages SET is_read = 1 WHERE sender_id = '$peer_id' AND receiver_id = '$user_id' AND is_read = 0");
    }
    echo json_encode(['ok' => true]);
    exit();
}

$contact_filter = ($roleKey === 'student' || $roleKey === 'member')
    ? " AND user_type = 'Guidancecounsellor'"
    : '';

// Total unread messages for current user
$unread_total = 0;
$unread_q = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM messages WHERE receiver_id = '$user_id' AND is_read = 0");
if ($unread_q && $row = mysqli_fetch_assoc($unread_q)) {
    $unread_total = (int) $row['cnt'];
}

// Per-sender unread counts
$unread_by_sender = [];
$per_sender_q = mysqli_query($conn, "SELECT sender_id, COUNT(*) AS cnt FROM messages WHERE receiver_id = '$user_id' AND is_read = 0 GROUP BY sender_id");
if ($per_sender_q) {
    while ($row = mysqli_fetch_assoc($per_sender_q)) {
        $unread_by_sender[(int) $row['sender_id']] = (int) $row['cnt'];
    }
}

// Contacts list
$contacts = [];
$contacts_sql = "SELECT user_id, name, user_type, profilepic, last_activity FROM users WHERE user_id != '$user_id' AND (user_status = 'Approved' OR user_status = '' OR user_status IS NULL)$contact_filter ORDER BY name ASC";
$contacts_q = mysqli_query($conn, $contacts_sql);
if ($contacts_q) {
    $finfo = finfo_open();
    while ($row = mysqli_fetch_assoc($contacts_q)) {
        $cid = (int) $row['user_id'];
        $avatar = null;
        if (!empty($row['profilepic']) && $finfo) {
            $mime = @finfo_buffer($finfo, $row['profilepic'], FILEINFO_MIME_TYPE);
            if ($mime && strpos($mime, 'image/') === 0) {
                $avatar = 'data:' . $mime . ';base64,' . base64_encode($row['profilepic']);
            }
        }
        $online = false;
        if (!empty($row['last_activity'])) {
            $lastTs = strtotime($row['last_activity']);
            if ($lastTs !== false && (time() - $lastTs) <= 900) {
                $online = true;
            }
        }
        $contacts[] = [
            'user_id' => $cid,
            'name' => (string) $row['name'],
            'user_type' => (string) $row['user_type'],
            'online' => $online,
            'unread_count' => $unread_by_sender[$cid] ?? 0,
            'avatar' => $avatar,
        ];
    }
    if ($finfo) {
        finfo_close($finfo);
    }
}

echo json_encode([
    'ok' => true,
    'user_id' => $user_id,
    'unread_total' => $unread_total,
    'contacts' => $contacts,
]);

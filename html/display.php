<?php
include "mental-health-db.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    exit();
}
$user_id6 = (int) $_SESSION['user_id'];

if (isset($_GET['user_id']) && (int) $_GET['user_id'] > 0) {
    $peer_id = (int) $_GET['user_id'];
    @mysqli_query($conn, "UPDATE messages SET is_read = 1 WHERE sender_id = '$peer_id' AND receiver_id = '$user_id6' AND is_read = 0");
    $query = "SELECT messages.*, users.profilepic, users.name FROM messages INNER JOIN users ON messages.sender_id = users.user_id WHERE (messages.sender_id = '$user_id6' AND messages.receiver_id = '$peer_id') OR (messages.sender_id = '$peer_id' AND messages.receiver_id = '$user_id6') ORDER BY sent_at DESC";
} else {
    $query = $_SESSION["queryunique"] ?? '';
}

if (!$query) {
    exit();
}

$result = mysqli_query($conn, $query);
if (!$result) {
    exit();
}

$finfo = finfo_open();
while ($row = mysqli_fetch_assoc($result)) {
    $avatarHtml = '';
    if (!empty($row['profilepic']) && $finfo) {
        $mime = @finfo_buffer($finfo, $row['profilepic'], FILEINFO_MIME_TYPE);
        if ($mime && strpos($mime, 'image/') === 0) {
            $avatarHtml = '<img width="30px" height="30px" id="profilepic2" src="data:' . htmlspecialchars($mime, ENT_QUOTES) . ';base64,' . base64_encode($row['profilepic']) . '" alt="">';
        }
    }
    if ($avatarHtml === '') {
        $initial = strtoupper(substr((string) ($row['name'] ?? 'U'), 0, 1));
        $avatarHtml = '<span class="chat-avatar-fallback">' . htmlspecialchars($initial) . '</span>';
    }

    if ((int) $row['sender_id'] === $user_id6) {
        echo "<div id='sender-row' class='chat-row chat-row-sender'>";
        echo "<div id='chatbubble-sender' class='chat-bubble-sender'>";
        echo "<div>";
        echo nl2br(htmlspecialchars((string) $row['message']));
        echo "<br><small>";
        echo htmlspecialchars((string) $row['sent_at']);
        echo "</small>";
        echo "</div>";
        echo $avatarHtml;
        echo "</div>";
        echo "</div>";
    } else {
        echo "<div id='sender-row' class='chat-row chat-row-receiver'>";
        echo "<div id='chatbubble-receiver' class='chat-bubble-receiver'>";
        echo $avatarHtml;
        echo "<div>";
        echo nl2br(htmlspecialchars((string) $row['message']));
        echo "<br><small>";
        echo htmlspecialchars((string) $row['sent_at']);
        echo "</small>";
        echo "</div>";
        echo "</div>";
        echo "</div>";
    }
}
if ($finfo) {
    finfo_close($finfo);
}
?>

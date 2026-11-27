<?php
include "mental-health-db.php";
$sender_id = (int) ($_POST['sender_id'] ?? 0);
$receiver_id = (int) ($_POST['receiver_id'] ?? 0);
$typemessage = trim((string) ($_POST['typemessage'] ?? ''));

$ok = false;
if ($sender_id > 0 && $receiver_id > 0 && $typemessage !== '') {
    $safe_message = mysqli_real_escape_string($conn, $typemessage);
    $messageinsert2 = "INSERT INTO messages(sender_id, receiver_id, message) VALUES('$sender_id', '$receiver_id', '$safe_message');";
    mysqli_query($conn, $messageinsert2);
    $ok = mysqli_affected_rows($conn) > 0;
}

if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => $ok]);
    exit();
}
header("Location: chat.php?user_id=$receiver_id");
?>

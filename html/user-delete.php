<?php
include "mental-health-db.php";
$user_id8 = $_GET['user_id'];
mysqli_query($conn, "DELETE FROM users WHERE user_id='$user_id8'");
$return_to = $_GET['return_to'] ?? 'users.php';
$allowed_return_pages = ['users.php', 'guidance-counsellors.php', 'students.php', 'teachers.php'];
if (!in_array($return_to, $allowed_return_pages, true)) {
    $return_to = 'users.php';
}
header("Location: $return_to");
?>

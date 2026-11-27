<?php
function log_user_activity($conn, $user_id, $user_name, $user_role, $action_text)
{
    if (!$conn) {
        return;
    }
    @mysqli_query(
        $conn,
        "CREATE TABLE IF NOT EXISTS activity_logs (
            log_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            user_name VARCHAR(255) NOT NULL,
            user_role VARCHAR(100) NOT NULL,
            action VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );

    $uid = (int) $user_id;
    $sName = mysqli_real_escape_string($conn, (string) $user_name);
    $sRole = mysqli_real_escape_string($conn, (string) $user_role);
    $sAction = mysqli_real_escape_string($conn, (string) $action_text);

    @mysqli_query(
        $conn,
        "INSERT INTO activity_logs (user_id, user_name, user_role, action) VALUES ('$uid', '$sName', '$sRole', '$sAction')"
    );
}

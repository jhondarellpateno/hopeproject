<?php 
    include "mental-health-db.php";
    session_start();
    if(!isset($_SESSION['user_id'])){
        header("Location: ../index.php");
        exit();
    }
    $roleKey = strtolower(str_replace([' ', '-', '_'], '', (string)($_SESSION['user_type'] ?? '')));
    $portalHomePage = [
        'teacher' => 'teacher-homepage.php',
        'student' => 'student-homepage.php',
        'manager' => 'manager-homepage.php',
        'admin' => 'manager-homepage.php',
        'guidancecounsellor' => 'guidance-counsellor-homepage.php',
        'guidancecounselor' => 'guidance-counsellor-homepage.php'
    ][$roleKey] ?? '../index.php';
    if(!in_array($roleKey, ['manager','admin','guidancecounsellor','guidancecounselor'], true)){
        header("Location: " . $portalHomePage);
        exit();
    }
    $isCounsellor = in_array($roleKey, ['guidancecounsellor','guidancecounselor'], true);
    $user_id2 = (int)$_SESSION['user_id'];

    $statusColumn = mysqli_query($conn, "SHOW COLUMNS FROM appointments LIKE 'status'");
    if (!$statusColumn) {
        die("Unable to check appointment status.");
    }
    if (mysqli_num_rows($statusColumn) === 0 && !mysqli_query($conn, "ALTER TABLE appointments ADD COLUMN status VARCHAR(32) NOT NULL DEFAULT 'Pending'")) {
        die("Unable to prepare appointment status tracking.");
    }

    if ($isCounsellor && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['appointment_action'], $_POST['appointment_id'])) {
        $appointmentId = (int) $_POST['appointment_id'];
        $action = (string) $_POST['appointment_action'];
        $actionConfig = [
            'approve' => ['Approved', "COALESCE(NULLIF(status, ''), 'Pending') = 'Pending'"],
            'complete' => ['Completed', "COALESCE(NULLIF(status, ''), 'Pending') = 'Approved'"],
            'decline' => ['Declined', "COALESCE(NULLIF(status, ''), 'Pending') IN ('Pending', 'Approved')"]
        ];

        $updated = false;
        if ($appointmentId > 0 && isset($actionConfig[$action])) {
            [$newStatus, $allowedCurrentStatus] = $actionConfig[$action];
            $updateSql = "UPDATE appointments
                          SET status = ?, guidance_id = CASE WHEN COALESCE(guidance_id, 0) = 0 THEN ? ELSE guidance_id END
                          WHERE appointment_id = ?
                            AND (guidance_id = ? OR (COALESCE(guidance_id, 0) = 0 AND COALESCE(NULLIF(status, ''), 'Pending') = 'Pending'))
                            AND $allowedCurrentStatus";
            $updateStmt = mysqli_prepare($conn, $updateSql);
            if ($updateStmt) {
                mysqli_stmt_bind_param($updateStmt, "siii", $newStatus, $user_id2, $appointmentId, $user_id2);
                $updated = mysqli_stmt_execute($updateStmt) && mysqli_stmt_affected_rows($updateStmt) === 1;
                mysqli_stmt_close($updateStmt);
            }
        }

        header("Location: appointments.php?appointment_action=" . ($updated ? urlencode($action) : 'error'));
        exit();
    }

    $counsellorAppointments = false;
    if ($isCounsellor) {
        $appointmentQuery = mysqli_prepare(
            $conn,
            "SELECT a.appointment_id, a.user_id, a.guidance_id, a.concern, a.reason, a.appointmentdate,
                    COALESCE(NULLIF(a.status, ''), 'Pending') AS appointment_status, s.name AS student_name
             FROM appointments a
             INNER JOIN users s ON s.user_id = a.user_id
             WHERE a.guidance_id = ?
                OR (COALESCE(a.guidance_id, 0) = 0 AND COALESCE(NULLIF(a.status, ''), 'Pending') = 'Pending')
             ORDER BY FIELD(COALESCE(NULLIF(a.status, ''), 'Pending'), 'Pending', 'Approved', 'Declined', 'Completed', 'Cancelled'),
                      a.appointmentdate ASC"
        );
        if ($appointmentQuery) {
            mysqli_stmt_bind_param($appointmentQuery, "i", $user_id2);
            if (mysqli_stmt_execute($appointmentQuery)) {
                $counsellorAppointments = mysqli_stmt_get_result($appointmentQuery);
            }
            mysqli_stmt_close($appointmentQuery);
        }
    }

    $profile = "SELECT name, profilepic, user_type FROM users WHERE user_id='$user_id2'";
    $profile2 = mysqli_query($conn, $profile);
    $user_data = ($profile2 && mysqli_num_rows($profile2) > 0) ? mysqli_fetch_assoc($profile2) : [];
    $sidebar_name = !empty($user_data['name']) ? $user_data['name'] : (!empty($_SESSION['name']) ? $_SESSION['name'] : 'User');
    $sidebar_role = $isCounsellor ? 'GUIDANCE COUNSELLOR' : (!empty($user_data['user_type']) ? $user_data['user_type'] : (!empty($_SESSION['user_type']) ? $_SESSION['user_type'] : 'User'));
    $has_profilepic = false;
    $profilepic_src = "";
    if (!empty($user_data['profilepic'])) {
        $finfo = finfo_open();
        $mime = $finfo ? @finfo_buffer($finfo, $user_data['profilepic'], FILEINFO_MIME_TYPE) : '';
        if ($mime && strpos($mime, 'image/') === 0) {
            $has_profilepic = true;
            $profilepic_src = 'data: ' . $mime . ';base64,' . base64_encode($user_data['profilepic']);
        }
        if ($finfo) { finfo_close($finfo); }
    }
    $pending_count = 0;
    if (in_array($roleKey, ['manager','admin'], true)) {
        $pending_q = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM users WHERE user_status = 'Pending' OR user_type = 'PENDING'");
        $pending_count = $pending_q ? (int)(mysqli_fetch_assoc($pending_q)['cnt'] ?? 0) : 0;
    }
    $assessment_badge_count = 0;
    if ($isCounsellor) {
        $assessment_q = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM questionnaire WHERE student_id IS NOT NULL AND (status = 'Submitted' OR risk_level = 'Urgent')");
        $assessment_badge_count = $assessment_q ? (int)(mysqli_fetch_assoc($assessment_q)['cnt'] ?? 0) : 0;
    }
    $manager_name = $sidebar_name;
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments - H.O.P.E.</title>
<link rel="stylesheet" href="../assets/css/appointments.css">
</head>
<body class="dashboard-page">
<?php if (!empty($isCounsellor)): ?>
    <aside class="sidebar">
        <div class="sidebar-brand"><a href="guidance-counsellor-homepage.php" class="brand-link"><img src="../images/hope-logo.png" alt="H.O.P.E. Logo" class="sidebar-logo"></a></div>
        <div class="sidebar-user"><div class="user-avatar-sm"><?php if (!empty($has_profilepic)): ?><img src="<?= htmlspecialchars($profilepic_src, ENT_QUOTES) ?>" alt="<?= htmlspecialchars($sidebar_name) ?>"><?php else: ?><span class="avatar-initials"><?= strtoupper(substr($sidebar_name, 0, 1)) ?></span><?php endif; ?></div><div class="user-details"><h4 class="user-name"><?= htmlspecialchars($sidebar_name) ?></h4><span class="user-role">GUIDANCE COUNSELLOR</span></div></div>
        <nav class="sidebar-nav"><span class="nav-section-title">MAIN NAVIGATION</span><ul class="nav-list">
            <li><a href="guidance-counsellor-homepage.php" class="nav-item"><svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg><span>Home</span></a></li>
            <li><a href="counselor-assessments.php" class="nav-item"><svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg><span>Questionnaires</span><?php if ($assessment_badge_count > 0): ?><span class="nav-counter"><?= $assessment_badge_count ?></span><?php endif; ?></a></li>
            <li><a href="reports.php" class="nav-item"><svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg><span>Reports</span></a></li>
            <li><a href="appointments.php" class="nav-item active"><svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg><span>Appointments</span></a></li>
        </ul><span class="nav-section-title">ACCOUNT</span><ul class="nav-list">
            <li><a href="user-update.php?user_id=<?= (int)$user_id2 ?>" class="nav-item"><svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg><span>Edit Profile</span></a></li>
            <li><a href="mental-health-logout.php" class="nav-item nav-logout"><svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg><span>Log Out</span></a></li>
        </ul></nav>
    </aside>
<?php else: ?>
    <aside class="sidebar">
        <div class="sidebar-brand">
            <a href="<?= htmlspecialchars($portalHomePage, ENT_QUOTES) ?>" class="brand-link">
                <img src="../images/hope-logo.png" alt="H.O.P.E. Logo" class="sidebar-logo">
            </a>
        </div>

        <div class="sidebar-user">
            <div class="user-avatar-sm">
                <?php if (!empty($has_profilepic)): ?>
                    <img src="<?= $profilepic_src ?>" alt="<?= htmlspecialchars($manager_name) ?>">
                <?php else: ?>
                    <span class="avatar-initials"><?= strtoupper(substr($manager_name, 0, 1)) ?></span>
                <?php endif; ?>
            </div>
            <div class="user-details">
                <h4 class="user-name"><?= htmlspecialchars($manager_name) ?></h4>
                <span class="user-role"><?= htmlspecialchars($sidebar_role) ?></span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <span class="nav-section-title">MAIN NAVIGATION</span>
            <ul class="nav-list">
                <li>
                    <a href="<?= htmlspecialchars($portalHomePage, ENT_QUOTES) ?>" class="nav-item active">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="7"></rect>
                            <rect x="14" y="3" width="7" height="7"></rect>
                            <rect x="14" y="14" width="7" height="7"></rect>
                            <rect x="3" y="14" width="7" height="7"></rect>
                        </svg>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="users.php" class="nav-item">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                        <span>Users</span>
                        <?php if (!empty($pending_count)): ?>
                            <span class="nav-counter"><?= $pending_count ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="manager-appointments.php" class="nav-item">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <span>Appointments</span>
                    </a>
                </li>
                <li>
                    <a href="records-logs.php" class="nav-item">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                        </svg>
                        <span>Records &amp; Logs</span>
                    </a>
                </li>
            </ul>

            <span class="nav-section-title">ACCOUNT</span>
            <ul class="nav-list">
                <li>
                    <a href="user-update.php?user_id=<?= $user_id2 ?>" class="nav-item">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                        <span>Edit Profile</span>
                    </a>
                </li>
                <li>
                    <a href="mental-health-logout.php" class="nav-item nav-logout">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                        <span>Log Out</span>
                    </a>
                </li>
            </ul>
        </nav>
    </aside>
<?php endif; ?>
    <main class="main-content">
        <header class="dashboard-header">
            <div class="header-titles">
                <span class="header-badge">APPOINTMENTS</span>
                <h1 class="header-title">Appointments</h1>
                <p class="header-subtitle">Review scheduled appointments and connect with students.</p>
            </div>
        </header>
        <?php if ($isCounsellor): ?>
        <section class="page-section">
            <div class="card counselor-appointments-card">
                <div class="card-header">
                    <div>
                        <span class="card-tag">STUDENT SUPPORT</span>
                        <h2 class="card-title">Appointment Requests</h2>
                    </div>
                </div>
                <?php if (isset($_GET['appointment_action']) && $_GET['appointment_action'] === 'error'): ?>
                    <div class="appointment-notice appointment-notice-error">The appointment could not be updated. It may have changed or may not be assigned to your account.</div>
                <?php elseif (isset($_GET['appointment_action']) && is_string($_GET['appointment_action'])): ?>
                    <?php
                    $actionMessages = [
                        'approve' => 'Appointment approved.',
                        'complete' => 'Appointment marked complete.',
                        'decline' => 'Appointment declined.'
                    ];
                    $actionMessage = $actionMessages[$_GET['appointment_action']] ?? '';
                    ?>
                    <?php if ($actionMessage !== ''): ?>
                        <div class="appointment-notice appointment-notice-success"><?= htmlspecialchars($actionMessage) ?></div>
                    <?php endif; ?>
                <?php endif; ?>
                <div class="users-table-wrap counselor-appointments-table-wrap">
                    <table class="users-table counselor-appointments-table">
                        <thead>
                            <tr>
                                <th>Client / Student</th>
                                <th>Date &amp; Time</th>
                                <th>Concern &amp; Reason</th>
                                <th>Status</th>
                                <th class="col-actions">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($counsellorAppointments === false): ?>
                            <tr><td colspan="5" class="empty-table-cell">Appointment records could not be loaded. Please try again.</td></tr>
                        <?php elseif (mysqli_num_rows($counsellorAppointments) > 0): ?>
                            <?php while ($appointment = mysqli_fetch_assoc($counsellorAppointments)):
                                $appointmentStatus = (string) $appointment['appointment_status'];
                                $statusClass = 'appt-status-' . strtolower($appointmentStatus);
                                $unassigned = (int) $appointment['guidance_id'] === 0;
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars((string) $appointment['student_name']) ?></strong></td>
                                <td><span class="datetime-badge"><?= htmlspecialchars((string) $appointment['appointmentdate']) ?></span></td>
                                <td>
                                    <div class="appt-concern-cell">
                                        <strong><?= htmlspecialchars((string) $appointment['concern']) ?></strong>
                                        <span><?= htmlspecialchars((string) $appointment['reason']) ?></span>
                                        <?php if ($unassigned): ?><small class="appointment-unassigned-note">Unassigned request; approval will assign it to you.</small><?php endif; ?>
                                    </div>
                                </td>
                                <td><span class="appt-status-badge <?= htmlspecialchars($statusClass) ?>"><?= htmlspecialchars($appointmentStatus) ?></span></td>
                                <td class="col-actions">
                                    <div class="appointment-action-group">
                                        <?php if ($appointmentStatus === 'Pending'): ?>
                                            <form method="POST" class="appointment-action-form">
                                                <input type="hidden" name="appointment_id" value="<?= (int) $appointment['appointment_id'] ?>">
                                                <button type="submit" name="appointment_action" value="approve" class="appointment-action-button">Approve</button>
                                            </form>
                                            <form method="POST" class="appointment-action-form">
                                                <input type="hidden" name="appointment_id" value="<?= (int) $appointment['appointment_id'] ?>">
                                                <button type="submit" name="appointment_action" value="decline" class="appointment-action-button appointment-action-decline">Decline</button>
                                            </form>
                                        <?php elseif ($appointmentStatus === 'Approved'): ?>
                                            <form method="POST" class="appointment-action-form">
                                                <input type="hidden" name="appointment_id" value="<?= (int) $appointment['appointment_id'] ?>">
                                                <button type="submit" name="appointment_action" value="complete" class="appointment-action-button">Complete</button>
                                            </form>
                                            <form method="POST" class="appointment-action-form">
                                                <input type="hidden" name="appointment_id" value="<?= (int) $appointment['appointment_id'] ?>">
                                                <button type="submit" name="appointment_action" value="decline" class="appointment-action-button appointment-action-decline">Decline</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="appointment-action-empty">&mdash;</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="empty-table-cell">No assigned or unassigned pending appointments are available.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
        <?php else: ?>
        <section class="page-section">
            <div class="search-card searchcontainer">
    <div class="searchbar">
        <form method="POST">
    <input type="text" name="search1" class="search1" placeholder="Search">
    <button type="submit" class="submit1">Search</button>
</form>
</div>
<br>
<br>
<div class="appointmentcontainer">
<?php
$limit = 9;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}

$startingrecord = ($page - 1) * $limit;
    if(isset($_POST['search1'])){
        $search1 = $_POST['search1'];
    $searchappointments = "SELECT * FROM appointments INNER JOIN users ON users.user_id = appointments.user_id WHERE name LIKE '%$search1%' LIMIT $limit OFFSET $startingrecord";
    $appointments = mysqli_query($conn, $searchappointments);
    while($row = mysqli_fetch_assoc($appointments)){
        $mime = finfo_buffer(finfo_open(), $row['profilepic'], FILEINFO_MIME_TYPE);
        ?>
    <div class="appointmentprofile">
        <td><?php echo '<img width="200px" height="200px" class="profilepic3" src="data: '.$mime.';base64,'.base64_encode($row['profilepic']).'">';?></td>
        <div class="infocontainer2">
      <p class="p">Name: <?= $row['name'] ?></p>
      <p class="p">Age: <?= $row['age'] ?></p>
      <p class="p">Sex: <?= $row['sex'] ?></p>
      <p class="p">Concern: <?= $row['concern'] ?></p>
      <div class="reportcontainer3">
      <p class="p2">Reason: <?= $row['reason'] ?></p>
    </div>
      <p class="p">Appointment Date: <?= $row['appointmentdate'] ?></p>
      <p class="p">Date Created: <?= $row['date_created'] ?></p>
    </div>
      <a class="chatreport" name="edit" href="report-chat.php?user_id=<?= (int)$row['user_id'] ?>">Chat</a>
        <div class="pages">
        <?php $count_sql = "SELECT COUNT(*) AS total FROM appointments WHERE name LIKE '%$search1%'";
              $count_result = $conn-> query($count_sql);
              $count_row = $count_result->fetch_assoc();
              $total = $count_row['total'];
              $total_pages = ceil($total / $limit);
              for($i = 1; $i <= $total_pages; $i++) {
        ?>
        <a id="pages2" href="?page=<?php echo $i; ?>"><?php echo $i ?></a>
        <?php } ?>
              </div>
    </div>
        <?php } }
        else if(empty($_POST['search1'])){
           $defaultappointments = "SELECT * FROM appointments INNER JOIN users ON users.user_id = appointments.user_id LIMIT $limit OFFSET $startingrecord";
           $appointments2 = mysqli_query($conn, $defaultappointments);
           while($row = mysqli_fetch_assoc($appointments2)){
            $mime = finfo_buffer(finfo_open(), $row['profilepic'], FILEINFO_MIME_TYPE);
            ?>
            <div class="appointmentprofile">
        <td><?php echo '<img width="200px" height="200px" class="profilepic3" src="data: '.$mime.';base64,'.base64_encode($row['profilepic']).'">';?></td>
        <div class="infocontainer2">
        <p class="p">Name: <?= $row['name'] ?></p>
      <p class="p">Age: <?= $row['age'] ?></p>
      <p class="p">Sex: <?= $row['sex'] ?></p>
      <p class="p">Concern: <?= $row['concern'] ?></p>
      <div class="reportcontainer3">
      <p class="p2">Reason: <?= $row['reason'] ?></p>
    </div>
      <p class="p">Appointment Date: <?= $row['appointmentdate'] ?></p>
      <p class="p">Date Created: <?= $row['date_created'] ?></p>
           </div>
           <a class="chatreport" name="edit" href="report-chat.php?user_id=<?= (int)$row['user_id'] ?>">Chat</a>
        <div class="pages">
        <?php $count_sql = "SELECT COUNT(*) AS total FROM appointments";
              $count_result = $conn-> query($count_sql);
              $count_row = $count_result->fetch_assoc();
              $total = $count_row['total'];
              $total_pages = ceil($total / $limit);
              for($i = 1; $i <= $total_pages; $i++) {
        ?>
        <a id="pages2" href="?page=<?php echo $i; ?>"><?php echo $i ?></a>
        <?php } ?>
              </div>
        <?php } } ?>
            </div>
        </section>
            <?php endif; ?>
    </main>
    <script src="../assets/js/animations.js" defer></script>
<?php include "floating-chat-widget.php"; ?>
</body>
    </html>

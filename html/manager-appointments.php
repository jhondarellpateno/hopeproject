<?php
include "mental-health-db.php";
session_start();
$portalRoleKey = strtolower(str_replace([' ', '-', '_'], '', (string)($_SESSION['user_type'] ?? '')));
$portalHomePage = [
    'teacher' => 'teacher-homepage.php',
    'student' => 'student-homepage.php',
    'manager' => 'manager-homepage.php',
    'admin' => 'manager-homepage.php',
    'guidancecounsellor' => 'guidance-counsellor-homepage.php',
    'guidancecounselor' => 'guidance-counsellor-homepage.php'
][$portalRoleKey] ?? '../index.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}
if (!in_array($portalRoleKey, ['manager', 'admin'], true)) {
    header("Location: " . $portalHomePage);
    exit();
}

// Ensure appointments.status column exists (idempotent)
$colCheck = mysqli_query($conn, "SHOW COLUMNS FROM appointments LIKE 'status'");
if ($colCheck && mysqli_num_rows($colCheck) === 0) {
    @mysqli_query($conn, "ALTER TABLE appointments ADD COLUMN status VARCHAR(32) NOT NULL DEFAULT 'Pending'");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_appointment_id'])) {
    $appointmentId = (int) $_POST['delete_appointment_id'];
    $deleted = false;
    if ($appointmentId > 0) {
        $deleteStmt = mysqli_prepare($conn, "DELETE FROM appointments WHERE appointment_id = ?");
        if ($deleteStmt) {
            mysqli_stmt_bind_param($deleteStmt, "i", $appointmentId);
            $deleted = mysqli_stmt_execute($deleteStmt) && mysqli_stmt_affected_rows($deleteStmt) === 1;
            mysqli_stmt_close($deleteStmt);
        }
    }

    if ($deleted) {
        $activityTable = mysqli_query($conn, "SHOW TABLES LIKE 'activity_logs'");
        if ($activityTable && mysqli_num_rows($activityTable) > 0) {
            include_once "activity-logger.php";
            log_user_activity(
                $conn,
                (int) $_SESSION['user_id'],
                (string) ($_SESSION['name'] ?? 'Manager'),
                (string) ($_SESSION['user_type'] ?? 'Manager'),
                "Deleted appointment #$appointmentId"
            );
        }
    }

    header("Location: manager-appointments.php?" . ($deleted ? 'deleted=1' : 'delete_error=1'));
    exit();
}

$user_id2 = (int) $_SESSION['user_id'];
$profile = mysqli_query($conn, "SELECT name, profilepic FROM users WHERE user_id='$user_id2' LIMIT 1");
$user_data = ($profile && mysqli_num_rows($profile) > 0) ? mysqli_fetch_assoc($profile) : [];
$manager_name = !empty($user_data['name']) ? $user_data['name'] : (!empty($_SESSION['name']) ? $_SESSION['name'] : 'Manager');
$has_profilepic = false;
$profilepic_src = "";
if (!empty($user_data['profilepic'])) {
    $finfo = finfo_open();
    $mime = $finfo ? @finfo_buffer($finfo, $user_data['profilepic'], FILEINFO_MIME_TYPE) : '';
    if ($mime && strpos($mime, 'image/') === 0) {
        $has_profilepic = true;
        $profilepic_src = 'data:' . $mime . ';base64,' . base64_encode($user_data['profilepic']);
    }
    if ($finfo) { finfo_close($finfo); }
}
$sidebar_role = (string) ($_SESSION['user_type'] ?? 'Manager');

$statusFilter = $_GET['status'] ?? 'all';
$searchQuery = trim((string) ($_GET['q'] ?? ''));

$whereParts = [];
if (in_array($statusFilter, ['Pending', 'Approved', 'Completed', 'Cancelled', 'Declined'], true)) {
    $safeStatus = mysqli_real_escape_string($conn, $statusFilter);
    $whereParts[] = "COALESCE(NULLIF(a.status, ''), 'Pending') = '$safeStatus'";
}
if ($searchQuery !== '') {
    $safeQ = mysqli_real_escape_string($conn, $searchQuery);
    $whereParts[] = "(s.name LIKE '%$safeQ%' OR g.name LIKE '%$safeQ%' OR a.concern LIKE '%$safeQ%')";
}
$whereSql = !empty($whereParts) ? ('WHERE ' . implode(' AND ', $whereParts)) : '';

$apptsSql = "SELECT a.*, s.name AS student_name, s.email AS student_email, g.name AS counsellor_name
             FROM appointments a
             LEFT JOIN users s ON a.user_id = s.user_id
             LEFT JOIN users g ON a.guidance_id = g.user_id
             $whereSql
             ORDER BY a.appointmentdate DESC";
$apptsRes = mysqli_query($conn, $apptsSql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments - H.O.P.E.</title>
    <link rel="stylesheet" href="../assets/css/manager-appointments.css">
</head>
<body class="dashboard-page">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <a href="<?= htmlspecialchars($portalHomePage, ENT_QUOTES) ?>" class="brand-link">
                <img src="../images/hope-logo.png" alt="H.O.P.E. Logo" class="sidebar-logo">
            </a>
        </div>

        <div class="sidebar-user">
            <div class="user-avatar-sm">
                <?php if (!empty($has_profilepic)): ?>
                    <img src="<?= htmlspecialchars($profilepic_src, ENT_QUOTES) ?>" alt="<?= htmlspecialchars($manager_name) ?>">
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
                    <a href="manager-homepage.php" class="nav-item">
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
                    </a>
                </li>
                <li>
                    <a href="manager-appointments.php" class="nav-item active">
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

    <main class="main-content">
        <header class="dashboard-header">
            <div class="header-titles">
                <span class="header-badge">MANAGEMENT</span>
                <h1 class="header-title">Appointments</h1>
                <p class="header-subtitle">Monitor and manage all student counseling appointments across the platform.</p>
            </div>
        </header>

        <?php if (isset($_GET['deleted'])): ?>
            <div class="users-notice users-notice-success">Appointment deleted.</div>
        <?php elseif (isset($_GET['delete_error'])): ?>
            <div class="users-notice users-notice-error">The appointment could not be deleted.</div>
        <?php endif; ?>

        <section class="page-section">
            <div class="card">
                <div class="card-header">
                    <div>
                        <span class="card-tag">SCHEDULE DIRECTORY</span>
                        <h2 class="card-title">Booked Appointments</h2>
                    </div>
                </div>

                <div class="appt-toolbar">
                    <div class="appt-filter-tabs" role="tablist" aria-label="Filter appointments by status">
                        <?php
                        $tabs = ['all' => 'All', 'Pending' => 'Pending', 'Approved' => 'Approved', 'Completed' => 'Completed', 'Cancelled' => 'Cancelled', 'Declined' => 'Declined'];
                        foreach ($tabs as $key => $label):
                            $activeClass = ($statusFilter === $key) ? 'is-active' : '';
                            $url = '?status=' . urlencode($key) . ($searchQuery !== '' ? '&q=' . urlencode($searchQuery) : '');
                        ?>
                            <a href="<?= $url ?>" class="appt-tab <?= $activeClass ?>"><?= $label ?></a>
                        <?php endforeach; ?>
                    </div>

                    <form method="GET" action="manager-appointments.php" class="appt-search-form">
                        <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
                        <input type="search" name="q" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Search student, counsellor, or concern...">
                        <button type="submit" class="btn-primary btn-sm">Filter</button>
                    </form>
                </div>

                <div class="users-table-wrap">
                    <table class="users-table">
                        <thead>
                            <tr>
                                <th>Client / Student</th>
                                <th>Assigned Counsellor</th>
                                <th>Date &amp; Time</th>
                                <th>Concern &amp; Reason</th>
                                <th>Status</th>
                                <th class="col-actions">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($apptsRes && mysqli_num_rows($apptsRes) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($apptsRes)):
                                $st = !empty($row['status']) ? $row['status'] : 'Pending';
                                $stClass = 'appt-status-' . strtolower((string) $st);
                                $studentName = $row['student_name'] ?? 'Student #' . (int) $row['user_id'];
                                $counsellorName = $row['counsellor_name'] ?? 'Counsellor #' . (int) $row['guidance_id'];
                            ?>
                            <tr class="user-table-row">
                                <td>
                                    <div class="table-user-cell">
                                        <div class="table-user-avatar"><span><?= strtoupper(substr((string) $studentName, 0, 1)) ?></span></div>
                                        <div class="table-user-meta">
                                            <strong><?= htmlspecialchars((string) $studentName) ?></strong>
                                            <span><?= htmlspecialchars((string) ($row['student_email'] ?? '')) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td><strong><?= htmlspecialchars((string) $counsellorName) ?></strong></td>
                                <td><span class="datetime-badge"><?= htmlspecialchars((string) $row['appointmentdate']) ?></span></td>
                                <td>
                                    <div class="appt-concern-cell">
                                        <strong><?= htmlspecialchars((string) $row['concern']) ?></strong>
                                        <span><?= htmlspecialchars((string) $row['reason']) ?></span>
                                    </div>
                                </td>
                                <td><span class="appt-status-badge <?= htmlspecialchars($stClass) ?>"><?= htmlspecialchars($st) ?></span></td>
                                <td class="col-actions">
                                    <form method="POST" action="manager-appointments.php" class="appt-delete-form" onsubmit="return confirm('Delete this appointment?');">
                                        <input type="hidden" name="delete_appointment_id" value="<?= (int) $row['appointment_id'] ?>">
                                        <button type="submit" class="appt-delete-button">Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="empty-table-cell">No appointments match the current filter.</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
    <script src="../assets/js/animations.js" defer></script>
    <?php include "floating-chat-widget.php"; ?>
</body>
</html>

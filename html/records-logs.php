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

// Ensure activity_logs exist (idempotent)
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

$activeTab = ($_GET['tab'] ?? 'logs') === 'records' ? 'records' : 'logs';
$searchQuery = trim((string) ($_GET['q'] ?? ''));
$roleFilter = trim((string) ($_GET['role'] ?? ''));
$riskFilter = trim((string) ($_GET['risk'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));

$logWhere = [];
if ($searchQuery !== '') {
    $sq = mysqli_real_escape_string($conn, $searchQuery);
    $logWhere[] = "(user_name LIKE '%$sq%' OR action LIKE '%$sq%')";
}
if ($roleFilter !== '') {
    $sr = mysqli_real_escape_string($conn, $roleFilter);
    $logWhere[] = "LOWER(user_role) LIKE '%$sr%'";
}
$logWhereSql = !empty($logWhere) ? ('WHERE ' . implode(' AND ', $logWhere)) : '';
$logsRes = mysqli_query($conn, "SELECT * FROM activity_logs $logWhereSql ORDER BY created_at DESC LIMIT 100");

$assessWhere = ['a.student_id IS NOT NULL'];
if ($searchQuery !== '') {
    $sq = mysqli_real_escape_string($conn, $searchQuery);
    $assessWhere[] = "(s.name LIKE '%$sq%' OR c.name LIKE '%$sq%' OR a.course_year LIKE '%$sq%')";
}
if (in_array($riskFilter, ['Normal', 'Moderate', 'Urgent'], true)) {
    $rf = mysqli_real_escape_string($conn, $riskFilter);
    $assessWhere[] = "a.risk_level = '$rf'";
}
if (in_array($statusFilter, ['Submitted', 'Reviewed'], true)) {
    $sf = mysqli_real_escape_string($conn, $statusFilter);
    $assessWhere[] = "a.status = '$sf'";
}
$assessWhereSql = !empty($assessWhere) ? ('WHERE ' . implode(' AND ', $assessWhere)) : '';
$assessmentsRes = mysqli_query(
    $conn,
    "SELECT a.*, s.name AS student_name, c.name AS counselor_name
     FROM questionnaire a
     LEFT JOIN users s ON a.student_id = s.user_id
     LEFT JOIN users c ON a.counselor_id = c.user_id
     $assessWhereSql
     ORDER BY FIELD(a.risk_level, 'Urgent', 'Moderate', 'Normal') ASC, a.created_at DESC
     LIMIT 100"
);

$repWhere = [];
if ($searchQuery !== '') {
    $sq = mysqli_real_escape_string($conn, $searchQuery);
    $repWhere[] = "(u.name LIKE '%$sq%' OR r.behavior LIKE '%$sq%' OR r.report LIKE '%$sq%')";
}
$repWhereSql = !empty($repWhere) ? ('WHERE ' . implode(' AND ', $repWhere)) : '';
$reportsRes = mysqli_query(
    $conn,
    "SELECT r.*, u.name AS user_name, u.user_type
     FROM reports r
     LEFT JOIN users u ON r.user_id = u.user_id
     $repWhereSql
     ORDER BY r.reportdate DESC
     LIMIT 50"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Records &amp; Logs - H.O.P.E.</title>
    <link rel="stylesheet" href="../assets/css/records-logs.css">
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
                    <a href="records-logs.php" class="nav-item active">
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
                <span class="header-badge">MONITORING</span>
                <h1 class="header-title">Records &amp; Logs</h1>
                <p class="header-subtitle">Track platform activity logs, student questionnaires, and support reports.</p>
            </div>
        </header>

        <section class="page-section">
            <div class="card">
                <div class="records-toolbar">
                    <div class="appt-filter-tabs" role="tablist">
                        <a href="?tab=logs<?= $searchQuery ? '&q=' . urlencode($searchQuery) : '' ?>" class="appt-tab <?= $activeTab === 'logs' ? 'is-active' : '' ?>">Activity Logs</a>
                        <a href="?tab=records<?= $searchQuery ? '&q=' . urlencode($searchQuery) : '' ?>" class="appt-tab <?= $activeTab === 'records' ? 'is-active' : '' ?>">Questionnaire &amp; Support Records</a>
                    </div>

                    <form method="GET" action="records-logs.php" class="records-filter-form">
                        <input type="hidden" name="tab" value="<?= htmlspecialchars($activeTab) ?>">
                        <input type="search" name="q" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Search user, counselor, or action...">
                        <?php if ($activeTab === 'logs'): ?>
                        <select name="role" aria-label="Filter by role">
                            <option value="">All Roles</option>
                            <option value="student" <?= $roleFilter === 'student' ? 'selected' : '' ?>>Student</option>
                            <option value="teacher" <?= $roleFilter === 'teacher' ? 'selected' : '' ?>>Teacher</option>
                            <option value="guidance" <?= $roleFilter === 'guidance' ? 'selected' : '' ?>>Guidance Counselor</option>
                            <option value="manager" <?= $roleFilter === 'manager' ? 'selected' : '' ?>>Manager</option>
                        </select>
                        <?php else: ?>
                        <select name="risk" aria-label="Filter by risk level">
                            <option value="">All Risk Levels</option>
                            <option value="Urgent" <?= $riskFilter === 'Urgent' ? 'selected' : '' ?>>Urgent</option>
                            <option value="Moderate" <?= $riskFilter === 'Moderate' ? 'selected' : '' ?>>Moderate</option>
                            <option value="Normal" <?= $riskFilter === 'Normal' ? 'selected' : '' ?>>Normal</option>
                        </select>
                        <select name="status" aria-label="Filter by status">
                            <option value="">All Statuses</option>
                            <option value="Submitted" <?= $statusFilter === 'Submitted' ? 'selected' : '' ?>>Submitted</option>
                            <option value="Reviewed" <?= $statusFilter === 'Reviewed' ? 'selected' : '' ?>>Reviewed</option>
                        </select>
                        <?php endif; ?>
                        <button type="submit" class="btn-primary btn-sm">Apply</button>
                    </form>
                </div>

                <?php if ($activeTab === 'logs'): ?>
                <div class="users-table-wrap">
                    <table class="users-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Role</th>
                                <th>Action</th>
                                <th>Timestamp</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($logsRes && mysqli_num_rows($logsRes) > 0): ?>
                            <?php while ($log = mysqli_fetch_assoc($logsRes)):
                                $rNorm = strtolower(str_replace([' ', '-', '_'], '', (string) $log['user_role']));
                                $badgeClass = 'role-badge-student';
                                if ($rNorm === 'teacher') $badgeClass = 'role-badge-teacher';
                                elseif (strpos($rNorm, 'guidance') !== false) $badgeClass = 'role-badge-counsellor';
                                elseif ($rNorm === 'manager' || $rNorm === 'admin') $badgeClass = 'role-badge-manager';
                            ?>
                            <tr class="user-table-row">
                                <td><strong><?= htmlspecialchars((string) $log['user_name']) ?></strong></td>
                                <td><span class="role-badge <?= $badgeClass ?>"><?= htmlspecialchars((string) $log['user_role']) ?></span></td>
                                <td><?= htmlspecialchars((string) $log['action']) ?></td>
                                <td><span class="datetime-badge"><?= htmlspecialchars((string) $log['created_at']) ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="empty-table-cell">No activity logs recorded yet. Actions like logins, registrations, questionnaires, and bookings will appear here.</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <h3 class="records-subheading">Student Intake Questionnaires</h3>
                <div class="users-table-wrap" style="margin-bottom: 1.5rem;">
                    <table class="users-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Assigned / Reviewing Counselor</th>
                                <th>Risk Level</th>
                                <th>Status</th>
                                <th>Preferred Slot</th>
                                <th>Submitted</th>
                                <th class="col-actions">Summary</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($assessmentsRes && mysqli_num_rows($assessmentsRes) > 0): ?>
                            <?php while ($arow = mysqli_fetch_assoc($assessmentsRes)):
                                $rLevel = $arow['risk_level'] ?? 'Normal';
                                $rClass = 'risk-badge-' . strtolower($rLevel);
                                $st = $arow['status'] ?? 'Submitted';
                                $stClass = strtolower($st) === 'reviewed' ? 'status-approved' : 'status-pending';
                                $payload = htmlspecialchars(json_encode($arow, JSON_UNESCAPED_UNICODE), ENT_QUOTES);
                            ?>
                            <tr class="user-table-row">
                                <td>
                                    <strong><?= htmlspecialchars((string) ($arow['student_name'] ?? 'Student #' . (int) $arow['student_id'])) ?></strong>
                                    <div style="font-size: 0.8rem; color: #59645e;"><?= htmlspecialchars((string) $arow['course_year']) ?></div>
                                </td>
                                <td><?= htmlspecialchars((string) ($arow['counselor_name'] ?? 'Unassigned')) ?></td>
                                <td><span class="risk-badge <?= $rClass ?>"><?= htmlspecialchars($rLevel) ?></span></td>
                                <td><span class="<?= $stClass ?>"><?= htmlspecialchars($st) ?></span></td>
                                <td><span class="datetime-badge"><?= htmlspecialchars((string) $arow['preferred_schedule']) ?></span></td>
                                <td><?= htmlspecialchars((string) $arow['created_at']) ?></td>
                                <td class="col-actions">
                                    <button type="button" class="btn-secondary btn-sm view-summary-btn" data-summary="<?= $payload ?>">View Summary</button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="empty-table-cell">No questionnaires match the current filter.</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <h3 class="records-subheading">Support &amp; Incident Reports</h3>
                <div class="users-table-wrap">
                    <table class="users-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Role</th>
                                <th>Behavior / Category</th>
                                <th>Summary</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($reportsRes && mysqli_num_rows($reportsRes) > 0): ?>
                            <?php while ($rep = mysqli_fetch_assoc($reportsRes)): ?>
                            <tr class="user-table-row">
                                <td><strong><?= htmlspecialchars((string) ($rep['user_name'] ?? 'User #' . (int) $rep['user_id'])) ?></strong></td>
                                <td><span class="role-badge role-badge-student"><?= htmlspecialchars((string) ($rep['user_type'] ?? 'Student')) ?></span></td>
                                <td><?= htmlspecialchars((string) $rep['behavior']) ?></td>
                                <td><?= htmlspecialchars((string) $rep['report']) ?></td>
                                <td><span class="datetime-badge"><?= htmlspecialchars((string) ($rep['reportdate'] ?? $rep['incidentdate'])) ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="empty-table-cell">No support reports found.</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <div id="summary-modal" class="users-modal" hidden>
        <div class="users-modal-backdrop" id="summary-modal-backdrop"></div>
        <div class="users-modal-card" role="dialog" aria-modal="true" aria-labelledby="summary-modal-title">
            <div class="users-modal-header">
                <div>
                    <span class="card-tag">QUESTIONNAIRE SUMMARY</span>
                    <h2 id="summary-modal-title">Questionnaire Record</h2>
                </div>
                <button type="button" id="close-summary-modal" class="users-modal-close" aria-label="Close">&times;</button>
            </div>
            <div id="summary-modal-body"></div>
        </div>
    </div>

    <script>
    (() => {
        const modal = document.getElementById("summary-modal");
        const body = document.getElementById("summary-modal-body");
        const titleEl = document.getElementById("summary-modal-title");
        const closeBtn = document.getElementById("close-summary-modal");
        const backdrop = document.getElementById("summary-modal-backdrop");
        if (!modal || !body) return;
        const esc = (s) => String(s || "").replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
        document.addEventListener("click", (e) => {
            const btn = e.target.closest(".view-summary-btn");
            if (!btn) return;
            const d = JSON.parse(btn.dataset.summary || "{}");
            if (titleEl) titleEl.textContent = (d.student_name || "Student") + " — " + (d.risk_level || "Normal");
            body.innerHTML = `
                <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;background:#fff;padding:14px;border:1px solid #e2e0d8;border-radius:12px;font-size:0.9rem;">
                    <div><strong>Course &amp; Year:</strong> ${esc(d.course_year)}</div>
                    <div><strong>Status:</strong> ${esc(d.status)}</div>
                    <div><strong>Preferred Slot:</strong> ${esc(d.preferred_schedule)}</div>
                    <div><strong>Counselor:</strong> ${esc(d.counselor_name || "Unassigned")}</div>
                    <div style="grid-column:1/-1;"><strong>Current Worries:</strong> ${esc(d.current_worries || "None")}</div>
                    <div style="grid-column:1/-1;"><strong>Thoughts:</strong> ${esc(d.thoughts_checked || "None")}</div>
                    <div style="grid-column:1/-1;"><strong>Physical:</strong> ${esc(d.physical_sensations || "None")}</div>
                    <div style="grid-column:1/-1;"><strong>Behaviors:</strong> ${esc(d.behaviors_checked || "None")}</div>
                    <div style="grid-column:1/-1;"><strong>Feelings:</strong> ${esc(d.feelings_checked || "None")}</div>
                    <div style="grid-column:1/-1;"><strong>Counselor Notes:</strong> ${esc(d.counselor_notes || "No notes yet")}</div>
                </div>
            `;
            modal.hidden = false;
        });
        const close = () => { modal.hidden = true; };
        if (closeBtn) closeBtn.addEventListener("click", close);
        if (backdrop) backdrop.addEventListener("click", close);
    })();
    </script>
    <script src="../assets/js/animations.js" defer></script>
    <?php include "floating-chat-widget.php"; ?>
</body>
</html>

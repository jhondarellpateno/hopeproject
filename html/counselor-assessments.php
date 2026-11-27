<?php
include "mental-health-db.php";
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$roleKey = strtolower(str_replace([' ', '-', '_'], '', (string) ($_SESSION['user_type'] ?? '')));
if (!in_array($roleKey, ['guidancecounsellor', 'guidancecounselor'], true)) {
    $homePage = [
        'teacher' => 'teacher-homepage.php',
        'student' => 'student-homepage.php',
        'manager' => 'manager-homepage.php',
        'admin' => 'manager-homepage.php'
    ][$roleKey] ?? '../index.php';
    header("Location: " . $homePage);
    exit();
}

$userId = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_questionnaire'])) {
    $questionnaireId = (int) ($_POST['question_id'] ?? 0);
    $questionnaireStatus = (string) ($_POST['questionnaire_status'] ?? '');
    $notes = mysqli_real_escape_string($conn, trim((string) ($_POST['counselor_notes'] ?? '')));

    if ($questionnaireId < 1 || !in_array($questionnaireStatus, ['Submitted', 'Reviewed'], true)) {
        header("Location: counselor-assessments.php?save_error=1");
        exit();
    }

    $reviewSaved = mysqli_query(
        $conn,
        "UPDATE questionnaire
         SET status = '$questionnaireStatus',
             counselor_notes = '$notes',
             counselor_id = COALESCE(counselor_id, '$userId')
         WHERE question_id = '$questionnaireId'
           AND student_id IS NOT NULL"
    );
    $reviewSucceeded = $reviewSaved && mysqli_affected_rows($conn) > 0;
    header("Location: counselor-assessments.php?" . ($reviewSucceeded ? 'saved=1' : 'save_error=1'));
    exit();
}

$assessmentCountResult = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS cnt
     FROM questionnaire
     WHERE student_id IS NOT NULL
       AND (status = 'Submitted' OR risk_level = 'Urgent')"
);
$assessmentBadgeCount = ($assessmentCountResult && $countRow = mysqli_fetch_assoc($assessmentCountResult))
    ? (int) $countRow['cnt']
    : 0;
$assessmentsResult = mysqli_query(
    $conn,
    "SELECT q.*, u.name AS student_name, u.email AS student_email
     FROM questionnaire q
     LEFT JOIN users u ON q.student_id = u.user_id
     WHERE q.student_id IS NOT NULL
     ORDER BY FIELD(q.risk_level, 'Urgent', 'Moderate', 'Normal') ASC, q.created_at DESC"
);
$profileResult = mysqli_query($conn, "SELECT name, profilepic FROM users WHERE user_id = '$userId'");
$profile = ($profileResult && mysqli_num_rows($profileResult) > 0) ? mysqli_fetch_assoc($profileResult) : [];
$counselorName = $profile['name'] ?? ($_SESSION['name'] ?? 'Guidance Counsellor');
$profileImage = '';
if (!empty($profile['profilepic'])) {
    $finfo = finfo_open();
    $mime = $finfo ? @finfo_buffer($finfo, $profile['profilepic'], FILEINFO_MIME_TYPE) : '';
    if ($mime && strpos($mime, 'image/') === 0) {
        $profileImage = 'data:' . $mime . ';base64,' . base64_encode($profile['profilepic']);
    }
    unset($finfo);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Questionnaires - H.O.P.E.</title>
    <link rel="stylesheet" href="../assets/css/guidance-counsellor-homepage.css">
    <link rel="stylesheet" href="../assets/css/counselor-assessments.css">
</head>
<body class="dashboard-page">
<aside class="sidebar">
    <div class="sidebar-brand"><a href="guidance-counsellor-homepage.php" class="brand-link"><img src="../images/hope-logo.png" alt="H.O.P.E. Logo" class="sidebar-logo"></a></div>
    <div class="sidebar-user">
        <div class="user-avatar-sm">
            <?php if ($profileImage !== ''): ?>
                <img src="<?= htmlspecialchars($profileImage, ENT_QUOTES) ?>" alt="<?= htmlspecialchars($counselorName) ?>">
            <?php else: ?>
                <span class="avatar-initials"><?= strtoupper(substr($counselorName, 0, 1)) ?></span>
            <?php endif; ?>
        </div>
        <div class="user-details"><h4 class="user-name"><?= htmlspecialchars($counselorName) ?></h4><span class="user-role">GUIDANCE COUNSELLOR</span></div>
    </div>
    <nav class="sidebar-nav">
        <span class="nav-section-title">MAIN NAVIGATION</span>
        <ul class="nav-list">
            <li><a href="guidance-counsellor-homepage.php" class="nav-item"><svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg><span>Home</span></a></li>
            <li><a href="counselor-assessments.php" class="nav-item active"><svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg><span>Questionnaires</span><?php if ($assessmentBadgeCount > 0): ?><span class="nav-counter"><?= $assessmentBadgeCount ?></span><?php endif; ?></a></li>
            <li><a href="reports.php" class="nav-item"><svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg><span>Reports</span></a></li>
            <li><a href="appointments.php" class="nav-item"><svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg><span>Appointments</span></a></li>
        </ul>
        <span class="nav-section-title">ACCOUNT</span>
        <ul class="nav-list">
            <li><a href="user-update.php?user_id=<?= $userId ?>" class="nav-item"><svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg><span>Edit Profile</span></a></li>
            <li><a href="mental-health-logout.php" class="nav-item nav-logout"><svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg><span>Log Out</span></a></li>
        </ul>
    </nav>
</aside>
<main class="main-content">
    <header class="dashboard-header">
        <div class="header-titles">
            <span class="header-badge">GUIDANCE COUNSELLOR PORTAL</span>
            <h1 class="header-title">Student Questionnaires</h1>
            <p class="header-subtitle">Review confidential student questionnaires, prioritize urgent risks, and record follow-up notes.</p>
        </div>
        <div class="header-actions">
            <div class="status-indicator"><span class="status-dot"></span><span><?= $assessmentBadgeCount ?> Need Attention</span></div>
        </div>
    </header>
    <section class="page-section assessments-inbox-section">
        <div class="card dashboard-card">
            <div class="card-header">
                <div>
                    <span class="card-tag">QUESTIONNAIRE INTAKE</span>
                    <h2 class="card-title">Submitted Questionnaires</h2>
                </div>
            </div>
            <?php if (isset($_GET['saved'])): ?>
                <div class="assess-notice-success" role="status">Questionnaire status and counselor notes saved.</div>
            <?php elseif (isset($_GET['save_error'])): ?>
                <div class="assess-notice-error" role="alert">Could not save the questionnaire status or counselor notes. Please try again.</div>
            <?php endif; ?>
            <div class="assess-table-wrap">
                <table class="assess-table">
                    <thead><tr><th>Student</th><th>Course &amp; Year</th><th>Risk Level</th><th>Preferred Schedule</th><th>Status</th><th>Submitted</th><th class="col-actions">Action</th></tr></thead>
                    <tbody>
                    <?php if (!$assessmentsResult): ?>
                        <tr><td colspan="7" class="assess-empty-cell">Questionnaire records could not be loaded. Please try again.</td></tr>
                    <?php elseif (mysqli_num_rows($assessmentsResult) > 0): ?>
                        <?php while ($assessment = mysqli_fetch_assoc($assessmentsResult)):
                            $riskLevel = (string) ($assessment['risk_level'] ?? 'Normal');
                            $riskClass = 'risk-badge-' . strtolower($riskLevel);
                            $status = (string) ($assessment['status'] ?? 'Submitted');
                            $statusClass = strtolower($status) === 'reviewed' ? 'status-approved' : 'status-pending';
                            $payload = htmlspecialchars((string) json_encode($assessment, JSON_UNESCAPED_UNICODE), ENT_QUOTES);
                        ?>
                            <tr>
                                <td><strong><?= htmlspecialchars((string) ($assessment['student_name'] ?? 'Student #' . (int) $assessment['student_id'])) ?></strong><div class="assess-sub-email"><?= htmlspecialchars((string) ($assessment['student_email'] ?? '')) ?></div></td>
                                <td><?= htmlspecialchars((string) $assessment['course_year']) ?></td>
                                <td><span class="risk-badge <?= htmlspecialchars($riskClass) ?>"><?= htmlspecialchars($riskLevel) ?></span></td>
                                <td><span class="datetime-badge"><?= htmlspecialchars((string) $assessment['preferred_schedule']) ?></span></td>
                                <td><span class="<?= htmlspecialchars($statusClass) ?>"><?= htmlspecialchars($status) ?></span></td>
                                <td><?= htmlspecialchars((string) $assessment['created_at']) ?></td>
                                <td class="col-actions"><button type="button" class="btn-primary btn-sm view-intake-btn" data-intake="<?= $payload ?>">View Questionnaire</button></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="assess-empty-cell">No student questionnaires have been submitted yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</main>
<div id="intake-modal" class="intake-modal" hidden>
    <div class="intake-modal-backdrop" id="intake-modal-backdrop"></div>
    <div class="intake-modal-card" role="dialog" aria-modal="true" aria-labelledby="intake-modal-title">
        <div class="intake-modal-header">
            <div><span class="card-tag">FULL QUESTIONNAIRE RECORD</span><h2 id="intake-modal-title">Student Questionnaire</h2></div>
            <button type="button" id="close-intake-modal" class="intake-modal-close" aria-label="Close">&times;</button>
        </div>
        <div id="intake-modal-body" class="intake-modal-body"></div>
        <form method="POST" action="counselor-assessments.php" class="intake-review-form">
            <input type="hidden" name="question_id" id="intake-questionnaire-id" value="">
            <input type="hidden" name="questionnaire_status" id="intake-assessment-status" value="">
            <label for="intake-counselor-notes" class="form-label">Private Counselor Notes</label>
            <textarea id="intake-counselor-notes" name="counselor_notes" rows="3" placeholder="Add confidential session notes or follow-up plan..."></textarea>
            <div class="intake-modal-actions">
                <button type="button" class="btn-secondary" data-open-chat="1" onclick="document.getElementById('intake-modal').hidden=true;">Message Student</button>
                <a href="appointments.php" class="btn-secondary">Appointments</a>
                <button type="submit" name="review_questionnaire" id="intake-review-toggle" class="btn-primary">Save Questionnaire</button>
            </div>
        </form>
    </div>
</div>
<script>
(() => {
    const modal = document.getElementById("intake-modal");
    const body = document.getElementById("intake-modal-body");
    const idInput = document.getElementById("intake-questionnaire-id");
    const statusInput = document.getElementById("intake-assessment-status");
    const notesInput = document.getElementById("intake-counselor-notes");
    const reviewToggle = document.getElementById("intake-review-toggle");
    const title = document.getElementById("intake-modal-title");
    const closeButton = document.getElementById("close-intake-modal");
    const backdrop = document.getElementById("intake-modal-backdrop");
    if (!modal || !body) return;

    const escapeHtml = (value) => String(value || "").replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
    document.addEventListener("click", (event) => {
        const button = event.target.closest(".view-intake-btn");
        if (!button) return;
        const intake = JSON.parse(button.dataset.intake || "{}");
        if (title) title.textContent = (intake.student_name || "Student") + " — Intake (" + (intake.risk_level || "Normal") + ")";
        if (idInput) idInput.value = intake.question_id || "";
        const nextStatus = intake.status === "Reviewed" ? "Submitted" : "Reviewed";
        if (statusInput) statusInput.value = nextStatus;
        if (reviewToggle) reviewToggle.textContent = "Mark as " + nextStatus + " & Save Notes";
        if (notesInput) notesInput.value = intake.counselor_notes || "";
        body.innerHTML = `
            <div class="intake-detail-grid">
                <div><strong>Age:</strong> ${escapeHtml(intake.age)}</div>
                <div><strong>Course &amp; Year:</strong> ${escapeHtml(intake.course_year)}</div>
                <div><strong>Preferred Slot:</strong> ${escapeHtml(intake.preferred_schedule)}</div>
                <div><strong>Family Support:</strong> ${escapeHtml(intake.family_support)}</div>
                <div><strong>Repeated Thoughts:</strong> ${escapeHtml(intake.repeated_thoughts)} ${intake.repeated_thoughts_detail ? "(" + escapeHtml(intake.repeated_thoughts_detail) + ")" : ""}</div>
                <div><strong>Trusted Friend:</strong> ${escapeHtml(intake.trusted_friend)} &bull; <strong>Bullying/Distress:</strong> ${escapeHtml(intake.bullying_or_distress)}</div>
                <div class="intake-full"><strong>Coping Activities:</strong> ${escapeHtml(intake.coping_activities || "None specified")}</div>
                <div class="intake-full"><strong>Current Worries:</strong> ${escapeHtml(intake.current_worries || "None specified")}</div>
                <div class="intake-full"><strong>Thoughts Checked:</strong> ${escapeHtml(intake.thoughts_checked || "None")}</div>
                <div class="intake-full"><strong>Physical Sensations:</strong> ${escapeHtml(intake.physical_sensations || "None")}</div>
                <div class="intake-full"><strong>Behaviors Checked:</strong> ${escapeHtml(intake.behaviors_checked || "None")}</div>
                <div class="intake-full"><strong>Feelings Checked:</strong> ${escapeHtml(intake.feelings_checked || "None")}</div>
                <div class="intake-full"><strong>Mental Images:</strong> ${escapeHtml(intake.images_checked || "None")}</div>
            </div>`;
        modal.hidden = false;
    });

    const close = () => { modal.hidden = true; };
    if (closeButton) closeButton.addEventListener("click", close);
    if (backdrop) backdrop.addEventListener("click", close);
})();
</script>
<script src="../assets/js/animations.js" defer></script>
<?php include "floating-chat-widget.php"; ?>
</body>
</html>

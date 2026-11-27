<?php
include "mental-health-db.php";
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$portalRoleKey = strtolower(str_replace([' ', '-', '_'], '', (string) ($_SESSION['user_type'] ?? '')));
$portalHomePage = [
    'teacher' => 'teacher-homepage.php',
    'student' => 'student-homepage.php',
    'manager' => 'manager-homepage.php',
    'admin' => 'manager-homepage.php',
    'guidancecounsellor' => 'guidance-counsellor-homepage.php',
    'guidancecounselor' => 'guidance-counsellor-homepage.php'
][$portalRoleKey] ?? '../index.php';

if (!in_array($portalRoleKey, ['student', 'member'], true)) {
    header("Location: " . $portalHomePage);
    exit();
}

mysqli_query($conn, "UPDATE users SET last_activity = NOW() WHERE user_id = '$user_id'");

$result = mysqli_query($conn, "SELECT name, email, age, sex, address, profilepic, user_status FROM users WHERE user_id='$user_id' LIMIT 1");
$user = ($result && mysqli_num_rows($result) > 0) ? mysqli_fetch_assoc($result) : [];
$name = !empty($user['name']) ? $user['name'] : ($_SESSION['name'] ?? 'Student');
$email = !empty($user['email']) ? $user['email'] : ($_SESSION['email'] ?? '');
$age = !empty($user['age']) ? $user['age'] : 'N/A';
$sex = !empty($user['sex']) ? $user['sex'] : 'N/A';
$address = !empty($user['address']) ? $user['address'] : 'Main Campus';
$status = !empty($user['user_status']) ? $user['user_status'] : 'Approved';

$has_photo = false;
$photo = '';
if (!empty($user['profilepic'])) {
    $finfo = finfo_open();
    $mime = $finfo ? @finfo_buffer($finfo, $user['profilepic'], FILEINFO_MIME_TYPE) : '';
    if ($mime && strpos($mime, 'image/') === 0) {
        $has_photo = true;
        $photo = 'data:' . $mime . ';base64,' . base64_encode($user['profilepic']);
    }
    if ($finfo) {
        finfo_close($finfo);
    }
}

$counsellors_q = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM users WHERE user_type = 'Guidancecounsellor' AND user_status = 'Approved'");
$counsellors_count = ($counsellors_q && $row = mysqli_fetch_assoc($counsellors_q)) ? (int) $row['cnt'] : 0;

$appt_count_q = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM appointments WHERE user_id = '$user_id'");
$appointments_count = ($appt_count_q && $row = mysqli_fetch_assoc($appt_count_q)) ? (int) $row['cnt'] : 0;

$recent_appts = [];
$appts_q = mysqli_query(
    $conn,
    "SELECT a.appointment_id, a.concern, a.appointmentdate, u.name AS counsellor_name
     FROM appointments a
     LEFT JOIN users u ON a.guidance_id = u.user_id
     WHERE a.user_id = '$user_id'
     ORDER BY a.appointmentdate DESC
     LIMIT 3"
);
if ($appts_q) {
    while ($row = mysqli_fetch_assoc($appts_q)) {
        $recent_appts[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - H.O.P.E.</title>
    <link rel="stylesheet" href="../assets/css/student-homepage.css">
</head>
<body class="dashboard-page student-dashboard">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <a href="student-homepage.php" class="brand-link">
                <img src="../images/hope-logo.png" alt="H.O.P.E. Logo" class="sidebar-logo">
            </a>
        </div>

        <div class="sidebar-user">
            <div class="user-avatar-sm">
                <?php if ($has_photo): ?>
                    <img src="<?= htmlspecialchars($photo, ENT_QUOTES) ?>" alt="<?= htmlspecialchars($name) ?>">
                <?php else: ?>
                    <span class="avatar-initials"><?= strtoupper(substr($name, 0, 1)) ?></span>
                <?php endif; ?>
            </div>
            <div class="user-details">
                <h4 class="user-name"><?= htmlspecialchars($name) ?></h4>
                <span class="user-role">Student</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <span class="nav-section-title">MAIN NAVIGATION</span>
            <ul class="nav-list">
                <li>
                    <a href="student-homepage.php" class="nav-item active">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="7"></rect>
                            <rect x="14" y="3" width="7" height="7"></rect>
                            <rect x="14" y="14" width="7" height="7"></rect>
                            <rect x="3" y="14" width="7" height="7"></rect>
                        </svg>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="student-assessment.php" class="nav-item">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 11l3 3L22 4"></path>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                        </svg>
                        <span>Questionnaire</span>
                    </a>
                </li>
                <li>
                    <a href="book-an-appointment.php" class="nav-item">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <span>Appointments</span>
                    </a>
                </li>
            </ul>

            <span class="nav-section-title">ACCOUNT</span>
            <ul class="nav-list">
                <li>
                    <a href="user-update.php?user_id=<?= $user_id ?>" class="nav-item">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                        <span>Edit Profile</span>
                    </a>
                </li>
                <li>
                    <a href="mental-health-logout.php" class="nav-item nav-logout">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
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
                <span class="header-badge">STUDENT PORTAL</span>
                <h1 class="header-title">Student Dashboard</h1>
                <p class="header-subtitle">Welcome back, <?= htmlspecialchars($name) ?>. Connect with guidance counsellors and manage your wellness appointments in one calm space.</p>
            </div>
            <div class="header-actions">
                <div class="status-indicator">
                    <span class="status-dot"></span>
                    <span>Account <?= htmlspecialchars($status) ?></span>
                </div>
                <a href="user-update.php?user_id=<?= $user_id ?>" class="btn-profile-quick">Edit Profile</a>
            </div>
        </header>

        <section class="stats-grid">
            <a href="book-an-appointment.php" class="stat-card dashboard-card stat-card-interactive">
                <div class="stat-icon-wrapper icon-student">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                </div>
                <div class="stat-data">
                    <span class="stat-label">MY APPOINTMENTS</span>
                    <h3 class="stat-number"><?= $appointments_count ?></h3>
                    <span class="stat-subtext">Book or view sessions</span>
                </div>
            </a>

            <a href="book-an-appointment.php" class="stat-card dashboard-card stat-card-interactive">
                <div class="stat-icon-wrapper icon-counsellor">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </div>
                <div class="stat-data">
                    <span class="stat-label">COUNSELLORS</span>
                    <h3 class="stat-number"><?= $counsellors_count ?></h3>
                    <span class="stat-subtext">Available for guidance</span>
                </div>
            </a>

            <button type="button" data-open-chat="1" class="stat-card dashboard-card stat-card-interactive stat-card-button">
                <div class="stat-icon-wrapper icon-teacher">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                </div>
                <div class="stat-data">
                    <span class="stat-label">CHAT SUPPORT</span>
                    <h3 class="stat-number">&rarr;</h3>
                    <span class="stat-subtext">Message a counsellor</span>
                </div>
            </button>
        </section>

        <section class="dashboard-grid">
            <div class="card dashboard-card profile-card">
                <div class="card-header">
                    <span class="card-tag">STUDENT PROFILE</span>
                    <h2 class="card-title">Profile Overview</h2>
                </div>
                <div class="profile-card-body">
                    <div class="profile-avatar-wrap">
                        <?php if ($has_photo): ?>
                            <img src="<?= htmlspecialchars($photo, ENT_QUOTES) ?>" alt="<?= htmlspecialchars($name) ?>" class="profile-avatar-lg">
                        <?php else: ?>
                            <div class="avatar-lg-placeholder"><span><?= strtoupper(substr($name, 0, 1)) ?></span></div>
                        <?php endif; ?>
                        <div class="profile-badge-pill">
                            <span class="dot-online"></span><?= htmlspecialchars($status) ?>
                        </div>
                    </div>

                    <div class="profile-info-content">
                        <h3 class="profile-heading"><?= htmlspecialchars($name) ?></h3>
                        <p class="profile-role-sub">Student &bull; H.O.P.E. Portal</p>
                        <div class="profile-meta-grid">
                            <div class="meta-item">
                                <span class="meta-label">EMAIL</span>
                                <span class="meta-value"><?= htmlspecialchars($email) ?></span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">CAMPUS / ADDRESS</span>
                                <span class="meta-value"><?= htmlspecialchars($address) ?></span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">AGE / GENDER</span>
                                <span class="meta-value"><?= htmlspecialchars($age) ?> &bull; <?= htmlspecialchars($sex) ?></span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">ROLE TYPE</span>
                                <span class="meta-value">Student</span>
                            </div>
                        </div>
                        <p class="profile-quote">Your wellbeing matters. Schedule a session with a guidance counsellor or open the chat widget anytime you need someone to talk to.</p>
                        <div class="profile-actions">
                            <a href="student-assessment.php" class="btn-primary dashboard-button">Questionnaire</a>
                            <a href="book-an-appointment.php" class="btn-secondary dashboard-button">Book Appointment</a>
                            <a href="user-update.php?user_id=<?= $user_id ?>" class="btn-secondary dashboard-button">Edit Profile &rarr;</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card dashboard-card showcase-card">
                <div class="card-header">
                    <span class="card-tag">CARE &amp; SUPPORT</span>
                    <h2 class="card-title">Recent Appointments &amp; Resources</h2>
                </div>

                <div class="student-appointments-block">
                    <span class="quick-nav-title">RECENT APPOINTMENTS</span>
                    <?php if (!empty($recent_appts)): ?>
                        <ul class="student-appointments-list">
                            <?php foreach ($recent_appts as $appt): ?>
                                <li class="student-appointment-item">
                                    <div class="appt-main">
                                        <strong><?= htmlspecialchars((string) ($appt['concern'] ?? 'Consultation')) ?></strong>
                                        <span>With <?= htmlspecialchars((string) ($appt['counsellor_name'] ?? 'Guidance Counsellor')) ?></span>
                                    </div>
                                    <span class="datetime-badge"><?= htmlspecialchars((string) ($appt['appointmentdate'] ?? '')) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="student-empty-appts">No appointments booked yet. Click "Book Appointment" to schedule a session.</p>
                    <?php endif; ?>
                </div>

                <div class="quick-nav-block">
                    <span class="quick-nav-title">QUICK ACCESS</span>
                    <div class="quick-nav-buttons">
                        <a href="book-an-appointment.php" class="quick-btn dashboard-button">
                            <span class="qbtn-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                    <line x1="16" y1="2" x2="16" y2="6"></line>
                                    <line x1="8" y1="2" x2="8" y2="6"></line>
                                    <line x1="3" y1="10" x2="21" y2="10"></line>
                                </svg>
                            </span>
                            <span class="qbtn-label">Book Session</span>
                        </a>
                        <button type="button" data-open-chat="1" class="quick-btn dashboard-button">
                            <span class="qbtn-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                </svg>
                            </span>
                            <span class="qbtn-label">Open Chat</span>
                        </button>
                        <a href="mental-health-logout.php" class="quick-btn dashboard-button">
                            <span class="qbtn-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                    <polyline points="16 17 21 12 16 7"></polyline>
                                    <line x1="21" y1="12" x2="9" y2="12"></line>
                                </svg>
                            </span>
                            <span class="qbtn-label">Log Out</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script src="../assets/js/animations.js" defer></script>
    <?php include "floating-chat-widget.php"; ?>
</body>
</html>

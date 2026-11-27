<?php
include "mental-health-db.php";
include_once "activity-logger.php";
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

$profileRes = mysqli_query($conn, "SELECT name, age, profilepic FROM users WHERE user_id='$user_id' LIMIT 1");
$user = ($profileRes && mysqli_num_rows($profileRes) > 0) ? mysqli_fetch_assoc($profileRes) : [];
$name = !empty($user['name']) ? $user['name'] : ($_SESSION['name'] ?? 'Student');
$default_age = !empty($user['age']) ? (int) $user['age'] : '';

$has_photo = false;
$photo = '';
if (!empty($user['profilepic'])) {
    $finfo = finfo_open();
    $mime = $finfo ? @finfo_buffer($finfo, $user['profilepic'], FILEINFO_MIME_TYPE) : '';
    if ($mime && strpos($mime, 'image/') === 0) {
        $has_photo = true;
        $photo = 'data:' . $mime . ';base64,' . base64_encode($user['profilepic']);
    }
    unset($finfo);
}

$submit_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_questionnaire'])) {
    $age = (int) ($_POST['age'] ?? 0);
    $course_year = trim((string) ($_POST['course_year'] ?? ''));
    $preferred_day = trim((string) ($_POST['preferred_day'] ?? 'Monday'));
    $preferred_time = trim((string) ($_POST['preferred_time'] ?? '8:30 AM - 9:30 AM'));
    $preferred_schedule = $preferred_day . ' | ' . $preferred_time;
    $counselor_id = (int) ($_POST['counselor_id'] ?? 0);

    $family_support = trim((string) ($_POST['family_support'] ?? 'Yes'));
    $coping_activities = trim((string) ($_POST['coping_activities'] ?? ''));
    $repeated_thoughts = trim((string) ($_POST['repeated_thoughts'] ?? 'No'));
    $repeated_thoughts_detail = trim((string) ($_POST['repeated_thoughts_detail'] ?? ''));
    $current_worries = trim((string) ($_POST['current_worries'] ?? ''));
    $trusted_friend = trim((string) ($_POST['trusted_friend'] ?? 'Yes'));
    $bullying_or_distress = trim((string) ($_POST['bullying_or_distress'] ?? 'No'));

    $normalizeSelections = function ($values) {
        $values = array_map(function ($value) {
            return is_scalar($value) ? trim((string) $value) : '';
        }, $values);
        return array_values(array_filter($values, function ($value) {
            return $value !== '';
        }));
    };
    $thoughtsArr = $normalizeSelections(isset($_POST['thoughts']) && is_array($_POST['thoughts']) ? $_POST['thoughts'] : []);
    $physicalArr = $normalizeSelections(isset($_POST['physical']) && is_array($_POST['physical']) ? $_POST['physical'] : []);
    $behaviorsArr = $normalizeSelections(isset($_POST['behaviors']) && is_array($_POST['behaviors']) ? $_POST['behaviors'] : []);
    $feelingsArr = $normalizeSelections(isset($_POST['feelings']) && is_array($_POST['feelings']) ? $_POST['feelings'] : []);
    $imagesArr = $normalizeSelections(isset($_POST['images']) && is_array($_POST['images']) ? $_POST['images'] : []);

    $allChecked = array_map(function ($v) {
        return strtolower(trim((string) $v));
    }, array_merge($thoughtsArr, $physicalArr, $behaviorsArr, $feelingsArr, $imagesArr));

    // Automatic Risk Detection
    $urgentKeywords = ['suicidal ideas', 'suicidal attempts', 'hurting others', 'hopeless', 'panic'];
    $isUrgent = false;
    foreach ($urgentKeywords as $kw) {
        if (in_array($kw, $allChecked, true)) {
            $isUrgent = true;
            break;
        }
    }

    $distressCount = count(array_unique($allChecked));

    if ($isUrgent) {
        $risk_level = 'Urgent';
    } elseif ($distressCount >= 4) {
        $risk_level = 'Moderate';
    } else {
        $risk_level = 'Normal';
    }

    if ($age > 0 && $course_year !== '') {
        $questionnaireStatus = 'Submitted';
        $thoughtsChecked = implode(', ', $thoughtsArr);
        $physicalSensations = implode(', ', $physicalArr);
        $behaviorsChecked = implode(', ', $behaviorsArr);
        $feelingsChecked = implode(', ', $feelingsArr);
        $imagesChecked = implode(', ', $imagesArr);
        $insertPlaceholders = array_fill(0, 19, '?');
        $insertPlaceholders[1] = 'NULLIF(?, 0)';
        $insertSql = "INSERT INTO questionnaire (
            student_id, counselor_id, age, course_year, preferred_schedule,
            family_support, coping_activities, repeated_thoughts, repeated_thoughts_detail,
            current_worries, trusted_friend, bullying_or_distress, thoughts_checked,
            physical_sensations, behaviors_checked, feelings_checked, images_checked,
            risk_level, status
        ) VALUES (" . implode(', ', $insertPlaceholders) . ")";
        $insertStmt = mysqli_prepare($conn, $insertSql);
        $inserted = false;
        if ($insertStmt) {
            $inserted = mysqli_stmt_bind_param(
                $insertStmt,
                'iii' . str_repeat('s', 16),
                $user_id,
                $counselor_id,
                $age,
                $course_year,
                $preferred_schedule,
                $family_support,
                $coping_activities,
                $repeated_thoughts,
                $repeated_thoughts_detail,
                $current_worries,
                $trusted_friend,
                $bullying_or_distress,
                $thoughtsChecked,
                $physicalSensations,
                $behaviorsChecked,
                $feelingsChecked,
                $imagesChecked,
                $risk_level,
                $questionnaireStatus
            ) && mysqli_stmt_execute($insertStmt);
            mysqli_stmt_close($insertStmt);
        }

        if ($inserted) {
            log_user_activity($conn, $user_id, $name, 'Student', "Submitted Questionnaire (Risk: $risk_level)");
            header("Location: student-assessment.php?submitted=1");
            exit();
        } else {
            $submit_error = "Could not save your questionnaire. Please try again.";
        }
    } else {
        $submit_error = "Please enter your age and course/year.";
    }
}

$counsellorsRes = mysqli_query($conn, "SELECT user_id, name FROM users WHERE user_type IN ('Guidancecounsellor', 'Guidance Counsellor') AND user_status = 'Approved' ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Questionnaire - H.O.P.E.</title>
    <link rel="stylesheet" href="../assets/css/student-assessment.css">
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
                    <a href="student-homepage.php" class="nav-item">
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
                    <a href="student-assessment.php" class="nav-item active">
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
                <span class="header-badge">WELLNESS INTAKE</span>
                <h1 class="header-title">Questionnaire</h1>
                <p class="header-subtitle">Share how you have been feeling recently so our guidance counsellors can support you effectively.</p>
            </div>
        </header>

        <div class="confidentiality-banner" role="note">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
            </svg>
            <span>Information obtained from this questionnaire is kept with utmost confidentiality.</span>
        </div>

        <?php if (isset($_GET['submitted'])): ?>
            <div class="assessment-notice assessment-notice-success">
                Your questionnaire has been submitted and delivered to our Guidance Counsellors. Thank you for reaching out.
            </div>
        <?php endif; ?>
        <?php if ($submit_error !== ''): ?>
            <div class="assessment-notice assessment-notice-error"><?= htmlspecialchars($submit_error) ?></div>
        <?php endif; ?>

        <form method="POST" action="student-assessment.php" class="assessment-form">
            <!-- Section 1: Personal & Psycho-Social -->
            <section class="card assessment-section-card">
                <div class="card-header">
                    <div>
                        <span class="card-tag">SECTION 1</span>
                        <h2 class="card-title">Personal &amp; Psycho-Social Information</h2>
                    </div>
                </div>
                <div class="assessment-grid">
                    <div class="form-field">
                        <label for="assess-age">Age</label>
                        <input id="assess-age" type="number" name="age" min="10" max="100" value="<?= htmlspecialchars((string) $default_age) ?>" required>
                    </div>
                    <div class="form-field">
                        <label for="assess-course">Course &amp; Year</label>
                        <input id="assess-course" type="text" name="course_year" placeholder="e.g., BSIT - 2nd Year" required>
                    </div>
                    <div class="form-field">
                        <label for="assess-family">Parent / Guardian Support</label>
                        <select id="assess-family" name="family_support" required>
                            <option value="Yes, very supportive">Yes, very supportive</option>
                            <option value="Sometimes">Sometimes</option>
                            <option value="Rarely / No">Rarely / No</option>
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="assess-counselor">Preferred Guidance Counselor (Optional)</label>
                        <select id="assess-counselor" name="counselor_id">
                            <option value="">Any Available Guidance Counselor</option>
                            <?php if ($counsellorsRes): while ($c = mysqli_fetch_assoc($counsellorsRes)): ?>
                                <option value="<?= (int) $c['user_id'] ?>"><?= htmlspecialchars((string) $c['name']) ?></option>
                            <?php endwhile; endif; ?>
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="assess-day">Preferred Day (Mon&ndash;Fri)</label>
                        <select id="assess-day" name="preferred_day" required>
                            <option value="Monday">Monday</option>
                            <option value="Tuesday">Tuesday</option>
                            <option value="Wednesday">Wednesday</option>
                            <option value="Thursday">Thursday</option>
                            <option value="Friday">Friday</option>
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="assess-time">Preferred 1-Hour Slot (8:30 AM &ndash; 4:30 PM)</label>
                        <select id="assess-time" name="preferred_time" required>
                            <option value="8:30 AM - 9:30 AM">8:30 AM &ndash; 9:30 AM</option>
                            <option value="9:30 AM - 10:30 AM">9:30 AM &ndash; 10:30 AM</option>
                            <option value="10:30 AM - 11:30 AM">10:30 AM &ndash; 11:30 AM</option>
                            <option value="1:30 PM - 2:30 PM">1:30 PM &ndash; 2:30 PM</option>
                            <option value="2:30 PM - 3:30 PM">2:30 PM &ndash; 3:30 PM</option>
                            <option value="3:30 PM - 4:30 PM">3:30 PM &ndash; 4:30 PM</option>
                        </select>
                    </div>
                    <div class="form-field form-field-full">
                        <label for="assess-coping">Free Time &amp; Coping Activities</label>
                        <textarea id="assess-coping" name="coping_activities" rows="2" placeholder="What do you usually do to relax or cope when stressed?"></textarea>
                    </div>
                </div>
            </section>

            <!-- Section 2: Mental & Interpersonal Check -->
            <section class="card assessment-section-card">
                <div class="card-header">
                    <div>
                        <span class="card-tag">SECTION 2</span>
                        <h2 class="card-title">Mental &amp; Interpersonal Check</h2>
                    </div>
                </div>
                <div class="assessment-grid">
                    <div class="form-field">
                        <label for="assess-repeated">Are you experiencing repeated distressing thoughts?</label>
                        <select id="assess-repeated" name="repeated_thoughts" required>
                            <option value="No">No</option>
                            <option value="Yes">Yes</option>
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="assess-trusted">Do you have a trusted friend or support person?</label>
                        <select id="assess-trusted" name="trusted_friend" required>
                            <option value="Yes">Yes</option>
                            <option value="No">No</option>
                            <option value="Prefer not to say">Prefer not to say</option>
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="assess-bullying">Experiencing bullying or interpersonal distress?</label>
                        <select id="assess-bullying" name="bullying_or_distress" required>
                            <option value="No">No</option>
                            <option value="Yes">Yes</option>
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="assess-repeated-detail">If yes, briefly describe repeated thoughts (Optional)</label>
                        <input id="assess-repeated-detail" type="text" name="repeated_thoughts_detail" placeholder="Share as much as you feel comfortable">
                    </div>
                    <div class="form-field form-field-full">
                        <label for="assess-worries">Current Worries Affecting Your Mood</label>
                        <textarea id="assess-worries" name="current_worries" rows="2" placeholder="Describe any academic, personal, or emotional concerns affecting your mood..."></textarea>
                    </div>
                </div>
            </section>

            <!-- Section 3: Interactive Pill Checkboxes -->
            <section class="card assessment-section-card">
                <div class="card-header">
                    <div>
                        <span class="card-tag">SECTION 3</span>
                        <h2 class="card-title">Symptom &amp; Experience Checklist</h2>
                    </div>
                </div>
                <p class="pill-helper-text">Select all items that apply to how you have felt over the past two weeks.</p>

                <?php
                $pillGroups = [
                    [
                        'title' => 'Thoughts',
                        'name' => 'thoughts[]',
                        'items' => ['Worthless', 'Hopeless', 'Suicidal ideas', 'Unable to concentrate', 'Self-critical', 'Overwhelmed', 'Worried about future']
                    ],
                    [
                        'title' => 'Physical Sensations',
                        'name' => 'physical[]',
                        'items' => ['Insomnia', 'Fatigue', 'Headaches', 'Racing heart', 'Loss of appetite', 'Muscle tension', 'Panic']
                    ],
                    [
                        'title' => 'Behaviors',
                        'name' => 'behaviors[]',
                        'items' => ['Crying', 'Withdrawing from friends', 'Suicidal attempts', 'Hurting others', 'Not coping', 'Skipping classes', 'Restlessness']
                    ],
                    [
                        'title' => 'Feelings',
                        'name' => 'feelings[]',
                        'items' => ['Depressed', 'Anxious', 'Lonely', 'Angry', 'Irritable', 'Numb', 'Guilty']
                    ],
                    [
                        'title' => 'Mental Images',
                        'name' => 'images[]',
                        'items' => ['Being trapped', 'Failing', 'Being rejected', 'Reliving bad events', 'Losing control']
                    ],
                ];
                foreach ($pillGroups as $gIdx => $group):
                ?>
                <div class="pill-group">
                    <h3 class="pill-group-title"><?= htmlspecialchars($group['title']) ?></h3>
                    <div class="pill-grid">
                        <?php foreach ($group['items'] as $iIdx => $item):
                            $inputId = 'pill-' . $gIdx . '-' . $iIdx;
                        ?>
                        <label class="pill-option" for="<?= $inputId ?>">
                            <input id="<?= $inputId ?>" type="checkbox" name="<?= $group['name'] ?>" value="<?= htmlspecialchars($item) ?>">
                            <span class="pill-label"><?= htmlspecialchars($item) ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>

                <div class="assessment-submit-row">
                    <a href="student-homepage.php" class="btn-secondary">Back to Dashboard</a>
                    <button type="submit" name="submit_questionnaire" class="btn-primary">Submit Questionnaire</button>
                </div>
            </section>
        </form>
    </main>

    <script src="../assets/js/animations.js" defer></script>
    <?php include "floating-chat-widget.php"; ?>
</body>
</html>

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

$add_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user_submit'])) {
    $address_column = $conn->query("SHOW COLUMNS FROM users LIKE 'address'");
    if ($address_column && $address_column->num_rows === 0) {
        $conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS address VARCHAR(255) NULL");
    }

    $new_name = trim((string) ($_POST['name'] ?? ''));
    $new_email = trim((string) ($_POST['email'] ?? ''));
    $new_password = (string) ($_POST['password'] ?? '');
    $new_role_raw = strtolower(trim((string) ($_POST['user_type'] ?? 'student')));
    $roleMap = [
        'student' => 'Student',
        'teacher' => 'Teacher',
        'guidance_counselor' => 'Guidancecounsellor',
        'guidancecounsellor' => 'Guidancecounsellor',
        'manager' => 'Manager',
    ];
    $new_role = $roleMap[$new_role_raw] ?? 'Student';
    $new_age = (int) ($_POST['age'] ?? 18);
    $new_sex = trim((string) ($_POST['sex'] ?? 'Male'));
    $new_address = trim((string) ($_POST['address'] ?? 'Main Campus'));
    $new_contact = trim((string) ($_POST['contactno'] ?? ''));
    $new_dob = trim((string) ($_POST['dob'] ?? '2000-01-01'));

    if ($new_name !== '' && $new_email !== '' && $new_password !== '') {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $picData = '';
        if (isset($_FILES['profilepic']) && !empty($_FILES['profilepic']['tmp_name']) && is_uploaded_file($_FILES['profilepic']['tmp_name'])) {
            $picData = addslashes(file_get_contents($_FILES['profilepic']['tmp_name']));
        }
        $sName = mysqli_real_escape_string($conn, $new_name);
        $sEmail = mysqli_real_escape_string($conn, $new_email);
        $sSex = mysqli_real_escape_string($conn, $new_sex);
        $sAddress = mysqli_real_escape_string($conn, $new_address);
        $sContact = mysqli_real_escape_string($conn, $new_contact);
        $sDob = mysqli_real_escape_string($conn, $new_dob);

        $insertSql = "INSERT INTO users(name, email, password, age, sex, address, date_of_birth, contactno, user_type, user_status, profilepic)
                      VALUES('$sName', '$sEmail', '$hashed', '$new_age', '$sSex', '$sAddress', '$sDob', '$sContact', '$new_role', 'Approved', '$picData')";
        if (mysqli_query($conn, $insertSql)) {
            header("Location: users.php?added=1");
            exit();
        } else {
            $add_error = "Could not create user. Please check the details and try again.";
        }
    } else {
        $add_error = "Name, email, and password are required.";
    }
}

$user_id2 = $_SESSION['user_id'];

$profile = "SELECT name, email, profilepic FROM users WHERE user_id='$user_id2'";
$profile2 = mysqli_query($conn, $profile);
$user_data = ($profile2 && mysqli_num_rows($profile2) > 0) ? mysqli_fetch_assoc($profile2) : [];

$manager_name = !empty($user_data['name']) ? $user_data['name'] : (!empty($_SESSION['name']) ? $_SESSION['name'] : 'Manager');

$has_profilepic = false;
$profilepic_src = "";
if (!empty($user_data['profilepic'])) {
    $finfo = finfo_open();
    $mime = @finfo_buffer($finfo, $user_data['profilepic'], FILEINFO_MIME_TYPE);
    if ($mime && strpos($mime, 'image/') === 0) {
        $has_profilepic = true;
        $profilepic_src = 'data: ' . $mime . ';base64,' . base64_encode($user_data['profilepic']);
    }
}

$pending_q = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM users WHERE user_status = 'Pending' OR user_type = 'PENDING'");
$pending_count = $pending_q ? mysqli_fetch_assoc($pending_q)['cnt'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users - H.O.P.E.</title>
    <link rel="stylesheet" href="../assets/css/users.css">
</head>
<body>
    <?php
    $manager_name = $manager_name ?? (string)($_SESSION['name'] ?? 'User');
    $has_profilepic = $has_profilepic ?? false;
    $profilepic_src = $profilepic_src ?? '';
    $pending_count = $pending_count ?? 0;
    $user_id2 = $user_id2 ?? ($_SESSION['user_id'] ?? 0);
    $sidebar_role = (string)($_SESSION['user_type'] ?? 'User');
    ?>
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
                    <a href="<?= htmlspecialchars($portalHomePage, ENT_QUOTES) ?>" class="nav-item">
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
                    <a href="users.php" class="nav-item active">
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

    <main class="main-content">
        <header class="dashboard-header">
            <div class="header-titles">
                <span class="header-badge">MANAGEMENT</span>
                <h1 class="header-title">Users</h1>
                <p class="header-subtitle">Review, create, and manage all registered accounts and staff on the platform.</p>
            </div>
            <div class="header-actions">
                <?php if ($pending_count > 0): ?>
                <div class="status-indicator status-warning">
                    <span class="status-dot dot-amber"></span>
                    <span><?= $pending_count ?> Pending</span>
                </div>
                <?php else: ?>
                <div class="status-indicator">
                    <span class="status-dot"></span>
                    <span>All Active</span>
                </div>
                <?php endif; ?>
                <button type="button" id="open-add-user-modal" class="btn-primary">+ Add New User / Staff</button>
            </div>
        </header>

        <?php if (isset($_GET['added'])): ?>
            <div class="users-notice users-notice-success">New user / staff account created and approved.</div>
        <?php endif; ?>
        <?php if ($add_error !== ''): ?>
            <div class="users-notice users-notice-error"><?= htmlspecialchars($add_error) ?></div>
        <?php endif; ?>

        <section class="page-section">
            <div class="card">
                <div class="card-header">
                    <div>
                        <span class="card-tag">ALL ACCOUNTS</span>
                        <h2 class="card-title">Registered Users</h2>
                    </div>
                </div>
                <div class="user-filter-panel" role="search" aria-label="Filter users on this page">
                    <input type="search" id="user-prefix-filter" placeholder="Start typing a user's name" aria-label="Filter names by starting letters">
                    <select id="user-role-filter" aria-label="Filter by role">
                        <option value="">All roles</option>
                        <option value="student">Student</option>
                        <option value="teacher">Teacher</option>
                        <option value="guidancecounsellor">Guidance Counsellor</option>
                        <option value="manager">Manager</option>
                    </select>
                </div>

                <div class="users-table-wrap">
                    <table class="users-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Role</th>
                                <th>Details</th>
                                <th>Status</th>
                                <th class="col-actions">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $limit = 12;
                        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
                        if ($page < 1) { $page = 1; }
                        $startingrecord = ($page - 1) * $limit;

                        if (isset($_POST['search1']) && $_POST['search1'] !== '') {
                            $search1 = mysqli_real_escape_string($conn, $_POST['search1']);
                            $sql = "SELECT * FROM users WHERE name LIKE '%$search1%' ORDER BY user_id DESC LIMIT $limit OFFSET $startingrecord";
                            $count_sql = "SELECT COUNT(*) AS total FROM users WHERE name LIKE '%$search1%'";
                        } else {
                            $search1 = '';
                            $sql = "SELECT * FROM users ORDER BY user_id DESC LIMIT $limit OFFSET $startingrecord";
                            $count_sql = "SELECT COUNT(*) AS total FROM users";
                        }

                        $users = mysqli_query($conn, $sql);
                        $finfo = finfo_open();
                        while ($row = mysqli_fetch_assoc($users)):
                            $has_pic = false;
                            $pic_src = '';
                            if (!empty($row['profilepic']) && $finfo) {
                                $mime = @finfo_buffer($finfo, $row['profilepic'], FILEINFO_MIME_TYPE);
                                if ($mime && strpos($mime, 'image/') === 0) {
                                    $has_pic = true;
                                    $pic_src = 'data:' . $mime . ';base64,' . base64_encode($row['profilepic']);
                                }
                            }
                            $roleNorm = strtolower(str_replace([' ', '-', '_'], '', (string) $row['user_type']));
                            $roleBadgeClass = 'role-badge-student';
                            $roleDisplay = $row['user_type'];
                            if ($roleNorm === 'teacher') {
                                $roleBadgeClass = 'role-badge-teacher';
                                $roleDisplay = 'Teacher';
                            } elseif ($roleNorm === 'guidancecounsellor' || $roleNorm === 'guidancecounselor') {
                                $roleBadgeClass = 'role-badge-counsellor';
                                $roleDisplay = 'Guidance Counselor';
                            } elseif ($roleNorm === 'manager' || $roleNorm === 'admin') {
                                $roleBadgeClass = 'role-badge-manager';
                                $roleDisplay = 'Manager';
                            } else {
                                $roleDisplay = 'Student';
                            }
                            $statusText = !empty($row['user_status']) ? $row['user_status'] : 'Approved';
                            $isApproved = strtolower($statusText) === 'approved';
                        ?>
                            <tr class="user-table-row" data-user-name="<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>" data-user-role="<?= htmlspecialchars($roleNorm, ENT_QUOTES) ?>">
                                <td>
                                    <div class="table-user-cell">
                                        <div class="table-user-avatar">
                                            <?php if ($has_pic): ?>
                                                <img src="<?= htmlspecialchars($pic_src, ENT_QUOTES) ?>" alt="<?= htmlspecialchars($row['name']) ?>">
                                            <?php else: ?>
                                                <span><?= strtoupper(substr((string) $row['name'], 0, 1)) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="table-user-meta">
                                            <strong><?= htmlspecialchars($row['name']) ?></strong>
                                            <span><?= htmlspecialchars((string) ($row['email'] ?? '')) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="role-badge <?= $roleBadgeClass ?>"><?= htmlspecialchars($roleDisplay) ?></span>
                                </td>
                                <td>
                                    <span class="table-detail-text">Age <?= htmlspecialchars((string) $row['age']) ?> &bull; <?= htmlspecialchars((string) $row['sex']) ?></span>
                                </td>
                                <td>
                                    <span class="<?= $isApproved ? 'status-approved' : 'status-pending' ?>"><?= htmlspecialchars($statusText) ?></span>
                                </td>
                                <td class="col-actions">
                                    <div class="table-actions">
                                        <a href="user-update.php?user_id=<?= (int) $row['user_id'] ?>" class="btn-manage btn-sm">Edit</a>
                                        <?php if ((int) $row['user_id'] !== (int) $user_id2): ?>
                                        <a href="user-delete.php?user_id=<?= (int) $row['user_id'] ?>&amp;return_to=users.php" class="btn-delete btn-sm" onclick="return confirm('Delete this user?')">Delete</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile;
                        if ($finfo) { finfo_close($finfo); }
                        ?>
                        </tbody>
                    </table>
                </div>

                <?php
                $count_result = mysqli_query($conn, $count_sql);
                $count_row = mysqli_fetch_assoc($count_result);
                $total = $count_row['total'];
                $total_pages = ceil($total / $limit);
                if ($total_pages > 1):
                ?>
                <div class="portal-pagination">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?= $i ?><?= $search1 ? '&search1=' . urlencode($search1) : '' ?>" class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <!-- Add New User / Staff Modal -->
    <div id="add-user-modal" class="users-modal" hidden>
        <div class="users-modal-backdrop" id="add-user-backdrop"></div>
        <div class="users-modal-card" role="dialog" aria-modal="true" aria-labelledby="add-user-modal-title">
            <div class="users-modal-header">
                <div>
                    <span class="card-tag">STAFF &amp; USER CREATION</span>
                    <h2 id="add-user-modal-title">Add New User / Staff</h2>
                </div>
                <button type="button" id="close-add-user-modal" class="users-modal-close" aria-label="Close modal">&times;</button>
            </div>
            <form method="POST" action="users.php" enctype="multipart/form-data" class="users-modal-form">
                <div class="modal-form-grid">
                    <div class="modal-field">
                        <label for="add-name">Full Name</label>
                        <input id="add-name" type="text" name="name" placeholder="Enter full name" required>
                    </div>
                    <div class="modal-field">
                        <label for="add-email">Email</label>
                        <input id="add-email" type="email" name="email" placeholder="Enter email" required>
                    </div>
                    <div class="modal-field">
                        <label for="add-role">Role</label>
                        <select id="add-role" name="user_type" required>
                            <option value="teacher">Teacher</option>
                            <option value="guidance_counselor">Guidance Counselor</option>
                            <option value="student">Student</option>
                            <option value="manager">Manager</option>
                        </select>
                    </div>
                    <div class="modal-field">
                        <label for="add-password">Password</label>
                        <input id="add-password" type="password" name="password" placeholder="Create password" required>
                    </div>
                    <div class="modal-field">
                        <label for="add-age">Age</label>
                        <input id="add-age" type="number" name="age" min="10" max="120" value="25" required>
                    </div>
                    <div class="modal-field">
                        <label for="add-sex">Sex</label>
                        <select id="add-sex" name="sex" required>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                    <div class="modal-field">
                        <label for="add-address">Address / Office</label>
                        <input id="add-address" type="text" name="address" value="Main Campus" required>
                    </div>
                    <div class="modal-field">
                        <label for="add-contact">Contact No.</label>
                        <input id="add-contact" type="text" name="contactno" placeholder="Contact number" required>
                    </div>
                    <div class="modal-field">
                        <label for="add-dob">Date of Birth</label>
                        <input id="add-dob" type="date" name="dob" value="2000-01-01" required>
                    </div>
                    <div class="modal-field">
                        <label for="add-pic">Profile Photo (Optional)</label>
                        <input id="add-pic" type="file" name="profilepic" accept="image/*">
                    </div>
                </div>
                <div class="users-modal-actions">
                    <button type="button" id="cancel-add-user-modal" class="btn-secondary">Cancel</button>
                    <button type="submit" name="add_user_submit" class="btn-primary">Create Approved Account</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    (() => {
        const modal = document.getElementById("add-user-modal");
        const openBtn = document.getElementById("open-add-user-modal");
        const closeBtn = document.getElementById("close-add-user-modal");
        const cancelBtn = document.getElementById("cancel-add-user-modal");
        const backdrop = document.getElementById("add-user-backdrop");
        if (!modal || !openBtn) return;
        const close = () => { modal.hidden = true; };
        openBtn.addEventListener("click", () => { modal.hidden = false; });
        if (closeBtn) closeBtn.addEventListener("click", close);
        if (cancelBtn) cancelBtn.addEventListener("click", close);
        if (backdrop) backdrop.addEventListener("click", close);
    })();
    </script>
    <script src="../assets/js/animations.js" defer></script>
    <script src="../assets/js/users-filter.js" defer></script>
    <?php include "floating-chat-widget.php"; ?>
</body>
</html>

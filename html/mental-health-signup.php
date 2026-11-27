<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    include "mental-health-db.php";
    $address_column = $conn->query("SHOW COLUMNS FROM users LIKE 'address'");
    if ($address_column && $address_column->num_rows === 0) {
        $conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS address VARCHAR(255) NULL");
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $age = (int) ($_POST['age'] ?? 0);
    $sex = trim((string) ($_POST['sex'] ?? 'Male'));
    $address = trim((string) ($_POST['address'] ?? ''));
    $dob = trim((string) ($_POST['dob'] ?? ''));
    $contactno = trim((string) ($_POST['contactno'] ?? ''));

    // Automated role recognition from email domain or ID prefix
    $emailLower = strtolower($email);
    $idUpper = strtoupper($address);
    $emailUpper = strtoupper($email);

    if (
        strpos($emailLower, '@counselor.') !== false ||
        strpos($emailLower, '@counsellor.') !== false ||
        strpos($emailLower, '@guidance.') !== false ||
        strpos($idUpper, 'GC-') === 0 ||
        strpos($emailUpper, 'GC-') === 0
    ) {
        $usertype = 'Guidancecounsellor';
    } elseif (
        strpos($emailLower, '@teacher.') !== false ||
        strpos($emailLower, '@faculty.') !== false ||
        strpos($idUpper, 'TCH-') === 0 ||
        strpos($emailUpper, 'TCH-') === 0 ||
        strpos($idUpper, 'FAC-') === 0 ||
        strpos($emailUpper, 'FAC-') === 0
    ) {
        $usertype = 'Teacher';
    } elseif (
        strpos($emailLower, '@manager.') !== false ||
        strpos($idUpper, 'MGR-') === 0 ||
        strpos($emailUpper, 'MGR-') === 0
    ) {
        $usertype = 'Manager';
    } else {
        $usertype = 'Student';
    }

    $user_status = "Approved";
    $hashedpassword = password_hash($password, PASSWORD_DEFAULT);

    $profilepic = '';
    if (isset($_FILES['profilepic']) && !empty($_FILES['profilepic']['tmp_name']) && is_uploaded_file($_FILES['profilepic']['tmp_name'])) {
        $profilepic = addslashes(file_get_contents($_FILES['profilepic']['tmp_name']));
    }

    $safeName = mysqli_real_escape_string($conn, $name);
    $safeEmail = mysqli_real_escape_string($conn, $email);
    $safeSex = mysqli_real_escape_string($conn, $sex);
    $safeAddress = mysqli_real_escape_string($conn, $address);
    $safeDob = mysqli_real_escape_string($conn, $dob);
    $safeContact = mysqli_real_escape_string($conn, $contactno);

    $usersql = "INSERT INTO users(name, email, password, age, sex, address, date_of_birth, contactno, user_type, user_status, profilepic)
    VALUES('$safeName', '$safeEmail', '$hashedpassword', '$age', '$safeSex', '$safeAddress', '$safeDob', '$safeContact', '$usertype', '$user_status', '$profilepic');";
    mysqli_query($conn, $usersql);
    include_once "activity-logger.php";
    log_user_activity($conn, mysqli_insert_id($conn), $name, $usertype, 'Registered new account (auto-approved)');
    header("Location: mental-health-login.php?registered=1");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - H.O.P.E.</title>
    <link rel="stylesheet" href="../assets/css/mental-health-signup.css">
</head>

<body class="auth-page auth-register-page">
    <nav class="navbar">
        <div class="nav-container">
            <a class="portal-brand-link" href="../index.php"><img src="../images/hope-logo.png" alt="H.O.P.E." class="logo"></a>
            <div class="nav-container2">
                <ul>
                    <li><a href="../index.php#home">Home</a></li>
                    <li><a href="mental-health-login.php">Login</a></li>
                    <li><a href="mental-health-signup.php" aria-current="page">Sign Up</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="registercontainer1">
        <div class="auth-layout auth-register-layout">
            <aside class="auth-side-panel">
                <span class="auth-panel-eyebrow">H.O.P.E. &bull; GET STARTED</span>
                <h2>Holistic Online Psychological &amp; Emotional Support</h2>
                <p>Care that meets you with understanding and respect. Your account is activated immediately upon signup.</p>
                <ul class="auth-benefits">
                    <li><svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12 3 4.5 6v5.5c0 4.8 3.2 7.8 7.5 9.5 4.3-1.7 7.5-4.7 7.5-9.5V6L12 3Z" />
                            <path d="m9 12 2 2 4-4" />
                        </svg><span>Instant account activation</span></li>
                    <li><svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="16" rx="2" />
                            <path d="M16 3v4M8 3v4M3 10h18M8 14h3" />
                        </svg><span>Easy appointment scheduling</span></li>
                    <li><svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12 21s-8-4.5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 6.5-8 11-8 11Z" />
                            <path d="M8 12h2l1-2 2 4 1-2h2" />
                        </svg><span>Confidential guidance chat</span></li>
                </ul>
                <p class="auth-panel-switch">Already have an account? <a href="mental-health-login.php">Log in</a></p>
            </aside>

            <div class="registercontainer2">
                <div class="registercontainer3">
                    <div class="register-card-header">
                        <h1>Create Account</h1>
                        <p>Fill in your details to join H.O.P.E.</p>
                    </div>
                    <form method="POST" action="mental-health-signup.php" enctype="multipart/form-data" class="register-form-grid">
                        <div class="form-field">
                            <label for="register-name">Full Name</label>
                            <input id="register-name" type="text" name="name" placeholder="Enter Name" required>
                        </div>
                        <div class="form-field">
                            <label for="register-email">Email</label>
                            <input id="register-email" type="email" name="email" placeholder="Enter Email" required>
                        </div>
                        <div class="form-field">
                            <label for="register-address">ID / Address</label>
                            <input id="register-address" type="text" name="address" placeholder="Address or ID (e.g. GC-, FAC-)" required>
                        </div>
                        <div class="form-field">
                            <label for="register-password">Password</label>
                            <input id="register-password" type="password" name="password" placeholder="Create Password" required>
                        </div>
                        <div class="form-field">
                            <label for="register-age">Age</label>
                            <input id="register-age" type="number" name="age" min="10" max="120" placeholder="Enter Age" required>
                        </div>
                        <div class="form-field">
                            <label for="register-sex">Sex</label>
                            <select id="register-sex" name="sex" class="sex" required>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                        </div>
                        <div class="form-field">
                            <label for="register-contact">Contact No.</label>
                            <input id="register-contact" type="text" name="contactno" placeholder="Enter Contact No." required>
                        </div>
                        <div class="form-field">
                            <label for="register-dob">Date of Birth</label>
                            <input id="register-dob" type="date" name="dob" required>
                        </div>
                        <div class="form-field form-field-full">
                            <label for="register-profile">Profile Photo (Optional)</label>
                            <input id="register-profile" type="file" name="profilepic" class="profilepic" accept="image/*">
                        </div>
                        <div class="form-field form-field-full register-actions">
                            <button type="submit" name="registerbutton" class="registerbutton">Register</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
    <script src="../assets/js/animations.js" defer></script>
</body>

</html>
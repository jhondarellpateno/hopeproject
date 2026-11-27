<?php
session_start();
include "mental-health-db.php";
$error = "";
$registered = isset($_GET['registered']);

if (isset($_POST['loginbutton'])) {
    $email = mysqli_real_escape_string($conn, trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    $sql = "SELECT * FROM users WHERE email = '$email' LIMIT 1";
    $result = mysqli_query($conn, $sql);
    $row = ($result && mysqli_num_rows($result) === 1) ? mysqli_fetch_assoc($result) : null;

    if ($row && password_verify($password, $row['password'])) {
        include_once "activity-logger.php";
        log_user_activity($conn, $row['user_id'], $row['name'], $row['user_type'], 'Logged into H.O.P.E. portal');
        $_SESSION["user_id"] = $row['user_id'];
        $_SESSION["email"] = $row['email'];
        $_SESSION["user_type"] = $row['user_type'];
        $_SESSION["name"] = $row['name'];
        $_SESSION["user_status"] = $row['user_status'];

        $roleKey = strtolower(str_replace([' ', '-', '_'], '', (string) $row['user_type']));
        $dashboardMap = [
            'manager' => 'manager-homepage.php',
            'admin' => 'manager-homepage.php',
            'student' => 'student-homepage.php',
            'member' => 'student-homepage.php',
            'teacher' => 'teacher-homepage.php',
            'guidancecounsellor' => 'guidance-counsellor-homepage.php',
            'guidancecounselor' => 'guidance-counsellor-homepage.php',
        ];
        $target = $dashboardMap[$roleKey] ?? 'student-homepage.php';
        header("Location: " . $target);
        exit();
    } else {
        $error = "Invalid email or password.";
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - H.O.P.E.</title>
    <link rel="stylesheet" href="../assets/css/mental-health-login.css">
</head>
<body class="auth-page">
    <nav class="navbar">
        <div class="nav-container">
            <a class="portal-brand-link" href="../index.php"><img src="../images/hope-logo.png" alt="H.O.P.E." class="logo"></a>
            <div class="nav-container2"><ul>
                <li><a href="../index.php#home">Home</a></li>
                <li><a href="mental-health-login.php" aria-current="page">Login</a></li>
                <li><a href="mental-health-signup.php">Sign Up</a></li>
            </ul></div>
        </div>
    </nav>
    <div class="auth-layout">
      <aside class="auth-side-panel">
        <span class="auth-panel-eyebrow">H.O.P.E. &bull; YOUR WELLBEING MATTERS</span>
        <h2>Holistic Online Psychological &amp; Emotional Support</h2>
        <p>A welcoming place to find guidance, practical support, and a path forward at your pace.</p>
        <ul class="auth-benefits">
          <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 4.5 6v5.5c0 4.8 3.2 7.8 7.5 9.5 4.3-1.7 7.5-4.7 7.5-9.5V6L12 3Z"/><path d="m9 12 2 2 4-4"/></svg><span>Confidential one-on-one guidance chat</span></li>
          <li><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 14h3"/></svg><span>Easy appointment scheduling</span></li>
          <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-8-4.5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 6.5-8 11-8 11Z"/><path d="M8 12h2l1-2 2 4 1-2h2"/></svg><span>Personalized wellbeing support</span></li>
        </ul>
        <p class="auth-panel-switch">New to H.O.P.E.? <a href="mental-health-signup.php">Create an account</a></p>
      </aside>
      <main class="auth-card auth-form-card">
        <h1>Welcome back</h1>
        <p>Log in to continue to your H.O.P.E. account.</p>
        <?php if ($registered): ?>
            <p class="status-approved" style="margin-bottom: 12px; width: 100%; justify-content: flex-start; padding: 0.55rem 0.85rem; border-radius: 8px;">Account created! You can log in right away.</p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <p class="status-pending" style="margin-bottom: 12px; width: 100%; justify-content: flex-start; padding: 0.55rem 0.85rem; border-radius: 8px; background: #fff5f5; color: #b42318; border-color: rgba(180, 35, 24, 0.25);"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <form method="POST" action="mental-health-login.php">
            <label for="login-email">Email</label>
            <div class="field-with-icon">
                <span class="field-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="m3 7 9 6 9-6"></path></svg></span>
                <input type="email" id="login-email" name="email" placeholder="Enter your email" autocomplete="username" required>
            </div>
            <label for="login-password">Password</label>
            <div class="field-with-icon">
                <span class="field-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path></svg></span>
                <input type="password" id="login-password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
            </div>
            <button type="submit" name="loginbutton">Log In</button>
        </form>
      </main>
    </div>
    <script src="../assets/js/animations.js" defer></script>
</body>
</html>

<?php
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) redirect_by_role();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = prepared_query($conn, "SELECT * FROM users WHERE email = ? AND status = 'active' LIMIT 1", "s", [$email]);
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        prepared_query($conn, "UPDATE users SET last_login = NOW() WHERE id = ?", "i", [$user['id']]);
        log_activity($conn, "Logged in");
        redirect_by_role();
    } else {
        $error = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Smart Student System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-body">
<div class="school-bg-layer"></div>
<div class="floating-school-icons" aria-hidden="true">
    <span style="--i:1"><i class="fa-solid fa-graduation-cap"></i></span>
    <span style="--i:2"><i class="fa-solid fa-book-open"></i></span>
    <span style="--i:3"><i class="fa-solid fa-chart-line"></i></span>
    <span style="--i:4"><i class="fa-solid fa-calendar-check"></i></span>
    <span style="--i:5"><i class="fa-solid fa-school"></i></span>
</div>
<div class="login-page animated-auth-page">
    <div class="login-card animated-login-card">
        <div class="login-hero school-hero-panel">
            <div class="login-logo uep-login-logo"><img src="<?= APP_URL ?>/assets/img/uep-seal.png" alt="UEP Seal"></div>
            
            <h1 class="fw-bold mb-3">UEP Student Management System</h1>
            <p class="fs-5">Manage attendance, grades, activities, announcements, reports, and student records in one soft modern dashboard.</p>
            <div class="hero-mini-grid mt-4">
                <div><i class="fa-solid fa-user-shield"></i><strong>Admin</strong><small>Full control</small></div>
                <div><i class="fa-solid fa-chalkboard-user"></i><strong>Teacher</strong><small>Grades & attendance</small></div>
                <div><i class="fa-solid fa-user-graduate"></i><strong>Student</strong><small>Portal access</small></div>
            </div>
        </div>
        <div class="login-form animated-form-panel">
            <div class="text-center mb-4 d-lg-none">
                <div class="login-logo uep-login-logo mx-auto"><img src="<?= APP_URL ?>/assets/img/uep-seal.png" alt="UEP Seal"></div>
            </div>
            <h2 class="fw-bold">Welcome back</h2>
            <p class="text-muted">Login using your email and password.</p>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <?php if (isset($_GET['registered'])): ?><div class="alert alert-success">Account created. You can login now.</div><?php endif; ?>
            <?php if (isset($_GET['social_error'])): ?><div class="alert alert-warning">Social login account not found. Please use the default accounts or create the account first.</div><?php endif; ?>
            <form method="POST" class="modern-auth-form">
                <div class="floating-field">
                    <i class="fa-solid fa-envelope"></i>
                    <input type="email" name="email" class="form-control" required placeholder=" ">
                    <label>Email address</label>
                </div>
                <div class="floating-field">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="password" class="form-control" required placeholder=" ">
                    <label>Password</label>
                </div>
                <button class="btn btn-primary w-100 py-3 shine-btn" type="submit"><i class="fa-solid fa-right-to-bracket me-2"></i>Login to Dashboard</button>
            </form>
            <div class="row g-2 mt-3 social-login-ui">
                <div class="col"><a class="btn btn-outline-secondary w-100 social-btn-google" href="<?= APP_URL ?>/social_login.php?provider=google"><i class="fa-brands fa-google me-2"></i>Continue with Google</a></div>
                <div class="col"><a class="btn btn-outline-secondary w-100 social-btn-facebook" href="<?= APP_URL ?>/social_login.php?provider=facebook"><i class="fa-brands fa-facebook me-2"></i>Continue with Facebook</a></div>
            </div>
            <p class="mt-4 mb-2">No account? <a href="<?= APP_URL ?>/register.php">Create account</a></p>
            <a class="btn btn-outline-primary w-100" href="<?= APP_URL ?>/parent_portal.php"><i class="fa-solid fa-user-shield me-2"></i>Parent Portal</a>
            <div class="default-login-box mt-4">
                <strong>Default Accounts</strong>
                <small>Admin: admin@gmail.com / admin123</small>
                <small>Teacher: teacher@gmail.com / teacher123</small>
                <small>Student: student@gmail.com / student123</small>
            </div>
        </div>
    </div>
</div>
<script src="<?= APP_URL ?>/assets/js/script.js"></script>
</body>
</html>

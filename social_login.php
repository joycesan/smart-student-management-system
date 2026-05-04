<?php
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) redirect_by_role();

$provider = strtolower(trim($_GET['provider'] ?? 'google'));
$allowedProviders = ['google', 'facebook'];
if (!in_array($provider, $allowedProviders, true)) {
    $provider = 'google';
}

$providerName = $provider === 'facebook' ? 'Facebook' : 'Google';
$providerIcon = $provider === 'facebook' ? 'fa-facebook' : 'fa-google';
$providerClass = $provider === 'facebook' ? 'provider-facebook' : 'provider-google';

$demoAccounts = [
    'admin' => [
        'label' => 'Admin Account',
        'email' => 'admin@gmail.com',
        'icon' => 'fa-user-shield',
        'desc' => 'Full system control',
    ],
    'teacher' => [
        'label' => 'Teacher Account',
        'email' => 'teacher@gmail.com',
        'icon' => 'fa-chalkboard-user',
        'desc' => 'Manage grades, activities, and attendance',
    ],
    'student' => [
        'label' => 'Student Account',
        'email' => 'student@gmail.com',
        'icon' => 'fa-user-graduate',
        'desc' => 'View grades, attendance, ID card, and activities',
    ],
];

$role = strtolower(trim($_GET['role'] ?? ''));
if ($role && isset($demoAccounts[$role])) {
    $email = $demoAccounts[$role]['email'];
    $stmt = prepared_query($conn, "SELECT * FROM users WHERE email = ? AND role = ? AND status = 'active' LIMIT 1", "ss", [$email, $role]);
    $user = $stmt->get_result()->fetch_assoc();

    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        prepared_query($conn, "UPDATE users SET last_login = NOW() WHERE id = ?", "i", [$user['id']]);
        log_activity($conn, "Logged in using " . $providerName . " demo");
        redirect_by_role();
    }

    header('Location: ' . APP_URL . '/login.php?social_error=1');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($providerName) ?> Login | Smart Student System</title>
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

<div class="login-page animated-auth-page social-choice-page">
    <div class="social-choice-card">
        <a class="back-login-link" href="<?= APP_URL ?>/login.php"><i class="fa-solid fa-arrow-left me-2"></i>Back to login</a>
        <div class="text-center mb-4">
            <div class="social-provider-badge <?= e($providerClass) ?> mx-auto">
                <i class="fa-brands <?= e($providerIcon) ?>"></i>
            </div>
            <h2 class="fw-bold mt-3 mb-1">Continue with <?= e($providerName) ?></h2>
            <p class="text-muted mb-0">Choose which SmartSMS demo account you want to open.</p>
            <small class="text-muted">This is a working localhost demo login for XAMPP.</small>
        </div>

        <div class="social-account-grid">
            <?php foreach ($demoAccounts as $accountRole => $account): ?>
                <a class="social-account-card" href="<?= APP_URL ?>/social_login.php?provider=<?= urlencode($provider) ?>&role=<?= urlencode($accountRole) ?>">
                    <div class="account-icon"><i class="fa-solid <?= e($account['icon']) ?>"></i></div>
                    <div>
                        <strong><?= e($account['label']) ?></strong>
                        <span><?= e($account['email']) ?></span>
                        <small><?= e($account['desc']) ?></small>
                    </div>
                    <i class="fa-solid fa-chevron-right ms-auto"></i>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="alert alert-info mt-4 mb-0 social-local-note">
            <i class="fa-solid fa-circle-info me-2"></i>
            Real Google/Facebook OAuth needs API Client ID and Secret. This version works on localhost for your school project/demo.
        </div>
    </div>
</div>
<script src="<?= APP_URL ?>/assets/js/script.js"></script>
</body>
</html>

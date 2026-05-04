<?php
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) redirect_by_role();
$error = '';
$courses = $conn->query("SELECT * FROM courses ORDER BY course_code");
$sections = $conn->query("SELECT * FROM sections ORDER BY year_level, section_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'] ?? 'student';
    $allowed = ['admin', 'teacher', 'student'];
    if (!in_array($role, $allowed)) $role = 'student';

    $first = trim($_POST['first_name'] ?? '');
    $middle = trim($_POST['middle_name'] ?? '');
    $last = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $password = $_POST['password'] ?? '';
    $full_name = trim($first . ' ' . $last);

    $exists = prepared_query($conn, "SELECT id FROM users WHERE email = ? LIMIT 1", "s", [$email])->get_result()->fetch_assoc();
    if ($exists) {
        $error = "Email is already registered.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        prepared_query($conn, "INSERT INTO users (full_name, email, password, role, photo) VALUES (?, ?, ?, ?, 'assets/uploads/default.png')", "ssss", [$full_name, $email, $hash, $role]);
        $user_id = $conn->insert_id;

        if ($role === 'student') {
            $student_id = 'STU-' . date('Y') . '-' . str_pad((string)$user_id, 4, '0', STR_PAD_LEFT);
            $course_id = (int)($_POST['course_id'] ?? 1);
            $section_id = (int)($_POST['section_id'] ?? 1);
            $year_level = $_POST['year_level'] ?? '1st Year';
            prepared_query($conn, "INSERT INTO students (user_id, student_id, first_name, middle_name, last_name, email, contact, address, birthday, gender, course_id, year_level, section_id, profile_photo) VALUES (?, ?, ?, ?, ?, ?, ?, '', NULL, 'Other', ?, ?, ?, 'assets/uploads/default.png')", "issssssisi", [$user_id, $student_id, $first, $middle, $last, $email, $contact, $course_id, $year_level, $section_id]);
        }

        if ($role === 'teacher') {
            $employee_id = 'TCH-' . date('Y') . '-' . str_pad((string)$user_id, 3, '0', STR_PAD_LEFT);
            prepared_query($conn, "INSERT INTO teachers (user_id, employee_id, first_name, middle_name, last_name, email, contact, address, department, profile_photo) VALUES (?, ?, ?, ?, ?, ?, ?, '', 'General Education', 'assets/uploads/default.png')", "issssss", [$user_id, $employee_id, $first, $middle, $last, $email, $contact]);
        }

        header('Location: ' . APP_URL . '/login.php?registered=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Smart Student System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-body">
<div class="school-bg-layer"></div>
<div class="floating-school-icons" aria-hidden="true">
    <span style="--i:1"><i class="fa-solid fa-graduation-cap"></i></span>
    <span style="--i:2"><i class="fa-solid fa-book-open"></i></span>
    <span style="--i:3"><i class="fa-solid fa-pen-nib"></i></span>
    <span style="--i:4"><i class="fa-solid fa-calendar-check"></i></span>
    <span style="--i:5"><i class="fa-solid fa-school"></i></span>
</div>
<div class="login-page animated-auth-page">
    <div class="login-card register-card animated-login-card">
        <div class="login-hero school-hero-panel">
            <div class="login-logo"><i class="fa-solid fa-user-plus"></i></div>
            <span class="school-chip"><i class="fa-solid fa-shield-halved me-2"></i>Secure Signup</span>
            <h1 class="fw-bold mb-3">Create your SmartSMS account</h1>
            <p class="fs-5">Signup with secure password hashing and role-based access for Admin, Teacher, and Student users.</p>
            <div class="hero-mini-grid mt-4">
                <div><i class="fa-solid fa-key"></i><strong>Secure</strong><small>password_hash()</small></div>
                <div><i class="fa-solid fa-users-gear"></i><strong>Role-based</strong><small>Auto portal</small></div>
                <div><i class="fa-solid fa-chart-simple"></i><strong>Smart</strong><small>Ready dashboard</small></div>
            </div>
        </div>
        <div class="login-form animated-form-panel">
            <h2 class="fw-bold">Register</h2>
            <p class="text-muted">Fill in the details below to create an account.</p>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <form method="POST" class="modern-auth-form">
                <div class="row g-2">
                    <div class="col-md-4"><input class="form-control mb-2" name="first_name" placeholder="First name" required></div>
                    <div class="col-md-4"><input class="form-control mb-2" name="middle_name" placeholder="Middle name"></div>
                    <div class="col-md-4"><input class="form-control mb-2" name="last_name" placeholder="Last name" required></div>
                </div>
                <div class="floating-field simple-field"><i class="fa-solid fa-envelope"></i><input type="email" name="email" class="form-control" placeholder="Email" required></div>
                <div class="floating-field simple-field"><i class="fa-solid fa-phone"></i><input name="contact" class="form-control" placeholder="Contact number"></div>
                <div class="floating-field simple-field"><i class="fa-solid fa-lock"></i><input type="password" name="password" class="form-control" placeholder="Password" required></div>
                <select name="role" id="roleSelect" class="form-select mb-2">
                    <option value="student">Student</option>
                    <option value="teacher">Teacher</option>
                    <option value="admin">Admin</option>
                </select>
                <div id="studentFields" class="student-extra-box">
                    <div class="row g-2">
                        <div class="col-md-4"><select class="form-select mb-2" name="course_id"><?php while($c=$courses->fetch_assoc()): ?><option value="<?= $c['id'] ?>"><?= e($c['course_code']) ?></option><?php endwhile; ?></select></div>
                        <div class="col-md-4"><select class="form-select mb-2" name="year_level"><option>1st Year</option><option>2nd Year</option><option>3rd Year</option><option>4th Year</option></select></div>
                        <div class="col-md-4"><select class="form-select mb-2" name="section_id"><?php while($s=$sections->fetch_assoc()): ?><option value="<?= $s['id'] ?>"><?= e($s['year_level'].' - '.$s['section_name']) ?></option><?php endwhile; ?></select></div>
                    </div>
                </div>
                <button class="btn btn-primary w-100 py-3 shine-btn" type="submit"><i class="fa-solid fa-user-plus me-2"></i>Create Account</button>
            </form>
            <p class="mt-4 mb-0"><a href="<?= APP_URL ?>/login.php"><i class="fa-solid fa-arrow-left me-2"></i>Back to login</a></p>
        </div>
    </div>
</div>
<script>
document.getElementById('roleSelect').addEventListener('change', function(){
    document.getElementById('studentFields').style.display = this.value === 'student' ? 'block' : 'none';
});
</script>
<script src="<?= APP_URL ?>/assets/js/script.js"></script>
</body>
</html>

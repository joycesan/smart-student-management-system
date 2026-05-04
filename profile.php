<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
$page_title = 'Teacher Profile';
$active_page = 'profile';
$teacher = prepared_query($conn,"SELECT * FROM teachers WHERE user_id=? LIMIT 1","i",[$_SESSION['user_id']])->get_result()->fetch_assoc();
$userData = current_user($conn);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = $_POST['form_type'] ?? 'profile';

    if ($formType === 'profile') {
        $contact = trim($_POST['contact'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $dept = trim($_POST['department'] ?? '');
        $photo = upload_photo('profile_photo', $teacher['profile_photo'] ?? 'assets/uploads/default.png');
        prepared_query($conn,"UPDATE teachers SET contact=?,address=?,department=?,profile_photo=? WHERE user_id=?","ssssi",[$contact,$address,$dept,$photo,$_SESSION['user_id']]);
        prepared_query($conn,"UPDATE users SET photo=? WHERE id=?","si",[$photo,$_SESSION['user_id']]);
        log_activity($conn,'Updated teacher profile');
        set_flash('success','Profile updated');
        header('Location: '.APP_URL.'/teacher/profile.php'); exit;
    }

    if ($formType === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $fresh = current_user($conn);
        if (!password_verify($current, $fresh['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $error = 'New password and confirm password do not match.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            prepared_query($conn,"UPDATE users SET password=? WHERE id=?","si",[$hash,$_SESSION['user_id']]);
            log_activity($conn,'Changed teacher password');
            set_flash('success','Password changed successfully');
            header('Location: '.APP_URL.'/teacher/profile.php'); exit;
        }
    }
}

include __DIR__.'/../includes/header.php';
include __DIR__.'/../includes/sidebar.php';
include __DIR__.'/../includes/navbar.php';
?>
<div class="page-title"><h1>My Profile</h1><p>Update your teacher profile, photo, contact details, and password.</p></div>
<?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="glass-card content-card text-center h-100">
            <img class="photo-lg" src="<?= avatar_url($teacher['profile_photo'] ?? '') ?>" alt="Teacher photo">
            <h4 class="mt-3 mb-1"><?= e(($teacher['first_name']??'').' '.($teacher['last_name']??'')) ?></h4>
            <p class="text-muted mb-2"><?= e($teacher['employee_id'] ?? '') ?></p>
            <span class="badge-soft"><?= e($teacher['department'] ?? 'Teacher') ?></span>
            <hr>
            <p class="small text-muted mb-1"><strong>Email:</strong> <?= e($teacher['email'] ?? '') ?></p>
            <p class="small text-muted"><strong>Last Login:</strong> <?= e($userData['last_login'] ?? 'Not recorded') ?></p>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="glass-card content-card mb-4">
            <h5><i class="fa-solid fa-user-pen me-2"></i>Edit Teacher Profile</h5>
            <form method="POST" enctype="multipart/form-data" class="row g-3">
                <input type="hidden" name="form_type" value="profile">
                <div class="col-md-6"><label>Email</label><input class="form-control" value="<?= e($teacher['email']??'') ?>" disabled></div>
                <div class="col-md-6"><label>Contact</label><input name="contact" class="form-control" value="<?= e($teacher['contact']??'') ?>"></div>
                <div class="col-md-6"><label>Department</label><input name="department" class="form-control" value="<?= e($teacher['department']??'') ?>"></div>
                <div class="col-md-6"><label>Photo</label><input type="file" name="profile_photo" class="form-control" accept="image/*"></div>
                <div class="col-12"><label>Address</label><input name="address" class="form-control" value="<?= e($teacher['address']??'') ?>"></div>
                <div class="col-12"><button class="btn btn-primary"><i class="fa-solid fa-save me-2"></i>Save Profile</button></div>
            </form>
        </div>
        <div class="glass-card content-card">
            <h5><i class="fa-solid fa-lock me-2"></i>Change Password</h5>
            <form method="POST" class="row g-3">
                <input type="hidden" name="form_type" value="password">
                <div class="col-md-4"><label>Current Password</label><input type="password" name="current_password" class="form-control" required></div>
                <div class="col-md-4"><label>New Password</label><input type="password" name="new_password" class="form-control" required></div>
                <div class="col-md-4"><label>Confirm Password</label><input type="password" name="confirm_password" class="form-control" required></div>
                <div class="col-12"><button class="btn btn-primary"><i class="fa-solid fa-key me-2"></i>Update Password</button></div>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>

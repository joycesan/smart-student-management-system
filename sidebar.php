<?php
$role = $_SESSION['role'] ?? '';
$userData = $userData ?? current_user($conn);
function nav_active($key, $active_page) { return $key === $active_page ? 'active' : ''; }
?>
<aside class="sidebar" id="sidebar">
    <div class="brand-box uep-brand-box">
        <div class="brand-icon brand-icon-image"><img src="<?= APP_URL ?>/assets/img/uep-seal.png" alt="UEP Logo"></div>
        <div>
            <h4>UEP SmartSMS</h4>
            <span><?= ucfirst(e($role)) ?> Panel</span>
        </div>
    </div>

    <div class="profile-card-mini">
        <img src="<?= avatar_url($userData['photo'] ?? '') ?>" alt="Profile">
        <div>
            <strong><?= e($userData['full_name'] ?? 'User') ?></strong>
            <small><?= e($userData['email'] ?? '') ?></small>
        </div>
    </div>

    <nav class="side-menu">
        <?php if ($role === 'admin'): ?>
            <a class="<?= nav_active('dashboard', $active_page) ?>" href="<?= APP_URL ?>/dashboard.php"><i class="fa-solid fa-chart-line"></i><span>Dashboard</span></a>
            <a class="<?= nav_active('students', $active_page) ?>" href="<?= APP_URL ?>/admin/students.php"><i class="fa-solid fa-user-graduate"></i><span>Students</span></a>
            <a class="<?= nav_active('id_generator', $active_page) ?>" href="<?= APP_URL ?>/admin/id_generator.php"><i class="fa-solid fa-id-card"></i><span>ID Generator</span></a>
            <a class="<?= nav_active('ranking', $active_page) ?>" href="<?= APP_URL ?>/admin/ranking.php"><i class="fa-solid fa-ranking-star"></i><span>Ranking/Honors</span></a>
            <a class="<?= nav_active('teachers', $active_page) ?>" href="<?= APP_URL ?>/admin/teachers.php"><i class="fa-solid fa-chalkboard-user"></i><span>Teachers</span></a>
        	<a class="<?= nav_active('teacher_assignments', $active_page) ?>" href="<?= APP_URL ?>/admin/teacher_assignments.php">
    <i class="fa-solid fa-chalkboard-user"></i><span>Teacher Assignments</span>
</a>
            <a class="<?= nav_active('courses', $active_page) ?>" href="<?= APP_URL ?>/admin/courses.php"><i class="fa-solid fa-layer-group"></i><span>Courses/Subjects</span></a>
            <a class="<?= nav_active('attendance', $active_page) ?>" href="<?= APP_URL ?>/admin/attendance.php"><i class="fa-solid fa-calendar-check"></i><span>Attendance</span></a>
            <a class="<?= nav_active('grades', $active_page) ?>" href="<?= APP_URL ?>/admin/grades.php"><i class="fa-solid fa-star-half-stroke"></i><span>Grades</span></a>
            <a class="<?= nav_active('activities', $active_page) ?>" href="<?= APP_URL ?>/admin/activities.php"><i class="fa-solid fa-list-check"></i><span>Activities</span></a>
            <a class="<?= nav_active('announcements', $active_page) ?>" href="<?= APP_URL ?>/admin/announcements.php"><i class="fa-solid fa-bullhorn"></i><span>Announcements</span></a>
            <a class="<?= nav_active('notifications', $active_page) ?>" href="<?= APP_URL ?>/admin/notifications.php"><i class="fa-solid fa-bell"></i><span>Notifications</span></a>
            <a class="<?= nav_active('submissions', $active_page) ?>" href="<?= APP_URL ?>/admin/submissions.php"><i class="fa-solid fa-file-arrow-up"></i><span>Submissions</span></a>
            <a class="<?= nav_active('reports', $active_page) ?>" href="<?= APP_URL ?>/admin/reports.php"><i class="fa-solid fa-file-lines"></i><span>Reports</span></a>
            <a class="<?= nav_active('backup', $active_page) ?>" href="<?= APP_URL ?>/admin/backup_restore.php"><i class="fa-solid fa-database"></i><span>Backup/Restore</span></a>
            <a class="<?= nav_active('settings', $active_page) ?>" href="<?= APP_URL ?>/admin/system_settings.php"><i class="fa-solid fa-sliders"></i><span>System Settings</span></a>
            <a class="<?= nav_active('profile', $active_page) ?>" href="<?= APP_URL ?>/admin/profile.php"><i class="fa-solid fa-gear"></i><span>Profile Settings</span></a>
        <?php elseif ($role === 'teacher'): ?>
            <a class="<?= nav_active('dashboard', $active_page) ?>" href="<?= APP_URL ?>/teacher/dashboard.php"><i class="fa-solid fa-chart-line"></i><span>Dashboard</span></a>
            <a class="<?= nav_active('profile', $active_page) ?>" href="<?= APP_URL ?>/teacher/profile.php"><i class="fa-solid fa-user"></i><span>Profile</span></a>
            <a class="<?= nav_active('students', $active_page) ?>" href="<?= APP_URL ?>/teacher/students.php"><i class="fa-solid fa-user-graduate"></i><span>Students</span></a>
        <a class="<?= nav_active('my_classes', $active_page) ?>" href="<?= APP_URL ?>/teacher/my_classes.php">
    <i class="fa-solid fa-school"></i><span>My Classes</span>
</a>
            <a class="<?= nav_active('ranking', $active_page) ?>" href="<?= APP_URL ?>/teacher/ranking.php"><i class="fa-solid fa-ranking-star"></i><span>Ranking/Honors</span></a>
            <a class="<?= nav_active('attendance', $active_page) ?>" href="<?= APP_URL ?>/teacher/attendance.php"><i class="fa-solid fa-calendar-check"></i><span>Attendance</span></a>
            <a class="<?= nav_active('grades', $active_page) ?>" href="<?= APP_URL ?>/teacher/grades.php"><i class="fa-solid fa-star-half-stroke"></i><span>Grades</span></a>
            <a class="<?= nav_active('activities', $active_page) ?>" href="<?= APP_URL ?>/teacher/activities.php"><i class="fa-solid fa-list-check"></i><span>Activities</span></a>
            <a class="<?= nav_active('announcements', $active_page) ?>" href="<?= APP_URL ?>/teacher/announcements.php"><i class="fa-solid fa-bullhorn"></i><span>Announcements</span></a>
            <a class="<?= nav_active('notifications', $active_page) ?>" href="<?= APP_URL ?>/teacher/notifications.php"><i class="fa-solid fa-bell"></i><span>Notifications</span></a>
            <a class="<?= nav_active('submissions', $active_page) ?>" href="<?= APP_URL ?>/teacher/submissions.php"><i class="fa-solid fa-file-arrow-up"></i><span>Submissions</span></a>
            <a class="<?= nav_active('reports', $active_page) ?>" href="<?= APP_URL ?>/teacher/reports.php"><i class="fa-solid fa-file-lines"></i><span>Reports</span></a>
        <?php else: ?>
            <a class="<?= nav_active('dashboard', $active_page) ?>" href="<?= APP_URL ?>/student/dashboard.php"><i class="fa-solid fa-chart-line"></i><span>Dashboard</span></a>
            <a class="<?= nav_active('profile', $active_page) ?>" href="<?= APP_URL ?>/student/profile.php"><i class="fa-solid fa-user"></i><span>Profile</span></a>
            <a class="<?= nav_active('my_classes', $active_page) ?>" href="<?= APP_URL ?>/student/my_classes.php">
    <i class="fa-solid fa-school"></i><span>My Classes</span>
</a>
            <a class="<?= nav_active('id_card', $active_page) ?>" href="<?= APP_URL ?>/student/id_card.php"><i class="fa-solid fa-id-card"></i><span>My ID Card</span></a>
            <a class="<?= nav_active('grades', $active_page) ?>" href="<?= APP_URL ?>/student/grades.php"><i class="fa-solid fa-star-half-stroke"></i><span>My Grades</span></a>
            <a class="<?= nav_active('ranking', $active_page) ?>" href="<?= APP_URL ?>/student/ranking.php"><i class="fa-solid fa-ranking-star"></i><span>My Ranking</span></a>
            <a class="<?= nav_active('attendance', $active_page) ?>" href="<?= APP_URL ?>/student/attendance.php"><i class="fa-solid fa-calendar-check"></i><span>My Attendance</span></a>
            <a class="<?= nav_active('activities', $active_page) ?>" href="<?= APP_URL ?>/student/activities.php"><i class="fa-solid fa-list-check"></i><span>Activities</span></a>
            <a class="<?= nav_active('announcements', $active_page) ?>" href="<?= APP_URL ?>/student/announcements.php"><i class="fa-solid fa-bullhorn"></i><span>Announcements</span></a>
            <a class="<?= nav_active('notifications', $active_page) ?>" href="<?= APP_URL ?>/student/notifications.php"><i class="fa-solid fa-bell"></i><span>Notifications</span></a>
            <a class="<?= nav_active('reports', $active_page) ?>" href="<?= APP_URL ?>/student/reports.php"><i class="fa-solid fa-file-lines"></i><span>My Report</span></a>
        <?php endif; ?>
    </nav>

    <a class="logout-link" href="<?= APP_URL ?>/logout.php" data-confirm-logout><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
</aside>
<main class="main-content">

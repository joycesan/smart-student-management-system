<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
require_once __DIR__ . '/../includes/teacher_assignment_helpers.php';
ensure_teacher_assignments_table($conn);
$page_title='Teacher Dashboard'; $active_page='dashboard';
$teacherId=get_teacher_id($conn);
$stats=[
 'students'=>$teacherId ? teacher_assigned_students_count($conn, $teacherId) : 0,
 'classes'=>$teacherId ? teacher_assignment_count($conn, $teacherId) : 0,
 'activities'=>prepared_query($conn,"SELECT COUNT(*) c FROM activities WHERE teacher_id <=> ?","i",[$teacherId])->get_result()->fetch_assoc()['c'],
 'grades'=>prepared_query($conn,"SELECT COUNT(*) c FROM grades WHERE teacher_id <=> ?","i",[$teacherId])->get_result()->fetch_assoc()['c'],
 'attendance'=>prepared_query($conn,"SELECT COUNT(*) c FROM attendance WHERE attendance_date=CURDATE() AND teacher_id <=> ?","i",[$teacherId])->get_result()->fetch_assoc()['c'],
 'announcements'=>v4_ready($conn) ? prepared_query($conn,"SELECT COUNT(*) c FROM announcements WHERE posted_by=?","i",[(int)$_SESSION['user_id']])->get_result()->fetch_assoc()['c'] : 0,
 'unread'=>v4_ready($conn) ? get_unread_notification_count($conn, (int)$_SESSION['user_id']) : 0
];
$attLabels=[];$attData=[];$q=prepared_query($conn,"SELECT status, COUNT(*) total FROM attendance WHERE teacher_id <=> ? GROUP BY status","i",[$teacherId])->get_result(); while($r=$q->fetch_assoc()){ $attLabels[]=$r['status']; $attData[]=(int)$r['total']; }
$recent=prepared_query($conn,"SELECT a.*, sub.subject_code FROM activities a LEFT JOIN subjects sub ON sub.id=a.subject_id WHERE a.teacher_id <=> ? ORDER BY a.created_at DESC LIMIT 6","i",[$teacherId])->get_result();
include __DIR__.'/../includes/header.php'; include __DIR__.'/../includes/sidebar.php'; include __DIR__.'/../includes/navbar.php';
?>
<div class="page-title"><h1>Teacher Dashboard</h1><p>Manage your students, attendance, activities, and grades.</p></div>
<div class="stat-grid">
    <div class="stat-card"><i class="fa-solid fa-school"></i><span>My Classes</span><h3><?= $stats['classes'] ?></h3></div>
    <div class="stat-card"><i class="fa-solid fa-user-graduate"></i><span>My Students</span><h3><?= $stats['students'] ?></h3></div>
    <div class="stat-card"><i class="fa-solid fa-list-check"></i><span>My Activities</span><h3><?= $stats['activities'] ?></h3></div>
    <div class="stat-card"><i class="fa-solid fa-star"></i><span>My Grades</span><h3><?= $stats['grades'] ?></h3></div>
    <div class="stat-card"><i class="fa-solid fa-calendar-check"></i><span>Attendance Today</span><h3><?= $stats['attendance'] ?></h3></div>
    <div class="stat-card"><i class="fa-solid fa-bullhorn"></i><span>My Announcements</span><h3><?= $stats['announcements'] ?></h3></div>
    <div class="stat-card"><i class="fa-solid fa-bell"></i><span>Unread Notifications</span><h3><?= $stats['unread'] ?></h3></div>
</div>
<div class="row g-4">
    <div class="col-lg-5"><div class="glass-card content-card chart-card"><h5>Attendance Summary</h5><canvas id="teacherAtt"></canvas></div></div>
    <div class="col-lg-7"><div class="glass-card content-card"><h5>Recent Activities</h5><div class="table-responsive"><table class="table"><thead><tr><th>Title</th><th>Subject</th><th>Deadline</th><th>Status</th></tr></thead><tbody><?php while($a=$recent->fetch_assoc()): ?><tr><td><?= e($a['title']) ?></td><td><?= e($a['subject_code']) ?></td><td><?= e($a['deadline']) ?></td><td><span class="badge-soft"><?= e($a['status']) ?></span></td></tr><?php endwhile; ?></tbody></table></div></div></div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;
    new Chart(document.getElementById('teacherAtt'), {type:'doughnut', data:{labels:<?= json_encode($attLabels) ?>, datasets:[{data:<?= json_encode($attData) ?>}]}, options:{responsive:true, maintainAspectRatio:false}});
});
</script>
<?php include __DIR__.'/../includes/footer.php'; ?>

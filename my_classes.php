<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
require_once __DIR__ . '/../includes/teacher_assignment_helpers.php';
ensure_teacher_assignments_table($conn);
$page_title = 'My Assigned Classes';
$active_page = 'my_classes';
$teacherId = get_teacher_id($conn);
$assignments = $teacherId ? get_teacher_assignments($conn, $teacherId) : null;
$count = $teacherId ? teacher_assignment_count($conn, $teacherId) : 0;
$studentCount = $teacherId ? teacher_assigned_students_count($conn, $teacherId) : 0;

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/navbar.php';
?>
<div class="page-title">
    <h1>My Assigned Classes</h1>
    <p>These are the course, year, section, and subject assignments given by the admin.</p>
</div>

<div class="stat-grid mb-4">
    <div class="stat-card"><i class="fa-solid fa-layer-group"></i><span>Assigned Classes</span><h3><?= (int)$count ?></h3></div>
    <div class="stat-card"><i class="fa-solid fa-user-graduate"></i><span>My Students</span><h3><?= (int)$studentCount ?></h3></div>
</div>

<div class="glass-card content-card">
    <h5 class="mb-3"><i class="fa-solid fa-chalkboard-user me-2"></i>Class Load</h5>
    <?php if(!$teacherId): ?>
        <div class="alert alert-warning">Your teacher profile is not linked to your account yet. Please contact the admin.</div>
    <?php elseif($count === 0): ?>
        <div class="alert alert-info">No class assignment yet. Ask the admin to assign your course, year, section, and subject.</div>
    <?php else: ?>
        <div class="row g-3">
            <?php while($a=$assignments->fetch_assoc()): ?>
                <div class="col-md-6 col-xl-4">
                    <div class="glass-card content-card h-100">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <i class="fa-solid fa-school feature-icon"></i>
                            <div>
                                <h5 class="mb-0"><?= e($a['course_code'].' - '.$a['year_level']) ?></h5>
                                <small class="text-muted">Section <?= e($a['section_name']) ?></small>
                            </div>
                        </div>
                        <p class="mb-2"><strong>Subject:</strong> <?= $a['subject_code'] ? e($a['subject_code'].' - '.$a['subject_name']) : 'All / Advisory' ?></p>
                        <p class="mb-3"><strong>Students:</strong> <?= (int)($a['student_count'] ?? get_assignment_student_count($conn, $a['course_id'], $a['year_level'], $a['section_id'])) ?></p>
                        <a class="btn btn-primary w-100" href="<?= APP_URL ?>/teacher/students.php?assignment_id=<?= (int)$a['id'] ?>"><i class="fa-solid fa-users me-2"></i>View Students</a>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

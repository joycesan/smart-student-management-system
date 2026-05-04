<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
require_once __DIR__ . '/../includes/teacher_assignment_helpers.php';
ensure_teacher_assignments_table($conn);
$page_title = 'My Students';
$active_page = 'students';
$teacherId = get_teacher_id($conn);
$assignmentId = (int)($_GET['assignment_id'] ?? 0);
$assignmentsForSelect = $teacherId ? get_teacher_assignments($conn, $teacherId) : null;
$selectedAssignment = null;
$students = null;

if ($teacherId) {
    if ($assignmentId > 0) {
        $selectedAssignment = prepared_query($conn, "SELECT * FROM teacher_assignments WHERE id=? AND teacher_id=? LIMIT 1", "ii", [$assignmentId, $teacherId])->get_result()->fetch_assoc();
    }

    if ($selectedAssignment) {
        $students = prepared_query($conn, "SELECT s.*, c.course_code, sec.section_name
            FROM students s
            LEFT JOIN courses c ON c.id=s.course_id
            LEFT JOIN sections sec ON sec.id=s.section_id
            WHERE s.course_id=? AND s.year_level=? AND s.section_id=?
            ORDER BY s.last_name, s.first_name", "isi", [(int)$selectedAssignment['course_id'], $selectedAssignment['year_level'], (int)$selectedAssignment['section_id']])->get_result();
    } else {
        $students = prepared_query($conn, "SELECT DISTINCT s.*, c.course_code, sec.section_name
            FROM students s
            LEFT JOIN courses c ON c.id=s.course_id
            LEFT JOIN sections sec ON sec.id=s.section_id
            INNER JOIN teacher_assignments ta
                ON ta.course_id = s.course_id
                AND ta.year_level = s.year_level
                AND ta.section_id = s.section_id
            WHERE ta.teacher_id=?
            ORDER BY c.course_code, s.year_level, sec.section_name, s.last_name, s.first_name", "i", [$teacherId])->get_result();
    }
}

include __DIR__.'/../includes/header.php';
include __DIR__.'/../includes/sidebar.php';
include __DIR__.'/../includes/navbar.php';
?>
<div class="page-title">
    <h1>My Students</h1>
    <p>Only students from your admin-assigned course, year, and section are shown here.</p>
</div>

<div class="glass-card content-card" id="teacherStudents">
    <?php if(!$teacherId): ?>
        <div class="alert alert-warning">Your teacher profile is not linked to your account yet. Please contact the admin.</div>
    <?php else: ?>
        <form method="GET" class="row g-2 mb-3 no-print">
            <div class="col-md-9">
                <select name="assignment_id" class="form-select">
                    <option value="">All My Assigned Classes</option>
                    <?php if($assignmentsForSelect): while($a=$assignmentsForSelect->fetch_assoc()): ?>
                        <option value="<?= (int)$a['id'] ?>" <?= $assignmentId===(int)$a['id']?'selected':'' ?>>
                            <?= e($a['course_code'].' '.$a['year_level'].' - '.$a['section_name'].' | '.($a['subject_code'] ?: 'All / Advisory').' | '.(int)($a['student_count'] ?? get_assignment_student_count($conn, $a['course_id'], $a['year_level'], $a['section_id'])).' students') ?>
                        </option>
                    <?php endwhile; endif; ?>
                </select>
            </div>
            <div class="col-md-3"><button class="btn btn-primary w-100">Filter</button></div>
        </form>
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <h5 class="mb-0"><i class="fa-solid fa-users me-2"></i>Student List</h5>
            <button class="btn btn-outline-primary no-print" onclick="printArea('teacherStudents')"><i class="fa-solid fa-print me-2"></i>Print</button>
        </div>
        <?php if(!$students || $students->num_rows === 0): ?>
            <div class="alert alert-info">No students found for your assigned class yet.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Photo</th><th>ID</th><th>Name</th><th>Course</th><th>Year/Section</th><th>Email</th></tr></thead>
                    <tbody>
                    <?php while($s=$students->fetch_assoc()): ?>
                        <tr>
                            <td><img class="photo-sm" src="<?= avatar_url($s['profile_photo']) ?>"></td>
                            <td><?= e($s['student_id']) ?></td>
                            <td><?= e(trim($s['first_name'].' '.$s['middle_name'].' '.$s['last_name'])) ?></td>
                            <td><?= e($s['course_code']) ?></td>
                            <td><?= e($s['year_level'].' - '.$s['section_name']) ?></td>
                            <td><?= e($s['email']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../includes/section_capacity_helpers.php';
require_once __DIR__ . '/../includes/teacher_assignment_helpers.php';
ensure_section_capacity_and_subject_year($conn);
ensure_teacher_assignments_table($conn);
$page_title = 'Teacher Class Assignments';
$active_page = 'teacher_assignments';

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    prepared_query($conn, "DELETE FROM teacher_assignments WHERE id=?", "i", [$id]);
    log_activity($conn, "Deleted a teacher class assignment");
    set_flash('success', 'Teacher assignment deleted');
    header('Location: ' . APP_URL . '/admin/teacher_assignments.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teacher_id = (int)($_POST['teacher_id'] ?? 0);
    $course_id = (int)($_POST['course_id'] ?? 0);
    $year_level = trim($_POST['year_level'] ?? '');
    $section_id = (int)($_POST['section_id'] ?? 0);
    $subject_id = ($_POST['subject_id'] ?? '') !== '' ? (int)$_POST['subject_id'] : null;

    if ($teacher_id && $course_id && $year_level && $section_id) {
        // Safety check: subject must match selected course/year.
        if ($subject_id !== null) {
            $subCheck = prepared_query($conn, "SELECT id FROM subjects WHERE id=? AND course_id=? AND year_level=? LIMIT 1", "iis", [$subject_id, $course_id, $year_level])->get_result()->fetch_assoc();
            if (!$subCheck) {
                set_flash('error', 'Selected subject does not match the selected course and year level.');
                header('Location: ' . APP_URL . '/admin/teacher_assignments.php');
                exit;
            }
        }

        // Safety check: section must match selected course/year.
        $sectionCheck = prepared_query($conn, "SELECT id FROM sections WHERE id=? AND course_id=? AND year_level=? LIMIT 1", "iis", [$section_id, $course_id, $year_level])->get_result()->fetch_assoc();
        if (!$sectionCheck) {
            set_flash('error', 'Selected section does not match the selected course and year level.');
        } else {
            if ($subject_id === null) {
                $dup = prepared_query($conn, "SELECT id FROM teacher_assignments WHERE teacher_id=? AND course_id=? AND year_level=? AND section_id=? AND subject_id IS NULL LIMIT 1", "iisi", [$teacher_id, $course_id, $year_level, $section_id])->get_result()->fetch_assoc();
            } else {
                $dup = prepared_query($conn, "SELECT id FROM teacher_assignments WHERE teacher_id=? AND course_id=? AND year_level=? AND section_id=? AND subject_id=? LIMIT 1", "iisii", [$teacher_id, $course_id, $year_level, $section_id, $subject_id])->get_result()->fetch_assoc();
            }
            if ($dup) {
                set_flash('warning', 'This teacher assignment already exists');
            } else {
                prepared_query($conn, "INSERT INTO teacher_assignments (teacher_id, course_id, year_level, section_id, subject_id, created_by) VALUES (?,?,?,?,?,?)", "iisiii", [$teacher_id, $course_id, $year_level, $section_id, $subject_id, (int)$_SESSION['user_id']]);
                log_activity($conn, "Assigned teacher to a class");
                set_flash('success', 'Teacher assigned successfully');
            }
        }
    } else {
        set_flash('error', 'Please complete all required fields');
    }
    header('Location: ' . APP_URL . '/admin/teacher_assignments.php');
    exit;
}

$teachers = $conn->query("SELECT id, employee_id, first_name, middle_name, last_name, email FROM teachers ORDER BY last_name, first_name");
$courses = $conn->query("SELECT * FROM courses ORDER BY course_code");
$sections = get_sections_with_capacity($conn);
$subjects = $conn->query("SELECT sub.*, c.course_code FROM subjects sub LEFT JOIN courses c ON c.id=sub.course_id ORDER BY c.course_code, sub.year_level, sub.subject_code");
$assignments = get_teacher_assignments($conn);
$totalAssignments = $conn->query("SELECT COUNT(*) c FROM teacher_assignments")->fetch_assoc()['c'] ?? 0;
$totalTeachersWithLoad = $conn->query("SELECT COUNT(DISTINCT teacher_id) c FROM teacher_assignments")->fetch_assoc()['c'] ?? 0;
$avgLoad = $conn->query("SELECT AVG(x.cnt) average_students FROM (SELECT COUNT(*) cnt FROM students GROUP BY course_id, year_level, section_id) x")->fetch_assoc()['average_students'] ?? 0;

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/navbar.php';
?>
<div class="page-title">
    <h1>Teacher Class Assignments</h1>
    <p>Assign teachers by course, year, section, and subject. Sections show capacity and subjects only appear for the selected course/year.</p>
</div>

<div class="stat-grid mb-4">
    <div class="stat-card"><i class="fa-solid fa-chalkboard-user"></i><span>Total Assignments</span><h3><?= (int)$totalAssignments ?></h3></div>
    <div class="stat-card"><i class="fa-solid fa-user-check"></i><span>Teachers With Load</span><h3><?= (int)$totalTeachersWithLoad ?></h3></div>
    <div class="stat-card"><i class="fa-solid fa-users"></i><span>Avg. Students / Section</span><h3><?= number_format((float)$avgLoad, 1) ?></h3></div>
</div>

<div class="glass-card content-card mb-4">
    <h5 class="mb-3"><i class="fa-solid fa-plus-circle me-2"></i>Add Teacher Assignment</h5>
    <form method="POST" class="row g-3" id="assignmentForm">
        <div class="col-lg-4 col-md-6">
            <label>Teacher</label>
            <select name="teacher_id" class="form-select" required>
                <option value="">Select Teacher</option>
                <?php while($t=$teachers->fetch_assoc()): ?>
                    <option value="<?= (int)$t['id'] ?>"><?= e(trim($t['first_name'].' '.$t['middle_name'].' '.$t['last_name'])) ?> - <?= e($t['employee_id']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-lg-2 col-md-6">
            <label>Course</label>
            <select name="course_id" id="assignmentCourse" class="form-select" required>
                <option value="">Select Course</option>
                <?php while($c=$courses->fetch_assoc()): ?>
                    <option value="<?= (int)$c['id'] ?>"><?= e($c['course_code']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-lg-2 col-md-6">
            <label>Year Level</label>
            <select name="year_level" id="assignmentYear" class="form-select" required>
                <option value="">Select Year</option>
                <?php foreach(['1st Year','2nd Year','3rd Year','4th Year'] as $yr): ?>
                    <option value="<?= e($yr) ?>"><?= e($yr) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-2 col-md-6">
            <label>Section <small class="text-muted">current/max</small></label>
            <select name="section_id" id="assignmentSection" class="form-select" required>
                <option value="">Select Section</option>
                <?php while($s=$sections->fetch_assoc()):
                    $count = (int)$s['student_count'];
                    $max = max(1, (int)($s['max_students'] ?? 40));
                    $full = $count >= $max;
                ?>
                    <option value="<?= (int)$s['id'] ?>" data-course="<?= (int)$s['course_id'] ?>" data-year="<?= e($s['year_level']) ?>" data-count="<?= $count ?>" data-max="<?= $max ?>">
                        <?= e($s['course_code'].' '.$s['year_level'].' - '.$s['section_name'].' ('.$count.'/'.$max.' students'.($full ? ' - FULL' : '').')') ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-lg-2 col-md-6">
            <label>Subject</label>
            <select name="subject_id" id="assignmentSubject" class="form-select">
                <option value="">All / Advisory</option>
                <?php while($sub=$subjects->fetch_assoc()): ?>
                    <option value="<?= (int)$sub['id'] ?>" data-course="<?= (int)$sub['course_id'] ?>" data-year="<?= e($sub['year_level']) ?>">
                        <?= e($sub['course_code'].' '.$sub['year_level'].' - '.$sub['subject_code'].' '.$sub['subject_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <small class="text-muted d-block mt-1">Only subjects for selected course/year will show.</small>
        </div>
        <div class="col-12">
            <button class="btn btn-primary"><i class="fa-solid fa-save me-2"></i>Save Assignment</button>
        </div>
    </form>
</div>

<div class="glass-card content-card" id="assignmentReport">
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <h5><i class="fa-solid fa-list me-2"></i>Assignment List</h5>
        <button class="btn btn-outline-primary no-print" onclick="printArea('assignmentReport')"><i class="fa-solid fa-print me-2"></i>Print</button>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Teacher</th><th>Course</th><th>Year</th><th>Section</th><th>Subject</th><th>Students</th><th class="no-print">Action</th></tr></thead>
            <tbody>
            <?php while($a=$assignments->fetch_assoc()):
                $studentCount = (int)($a['student_count'] ?? get_assignment_student_count($conn, $a['course_id'], $a['year_level'], $a['section_id']));
                $maxStudents = max(1, (int)($a['max_students'] ?? 40));
            ?>
                <tr>
                    <td><strong><?= e(trim($a['teacher_first'].' '.$a['teacher_last'])) ?></strong><br><small class="text-muted"><?= e($a['teacher_email']) ?></small></td>
                    <td><?= e($a['course_code']) ?></td>
                    <td><?= e($a['year_level']) ?></td>
                    <td><?= e($a['section_name']) ?></td>
                    <td><?= $a['subject_code'] ? e($a['subject_code'].' - '.$a['subject_name']) : '<span class="badge-soft">All / Advisory</span>' ?></td>
                    <td><span class="badge-soft"><?= $studentCount ?>/<?= $maxStudents ?> students</span></td>
                    <td class="no-print"><a data-confirm-delete class="btn btn-sm btn-outline-danger" href="?delete=<?= (int)$a['id'] ?>">Delete</a></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const course = document.getElementById('assignmentCourse');
    const year = document.getElementById('assignmentYear');
    const section = document.getElementById('assignmentSection');
    const subject = document.getElementById('assignmentSubject');

    function filterOptions() {
        const c = course.value;
        const y = year.value;

        Array.from(section.options).forEach((opt, i) => {
            if (i === 0) { opt.hidden = false; return; }
            const show = (!c || opt.dataset.course === c) && (!y || opt.dataset.year === y);
            opt.hidden = !show;
        });
        if (section.selectedOptions[0] && section.selectedOptions[0].hidden) section.value = '';

        Array.from(subject.options).forEach((opt, i) => {
            if (i === 0) { opt.hidden = false; return; }
            const show = (!c || opt.dataset.course === c) && (!y || opt.dataset.year === y);
            opt.hidden = !show;
        });
        if (subject.selectedOptions[0] && subject.selectedOptions[0].hidden) subject.value = '';
    }

    course?.addEventListener('change', filterOptions);
    year?.addEventListener('change', filterOptions);
    filterOptions();
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>

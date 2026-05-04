<?php
$page_title = $page_title ?? 'Attendance';
$active_page = 'attendance';
$teacherId = get_teacher_id($conn);
$isTeacherAttendance = (($_SESSION['role'] ?? '') === 'teacher');

if ($isTeacherAttendance) {
    require_once __DIR__ . '/teacher_assignment_helpers.php';
    ensure_teacher_assignments_table($conn);
}

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_attendance'])) {
    $date = $_POST['attendance_date'] ?: date('Y-m-d');
    $createdBy = $_SESSION['user_id'];
    foreach ($_POST['status'] as $studentId => $status) {
        $studentId = (int)$studentId;

        // Teacher can save attendance only for students inside assigned course/year/section.
        if ($isTeacherAttendance && !teacher_can_access_student($conn, $teacherId, $studentId)) {
            continue;
        }

        $stu = prepared_query($conn,"SELECT course_id, section_id FROM students WHERE id=?","i",[$studentId])->get_result()->fetch_assoc();
        if(!$stu) continue;
        $remarks = trim($_POST['remarks'][$studentId] ?? '');
        prepared_query($conn, "INSERT INTO attendance (student_id,course_id,section_id,teacher_id,attendance_date,status,remarks,created_by) VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status), remarks=VALUES(remarks), teacher_id=VALUES(teacher_id), created_by=VALUES(created_by)", "iiiisssi", [$studentId,$stu['course_id'],$stu['section_id'],$teacherId,$date,$status,$remarks,$createdBy]);
    }
    log_activity($conn,"Saved attendance"); set_flash('success','Attendance saved'); header('Location: '.$_SERVER['PHP_SELF'].'?attendance_date='.$date); exit;
}

$date = $_GET['attendance_date'] ?? date('Y-m-d');
$filterCourse=$_GET['course_id']??'';
$filterYear=$_GET['year_level']??'';
$filterSection=$_GET['section_id']??'';

if ($isTeacherAttendance && $teacherId) {
    $courses = get_teacher_courses_for_filter($conn, $teacherId);
    $sections = get_teacher_sections_for_filter($conn, $teacherId);
    $teacherClassCount = teacher_assignment_count($conn, $teacherId);
} else {
    $courses = $conn->query("SELECT * FROM courses ORDER BY course_code");
    $sections = $conn->query("SELECT sec.*, c.course_code, (SELECT COUNT(*) FROM students st WHERE st.course_id=sec.course_id AND st.year_level=sec.year_level AND st.section_id=sec.id) AS student_count FROM sections sec LEFT JOIN courses c ON c.id=sec.course_id ORDER BY c.course_code, sec.year_level, sec.section_name");
    $teacherClassCount = 0;
}

$where=[]; $types='s'; $params=[$date];

if ($isTeacherAttendance) {
    // Main protection: teachers only see students from classes assigned by admin.
    $where[] = "EXISTS (SELECT 1 FROM teacher_assignments ta WHERE ta.teacher_id=? AND ta.course_id=s.course_id AND ta.year_level=s.year_level AND ta.section_id=s.section_id)";
    $types .= 'i';
    $params[] = (int)$teacherId;
}
if($filterCourse!==''){ $where[]='s.course_id=?'; $types.='i'; $params[]=(int)$filterCourse; }
if($filterYear!==''){ $where[]='s.year_level=?'; $types.='s'; $params[]=$filterYear; }
if($filterSection!==''){ $where[]='s.section_id=?'; $types.='i'; $params[]=(int)$filterSection; }

$sql = "SELECT DISTINCT s.*, c.course_code, sec.section_name, a.status, a.remarks
    FROM students s
    LEFT JOIN courses c ON c.id=s.course_id
    LEFT JOIN sections sec ON sec.id=s.section_id
    LEFT JOIN attendance a ON a.student_id=s.id AND a.attendance_date=?"
    . ($where?' WHERE '.implode(' AND ',$where):'') .
    " ORDER BY c.course_code, s.year_level, sec.section_name, s.last_name";
$students = prepared_query($conn,$sql,$types,$params)->get_result();

$reportSql = "SELECT a.*, s.student_id, s.first_name, s.last_name, s.year_level, c.course_code, sec.section_name
    FROM attendance a
    LEFT JOIN students s ON s.id=a.student_id
    LEFT JOIN courses c ON c.id=a.course_id
    LEFT JOIN sections sec ON sec.id=a.section_id
    WHERE a.attendance_date=?";
$reportTypes = 's';
$reportParams = [$date];
if ($isTeacherAttendance) {
    $reportSql .= " AND EXISTS (SELECT 1 FROM teacher_assignments ta WHERE ta.teacher_id=? AND ta.course_id=s.course_id AND ta.year_level=s.year_level AND ta.section_id=s.section_id)";
    $reportTypes .= 'i';
    $reportParams[] = (int)$teacherId;
}
if($filterCourse!==''){ $reportSql.=' AND s.course_id=?'; $reportTypes.='i'; $reportParams[]=(int)$filterCourse; }
if($filterYear!==''){ $reportSql.=' AND s.year_level=?'; $reportTypes.='s'; $reportParams[]=$filterYear; }
if($filterSection!==''){ $reportSql.=' AND s.section_id=?'; $reportTypes.='i'; $reportParams[]=(int)$filterSection; }
$reportSql .= " ORDER BY c.course_code, s.year_level, sec.section_name, s.last_name";
$report = prepared_query($conn,$reportSql,$reportTypes,$reportParams)->get_result();

include __DIR__.'/header.php'; include __DIR__.'/sidebar.php'; include __DIR__.'/navbar.php';
?>
<div class="page-title"><h1>Attendance System</h1><p>Mark Present, Absent, Late, or Excused. <?= $isTeacherAttendance ? 'Only your admin-assigned students are shown here.' : 'Filter and print attendance reports.' ?></p></div>

<?php if($isTeacherAttendance && !$teacherId): ?>
    <div class="alert alert-warning">Your teacher account is not linked to a teacher profile. Please contact the admin.</div>
<?php elseif($isTeacherAttendance && (int)$teacherClassCount === 0): ?>
    <div class="alert alert-info">No assigned class yet. Ask the admin to assign your course, year, section, and subject first.</div>
<?php endif; ?>

<div class="glass-card content-card mb-4">
    <h5>Filter Students</h5>
    <?php if($isTeacherAttendance): ?>
        <p class="text-muted mb-3"><i class="fa-solid fa-lock me-1"></i>Teacher view is restricted to assigned classes only.</p>
    <?php endif; ?>
    <form method="GET" class="row g-2">
        <div class="col-md-3"><input type="date" name="attendance_date" class="form-control" value="<?= e($date) ?>"></div>
        <div class="col-md-3"><select name="course_id" class="form-select"><option value="">All My Courses</option><?php while($c=$courses->fetch_assoc()): ?><option value="<?= $c['id'] ?>" <?= ($filterCourse==$c['id'])?'selected':'' ?>><?= e($c['course_code']) ?></option><?php endwhile; ?></select></div>
        <div class="col-md-2"><select name="year_level" class="form-select"><option value="">All Years</option><?php foreach(['1st Year','2nd Year','3rd Year','4th Year'] as $yr): ?><option <?= ($filterYear===$yr)?'selected':'' ?>><?= $yr ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><select name="section_id" class="form-select"><option value="">All My Sections</option><?php while($s=$sections->fetch_assoc()): ?><option value="<?= (int)$s['section_id'] ?>" <?= ($filterSection==$s['section_id'])?'selected':'' ?>><?= e(($s['course_code'] ?? '').' '.($s['year_level'] ?? '').' - '.($s['section_name'] ?? '').' ('.(int)($s['student_count'] ?? 0).' students)') ?></option><?php endwhile; ?></select></div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
    </form>
</div>
<div class="glass-card content-card mb-4">
    <h5>Check Attendance for <?= e($date) ?></h5>
    <?php if($students->num_rows === 0): ?>
        <div class="alert alert-info mb-0">No students found for the selected assigned class/filter.</div>
    <?php else: ?>
    <form method="POST">
        <input type="hidden" name="attendance_date" value="<?= e($date) ?>">
        <div class="table-responsive"><table class="table"><thead><tr><th>Student</th><th>Course</th><th>Year/Section</th><th>Status</th><th>Remarks</th></tr></thead><tbody>
            <?php while($s=$students->fetch_assoc()): $st=$s['status']??'Present'; ?>
            <tr><td><?= e($s['student_id'].' - '.$s['first_name'].' '.$s['last_name']) ?></td><td><?= e($s['course_code']) ?></td><td><?= e($s['year_level'].' - '.$s['section_name']) ?></td><td><select name="status[<?= $s['id'] ?>]" class="form-select"><option <?= $st==='Present'?'selected':'' ?>>Present</option><option <?= $st==='Absent'?'selected':'' ?>>Absent</option><option <?= $st==='Late'?'selected':'' ?>>Late</option><option <?= $st==='Excused'?'selected':'' ?>>Excused</option></select></td><td><input name="remarks[<?= $s['id'] ?>]" class="form-control" value="<?= e($s['remarks']??'') ?>"></td></tr>
            <?php endwhile; ?>
        </tbody></table></div>
        <button name="save_attendance" class="btn btn-primary"><i class="fa-solid fa-save me-2"></i>Save Attendance</button>
    </form>
    <?php endif; ?>
</div>
<div class="glass-card content-card" id="attendanceReport">
    <div class="d-flex justify-content-between mb-3"><h5>Attendance Report - <?= e($date) ?></h5><button class="btn btn-outline-primary no-print" onclick="printArea('attendanceReport')">Print Report</button></div>
    <div class="table-responsive"><table class="table"><thead><tr><th>Date</th><th>Student</th><th>Course</th><th>Section</th><th>Status</th><th>Remarks</th></tr></thead><tbody><?php while($r=$report->fetch_assoc()): ?><tr><td><?= e($r['attendance_date']) ?></td><td><?= e($r['student_id'].' - '.$r['first_name'].' '.$r['last_name']) ?></td><td><?= e($r['course_code']) ?></td><td><?= e($r['year_level'].' - '.$r['section_name']) ?></td><td><span class="badge-soft"><?= e($r['status']) ?></span></td><td><?= e($r['remarks']) ?></td></tr><?php endwhile; ?></tbody></table></div>
</div>
<?php include __DIR__.'/footer.php'; ?>

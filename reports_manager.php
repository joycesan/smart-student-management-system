<?php
$page_title = $page_title ?? 'Reports';
$active_page = 'reports';
$role = $_SESSION['role'] ?? '';
$teacherId = $role === 'teacher' ? get_teacher_id($conn) : null;
require_once __DIR__ . '/export_helpers.php';

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$filterCourse = $_GET['course_id'] ?? '';
$filterYear = $_GET['year_level'] ?? '';
$filterSection = $_GET['section_id'] ?? '';
$filterSubject = $_GET['subject_id'] ?? '';
$filterRemarks = $_GET['remarks'] ?? '';

$exportBase = APP_URL . '/' . ($role === 'teacher' ? 'teacher/export_reports.php' : 'admin/export_reports.php');
$exportParams = [
    'from' => $from,
    'to' => $to,
    'course_id' => $filterCourse,
    'year_level' => $filterYear,
    'section_id' => $filterSection,
    'subject_id' => $filterSubject,
    'remarks' => $filterRemarks
];

$courses = $conn->query("SELECT * FROM courses ORDER BY course_code");
$sections = $conn->query("SELECT * FROM sections ORDER BY year_level, section_name");
$subjects = $conn->query("SELECT sub.*, c.course_code FROM subjects sub LEFT JOIN courses c ON c.id=sub.course_id ORDER BY c.course_code, sub.subject_code");

$stats = [
    'students' => (int)$conn->query("SELECT COUNT(*) c FROM students")->fetch_assoc()['c'],
    'teachers' => (int)$conn->query("SELECT COUNT(*) c FROM teachers")->fetch_assoc()['c'],
    'courses' => (int)$conn->query("SELECT COUNT(*) c FROM courses")->fetch_assoc()['c'],
    'subjects' => (int)$conn->query("SELECT COUNT(*) c FROM subjects")->fetch_assoc()['c'],
];

$whereStudents = [];
$typesStudents = '';
$paramsStudents = [];
if ($filterCourse !== '') { $whereStudents[] = 's.course_id=?'; $typesStudents .= 'i'; $paramsStudents[] = (int)$filterCourse; }
if ($filterYear !== '') { $whereStudents[] = 's.year_level=?'; $typesStudents .= 's'; $paramsStudents[] = $filterYear; }
if ($filterSection !== '') { $whereStudents[] = 's.section_id=?'; $typesStudents .= 'i'; $paramsStudents[] = (int)$filterSection; }
$studentsSql = "SELECT s.student_id, s.first_name, s.middle_name, s.last_name, s.email, s.contact, c.course_code, s.year_level, sec.section_name FROM students s LEFT JOIN courses c ON c.id=s.course_id LEFT JOIN sections sec ON sec.id=s.section_id" . ($whereStudents ? ' WHERE ' . implode(' AND ', $whereStudents) : '') . " ORDER BY c.course_code, s.year_level, sec.section_name, s.last_name";
$studentReport = prepared_query($conn, $studentsSql, $typesStudents, $paramsStudents)->get_result();

$whereAtt = ['a.attendance_date BETWEEN ? AND ?'];
$typesAtt = 'ss';
$paramsAtt = [$from, $to];
if ($role === 'teacher') { $whereAtt[] = '(a.teacher_id <=> ?)'; $typesAtt .= 'i'; $paramsAtt[] = $teacherId; }
if ($filterCourse !== '') { $whereAtt[] = 's.course_id=?'; $typesAtt .= 'i'; $paramsAtt[] = (int)$filterCourse; }
if ($filterYear !== '') { $whereAtt[] = 's.year_level=?'; $typesAtt .= 's'; $paramsAtt[] = $filterYear; }
if ($filterSection !== '') { $whereAtt[] = 's.section_id=?'; $typesAtt .= 'i'; $paramsAtt[] = (int)$filterSection; }
$attendanceSql = "SELECT a.attendance_date, a.status, a.remarks, s.student_id, s.first_name, s.last_name, c.course_code, s.year_level, sec.section_name FROM attendance a LEFT JOIN students s ON s.id=a.student_id LEFT JOIN courses c ON c.id=s.course_id LEFT JOIN sections sec ON sec.id=s.section_id WHERE " . implode(' AND ', $whereAtt) . " ORDER BY a.attendance_date DESC, c.course_code, s.last_name";
$attendanceReport = prepared_query($conn, $attendanceSql, $typesAtt, $paramsAtt)->get_result();

$whereGrade = [];
$typesGrade = '';
$paramsGrade = [];
if ($role === 'teacher') { $whereGrade[] = '(g.teacher_id <=> ?)'; $typesGrade .= 'i'; $paramsGrade[] = $teacherId; }
if ($filterCourse !== '') { $whereGrade[] = 's.course_id=?'; $typesGrade .= 'i'; $paramsGrade[] = (int)$filterCourse; }
if ($filterSubject !== '') { $whereGrade[] = 'g.subject_id=?'; $typesGrade .= 'i'; $paramsGrade[] = (int)$filterSubject; }
if ($filterRemarks !== '') { $whereGrade[] = 'g.remarks=?'; $typesGrade .= 's'; $paramsGrade[] = $filterRemarks; }
$gradeSql = "SELECT g.*, s.student_id, s.first_name, s.last_name, c.course_code, sub.subject_code, sub.subject_name FROM grades g LEFT JOIN students s ON s.id=g.student_id LEFT JOIN courses c ON c.id=s.course_id LEFT JOIN subjects sub ON sub.id=g.subject_id" . ($whereGrade ? ' WHERE ' . implode(' AND ', $whereGrade) : '') . " ORDER BY c.course_code, s.last_name, sub.subject_code";
$gradeReport = prepared_query($conn, $gradeSql, $typesGrade, $paramsGrade)->get_result();

$attLabels = [];
$attData = [];
$attSummary = prepared_query($conn, "SELECT status, COUNT(*) total FROM attendance WHERE attendance_date BETWEEN ? AND ? GROUP BY status", "ss", [$from, $to])->get_result();
while ($r = $attSummary->fetch_assoc()) { $attLabels[] = $r['status']; $attData[] = (int)$r['total']; }

$pfLabels = [];
$pfData = [];
$pfSummary = $conn->query("SELECT remarks, COUNT(*) total FROM grades GROUP BY remarks");
while ($r = $pfSummary->fetch_assoc()) { $pfLabels[] = $r['remarks']; $pfData[] = (int)$r['total']; }

$courseLabels = [];
$courseData = [];
$courseSummary = $conn->query("SELECT c.course_code, COUNT(s.id) total FROM courses c LEFT JOIN students s ON s.course_id=c.id GROUP BY c.id ORDER BY c.course_code");
while ($r = $courseSummary->fetch_assoc()) { $courseLabels[] = $r['course_code']; $courseData[] = (int)$r['total']; }

include __DIR__ . '/header.php';
include __DIR__ . '/sidebar.php';
include __DIR__ . '/navbar.php';
?>
<div class="page-title">
    <h1><?= $role === 'teacher' ? 'Teacher Reports' : 'Admin Reports' ?></h1>
    <p>Printable student, attendance, and grade reports with filters and visual summaries.</p>
</div>

<div class="stat-grid" style="grid-template-columns: repeat(4,minmax(160px,1fr));">
    <div class="stat-card"><i class="fa-solid fa-user-graduate"></i><span>Total Students</span><h3><?= $stats['students'] ?></h3></div>
    <div class="stat-card"><i class="fa-solid fa-chalkboard-user"></i><span>Total Teachers</span><h3><?= $stats['teachers'] ?></h3></div>
    <div class="stat-card"><i class="fa-solid fa-layer-group"></i><span>Total Courses</span><h3><?= $stats['courses'] ?></h3></div>
    <div class="stat-card"><i class="fa-solid fa-book"></i><span>Total Subjects</span><h3><?= $stats['subjects'] ?></h3></div>
</div>

<div class="glass-card content-card mb-4 no-print">
    <h5><i class="fa-solid fa-filter me-2"></i>Report Filters</h5>
    <form method="GET" class="row g-2">
        <div class="col-md-2"><label>From</label><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></div>
        <div class="col-md-2"><label>To</label><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></div>
        <div class="col-md-2"><label>Course</label><select name="course_id" class="form-select"><option value="">All Courses</option><?php while($c=$courses->fetch_assoc()): ?><option value="<?= $c['id'] ?>" <?= ($filterCourse==$c['id'])?'selected':'' ?>><?= e($c['course_code']) ?></option><?php endwhile; ?></select></div>
        <div class="col-md-2"><label>Year</label><select name="year_level" class="form-select"><option value="">All Years</option><?php foreach(['1st Year','2nd Year','3rd Year','4th Year'] as $yr): ?><option <?= ($filterYear===$yr)?'selected':'' ?>><?= $yr ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label>Section</label><select name="section_id" class="form-select"><option value="">All Sections</option><?php while($s=$sections->fetch_assoc()): ?><option value="<?= $s['id'] ?>" <?= ($filterSection==$s['id'])?'selected':'' ?>><?= e($s['year_level'].' - '.$s['section_name']) ?></option><?php endwhile; ?></select></div>
        <div class="col-md-2"><label>Remarks</label><select name="remarks" class="form-select"><option value="">All</option><option <?= $filterRemarks==='Passed'?'selected':'' ?>>Passed</option><option <?= $filterRemarks==='Failed'?'selected':'' ?>>Failed</option></select></div>
        <div class="col-md-10"><label>Subject</label><select name="subject_id" class="form-select"><option value="">All Subjects</option><?php while($sub=$subjects->fetch_assoc()): ?><option value="<?= $sub['id'] ?>" <?= ($filterSubject==$sub['id'])?'selected':'' ?>><?= e($sub['course_code'].' - '.$sub['subject_code'].' '.$sub['subject_name']) ?></option><?php endwhile; ?></select></div>
        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100"><i class="fa-solid fa-magnifying-glass me-2"></i>Apply</button></div>
    </form>
</div>

<div class="row g-4 mb-4 no-print">
    <div class="col-lg-4"><div class="glass-card content-card chart-card"><h5>Students per Course</h5><canvas id="reportCourseChart"></canvas></div></div>
    <div class="col-lg-4"><div class="glass-card content-card chart-card"><h5>Attendance Summary</h5><canvas id="reportAttendanceChart"></canvas></div></div>
    <div class="col-lg-4"><div class="glass-card content-card chart-card"><h5>Passed / Failed</h5><canvas id="reportPassChart"></canvas></div></div>
</div>

<div class="glass-card content-card mb-4" id="studentReportPrint">
    <div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
        <h5><i class="fa-solid fa-users me-2"></i>Student List Report</h5>
        <div class="export-actions no-print">
            <button class="btn btn-outline-primary" onclick="printArea('studentReportPrint')"><i class="fa-solid fa-print me-2"></i>Print</button>
            <a class="btn btn-outline-danger" target="_blank" href="<?= e(export_link($exportBase, 'students', 'pdf', $exportParams)) ?>"><i class="fa-solid fa-file-pdf me-2"></i>PDF</a>
            <a class="btn btn-outline-success" href="<?= e(export_link($exportBase, 'students', 'excel', $exportParams)) ?>"><i class="fa-solid fa-file-excel me-2"></i>Excel</a>
            <a class="btn btn-outline-secondary" href="<?= e(export_link($exportBase, 'students', 'csv', $exportParams)) ?>"><i class="fa-solid fa-file-csv me-2"></i>CSV</a>
        </div>
    </div>
    <div class="table-responsive"><table class="table"><thead><tr><th>Student ID</th><th>Name</th><th>Email</th><th>Contact</th><th>Course</th><th>Year</th><th>Section</th></tr></thead><tbody>
        <?php while($s=$studentReport->fetch_assoc()): ?>
        <tr><td><?= e($s['student_id']) ?></td><td><?= e($s['first_name'].' '.$s['middle_name'].' '.$s['last_name']) ?></td><td><?= e($s['email']) ?></td><td><?= e($s['contact']) ?></td><td><?= e($s['course_code']) ?></td><td><?= e($s['year_level']) ?></td><td><?= e($s['section_name']) ?></td></tr>
        <?php endwhile; ?>
    </tbody></table></div>
</div>

<div class="glass-card content-card mb-4" id="attendanceReportPrint">
    <div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
        <h5><i class="fa-solid fa-calendar-check me-2"></i>Attendance Report: <?= e($from) ?> to <?= e($to) ?></h5>
        <div class="export-actions no-print">
            <button class="btn btn-outline-primary" onclick="printArea('attendanceReportPrint')"><i class="fa-solid fa-print me-2"></i>Print</button>
            <a class="btn btn-outline-danger" target="_blank" href="<?= e(export_link($exportBase, 'attendance', 'pdf', $exportParams)) ?>"><i class="fa-solid fa-file-pdf me-2"></i>PDF</a>
            <a class="btn btn-outline-success" href="<?= e(export_link($exportBase, 'attendance', 'excel', $exportParams)) ?>"><i class="fa-solid fa-file-excel me-2"></i>Excel</a>
            <a class="btn btn-outline-secondary" href="<?= e(export_link($exportBase, 'attendance', 'csv', $exportParams)) ?>"><i class="fa-solid fa-file-csv me-2"></i>CSV</a>
        </div>
    </div>
    <div class="table-responsive"><table class="table"><thead><tr><th>Date</th><th>Student</th><th>Course</th><th>Year/Section</th><th>Status</th><th>Remarks</th></tr></thead><tbody>
        <?php while($a=$attendanceReport->fetch_assoc()): ?>
        <tr><td><?= e($a['attendance_date']) ?></td><td><?= e($a['student_id'].' - '.$a['first_name'].' '.$a['last_name']) ?></td><td><?= e($a['course_code']) ?></td><td><?= e($a['year_level'].' - '.$a['section_name']) ?></td><td><span class="status-pill status-<?= strtolower(e($a['status'])) ?>"><?= e($a['status']) ?></span></td><td><?= e($a['remarks']) ?></td></tr>
        <?php endwhile; ?>
    </tbody></table></div>
</div>

<div class="glass-card content-card" id="gradeReportPrint">
    <div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
        <h5><i class="fa-solid fa-star-half-stroke me-2"></i>Grade Report</h5>
        <div class="export-actions no-print">
            <button class="btn btn-outline-primary" onclick="printArea('gradeReportPrint')"><i class="fa-solid fa-print me-2"></i>Print</button>
            <a class="btn btn-outline-danger" target="_blank" href="<?= e(export_link($exportBase, 'grades', 'pdf', $exportParams)) ?>"><i class="fa-solid fa-file-pdf me-2"></i>PDF</a>
            <a class="btn btn-outline-success" href="<?= e(export_link($exportBase, 'grades', 'excel', $exportParams)) ?>"><i class="fa-solid fa-file-excel me-2"></i>Excel</a>
            <a class="btn btn-outline-secondary" href="<?= e(export_link($exportBase, 'grades', 'csv', $exportParams)) ?>"><i class="fa-solid fa-file-csv me-2"></i>CSV</a>
        </div>
    </div>
    <div class="table-responsive"><table class="table"><thead><tr><th>Student</th><th>Course</th><th>Subject</th><th>Activity</th><th>Quiz</th><th>Exam</th><th>Final</th><th>Remarks</th></tr></thead><tbody>
        <?php while($g=$gradeReport->fetch_assoc()): ?>
        <tr><td><?= e($g['student_id'].' - '.$g['first_name'].' '.$g['last_name']) ?></td><td><?= e($g['course_code']) ?></td><td><?= e($g['subject_code'].' '.$g['subject_name']) ?></td><td><?= e($g['activity_score']) ?></td><td><?= e($g['quiz_score']) ?></td><td><?= e($g['exam_score']) ?></td><td><strong><?= e($g['final_grade']) ?></strong></td><td><span class="status-pill <?= $g['remarks']==='Passed'?'status-present':'status-absent' ?>"><?= e($g['remarks']) ?></span></td></tr>
        <?php endwhile; ?>
    </tbody></table></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;
    new Chart(document.getElementById('reportCourseChart'), {type:'bar', data:{labels:<?= json_encode($courseLabels) ?>, datasets:[{label:'Students', data:<?= json_encode($courseData) ?>}]}, options:{responsive:true, maintainAspectRatio:false}});
    new Chart(document.getElementById('reportAttendanceChart'), {type:'doughnut', data:{labels:<?= json_encode($attLabels) ?>, datasets:[{data:<?= json_encode($attData) ?>}]}, options:{responsive:true, maintainAspectRatio:false}});
    new Chart(document.getElementById('reportPassChart'), {type:'pie', data:{labels:<?= json_encode($pfLabels) ?>, datasets:[{data:<?= json_encode($pfData) ?>}]}, options:{responsive:true, maintainAspectRatio:false}});
});
</script>
<?php include __DIR__ . '/footer.php'; ?>

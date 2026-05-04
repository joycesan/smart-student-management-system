<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../includes/section_capacity_helpers.php';
ensure_section_capacity_and_subject_year($conn);
$page_title='Courses, Sections, Subjects'; $active_page='courses';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $type=$_POST['type']??'';
    if($type==='course') {
        prepared_query($conn,"INSERT INTO courses (course_code,course_name) VALUES (?,?)","ss",[trim($_POST['course_code']),trim($_POST['course_name'])]);
    }
    if($type==='section') {
        $maxStudents = max(1, (int)($_POST['max_students'] ?? 40));
        prepared_query($conn,"INSERT INTO sections (course_id,year_level,section_name,max_students) VALUES (?,?,?,?)","issi",[(int)$_POST['course_id'],$_POST['year_level'],trim($_POST['section_name']),$maxStudents]);
    }
    if($type==='subject') {
        prepared_query($conn,"INSERT INTO subjects (course_id,year_level,subject_code,subject_name) VALUES (?,?,?,?)","isss",[(int)$_POST['course_id'],$_POST['year_level'],trim($_POST['subject_code']),trim($_POST['subject_name'])]);
    }
    if($type==='update_section_max') {
        $sectionId = (int)($_POST['section_id'] ?? 0);
        $maxStudents = max(1, (int)($_POST['max_students'] ?? 40));
        prepared_query($conn, "UPDATE sections SET max_students=? WHERE id=?", "ii", [$maxStudents, $sectionId]);
    }
    log_activity($conn,"Updated course/section/subject setup"); set_flash('success','Saved successfully'); header('Location: '.APP_URL.'/admin/courses.php'); exit;
}
if(isset($_GET['delete_course'])){ prepared_query($conn,"DELETE FROM courses WHERE id=?","i",[(int)$_GET['delete_course']]); set_flash('success','Course deleted'); header('Location: '.APP_URL.'/admin/courses.php'); exit; }
if(isset($_GET['delete_section'])){ prepared_query($conn,"DELETE FROM sections WHERE id=?","i",[(int)$_GET['delete_section']]); set_flash('success','Section deleted'); header('Location: '.APP_URL.'/admin/courses.php'); exit; }
if(isset($_GET['delete_subject'])){ prepared_query($conn,"DELETE FROM subjects WHERE id=?","i",[(int)$_GET['delete_subject']]); set_flash('success','Subject deleted'); header('Location: '.APP_URL.'/admin/courses.php'); exit; }
$courses=$conn->query("SELECT * FROM courses ORDER BY course_code");
$courseList=$conn->query("SELECT * FROM courses ORDER BY course_code");
$sections=get_sections_with_capacity($conn);
$subjects=$conn->query("SELECT sub.*, c.course_code FROM subjects sub LEFT JOIN courses c ON c.id=sub.course_id ORDER BY c.course_code, sub.year_level, sub.subject_code");
include __DIR__.'/../includes/header.php'; include __DIR__.'/../includes/sidebar.php'; include __DIR__.'/../includes/navbar.php';
?>
<div class="page-title"><h1>Courses, Sections, and Subjects</h1><p>Set up courses, year sections with maximum capacity, and subjects by course/year level.</p></div>
<div class="row g-4 mb-4">
<div class="col-lg-4"><div class="glass-card content-card"><h5>Add Course</h5><form method="POST"><input type="hidden" name="type" value="course"><input name="course_code" class="form-control mb-2" placeholder="BSHM" required><input name="course_name" class="form-control mb-2" placeholder="Bachelor of Science in Hospitality Management" required><button class="btn btn-primary w-100">Save Course</button></form></div></div>
<div class="col-lg-4"><div class="glass-card content-card"><h5>Add Section</h5><form method="POST"><input type="hidden" name="type" value="section"><select name="course_id" class="form-select mb-2"><?php while($c=$courses->fetch_assoc()): ?><option value="<?= $c['id'] ?>"><?= e($c['course_code']) ?></option><?php endwhile; ?></select><select name="year_level" class="form-select mb-2"><option>1st Year</option><option>2nd Year</option><option>3rd Year</option><option>4th Year</option></select><input name="section_name" class="form-control mb-2" placeholder="Section A" required><input type="number" name="max_students" class="form-control mb-2" min="1" value="40" placeholder="Maximum students"><button class="btn btn-primary w-100">Save Section</button></form></div></div>
<div class="col-lg-4"><div class="glass-card content-card"><h5>Add Subject</h5><form method="POST"><input type="hidden" name="type" value="subject"><select name="course_id" class="form-select mb-2"><?php while($c=$courseList->fetch_assoc()): ?><option value="<?= $c['id'] ?>"><?= e($c['course_code']) ?></option><?php endwhile; ?></select><select name="year_level" class="form-select mb-2"><option>1st Year</option><option>2nd Year</option><option>3rd Year</option><option>4th Year</option></select><input name="subject_code" class="form-control mb-2" placeholder="HM101" required><input name="subject_name" class="form-control mb-2" placeholder="Introduction to Hospitality" required><button class="btn btn-primary w-100">Save Subject</button></form></div></div>
</div>
<div class="row g-4">
<div class="col-lg-4"><div class="glass-card content-card"><h5>Courses</h5><table class="table"><tbody><?php $cl=$conn->query("SELECT * FROM courses ORDER BY course_code"); while($r=$cl->fetch_assoc()): ?><tr><td><strong><?= e($r['course_code']) ?></strong><br><small><?= e($r['course_name']) ?></small></td><td class="text-end"><a data-confirm-delete href="?delete_course=<?= $r['id'] ?>" class="btn btn-sm btn-outline-danger">Delete</a></td></tr><?php endwhile; ?></tbody></table></div></div>
<div class="col-lg-4"><div class="glass-card content-card"><h5>Sections & Capacity</h5><table class="table"><tbody><?php while($r=$sections->fetch_assoc()): $count=(int)$r['student_count']; $max=max(1,(int)$r['max_students']); ?><tr><td><strong><?= e($r['course_code'].' - '.$r['year_level'].' - '.$r['section_name']) ?></strong><br><small><?= $count ?>/<?= $max ?> students <?= $count >= $max ? '<span class="text-danger fw-bold">FULL</span>' : '' ?></small><form method="POST" class="d-flex gap-2 mt-2"><input type="hidden" name="type" value="update_section_max"><input type="hidden" name="section_id" value="<?= (int)$r['id'] ?>"><input type="number" name="max_students" class="form-control form-control-sm" min="1" value="<?= $max ?>"><button class="btn btn-sm btn-outline-primary">Update</button></form></td><td class="text-end"><a data-confirm-delete href="?delete_section=<?= $r['id'] ?>" class="btn btn-sm btn-outline-danger">Delete</a></td></tr><?php endwhile; ?></tbody></table></div></div>
<div class="col-lg-4"><div class="glass-card content-card"><h5>Subjects</h5><table class="table"><tbody><?php while($r=$subjects->fetch_assoc()): ?><tr><td><strong><?= e($r['subject_code']) ?></strong> <?= e($r['subject_name']) ?><br><small><?= e($r['course_code'].' - '.$r['year_level']) ?></small></td><td class="text-end"><a data-confirm-delete href="?delete_subject=<?= $r['id'] ?>" class="btn btn-sm btn-outline-danger">Delete</a></td></tr><?php endwhile; ?></tbody></table></div></div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>

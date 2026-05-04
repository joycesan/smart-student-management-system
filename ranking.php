<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
require_once __DIR__ . '/../includes/ranking_helpers.php';
$page_title = 'Academic Ranking';
$active_page = 'ranking';

$courseId = $_GET['course_id'] ?? '';
$year = $_GET['year_level'] ?? '';
$sectionId = $_GET['section_id'] ?? '';
$filters = ['course_id'=>$courseId, 'year_level'=>$year, 'section_id'=>$sectionId];
$rows = get_ranking_rows($conn, $filters);
$courses = $conn->query("SELECT * FROM courses ORDER BY course_code");
$sections = $conn->query("SELECT sec.*, c.course_code FROM sections sec LEFT JOIN courses c ON c.id=sec.course_id ORDER BY c.course_code, sec.year_level, sec.section_name");
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/navbar.php';
?>
<div class="page-title"><h1>Academic Ranking</h1><p>View class ranking and honor list based on final grades.</p></div>
<div class="glass-card content-card mb-4 no-print">
    <form class="row g-2" method="GET">
        <div class="col-md-3"><label>Course</label><select name="course_id" class="form-select"><option value="">All Courses</option><?php while($c=$courses->fetch_assoc()): ?><option value="<?= $c['id'] ?>" <?= $courseId==$c['id']?'selected':'' ?>><?= e($c['course_code']) ?></option><?php endwhile; ?></select></div>
        <div class="col-md-3"><label>Year Level</label><select name="year_level" class="form-select"><option value="">All Years</option><?php foreach(['1st Year','2nd Year','3rd Year','4th Year'] as $y): ?><option <?= $year===$y?'selected':'' ?>><?= $y ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><label>Section</label><select name="section_id" class="form-select"><option value="">All Sections</option><?php while($s=$sections->fetch_assoc()): ?><option value="<?= $s['id'] ?>" <?= $sectionId==$s['id']?'selected':'' ?>><?= e($s['course_code'].' / '.$s['year_level'].' / '.$s['section_name']) ?></option><?php endwhile; ?></select></div>
        <div class="col-md-3 d-flex align-items-end gap-2"><button class="btn btn-primary w-100">Filter</button><button type="button" class="btn btn-outline-primary" onclick="printArea('rankingPrint')"><i class="fa-solid fa-print"></i></button></div>
    </form>
</div>
<div class="glass-card content-card" id="rankingPrint">
    <h5><i class="fa-solid fa-ranking-star me-2"></i>Ranking List</h5>
    <?php render_rank_table($rows); ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

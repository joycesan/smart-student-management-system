<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../includes/id_card_helpers.php';
$page_title = 'ID Generator';
$active_page = 'id_generator';

$courses = $conn->query("SELECT * FROM courses ORDER BY course_code");
$sections = $conn->query("SELECT * FROM sections ORDER BY year_level, section_name");

$filterCourse = $_GET['course_id'] ?? '';
$filterYear = $_GET['year_level'] ?? '';
$filterSection = $_GET['section_id'] ?? '';
$search = trim($_GET['search'] ?? '');
$where = [];
$types = '';
$params = [];

if ($filterCourse !== '') { $where[] = 's.course_id = ?'; $types .= 'i'; $params[] = (int)$filterCourse; }
if ($filterYear !== '') { $where[] = 's.year_level = ?'; $types .= 's'; $params[] = $filterYear; }
if ($filterSection !== '') { $where[] = 's.section_id = ?'; $types .= 'i'; $params[] = (int)$filterSection; }
if ($search !== '') {
    $where[] = "(s.student_id LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ? OR s.email LIKE ?)";
    $types .= 'ssss';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}

$sql = "SELECT s.*, c.course_code, c.course_name, sec.section_name
        FROM students s
        LEFT JOIN courses c ON c.id = s.course_id
        LEFT JOIN sections sec ON sec.id = s.section_id" .
        ($where ? ' WHERE ' . implode(' AND ', $where) : '') .
        " ORDER BY s.last_name, s.first_name";
$students = prepared_query($conn, $sql, $types, $params)->get_result();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/navbar.php';
?>
<div class="page-title">
    <h1>Student ID Card Generator</h1>
    <p>Generate, print, and verify student ID cards with QR code.</p>
</div>

<div class="glass-card content-card mb-4 no-print">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="mb-1">Filter Students</h5>
            <small class="text-muted">Choose a class or search a student before generating ID cards.</small>
        </div>
        <button class="btn btn-primary" onclick="printArea('idGeneratorPrintArea')"><i class="fa-solid fa-print me-2"></i>Print Visible ID Cards</button>
    </div>
    <form class="row g-2" method="GET">
        <div class="col-lg-3 col-md-6"><input class="form-control" name="search" placeholder="Search student..." value="<?= e($search) ?>"></div>
        <div class="col-lg-2 col-md-6">
            <select name="course_id" class="form-select">
                <option value="">All Courses</option>
                <?php while($c = $courses->fetch_assoc()): ?>
                    <option value="<?= $c['id'] ?>" <?= ($filterCourse == $c['id']) ? 'selected' : '' ?>><?= e($c['course_code']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-lg-2 col-md-6">
            <select name="year_level" class="form-select">
                <option value="">All Years</option>
                <?php foreach(['1st Year','2nd Year','3rd Year','4th Year'] as $yr): ?>
                    <option value="<?= $yr ?>" <?= ($filterYear === $yr) ? 'selected' : '' ?>><?= $yr ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-3 col-md-6">
            <select name="section_id" class="form-select">
                <option value="">All Sections</option>
                <?php while($sec = $sections->fetch_assoc()): ?>
                    <option value="<?= $sec['id'] ?>" <?= ($filterSection == $sec['id']) ? 'selected' : '' ?>><?= e($sec['year_level'] . ' - ' . $sec['section_name']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-lg-2 col-md-12"><button class="btn btn-primary w-100"><i class="fa-solid fa-filter me-2"></i>Filter</button></div>
    </form>
</div>

<div class="glass-card content-card">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <h5 class="mb-0">Generated ID Cards</h5>
        <span class="badge-soft">QR Code Verification Ready</span>
    </div>
    <div id="idGeneratorPrintArea" class="id-generator-grid">
        <?php if ($students->num_rows === 0): ?>
            <div class="text-center text-muted p-5">No students found.</div>
        <?php endif; ?>
        <?php while($s = $students->fetch_assoc()): ?>
            <div class="id-generator-item">
                <?php render_student_id_card($s, ['card_id' => 'idCard_' . (int)$s['id']]); ?>
                <div class="id-generator-buttons no-print">
                    <a class="btn btn-sm btn-primary" href="<?= APP_URL ?>/admin/student_id_card.php?id=<?= (int)$s['id'] ?>"><i class="fa-solid fa-id-card me-1"></i>Open Full ID</a>
                    <a class="btn btn-sm btn-outline-primary" href="<?= e(student_verify_url($s)) ?>" target="_blank"><i class="fa-solid fa-qrcode me-1"></i>Verify Link</a>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

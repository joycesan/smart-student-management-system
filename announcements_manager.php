<?php
$page_title = $page_title ?? 'Announcements';
$active_page = 'announcements';
$role = $_SESSION['role'] ?? '';
$userId = (int)($_SESSION['user_id'] ?? 0);

if (!v4_ready($conn)) {
    include __DIR__ . '/header.php';
    include __DIR__ . '/sidebar.php';
    include __DIR__ . '/navbar.php';
    ?>
    <div class="page-title"><h1>Announcements</h1><p>Announcement Center and real notifications.</p></div>
    <div class="glass-card content-card">
        <div class="alert alert-warning mb-3">Announcement tables are not installed yet. Open the database update page first.</div>
        <?php if ($role === 'admin'): ?>
            <a class="btn btn-primary" href="<?= APP_URL ?>/admin/database_update.php">Run Database Update</a>
        <?php else: ?>
            <p class="mb-0 text-muted">Please ask the admin to run <strong>admin/database_update.php</strong>.</p>
        <?php endif; ?>
    </div>
    <?php include __DIR__ . '/footer.php'; return;
}

$canManage = in_array($role, ['admin', 'teacher'], true);
$yearLevels = ['', '1st Year', '2nd Year', '3rd Year', '4th Year'];
$statusOptions = ['Published', 'Draft'];
$targetRoles = ['all' => 'All Users', 'student' => 'Students Only', 'teacher' => 'Teachers Only', 'admin' => 'Admins Only'];

if ($canManage && isset($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    if ($role === 'admin') {
        prepared_query($conn, "DELETE FROM announcements WHERE id=?", "i", [$deleteId]);
    } else {
        prepared_query($conn, "DELETE FROM announcements WHERE id=? AND posted_by=?", "ii", [$deleteId, $userId]);
    }
    log_activity($conn, 'Deleted announcement');
    set_flash('success', 'Announcement deleted');
    header('Location: ' . $_SERVER['PHP_SELF']); exit;
}

$edit = null;
if ($canManage && isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    if ($role === 'admin') {
        $edit = prepared_query($conn, "SELECT * FROM announcements WHERE id=?", "i", [$editId])->get_result()->fetch_assoc();
    } else {
        $edit = prepared_query($conn, "SELECT * FROM announcements WHERE id=? AND posted_by=?", "ii", [$editId, $userId])->get_result()->fetch_assoc();
    }
}

if ($canManage && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_announcement'])) {
    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $targetRole = $_POST['target_role'] ?? 'all';
    $status = $_POST['status'] ?? 'Published';
    $courseId = !empty($_POST['course_id']) ? (int)$_POST['course_id'] : null;
    $yearLevel = trim($_POST['year_level'] ?? '');
    $sectionId = !empty($_POST['section_id']) ? (int)$_POST['section_id'] : null;

    if (!array_key_exists($targetRole, $targetRoles)) $targetRole = 'all';
    if (!in_array($status, $statusOptions, true)) $status = 'Published';
    if ($targetRole !== 'student') { $courseId = null; $yearLevel = ''; $sectionId = null; }

    if ($title === '' || $message === '') {
        set_flash('error', 'Title and message are required');
        header('Location: ' . $_SERVER['PHP_SELF']); exit;
    }

    if ($id > 0) {
        $old = null;
        if ($role === 'admin') {
            $old = prepared_query($conn, "SELECT status FROM announcements WHERE id=?", "i", [$id])->get_result()->fetch_assoc();
            prepared_query($conn, "UPDATE announcements SET title=?, message=?, target_role=?, course_id=?, year_level=?, section_id=?, status=? WHERE id=?", "sssisisi", [$title, $message, $targetRole, $courseId, $yearLevel, $sectionId, $status, $id]);
        } else {
            $old = prepared_query($conn, "SELECT status FROM announcements WHERE id=? AND posted_by=?", "ii", [$id, $userId])->get_result()->fetch_assoc();
            if (!$old) { set_flash('error', 'You can only edit your own announcement'); header('Location: ' . $_SERVER['PHP_SELF']); exit; }
        }
    }

    if ($id > 0 && $role === 'teacher') {
        // The line above is separated to keep the prepared statement simple and readable.
        prepared_query($conn, "UPDATE announcements SET title=?, message=?, target_role=?, course_id=?, year_level=?, section_id=?, status=? WHERE id=? AND posted_by=?", "sssisisii", [$title, $message, $targetRole, $courseId, $yearLevel, $sectionId, $status, $id, $userId]);
        $notifyCount = ($old && $old['status'] !== 'Published' && $status === 'Published') ? create_notifications_for_announcement($conn, $id, $title, $message, $targetRole, $courseId, $yearLevel, $sectionId) : 0;
        log_activity($conn, 'Updated announcement');
        set_flash('success', 'Announcement updated' . ($notifyCount ? " and sent to $notifyCount user(s)" : ''));
        header('Location: ' . $_SERVER['PHP_SELF']); exit;
    }

    if ($id > 0 && $role === 'admin') {
        $notifyCount = ($old && $old['status'] !== 'Published' && $status === 'Published') ? create_notifications_for_announcement($conn, $id, $title, $message, $targetRole, $courseId, $yearLevel, $sectionId) : 0;
        log_activity($conn, 'Updated announcement');
        set_flash('success', 'Announcement updated' . ($notifyCount ? " and sent to $notifyCount user(s)" : ''));
        header('Location: ' . $_SERVER['PHP_SELF']); exit;
    }

    if ($id === 0) {
        prepared_query($conn, "INSERT INTO announcements (title, message, target_role, course_id, year_level, section_id, status, posted_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)", "sssisisi", [$title, $message, $targetRole, $courseId, $yearLevel, $sectionId, $status, $userId]);
        $newId = (int)$conn->insert_id;
        $notifyCount = $status === 'Published' ? create_notifications_for_announcement($conn, $newId, $title, $message, $targetRole, $courseId, $yearLevel, $sectionId) : 0;
        log_activity($conn, 'Created announcement');
        set_flash('success', 'Announcement created' . ($notifyCount ? " and sent to $notifyCount user(s)" : ''));
        header('Location: ' . $_SERVER['PHP_SELF']); exit;
    }
}

// Main list query
$filterAudience = $_GET['audience'] ?? '';
$filterStatus = $_GET['status'] ?? '';
$viewId = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$where = [];
$types = '';
$params = [];

if ($role === 'student') {
    $student = prepared_query($conn, "SELECT course_id, year_level, section_id FROM students WHERE user_id=? LIMIT 1", "i", [$userId])->get_result()->fetch_assoc();
    $sidCourse = (int)($student['course_id'] ?? 0);
    $sidYear = $student['year_level'] ?? '';
    $sidSection = (int)($student['section_id'] ?? 0);
    $where[] = "a.status='Published'";
    $where[] = "(a.target_role='all' OR (a.target_role='student' AND (a.course_id IS NULL OR a.course_id=?) AND (a.year_level IS NULL OR a.year_level='' OR a.year_level=?) AND (a.section_id IS NULL OR a.section_id=?)))";
    $types .= 'isi';
    $params[] = $sidCourse;
    $params[] = $sidYear;
    $params[] = $sidSection;
} elseif ($role === 'teacher') {
    $where[] = "(a.posted_by=? OR a.status='Published')";
    $types .= 'i';
    $params[] = $userId;
}

if ($filterAudience !== '' && array_key_exists($filterAudience, $targetRoles)) {
    $where[] = 'a.target_role=?';
    $types .= 's';
    $params[] = $filterAudience;
}
if ($filterStatus !== '' && in_array($filterStatus, $statusOptions, true) && $role !== 'student') {
    $where[] = 'a.status=?';
    $types .= 's';
    $params[] = $filterStatus;
}
if ($viewId > 0) {
    $where[] = 'a.id=?';
    $types .= 'i';
    $params[] = $viewId;
}

$sql = "SELECT a.*, u.full_name AS posted_by_name, c.course_code, sec.section_name
        FROM announcements a
        LEFT JOIN users u ON u.id=a.posted_by
        LEFT JOIN courses c ON c.id=a.course_id
        LEFT JOIN sections sec ON sec.id=a.section_id";
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY a.created_at DESC';
$announcements = prepared_query($conn, $sql, $types, $params)->get_result();

$courses = $conn->query("SELECT * FROM courses ORDER BY course_code");
$sections = $conn->query("SELECT sec.*, c.course_code FROM sections sec LEFT JOIN courses c ON c.id=sec.course_id ORDER BY c.course_code, sec.year_level, sec.section_name");

include __DIR__ . '/header.php';
include __DIR__ . '/sidebar.php';
include __DIR__ . '/navbar.php';
?>
<div class="page-title">
    <h1>Announcement Center</h1>
    <p>Post announcements and automatically send real notification badges to the selected audience.</p>
</div>

<?php if ($canManage): ?>
<div class="glass-card content-card mb-4">
    <h5><?= $edit ? 'Edit Announcement' : 'Create Announcement' ?></h5>
    <form method="POST" class="row g-3">
        <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
        <div class="col-md-6">
            <label>Announcement Title</label>
            <input name="title" class="form-control" required value="<?= e($edit['title'] ?? '') ?>" placeholder="Example: Exam schedule released">
        </div>
        <div class="col-md-3">
            <label>Audience</label>
            <select name="target_role" class="form-select" id="targetRoleSelect">
                <?php foreach ($targetRoles as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= (($edit['target_role'] ?? 'all') === $value) ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label>Status</label>
            <select name="status" class="form-select">
                <?php foreach ($statusOptions as $st): ?>
                    <option value="<?= e($st) ?>" <?= (($edit['status'] ?? 'Published') === $st) ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4 audience-filter">
            <label>Specific Course <small class="text-muted">students only</small></label>
            <select name="course_id" class="form-select">
                <option value="">All Courses</option>
                <?php while ($c = $courses->fetch_assoc()): ?>
                    <option value="<?= $c['id'] ?>" <?= (($edit['course_id'] ?? '') == $c['id']) ? 'selected' : '' ?>><?= e($c['course_code'] . ' - ' . $c['course_name']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-md-4 audience-filter">
            <label>Specific Year Level <small class="text-muted">students only</small></label>
            <select name="year_level" class="form-select">
                <?php foreach ($yearLevels as $year): ?>
                    <option value="<?= e($year) ?>" <?= (($edit['year_level'] ?? '') === $year) ? 'selected' : '' ?>><?= $year === '' ? 'All Year Levels' : e($year) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4 audience-filter">
            <label>Specific Section <small class="text-muted">students only</small></label>
            <select name="section_id" class="form-select">
                <option value="">All Sections</option>
                <?php while ($sec = $sections->fetch_assoc()): ?>
                    <option value="<?= $sec['id'] ?>" <?= (($edit['section_id'] ?? '') == $sec['id']) ? 'selected' : '' ?>><?= e($sec['course_code'] . ' - ' . $sec['year_level'] . ' ' . $sec['section_name']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-md-12">
            <label>Message</label>
            <textarea name="message" class="form-control" rows="4" required placeholder="Write the full announcement here..."><?= e($edit['message'] ?? '') ?></textarea>
        </div>
        <div class="col-md-12">
            <button name="save_announcement" class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Save Announcement</button>
            <?php if ($edit): ?><a class="btn btn-secondary" href="<?= e(basename($_SERVER['PHP_SELF'])) ?>">Cancel</a><?php endif; ?>
            <span class="text-muted ms-2 small">Published announcements create notifications automatically.</span>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="glass-card content-card" id="announcementPrint">
    <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
        <div>
            <h5>Announcement List</h5>
            <p class="text-muted mb-0 small">Unread notification count is shown in the bell icon.</p>
        </div>
        <button class="btn btn-outline-primary no-print" onclick="printArea('announcementPrint')"><i class="fa-solid fa-print"></i> Print</button>
    </div>
    <form method="GET" class="row g-2 mb-3 no-print">
        <div class="col-md-5">
            <select name="audience" class="form-select">
                <option value="">All Audiences</option>
                <?php foreach ($targetRoles as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $filterAudience === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($role !== 'student'): ?>
        <div class="col-md-4">
            <select name="status" class="form-select">
                <option value="">All Status</option>
                <?php foreach ($statusOptions as $st): ?>
                    <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="col-md-3"><button class="btn btn-primary w-100">Filter</button></div>
    </form>

    <?php if ($announcements->num_rows === 0): ?>
        <div class="empty-state"><i class="fa-solid fa-bullhorn"></i><h5>No announcements found</h5><p>Post an announcement to start sending notifications.</p></div>
    <?php else: ?>
        <div class="announcement-list">
            <?php while ($a = $announcements->fetch_assoc()): ?>
                <div class="announcement-card <?= $viewId === (int)$a['id'] ? 'highlight' : '' ?>">
                    <div class="announcement-icon"><i class="fa-solid fa-bullhorn"></i></div>
                    <div class="announcement-body">
                        <div class="d-flex justify-content-between flex-wrap gap-2">
                            <h5><?= e($a['title']) ?></h5>
                            <span class="status-pill status-<?= strtolower(e($a['status'])) ?>"><?= e($a['status']) ?></span>
                        </div>
                        <p><?= nl2br(e($a['message'])) ?></p>
                        <div class="announcement-meta">
                            <span><i class="fa-solid fa-users"></i> <?= e(announcement_audience_label($a)) ?></span>
                            <span><i class="fa-solid fa-user"></i> <?= e($a['posted_by_name'] ?? 'Unknown') ?></span>
                            <span><i class="fa-solid fa-clock"></i> <?= e($a['created_at']) ?></span>
                        </div>
                    </div>
                    <?php if ($canManage && ($role === 'admin' || (int)$a['posted_by'] === $userId)): ?>
                        <div class="announcement-actions no-print">
                            <a class="btn btn-sm btn-outline-primary" href="?edit=<?= $a['id'] ?>">Edit</a>
                            <a class="btn btn-sm btn-outline-danger" data-confirm-delete href="?delete=<?= $a['id'] ?>">Delete</a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const select = document.getElementById('targetRoleSelect');
    const filters = document.querySelectorAll('.audience-filter');
    function updateFilters() {
        const show = select && select.value === 'student';
        filters.forEach(item => item.style.display = show ? '' : 'none');
    }
    if (select) { select.addEventListener('change', updateFilters); updateFilters(); }
});
</script>
<?php include __DIR__ . '/footer.php'; ?>

<?php
$page_title = $page_title ?? 'Activity Submissions';
$active_page = 'submissions';
$role = $_SESSION['role'] ?? '';
$teacherId = $role === 'teacher' ? get_teacher_id($conn) : null;
require_once __DIR__ . '/export_helpers.php';

if (isset($_POST['check_submission'])) {
    $submissionId = (int)($_POST['submission_id'] ?? 0);
    $score = (float)($_POST['score'] ?? 0);
    $maxScore = (float)($_POST['max_score'] ?? 100);
    $feedback = trim($_POST['feedback'] ?? '');

    if ($score < 0) $score = 0;
    if ($maxScore <= 0) $maxScore = 100;
    if ($score > $maxScore) $score = $maxScore;

    if ($role === 'teacher') {
        $allowed = prepared_query($conn,
            "SELECT s.id FROM activity_submissions s INNER JOIN activities a ON a.id=s.activity_id WHERE s.id=? AND a.teacher_id=? LIMIT 1",
            "ii", [$submissionId, $teacherId]
        )->get_result()->fetch_assoc();
        if (!$allowed) {
            set_flash('error', 'You cannot check this submission.');
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }
    }

    prepared_query($conn,
        "UPDATE activity_submissions SET status='Checked', score=?, max_score=?, feedback=?, checked_at=NOW(), checked_by=? WHERE id=?",
        "ddsii", [$score, $maxScore, $feedback, $_SESSION['user_id'], $submissionId]
    );
    $checkedRow = prepared_query($conn, "SELECT student_id FROM activity_submissions WHERE id=?", "i", [$submissionId])->get_result()->fetch_assoc();
    if ($checkedRow) {
        notify_student_by_student_id($conn, (int)$checkedRow['student_id'], 'Activity Submission Checked', 'Your activity submission was checked. Score: '.$score.' / '.$maxScore, 'activities.php');
    }
    log_activity($conn, "Checked an activity submission");
    set_flash('success', 'Submission checked successfully and student notified.');
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$filterStatus = $_GET['status'] ?? '';
$filterActivity = $_GET['activity_id'] ?? '';
$filterCourse = $_GET['course_id'] ?? '';

$exportBase = APP_URL . '/' . ($role === 'teacher' ? 'teacher/export_reports.php' : 'admin/export_reports.php');
$exportParams = [
    'status' => $filterStatus,
    'activity_id' => $filterActivity,
    'course_id' => $filterCourse
];

$where = [];
$types = '';
$params = [];

if ($role === 'teacher') {
    $where[] = 'a.teacher_id=?';
    $types .= 'i';
    $params[] = $teacherId;
}
if ($filterActivity !== '') {
    $where[] = 'a.id=?';
    $types .= 'i';
    $params[] = (int)$filterActivity;
}
if ($filterCourse !== '') {
    $where[] = 'sub.course_id=?';
    $types .= 'i';
    $params[] = (int)$filterCourse;
}
if ($filterStatus !== '') {
    if ($filterStatus === 'Not Submitted') {
        $where[] = 's.id IS NULL';
    } else {
        $where[] = 's.status=?';
        $types .= 's';
        $params[] = $filterStatus;
    }
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT
            a.id AS activity_id, a.title, a.deadline, a.status AS activity_status,
            sub.subject_code, sub.subject_name, c.course_code, c.course_name,
            st.id AS student_db_id, st.student_id AS school_id, st.first_name, st.last_name, st.year_level, sec.section_name,
            s.id AS submission_id, s.status AS submission_status, s.file_path, s.original_filename, s.comment, s.submitted_at,
            s.score, s.max_score, s.feedback, s.checked_at
        FROM activities a
        INNER JOIN subjects sub ON sub.id = a.subject_id
        LEFT JOIN courses c ON c.id = sub.course_id
        LEFT JOIN students st ON st.course_id = sub.course_id
        LEFT JOIN sections sec ON sec.id = st.section_id
        LEFT JOIN activity_submissions s ON s.activity_id = a.id AND s.student_id = st.id
        $whereSql
        ORDER BY a.deadline ASC, st.last_name ASC";

$rows = prepared_query($conn, $sql, $types, $params)->get_result();
$activitiesForFilter = $role === 'teacher'
    ? prepared_query($conn, "SELECT id,title FROM activities WHERE teacher_id=? ORDER BY title", "i", [$teacherId])->get_result()
    : $conn->query("SELECT id,title FROM activities ORDER BY title");
$coursesForFilter = $conn->query("SELECT id, course_code, course_name FROM courses ORDER BY course_code");

$summarySql = "SELECT
    SUM(CASE WHEN s.id IS NOT NULL AND s.status IN ('Submitted','Late','Checked') THEN 1 ELSE 0 END) AS submitted_count,
    SUM(CASE WHEN s.status='Late' THEN 1 ELSE 0 END) AS late_count,
    SUM(CASE WHEN s.status='Checked' THEN 1 ELSE 0 END) AS checked_count,
    SUM(CASE WHEN s.id IS NULL THEN 1 ELSE 0 END) AS not_submitted_count
    FROM activities a
    INNER JOIN subjects sub ON sub.id=a.subject_id
    LEFT JOIN students st ON st.course_id=sub.course_id
    LEFT JOIN activity_submissions s ON s.activity_id=a.id AND s.student_id=st.id " . ($role === 'teacher' ? "WHERE a.teacher_id=".(int)$teacherId : "");
$summary = $conn->query($summarySql)->fetch_assoc();

include __DIR__.'/header.php';
include __DIR__.'/sidebar.php';
include __DIR__.'/navbar.php';
?>
<div class="page-title">
    <h1>Activity Submissions</h1>
    <p>View uploaded student files, check submissions, give scores, and add feedback.</p>
</div>

<div class="stat-grid mb-4">
    <div class="stat-card"><div class="stat-icon"><i class="fa-solid fa-upload"></i></div><span>Submitted</span><h2><?= (int)($summary['submitted_count'] ?? 0) ?></h2></div>
    <div class="stat-card"><div class="stat-icon"><i class="fa-solid fa-clock"></i></div><span>Late</span><h2><?= (int)($summary['late_count'] ?? 0) ?></h2></div>
    <div class="stat-card"><div class="stat-icon"><i class="fa-solid fa-circle-check"></i></div><span>Checked</span><h2><?= (int)($summary['checked_count'] ?? 0) ?></h2></div>
    <div class="stat-card"><div class="stat-icon"><i class="fa-solid fa-circle-xmark"></i></div><span>Not Submitted</span><h2><?= (int)($summary['not_submitted_count'] ?? 0) ?></h2></div>
</div>

<div class="glass-card content-card" id="submissionsPrint">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h5 class="mb-0">Submission Records</h5>
        <div class="export-actions no-print">
            <button class="btn btn-outline-primary" onclick="printArea('submissionsPrint')"><i class="fa-solid fa-print me-2"></i>Print</button>
            <a class="btn btn-outline-danger" target="_blank" href="<?= e(export_link($exportBase, 'submissions', 'pdf', $exportParams)) ?>"><i class="fa-solid fa-file-pdf me-2"></i>PDF</a>
            <a class="btn btn-outline-success" href="<?= e(export_link($exportBase, 'submissions', 'excel', $exportParams)) ?>"><i class="fa-solid fa-file-excel me-2"></i>Excel</a>
            <a class="btn btn-outline-secondary" href="<?= e(export_link($exportBase, 'submissions', 'csv', $exportParams)) ?>"><i class="fa-solid fa-file-csv me-2"></i>CSV</a>
        </div>
    </div>

    <form method="GET" class="row g-2 mb-3 no-print">
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">All Submission Status</option>
                <?php foreach(['Not Submitted','Submitted','Late','Checked'] as $stOpt): ?>
                    <option value="<?= e($stOpt) ?>" <?= $filterStatus===$stOpt?'selected':'' ?>><?= e($stOpt) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="activity_id" class="form-select">
                <option value="">All Activities</option>
                <?php while($af = $activitiesForFilter->fetch_assoc()): ?>
                    <option value="<?= (int)$af['id'] ?>" <?= $filterActivity==$af['id']?'selected':'' ?>><?= e($af['title']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="course_id" class="form-select">
                <option value="">All Courses</option>
                <?php while($cf = $coursesForFilter->fetch_assoc()): ?>
                    <option value="<?= (int)$cf['id'] ?>" <?= $filterCourse==$cf['id']?'selected':'' ?>><?= e($cf['course_code'].' - '.$cf['course_name']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-md-3"><button class="btn btn-primary w-100">Filter</button></div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Activity</th>
                    <th>Student</th>
                    <th>Course / Section</th>
                    <th>Status</th>
                    <th>File / Comment</th>
                    <th>Score / Feedback</th>
                    <th class="no-print">Check</th>
                </tr>
            </thead>
            <tbody>
            <?php while($r = $rows->fetch_assoc()):
                $subStatus = $r['submission_status'] ?: 'Not Submitted';
            ?>
                <tr>
                    <td>
                        <strong><?= e($r['title']) ?></strong>
                        <div class="small text-muted"><?= e($r['subject_code'].' '.$r['subject_name']) ?></div>
                        <div class="small text-muted">Deadline: <?= e($r['deadline']) ?></div>
                    </td>
                    <td>
                        <strong><?= e($r['last_name'].', '.$r['first_name']) ?></strong>
                        <div class="small text-muted"><?= e($r['school_id']) ?></div>
                    </td>
                    <td><?= e($r['course_code'].' / '.$r['year_level'].' - '.$r['section_name']) ?></td>
                    <td><span class="status-pill <?= e(submission_status_class($subStatus)) ?>"><?= e($subStatus) ?></span></td>
                    <td>
                        <?php if($r['file_path']): ?>
                            <a href="<?= APP_URL . '/' . e($r['file_path']) ?>" target="_blank"><i class="fa-solid fa-download"></i> <?= e($r['original_filename'] ?: 'Download File') ?></a>
                            <div class="small text-muted">Submitted: <?= e($r['submitted_at']) ?></div>
                            <?php if($r['comment']): ?><div class="small mt-1">“<?= e($r['comment']) ?>”</div><?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted">No file yet</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if($r['score'] !== null): ?>
                            <strong><?= e($r['score']) ?> / <?= e($r['max_score']) ?></strong>
                            <div class="small text-muted">Checked: <?= e($r['checked_at']) ?></div>
                            <?php if($r['feedback']): ?><div class="small mt-1"><?= e($r['feedback']) ?></div><?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted">Unchecked</span>
                        <?php endif; ?>
                    </td>
                    <td class="no-print">
                        <?php if($r['submission_id']): ?>
                            <button class="btn btn-sm btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#checkBox<?= (int)$r['submission_id'] ?>">Check</button>
                        <?php else: ?>
                            <span class="text-muted">Waiting</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php if($r['submission_id']): ?>
                <tr class="collapse-row no-print">
                    <td colspan="7" class="p-0">
                        <div class="collapse" id="checkBox<?= (int)$r['submission_id'] ?>">
                            <form method="POST" class="submission-box">
                                <input type="hidden" name="submission_id" value="<?= (int)$r['submission_id'] ?>">
                                <div class="row g-3 align-items-end">
                                    <div class="col-md-2">
                                        <label class="form-label">Score</label>
                                        <input type="number" step="0.01" min="0" name="score" class="form-control" value="<?= e($r['score'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Max Score</label>
                                        <input type="number" step="0.01" min="1" name="max_score" class="form-control" value="<?= e($r['max_score'] ?? 100) ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Feedback</label>
                                        <input type="text" name="feedback" class="form-control" value="<?= e($r['feedback'] ?? '') ?>" placeholder="Good work! Please improve...">
                                    </div>
                                    <div class="col-md-2">
                                        <button name="check_submission" class="btn btn-primary w-100"><i class="fa-solid fa-check"></i> Save</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__.'/footer.php'; ?>

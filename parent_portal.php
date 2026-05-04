<?php
require_once __DIR__ . '/includes/auth.php';
$page_title = 'Parent Portal';
$error = '';
$student = null;
$grades = $attendance = $activities = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentNo = trim($_POST['student_id'] ?? '');
    $accessCode = trim($_POST['access_code'] ?? '');

    if ($studentNo === '' || $accessCode === '') {
        $error = 'Please enter Student ID and Parent Access Code.';
    } elseif (!table_exists($conn, 'parent_guardians')) {
        $error = 'Parent Portal database is not active yet. Please ask admin to run Database Update.';
    } else {
        $stmt = prepared_query(
            $conn,
            "SELECT s.*, c.course_code, c.course_name, sec.section_name, pg.parent_name, pg.relationship
             FROM parent_guardians pg
             INNER JOIN students s ON s.id=pg.student_id
             LEFT JOIN courses c ON c.id=s.course_id
             LEFT JOIN sections sec ON sec.id=s.section_id
             WHERE s.student_id=? AND pg.access_code=? LIMIT 1",
            "ss",
            [$studentNo, $accessCode]
        );
        $student = $stmt->get_result()->fetch_assoc();
        if (!$student) {
            $error = 'Invalid Student ID or Parent Access Code.';
        } else {
            prepared_query($conn, "INSERT INTO parent_access_logs (student_id, parent_name, action) VALUES (?, ?, ?)", "iss", [(int)$student['id'], $student['parent_name'], 'Viewed parent portal']);
            $grades = prepared_query(
                $conn,
                "SELECT g.*, sub.subject_code, sub.subject_name FROM grades g LEFT JOIN subjects sub ON sub.id=g.subject_id WHERE g.student_id=? ORDER BY sub.subject_code",
                "i",
                [(int)$student['id']]
            )->get_result();
            $attendance = prepared_query(
                $conn,
                "SELECT * FROM attendance WHERE student_id=? ORDER BY attendance_date DESC LIMIT 30",
                "i",
                [(int)$student['id']]
            )->get_result();
            $activities = prepared_query(
                $conn,
                "SELECT a.title, a.deadline, a.status AS activity_status, sub.subject_code, sb.status AS submission_status, sb.score, sb.max_score, sb.feedback
                 FROM activities a
                 LEFT JOIN subjects sub ON sub.id=a.subject_id
                 LEFT JOIN activity_submissions sb ON sb.activity_id=a.id AND sb.student_id=?
                 WHERE sub.course_id=?
                 ORDER BY a.deadline DESC LIMIT 20",
                "ii",
                [(int)$student['id'], (int)$student['course_id']]
            )->get_result();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Portal | SmartSMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="parent-page">
    <div class="parent-shell">
        <div class="parent-hero">
            <div class="login-logo"><i class="fa-solid fa-user-shield"></i></div>
            <h1>Parent Portal</h1>
            <p>View your student's grades, attendance, activities, and teacher feedback using your access code.</p>
            <a href="<?= APP_URL ?>/login.php" class="btn btn-light mt-3"><i class="fa-solid fa-arrow-left me-2"></i>Back to Login</a>
        </div>
        <div class="parent-content">
            <?php if (!$student): ?>
                <h2 class="fw-bold">Student Academic Viewer</h2>
                <p class="text-muted">Use the sample account below after running Database Update.</p>
                <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                <form method="POST" class="mt-3">
                    <label class="form-label">Student ID</label>
                    <input type="text" name="student_id" class="form-control mb-3" value="<?= e($_POST['student_id'] ?? 'STU-2026-001') ?>" required>
                    <label class="form-label">Parent Access Code</label>
                    <input type="password" name="access_code" class="form-control mb-3" placeholder="PARENT123" required>
                    <button class="btn btn-primary w-100 py-3"><i class="fa-solid fa-eye me-2"></i>View Student Record</button>
                </form>
                <div class="alert alert-info mt-3 mb-0"><strong>Sample:</strong> Student ID <code>STU-2026-001</code>, Access Code <code>PARENT123</code></div>
            <?php else: ?>
                <div class="d-flex flex-wrap gap-3 align-items-center justify-content-between mb-4">
                    <div class="d-flex align-items-center gap-3">
                        <img src="<?= avatar_url($student['profile_photo'] ?? '') ?>" class="parent-student-photo" alt="Student">
                        <div>
                            <h2 class="mb-0"><?= e(trim($student['first_name'].' '.$student['middle_name'].' '.$student['last_name'])) ?></h2>
                            <small class="text-muted"><?= e($student['student_id']) ?> • <?= e($student['course_code'].' / '.$student['year_level'].' / '.$student['section_name']) ?></small>
                            <div><span class="badge-soft">Parent: <?= e($student['parent_name']) ?> (<?= e($student['relationship']) ?>)</span></div>
                        </div>
                    </div>
                    <button class="btn btn-outline-primary" onclick="window.print()"><i class="fa-solid fa-print me-2"></i>Print</button>
                </div>

                <ul class="nav nav-pills mb-3" id="parentTabs" role="tablist">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#grades">Grades</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#attendance">Attendance</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#activities">Activities</button></li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="grades">
                        <div class="table-responsive"><table class="table"><thead><tr><th>Subject</th><th>Activity</th><th>Quiz</th><th>Exam</th><th>Final</th><th>Remarks</th></tr></thead><tbody><?php while($g=$grades->fetch_assoc()): ?><tr><td><?= e($g['subject_code'].' '.$g['subject_name']) ?></td><td><?= e($g['activity_score']) ?></td><td><?= e($g['quiz_score']) ?></td><td><?= e($g['exam_score']) ?></td><td><strong><?= e($g['final_grade']) ?></strong></td><td><?= e($g['remarks']) ?></td></tr><?php endwhile; ?></tbody></table></div>
                    </div>
                    <div class="tab-pane fade" id="attendance">
                        <div class="table-responsive"><table class="table"><thead><tr><th>Date</th><th>Status</th><th>Remarks</th></tr></thead><tbody><?php while($a=$attendance->fetch_assoc()): ?><tr><td><?= e($a['attendance_date']) ?></td><td><?= e($a['status']) ?></td><td><?= e($a['remarks']) ?></td></tr><?php endwhile; ?></tbody></table></div>
                    </div>
                    <div class="tab-pane fade" id="activities">
                        <div class="table-responsive"><table class="table"><thead><tr><th>Activity</th><th>Subject</th><th>Deadline</th><th>Submission</th><th>Score</th><th>Feedback</th></tr></thead><tbody><?php while($ac=$activities->fetch_assoc()): ?><tr><td><?= e($ac['title']) ?></td><td><?= e($ac['subject_code']) ?></td><td><?= e($ac['deadline']) ?></td><td><?= e($ac['submission_status'] ?: 'Not Submitted') ?></td><td><?= e(($ac['score'] ?? '-') . '/' . ($ac['max_score'] ?? '-')) ?></td><td><?= e($ac['feedback'] ?? '') ?></td></tr><?php endwhile; ?></tbody></table></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= APP_URL ?>/assets/js/script.js"></script>
</body>
</html>

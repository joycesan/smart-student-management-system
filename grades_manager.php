<?php
$page_title = $page_title ?? 'Grades';
$active_page = 'grades';

function grade_column_exists($conn, $column) {
    $column = $conn->real_escape_string((string)$column);
    $result = $conn->query("SHOW COLUMNS FROM `grades` LIKE '$column'");
    return $result && $result->num_rows > 0;
}

function ensure_advanced_grades_schema($conn) {
    if (!table_exists($conn, 'grades')) return;

    $columns = [
        'prelim_activity_score' => "ALTER TABLE grades ADD COLUMN prelim_activity_score DECIMAL(7,2) DEFAULT 0 AFTER exam_score",
        'prelim_activity_max' => "ALTER TABLE grades ADD COLUMN prelim_activity_max DECIMAL(7,2) DEFAULT 50 AFTER prelim_activity_score",
        'prelim_quiz_score' => "ALTER TABLE grades ADD COLUMN prelim_quiz_score DECIMAL(7,2) DEFAULT 0 AFTER prelim_activity_max",
        'prelim_quiz_max' => "ALTER TABLE grades ADD COLUMN prelim_quiz_max DECIMAL(7,2) DEFAULT 40 AFTER prelim_quiz_score",
        'prelim_exam_score' => "ALTER TABLE grades ADD COLUMN prelim_exam_score DECIMAL(7,2) DEFAULT 0 AFTER prelim_quiz_max",
        'prelim_exam_max' => "ALTER TABLE grades ADD COLUMN prelim_exam_max DECIMAL(7,2) DEFAULT 60 AFTER prelim_exam_score",
        'prelim_project_score' => "ALTER TABLE grades ADD COLUMN prelim_project_score DECIMAL(7,2) DEFAULT 0 AFTER prelim_exam_max",
        'prelim_project_max' => "ALTER TABLE grades ADD COLUMN prelim_project_max DECIMAL(7,2) DEFAULT 100 AFTER prelim_project_score",
        'prelim_grade' => "ALTER TABLE grades ADD COLUMN prelim_grade DECIMAL(5,2) DEFAULT 0 AFTER prelim_project_max",
        'midterm_activity_score' => "ALTER TABLE grades ADD COLUMN midterm_activity_score DECIMAL(7,2) DEFAULT 0 AFTER prelim_grade",
        'midterm_activity_max' => "ALTER TABLE grades ADD COLUMN midterm_activity_max DECIMAL(7,2) DEFAULT 50 AFTER midterm_activity_score",
        'midterm_quiz_score' => "ALTER TABLE grades ADD COLUMN midterm_quiz_score DECIMAL(7,2) DEFAULT 0 AFTER midterm_activity_max",
        'midterm_quiz_max' => "ALTER TABLE grades ADD COLUMN midterm_quiz_max DECIMAL(7,2) DEFAULT 40 AFTER midterm_quiz_score",
        'midterm_exam_score' => "ALTER TABLE grades ADD COLUMN midterm_exam_score DECIMAL(7,2) DEFAULT 0 AFTER midterm_quiz_max",
        'midterm_exam_max' => "ALTER TABLE grades ADD COLUMN midterm_exam_max DECIMAL(7,2) DEFAULT 60 AFTER midterm_exam_score",
        'midterm_project_score' => "ALTER TABLE grades ADD COLUMN midterm_project_score DECIMAL(7,2) DEFAULT 0 AFTER midterm_exam_max",
        'midterm_project_max' => "ALTER TABLE grades ADD COLUMN midterm_project_max DECIMAL(7,2) DEFAULT 100 AFTER midterm_project_score",
        'midterm_grade' => "ALTER TABLE grades ADD COLUMN midterm_grade DECIMAL(5,2) DEFAULT 0 AFTER midterm_project_max",
        'finalterm_activity_score' => "ALTER TABLE grades ADD COLUMN finalterm_activity_score DECIMAL(7,2) DEFAULT 0 AFTER midterm_grade",
        'finalterm_activity_max' => "ALTER TABLE grades ADD COLUMN finalterm_activity_max DECIMAL(7,2) DEFAULT 50 AFTER finalterm_activity_score",
        'finalterm_quiz_score' => "ALTER TABLE grades ADD COLUMN finalterm_quiz_score DECIMAL(7,2) DEFAULT 0 AFTER finalterm_activity_max",
        'finalterm_quiz_max' => "ALTER TABLE grades ADD COLUMN finalterm_quiz_max DECIMAL(7,2) DEFAULT 40 AFTER finalterm_quiz_score",
        'finalterm_exam_score' => "ALTER TABLE grades ADD COLUMN finalterm_exam_score DECIMAL(7,2) DEFAULT 0 AFTER finalterm_quiz_max",
        'finalterm_exam_max' => "ALTER TABLE grades ADD COLUMN finalterm_exam_max DECIMAL(7,2) DEFAULT 60 AFTER finalterm_exam_score",
        'finalterm_project_score' => "ALTER TABLE grades ADD COLUMN finalterm_project_score DECIMAL(7,2) DEFAULT 0 AFTER finalterm_exam_max",
        'finalterm_project_max' => "ALTER TABLE grades ADD COLUMN finalterm_project_max DECIMAL(7,2) DEFAULT 100 AFTER finalterm_project_score",
        'finalterm_grade' => "ALTER TABLE grades ADD COLUMN finalterm_grade DECIMAL(5,2) DEFAULT 0 AFTER finalterm_project_max"
    ];

    $added = false;
    foreach ($columns as $column => $sql) {
        if (!grade_column_exists($conn, $column)) {
            @$conn->query($sql);
            $added = true;
        }
    }

    if ($added) {
        // Convert existing old grades into the new score-over-max format so old records still display properly.
        @$conn->query("UPDATE grades SET
            prelim_activity_score = ROUND(activity_score * 0.50, 2), prelim_activity_max = 50,
            prelim_quiz_score = ROUND(quiz_score * 0.40, 2), prelim_quiz_max = 40,
            prelim_exam_score = ROUND(exam_score * 0.60, 2), prelim_exam_max = 60,
            prelim_project_score = activity_score, prelim_project_max = 100,
            midterm_activity_score = ROUND(activity_score * 0.50, 2), midterm_activity_max = 50,
            midterm_quiz_score = ROUND(quiz_score * 0.40, 2), midterm_quiz_max = 40,
            midterm_exam_score = ROUND(exam_score * 0.60, 2), midterm_exam_max = 60,
            midterm_project_score = activity_score, midterm_project_max = 100,
            finalterm_activity_score = ROUND(activity_score * 0.50, 2), finalterm_activity_max = 50,
            finalterm_quiz_score = ROUND(quiz_score * 0.40, 2), finalterm_quiz_max = 40,
            finalterm_exam_score = ROUND(exam_score * 0.60, 2), finalterm_exam_max = 60,
            finalterm_project_score = activity_score, finalterm_project_max = 100
            WHERE prelim_activity_max IS NULL OR prelim_activity_max = 0 OR prelim_grade = 0");
        @$conn->query("UPDATE grades SET
            prelim_grade = ROUND(((prelim_activity_score / NULLIF(prelim_activity_max,0)) * 100 * .20) + ((prelim_quiz_score / NULLIF(prelim_quiz_max,0)) * 100 * .20) + ((prelim_exam_score / NULLIF(prelim_exam_max,0)) * 100 * .40) + ((prelim_project_score / NULLIF(prelim_project_max,0)) * 100 * .20), 2),
            midterm_grade = ROUND(((midterm_activity_score / NULLIF(midterm_activity_max,0)) * 100 * .20) + ((midterm_quiz_score / NULLIF(midterm_quiz_max,0)) * 100 * .20) + ((midterm_exam_score / NULLIF(midterm_exam_max,0)) * 100 * .40) + ((midterm_project_score / NULLIF(midterm_project_max,0)) * 100 * .20), 2),
            finalterm_grade = ROUND(((finalterm_activity_score / NULLIF(finalterm_activity_max,0)) * 100 * .20) + ((finalterm_quiz_score / NULLIF(finalterm_quiz_max,0)) * 100 * .20) + ((finalterm_exam_score / NULLIF(finalterm_exam_max,0)) * 100 * .40) + ((finalterm_project_score / NULLIF(finalterm_project_max,0)) * 100 * .20), 2)
        ");
        @$conn->query("UPDATE grades SET final_grade = ROUND((prelim_grade * .30) + (midterm_grade * .30) + (finalterm_grade * .40), 2), remarks = IF(ROUND((prelim_grade * .30) + (midterm_grade * .30) + (finalterm_grade * .40), 2) >= 75, 'Passed', 'Failed')");
    }
}

function score_percent($score, $max) {
    $score = (float)$score;
    $max = (float)$max;
    if ($max <= 0) return 0;
    return ($score / $max) * 100;
}

function term_grade($termData) {
    // Component weights inside each term.
    $activity = score_percent($termData['activity_score'], $termData['activity_max']);
    $quiz = score_percent($termData['quiz_score'], $termData['quiz_max']);
    $exam = score_percent($termData['exam_score'], $termData['exam_max']);
    $project = score_percent($termData['project_score'], $termData['project_max']);
    return round(($activity * .20) + ($quiz * .20) + ($exam * .40) + ($project * .20), 2);
}

function posted_decimal($name, $default = 0) {
    return isset($_POST[$name]) && $_POST[$name] !== '' ? (float)$_POST[$name] : (float)$default;
}

function term_from_post($prefix) {
    return [
        'activity_score' => posted_decimal($prefix . '_activity_score'),
        'activity_max' => posted_decimal($prefix . '_activity_max', 50),
        'quiz_score' => posted_decimal($prefix . '_quiz_score'),
        'quiz_max' => posted_decimal($prefix . '_quiz_max', 40),
        'exam_score' => posted_decimal($prefix . '_exam_score'),
        'exam_max' => posted_decimal($prefix . '_exam_max', 60),
        'project_score' => posted_decimal($prefix . '_project_score'),
        'project_max' => posted_decimal($prefix . '_project_max', 100),
    ];
}

function validate_term_scores($label, $termData, &$errors) {
    $components = ['activity' => 'Activity', 'quiz' => 'Quiz', 'exam' => 'Exam', 'project' => 'Project'];
    foreach ($components as $key => $name) {
        $score = (float)$termData[$key . '_score'];
        $max = (float)$termData[$key . '_max'];
        if ($score < 0 || $max < 0) {
            $errors[] = "$label $name score and over value cannot be negative.";
        }
        if ($max <= 0) {
            $errors[] = "$label $name over value must be greater than 0.";
        }
        if ($max > 0 && $score > $max) {
            $errors[] = "$label $name score cannot be higher than over value ($score / $max).";
        }
    }
}

function score_over($score, $max) {
    return number_format((float)$score, 2) . ' / ' . number_format((float)$max, 2);
}

ensure_advanced_grades_schema($conn);
$teacherId = get_teacher_id($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_grade'])) {
    $student_id = (int)$_POST['student_id'];
    $subject_id = (int)$_POST['subject_id'];

    $prelim = term_from_post('prelim');
    $midterm = term_from_post('midterm');
    $finalterm = term_from_post('finalterm');

    $errors = [];
    validate_term_scores('Prelim', $prelim, $errors);
    validate_term_scores('Midterm', $midterm, $errors);
    validate_term_scores('Finals', $finalterm, $errors);

    if ($errors) {
        set_flash('error', implode(' ', $errors));
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    $prelimGrade = term_grade($prelim);
    $midtermGrade = term_grade($midterm);
    $finaltermGrade = term_grade($finalterm);
    $final = round(($prelimGrade * .30) + ($midtermGrade * .30) + ($finaltermGrade * .40), 2);
    $remarks = $final >= 75 ? 'Passed' : 'Failed';

    // Keep old columns updated so dashboard, reports, and ranking still work.
    $legacyActivity = round((score_percent($prelim['activity_score'], $prelim['activity_max']) * .30) + (score_percent($midterm['activity_score'], $midterm['activity_max']) * .30) + (score_percent($finalterm['activity_score'], $finalterm['activity_max']) * .40), 2);
    $legacyQuiz = round((score_percent($prelim['quiz_score'], $prelim['quiz_max']) * .30) + (score_percent($midterm['quiz_score'], $midterm['quiz_max']) * .30) + (score_percent($finalterm['quiz_score'], $finalterm['quiz_max']) * .40), 2);
    $legacyExam = round((score_percent($prelim['exam_score'], $prelim['exam_max']) * .30) + (score_percent($midterm['exam_score'], $midterm['exam_max']) * .30) + (score_percent($finalterm['exam_score'], $finalterm['exam_max']) * .40), 2);

    $fields = [
        'student_id','subject_id','teacher_id',
        'prelim_activity_score','prelim_activity_max','prelim_quiz_score','prelim_quiz_max','prelim_exam_score','prelim_exam_max','prelim_project_score','prelim_project_max','prelim_grade',
        'midterm_activity_score','midterm_activity_max','midterm_quiz_score','midterm_quiz_max','midterm_exam_score','midterm_exam_max','midterm_project_score','midterm_project_max','midterm_grade',
        'finalterm_activity_score','finalterm_activity_max','finalterm_quiz_score','finalterm_quiz_max','finalterm_exam_score','finalterm_exam_max','finalterm_project_score','finalterm_project_max','finalterm_grade',
        'activity_score','quiz_score','exam_score','final_grade','remarks'
    ];

    $values = [
        $student_id, $subject_id, $teacherId,
        $prelim['activity_score'], $prelim['activity_max'], $prelim['quiz_score'], $prelim['quiz_max'], $prelim['exam_score'], $prelim['exam_max'], $prelim['project_score'], $prelim['project_max'], $prelimGrade,
        $midterm['activity_score'], $midterm['activity_max'], $midterm['quiz_score'], $midterm['quiz_max'], $midterm['exam_score'], $midterm['exam_max'], $midterm['project_score'], $midterm['project_max'], $midtermGrade,
        $finalterm['activity_score'], $finalterm['activity_max'], $finalterm['quiz_score'], $finalterm['quiz_max'], $finalterm['exam_score'], $finalterm['exam_max'], $finalterm['project_score'], $finalterm['project_max'], $finaltermGrade,
        $legacyActivity, $legacyQuiz, $legacyExam, $final, $remarks
    ];

    $placeholders = implode(',', array_fill(0, count($fields), '?'));
    $updates = [];
    foreach ($fields as $field) {
        if (!in_array($field, ['student_id', 'subject_id'])) {
            $updates[] = "$field=VALUES($field)";
        }
    }
    $updates[] = "updated_at=NOW()";

    $types = 'iii' . str_repeat('d', 31) . 's';
    prepared_query(
        $conn,
        "INSERT INTO grades (" . implode(',', $fields) . ") VALUES ($placeholders) ON DUPLICATE KEY UPDATE " . implode(', ', $updates),
        $types,
        $values
    );

    notify_student_by_student_id($conn, $student_id, 'Grade Updated', 'Your grade was updated. Final grade: ' . $final . ' - ' . $remarks, 'grades.php');
    log_activity($conn, 'Saved advanced grade with Prelim, Midterm, and Finals');
    set_flash('success', 'Advanced grade saved and computed successfully');
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$students = $conn->query("SELECT s.*, c.course_code FROM students s LEFT JOIN courses c ON c.id=s.course_id ORDER BY s.last_name");
$subjects = $conn->query("SELECT sub.*, c.course_code FROM subjects sub LEFT JOIN courses c ON c.id=sub.course_id ORDER BY c.course_code, sub.subject_code");
$filterSubject = $_GET['subject_id'] ?? '';
$filterCourse = $_GET['course_id'] ?? '';
$courses = $conn->query("SELECT * FROM courses ORDER BY course_code");
$where = [];
$types = '';
$params = [];
if ($filterSubject !== '') { $where[] = 'g.subject_id=?'; $types .= 'i'; $params[] = (int)$filterSubject; }
if ($filterCourse !== '') { $where[] = 's.course_id=?'; $types .= 'i'; $params[] = (int)$filterCourse; }
if ($_SESSION['role'] === 'teacher') { $where[] = '(g.teacher_id <=> ?)'; $types .= 'i'; $params[] = $teacherId; }
$sql = "SELECT g.*, s.student_id, s.first_name, s.last_name, c.course_code, sub.subject_code, sub.subject_name
        FROM grades g
        LEFT JOIN students s ON s.id=g.student_id
        LEFT JOIN courses c ON c.id=s.course_id
        LEFT JOIN subjects sub ON sub.id=g.subject_id" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . "
        ORDER BY s.last_name, sub.subject_code";
$grades = prepared_query($conn, $sql, $types, $params)->get_result();

include __DIR__ . '/header.php';
include __DIR__ . '/sidebar.php';
include __DIR__ . '/navbar.php';
?>
<div class="page-title">
    <h1>Advanced Grading System</h1>
    <p>Encode Prelim, Midterm, and Finals using score-over-max format like 45/50, exam 55/60, and project 90/100.</p>
</div>

<div class="glass-card content-card mb-4">
    <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
        <div>
            <h5>Add / Edit Advanced Grade</h5>
            <small class="text-muted">Formula: each term = Activity 20% + Quiz 20% + Exam 40% + Project 20%. Final Grade = Prelim 30% + Midterm 30% + Finals 40%.</small>
        </div>
        <span class="badge-soft">Auto-computation enabled</span>
    </div>

    <form method="POST" class="advanced-grade-form">
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label>Student</label>
                <select name="student_id" class="form-select" required>
                    <?php while($s=$students->fetch_assoc()): ?>
                        <option value="<?= $s['id'] ?>"><?= e($s['student_id'].' - '.$s['first_name'].' '.$s['last_name'].' ('.$s['course_code'].')') ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label>Subject</label>
                <select name="subject_id" class="form-select" required>
                    <?php while($sub=$subjects->fetch_assoc()): ?>
                        <option value="<?= $sub['id'] ?>"><?= e($sub['course_code'].' - '.$sub['subject_code'].' '.$sub['subject_name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>

        <?php
        $termConfigs = [
            'prelim' => ['title' => 'Prelim', 'class' => 'term-prelim'],
            'midterm' => ['title' => 'Midterm', 'class' => 'term-midterm'],
            'finalterm' => ['title' => 'Finals', 'class' => 'term-finals']
        ];
        $components = [
            ['key' => 'activity', 'label' => 'Activity', 'weight' => '20%', 'max' => 50],
            ['key' => 'quiz', 'label' => 'Quiz', 'weight' => '20%', 'max' => 40],
            ['key' => 'exam', 'label' => 'Exam', 'weight' => '40%', 'max' => 60],
            ['key' => 'project', 'label' => 'Project', 'weight' => '20%', 'max' => 100],
        ];
        ?>
        <div class="row g-3">
            <?php foreach($termConfigs as $prefix => $config): ?>
                <div class="col-lg-4">
                    <div class="grade-term-card <?= e($config['class']) ?>">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h5 class="mb-0"><?= e($config['title']) ?></h5>
                            <span class="badge-soft"><span id="<?= e($prefix) ?>_preview">0.00</span></span>
                        </div>
                        <div class="grade-component-head">
                            <span>Component</span><span>Score</span><span>Over</span><span>Weight</span>
                        </div>
                        <?php foreach($components as $component): ?>
                            <div class="grade-component-row">
                                <label><?= e($component['label']) ?></label>
                                <input type="number" step="0.01" min="0" name="<?= e($prefix.'_'.$component['key'].'_score') ?>" class="form-control grade-input score-input" data-term="<?= e($prefix) ?>" data-component="<?= e($component['key']) ?>" value="0" required>
                                <input type="number" step="0.01" min="1" name="<?= e($prefix.'_'.$component['key'].'_max') ?>" class="form-control grade-input max-input" data-term="<?= e($prefix) ?>" data-component="<?= e($component['key']) ?>" value="<?= e($component['max']) ?>" required>
                                <strong><?= e($component['weight']) ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="grade-final-preview mt-3">
            <div>
                <small>Prelim 30%</small>
                <strong id="prelimFinalPreview">0.00</strong>
            </div>
            <div>
                <small>Midterm 30%</small>
                <strong id="midtermFinalPreview">0.00</strong>
            </div>
            <div>
                <small>Finals 40%</small>
                <strong id="finaltermFinalPreview">0.00</strong>
            </div>
            <div>
                <small>Final Grade</small>
                <strong id="overallFinalPreview">0.00 - Failed</strong>
            </div>
        </div>

        <div class="mt-3">
            <button name="save_grade" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i> Save Advanced Grade</button>
        </div>
    </form>
</div>

<div class="glass-card content-card" id="gradeReport">
    <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
        <div>
            <h5>Advanced Grade Report</h5>
            <small class="text-muted">Prelim, Midterm, Finals, final grade, and passed/failed remarks.</small>
        </div>
        <button class="btn btn-outline-primary no-print" onclick="printArea('gradeReport')"><i class="fa-solid fa-print me-1"></i> Print Grade Report</button>
    </div>
    <form method="GET" class="row g-2 mb-3 no-print">
        <div class="col-md-4">
            <select name="course_id" class="form-select">
                <option value="">All Courses</option>
                <?php while($c=$courses->fetch_assoc()): ?>
                    <option value="<?= $c['id'] ?>" <?= ($filterCourse==$c['id'])?'selected':'' ?>><?= e($c['course_code']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-md-4">
            <select name="subject_id" class="form-select">
                <option value="">All Subjects</option>
                <?php $subFilter=$conn->query("SELECT * FROM subjects ORDER BY subject_code"); while($sf=$subFilter->fetch_assoc()): ?>
                    <option value="<?= $sf['id'] ?>" <?= ($filterSubject==$sf['id'])?'selected':'' ?>><?= e($sf['subject_code'].' '.$sf['subject_name']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-md-4"><button class="btn btn-primary w-100">Filter</button></div>
    </form>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Student</th><th>Course</th><th>Subject</th><th>Prelim</th><th>Midterm</th><th>Finals</th><th>Final Grade</th><th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                <?php if($grades->num_rows === 0): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No grade records found.</td></tr>
                <?php endif; ?>
                <?php while($g=$grades->fetch_assoc()): ?>
                    <tr>
                        <td><?= e($g['student_id'].' - '.$g['first_name'].' '.$g['last_name']) ?></td>
                        <td><?= e($g['course_code']) ?></td>
                        <td><?= e($g['subject_code'].' '.$g['subject_name']) ?></td>
                        <td>
                            <strong><?= e($g['prelim_grade']) ?></strong><br>
                            <small><?= e(score_over($g['prelim_activity_score'], $g['prelim_activity_max'])) ?> act</small>
                        </td>
                        <td>
                            <strong><?= e($g['midterm_grade']) ?></strong><br>
                            <small><?= e(score_over($g['midterm_exam_score'], $g['midterm_exam_max'])) ?> exam</small>
                        </td>
                        <td>
                            <strong><?= e($g['finalterm_grade']) ?></strong><br>
                            <small><?= e(score_over($g['finalterm_project_score'], $g['finalterm_project_max'])) ?> project</small>
                        </td>
                        <td><strong><?= e($g['final_grade']) ?></strong></td>
                        <td><span class="badge-soft <?= $g['remarks']==='Passed'?'status-submitted':'status-not-submitted' ?>"><?= e($g['remarks']) ?></span></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
window.SMARTSMS_ADVANCED_GRADING = true;
</script>
<?php include __DIR__ . '/footer.php'; ?>

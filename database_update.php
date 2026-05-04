<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$page_title = 'Database Update';
$active_page = 'settings';
$messages = [];

function column_exists_update($conn, $table, $column) {
    $table = preg_replace('/[^A-Za-z0-9_]/', '', (string)$table);
    $column = $conn->real_escape_string((string)$column);
    if ($table === '' || $column === '') return false;
    $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    return $result && $result->num_rows > 0;
}

try {
    // Upgrade V3: Activity Submissions columns
    if (table_exists($conn, 'activity_submissions')) {
        @$conn->query("ALTER TABLE activity_submissions MODIFY status ENUM('Not Submitted','Submitted','Late','Checked') DEFAULT 'Not Submitted'");
        $columns = [
            'file_path' => "ALTER TABLE activity_submissions ADD COLUMN file_path VARCHAR(255) NULL AFTER status",
            'original_filename' => "ALTER TABLE activity_submissions ADD COLUMN original_filename VARCHAR(255) NULL AFTER file_path",
            'comment' => "ALTER TABLE activity_submissions ADD COLUMN comment TEXT NULL AFTER original_filename",
            'score' => "ALTER TABLE activity_submissions ADD COLUMN score DECIMAL(6,2) NULL AFTER comment",
            'max_score' => "ALTER TABLE activity_submissions ADD COLUMN max_score DECIMAL(6,2) NULL AFTER score",
            'feedback' => "ALTER TABLE activity_submissions ADD COLUMN feedback TEXT NULL AFTER max_score",
            'checked_at' => "ALTER TABLE activity_submissions ADD COLUMN checked_at DATETIME NULL AFTER submitted_at",
            'checked_by' => "ALTER TABLE activity_submissions ADD COLUMN checked_by INT NULL AFTER checked_at"
        ];
        foreach ($columns as $col => $sql) {
            if (!column_exists_update($conn, 'activity_submissions', $col)) { $conn->query($sql); $messages[] = "Added submission column: $col"; }
        }
        $messages[] = 'Checked Activity Submission columns.';
    }

    // Upgrade V4: Announcements and Real Notifications
    $conn->query("CREATE TABLE IF NOT EXISTS announcements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(180) NOT NULL,
        message TEXT NOT NULL,
        target_role ENUM('all','admin','teacher','student') DEFAULT 'all',
        course_id INT NULL,
        year_level VARCHAR(30) NULL,
        section_id INT NULL,
        status ENUM('Published','Draft') DEFAULT 'Published',
        posted_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL,
        FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE SET NULL,
        FOREIGN KEY (posted_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $conn->query("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        title VARCHAR(180) NOT NULL,
        message TEXT NOT NULL,
        link VARCHAR(255) NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_read (user_id, is_read),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $messages[] = 'Checked announcements and notifications tables.';

    $hasAnnouncement = $conn->query("SELECT COUNT(*) c FROM announcements")->fetch_assoc()['c'] ?? 0;
    if ((int)$hasAnnouncement === 0) {
        prepared_query($conn, "INSERT INTO announcements (title, message, target_role, status, posted_by) VALUES (?,?,?,?,?)", "ssssi", ['Welcome to SmartSMS Notification Center', 'Real notification center is now active.', 'all', 'Published', $_SESSION['user_id']]);
        $messages[] = 'Added sample announcement.';
    }

    // Upgrade V8: Parent Portal
    $conn->query("CREATE TABLE IF NOT EXISTS parent_guardians (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        parent_name VARCHAR(120) NOT NULL,
        relationship VARCHAR(60) DEFAULT 'Guardian',
        contact VARCHAR(50) NULL,
        email VARCHAR(120) NULL,
        access_code VARCHAR(50) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_parent_access (student_id, access_code),
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $conn->query("CREATE TABLE IF NOT EXISTS parent_access_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        parent_name VARCHAR(120) NOT NULL,
        action VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $hasParent = $conn->query("SELECT COUNT(*) c FROM parent_guardians")->fetch_assoc()['c'] ?? 0;
    if ((int)$hasParent === 0) {
        prepared_query($conn, "INSERT INTO parent_guardians (student_id, parent_name, relationship, contact, email, access_code) VALUES (?,?,?,?,?,?)", "isssss", [1, 'Juan Dela Cruz', 'Father', '09179999999', 'parent@gmail.com', 'PARENT123']);
        $messages[] = 'Added sample parent portal access: STU-2026-001 / PARENT123.';
    }
    $messages[] = 'Checked Parent Portal tables.';

    // Upgrade V10: Settings, QR LAN base URL, backup tracking
    $conn->query("CREATE TABLE IF NOT EXISTS system_settings (
        setting_key VARCHAR(80) PRIMARY KEY,
        setting_value TEXT NULL,
        description VARCHAR(255) NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $conn->query("CREATE TABLE IF NOT EXISTS system_backups (
        id INT AUTO_INCREMENT PRIMARY KEY,
        filename VARCHAR(255) NOT NULL,
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $settings = [
        ['base_url', '', 'Base URL used for QR code verification. Use LAN IP for cellphone scanning.'],
        ['school_name', 'Smart Student Management System', 'School/system name used in reports.'],
        ['school_address', 'Manaoag, Pangasinan', 'School address shown in settings/reports.']
    ];
    foreach ($settings as $set) {
        prepared_query($conn, "INSERT IGNORE INTO system_settings (setting_key, setting_value, description) VALUES (?, ?, ?)", "sss", $set);
    }
    $messages[] = 'Checked System Settings and Backup tables.';



    // Upgrade V11: Advanced Prelim, Midterm, Finals grading with score-over-max
    if (table_exists($conn, 'grades')) {
        $gradeColumns = [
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
        foreach ($gradeColumns as $col => $sql) {
            if (!column_exists_update($conn, 'grades', $col)) { $conn->query($sql); $messages[] = "Added advanced grade column: $col"; }
        }
        $conn->query("UPDATE grades SET
            prelim_activity_score = IF(prelim_activity_score=0, ROUND(activity_score * 0.50, 2), prelim_activity_score), prelim_activity_max = IF(prelim_activity_max=0, 50, prelim_activity_max),
            prelim_quiz_score = IF(prelim_quiz_score=0, ROUND(quiz_score * 0.40, 2), prelim_quiz_score), prelim_quiz_max = IF(prelim_quiz_max=0, 40, prelim_quiz_max),
            prelim_exam_score = IF(prelim_exam_score=0, ROUND(exam_score * 0.60, 2), prelim_exam_score), prelim_exam_max = IF(prelim_exam_max=0, 60, prelim_exam_max),
            prelim_project_score = IF(prelim_project_score=0, activity_score, prelim_project_score), prelim_project_max = IF(prelim_project_max=0, 100, prelim_project_max),
            midterm_activity_score = IF(midterm_activity_score=0, ROUND(activity_score * 0.50, 2), midterm_activity_score), midterm_activity_max = IF(midterm_activity_max=0, 50, midterm_activity_max),
            midterm_quiz_score = IF(midterm_quiz_score=0, ROUND(quiz_score * 0.40, 2), midterm_quiz_score), midterm_quiz_max = IF(midterm_quiz_max=0, 40, midterm_quiz_max),
            midterm_exam_score = IF(midterm_exam_score=0, ROUND(exam_score * 0.60, 2), midterm_exam_score), midterm_exam_max = IF(midterm_exam_max=0, 60, midterm_exam_max),
            midterm_project_score = IF(midterm_project_score=0, activity_score, midterm_project_score), midterm_project_max = IF(midterm_project_max=0, 100, midterm_project_max),
            finalterm_activity_score = IF(finalterm_activity_score=0, ROUND(activity_score * 0.50, 2), finalterm_activity_score), finalterm_activity_max = IF(finalterm_activity_max=0, 50, finalterm_activity_max),
            finalterm_quiz_score = IF(finalterm_quiz_score=0, ROUND(quiz_score * 0.40, 2), finalterm_quiz_score), finalterm_quiz_max = IF(finalterm_quiz_max=0, 40, finalterm_quiz_max),
            finalterm_exam_score = IF(finalterm_exam_score=0, ROUND(exam_score * 0.60, 2), finalterm_exam_score), finalterm_exam_max = IF(finalterm_exam_max=0, 60, finalterm_exam_max),
            finalterm_project_score = IF(finalterm_project_score=0, activity_score, finalterm_project_score), finalterm_project_max = IF(finalterm_project_max=0, 100, finalterm_project_max)
        ");
        $conn->query("UPDATE grades SET
            prelim_grade = ROUND(((prelim_activity_score / NULLIF(prelim_activity_max,0)) * 100 * .20) + ((prelim_quiz_score / NULLIF(prelim_quiz_max,0)) * 100 * .20) + ((prelim_exam_score / NULLIF(prelim_exam_max,0)) * 100 * .40) + ((prelim_project_score / NULLIF(prelim_project_max,0)) * 100 * .20), 2),
            midterm_grade = ROUND(((midterm_activity_score / NULLIF(midterm_activity_max,0)) * 100 * .20) + ((midterm_quiz_score / NULLIF(midterm_quiz_max,0)) * 100 * .20) + ((midterm_exam_score / NULLIF(midterm_exam_max,0)) * 100 * .40) + ((midterm_project_score / NULLIF(midterm_project_max,0)) * 100 * .20), 2),
            finalterm_grade = ROUND(((finalterm_activity_score / NULLIF(finalterm_activity_max,0)) * 100 * .20) + ((finalterm_quiz_score / NULLIF(finalterm_quiz_max,0)) * 100 * .20) + ((finalterm_exam_score / NULLIF(finalterm_exam_max,0)) * 100 * .40) + ((finalterm_project_score / NULLIF(finalterm_project_max,0)) * 100 * .20), 2)
        ");
        $conn->query("UPDATE grades SET final_grade = ROUND((prelim_grade * .30) + (midterm_grade * .30) + (finalterm_grade * .40), 2), remarks = IF(ROUND((prelim_grade * .30) + (midterm_grade * .30) + (finalterm_grade * .40), 2) >= 75, 'Passed', 'Failed')");
        $messages[] = 'Checked Advanced Grading System columns and recomputed grades.';
    }


    // Upgrade V13: Teacher Course / Year / Section Assignments
    $conn->query("CREATE TABLE IF NOT EXISTS teacher_assignments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        teacher_id INT NOT NULL,
        course_id INT NOT NULL,
        year_level VARCHAR(30) NOT NULL,
        section_id INT NOT NULL,
        subject_id INT NULL,
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_teacher_class_subject (teacher_id, course_id, year_level, section_id, subject_id),
        INDEX idx_teacher (teacher_id),
        INDEX idx_class (course_id, year_level, section_id),
        INDEX idx_subject (subject_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $messages[] = 'Checked Teacher Class Assignment table.';

    $hasTeacherAssignment = $conn->query("SELECT COUNT(*) c FROM teacher_assignments")->fetch_assoc()['c'] ?? 0;
    if ((int)$hasTeacherAssignment === 0) {
        $sample = $conn->query("SELECT t.id teacher_id, c.id course_id, sec.year_level, sec.id section_id, sub.id subject_id
            FROM teachers t
            JOIN courses c ON c.course_code='BSHM'
            JOIN sections sec ON sec.course_id=c.id AND sec.year_level='1st Year'
            LEFT JOIN subjects sub ON sub.course_id=c.id
            WHERE t.email='teacher@gmail.com'
            LIMIT 1");
        if ($sample && $row = $sample->fetch_assoc()) {
            prepared_query($conn, "INSERT IGNORE INTO teacher_assignments (teacher_id, course_id, year_level, section_id, subject_id, created_by) VALUES (?,?,?,?,?,?)", "iisiii", [(int)$row['teacher_id'], (int)$row['course_id'], $row['year_level'], (int)$row['section_id'], $row['subject_id'] ? (int)$row['subject_id'] : null, (int)$_SESSION['user_id']]);
            $messages[] = 'Added sample teacher assignment for teacher@gmail.com.';
        }
    }

    log_activity($conn, 'Admin ran Database Update V13');
    $success = true;
} catch (Throwable $e) {
    $success = false;
    $messages[] = 'Error: ' . $e->getMessage();
}

include __DIR__.'/../includes/header.php';
include __DIR__.'/../includes/sidebar.php';
include __DIR__.'/../includes/navbar.php';
?>
<div class="page-title">
    <h1>Database Update V13</h1>
    <p>This page updates your database for V3 to V13 features, including Teacher Class Assignments.</p>
</div>
<div class="glass-card content-card">
    <?php if($success): ?>
        <div class="alert alert-success"><strong>Database update complete!</strong> V13 features are ready.</div>
    <?php else: ?>
        <div class="alert alert-danger"><strong>Database update failed.</strong> Check the message below.</div>
    <?php endif; ?>
    <ul><?php foreach($messages as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-primary" href="<?= APP_URL ?>/admin/teacher_assignments.php">Teacher Assignments</a>
        <a class="btn btn-outline-primary" href="<?= APP_URL ?>/admin/ranking.php">Ranking/Honors</a>
        <a class="btn btn-outline-primary" href="<?= APP_URL ?>/admin/system_settings.php">System Settings</a>
        <a class="btn btn-outline-primary" href="<?= APP_URL ?>/parent_portal.php" target="_blank">Parent Portal</a>
        <a class="btn btn-outline-danger" href="<?= APP_URL ?>/admin/backup_restore.php">Backup/Restore</a>
    </div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>

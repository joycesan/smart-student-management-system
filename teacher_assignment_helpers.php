<?php
function teacher_assignments_table_sql() {
    return "CREATE TABLE IF NOT EXISTS teacher_assignments (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
}

function ensure_teacher_assignments_table($conn) {
    $conn->query(teacher_assignments_table_sql());
    if (file_exists(__DIR__ . '/section_capacity_helpers.php')) {
        require_once __DIR__ . '/section_capacity_helpers.php';
        ensure_section_capacity_and_subject_year($conn);
    }
}

function get_teacher_assignments($conn, $teacherId = null) {
    ensure_teacher_assignments_table($conn);
    $sql = "SELECT ta.*, 
            t.employee_id, t.first_name AS teacher_first, t.last_name AS teacher_last, t.email AS teacher_email,
            c.course_code, c.course_name,
            sec.section_name, sec.max_students,
            sub.subject_code, sub.subject_name,
            (SELECT COUNT(*) FROM students st WHERE st.course_id = ta.course_id AND st.year_level = ta.year_level AND st.section_id = ta.section_id) AS student_count
        FROM teacher_assignments ta
        LEFT JOIN teachers t ON t.id = ta.teacher_id
        LEFT JOIN courses c ON c.id = ta.course_id
        LEFT JOIN sections sec ON sec.id = ta.section_id
        LEFT JOIN subjects sub ON sub.id = ta.subject_id";
    $types = '';
    $params = [];
    if ($teacherId !== null) {
        $sql .= " WHERE ta.teacher_id = ?";
        $types = 'i';
        $params[] = (int)$teacherId;
    }
    $sql .= " ORDER BY c.course_code, ta.year_level, sec.section_name, sub.subject_code";
    return prepared_query($conn, $sql, $types, $params)->get_result();
}

function get_assignment_student_count($conn, $courseId, $yearLevel, $sectionId) {
    $stmt = prepared_query($conn, "SELECT COUNT(*) c FROM students WHERE course_id=? AND year_level=? AND section_id=?", "isi", [(int)$courseId, (string)$yearLevel, (int)$sectionId]);
    $row = $stmt->get_result()->fetch_assoc();
    return (int)($row['c'] ?? 0);
}

function teacher_assigned_students_count($conn, $teacherId) {
    ensure_teacher_assignments_table($conn);
    $stmt = prepared_query($conn, "SELECT COUNT(DISTINCT s.id) c
        FROM students s
        INNER JOIN teacher_assignments ta
            ON ta.course_id = s.course_id
            AND ta.year_level = s.year_level
            AND ta.section_id = s.section_id
        WHERE ta.teacher_id = ?", "i", [(int)$teacherId]);
    $row = $stmt->get_result()->fetch_assoc();
    return (int)($row['c'] ?? 0);
}

function teacher_assignment_count($conn, $teacherId) {
    ensure_teacher_assignments_table($conn);
    $stmt = prepared_query($conn, "SELECT COUNT(*) c FROM teacher_assignments WHERE teacher_id=?", "i", [(int)$teacherId]);
    $row = $stmt->get_result()->fetch_assoc();
    return (int)($row['c'] ?? 0);
}

function teacher_can_access_student($conn, $teacherId, $studentId) {
    ensure_teacher_assignments_table($conn);
    if (!$teacherId || !$studentId) return false;
    $stmt = prepared_query($conn, "SELECT s.id
        FROM students s
        WHERE s.id = ?
          AND EXISTS (
              SELECT 1 FROM teacher_assignments ta
              WHERE ta.teacher_id = ?
                AND ta.course_id = s.course_id
                AND ta.year_level = s.year_level
                AND ta.section_id = s.section_id
          )
        LIMIT 1", "ii", [(int)$studentId, (int)$teacherId]);
    return (bool)$stmt->get_result()->fetch_assoc();
}

function get_teacher_courses_for_filter($conn, $teacherId) {
    ensure_teacher_assignments_table($conn);
    return prepared_query($conn, "SELECT DISTINCT c.id, c.course_code, c.course_name
        FROM teacher_assignments ta
        INNER JOIN courses c ON c.id = ta.course_id
        WHERE ta.teacher_id = ?
        ORDER BY c.course_code", "i", [(int)$teacherId])->get_result();
}

function get_teacher_sections_for_filter($conn, $teacherId) {
    ensure_teacher_assignments_table($conn);
    return prepared_query($conn, "SELECT DISTINCT ta.course_id, ta.year_level, ta.section_id, c.course_code, sec.section_name, sec.max_students,
            (SELECT COUNT(*) FROM students st WHERE st.course_id = ta.course_id AND st.year_level = ta.year_level AND st.section_id = ta.section_id) AS student_count
        FROM teacher_assignments ta
        LEFT JOIN courses c ON c.id = ta.course_id
        LEFT JOIN sections sec ON sec.id = ta.section_id
        WHERE ta.teacher_id = ?
        ORDER BY c.course_code, ta.year_level, sec.section_name", "i", [(int)$teacherId])->get_result();
}
?>

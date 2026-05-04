<?php
function smartsms_table_has_column($conn, $table, $column) {
    $safeTable = $conn->real_escape_string($table);
    $safeColumn = $conn->real_escape_string($column);
    $result = $conn->query("SHOW COLUMNS FROM `$safeTable` LIKE '$safeColumn'");
    return $result && $result->num_rows > 0;
}

function ensure_section_capacity_and_subject_year($conn) {
    if (!smartsms_table_has_column($conn, 'sections', 'max_students')) {
        $conn->query("ALTER TABLE sections ADD COLUMN max_students INT NOT NULL DEFAULT 40 AFTER section_name");
    }
    if (!smartsms_table_has_column($conn, 'subjects', 'year_level')) {
        $conn->query("ALTER TABLE subjects ADD COLUMN year_level VARCHAR(30) NOT NULL DEFAULT '1st Year' AFTER course_id");
        // Set safer defaults for common subject code patterns.
        $conn->query("UPDATE subjects SET year_level='1st Year' WHERE year_level='' OR year_level IS NULL");
        $conn->query("UPDATE subjects SET year_level='2nd Year' WHERE subject_code REGEXP '^[A-Z]+2[0-9][0-9]'");
        $conn->query("UPDATE subjects SET year_level='3rd Year' WHERE subject_code REGEXP '^[A-Z]+3[0-9][0-9]'");
        $conn->query("UPDATE subjects SET year_level='4th Year' WHERE subject_code REGEXP '^[A-Z]+4[0-9][0-9]'");
    }
}

function get_section_student_count($conn, $courseId, $yearLevel, $sectionId, $ignoreStudentId = 0) {
    $sql = "SELECT COUNT(*) c FROM students WHERE course_id=? AND year_level=? AND section_id=?";
    $types = "isi";
    $params = [(int)$courseId, (string)$yearLevel, (int)$sectionId];
    if ((int)$ignoreStudentId > 0) {
        $sql .= " AND id<>?";
        $types .= "i";
        $params[] = (int)$ignoreStudentId;
    }
    $stmt = prepared_query($conn, $sql, $types, $params);
    $row = $stmt->get_result()->fetch_assoc();
    return (int)($row['c'] ?? 0);
}

function get_section_max_students($conn, $sectionId) {
    ensure_section_capacity_and_subject_year($conn);
    $stmt = prepared_query($conn, "SELECT max_students FROM sections WHERE id=? LIMIT 1", "i", [(int)$sectionId]);
    $row = $stmt->get_result()->fetch_assoc();
    return max(1, (int)($row['max_students'] ?? 40));
}

function section_has_capacity($conn, $courseId, $yearLevel, $sectionId, $ignoreStudentId = 0) {
    $current = get_section_student_count($conn, $courseId, $yearLevel, $sectionId, $ignoreStudentId);
    $max = get_section_max_students($conn, $sectionId);
    return $current < $max;
}

function get_sections_with_capacity($conn) {
    ensure_section_capacity_and_subject_year($conn);
    return $conn->query("SELECT sec.*, c.course_code,
        (SELECT COUNT(*) FROM students st WHERE st.course_id=sec.course_id AND st.year_level=sec.year_level AND st.section_id=sec.id) AS student_count
        FROM sections sec
        LEFT JOIN courses c ON c.id=sec.course_id
        ORDER BY c.course_code, sec.year_level, sec.section_name");
}
?>

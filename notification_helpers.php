<?php
if (!function_exists('table_exists')) {
    function table_exists($conn, $table) {
        static $cache = [];
        $table = preg_replace('/[^A-Za-z0-9_]/', '', (string)$table);
        if ($table === '') return false;
        if (array_key_exists($table, $cache)) return $cache[$table];
        // XAMPP/MariaDB can throw an SQL syntax error when using ? placeholders with SHOW TABLES.
        // The table name is cleaned above and escaped here before using it in SHOW TABLES LIKE.
        $safeTable = $conn->real_escape_string($table);
        $result = $conn->query("SHOW TABLES LIKE '$safeTable'");
        $cache[$table] = $result && $result->num_rows > 0;
        return $cache[$table];
    }
}

function v4_ready($conn) {
    return table_exists($conn, 'announcements') && table_exists($conn, 'notifications');
}

function role_folder($role) {
    if ($role === 'admin') return 'admin';
    if ($role === 'teacher') return 'teacher';
    return 'student';
}

function notification_link_for_role($role, $page = 'announcements.php') {
    return APP_URL . '/' . role_folder($role) . '/' . $page;
}

function create_notification($conn, $user_id, $title, $message, $link = '') {
    if (!v4_ready($conn) || !$user_id) return false;
    $stmt = prepared_query(
        $conn,
        "INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)",
        "isss",
        [(int)$user_id, $title, $message, $link]
    );
    return $stmt ? true : false;
}

function get_unread_notification_count($conn, $user_id) {
    if (!v4_ready($conn) || !$user_id) return 0;
    $stmt = prepared_query($conn, "SELECT COUNT(*) c FROM notifications WHERE user_id=? AND is_read=0", "i", [(int)$user_id]);
    $row = $stmt->get_result()->fetch_assoc();
    return (int)($row['c'] ?? 0);
}

function get_recent_notifications($conn, $user_id, $limit = 5) {
    if (!v4_ready($conn) || !$user_id) return [];
    $limit = max(1, min(10, (int)$limit));
    $stmt = prepared_query(
        $conn,
        "SELECT * FROM notifications WHERE user_id=? ORDER BY is_read ASC, created_at DESC LIMIT $limit",
        "i",
        [(int)$user_id]
    );
    $result = $stmt->get_result();
    $items = [];
    while ($row = $result->fetch_assoc()) $items[] = $row;
    return $items;
}

function create_notifications_for_announcement($conn, $announcement_id, $title, $message, $target_role, $course_id = null, $year_level = '', $section_id = null) {
    if (!v4_ready($conn)) return 0;

    $target_role = $target_role ?: 'all';
    $where = ["u.status='active'"];
    $types = '';
    $params = [];
    $joinStudent = false;

    if ($target_role !== 'all') {
        $where[] = 'u.role=?';
        $types .= 's';
        $params[] = $target_role;
    }

    if ($target_role === 'student' && ($course_id || $year_level !== '' || $section_id)) {
        $joinStudent = true;
        if ($course_id) {
            $where[] = 's.course_id=?';
            $types .= 'i';
            $params[] = (int)$course_id;
        }
        if ($year_level !== '') {
            $where[] = 's.year_level=?';
            $types .= 's';
            $params[] = $year_level;
        }
        if ($section_id) {
            $where[] = 's.section_id=?';
            $types .= 'i';
            $params[] = (int)$section_id;
        }
    }

    $sql = "SELECT DISTINCT u.id, u.role FROM users u";
    if ($joinStudent) $sql .= " INNER JOIN students s ON s.user_id=u.id";
    $sql .= " WHERE " . implode(' AND ', $where);

    $users = prepared_query($conn, $sql, $types, $params)->get_result();
    $count = 0;
    $shortMessage = substr(strip_tags((string)$message), 0, 180);
    while ($u = $users->fetch_assoc()) {
        $link = notification_link_for_role($u['role'], 'announcements.php') . '?view=' . (int)$announcement_id;
        if (create_notification($conn, (int)$u['id'], 'New Announcement: ' . $title, $shortMessage, $link)) $count++;
    }
    return $count;
}

function notify_students_for_subject($conn, $subject_id, $title, $message, $page = 'activities.php') {
    if (!v4_ready($conn) || !$subject_id) return 0;
    $stmt = prepared_query(
        $conn,
        "SELECT DISTINCT u.id FROM users u
         INNER JOIN students s ON s.user_id=u.id
         INNER JOIN subjects sub ON sub.course_id=s.course_id
         WHERE sub.id=? AND u.status='active' AND u.role='student'",
        "i",
        [(int)$subject_id]
    );
    $result = $stmt->get_result();
    $count = 0;
    while ($row = $result->fetch_assoc()) {
        if (create_notification($conn, (int)$row['id'], $title, $message, APP_URL . '/student/' . $page)) $count++;
    }
    return $count;
}

function notify_student_by_student_id($conn, $student_id, $title, $message, $page = 'grades.php') {
    if (!v4_ready($conn) || !$student_id) return false;
    $stmt = prepared_query($conn, "SELECT user_id FROM students WHERE id=? LIMIT 1", "i", [(int)$student_id]);
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row || !$row['user_id']) return false;
    return create_notification($conn, (int)$row['user_id'], $title, $message, APP_URL . '/student/' . $page);
}

function announcement_audience_label($row) {
    $role = $row['target_role'] ?? 'all';
    $label = $role === 'all' ? 'All Users' : ucfirst($role) . 's';
    $parts = [];
    if (!empty($row['course_code'])) $parts[] = $row['course_code'];
    if (!empty($row['year_level'])) $parts[] = $row['year_level'];
    if (!empty($row['section_name'])) $parts[] = $row['section_name'];
    return $parts ? $label . ' / ' . implode(' / ', $parts) : $label;
}
?>

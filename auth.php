<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';

function bind_params_safe($stmt, $types, $params) {
    if (!$types || empty($params)) return;
    $refs = [];
    foreach ($params as $key => $value) {
        $refs[$key] = &$params[$key];
    }
    array_unshift($refs, $types);
    call_user_func_array([$stmt, 'bind_param'], $refs);
}

function prepared_query($conn, $sql, $types = '', $params = []) {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("SQL prepare failed: " . $conn->error);
    }
    bind_params_safe($stmt, $types, $params);
    if (!$stmt->execute()) {
        die("SQL execute failed: " . $stmt->error);
    }
    return $stmt;
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
}

function require_role($roles) {
    require_login();
    if (!is_array($roles)) $roles = [$roles];
    if (!in_array($_SESSION['role'], $roles)) {
        header('Location: ' . APP_URL . '/dashboard.php');
        exit;
    }
}

function current_user($conn) {
    if (!is_logged_in()) return null;
    $stmt = prepared_query($conn, "SELECT * FROM users WHERE id = ? LIMIT 1", "i", [$_SESSION['user_id']]);
    return $stmt->get_result()->fetch_assoc();
}

function avatar_url($path) {
    $clean = $path ?: 'assets/uploads/default.png';
    return APP_URL . '/' . ltrim($clean, '/');
}

function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function show_flash_script() {
    if (!empty($_SESSION['flash'])) {
        $type = $_SESSION['flash']['type'];
        $message = $_SESSION['flash']['message'];
        unset($_SESSION['flash']);
        echo "<script>Swal.fire({icon:'" . e($type) . "', title:'" . e($message) . "', timer:1800, showConfirmButton:false});</script>";
    }
}

function log_activity($conn, $action) {
    if (!is_logged_in()) return;
    prepared_query($conn, "INSERT INTO activity_logs (user_id, action) VALUES (?, ?)", "is", [$_SESSION['user_id'], $action]);
}

function redirect_by_role() {
    if (!isset($_SESSION['role'])) {
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
    if ($_SESSION['role'] === 'admin') header('Location: ' . APP_URL . '/dashboard.php');
    elseif ($_SESSION['role'] === 'teacher') header('Location: ' . APP_URL . '/teacher/dashboard.php');
    else header('Location: ' . APP_URL . '/student/dashboard.php');
    exit;
}

function upload_photo($field, $oldPath = '') {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        return $oldPath ?: 'assets/uploads/default.png';
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $tmp = $_FILES[$field]['tmp_name'];
    $mime = mime_content_type($tmp);

    if (!isset($allowed[$mime])) {
        return $oldPath ?: 'assets/uploads/default.png';
    }

    $name = uniqid('photo_', true) . '.' . $allowed[$mime];
    $targetDir = __DIR__ . '/../assets/uploads/';
    if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
    $target = $targetDir . $name;

    if (move_uploaded_file($tmp, $target)) {
        return 'assets/uploads/' . $name;
    }
    return $oldPath ?: 'assets/uploads/default.png';
}

function get_teacher_id($conn) {
    if ($_SESSION['role'] !== 'teacher') return null;
    $stmt = prepared_query($conn, "SELECT id FROM teachers WHERE user_id = ? LIMIT 1", "i", [$_SESSION['user_id']]);
    $row = $stmt->get_result()->fetch_assoc();
    return $row ? (int)$row['id'] : null;
}

function get_student_id($conn) {
    if ($_SESSION['role'] !== 'student') return null;
    $stmt = prepared_query($conn, "SELECT id FROM students WHERE user_id = ? LIMIT 1", "i", [$_SESSION['user_id']]);
    $row = $stmt->get_result()->fetch_assoc();
    return $row ? (int)$row['id'] : null;
}

function upload_activity_file($field, $oldPath = '') {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['path' => $oldPath, 'original' => '', 'error' => ''];
    }

    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        return ['path' => $oldPath, 'original' => '', 'error' => 'File upload failed. Please try again.'];
    }

    $maxSize = 10 * 1024 * 1024; // 10MB
    if ($_FILES[$field]['size'] > $maxSize) {
        return ['path' => $oldPath, 'original' => '', 'error' => 'File is too large. Maximum size is 10MB.'];
    }

    $original = basename($_FILES[$field]['name']);
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    $allowed = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'zip'];

    if (!in_array($ext, $allowed)) {
        return ['path' => $oldPath, 'original' => '', 'error' => 'Invalid file type. Allowed: PDF, DOC, DOCX, JPG, PNG, ZIP.'];
    }

    $targetDir = __DIR__ . '/../assets/uploads/submissions/';
    if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

    $safeName = preg_replace('/[^A-Za-z0-9_\.-]/', '_', pathinfo($original, PATHINFO_FILENAME));
    $newName = uniqid('submission_', true) . '_' . $safeName . '.' . $ext;
    $target = $targetDir . $newName;

    if (move_uploaded_file($_FILES[$field]['tmp_name'], $target)) {
        return ['path' => 'assets/uploads/submissions/' . $newName, 'original' => $original, 'error' => ''];
    }

    return ['path' => $oldPath, 'original' => '', 'error' => 'Cannot save uploaded file.'];
}

function submission_status_class($status) {
    $status = strtolower(str_replace(' ', '-', (string)$status));
    return 'status-' . $status;
}

require_once __DIR__ . '/notification_helpers.php';
?>

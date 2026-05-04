<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
require_once __DIR__ . '/../includes/export_helpers.php';

$type = $_GET['type'] ?? 'students';
$format = $_GET['format'] ?? 'csv';
[$title, $headers, $rows, $filename] = build_staff_export_data($conn, $type, 'teacher');
log_activity($conn, 'Exported teacher report: ' . $title);
export_dispatch($format, $title, $headers, $rows, $filename);

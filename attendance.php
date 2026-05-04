<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
$page_title = 'Teacher Attendance';
include __DIR__ . '/../includes/attendance_manager.php';
?>

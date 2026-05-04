<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
$page_title = 'Teacher Grades';
include __DIR__ . '/../includes/grades_manager.php';
?>

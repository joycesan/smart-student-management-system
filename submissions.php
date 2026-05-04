<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
$page_title = 'Teacher Submissions';
include __DIR__ . '/../includes/submissions_manager.php';
?>

<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
$page_title = 'Teacher Activities';
include __DIR__ . '/../includes/activities_manager.php';
?>

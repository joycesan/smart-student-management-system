<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
$page_title = 'Announcements';
include __DIR__ . '/../includes/announcements_manager.php';
?>

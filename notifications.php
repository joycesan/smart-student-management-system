<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
$page_title = 'Notifications';
include __DIR__ . '/../includes/notifications_manager.php';
?>

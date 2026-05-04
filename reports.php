<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
$page_title = 'Teacher Reports';
include __DIR__ . '/../includes/reports_manager.php';

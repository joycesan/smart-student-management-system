<?php
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) log_activity($conn, "Logged out");
session_destroy();
header('Location: ' . APP_URL . '/login.php');
exit;
?>

<?php
// XAMPP default database connection
$host = "localhost";
$user = "root";
$password = "";
$database = "smart_student_system";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// Change this only if you rename the folder inside htdocs.
define('APP_URL', '/smart_student_system');

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function app_path($path = '') {
    return APP_URL . '/' . ltrim($path, '/');
}
?>

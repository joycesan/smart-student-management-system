<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin','teacher','student']);
require_once __DIR__ . '/../includes/id_card_helpers.php';

$id = (int)($_GET['id'] ?? 0);
if ($_SESSION['role'] === 'student') {
    $id = (int)get_student_id($conn);
}

$student = get_student_for_id_card($conn, $id);
if (!$student) die('Student not found');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student ID Card with QR Code</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="id-print-body">
    <div class="container py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 no-print">
            <div>
                <h2 class="fw-bold mb-1">Student ID Card Generator</h2>
                <p class="text-muted mb-0">Front and back ID card with QR verification code.</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <button class="btn btn-primary" onclick="window.print()"><i class="fa-solid fa-print me-2"></i>Print Front & Back</button>
                <a class="btn btn-secondary" href="javascript:history.back()"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
            </div>
        </div>
        <div class="id-single-layout">
            <?php render_student_id_card($student); ?>
        </div>
    </div>
</body>
</html>

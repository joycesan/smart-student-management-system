<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
require_once __DIR__ . '/../includes/id_card_helpers.php';
$page_title = 'My ID Card';
$active_page = 'id_card';

$student = get_student_for_id_card($conn, (int)get_student_id($conn));
if (!$student) die('Student not found');

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/navbar.php';
?>
<div class="page-title">
    <h1>My Student ID Card</h1>
    <p>View and print your official student ID card with QR verification.</p>
</div>

<div class="glass-card content-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 no-print">
        <div>
            <h5 class="mb-1">Student ID Preview</h5>
            <small class="text-muted">You can print the front and back of your ID card.</small>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <button class="btn btn-primary" onclick="printArea('myStudentIdCard')"><i class="fa-solid fa-print me-2"></i>Print My ID</button>
            <a class="btn btn-outline-primary" href="<?= e(student_verify_url($student)) ?>" target="_blank"><i class="fa-solid fa-qrcode me-2"></i>Open QR Verification</a>
        </div>
    </div>
    <div class="id-single-layout" id="myStudentIdCard">
        <?php render_student_id_card($student); ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

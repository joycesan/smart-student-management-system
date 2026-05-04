<?php
// Upgrade V6 helper functions for Student ID Card + QR Code Generator
require_once __DIR__ . '/settings_helpers.php';

function get_student_for_id_card($conn, $studentId) {
    $stmt = prepared_query(
        $conn,
        "SELECT s.*, c.course_code, c.course_name, sec.section_name
         FROM students s
         LEFT JOIN courses c ON c.id = s.course_id
         LEFT JOIN sections sec ON sec.id = s.section_id
         WHERE s.id = ? LIMIT 1",
        "i",
        [(int)$studentId]
    );
    return $stmt->get_result()->fetch_assoc();
}

function id_card_base_url() {
    global $conn;
    if (isset($conn)) {
        return smart_base_url($conn);
    }
    return detect_current_base_url();
}

function student_verify_url($student) {
    return id_card_base_url() . '/verify_student.php?student_id=' . urlencode($student['student_id'] ?? '');
}

function qr_code_url($data, $size = 170) {
    $size = max(90, min(300, (int)$size));
    return 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size . '&data=' . urlencode($data);
}

function student_full_name($student) {
    return trim(($student['first_name'] ?? '') . ' ' . ($student['middle_name'] ?? '') . ' ' . ($student['last_name'] ?? ''));
}

function render_student_id_card($student, $options = []) {
    $showActions = $options['show_actions'] ?? false;
    $cardId = $options['card_id'] ?? ('idCard_' . (int)($student['id'] ?? 0));
    $verifyUrl = student_verify_url($student);
    $qrUrl = qr_code_url($verifyUrl, 170);
    $fullName = student_full_name($student);
    $course = trim(($student['course_code'] ?? '') . ' - ' . ($student['course_name'] ?? ''));
    ?>
    <div class="id-card-wrapper" id="<?= e($cardId) ?>">
        <div class="student-id-card id-front">
            <div class="id-bg-circle circle-one"></div>
            <div class="id-bg-circle circle-two"></div>
            <div class="id-school-header">
                <div class="id-school-logo"><i class="fa-solid fa-graduation-cap"></i></div>
                <div>
                    <h4>SmartSMS</h4>
                    <span>Smart Student Management System</span>
                </div>
            </div>
            <div class="id-photo-wrap">
                <img src="<?= avatar_url($student['profile_photo'] ?? '') ?>" alt="Student Photo">
            </div>
            <h3><?= e($fullName) ?></h3>
            <p class="id-student-number"><?= e($student['student_id'] ?? '') ?></p>
            <div class="id-info-grid">
                <div><span>Course</span><strong><?= e($student['course_code'] ?? 'N/A') ?></strong></div>
                <div><span>Year</span><strong><?= e($student['year_level'] ?? 'N/A') ?></strong></div>
                <div><span>Section</span><strong><?= e($student['section_name'] ?? 'N/A') ?></strong></div>
                <div><span>Gender</span><strong><?= e($student['gender'] ?? 'N/A') ?></strong></div>
            </div>
            <div class="id-card-footer">Official Student ID Card</div>
        </div>

        <div class="student-id-card id-back">
            <div class="id-back-title">
                <h4>Student Verification</h4>
                <span>Scan QR Code to verify student record</span>
            </div>
            <div class="qr-box">
                <img src="<?= e($qrUrl) ?>" alt="Student QR Code">
            </div>
            <div class="id-back-details">
                <p><strong>Name:</strong> <?= e($fullName) ?></p>
                <p><strong>Student ID:</strong> <?= e($student['student_id'] ?? '') ?></p>
                <p><strong>Course:</strong> <?= e($course ?: 'N/A') ?></p>
                <p><strong>Year/Section:</strong> <?= e(($student['year_level'] ?? 'N/A') . ' - ' . ($student['section_name'] ?? 'N/A')) ?></p>
                <p><strong>Email:</strong> <?= e($student['email'] ?? 'N/A') ?></p>
                <p><strong>Contact:</strong> <?= e($student['contact'] ?? 'N/A') ?></p>
            </div>
            <div class="id-signature-row">
                <div><span></span><small>Student Signature</small></div>
                <div><span></span><small>Authorized Signature</small></div>
            </div>
            <small class="id-note">This ID is valid only while the student is officially enrolled.</small>
        </div>
    </div>

    <?php if ($showActions): ?>
        <div class="id-card-actions no-print">
            <button class="btn btn-primary" onclick="printArea('<?= e($cardId) ?>')"><i class="fa-solid fa-print me-2"></i>Print This ID</button>
            <a class="btn btn-outline-primary" href="<?= e($verifyUrl) ?>" target="_blank"><i class="fa-solid fa-qrcode me-2"></i>Open QR Verification</a>
        </div>
    <?php endif; ?>
    <?php
}
?>

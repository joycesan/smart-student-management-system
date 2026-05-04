<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../includes/settings_helpers.php';
$page_title = 'System Settings';
$active_page = 'settings';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!settings_ready($conn)) {
        set_flash('error', 'Please run Database Update first.');
    } else {
        $baseUrl = trim($_POST['base_url'] ?? '');
        $schoolName = trim($_POST['school_name'] ?? 'Smart Student Management System');
        $schoolAddress = trim($_POST['school_address'] ?? '');
        set_setting($conn, 'base_url', $baseUrl, 'Base URL used for QR code verification. Use LAN IP for cellphone scanning.');
        set_setting($conn, 'school_name', $schoolName, 'School/system name used in reports.');
        set_setting($conn, 'school_address', $schoolAddress, 'School address shown in settings/reports.');
        log_activity($conn, 'Updated system settings');
        set_flash('success', 'System settings saved.');
        header('Location: ' . APP_URL . '/admin/system_settings.php');
        exit;
    }
}

$currentDetected = detect_current_base_url();
$baseUrl = get_setting($conn, 'base_url', '');
$schoolName = get_setting($conn, 'school_name', 'Smart Student Management System');
$schoolAddress = get_setting($conn, 'school_address', '');
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/navbar.php';
?>
<div class="page-title"><h1>System Settings</h1><p>Set your school details and QR verification base URL.</p></div><?php // flash shown in footer ?>
<?php if (!settings_ready($conn)): ?>
    <div class="alert alert-warning">System settings table is not active yet. Open <a href="<?= APP_URL ?>/admin/database_update.php">Database Update</a> first.</div>
<?php endif; ?>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="glass-card content-card">
            <h5><i class="fa-solid fa-gear me-2"></i>General Settings</h5>
            <form method="POST" class="row g-3">
                <div class="col-12">
                    <label class="form-label">School/System Name</label>
                    <input type="text" name="school_name" class="form-control" value="<?= e($schoolName) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">School Address</label>
                    <input type="text" name="school_address" class="form-control" value="<?= e($schoolAddress) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">QR Base URL for Cellphone Scanning</label>
                    <input type="text" name="base_url" class="form-control" value="<?= e($baseUrl) ?>" placeholder="<?= e($currentDetected) ?>">
                    <small class="text-muted">For phone QR scanning, use your laptop IPv4 address, example: <code>http://192.168.1.8/smart_student_system</code></small>
                </div>
                <div class="col-12"><button class="btn btn-primary"><i class="fa-solid fa-save me-2"></i>Save Settings</button></div>
            </form>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="glass-card content-card">
            <h5><i class="fa-solid fa-wifi me-2"></i>QR Scanning Guide</h5>
            <ol class="text-muted mb-3">
                <li>Connect laptop and phone to the same WiFi.</li>
                <li>Open Command Prompt and type <code>ipconfig</code>.</li>
                <li>Copy the IPv4 Address.</li>
                <li>Set QR Base URL to <code>http://YOUR-IP/smart_student_system</code>.</li>
                <li>Regenerate/refresh the ID card, then scan again.</li>
            </ol>
            <div class="alert alert-info mb-0"><strong>Detected current URL:</strong><br><?= e($currentDetected) ?></div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

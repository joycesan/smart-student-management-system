<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$page_title = 'Backup and Restore';
$active_page = 'backup';

function sql_value($conn, $value) {
    if ($value === null) return 'NULL';
    return "'" . $conn->real_escape_string((string)$value) . "'";
}

if (isset($_GET['download']) && $_GET['download'] === 'sql') {
    $filename = 'smartsms_backup_' . date('Ymd_His') . '.sql';
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo "-- SmartSMS Database Backup\n-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
    echo "SET FOREIGN_KEY_CHECKS=0;\n\n";
    $tables = $conn->query('SHOW TABLES');
    while ($t = $tables->fetch_array()) {
        $table = $t[0];
        $create = $conn->query("SHOW CREATE TABLE `$table`")->fetch_assoc();
        echo "DROP TABLE IF EXISTS `$table`;\n";
        echo $create['Create Table'] . ";\n\n";
        $rows = $conn->query("SELECT * FROM `$table`");
        while ($row = $rows->fetch_assoc()) {
            $cols = array_map(fn($c) => "`$c`", array_keys($row));
            $vals = array_map(fn($v) => sql_value($conn, $v), array_values($row));
            echo "INSERT INTO `$table` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ");\n";
        }
        echo "\n";
    }
    echo "SET FOREIGN_KEY_CHECKS=1;\n";
    exit;
}

$messages = [];
$success = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['sql_file'])) {
    if ($_FILES['sql_file']['error'] !== UPLOAD_ERR_OK) {
        $success = false;
        $messages[] = 'Upload failed. Please choose a valid .sql file.';
    } else {
        $ext = strtolower(pathinfo($_FILES['sql_file']['name'], PATHINFO_EXTENSION));
        if ($ext !== 'sql') {
            $success = false;
            $messages[] = 'Only .sql files are allowed.';
        } else {
            $sql = file_get_contents($_FILES['sql_file']['tmp_name']);
            if (trim($sql) === '') {
                $success = false;
                $messages[] = 'The uploaded SQL file is empty.';
            } else {
                try {
                    $conn->query('SET FOREIGN_KEY_CHECKS=0');
                    if ($conn->multi_query($sql)) {
                        do {
                            if ($result = $conn->store_result()) $result->free();
                        } while ($conn->more_results() && $conn->next_result());
                    }
                    if ($conn->error) throw new Exception($conn->error);
                    $conn->query('SET FOREIGN_KEY_CHECKS=1');
                    log_activity($conn, 'Restored database backup');
                    $success = true;
                    $messages[] = 'Database restored successfully.';
                } catch (Throwable $e) {
                    $success = false;
                    $messages[] = 'Restore failed: ' . $e->getMessage();
                }
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/navbar.php';
?>
<div class="page-title"><h1>Backup & Restore Database</h1><p>Create a database backup or restore from a saved SQL file.</p></div>

<?php if ($success !== null): ?>
    <div class="alert alert-<?= $success ? 'success' : 'danger' ?>">
        <?php foreach ($messages as $m): ?><div><?= e($m) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="glass-card content-card h-100">
            <div class="feature-icon"><i class="fa-solid fa-download"></i></div>
            <h4>Download Backup</h4>
            <p class="text-muted">Download your complete MySQL database as an SQL file. Keep it safe before editing your system.</p>
            <a class="btn btn-primary" href="<?= APP_URL ?>/admin/backup_restore.php?download=sql"><i class="fa-solid fa-database me-2"></i>Download SQL Backup</a>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="glass-card content-card h-100">
            <div class="feature-icon danger"><i class="fa-solid fa-upload"></i></div>
            <h4>Restore Backup</h4>
            <p class="text-muted">Upload a SmartSMS SQL backup file. This may replace existing tables, so use carefully.</p>
            <form method="POST" enctype="multipart/form-data" onsubmit="return confirm('Restore database now? This can overwrite existing data.');">
                <input type="file" name="sql_file" accept=".sql" class="form-control mb-3" required>
                <button class="btn btn-danger"><i class="fa-solid fa-rotate-left me-2"></i>Restore SQL Backup</button>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

<?php
$page_title = $page_title ?? 'Notifications';
$active_page = 'notifications';
$role = $_SESSION['role'] ?? '';
$userId = (int)($_SESSION['user_id'] ?? 0);

if (!v4_ready($conn)) {
    include __DIR__ . '/header.php';
    include __DIR__ . '/sidebar.php';
    include __DIR__ . '/navbar.php';
    ?>
    <div class="page-title"><h1>Notifications</h1><p>Real notification center.</p></div>
    <div class="glass-card content-card">
        <div class="alert alert-warning mb-3">Notification tables are not installed yet. Open the database update page first.</div>
        <?php if ($role === 'admin'): ?>
            <a class="btn btn-primary" href="<?= APP_URL ?>/admin/database_update.php">Run Database Update</a>
        <?php endif; ?>
    </div>
    <?php include __DIR__ . '/footer.php'; return;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all'])) {
    prepared_query($conn, "UPDATE notifications SET is_read=1 WHERE user_id=?", "i", [$userId]);
    set_flash('success', 'All notifications marked as read');
    header('Location: ' . $_SERVER['PHP_SELF']); exit;
}

if (isset($_GET['read'])) {
    $id = (int)$_GET['read'];
    $row = prepared_query($conn, "SELECT link FROM notifications WHERE id=? AND user_id=?", "ii", [$id, $userId])->get_result()->fetch_assoc();
    prepared_query($conn, "UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?", "ii", [$id, $userId]);
    $link = $row['link'] ?? '';
    if ($link !== '' && strpos($link, APP_URL) === 0) {
        header('Location: ' . $link); exit;
    }
    header('Location: ' . $_SERVER['PHP_SELF']); exit;
}

if (isset($_GET['delete'])) {
    prepared_query($conn, "DELETE FROM notifications WHERE id=? AND user_id=?", "ii", [(int)$_GET['delete'], $userId]);
    set_flash('success', 'Notification deleted');
    header('Location: ' . $_SERVER['PHP_SELF']); exit;
}

$filter = $_GET['filter'] ?? 'all';
$where = ['user_id=?'];
$types = 'i';
$params = [$userId];
if ($filter === 'unread') $where[] = 'is_read=0';
if ($filter === 'read') $where[] = 'is_read=1';

$unread = get_unread_notification_count($conn, $userId);
$total = prepared_query($conn, "SELECT COUNT(*) c FROM notifications WHERE user_id=?", "i", [$userId])->get_result()->fetch_assoc()['c'] ?? 0;
$sql = "SELECT * FROM notifications WHERE " . implode(' AND ', $where) . " ORDER BY created_at DESC";
$notifications = prepared_query($conn, $sql, $types, $params)->get_result();

include __DIR__ . '/header.php';
include __DIR__ . '/sidebar.php';
include __DIR__ . '/navbar.php';
?>
<div class="page-title">
    <h1>Notification Center</h1>
    <p>View new announcements, activity updates, grade updates, and system alerts.</p>
</div>

<div class="stat-grid" style="grid-template-columns: repeat(3,minmax(160px,1fr));">
    <div class="stat-card"><i class="fa-solid fa-bell"></i><span>Total Notifications</span><h3><?= (int)$total ?></h3></div>
    <div class="stat-card"><i class="fa-solid fa-envelope"></i><span>Unread</span><h3><?= (int)$unread ?></h3></div>
    <div class="stat-card"><i class="fa-solid fa-envelope-open"></i><span>Read</span><h3><?= max(0, (int)$total - (int)$unread) ?></h3></div>
</div>

<div class="glass-card content-card">
    <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
        <h5>My Notifications</h5>
        <form method="POST" class="no-print">
            <button name="mark_all" class="btn btn-outline-primary"><i class="fa-solid fa-check-double"></i> Mark All as Read</button>
        </form>
    </div>
    <form method="GET" class="row g-2 mb-3 no-print">
        <div class="col-md-9">
            <select name="filter" class="form-select">
                <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>All Notifications</option>
                <option value="unread" <?= $filter === 'unread' ? 'selected' : '' ?>>Unread Only</option>
                <option value="read" <?= $filter === 'read' ? 'selected' : '' ?>>Read Only</option>
            </select>
        </div>
        <div class="col-md-3"><button class="btn btn-primary w-100">Filter</button></div>
    </form>

    <?php if ($notifications->num_rows === 0): ?>
        <div class="empty-state"><i class="fa-solid fa-bell-slash"></i><h5>No notifications</h5><p>You are all caught up.</p></div>
    <?php else: ?>
        <div class="notification-list-page">
            <?php while ($n = $notifications->fetch_assoc()): ?>
                <div class="notification-card <?= (int)$n['is_read'] === 0 ? 'unread' : '' ?>">
                    <div class="notification-dot"><i class="fa-solid <?= (int)$n['is_read'] === 0 ? 'fa-envelope' : 'fa-envelope-open' ?>"></i></div>
                    <div class="notification-content">
                        <div class="d-flex justify-content-between flex-wrap gap-2">
                            <h5><?= e($n['title']) ?></h5>
                            <span class="badge-soft"><?= (int)$n['is_read'] === 0 ? 'Unread' : 'Read' ?></span>
                        </div>
                        <p><?= e($n['message']) ?></p>
                        <small class="text-muted"><i class="fa-solid fa-clock"></i> <?= e($n['created_at']) ?></small>
                    </div>
                    <div class="notification-actions no-print">
                        <a class="btn btn-sm btn-primary" href="?read=<?= $n['id'] ?>">Open</a>
                        <a class="btn btn-sm btn-outline-danger" data-confirm-delete href="?delete=<?= $n['id'] ?>">Delete</a>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/footer.php'; ?>

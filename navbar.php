<?php
$userData = $userData ?? current_user($conn);
$role = $_SESSION['role'] ?? '';
$userId = (int)($_SESSION['user_id'] ?? 0);
$notifItems = [];
$notifCount = 0;
$notifPage = APP_URL . '/' . role_folder($role ?: 'student') . '/notifications.php';
$homePage = APP_URL . ($role === 'admin' ? '/dashboard.php' : '/' . ($role ?: 'student') . '/dashboard.php');

if (v4_ready($conn) && $userId) {
    $notifCount = get_unread_notification_count($conn, $userId);
    $notifItems = get_recent_notifications($conn, $userId, 5);
}
?>
<header class="top-navbar">
    <div class="d-flex align-items-center gap-3 nav-left-group">
        <button class="icon-btn" onclick="toggleSidebar()"><i class="fa-solid fa-bars"></i></button>
        <a class="nav-brand d-none d-md-flex" href="<?= e($homePage) ?>">
            <img src="<?= APP_URL ?>/assets/img/uep-seal.png" alt="UEP Logo">
            <div>
                <strong>UEP SmartSMS</strong>
                <small>University of Eastern Pangasinan</small>
            </div>
        </a>
        <div class="search-box d-none d-md-flex">
            <i class="fa-solid fa-search"></i>
            <input type="text" id="globalSearch" placeholder="Search tables...">
        </div>
    </div>
    <div class="d-flex align-items-center gap-3">
        <button class="icon-btn" onclick="toggleDark()" title="Dark mode"><i class="fa-solid fa-moon"></i></button>
        <div class="notification-wrap">
            <button class="icon-btn" id="notifBtn" type="button" aria-label="Notifications">
                <i class="fa-solid fa-bell"></i>
                <?php if ($notifCount > 0): ?><span class="notif-count"><?= $notifCount ?></span><?php endif; ?>
            </button>
            <div class="notif-menu" id="notifMenu">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <strong>Notifications</strong>
                    <span class="badge-soft"><?= $notifCount ?> unread</span>
                </div>
                <?php if (!v4_ready($conn)): ?>
                    <div class="notif-item">
                        <i class="fa-solid fa-database"></i>
                        <span>Run database update to activate real notifications.</span>
                    </div>
                <?php elseif (empty($notifItems)): ?>
                    <div class="notif-item">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>No notifications yet.</span>
                    </div>
                <?php else: ?>
                    <?php foreach ($notifItems as $item): ?>
                        <a class="notif-item <?= (int)$item['is_read'] === 0 ? 'unread' : '' ?>" href="<?= e($notifPage) ?>?read=<?= (int)$item['id'] ?>">
                            <i class="fa-solid <?= (int)$item['is_read'] === 0 ? 'fa-envelope' : 'fa-envelope-open' ?>"></i>
                            <span><strong><?= e($item['title']) ?></strong><small><?= e($item['created_at']) ?></small></span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
                <a class="btn btn-sm btn-primary w-100 mt-2" href="<?= e($notifPage) ?>">Open Notification Center</a>
            </div>
        </div>
        <div class="nav-profile">
            <img src="<?= avatar_url($userData['photo'] ?? '') ?>" alt="Profile">
            <div class="d-none d-sm-block">
                <strong><?= e($userData['full_name'] ?? 'User') ?></strong>
                <small><?= ucfirst(e($userData['role'] ?? '')) ?></small>
            </div>
        </div>
    </div>
</header>

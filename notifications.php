<?php
session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/notifications.php';
requireLogin();

$action = $_GET['action'] ?? '';

if ($action === 'read' && isset($_GET['id'])) {
    markAsRead($DbConnect, (int)$_GET['id'], $_SESSION['user_id']);
    redirect('/pet-management/notifications.php');
}

if ($action === 'mark_all') {
    markAllAsRead($DbConnect, $_SESSION['user_id']);
    redirect('/pet-management/notifications.php');
}

$pageTitle = 'Notifications - Pet Management';
$currentPage = 'notifications';
$notifications = getUserNotifications($DbConnect, $_SESSION['user_id'], 50);

require_once __DIR__ . '/includes/header.php';
?>

<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<div class="container">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
        <h1 style="margin:0;">Notifications</h1>
        <?php if (!empty($notifications)): ?>
            <a href="?action=mark_all" class="btn btn-sm btn-outline">Mark all read</a>
        <?php endif; ?>
    </div>
    <div class="card" style="padding:0;overflow:hidden;">
        <?php if (!empty($notifications)): ?>
            <?php foreach ($notifications as $notif): ?>
                <div class="notif-page-row type-<?php echo $notif['type']; ?> <?php echo $notif['is_read'] ? 'read' : 'unread'; ?>">
                    <div class="notif-page-badge type-<?php echo $notif['type']; ?>"></div>
                    <div class="notif-body">
                        <h3><?php echo sanitize($notif['title']); ?></h3>
                        <p><?php echo sanitize($notif['message']); ?></p>
                        <small><?php echo sanitize($notif['created_at']); ?></small>
                    </div>
                    <?php if (!$notif['is_read']): ?>
                        <a href="?action=read&id=<?php echo $notif['id']; ?>" class="btn btn-sm btn-primary" style="flex-shrink:0;">Mark Read</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="empty-state">No notifications</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

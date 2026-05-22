<?php
$current = isset($currentPage) ? $currentPage : '';
require_once __DIR__ . '/notifications.php';
$unreadCount = getUnreadCount($DbConnect, $_SESSION['user_id']);
?>
<nav class="navbar">
    <a href="/pet-management/dashboard.php" class="<?php echo $current === 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
    <a href="/pet-management/adoption/pets.php" class="<?php echo $current === 'pets' ? 'active' : ''; ?>">Pets</a>
    <?php if (hasRole(['admin', 'staff'])): ?>
        <a href="/pet-management/adoption/index.php" class="<?php echo $current === 'donate' ? 'active' : ''; ?>">Donate</a>
    <?php endif; ?>
    <a href="/pet-management/adoption/records.php" class="<?php echo $current === 'adoption' ? 'active' : ''; ?>">Adoption</a>
    <a href="/pet-management/veterinary/index.php" class="<?php echo $current === 'appointment' ? 'active' : ''; ?>">Appointment</a>
    <a href="/pet-management/veterinary/appointments.php" class="<?php echo $current === 'appointments' ? 'active' : ''; ?>">Appointments</a>
    <a href="/pet-management/veterinary/doctors.php" class="<?php echo $current === 'doctors' ? 'active' : ''; ?>">Doctors</a>
    <a href="/pet-management/veterinary/medicines.php" class="<?php echo $current === 'medicines' ? 'active' : ''; ?>">Medicines</a>
    <?php if (hasRole('admin')): ?>
        <a href="/pet-management/admin/users.php" class="<?php echo $current === 'users' ? 'active' : ''; ?>">Users</a>
        <a href="/pet-management/admin/audit_logs.php" class="<?php echo $current === 'audit' ? 'active' : ''; ?>">Audit Logs</a>
    <?php endif; ?>
    <a href="/pet-management/profile.php" class="<?php echo $current === 'profile' ? 'active' : ''; ?>">Profile</a>
    <a href="/pet-management/password_change.php" class="<?php echo $current === 'password' ? 'active' : ''; ?>">Password</a>
    <div class="notification-dropdown">
        <button class="notification-btn" onclick="toggleNotifications()">
            🔔<?php if ($unreadCount > 0): ?><span class="badge"><?php echo $unreadCount; ?></span><?php endif; ?>
        </button>
        <div id="notification-panel" class="notification-panel" style="display:none;">
            <div class="notification-header">
                <h3>Notifications</h3>
                <a href="/pet-management/notifications.php?action=mark_all" class="mark-all">Mark all read</a>
            </div>
            <div class="notification-list">
                <?php
                $notifications = getUserNotifications($DbConnect, $_SESSION['user_id'], 5);
                if (!empty($notifications)):
                    foreach ($notifications as $notif):
                ?>
                    <a href="/pet-management/notifications.php?action=read&id=<?php echo $notif['id']; ?>" class="notification-item <?php echo $notif['is_read'] ? 'read' : ''; ?>">
                        <div class="notif-type type-<?php echo $notif['type']; ?>"></div>
                        <div class="notif-content">
                            <strong><?php echo sanitize($notif['title']); ?></strong>
                            <p><?php echo sanitize(substr($notif['message'], 0, 60)) . (strlen($notif['message']) > 60 ? '...' : ''); ?></p>
                            <small><?php echo sanitize($notif['created_at']); ?></small>
                        </div>
                    </a>
                <?php
                    endforeach;
                else:
                ?>
                    <p class="empty-notif">No notifications</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <a href="/pet-management/logout.php" class="logout-btn">Logout</a>
</nav>

<?php if ($flash): ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof showToast === 'function') {
            showToast('<?php echo addslashes($flash['message']); ?>', '<?php echo sanitize($flash['type']); ?>');
        }
    });
    </script>
<?php endif; ?>

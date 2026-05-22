<?php
$current = isset($currentPage) ? $currentPage : '';
require_once __DIR__ . '/notifications.php';
$unreadCount = getUnreadCount($DbConnect, $_SESSION['user_id']);

$isAdoption = in_array($current, ['pets', 'donate', 'adoption']);
$isVet = in_array($current, ['appointment', 'appointments', 'doctors']);
$isInventory = in_array($current, ['medicines']);
$isAdmin = in_array($current, ['users', 'audit']);
$isUser = in_array($current, ['profile', 'password']);
?>
<nav class="navbar">
    <a href="/pet-management/dashboard.php" class="<?php echo $current === 'dashboard' ? 'active' : ''; ?>">Dashboard</a>

    <div class="nav-dropdown">
        <button class="dropbtn <?php echo $isAdoption ? 'active' : ''; ?>">Adoption ▾</button>
        <div class="dropdown-content">
            <a href="/pet-management/adoption/pets.php" class="<?php echo $current === 'pets' ? 'active' : ''; ?>">Pets</a>
            <?php if (hasRole(['admin', 'staff'])): ?>
                <a href="/pet-management/adoption/index.php" class="<?php echo $current === 'donate' ? 'active' : ''; ?>">Donate</a>
            <?php endif; ?>
            <a href="/pet-management/adoption/records.php" class="<?php echo $current === 'adoption' ? 'active' : ''; ?>">Adoption Records</a>
        </div>
    </div>

    <div class="nav-dropdown">
        <button class="dropbtn <?php echo $isVet ? 'active' : ''; ?>">Veterinary ▾</button>
        <div class="dropdown-content">
            <a href="/pet-management/veterinary/index.php" class="<?php echo $current === 'appointment' ? 'active' : ''; ?>">Book Appointment</a>
            <a href="/pet-management/veterinary/appointments.php" class="<?php echo $current === 'appointments' ? 'active' : ''; ?>">All Appointments</a>
            <a href="/pet-management/veterinary/doctors.php" class="<?php echo $current === 'doctors' ? 'active' : ''; ?>">Doctors</a>
        </div>
    </div>

    <div class="nav-dropdown">
        <button class="dropbtn <?php echo $isInventory ? 'active' : ''; ?>">Inventory ▾</button>
        <div class="dropdown-content">
            <a href="/pet-management/veterinary/medicines.php" class="<?php echo $current === 'medicines' ? 'active' : ''; ?>">Medicines</a>
        </div>
    </div>

    <?php if (hasRole('admin')): ?>
        <div class="nav-dropdown">
            <button class="dropbtn <?php echo $isAdmin ? 'active' : ''; ?>">Admin ▾</button>
            <div class="dropdown-content">
                <a href="/pet-management/admin/users.php" class="<?php echo $current === 'users' ? 'active' : ''; ?>">Users</a>
                <a href="/pet-management/admin/audit_logs.php" class="<?php echo $current === 'audit' ? 'active' : ''; ?>">Audit Logs</a>
            </div>
        </div>
    <?php endif; ?>

    <div class="notification-dropdown">
        <button class="notification-btn" onclick="toggleNotifications()" aria-label="Notifications">
            &#x1F514;<?php if ($unreadCount > 0): ?><span class="badge"><?php echo $unreadCount; ?></span><?php endif; ?>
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
                    <a href="/pet-management/notifications.php?action=read&id=<?php echo $notif['id']; ?>" class="notification-item <?php echo $notif['is_read'] ? 'read' : 'unread'; ?>">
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

    <div class="nav-dropdown">
        <button class="dropbtn user-btn <?php echo $isUser ? 'active' : ''; ?>"><span class="user-icon">&#x1F464;</span> <?php echo sanitize($_SESSION['username']); ?> ▾</button>
        <div class="dropdown-content dropdown-right">
            <a href="/pet-management/profile.php" class="<?php echo $current === 'profile' ? 'active' : ''; ?>">Profile</a>
            <a href="/pet-management/password_change.php" class="<?php echo $current === 'password' ? 'active' : ''; ?>">Change Password</a>
            <a href="/pet-management/logout.php">Logout</a>
        </div>
    </div>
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

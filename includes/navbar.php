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
    <a href="/pet-management/dashboard.php" class="<?php echo $current === 'dashboard' ? 'active' : ''; ?>"><svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" width="28" height="28"><path d="M6.49996 7C7.96131 5.53865 9.5935 4.41899 10.6975 3.74088C11.5021 3.24665 12.4978 3.24665 13.3024 3.74088C14.4064 4.41899 16.0386 5.53865 17.5 7C20.6683 10.1684 20.5 12 20.5 15C20.5 16.4098 20.3895 17.5988 20.2725 18.4632C20.1493 19.3726 19.3561 20 18.4384 20H17C15.8954 20 15 19.1046 15 18V16C15 15.2043 14.6839 14.4413 14.1213 13.8787C13.5587 13.3161 12.7956 13 12 13C11.2043 13 10.4413 13.3161 9.87864 13.8787C9.31603 14.4413 8.99996 15.2043 8.99996 16V18C8.99996 19.1046 8.10453 20 6.99996 20H5.56152C4.64378 20 3.85061 19.3726 3.72745 18.4631C3.61039 17.5988 3.49997 16.4098 3.49997 15C3.49997 12 3.33157 10.1684 6.49996 7Z" stroke="#ffffff" stroke-width="1.44" stroke-linecap="round" stroke-linejoin="round"/></svg></a>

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
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" width="28" height="28"><path d="M11 4H7.8C6.11984 4 5.27976 4 4.63803 4.32698C4.07354 4.6146 3.6146 5.07354 3.32698 5.63803C3 6.27976 3 7.11984 3 8.8V14C3 14.93 3 15.395 3.10222 15.7765C3.37962 16.8117 4.18827 17.6204 5.22354 17.8978C5.60504 18 6.07003 18 7 18V20.3355C7 20.8684 7 21.1348 7.10923 21.2716C7.20422 21.3906 7.34827 21.4599 7.50054 21.4597C7.67563 21.4595 7.88367 21.2931 8.29976 20.9602L10.6852 19.0518C11.1725 18.662 11.4162 18.4671 11.6875 18.3285C11.9282 18.2055 12.1844 18.1156 12.4492 18.0613C12.7477 18 13.0597 18 13.6837 18H15.2C16.8802 18 17.7202 18 18.362 17.673C18.9265 17.3854 19.3854 16.9265 19.673 16.362C20 15.7202 20 14.8802 20 13.2V13" stroke="#ffffff" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M20.1213 3.87868C21.2929 5.05025 21.2929 6.94975 20.1213 8.12132C18.9497 9.29289 17.0503 9.29289 15.8787 8.12132C14.7071 6.94975 14.7071 5.05025 15.8787 3.87868C17.0503 2.70711 18.9497 2.70711 20.1213 3.87868Z" stroke="#ffffff" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg><?php if ($unreadCount > 0): ?><span class="badge"><?php echo $unreadCount; ?></span><?php endif; ?>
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
        <button class="dropbtn user-btn <?php echo $isUser ? 'active' : ''; ?>"><span class="user-icon"><svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" width="28" height="28"><circle cx="12" cy="9" r="3" stroke="#ffffff" stroke-width="1.44"></circle><path d="M17.9691 20C17.81 17.1085 16.9247 15 11.9999 15C7.07521 15 6.18991 17.1085 6.03076 20" stroke="#ffffff" stroke-width="1.44" stroke-linecap="round"></path><path d="M7 3.33782C8.47087 2.48697 10.1786 2 12 2C17.5228 2 22 6.47715 22 12C22 17.5228 17.5228 22 12 22C6.47715 22 2 17.5228 2 12C2 10.1786 2.48697 8.47087 3.33782 7" stroke="#ffffff" stroke-width="1.44" stroke-linecap="round"></path></svg></span> ▾</button>
        <div class="dropdown-content dropdown-right">
            <div class="dropdown-header"><svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" width="18" height="18" style="vertical-align:middle;margin-right:4px;"><circle cx="12" cy="9" r="3" stroke="#6c757d" stroke-width="1.44"></circle><path d="M17.9691 20C17.81 17.1085 16.9247 15 11.9999 15C7.07521 15 6.18991 17.1085 6.03076 20" stroke="#6c757d" stroke-width="1.44" stroke-linecap="round"></path><path d="M7 3.33782C8.47087 2.48697 10.1786 2 12 2C17.5228 2 22 6.47715 22 12C22 17.5228 17.5228 22 12 22C6.47715 22 2 17.5228 2 12C2 10.1786 2.48697 8.47087 3.33782 7" stroke="#6c757d" stroke-width="1.44" stroke-linecap="round"></path></svg> <?php echo sanitize($_SESSION['username']); ?></div>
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

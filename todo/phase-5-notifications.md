# Phase 5: Notifications & Communication

**Priority:** P2 - Medium
**Estimated Effort:** 1-2 days

---

## Step 5.1: Database Setup for Notifications

### 5.1.1: Create Notifications Table

```sql
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('info', 'success', 'warning', 'danger') DEFAULT 'info',
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

Add to `database/schema.sql`.

---

## Step 5.2: Create Notification System

### 5.2.1: Create `includes/notifications.php`

```php
<?php
function createNotification($DbConnect, $userId, $title, $message, $type = 'info') {
    $stmt = mysqli_prepare($DbConnect, "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "isss", $userId, $title, $message, $type);
    return mysqli_stmt_execute($stmt);
}

function getUnreadCount($DbConnect, $userId) {
    $stmt = mysqli_prepare($DbConnect, "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($result)['count'];
}

function getUserNotifications($DbConnect, $userId, $limit = 10) {
    $stmt = mysqli_prepare($DbConnect, "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    mysqli_stmt_bind_param($stmt, "ii", $userId, $limit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

function markAsRead($DbConnect, $notificationId, $userId) {
    $stmt = mysqli_prepare($DbConnect, "UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $notificationId, $userId);
    return mysqli_stmt_execute($stmt);
}

function markAllAsRead($DbConnect, $userId) {
    $stmt = mysqli_prepare($DbConnect, "UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
    mysqli_stmt_bind_param($stmt, "i", $userId);
    return mysqli_stmt_execute($stmt);
}
?>
```

---

## Step 5.3: Add Notification Bell to Navbar

### Modify `includes/navbar.php`

Add before the logout link:
```php
<?php
require_once __DIR__ . '/notifications.php';
$unreadCount = getUnreadCount($DbConnect, $_SESSION['user_id']);
?>
<div class="notification-dropdown">
    <button class="notification-btn" onclick="toggleNotifications()">
        🔔 <span class="badge"><?php echo $unreadCount > 0 ? $unreadCount : ''; ?></span>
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
                        <p><?php echo sanitize(substr($notif['message'], 0, 60)) . '...'; ?></p>
                        <small><?php echo $notif['created_at']; ?></small>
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
```

Add CSS:
```css
.notification-dropdown {
    position: relative;
    display: inline-block;
}

.notification-btn {
    background: none;
    border: none;
    color: var(--white);
    font-size: 20px;
    cursor: pointer;
    padding: 14px 20px;
    position: relative;
}

.badge {
    position: absolute;
    top: 8px;
    right: 10px;
    background: var(--danger);
    color: white;
    font-size: 11px;
    padding: 2px 6px;
    border-radius: 10px;
    min-width: 18px;
    text-align: center;
}

.notification-panel {
    position: absolute;
    top: 100%;
    right: 0;
    background: var(--white);
    border-radius: var(--radius);
    box-shadow: 0 4px 20px rgba(0,0,0,0.2);
    width: 350px;
    max-height: 400px;
    overflow-y: auto;
    z-index: 100;
}

.notification-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px;
    border-bottom: 1px solid var(--border);
}

.notification-header h3 {
    margin: 0;
    font-size: 16px;
}

.mark-all {
    font-size: 13px;
    color: var(--primary);
    text-decoration: none;
}

.notification-item {
    display: flex;
    gap: 10px;
    padding: 12px 15px;
    border-bottom: 1px solid var(--border);
    text-decoration: none;
    color: var(--dark);
    transition: background 0.2s;
}

.notification-item:hover {
    background: var(--light);
}

.notification-item.read {
    opacity: 0.6;
}

.notif-type {
    width: 8px;
    border-radius: 4px;
    flex-shrink: 0;
}

.type-info { background: var(--info); }
.type-success { background: var(--success); }
.type-warning { background: var(--warning); }
.type-danger { background: var(--danger); }

.notif-content strong {
    display: block;
    font-size: 14px;
}

.notif-content p {
    margin: 4px 0;
    font-size: 13px;
    color: var(--gray);
}

.notif-content small {
    color: var(--gray);
    font-size: 11px;
}

.empty-notif {
    padding: 20px;
    text-align: center;
    color: var(--gray);
}
```

Add JS to `includes/footer.php`:
```javascript
function toggleNotifications() {
    const panel = document.getElementById('notification-panel');
    panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
}

document.addEventListener('click', function(e) {
    const dropdown = document.querySelector('.notification-dropdown');
    if (dropdown && !dropdown.contains(e.target)) {
        const panel = document.getElementById('notification-panel');
        if (panel) panel.style.display = 'none';
    }
});
```

---

## Step 5.4: Trigger Notifications on Actions

### 5.4.1: Appointment Booking

In `veterinary/index.php`, after successful insert:
```php
require_once __DIR__ . '/../includes/notifications.php';
createNotification($DbConnect, $_SESSION['user_id'], 
    'Appointment Booked', 
    'Your appointment for ' . $PetName . ' on ' . $Date . ' has been booked.', 
    'success');
```

### 5.4.2: Pet Adoption

In `adoption/adopt.php`, after successful adoption:
```php
createNotification($DbConnect, $_SESSION['user_id'],
    'Adoption Successful',
    'You have adopted ' . $petName . '! Contact us for pickup details.',
    'success');

// Notify admin
$adminResult = mysqli_query($DbConnect, "SELECT id FROM users WHERE role='admin' LIMIT 1");
$admin = mysqli_fetch_assoc($adminResult);
if ($admin) {
    createNotification($DbConnect, $admin['id'],
        'New Adoption',
        $_SESSION['username'] . ' has adopted ' . $petName,
        'info');
}
```

### 5.4.3: Pet Added

In `adoption/index.php`, after adding pet:
```php
$adminResult = mysqli_query($DbConnect, "SELECT id FROM users WHERE role='admin' LIMIT 1");
$admin = mysqli_fetch_assoc($adminResult);
if ($admin) {
    createNotification($DbConnect, $admin['id'],
        'New Pet Added',
        $PetName . ' has been added to the system.',
        'info');
}
```

---

## Step 5.5: Create Notifications Page

### Create `notifications.php`

```php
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
}

if ($action === 'mark_all') {
    markAllAsRead($DbConnect, $_SESSION['user_id']);
}

$pageTitle = 'Notifications - Pet Management';
require_once __DIR__ . '/includes/header.php';
$notifications = getUserNotifications($DbConnect, $_SESSION['user_id'], 50);
?>

<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<div class="container">
    <h1>Notifications</h1>
    <div class="card">
        <?php if (!empty($notifications)): ?>
            <?php foreach ($notifications as $notif): ?>
                <div class="notif-row <?php echo $notif['is_read'] ? 'read' : ''; ?>">
                    <div class="notif-type-badge type-<?php echo $notif['type']; ?>"></div>
                    <div class="notif-body">
                        <h3><?php echo sanitize($notif['title']); ?></h3>
                        <p><?php echo sanitize($notif['message']); ?></p>
                        <small><?php echo sanitize($notif['created_at']); ?></small>
                    </div>
                    <?php if (!$notif['is_read']): ?>
                        <a href="?action=read&id=<?php echo $notif['id']; ?>" class="btn btn-sm btn-primary">Mark Read</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="empty-state">No notifications</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
```

Add CSS:
```css
.notif-row {
    display: flex;
    gap: 15px;
    padding: 15px;
    border-bottom: 1px solid var(--border);
    align-items: flex-start;
}

.notif-row.read {
    opacity: 0.6;
}

.notif-type-badge {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    margin-top: 5px;
    flex-shrink: 0;
}

.notif-body h3 {
    margin: 0 0 5px;
    font-size: 16px;
}

.notif-body p {
    margin: 0 0 8px;
    color: var(--gray);
}

.notif-body small {
    color: var(--gray);
    font-size: 12px;
}
```

---

## Step 5.6: Email Notifications (Optional)

### 5.6.1: Create `includes/email.php`

```php
<?php
function sendEmail($to, $subject, $body) {
    $headers = "From: noreply@petmanagement.com\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    return mail($to, $subject, $body, $headers);
}

function sendAppointmentConfirmation($email, $petName, $doctorName, $date) {
    $subject = "Appointment Confirmation - Pet Management";
    $body = "
        <h2>Appointment Confirmed</h2>
        <p>Your appointment has been booked successfully.</p>
        <table>
            <tr><td><strong>Pet:</strong></td><td>$petName</td></tr>
            <tr><td><strong>Doctor:</strong></td><td>$doctorName</td></tr>
            <tr><td><strong>Date:</strong></td><td>$date</td></tr>
        </table>
    ";
    return sendEmail($email, $subject, $body);
}
?>
```

### 5.6.2: Add Email Column to Users Table

```sql
ALTER TABLE `users` ADD COLUMN `email` VARCHAR(255) DEFAULT NULL AFTER `role`;
```

### 5.6.3: Trigger Emails

Call `sendAppointmentConfirmation()` after booking if user has email set.

**Note:** PHP `mail()` requires a configured SMTP server. For production, use PHPMailer with SMTP.

---

## Testing Checklist

- [ ] Notification bell shows unread count
- [ ] Clicking bell opens notification panel
- [ ] Notifications appear after booking appointment
- [ ] Notifications appear after adopting pet
- [ ] Admin gets notified of new adoptions
- [ ] Marking as read updates the count
- [ ] Mark all read works
- [ ] Notification panel closes when clicking outside
- [ ] Notifications page shows full list
- [ ] Badge disappears when all read
- [ ] Email sends on appointment booking (if SMTP configured)

<?php
session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pageTitle = 'My Profile - Pet Management';
$currentPage = 'profile';

$stmt = mysqli_prepare($DbConnect, "SELECT id, username, role, created_at FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

require_once __DIR__ . '/includes/header.php';
?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>
<div class="container">
    <div class="card" style="max-width: 600px; margin: 0 auto; padding: 30px;">
        <div style="text-align: center; margin-bottom: 30px;">
            <div style="width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, #667eea, #764ba2); color: white; display: flex; align-items: center; justify-content: center; font-size: 32px; font-weight: 700; margin: 0 auto 15px;">
                <?php echo strtoupper(substr(sanitize($user['username']), 0, 1)); ?>
            </div>
            <h1 style="margin: 0;"><?php echo sanitize($user['username']); ?></h1>
            <span class="status-badge status-<?php echo $user['role'] === 'admin' ? 'confirmed' : ($user['role'] === 'staff' ? 'pending' : 'completed'); ?>">
                <?php echo sanitize(ucfirst($user['role'])); ?>
            </span>
        </div>
        <table style="width: 100%;">
            <tr>
                <td style="padding: 10px; font-weight: 600; color: var(--gray);">User ID</td>
                <td style="padding: 10px;"><?php echo sanitize($user['id']); ?></td>
            </tr>
            <tr>
                <td style="padding: 10px; font-weight: 600; color: var(--gray);">Username</td>
                <td style="padding: 10px;"><?php echo sanitize($user['username']); ?></td>
            </tr>
            <tr>
                <td style="padding: 10px; font-weight: 600; color: var(--gray);">Role</td>
                <td style="padding: 10px;"><?php echo sanitize(ucfirst($user['role'])); ?></td>
            </tr>
            <tr>
                <td style="padding: 10px; font-weight: 600; color: var(--gray);">Member Since</td>
                <td style="padding: 10px;"><?php echo sanitize(date('F j, Y', strtotime($user['created_at']))); ?></td>
            </tr>
        </table>
        <div style="margin-top: 20px; text-align: center;">
            <a href="/pet-management/password_change.php" class="btn btn-primary">Change Password</a>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

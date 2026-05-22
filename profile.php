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
    <div class="card profile-card">
        <div class="profile-header">
            <div class="profile-avatar"><?php echo strtoupper(substr(sanitize($user['username']), 0, 1)); ?></div>
            <h1><?php echo sanitize($user['username']); ?></h1>
            <span class="role-badge role-<?php echo sanitize($user['role']); ?>"><?php echo sanitize(ucfirst($user['role'])); ?></span>
        </div>
        <table class="profile-table">
            <tr><td class="profile-label">User ID</td><td><?php echo sanitize($user['id']); ?></td></tr>
            <tr><td class="profile-label">Username</td><td><?php echo sanitize($user['username']); ?></td></tr>
            <tr><td class="profile-label">Role</td><td><?php echo sanitize(ucfirst($user['role'])); ?></td></tr>
            <tr><td class="profile-label">Member Since</td><td><?php echo sanitize(date('F j, Y', strtotime($user['created_at']))); ?></td></tr>
        </table>
        <div class="profile-actions">
            <a href="/pet-management/password_change.php" class="btn btn-primary">Change Password</a>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

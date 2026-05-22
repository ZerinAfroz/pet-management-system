<?php
session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/audit.php';
requireLogin();

$pageTitle = 'Change Password - Pet Management';
$currentPage = 'password';
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid request.';
    } else {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($currentPassword)) $errors['current_password'] = 'Current password is required';
        if (empty($newPassword)) $errors['new_password'] = 'New password is required';
        if (strlen($newPassword) < 4) $errors['new_password'] = 'Password must be at least 4 characters';
        if ($newPassword !== $confirmPassword) $errors['confirm_password'] = 'Passwords do not match';

        if (empty($errors)) {
            $stmt = mysqli_prepare($DbConnect, "SELECT password FROM users WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if (!$user || !password_verify($currentPassword, $user['password'])) {
                $errors['current_password'] = 'Current password is incorrect';
            } else {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $updateStmt = mysqli_prepare($DbConnect, "UPDATE users SET password = ? WHERE id = ?");
                mysqli_stmt_bind_param($updateStmt, "si", $hashedPassword, $_SESSION['user_id']);
                if (mysqli_stmt_execute($updateStmt)) {
                    logAction($DbConnect, 'UPDATE', 'users', $_SESSION['user_id'], 'Password changed');
                    $success = true;
                    setFlash('success', 'Password changed successfully!');
                } else {
                    $errors['general'] = 'Failed to change password.';
                }
                mysqli_stmt_close($updateStmt);
            }
        }
    }
}

$csrf = generateCSRFToken();
require_once __DIR__ . '/includes/header.php';
?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>
<div class="container">
    <div class="form-container" style="max-width: 500px; margin: 0 auto;">
        <h2>Change Password</h2>
        <?php if ($success): ?>
            <div class="flash flash-success">Password changed successfully!</div>
        <?php endif; ?>
        <?php if (!empty($errors['general'])): ?>
            <div class="flash flash-error"><?php echo sanitize($errors['general']); ?></div>
        <?php endif; ?>
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <div class="form-group">
                <label>Current Password:</label>
                <input type="password" name="current_password" required>
                <?php if (!empty($errors['current_password'])): ?>
                    <ul class="error-list"><li><?php echo sanitize($errors['current_password']); ?></li></ul>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label>New Password (min 4 characters):</label>
                <input type="password" name="new_password" required>
                <?php if (!empty($errors['new_password'])): ?>
                    <ul class="error-list"><li><?php echo sanitize($errors['new_password']); ?></li></ul>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label>Confirm New Password:</label>
                <input type="password" name="confirm_password" required>
                <?php if (!empty($errors['confirm_password'])): ?>
                    <ul class="error-list"><li><?php echo sanitize($errors['confirm_password']); ?></li></ul>
                <?php endif; ?>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Change Password</button>
            <a href="/pet-management/dashboard.php" class="btn btn-danger btn-block" style="margin-top:10px;">Cancel</a>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

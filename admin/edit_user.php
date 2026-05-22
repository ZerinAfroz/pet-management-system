<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';
requireLogin();
requireRole('admin');

$pageTitle = 'Edit User - Pet Management';
$currentPage = 'users';
$errors = [];

$userId = $_GET['id'] ?? '';
if (empty($userId)) {
    setFlash('error', 'No user specified');
    redirect('/pet-management/admin/users.php');
}

$stmt = mysqli_prepare($DbConnect, "SELECT id, username, role FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if (!$user) {
    setFlash('error', 'User not found');
    redirect('/pet-management/admin/users.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid request.';
    } else {
        $username = sanitize($_POST['username']);
        $role = sanitize($_POST['role']);
        $newPassword = $_POST['new_password'] ?? '';

        if (empty($username)) $errors['username'] = 'Username is required';
        if (!in_array($role, ['admin', 'staff', 'user'])) $errors['role'] = 'Valid role required';

        if (empty($errors)) {
            $stmt = mysqli_prepare($DbConnect, "SELECT id FROM users WHERE username = ? AND id != ?");
            mysqli_stmt_bind_param($stmt, "si", $username, $userId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            if (mysqli_stmt_num_rows($stmt) > 0) {
                $errors['username'] = 'Username already exists.';
            }
            mysqli_stmt_close($stmt);
        }

        if (empty($errors)) {
            if (!empty($newPassword)) {
                if (strlen($newPassword) < 4) {
                    $errors['new_password'] = 'Password must be at least 4 characters';
                } else {
                    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    $stmt = mysqli_prepare($DbConnect, "UPDATE users SET username=?, password=?, role=? WHERE id=?");
                    mysqli_stmt_bind_param($stmt, "sssi", $username, $hashedPassword, $role, $userId);
                }
            } else {
                $stmt = mysqli_prepare($DbConnect, "UPDATE users SET username=?, role=? WHERE id=?");
                mysqli_stmt_bind_param($stmt, "ssi", $username, $role, $userId);
            }

            if (empty($errors) && mysqli_stmt_execute($stmt)) {
                logAction($DbConnect, 'UPDATE', 'users', $userId, 'User ' . $username . ' updated (role: ' . $role . ')');
                setFlash('success', 'User updated successfully!');
                redirect('/pet-management/admin/users.php');
            } elseif (empty($errors)) {
                $errors['general'] = 'Failed to update user.';
            }
            mysqli_stmt_close($stmt);
        }
    }
}

$csrf = generateCSRFToken();
require_once __DIR__ . '/../includes/header.php';
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container">
    <div class="form-container">
        <h2>Edit User</h2>
        <?php if (!empty($errors['general'])): ?>
            <div class="flash flash-error"><?php echo sanitize($errors['general']); ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <div class="form-group">
                <label>User ID:</label>
                <input type="text" value="<?php echo sanitize($user['id']); ?>" disabled>
            </div>
            <div class="form-group">
                <label>Username:</label>
                <input type="text" name="username" value="<?php echo sanitize($_POST['username'] ?? $user['username']); ?>" required>
                <?php if (!empty($errors['username'])): ?><ul class="error-list"><li><?php echo sanitize($errors['username']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>New Password (leave blank to keep current):</label>
                <input type="password" name="new_password">
                <?php if (!empty($errors['new_password'])): ?><ul class="error-list"><li><?php echo sanitize($errors['new_password']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Role:</label>
                <select name="role" required>
                    <option value="user" <?php echo (($_POST['role'] ?? $user['role']) === 'user') ? 'selected' : ''; ?>>User</option>
                    <option value="staff" <?php echo (($_POST['role'] ?? $user['role']) === 'staff') ? 'selected' : ''; ?>>Staff</option>
                    <option value="admin" <?php echo (($_POST['role'] ?? $user['role']) === 'admin') ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Update User</button>
            <a href="users.php" class="btn btn-danger btn-block" style="margin-top:10px;">Cancel</a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';
require_once __DIR__ . '/../includes/audit.php';
requireLogin();
requireRole('admin');

$pageTitle = 'Create User - Pet Management';
$currentPage = 'users';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid request.';
    } else {
        $username = sanitize($_POST['username']);
        $password = $_POST['password'];
        $role = sanitize($_POST['role']);

        if (empty($username)) $errors['username'] = 'Username is required';
        if (strlen($password) < 4) $errors['password'] = 'Password must be at least 4 characters';
        if (!in_array($role, ['admin', 'staff', 'user'])) $errors['role'] = 'Valid role required';

        if (empty($errors)) {
            if (checkExists($DbConnect, 'users', 'username', $username)) {
                $errors['username'] = 'Username already exists.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($DbConnect, "INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "sss", $username, $hashedPassword, $role);
                    if (mysqli_stmt_execute($stmt)) {
                        $newUserId = mysqli_insert_id($DbConnect);
                        $adminResult = mysqli_query($DbConnect, "SELECT id FROM users WHERE role='admin'");
                        while ($admin = mysqli_fetch_assoc($adminResult)) {
                            createNotification($DbConnect, $admin['id'], 'New User Created', $username . ' has been added as ' . ucfirst($role) . '.', 'info');
                        }
                        logAction($DbConnect, 'CREATE', 'users', $newUserId, 'User ' . $username . ' created with role ' . $role);
                        setFlash('success', 'User created successfully!');
                    redirect('/pet-management/admin/users.php');
                } else {
                    $errors['general'] = 'Failed to create user.';
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
}

$csrf = generateCSRFToken();
require_once __DIR__ . '/../includes/header.php';
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container">
    <div class="form-container">
        <h2>Create User</h2>
        <?php if (!empty($errors['general'])): ?>
            <div class="flash flash-error"><?php echo sanitize($errors['general']); ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <div class="form-group">
                <label>Username:</label>
                <input type="text" name="username" value="<?php echo sanitize($_POST['username'] ?? ''); ?>" required>
                <?php if (!empty($errors['username'])): ?><ul class="error-list"><li><?php echo sanitize($errors['username']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Password:</label>
                <input type="password" name="password" required>
                <?php if (!empty($errors['password'])): ?><ul class="error-list"><li><?php echo sanitize($errors['password']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Role:</label>
                <select name="role" required>
                    <option value="user" <?php echo (($_POST['role'] ?? '') === 'user') ? 'selected' : ''; ?>>User</option>
                    <option value="staff" <?php echo (($_POST['role'] ?? '') === 'staff') ? 'selected' : ''; ?>>Staff</option>
                    <option value="admin" <?php echo (($_POST['role'] ?? '') === 'admin') ? 'selected' : ''; ?>>Admin</option>
                </select>
                <?php if (!empty($errors['role'])): ?><ul class="error-list"><li><?php echo sanitize($errors['role']); ?></li></ul><?php endif; ?>
            </div>
            <button type="submit" class="btn btn-success btn-block">Create User</button>
            <a href="users.php" class="btn btn-danger btn-block" style="margin-top:10px;">Cancel</a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

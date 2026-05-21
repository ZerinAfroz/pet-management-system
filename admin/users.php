<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole('admin');

$pageTitle = 'User Management - Pet Management';
$currentPage = 'users';

$result = mysqli_query($DbConnect, "SELECT id, username, role, created_at FROM users ORDER BY created_at DESC");
$users = mysqli_fetch_all($result, MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container">
    <h1>User Management</h1>
    <a href="create_user.php" class="btn btn-primary" style="margin-bottom:15px;">+ Add User</a>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Created At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($users)): ?>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo sanitize($user['id']); ?></td>
                            <td><?php echo sanitize($user['username']); ?></td>
                            <td>
                                <span class="role-badge role-<?php echo sanitize($user['role']); ?>">
                                    <?php echo sanitize(ucfirst($user['role'])); ?>
                                </span>
                            </td>
                            <td><?php echo sanitize($user['created_at']); ?></td>
                            <td class="actions">
                                <a href="edit_user.php?id=<?php echo urlencode($user['id']); ?>" class="btn btn-sm btn-primary">Edit</a>
                                <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                    <form method="POST" action="delete_user.php" style="display:inline;" onsubmit="return confirm('Delete this user?');">
                                        <input type="hidden" name="user_id" value="<?php echo sanitize($user['id']); ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                <?php else: ?>
                                    <span style="color:var(--gray);font-size:12px;">(You)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align: center;">No users found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

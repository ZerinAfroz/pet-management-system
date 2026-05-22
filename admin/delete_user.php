<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';
requireLogin();
requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pet-management/admin/users.php');
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Invalid request.');
    redirect('/pet-management/admin/users.php');
}

$userId = (int)($_POST['user_id'] ?? 0);

if ($userId === $_SESSION['user_id']) {
    setFlash('error', 'You cannot delete your own account.');
    redirect('/pet-management/admin/users.php');
}

$stmt = mysqli_prepare($DbConnect, "DELETE FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $userId);
if (mysqli_stmt_execute($stmt)) {
    logAction($DbConnect, 'DELETE', 'users', $userId, 'User deleted');
    setFlash('success', 'User deleted successfully!');
} else {
    setFlash('error', 'Failed to delete user.');
}
mysqli_stmt_close($stmt);

redirect('/pet-management/admin/users.php');
?>

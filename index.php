<?php
session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirect('/pet-management/dashboard.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $errors['general'] = 'Invalid request. Please try again.';
    } else {
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username)) $errors['username'] = 'Username is required';
        if (empty($password)) $errors['password'] = 'Password is required';

        if (empty($errors)) {
            if (login($username, $password)) {
                setFlash('success', 'Welcome back, ' . sanitize($username) . '!');
                redirect('/pet-management/dashboard.php');
            } else {
                $errors['general'] = 'Invalid username or password';
            }
        }
    }
}

$csrf = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Pet Management</title>
    <link rel="stylesheet" href="/pet-management/css/style.css">
</head>
<body>
    <div style="display: flex; justify-content: center; align-items: center; height: 100vh;">
        <div class="login-container">
            <h2>Login</h2>
            <?php if (!empty($errors['general'])): ?>
                <div class="flash flash-error"><?php echo sanitize($errors['general']); ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
                <div class="input-field">
                    <input type="text" name="username" placeholder="Username" required>
                    <?php if (!empty($errors['username'])): ?>
                        <small style="color: #ff6b6b;"><?php echo sanitize($errors['username']); ?></small>
                    <?php endif; ?>
                </div>
                <div class="input-field">
                    <input type="password" name="password" placeholder="Password" required>
                    <?php if (!empty($errors['password'])): ?>
                        <small style="color: #ff6b6b;"><?php echo sanitize($errors['password']); ?></small>
                    <?php endif; ?>
                </div>
                <button class="btn" type="submit">Login</button>
            </form>
            <div style="margin-top: 15px; color: white; font-size: 14px;">
                <p>Default: admin / password</p>
                <p style="margin-top: 8px;">Don't have an account? <a href="/pet-management/register.php" style="color: #ffc107;">Register here</a></p>
            </div>
        </div>
    </div>
</body>
</html>

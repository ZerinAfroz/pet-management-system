<?php
session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/audit.php';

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
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($username)) $errors['username'] = 'Username is required';
        if (empty($password)) $errors['password'] = 'Password is required';
        if (strlen($password) < 4) $errors['password'] = 'Password must be at least 4 characters';
        if ($password !== $confirmPassword) $errors['confirm_password'] = 'Passwords do not match';

        if (empty($errors)) {
            $stmt = mysqli_prepare($DbConnect, "SELECT id FROM users WHERE username = ?");
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            if (mysqli_stmt_num_rows($stmt) > 0) {
                $errors['username'] = 'Username already exists';
            }
            mysqli_stmt_close($stmt);
        }

        if (empty($errors)) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $role = 'user';
            $stmt = mysqli_prepare($DbConnect, "INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sss", $username, $hashedPassword, $role);
            if (mysqli_stmt_execute($stmt)) {
                $newUserId = mysqli_insert_id($DbConnect);

                login($username, $password);

                logAction($DbConnect, 'CREATE', 'users', $newUserId, 'User ' . $username . ' registered');

                setFlash('success', 'Welcome, ' . sanitize($username) . '! Your account has been created.');
                redirect('/pet-management/dashboard.php');
            } else {
                $errors['general'] = 'Registration failed. Please try again.';
            }
            mysqli_stmt_close($stmt);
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
    <title>Register - Pet Management</title>
    <link rel="stylesheet" href="/pet-management/css/style.css">
</head>
<body>
    <div style="display: flex; justify-content: center; align-items: center; min-height: 100vh;">
        <div class="login-container">
            <h2>Create Account</h2>
            <?php if (!empty($errors['general'])): ?>
                <div class="flash flash-error"><?php echo sanitize($errors['general']); ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
                <div class="input-field">
                    <input type="text" name="username" placeholder="Username" value="<?php echo sanitize($_POST['username'] ?? ''); ?>" required>
                    <?php if (!empty($errors['username'])): ?>
                        <small style="color: #ff6b6b;"><?php echo sanitize($errors['username']); ?></small>
                    <?php endif; ?>
                </div>
                <div class="input-field">
                    <input type="password" name="password" placeholder="Password (min 4 characters)" required>
                    <?php if (!empty($errors['password'])): ?>
                        <small style="color: #ff6b6b;"><?php echo sanitize($errors['password']); ?></small>
                    <?php endif; ?>
                </div>
                <div class="input-field">
                    <input type="password" name="confirm_password" placeholder="Confirm Password" required>
                    <?php if (!empty($errors['confirm_password'])): ?>
                        <small style="color: #ff6b6b;"><?php echo sanitize($errors['confirm_password']); ?></small>
                    <?php endif; ?>
                </div>
                <button class="btn" type="submit">Register</button>
            </form>
            <div style="margin-top: 15px; color: white; font-size: 14px; text-align: center;">
                <p>Already have an account? <a href="/pet-management/index.php" style="color: #ffc107;">Login here</a></p>
            </div>
        </div>
    </div>
</body>
</html>

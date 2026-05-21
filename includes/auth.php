<?php
require_once __DIR__ . '/db.php';

function login($username, $password) {
    global $DbConnect;
    $stmt = mysqli_prepare($DbConnect, "SELECT id, password, role FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $username;
        $_SESSION['role'] = $user['role'];
        return true;
    }
    return false;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        setFlash('error', 'Please login to access this page');
        redirect('/pet-management/index.php');
    }
}

function getUserRole() {
    return $_SESSION['role'] ?? 'user';
}

function hasRole($roles) {
    if (!is_array($roles)) {
        $roles = [$roles];
    }
    return in_array(getUserRole(), $roles);
}

function requireRole($roles) {
    requireLogin();
    if (!hasRole($roles)) {
        setFlash('error', 'Access denied. You need ' . implode(' or ', (array)$roles) . ' role.');
        redirect('/pet-management/dashboard.php');
    }
}

function logout() {
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    redirect('/pet-management/index.php');
}
?>

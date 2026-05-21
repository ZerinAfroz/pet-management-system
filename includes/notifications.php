<?php
function createNotification($DbConnect, $userId, $title, $message, $type = 'info') {
    $stmt = mysqli_prepare($DbConnect, "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "isss", $userId, $title, $message, $type);
    return mysqli_stmt_execute($stmt);
}

function getUnreadCount($DbConnect, $userId) {
    $stmt = mysqli_prepare($DbConnect, "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($result)['count'];
}

function getUserNotifications($DbConnect, $userId, $limit = 10) {
    $stmt = mysqli_prepare($DbConnect, "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    mysqli_stmt_bind_param($stmt, "ii", $userId, $limit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

function markAsRead($DbConnect, $notificationId, $userId) {
    $stmt = mysqli_prepare($DbConnect, "UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $notificationId, $userId);
    return mysqli_stmt_execute($stmt);
}

function markAllAsRead($DbConnect, $userId) {
    $stmt = mysqli_prepare($DbConnect, "UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
    mysqli_stmt_bind_param($stmt, "i", $userId);
    return mysqli_stmt_execute($stmt);
}
?>

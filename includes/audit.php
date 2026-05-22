<?php
function logAction($DbConnect, $action, $table, $recordId = null, $details = null) {
    $userId = $_SESSION['user_id'] ?? 0;
    if (!$userId) return false;

    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    $stmt = mysqli_prepare($DbConnect, "INSERT INTO audit_logs (user_id, action, table_name, record_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "isssss", $userId, $action, $table, $recordId, $details, $ip);
    return mysqli_stmt_execute($stmt);
}

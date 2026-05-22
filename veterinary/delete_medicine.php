<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';
require_once __DIR__ . '/../includes/audit.php';
requireLogin();
requireRole(['admin', 'staff']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pet-management/veterinary/medicines.php');
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Invalid request.');
    redirect('/pet-management/veterinary/medicines.php');
}

$medicineId = sanitize($_POST['MedicineID'] ?? '');

$medCheck = mysqli_prepare($DbConnect, "SELECT Name FROM medicine_information WHERE MedicineID = ?");
mysqli_stmt_bind_param($medCheck, "s", $medicineId);
mysqli_stmt_execute($medCheck);
$medResult = mysqli_stmt_get_result($medCheck);
$medInfo = mysqli_fetch_assoc($medResult);
mysqli_stmt_close($medCheck);

$stmt = mysqli_prepare($DbConnect, "DELETE FROM medicine_information WHERE MedicineID = ?");
mysqli_stmt_bind_param($stmt, "s", $medicineId);
if (mysqli_stmt_execute($stmt)) {
    if ($medInfo) {
        $adminResult = mysqli_query($DbConnect, "SELECT id FROM users WHERE role='admin'");
        while ($admin = mysqli_fetch_assoc($adminResult)) {
            createNotification($DbConnect, $admin['id'], 'Medicine Removed', $medInfo['Name'] . ' has been removed from the system.', 'danger');
        }
    }
    logAction($DbConnect, 'DELETE', 'medicine_information', $medicineId, 'Medicine ' . ($medInfo['Name'] ?? $medicineId) . ' deleted');
    setFlash('success', 'Medicine deleted successfully!');
} else {
    setFlash('error', 'Failed to delete medicine.');
}
mysqli_stmt_close($stmt);

redirect('/pet-management/veterinary/medicines.php');
?>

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
    redirect('/pet-management/veterinary/doctors.php');
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Invalid request.');
    redirect('/pet-management/veterinary/doctors.php');
}

$doctorId = sanitize($_POST['DoctorID'] ?? '');

$docCheck = mysqli_prepare($DbConnect, "SELECT Name FROM doctor_information WHERE DoctorID = ?");
mysqli_stmt_bind_param($docCheck, "s", $doctorId);
mysqli_stmt_execute($docCheck);
$docResult = mysqli_stmt_get_result($docCheck);
$docInfo = mysqli_fetch_assoc($docResult);
mysqli_stmt_close($docCheck);

$check = mysqli_prepare($DbConnect, "SELECT AppointmentID FROM appointment_information WHERE DoctorID = ?");
mysqli_stmt_bind_param($check, "s", $doctorId);
mysqli_stmt_execute($check);
mysqli_stmt_store_result($check);
if (mysqli_stmt_num_rows($check) > 0) {
    setFlash('error', 'Cannot delete doctor with existing appointments.');
    redirect('/pet-management/veterinary/doctors.php');
}
mysqli_stmt_close($check);

$stmt = mysqli_prepare($DbConnect, "DELETE FROM doctor_information WHERE DoctorID = ?");
mysqli_stmt_bind_param($stmt, "s", $doctorId);
if (mysqli_stmt_execute($stmt)) {
    if ($docInfo) {
        $adminResult = mysqli_query($DbConnect, "SELECT id FROM users WHERE role='admin'");
        while ($admin = mysqli_fetch_assoc($adminResult)) {
            createNotification($DbConnect, $admin['id'], 'Doctor Removed', $docInfo['Name'] . ' has been removed from the system.', 'danger');
        }
    }
    logAction($DbConnect, 'DELETE', 'doctor_information', $doctorId, 'Doctor ' . ($docInfo['Name'] ?? $doctorId) . ' deleted');
    setFlash('success', 'Doctor deleted successfully!');
} else {
    setFlash('error', 'Failed to delete doctor.');
}
mysqli_stmt_close($stmt);

redirect('/pet-management/veterinary/doctors.php');
?>

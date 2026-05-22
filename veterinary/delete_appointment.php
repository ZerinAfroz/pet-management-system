<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';
require_once __DIR__ . '/../includes/audit.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pet-management/veterinary/appointments.php');
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Invalid request.');
    redirect('/pet-management/veterinary/appointments.php');
}

$appointmentId = sanitize($_POST['AppointmentID'] ?? '');

$checkStmt = mysqli_prepare($DbConnect, "SELECT ap.*, p.PetName, d.Name as DoctorName FROM appointment_information ap JOIN pet_information p ON ap.PetID = p.PetID JOIN doctor_information d ON ap.DoctorID = d.DoctorID WHERE ap.AppointmentID = ?");
mysqli_stmt_bind_param($checkStmt, "s", $appointmentId);
mysqli_stmt_execute($checkStmt);
$aptResult = mysqli_stmt_get_result($checkStmt);
$aptInfo = mysqli_fetch_assoc($aptResult);
mysqli_stmt_close($checkStmt);

$stmt = mysqli_prepare($DbConnect, "DELETE FROM appointment_information WHERE AppointmentID = ?");
mysqli_stmt_bind_param($stmt, "s", $appointmentId);
if (mysqli_stmt_execute($stmt)) {
    if ($aptInfo) {
        $adminResult = mysqli_query($DbConnect, "SELECT id FROM users WHERE role='admin'");
        while ($admin = mysqli_fetch_assoc($adminResult)) {
            createNotification($DbConnect, $admin['id'], 'Appointment Cancelled', 'Appointment for ' . $aptInfo['PetName'] . ' with ' . $aptInfo['DoctorName'] . ' was cancelled.', 'warning');
        }
    }
    logAction($DbConnect, 'DELETE', 'appointment_information', $appointmentId, 'Appointment deleted');
    setFlash('success', 'Appointment deleted successfully!');
} else {
    setFlash('error', 'Failed to delete appointment.');
}
mysqli_stmt_close($stmt);

redirect('/pet-management/veterinary/appointments.php');
?>

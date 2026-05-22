<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';
require_once __DIR__ . '/../includes/audit.php';
requireLogin();
requireRole(['admin', 'staff']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    redirect('/pet-management/veterinary/appointments.php');
}

$appointmentId = sanitize($_POST['AppointmentID']);
$status = sanitize($_POST['status']);

if (!in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'])) {
    setFlash('error', 'Invalid status');
    redirect('/pet-management/veterinary/appointments.php');
}

$stmt = mysqli_prepare($DbConnect, "UPDATE appointment_information SET status=? WHERE AppointmentID=?");
mysqli_stmt_bind_param($stmt, "ss", $status, $appointmentId);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

logAction($DbConnect, 'UPDATE', 'appointment_information', $appointmentId, 'Appointment status changed to ' . $status);

createNotification($DbConnect, $_SESSION['user_id'], 'Appointment ' . ucfirst($status), 'Appointment ' . sanitize($appointmentId) . ' has been ' . $status . '.', 'info');

setFlash('success', 'Appointment status updated to ' . ucfirst($status));
redirect('/pet-management/veterinary/appointments.php');

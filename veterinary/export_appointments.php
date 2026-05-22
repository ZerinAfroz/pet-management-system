<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/export.php';
requireLogin();
requireRole(['admin', 'staff']);

$result = mysqli_query($DbConnect, "SELECT a.AppointmentID, a.PetID, p.PetName, a.DoctorID, d.Name as DoctorName, a.Date, a.Reason, a.status FROM appointment_information a LEFT JOIN pet_information p ON a.PetID = p.PetID LEFT JOIN doctor_information d ON a.DoctorID = d.DoctorID ORDER BY a.Date DESC");
$data = mysqli_fetch_all($result, MYSQLI_NUM);

exportToCSV('appointments_export.csv', ['Appointment ID', 'Pet ID', 'Pet Name', 'Doctor ID', 'Doctor Name', 'Date', 'Reason', 'Status'], $data);

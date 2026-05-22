<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/export.php';
requireLogin();
requireRole(['admin', 'staff']);

$result = mysqli_query($DbConnect, "SELECT DoctorID, Name, Specialization, Contact FROM doctor_information ORDER BY DoctorID");
$data = mysqli_fetch_all($result, MYSQLI_NUM);

exportToCSV('doctors_export.csv', ['Doctor ID', 'Name', 'Specialization', 'Contact'], $data);

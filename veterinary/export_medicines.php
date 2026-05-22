<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/export.php';
requireLogin();
requireRole(['admin', 'staff']);

$result = mysqli_query($DbConnect, "SELECT MedicineID, Name, Description, Price FROM medicine_information ORDER BY MedicineID");
$data = mysqli_fetch_all($result, MYSQLI_NUM);

exportToCSV('medicines_export.csv', ['Medicine ID', 'Name', 'Description', 'Price'], $data);

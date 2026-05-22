<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/export.php';
requireLogin();
requireRole(['admin', 'staff']);

$result = mysqli_query($DbConnect, "SELECT PetID, PetName, Age, Breed, Status FROM pet_information ORDER BY PetID");
$data = mysqli_fetch_all($result, MYSQLI_NUM);

exportToCSV('pets_export.csv', ['Pet ID', 'Name', 'Age', 'Breed', 'Status'], $data);

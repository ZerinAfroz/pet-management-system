<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/export.php';
requireLogin();
requireRole(['admin', 'staff']);

$result = mysqli_query($DbConnect, "SELECT a.AdoptionID, a.PetID, p.PetName, a.AdopterName, a.Contact, a.AdoptionDate FROM adoption a LEFT JOIN pet_information p ON a.PetID = p.PetID ORDER BY a.AdoptionDate DESC");
$data = mysqli_fetch_all($result, MYSQLI_NUM);

exportToCSV('adoptions_export.csv', ['Adoption ID', 'Pet ID', 'Pet Name', 'Adopter', 'Contact', 'Date'], $data);

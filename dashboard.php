<?php
session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pageTitle = 'Dashboard - Pet Management';
require_once __DIR__ . '/includes/header.php';
?>

<div class="hero">
    <h1>Welcome to Pet-Vet & Pet-Adoption</h1>
    <p>Manage your pets, book vet appointments, and find loving homes</p>
</div>

<div class="options">
    <a href="/pet-management/veterinary/index.php" class="option-card">E-VETERINARY</a>
    <a href="/pet-management/adoption/index.php" class="option-card">ADOPT / DONATE</a>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

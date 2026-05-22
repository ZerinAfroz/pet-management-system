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
    redirect('/pet-management/adoption/pets.php');
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Invalid request.');
    redirect('/pet-management/adoption/pets.php');
}

$petId = sanitize($_POST['PetID'] ?? '');

$petCheck = mysqli_prepare($DbConnect, "SELECT PetName FROM pet_information WHERE PetID = ?");
mysqli_stmt_bind_param($petCheck, "s", $petId);
mysqli_stmt_execute($petCheck);
$petResult = mysqli_stmt_get_result($petCheck);
$petInfo = mysqli_fetch_assoc($petResult);
mysqli_stmt_close($petCheck);

$check = mysqli_prepare($DbConnect, "SELECT AdoptionID FROM adoption WHERE PetID = ?");
mysqli_stmt_bind_param($check, "s", $petId);
mysqli_stmt_execute($check);
mysqli_stmt_store_result($check);
if (mysqli_stmt_num_rows($check) > 0) {
    setFlash('error', 'Cannot delete pet with adoption records.');
    redirect('/pet-management/adoption/pets.php');
}
mysqli_stmt_close($check);

$stmt = mysqli_prepare($DbConnect, "DELETE FROM pet_information WHERE PetID = ?");
mysqli_stmt_bind_param($stmt, "s", $petId);
if (mysqli_stmt_execute($stmt)) {
    if ($petInfo) {
        $adminResult = mysqli_query($DbConnect, "SELECT id FROM users WHERE role='admin'");
        while ($admin = mysqli_fetch_assoc($adminResult)) {
            createNotification($DbConnect, $admin['id'], 'Pet Removed', $petInfo['PetName'] . ' has been removed from the system.', 'danger');
        }
    }
    logAction($DbConnect, 'DELETE', 'pet_information', $petId, 'Pet ' . ($petInfo['PetName'] ?? $petId) . ' deleted');
    setFlash('success', 'Pet deleted successfully!');
} else {
    setFlash('error', 'Failed to delete pet.');
}
mysqli_stmt_close($stmt);

redirect('/pet-management/adoption/pets.php');
?>

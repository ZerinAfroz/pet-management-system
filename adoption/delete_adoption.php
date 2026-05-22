<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pet-management/adoption/records.php');
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Invalid request.');
    redirect('/pet-management/adoption/records.php');
}

$adoptionId = sanitize($_POST['AdoptionID'] ?? '');
$revertStatus = isset($_POST['revert_status']);

$stmt = mysqli_prepare($DbConnect, "SELECT PetID FROM adoption WHERE AdoptionID = ?");
mysqli_stmt_bind_param($stmt, "s", $adoptionId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$adoption = mysqli_fetch_assoc($result);

if (!$adoption) {
    setFlash('error', 'Adoption record not found.');
    redirect('/pet-management/adoption/records.php');
}

$petId = $adoption['PetID'];

$deleteStmt = mysqli_prepare($DbConnect, "DELETE FROM adoption WHERE AdoptionID = ?");
mysqli_stmt_bind_param($deleteStmt, "s", $adoptionId);
if (mysqli_stmt_execute($deleteStmt)) {
    if ($revertStatus) {
        $updateStmt = mysqli_prepare($DbConnect, "UPDATE pet_information SET Status='available' WHERE PetID=?");
        mysqli_stmt_bind_param($updateStmt, "s", $petId);
        mysqli_stmt_execute($updateStmt);
        mysqli_stmt_close($updateStmt);
    }
    logAction($DbConnect, 'DELETE', 'adoption', $adoptionId, 'Adoption record deleted, pet status reverted: ' . ($revertStatus ? 'yes' : 'no'));
    setFlash('success', 'Adoption record deleted successfully!');
} else {
    setFlash('error', 'Failed to delete adoption record.');
}
mysqli_stmt_close($deleteStmt);

redirect('/pet-management/adoption/records.php');
?>

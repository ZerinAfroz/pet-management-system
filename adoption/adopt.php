<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';
require_once __DIR__ . '/../includes/audit.php';
requireLogin();

$pageTitle = 'Adopt Pet - Pet Management';
$currentPage = 'pets';
$errors = [];

$petId = $_GET['id'] ?? '';
if (empty($petId)) {
    setFlash('error', 'No pet specified');
    redirect('/pet-management/adoption/pets.php');
}

$stmt = mysqli_prepare($DbConnect, "SELECT PetID, PetName, Age, Breed, Status FROM pet_information WHERE PetID = ?");
mysqli_stmt_bind_param($stmt, "s", $petId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$pet = mysqli_fetch_assoc($result);

if (!$pet) {
    setFlash('error', 'Pet not found');
    redirect('/pet-management/adoption/pets.php');
}

if ($pet['Status'] !== 'available') {
    setFlash('error', 'This pet is not available for adoption');
    redirect('/pet-management/adoption/pets.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid request.';
    } else {
        $AdopterName = sanitize($_POST['AdopterName']);
        $Contact = sanitize($_POST['Contact']);
        $Address = sanitize($_POST['Address']);
        $Reason = sanitize($_POST['Reason']);

        if (empty($AdopterName)) $errors['AdopterName'] = 'Name is required';
        if (empty($Contact)) $errors['Contact'] = 'Contact is required';
        if (empty($Address)) $errors['Address'] = 'Address is required';
        if (empty($Reason)) $errors['Reason'] = 'Reason is required';

        if (empty($errors)) {
            $adoptionId = 'AD' . str_pad((string)random_int(1, 999), 3, '0', STR_PAD_LEFT);

            $stmt = mysqli_prepare($DbConnect, "INSERT INTO adoption (AdoptionID, PetID, AdopterName, Contact, Address, Reason, AdoptionDate, user_id) VALUES (?, ?, ?, ?, ?, ?, CURDATE(), ?)");
            mysqli_stmt_bind_param($stmt, "ssssssi", $adoptionId, $petId, $AdopterName, $Contact, $Address, $Reason, $_SESSION['user_id']);
            if (mysqli_stmt_execute($stmt)) {
                $updateStmt = mysqli_prepare($DbConnect, "UPDATE pet_information SET Status='adopted' WHERE PetID=?");
                mysqli_stmt_bind_param($updateStmt, "s", $petId);
                mysqli_stmt_execute($updateStmt);
                mysqli_stmt_close($updateStmt);

                createNotification($DbConnect, $_SESSION['user_id'], 'Adoption Successful', 'You have adopted ' . $pet['PetName'] . '! Contact us for pickup details.', 'success');

                $adminResult = mysqli_query($DbConnect, "SELECT id FROM users WHERE role='admin' LIMIT 1");
                $admin = mysqli_fetch_assoc($adminResult);
                if ($admin) {
                    createNotification($DbConnect, $admin['id'], 'New Adoption', $_SESSION['username'] . ' has adopted ' . $pet['PetName'], 'info');
                }

                logAction($DbConnect, 'CREATE', 'adoption', $adoptionId, 'Pet ' . $pet['PetName'] . ' adopted by ' . $AdopterName);

                setFlash('success', 'Adoption successful! ' . $pet['PetName'] . ' has been adopted.');
                redirect('/pet-management/adoption/records.php');
            } else {
                $errors['general'] = 'Failed to process adoption.';
            }
            mysqli_stmt_close($stmt);
        }
    }
}

$csrf = generateCSRFToken();
require_once __DIR__ . '/../includes/header.php';
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container">
    <div class="form-container">
        <h2>Adopt <?php echo sanitize($pet['PetName']); ?></h2>
        <p style="text-align:center;color:var(--gray);margin-bottom:20px;">
            <?php echo sanitize($pet['Breed']); ?>, Age: <?php echo sanitize($pet['Age']); ?> years
        </p>
        <?php if (!empty($errors['general'])): ?>
            <div class="flash flash-error"><?php echo sanitize($errors['general']); ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <div class="form-group">
                <label>Your Name:</label>
                <input type="text" name="AdopterName" value="<?php echo sanitize($_POST['AdopterName'] ?? ''); ?>" required>
                <?php if (!empty($errors['AdopterName'])): ?><ul class="error-list"><li><?php echo sanitize($errors['AdopterName']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Contact:</label>
                <input type="text" name="Contact" value="<?php echo sanitize($_POST['Contact'] ?? ''); ?>" required>
                <?php if (!empty($errors['Contact'])): ?><ul class="error-list"><li><?php echo sanitize($errors['Contact']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Address:</label>
                <textarea name="Address" rows="3" required><?php echo sanitize($_POST['Address'] ?? ''); ?></textarea>
                <?php if (!empty($errors['Address'])): ?><ul class="error-list"><li><?php echo sanitize($errors['Address']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Reason for Adoption:</label>
                <textarea name="Reason" rows="3" required><?php echo sanitize($_POST['Reason'] ?? ''); ?></textarea>
                <?php if (!empty($errors['Reason'])): ?><ul class="error-list"><li><?php echo sanitize($errors['Reason']); ?></li></ul><?php endif; ?>
            </div>
            <button type="submit" class="btn btn-success btn-block">Complete Adoption</button>
            <a href="pets.php" class="btn btn-danger btn-block" style="margin-top:10px;">Cancel</a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

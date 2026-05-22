<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload_helper.php';
require_once __DIR__ . '/../includes/notifications.php';
require_once __DIR__ . '/../includes/audit.php';
requireLogin();
requireRole(['admin', 'staff']);

$pageTitle = 'Edit Pet - Pet Management';
$currentPage = 'pets';
$errors = [];

$petId = $_GET['id'] ?? '';
if (empty($petId)) {
    setFlash('error', 'No pet specified');
    redirect('/pet-management/adoption/pets.php');
}

$stmt = mysqli_prepare($DbConnect, "SELECT PetID, PetName, Age, Breed, Status, photo FROM pet_information WHERE PetID = ?");
mysqli_stmt_bind_param($stmt, "s", $petId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$pet = mysqli_fetch_assoc($result);

if (!$pet) {
    setFlash('error', 'Pet not found');
    redirect('/pet-management/adoption/pets.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid request.';
    } else {
        $PetName = sanitize($_POST['PetName']);
        $Age = (int)$_POST['Age'];
        $Breed = sanitize($_POST['Breed']);
        $Status = sanitize($_POST['Status']);

        if (empty($PetName)) $errors['PetName'] = 'Name is required';
        if ($Age < 0) $errors['Age'] = 'Valid age required';
        if (empty($Breed)) $errors['Breed'] = 'Breed is required';
        if (!in_array($Status, ['available', 'adopted'])) $errors['Status'] = 'Valid status required';

        if (empty($errors)) {
            if (!empty($_FILES['photo']['name'])) {
                $upload = uploadPetPhoto($_FILES['photo'], $petId);
                if ($upload['success']) {
                    if (!empty($pet['photo'])) {
                        deletePetPhoto($pet['photo']);
                    }
                    $photoStmt = mysqli_prepare($DbConnect, "UPDATE pet_information SET photo=? WHERE PetID=?");
                    mysqli_stmt_bind_param($photoStmt, "ss", $upload['filename'], $petId);
                    mysqli_stmt_execute($photoStmt);
                    mysqli_stmt_close($photoStmt);
                }
            }

            $stmt = mysqli_prepare($DbConnect, "UPDATE pet_information SET PetName=?, Age=?, Breed=?, Status=? WHERE PetID=?");
            mysqli_stmt_bind_param($stmt, "sisss", $PetName, $Age, $Breed, $Status, $petId);
            if (mysqli_stmt_execute($stmt)) {
                $adminResult = mysqli_query($DbConnect, "SELECT id FROM users WHERE role='admin'");
                while ($admin = mysqli_fetch_assoc($adminResult)) {
                    createNotification($DbConnect, $admin['id'], 'Pet Updated', $PetName . ' has been updated.', 'info');
                }
                logAction($DbConnect, 'UPDATE', 'pet_information', $petId, 'Pet ' . $PetName . ' updated');
                setFlash('success', 'Pet updated successfully!');
                redirect('/pet-management/adoption/pets.php');
            } else {
                $errors['general'] = 'Failed to update pet.';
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
        <h2>Edit Pet</h2>
        <?php if (!empty($errors['general'])): ?>
            <div class="flash flash-error"><?php echo sanitize($errors['general']); ?></div>
        <?php endif; ?>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <div class="form-group">
                <label>Pet ID:</label>
                <input type="text" value="<?php echo sanitize($pet['PetID']); ?>" disabled>
            </div>
            <div class="form-group">
                <label>Current Photo:</label>
                <?php if (!empty($pet['photo'])): ?>
                    <img src="/pet-management/assets/uploads/pets/<?php echo sanitize($pet['photo']); ?>" alt="<?php echo sanitize($pet['PetName']); ?>" class="pet-thumb-edit">
                <?php else: ?>
                    <p style="color:var(--gray);font-size:14px;">No photo uploaded</p>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="photo">Change Photo:</label>
                <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp,image/gif">
                <small style="color:var(--gray);">Max 5MB. JPG, PNG, WebP, GIF.</small>
            </div>
            <div class="form-group">
                <label>Pet Name:</label>
                <input type="text" name="PetName" value="<?php echo sanitize($_POST['PetName'] ?? $pet['PetName']); ?>" required>
                <?php if (!empty($errors['PetName'])): ?><ul class="error-list"><li><?php echo sanitize($errors['PetName']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Age:</label>
                <input type="number" name="Age" value="<?php echo sanitize($_POST['Age'] ?? $pet['Age']); ?>" min="0" required>
                <?php if (!empty($errors['Age'])): ?><ul class="error-list"><li><?php echo sanitize($errors['Age']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Breed:</label>
                <input type="text" name="Breed" value="<?php echo sanitize($_POST['Breed'] ?? $pet['Breed']); ?>" required>
                <?php if (!empty($errors['Breed'])): ?><ul class="error-list"><li><?php echo sanitize($errors['Breed']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Status:</label>
                <select name="Status" required>
                    <option value="available" <?php echo (($_POST['Status'] ?? $pet['Status']) === 'available') ? 'selected' : ''; ?>>Available</option>
                    <option value="adopted" <?php echo (($_POST['Status'] ?? $pet['Status']) === 'adopted') ? 'selected' : ''; ?>>Adopted</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Update Pet</button>
            <a href="pets.php" class="btn btn-danger btn-block" style="margin-top:10px;">Cancel</a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

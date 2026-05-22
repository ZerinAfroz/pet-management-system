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

$pageTitle = 'Donate Pet - Pet Management';
$currentPage = 'donate';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid request. Please try again.';
    } else {
        $validationErrors = validatePetInput($_POST);
        if (!empty($validationErrors)) {
            $errors = $validationErrors;
        } else {
            $PetID = sanitize($_POST['PetID']);
            $PetName = sanitize($_POST['PetName']);
            $Age = (int)$_POST['Age'];
            $Breed = sanitize($_POST['Breed']);
            $Status = sanitize($_POST['Status']);

            $check = mysqli_prepare($DbConnect, "SELECT PetID FROM pet_information WHERE PetID = ?");
            mysqli_stmt_bind_param($check, "s", $PetID);
            mysqli_stmt_execute($check);
            mysqli_stmt_store_result($check);
            if (mysqli_stmt_num_rows($check) > 0) {
                $errors['PetID'] = 'This Pet ID already exists. Please use a different one.';
            }
            mysqli_stmt_close($check);

            if (empty($errors)) {
                $stmt = mysqli_prepare($DbConnect, "INSERT INTO pet_information (PetID, PetName, Age, Breed, Status) VALUES (?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "ssiss", $PetID, $PetName, $Age, $Breed, $Status);
                
                    if (mysqli_stmt_execute($stmt)) {
                    if (!empty($_FILES['photo']['name'])) {
                        $upload = uploadPetPhoto($_FILES['photo'], $PetID);
                        if ($upload['success']) {
                            $updateStmt = mysqli_prepare($DbConnect, "UPDATE pet_information SET photo=? WHERE PetID=?");
                            mysqli_stmt_bind_param($updateStmt, "ss", $upload['filename'], $PetID);
                            mysqli_stmt_execute($updateStmt);
                            mysqli_stmt_close($updateStmt);
                        }
                    }

                    $adminResult = mysqli_query($DbConnect, "SELECT id FROM users WHERE role='admin' LIMIT 1");
                    $admin = mysqli_fetch_assoc($adminResult);
                    if ($admin) {
                        createNotification($DbConnect, $admin['id'], 'New Pet Added', $PetName . ' has been added to the system.', 'info');
                    }

                    logAction($DbConnect, 'CREATE', 'pet_information', $PetID, 'Pet ' . $PetName . ' added');

                    setFlash('success', 'Pet added successfully!');
                    redirect('/pet-management/adoption/pets.php');
                } else {
                    $errors['general'] = 'Failed to add pet. Please try again.';
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
}

$csrf = generateCSRFToken();
require_once __DIR__ . '/../includes/header.php';
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container">
    <div class="hero">
        <h1>Welcome to Pet Adoption</h1>
        <p class="motto" style="color: white;">"Create happiness, save lives..."</p>
    </div>

    <div class="form-container">
        <h2>Donate Pet</h2>
        <?php if (!empty($errors['general'])): ?>
            <div class="flash flash-error"><?php echo sanitize($errors['general']); ?></div>
        <?php endif; ?>
        <form method="POST" action="" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <div class="form-group">
                <label for="pet-id">Pet ID:</label>
                <input type="text" id="pet-id" name="PetID" value="<?php echo sanitize($_POST['PetID'] ?? ''); ?>" required>
                <?php if (!empty($errors['PetID'])): ?>
                    <ul class="error-list"><li><?php echo sanitize($errors['PetID']); ?></li></ul>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="pet-name">Pet Name:</label>
                <input type="text" id="pet-name" name="PetName" value="<?php echo sanitize($_POST['PetName'] ?? ''); ?>" required>
                <?php if (!empty($errors['PetName'])): ?>
                    <ul class="error-list"><li><?php echo sanitize($errors['PetName']); ?></li></ul>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="age">Age:</label>
                <input type="number" id="age" name="Age" value="<?php echo sanitize($_POST['Age'] ?? ''); ?>" min="0" required>
                <?php if (!empty($errors['Age'])): ?>
                    <ul class="error-list"><li><?php echo sanitize($errors['Age']); ?></li></ul>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="breed">Breed:</label>
                <input type="text" id="breed" name="Breed" value="<?php echo sanitize($_POST['Breed'] ?? ''); ?>" required>
                <?php if (!empty($errors['Breed'])): ?>
                    <ul class="error-list"><li><?php echo sanitize($errors['Breed']); ?></li></ul>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="status">Status:</label>
                <select id="status" name="Status" required>
                    <option value="available" <?php echo (($_POST['Status'] ?? '') === 'available') ? 'selected' : ''; ?>>Available</option>
                    <option value="adopted" <?php echo (($_POST['Status'] ?? '') === 'adopted') ? 'selected' : ''; ?>>Adopted</option>
                </select>
                <?php if (!empty($errors['Status'])): ?>
                    <ul class="error-list"><li><?php echo sanitize($errors['Status']); ?></li></ul>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="photo">Pet Photo:</label>
                <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp,image/gif">
                <small style="color:var(--gray);">Optional. Max 5MB. JPG, PNG, WebP, GIF.</small>
            </div>
            <button type="submit" class="btn btn-success btn-block">Add to Pet List</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

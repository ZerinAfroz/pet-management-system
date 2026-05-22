<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';
requireLogin();
requireRole(['admin', 'staff']);

$pageTitle = 'Edit Medicine - Pet Management';
$currentPage = 'medicines';
$errors = [];

$medicineId = $_GET['id'] ?? '';
if (empty($medicineId)) {
    setFlash('error', 'No medicine specified');
    redirect('/pet-management/veterinary/medicines.php');
}

$stmt = mysqli_prepare($DbConnect, "SELECT MedicineID, Name, Description, Price FROM medicine_information WHERE MedicineID = ?");
mysqli_stmt_bind_param($stmt, "s", $medicineId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$medicine = mysqli_fetch_assoc($result);

if (!$medicine) {
    setFlash('error', 'Medicine not found');
    redirect('/pet-management/veterinary/medicines.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid request.';
    } else {
        $Name = sanitize($_POST['Name']);
        $Description = sanitize($_POST['Description']);
        $Price = (float)$_POST['Price'];

        if (empty($Name)) $errors['Name'] = 'Name is required';
        if ($Price < 0) $errors['Price'] = 'Valid price required';

        if (empty($errors)) {
            $stmt = mysqli_prepare($DbConnect, "UPDATE medicine_information SET Name=?, Description=?, Price=? WHERE MedicineID=?");
            mysqli_stmt_bind_param($stmt, "ssds", $Name, $Description, $Price, $medicineId);
            if (mysqli_stmt_execute($stmt)) {
                logAction($DbConnect, 'UPDATE', 'medicine_information', $medicineId, 'Medicine ' . $Name . ' updated');
                setFlash('success', 'Medicine updated successfully!');
                redirect('/pet-management/veterinary/medicines.php');
            } else {
                $errors['general'] = 'Failed to update medicine.';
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
        <h2>Edit Medicine</h2>
        <?php if (!empty($errors['general'])): ?>
            <div class="flash flash-error"><?php echo sanitize($errors['general']); ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <div class="form-group">
                <label>Medicine ID:</label>
                <input type="text" value="<?php echo sanitize($medicine['MedicineID']); ?>" disabled>
            </div>
            <div class="form-group">
                <label>Name:</label>
                <input type="text" name="Name" value="<?php echo sanitize($_POST['Name'] ?? $medicine['Name']); ?>" required>
                <?php if (!empty($errors['Name'])): ?><ul class="error-list"><li><?php echo sanitize($errors['Name']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Description:</label>
                <textarea name="Description" rows="3"><?php echo sanitize($_POST['Description'] ?? $medicine['Description']); ?></textarea>
            </div>
            <div class="form-group">
                <label>Price ($):</label>
                <input type="number" name="Price" value="<?php echo sanitize($_POST['Price'] ?? $medicine['Price']); ?>" min="0" step="0.01" required>
                <?php if (!empty($errors['Price'])): ?><ul class="error-list"><li><?php echo sanitize($errors['Price']); ?></li></ul><?php endif; ?>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Update Medicine</button>
            <a href="medicines.php" class="btn btn-danger btn-block" style="margin-top:10px;">Cancel</a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

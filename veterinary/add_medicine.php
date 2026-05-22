<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';
require_once __DIR__ . '/../includes/audit.php';
requireLogin();
requireRole(['admin', 'staff']);

$pageTitle = 'Add Medicine - Pet Management';
$currentPage = 'medicines';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid request.';
    } else {
        $MedicineID = sanitize($_POST['MedicineID']);
        $Name = sanitize($_POST['Name']);
        $Description = sanitize($_POST['Description']);
        $Price = (float)$_POST['Price'];

        if (empty($MedicineID)) $errors['MedicineID'] = 'Medicine ID is required';
        if (empty($Name)) $errors['Name'] = 'Name is required';
        if ($Price < 0) $errors['Price'] = 'Valid price required';

        if (empty($errors)) {
            if (checkExists($DbConnect, 'medicine_information', 'MedicineID', $MedicineID)) {
                $errors['MedicineID'] = 'This Medicine ID already exists.';
            } else {
                $stmt = mysqli_prepare($DbConnect, "INSERT INTO medicine_information (MedicineID, Name, Description, Price) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "sssd", $MedicineID, $Name, $Description, $Price);
                    if (mysqli_stmt_execute($stmt)) {
                        $adminResult = mysqli_query($DbConnect, "SELECT id FROM users WHERE role='admin'");
                        while ($admin = mysqli_fetch_assoc($adminResult)) {
                            createNotification($DbConnect, $admin['id'], 'New Medicine Added', $Name . ' ($' . number_format($Price, 2) . ') has been added.', 'info');
                        }
                        logAction($DbConnect, 'CREATE', 'medicine_information', $MedicineID, 'Medicine ' . $Name . ' added');
                        setFlash('success', 'Medicine added successfully!');
                    redirect('/pet-management/veterinary/medicines.php');
                } else {
                    $errors['general'] = 'Failed to add medicine.';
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
    <div class="form-container">
        <h2>Add Medicine</h2>
        <?php if (!empty($errors['general'])): ?>
            <div class="flash flash-error"><?php echo sanitize($errors['general']); ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <div class="form-group">
                <label>Medicine ID:</label>
                <input type="text" name="MedicineID" value="<?php echo sanitize($_POST['MedicineID'] ?? ''); ?>" required>
                <?php if (!empty($errors['MedicineID'])): ?><ul class="error-list"><li><?php echo sanitize($errors['MedicineID']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Name:</label>
                <input type="text" name="Name" value="<?php echo sanitize($_POST['Name'] ?? ''); ?>" required>
                <?php if (!empty($errors['Name'])): ?><ul class="error-list"><li><?php echo sanitize($errors['Name']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Description:</label>
                <textarea name="Description" rows="3"><?php echo sanitize($_POST['Description'] ?? ''); ?></textarea>
            </div>
            <div class="form-group">
                <label>Price ($):</label>
                <input type="number" name="Price" value="<?php echo sanitize($_POST['Price'] ?? ''); ?>" min="0" step="0.01" required>
                <?php if (!empty($errors['Price'])): ?><ul class="error-list"><li><?php echo sanitize($errors['Price']); ?></li></ul><?php endif; ?>
            </div>
            <button type="submit" class="btn btn-success btn-block">Add Medicine</button>
            <a href="medicines.php" class="btn btn-danger btn-block" style="margin-top:10px;">Cancel</a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

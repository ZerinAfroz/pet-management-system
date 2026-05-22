<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';
require_once __DIR__ . '/../includes/audit.php';
requireLogin();
requireRole(['admin', 'staff']);

$pageTitle = 'Add Doctor - Pet Management';
$currentPage = 'doctors';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid request.';
    } else {
        $DoctorID = sanitize($_POST['DoctorID']);
        $Name = sanitize($_POST['Name']);
        $Specialization = sanitize($_POST['Specialization']);
        $Contact = sanitize($_POST['Contact']);

        if (empty($DoctorID)) $errors['DoctorID'] = 'Doctor ID is required';
        if (empty($Name)) $errors['Name'] = 'Name is required';
        if (empty($Specialization)) $errors['Specialization'] = 'Specialization is required';
        if (empty($Contact)) $errors['Contact'] = 'Contact is required';

        if (empty($errors)) {
            if (checkExists($DbConnect, 'doctor_information', 'DoctorID', $DoctorID)) {
                $errors['DoctorID'] = 'This Doctor ID already exists.';
            } else {
                $stmt = mysqli_prepare($DbConnect, "INSERT INTO doctor_information (DoctorID, Name, Specialization, Contact) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "ssss", $DoctorID, $Name, $Specialization, $Contact);
                    if (mysqli_stmt_execute($stmt)) {
                        $adminResult = mysqli_query($DbConnect, "SELECT id FROM users WHERE role='admin'");
                        while ($admin = mysqli_fetch_assoc($adminResult)) {
                            createNotification($DbConnect, $admin['id'], 'New Doctor Added', $Name . ' (' . $Specialization . ') has been added.', 'info');
                        }
                        logAction($DbConnect, 'CREATE', 'doctor_information', $DoctorID, 'Doctor ' . $Name . ' added');
                        setFlash('success', 'Doctor added successfully!');
                    redirect('/pet-management/veterinary/doctors.php');
                } else {
                    $errors['general'] = 'Failed to add doctor.';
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
        <h2>Add Doctor</h2>
        <?php if (!empty($errors['general'])): ?>
            <div class="flash flash-error"><?php echo sanitize($errors['general']); ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <div class="form-group">
                <label>Doctor ID:</label>
                <input type="text" name="DoctorID" value="<?php echo sanitize($_POST['DoctorID'] ?? ''); ?>" required>
                <?php if (!empty($errors['DoctorID'])): ?><ul class="error-list"><li><?php echo sanitize($errors['DoctorID']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Name:</label>
                <input type="text" name="Name" value="<?php echo sanitize($_POST['Name'] ?? ''); ?>" required>
                <?php if (!empty($errors['Name'])): ?><ul class="error-list"><li><?php echo sanitize($errors['Name']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Specialization:</label>
                <input type="text" name="Specialization" value="<?php echo sanitize($_POST['Specialization'] ?? ''); ?>" required>
                <?php if (!empty($errors['Specialization'])): ?><ul class="error-list"><li><?php echo sanitize($errors['Specialization']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Contact:</label>
                <input type="text" name="Contact" value="<?php echo sanitize($_POST['Contact'] ?? ''); ?>" required>
                <?php if (!empty($errors['Contact'])): ?><ul class="error-list"><li><?php echo sanitize($errors['Contact']); ?></li></ul><?php endif; ?>
            </div>
            <button type="submit" class="btn btn-success btn-block">Add Doctor</button>
            <a href="doctors.php" class="btn btn-danger btn-block" style="margin-top:10px;">Cancel</a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

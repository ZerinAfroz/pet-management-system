<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';
requireLogin();
requireRole(['admin', 'staff']);

$pageTitle = 'Edit Doctor - Pet Management';
$currentPage = 'doctors';
$errors = [];

$doctorId = $_GET['id'] ?? '';
if (empty($doctorId)) {
    setFlash('error', 'No doctor specified');
    redirect('/pet-management/veterinary/doctors.php');
}

$stmt = mysqli_prepare($DbConnect, "SELECT DoctorID, Name, Specialization, Contact FROM doctor_information WHERE DoctorID = ?");
mysqli_stmt_bind_param($stmt, "s", $doctorId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$doctor = mysqli_fetch_assoc($result);

if (!$doctor) {
    setFlash('error', 'Doctor not found');
    redirect('/pet-management/veterinary/doctors.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid request.';
    } else {
        $Name = sanitize($_POST['Name']);
        $Specialization = sanitize($_POST['Specialization']);
        $Contact = sanitize($_POST['Contact']);

        if (empty($Name)) $errors['Name'] = 'Name is required';
        if (empty($Specialization)) $errors['Specialization'] = 'Specialization is required';
        if (empty($Contact)) $errors['Contact'] = 'Contact is required';

        if (empty($errors)) {
            $stmt = mysqli_prepare($DbConnect, "UPDATE doctor_information SET Name=?, Specialization=?, Contact=? WHERE DoctorID=?");
            mysqli_stmt_bind_param($stmt, "ssss", $Name, $Specialization, $Contact, $doctorId);
            if (mysqli_stmt_execute($stmt)) {
                logAction($DbConnect, 'UPDATE', 'doctor_information', $doctorId, 'Doctor ' . $Name . ' updated');
                setFlash('success', 'Doctor updated successfully!');
                redirect('/pet-management/veterinary/doctors.php');
            } else {
                $errors['general'] = 'Failed to update doctor.';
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
        <h2>Edit Doctor</h2>
        <?php if (!empty($errors['general'])): ?>
            <div class="flash flash-error"><?php echo sanitize($errors['general']); ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <div class="form-group">
                <label>Doctor ID:</label>
                <input type="text" value="<?php echo sanitize($doctor['DoctorID']); ?>" disabled>
            </div>
            <div class="form-group">
                <label>Name:</label>
                <input type="text" name="Name" value="<?php echo sanitize($_POST['Name'] ?? $doctor['Name']); ?>" required>
                <?php if (!empty($errors['Name'])): ?><ul class="error-list"><li><?php echo sanitize($errors['Name']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Specialization:</label>
                <input type="text" name="Specialization" value="<?php echo sanitize($_POST['Specialization'] ?? $doctor['Specialization']); ?>" required>
                <?php if (!empty($errors['Specialization'])): ?><ul class="error-list"><li><?php echo sanitize($errors['Specialization']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Contact:</label>
                <input type="text" name="Contact" value="<?php echo sanitize($_POST['Contact'] ?? $doctor['Contact']); ?>" required>
                <?php if (!empty($errors['Contact'])): ?><ul class="error-list"><li><?php echo sanitize($errors['Contact']); ?></li></ul><?php endif; ?>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Update Doctor</button>
            <a href="doctors.php" class="btn btn-danger btn-block" style="margin-top:10px;">Cancel</a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

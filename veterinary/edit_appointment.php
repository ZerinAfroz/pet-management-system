<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';
require_once __DIR__ . '/../includes/audit.php';
requireLogin();

$pageTitle = 'Edit Appointment - Pet Management';
$currentPage = 'appointments';
$errors = [];

$appointmentId = $_GET['id'] ?? '';
if (empty($appointmentId)) {
    setFlash('error', 'No appointment specified');
    redirect('/pet-management/veterinary/appointments.php');
}

$stmt = mysqli_prepare($DbConnect, "SELECT * FROM appointment_information WHERE AppointmentID = ?");
mysqli_stmt_bind_param($stmt, "s", $appointmentId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$appointment = mysqli_fetch_assoc($result);

if (!$appointment) {
    setFlash('error', 'Appointment not found');
    redirect('/pet-management/veterinary/appointments.php');
}

$petResult = mysqli_query($DbConnect, "SELECT PetID, PetName FROM pet_information");
$pets = mysqli_fetch_all($petResult, MYSQLI_ASSOC);

$doctorResult = mysqli_query($DbConnect, "SELECT DoctorID, Name FROM doctor_information");
$doctors = mysqli_fetch_all($doctorResult, MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid request.';
    } else {
        $PetID = sanitize($_POST['PetID']);
        $DoctorID = sanitize($_POST['DoctorID']);
        $Date = sanitize($_POST['Date']);
        $Reason = sanitize($_POST['Reason']);

        if (empty($PetID)) $errors['PetID'] = 'Pet is required';
        if (empty($DoctorID)) $errors['DoctorID'] = 'Doctor is required';
        if (empty($Date)) $errors['Date'] = 'Date is required';
        if (empty($Reason)) $errors['Reason'] = 'Reason is required';

        if (empty($errors)) {
            $stmt = mysqli_prepare($DbConnect, "UPDATE appointment_information SET PetID=?, DoctorID=?, Date=?, Reason=? WHERE AppointmentID=?");
            mysqli_stmt_bind_param($stmt, "sssss", $PetID, $DoctorID, $Date, $Reason, $appointmentId);
            if (mysqli_stmt_execute($stmt)) {
                $petStmt = mysqli_prepare($DbConnect, "SELECT PetName FROM pet_information WHERE PetID = ?");
                mysqli_stmt_bind_param($petStmt, "s", $PetID);
                mysqli_stmt_execute($petStmt);
                $petRes = mysqli_stmt_get_result($petStmt);
                $petInfo = mysqli_fetch_assoc($petRes);
                mysqli_stmt_close($petStmt);

                $adminResult = mysqli_query($DbConnect, "SELECT id FROM users WHERE role='admin'");
                while ($admin = mysqli_fetch_assoc($adminResult)) {
                    createNotification($DbConnect, $admin['id'], 'Appointment Updated', 'Appointment for ' . ($petInfo['PetName'] ?? $PetID) . ' has been rescheduled to ' . $Date . '.', 'info');
                }

                logAction($DbConnect, 'UPDATE', 'appointment_information', $AppointmentID, 'Appointment rescheduled to ' . $Date);

                setFlash('success', 'Appointment updated successfully!');
                redirect('/pet-management/veterinary/appointments.php');
            } else {
                $errors['general'] = 'Failed to update appointment.';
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
        <h2>Edit Appointment</h2>
        <?php if (!empty($errors['general'])): ?>
            <div class="flash flash-error"><?php echo sanitize($errors['general']); ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <div class="form-group">
                <label>Appointment ID:</label>
                <input type="text" value="<?php echo sanitize($appointment['AppointmentID']); ?>" disabled>
            </div>
            <div class="form-group">
                <label>Pet:</label>
                <select name="PetID" required>
                    <option value="">Select a Pet</option>
                    <?php foreach ($pets as $pet): ?>
                        <option value="<?php echo sanitize($pet['PetID']); ?>" <?php echo ($_POST['PetID'] ?? $appointment['PetID']) === $pet['PetID'] ? 'selected' : ''; ?>>
                            <?php echo sanitize($pet['PetName']); ?> (<?php echo sanitize($pet['PetID']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['PetID'])): ?><ul class="error-list"><li><?php echo sanitize($errors['PetID']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Doctor:</label>
                <select name="DoctorID" required>
                    <option value="">Select a Doctor</option>
                    <?php foreach ($doctors as $doctor): ?>
                        <option value="<?php echo sanitize($doctor['DoctorID']); ?>" <?php echo ($_POST['DoctorID'] ?? $appointment['DoctorID']) === $doctor['DoctorID'] ? 'selected' : ''; ?>>
                            <?php echo sanitize($doctor['Name']); ?> (<?php echo sanitize($doctor['DoctorID']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['DoctorID'])): ?><ul class="error-list"><li><?php echo sanitize($errors['DoctorID']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Date:</label>
                <input type="date" name="Date" value="<?php echo sanitize($_POST['Date'] ?? $appointment['Date']); ?>" required>
                <?php if (!empty($errors['Date'])): ?><ul class="error-list"><li><?php echo sanitize($errors['Date']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Reason:</label>
                <textarea name="Reason" rows="3" required><?php echo sanitize($_POST['Reason'] ?? $appointment['Reason']); ?></textarea>
                <?php if (!empty($errors['Reason'])): ?><ul class="error-list"><li><?php echo sanitize($errors['Reason']); ?></li></ul><?php endif; ?>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Update Appointment</button>
            <a href="appointments.php" class="btn btn-danger btn-block" style="margin-top:10px;">Cancel</a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

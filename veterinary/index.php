<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';
require_once __DIR__ . '/../includes/audit.php';
requireLogin();

$pageTitle = 'Book Appointment - Pet Management';
$currentPage = 'appointment';
$errors = [];

$petResult = mysqli_query($DbConnect, "SELECT PetID, PetName FROM pet_information");
$pets = mysqli_fetch_all($petResult, MYSQLI_ASSOC);

$doctorResult = mysqli_query($DbConnect, "SELECT DoctorID, Name FROM doctor_information");
$doctors = mysqli_fetch_all($doctorResult, MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid request. Please try again.';
    } else {
        $validationErrors = validateAppointmentInput($_POST);
        if (!empty($validationErrors)) {
            $errors = $validationErrors;
        } else {
            $AppointmentID = sanitize($_POST['AppointmentID']);
            $PetID = sanitize($_POST['PetID']);
            $DoctorID = sanitize($_POST['DoctorID']);
            $Date = sanitize($_POST['Date']);
            $Reason = sanitize($_POST['Reason']);

            $petCheck = mysqli_prepare($DbConnect, "SELECT PetID FROM pet_information WHERE PetID = ?");
            mysqli_stmt_bind_param($petCheck, "s", $PetID);
            mysqli_stmt_execute($petCheck);
            mysqli_stmt_store_result($petCheck);
            if (mysqli_stmt_num_rows($petCheck) === 0) {
                $errors['PetID'] = 'Selected pet does not exist';
            }
            mysqli_stmt_close($petCheck);

            $docCheck = mysqli_prepare($DbConnect, "SELECT DoctorID FROM doctor_information WHERE DoctorID = ?");
            mysqli_stmt_bind_param($docCheck, "s", $DoctorID);
            mysqli_stmt_execute($docCheck);
            mysqli_stmt_store_result($docCheck);
            if (mysqli_stmt_num_rows($docCheck) === 0) {
                $errors['DoctorID'] = 'Selected doctor does not exist';
            }
            mysqli_stmt_close($docCheck);

            if (empty($errors)) {
                $aptCheck = mysqli_prepare($DbConnect, "SELECT AppointmentID FROM appointment_information WHERE AppointmentID = ?");
                mysqli_stmt_bind_param($aptCheck, "s", $AppointmentID);
                mysqli_stmt_execute($aptCheck);
                mysqli_stmt_store_result($aptCheck);
                if (mysqli_stmt_num_rows($aptCheck) > 0) {
                    $errors['AppointmentID'] = 'This Appointment ID already exists. Please use a different one.';
                }
                mysqli_stmt_close($aptCheck);
            }

            if (empty($errors)) {
                $stmt = mysqli_prepare($DbConnect, "INSERT INTO appointment_information (AppointmentID, PetID, DoctorID, Date, Reason, user_id) VALUES (?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "sssssi", $AppointmentID, $PetID, $DoctorID, $Date, $Reason, $_SESSION['user_id']);
                
                if (mysqli_stmt_execute($stmt)) {
                    createNotification($DbConnect, $_SESSION['user_id'], 'Appointment Booked', 'Your appointment has been booked for ' . $Date . '.', 'success');
                    logAction($DbConnect, 'CREATE', 'appointment_information', $AppointmentID, 'Appointment booked for ' . $Date);
                    setFlash('success', 'Appointment booked successfully!');
                    redirect('/pet-management/veterinary/appointments.php');
                } else {
                    $errors['general'] = 'Failed to book appointment. Please try again.';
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
    <div class="landing-hero">
        <h1>Welcome to PET-VET</h1>
    </div>

    <div class="form-container">
        <h2>Book an Appointment</h2>
        <?php if (!empty($errors['general'])): ?>
            <div class="flash flash-error"><?php echo sanitize($errors['general']); ?></div>
        <?php endif; ?>
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <div class="form-group">
                <label for="AppointmentID">Appointment ID:</label>
                <input type="text" id="AppointmentID" name="AppointmentID" value="<?php echo sanitize($_POST['AppointmentID'] ?? ''); ?>" required>
                <?php if (!empty($errors['AppointmentID'])): ?>
                    <ul class="error-list"><li><?php echo sanitize($errors['AppointmentID']); ?></li></ul>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="PetID">Pet:</label>
                <select id="PetID" name="PetID" required>
                    <option value="">-- Select Pet --</option>
                    <?php foreach ($pets as $pet): ?>
                        <option value="<?php echo sanitize($pet['PetID']); ?>" <?php echo (($_POST['PetID'] ?? '') === $pet['PetID']) ? 'selected' : ''; ?>>
                            <?php echo sanitize($pet['PetID'] . ' - ' . $pet['PetName']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['PetID'])): ?>
                    <ul class="error-list"><li><?php echo sanitize($errors['PetID']); ?></li></ul>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="DoctorID">Doctor:</label>
                <select id="DoctorID" name="DoctorID" required>
                    <option value="">-- Select Doctor --</option>
                    <?php foreach ($doctors as $doctor): ?>
                        <option value="<?php echo sanitize($doctor['DoctorID']); ?>" <?php echo (($_POST['DoctorID'] ?? '') === $doctor['DoctorID']) ? 'selected' : ''; ?>>
                            <?php echo sanitize($doctor['DoctorID'] . ' - ' . $doctor['Name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['DoctorID'])): ?>
                    <ul class="error-list"><li><?php echo sanitize($errors['DoctorID']); ?></li></ul>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="Date">Appointment Date:</label>
                <input type="date" id="Date" name="Date" value="<?php echo sanitize($_POST['Date'] ?? ''); ?>" required>
                <?php if (!empty($errors['Date'])): ?>
                    <ul class="error-list"><li><?php echo sanitize($errors['Date']); ?></li></ul>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="Reason">Reason:</label>
                <textarea id="Reason" name="Reason" rows="3" required><?php echo sanitize($_POST['Reason'] ?? ''); ?></textarea>
                <?php if (!empty($errors['Reason'])): ?>
                    <ul class="error-list"><li><?php echo sanitize($errors['Reason']); ?></li></ul>
                <?php endif; ?>
            </div>
            <button type="submit" class="btn btn-success btn-block">Book Appointment</button>
            <a href="appointments.php" class="btn btn-danger btn-block mt-10">Cancel</a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

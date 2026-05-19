<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Appointments - Pet Management';
$currentPage = 'appointments';

$query = "SELECT * FROM appointment_information";
$appointmentData = mysqli_query($DbConnect, $query);

if (!$appointmentData) {
    die("Database query failed: " . mysqli_error($DbConnect));
}

require_once __DIR__ . '/../includes/header.php';
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container">
    <h1>Appointment Information</h1>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Appointment ID</th>
                    <th>Pet ID</th>
                    <th>Doctor ID</th>
                    <th>Date</th>
                    <th>Reason</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($appointmentData) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($appointmentData)): ?>
                        <tr>
                            <td><?php echo sanitize($row['AppointmentID']); ?></td>
                            <td><?php echo sanitize($row['PetID']); ?></td>
                            <td><?php echo sanitize($row['DoctorID']); ?></td>
                            <td><?php echo sanitize($row['Date']); ?></td>
                            <td><?php echo sanitize($row['Reason']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align: center;">No appointments found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

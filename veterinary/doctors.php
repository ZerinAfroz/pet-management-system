<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Doctors - Pet Management';
$currentPage = 'doctors';

$query = "SELECT DoctorID, Name, Specialization, Contact FROM doctor_information";
$doctorData = mysqli_query($DbConnect, $query);

if (!$doctorData) {
    die("Database query failed: " . mysqli_error($DbConnect));
}

require_once __DIR__ . '/../includes/header.php';
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container">
    <h1>Doctor Information</h1>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Doctor ID</th>
                    <th>Name</th>
                    <th>Specialization</th>
                    <th>Contact</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($doctorData) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($doctorData)): ?>
                        <tr>
                            <td><?php echo sanitize($row['DoctorID']); ?></td>
                            <td><?php echo sanitize($row['Name']); ?></td>
                            <td><?php echo sanitize($row['Specialization']); ?></td>
                            <td><?php echo sanitize($row['Contact']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="text-align: center;">No doctors found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

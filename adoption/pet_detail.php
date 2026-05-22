<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$petId = $_GET['id'] ?? '';
if (empty($petId)) {
    redirect('/pet-management/adoption/pets.php');
}

$stmt = mysqli_prepare($DbConnect, "SELECT * FROM pet_information WHERE PetID = ?");
mysqli_stmt_bind_param($stmt, "s", $petId);
mysqli_stmt_execute($stmt);
$pet = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$pet) {
    setFlash('error', 'Pet not found');
    redirect('/pet-management/adoption/pets.php');
}

$adoptStmt = mysqli_prepare($DbConnect, "SELECT * FROM adoption WHERE PetID = ? ORDER BY AdoptionDate DESC");
mysqli_stmt_bind_param($adoptStmt, "s", $petId);
mysqli_stmt_execute($adoptStmt);
$adoptions = mysqli_fetch_all(mysqli_stmt_get_result($adoptStmt), MYSQLI_ASSOC);

$apptStmt = mysqli_prepare($DbConnect, "SELECT ap.*, d.Name as DoctorName FROM appointment_information ap JOIN doctor_information d ON ap.DoctorID = d.DoctorID WHERE ap.PetID = ? ORDER BY ap.Date DESC");
mysqli_stmt_bind_param($apptStmt, "s", $petId);
mysqli_stmt_execute($apptStmt);
$appointments = mysqli_fetch_all(mysqli_stmt_get_result($apptStmt), MYSQLI_ASSOC);

$pageTitle = $pet['PetName'] . ' - Pet Detail';
require_once __DIR__ . '/../includes/header.php';
?>
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="container">
    <div class="pet-detail">
        <div class="pet-detail-header">
            <?php if (!empty($pet['photo'])): ?>
                <img src="/pet-management/assets/uploads/pets/<?php echo sanitize($pet['photo']); ?>" alt="<?php echo sanitize($pet['PetName']); ?>" class="pet-detail-photo">
            <?php else: ?>
                <img src="/pet-management/assets/images/pet.jpg" alt="No photo" class="pet-detail-photo">
            <?php endif; ?>
            <div class="pet-detail-info">
                <h1><?php echo sanitize($pet['PetName']); ?></h1>
                <p class="pet-meta">
                    <span>ID: <?php echo sanitize($pet['PetID']); ?></span>
                    <span>Age: <?php echo sanitize($pet['Age']); ?> years</span>
                    <span>Breed: <?php echo sanitize($pet['Breed']); ?></span>
                </p>
                <span class="status-badge status-<?php echo sanitize(strtolower($pet['Status'])); ?>">
                    <?php echo sanitize(ucfirst($pet['Status'])); ?>
                </span>
                <?php if ($pet['Status'] === 'available'): ?>
                    <div style="margin-top:15px;">
                        <a href="adopt.php?id=<?php echo urlencode($pet['PetID']); ?>" class="btn btn-success">Adopt Now</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($adoptions)): ?>
            <div class="card" style="margin-top:20px;">
                <h2>Adoption History</h2>
                <table>
                    <thead><tr><th>Adopter</th><th>Contact</th><th>Date</th></tr></thead>
                    <tbody>
                        <?php foreach ($adoptions as $adoption): ?>
                            <tr>
                                <td><?php echo sanitize($adoption['AdopterName']); ?></td>
                                <td><?php echo sanitize($adoption['Contact']); ?></td>
                                <td><?php echo sanitize($adoption['AdoptionDate']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if (!empty($appointments) && hasRole(['admin', 'staff'])): ?>
            <div class="card" style="margin-top:20px;">
                <h2>Veterinary Appointments</h2>
                <table>
                    <thead><tr><th>Doctor</th><th>Date</th><th>Reason</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($appointments as $appt): ?>
                            <tr>
                                <td><?php echo sanitize($appt['DoctorName']); ?></td>
                                <td><?php echo sanitize($appt['Date']); ?></td>
                                <td><?php echo sanitize($appt['Reason']); ?></td>
                                <td><span class="status-badge status-<?php echo sanitize($appt['status'] ?? 'pending'); ?>"><?php echo sanitize(ucfirst($appt['status'] ?? 'pending')); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

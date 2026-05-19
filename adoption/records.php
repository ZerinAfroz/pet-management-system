<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Adoption Records - Pet Management';
$currentPage = 'adoption';

$query = "SELECT * FROM adoption";
$adoptionData = mysqli_query($DbConnect, $query);

if (!$adoptionData) {
    die("Database query failed: " . mysqli_error($DbConnect));
}

require_once __DIR__ . '/../includes/header.php';
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container">
    <h1>Adoption Records</h1>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Adoption ID</th>
                    <th>Pet ID</th>
                    <th>Adopter Name</th>
                    <th>Contact</th>
                    <th>Adoption Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($adoptionData) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($adoptionData)): ?>
                        <tr>
                            <td><?php echo sanitize($row['AdoptionID']); ?></td>
                            <td><?php echo sanitize($row['PetID']); ?></td>
                            <td><?php echo sanitize($row['AdopterName']); ?></td>
                            <td><?php echo sanitize($row['Contact']); ?></td>
                            <td><?php echo sanitize($row['AdoptionDate']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align: center;">No adoption records found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

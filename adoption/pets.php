<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Pet Information - Pet Management';
$currentPage = 'pets';

$query = "SELECT PetID, PetName, Age, Breed, Status FROM pet_information";
$PetData = mysqli_query($DbConnect, $query);

if (!$PetData) {
    die("Database query failed: " . mysqli_error($DbConnect));
}

require_once __DIR__ . '/../includes/header.php';
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container">
    <h1>Pet Information</h1>
    <p class="motto">"For adoption please contact +8801307465986"</p>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Pet ID</th>
                    <th>Name</th>
                    <th>Age</th>
                    <th>Breed</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($PetData) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($PetData)): ?>
                        <tr>
                            <td><?php echo sanitize($row['PetID']); ?></td>
                            <td><?php echo sanitize($row['PetName']); ?></td>
                            <td><?php echo sanitize($row['Age']); ?></td>
                            <td><?php echo sanitize($row['Breed']); ?></td>
                            <td class="status-<?php echo sanitize(strtolower($row['Status'])); ?>">
                                <?php echo sanitize(ucfirst($row['Status'])); ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align: center;">No pets found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

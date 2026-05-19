<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Medicines - Pet Management';
$currentPage = 'medicines';

$query = "SELECT MedicineID, Name, Description, Price FROM medicine_information";
$medicineData = mysqli_query($DbConnect, $query);

if (!$medicineData) {
    die("Database query failed: " . mysqli_error($DbConnect));
}

require_once __DIR__ . '/../includes/header.php';
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container">
    <h1>Medicine Information</h1>
    <p class="motto">To Buy Medicines Contact: 01307598687</p>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Medicine ID</th>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Price</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($medicineData) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($medicineData)): ?>
                        <tr>
                            <td><?php echo sanitize($row['MedicineID']); ?></td>
                            <td><?php echo sanitize($row['Name']); ?></td>
                            <td><?php echo sanitize($row['Description']); ?></td>
                            <td>$<?php echo number_format($row['Price'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="text-align: center;">No medicines found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

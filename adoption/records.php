<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Adoption Records - Pet Management';
$currentPage = 'adoption';

if (hasRole(['admin', 'staff'])) {
    $query = "SELECT * FROM adoption";
    $adoptionData = mysqli_query($DbConnect, $query);
} else {
    $stmt = mysqli_prepare($DbConnect, "SELECT * FROM adoption WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $adoptionData = mysqli_stmt_get_result($stmt);
}

if (!$adoptionData) {
    die("Database query failed: " . mysqli_error($DbConnect));
}

require_once __DIR__ . '/../includes/header.php';
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container">
    <h1>Adoption Records</h1>
    <?php if (hasRole(['admin', 'staff'])): ?>
        <a href="export_adoptions.php" class="btn btn-sm btn-primary mb-15">Export CSV</a>
    <?php endif; ?>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Adoption ID</th>
                    <th>Pet ID</th>
                    <th>Adopter Name</th>
                    <th>Contact</th>
                    <th>Address</th>
                    <th>Adoption Date</th>
                    <th>Actions</th>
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
                            <td><?php echo sanitize($row['Address']); ?></td>
                            <td><?php echo sanitize($row['AdoptionDate']); ?></td>
                            <td class="actions">
                                <?php if (hasRole(['admin', 'staff'])): ?>
                                    <form method="POST" action="delete_adoption.php" style="display:inline-flex;align-items:center;gap:8px;" onsubmit="return confirm('Delete this adoption record?');">
                                        <input type="hidden" name="AdoptionID" value="<?php echo sanitize($row['AdoptionID']); ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                        <label style="font-size:12px;white-space:nowrap;">
                                            <input type="checkbox" name="revert_status"> Revert to available
                                        </label>
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center">No adoption records found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

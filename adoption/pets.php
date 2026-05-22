<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pagination.php';
requireLogin();

$pageTitle = 'Pet Information - Pet Management';
$currentPage = 'pets';

$perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
if (!in_array($perPage, [10, 25, 50])) $perPage = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');

$whereClauses = [];
$params = [];
$types = '';

if (!empty($search)) {
    $whereClauses[] = "(PetName LIKE ? OR Breed LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'ss';
}

if (!empty($status)) {
    $whereClauses[] = "Status = ?";
    $params[] = $status;
    $types .= 's';
}

$whereSQL = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

$countQuery = "SELECT COUNT(*) as total FROM pet_information $whereSQL";
$countStmt = mysqli_prepare($DbConnect, $countQuery);
if (!empty($params)) {
    mysqli_stmt_bind_param($countStmt, $types, ...$params);
}
mysqli_stmt_execute($countStmt);
$countResult = mysqli_stmt_get_result($countStmt);
$totalItems = mysqli_fetch_assoc($countResult)['total'];
mysqli_stmt_close($countStmt);

$dataQuery = "SELECT PetID, PetName, Age, Breed, Status, photo FROM pet_information $whereSQL ORDER BY PetID LIMIT ? OFFSET ?";
$dataStmt = mysqli_prepare($DbConnect, $dataQuery);
$allParams = array_merge($params, [$perPage, $offset]);
$allTypes = $types . 'ii';
mysqli_stmt_bind_param($dataStmt, $allTypes, ...$allParams);
mysqli_stmt_execute($dataStmt);
$PetData = mysqli_stmt_get_result($dataStmt);

$baseUrl = 'pets.php?' . http_build_query(array_filter(['search' => $search, 'status' => $status, 'per_page' => $perPage]));

require_once __DIR__ . '/../includes/header.php';
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container">
    <h1>Pet Information</h1>
    <?php if (hasRole(['admin', 'staff'])): ?>
        <a href="export_pets.php" class="btn btn-sm btn-primary mb-15">Export CSV</a>
    <?php endif; ?>
    
    <div class="search-filter">
        <form method="GET" action="">
            <div class="search-row">
                <input type="text" name="search" placeholder="Search by name or breed..." value="<?php echo sanitize($_GET['search'] ?? ''); ?>">
                <select name="status">
                    <option value="">All Status</option>
                    <option value="available" <?php echo (($_GET['status'] ?? '') === 'available') ? 'selected' : ''; ?>>Available</option>
                    <option value="adopted" <?php echo (($_GET['status'] ?? '') === 'adopted') ? 'selected' : ''; ?>>Adopted</option>
                </select>
                <select name="per_page">
                    <option value="10" <?php echo ($perPage === 10) ? 'selected' : ''; ?>>10 per page</option>
                    <option value="25" <?php echo ($perPage === 25) ? 'selected' : ''; ?>>25 per page</option>
                    <option value="50" <?php echo ($perPage === 50) ? 'selected' : ''; ?>>50 per page</option>
                </select>
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="pets.php" class="btn btn-danger">Clear</a>
            </div>
        </form>
    </div>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Photo</th>
                    <th>Pet ID</th>
                    <th>Name</th>
                    <th>Age</th>
                    <th>Breed</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($PetData) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($PetData)): ?>
                        <tr>
                            <td>
                                <?php if (!empty($row['photo'])): ?>
                                    <img src="/pet-management/assets/uploads/pets/<?php echo sanitize($row['photo']); ?>" alt="<?php echo sanitize($row['PetName']); ?>" class="pet-thumb">
                                <?php else: ?>
                                    <img src="/pet-management/assets/images/pet.jpg" alt="No photo" class="pet-thumb">
                                <?php endif; ?>
                            </td>
                            <td><?php echo sanitize($row['PetID']); ?></td>
                            <td><a href="pet_detail.php?id=<?php echo urlencode($row['PetID']); ?>" class="pet-link"><?php echo sanitize($row['PetName']); ?></a></td>
                            <td><?php echo sanitize($row['Age']); ?></td>
                            <td><?php echo sanitize($row['Breed']); ?></td>
                            <td class="status-<?php echo sanitize(strtolower($row['Status'])); ?>">
                                <?php echo sanitize(ucfirst($row['Status'])); ?>
                            </td>
                            <td class="actions">
                                <?php if (hasRole(['admin', 'staff'])): ?>
                                    <a href="edit_pet.php?id=<?php echo urlencode($row['PetID']); ?>" class="btn btn-sm btn-primary">Edit</a>
                                    <form method="POST" action="delete_pet.php" class="d-inline" onsubmit="return confirm('Delete this pet?');">
                                        <input type="hidden" name="PetID" value="<?php echo sanitize($row['PetID']); ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($row['Status'] === 'available'): ?>
                                    <a href="adopt.php?id=<?php echo urlencode($row['PetID']); ?>" class="btn btn-sm btn-success">Adopt Now</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center">No pets found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php echo renderPagination($totalItems, $perPage, $page, $baseUrl); ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

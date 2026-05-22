<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pagination.php';
requireLogin();

$pageTitle = 'Medicines - Pet Management';
$currentPage = 'medicines';

$perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
if (!in_array($perPage, [10, 25, 50])) $perPage = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

$search = sanitize($_GET['search'] ?? '');
$priceMin = sanitize($_GET['price_min'] ?? '');
$priceMax = sanitize($_GET['price_max'] ?? '');

$whereClauses = [];
$params = [];
$types = '';

if (!empty($search)) {
    $whereClauses[] = "(Name LIKE ? OR Description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'ss';
}

if ($priceMin !== '') {
    $whereClauses[] = "Price >= ?";
    $params[] = (float)$priceMin;
    $types .= 'd';
}

if ($priceMax !== '') {
    $whereClauses[] = "Price <= ?";
    $params[] = (float)$priceMax;
    $types .= 'd';
}

$whereSQL = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

$countQuery = "SELECT COUNT(*) as total FROM medicine_information $whereSQL";
$countStmt = mysqli_prepare($DbConnect, $countQuery);
if (!empty($params)) {
    mysqli_stmt_bind_param($countStmt, $types, ...$params);
}
mysqli_stmt_execute($countStmt);
$countResult = mysqli_stmt_get_result($countStmt);
$totalItems = mysqli_fetch_assoc($countResult)['total'];
mysqli_stmt_close($countStmt);

$dataQuery = "SELECT MedicineID, Name, Description, Price FROM medicine_information $whereSQL ORDER BY Name LIMIT ? OFFSET ?";
$dataStmt = mysqli_prepare($DbConnect, $dataQuery);
$allParams = array_merge($params, [$perPage, $offset]);
$allTypes = $types . 'ii';
mysqli_stmt_bind_param($dataStmt, $allTypes, ...$allParams);
mysqli_stmt_execute($dataStmt);
$medicineData = mysqli_stmt_get_result($dataStmt);

$baseUrl = 'medicines.php?' . http_build_query(array_filter(['search' => $search, 'price_min' => $priceMin, 'price_max' => $priceMax, 'per_page' => $perPage]));

require_once __DIR__ . '/../includes/header.php';
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container">
    <h1>Medicine Information</h1>
    <?php if (hasRole(['admin', 'staff'])): ?>
        <a href="export_medicines.php" class="btn btn-sm btn-primary mb-15">Export CSV</a>
    <?php endif; ?>
    <?php if (hasRole(['admin', 'staff'])): ?>
        <a href="add_medicine.php" class="btn btn-primary mb-15">+ Add Medicine</a>
    <?php endif; ?>
    
    <div class="search-filter">
        <form method="GET" action="">
            <div class="search-row">
                <input type="text" name="search" placeholder="Search by name or description..." value="<?php echo sanitize($_GET['search'] ?? ''); ?>">
                <input type="number" name="price_min" placeholder="Min price" min="0" step="0.01" value="<?php echo sanitize($_GET['price_min'] ?? ''); ?>">
                <input type="number" name="price_max" placeholder="Max price" min="0" step="0.01" value="<?php echo sanitize($_GET['price_max'] ?? ''); ?>">
                <select name="per_page">
                    <option value="10" <?php echo ($perPage === 10) ? 'selected' : ''; ?>>10 per page</option>
                    <option value="25" <?php echo ($perPage === 25) ? 'selected' : ''; ?>>25 per page</option>
                    <option value="50" <?php echo ($perPage === 50) ? 'selected' : ''; ?>>50 per page</option>
                </select>
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="medicines.php" class="btn btn-danger">Clear</a>
            </div>
        </form>
    </div>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Medicine ID</th>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Price</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($medicineData) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($medicineData)): ?>
                        <tr>
                            <td><?php echo sanitize($row['MedicineID']); ?></td>
                            <td><?php echo sanitize($row['Name']); ?></td>
                            <td><?php echo sanitize($row['Description']); ?></td>
                            <td>BDT <?php echo number_format($row['Price'], 2); ?></td>
                            <td class="actions">
                                <?php if (hasRole(['admin', 'staff'])): ?>
                                    <a href="edit_medicine.php?id=<?php echo urlencode($row['MedicineID']); ?>" class="btn btn-sm btn-primary">Edit</a>
                                    <form method="POST" action="delete_medicine.php" class="d-inline" onsubmit="return confirm('Delete this medicine?');">
                                        <input type="hidden" name="MedicineID" value="<?php echo sanitize($row['MedicineID']); ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center">No medicines found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php echo renderPagination($totalItems, $perPage, $page, $baseUrl); ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

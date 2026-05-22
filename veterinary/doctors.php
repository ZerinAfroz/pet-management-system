<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pagination.php';
requireLogin();

$pageTitle = 'Doctors - Pet Management';
$currentPage = 'doctors';

$perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
if (!in_array($perPage, [10, 25, 50])) $perPage = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

$search = sanitize($_GET['search'] ?? '');
$specialization = sanitize($_GET['specialization'] ?? '');

$specResult = mysqli_query($DbConnect, "SELECT DISTINCT Specialization FROM doctor_information ORDER BY Specialization");
$specializations = mysqli_fetch_all($specResult, MYSQLI_ASSOC);

$whereClauses = [];
$params = [];
$types = '';

if (!empty($search)) {
    $whereClauses[] = "(Name LIKE ? OR Contact LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'ss';
}

if (!empty($specialization)) {
    $whereClauses[] = "Specialization = ?";
    $params[] = $specialization;
    $types .= 's';
}

$whereSQL = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

$countQuery = "SELECT COUNT(*) as total FROM doctor_information $whereSQL";
$countStmt = mysqli_prepare($DbConnect, $countQuery);
if (!empty($params)) {
    mysqli_stmt_bind_param($countStmt, $types, ...$params);
}
mysqli_stmt_execute($countStmt);
$countResult = mysqli_stmt_get_result($countStmt);
$totalItems = mysqli_fetch_assoc($countResult)['total'];
mysqli_stmt_close($countStmt);

$dataQuery = "SELECT DoctorID, Name, Specialization, Contact FROM doctor_information $whereSQL ORDER BY DoctorID LIMIT ? OFFSET ?";
$dataStmt = mysqli_prepare($DbConnect, $dataQuery);
$allParams = array_merge($params, [$perPage, $offset]);
$allTypes = $types . 'ii';
mysqli_stmt_bind_param($dataStmt, $allTypes, ...$allParams);
mysqli_stmt_execute($dataStmt);
$doctorData = mysqli_stmt_get_result($dataStmt);

$baseUrl = 'doctors.php?' . http_build_query(array_filter(['search' => $search, 'specialization' => $specialization, 'per_page' => $perPage]));

require_once __DIR__ . '/../includes/header.php';
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container">
    <h1>Doctor Information</h1>
    <?php if (hasRole(['admin', 'staff'])): ?>
        <a href="export_doctors.php" class="btn btn-sm btn-primary mb-15">Export CSV</a>
    <?php endif; ?>
    <?php if (hasRole(['admin', 'staff'])): ?>
        <a href="add_doctor.php" class="btn btn-primary mb-15">+ Add Doctor</a>
    <?php endif; ?>
    
    <div class="search-filter">
        <form method="GET" action="">
            <div class="search-row">
                <input type="text" name="search" placeholder="Search by name or contact..." value="<?php echo sanitize($_GET['search'] ?? ''); ?>">
                <select name="specialization">
                    <option value="">All Specializations</option>
                    <?php foreach ($specializations as $spec): ?>
                        <option value="<?php echo sanitize($spec['Specialization']); ?>" <?php echo ($specialization === $spec['Specialization']) ? 'selected' : ''; ?>>
                            <?php echo sanitize($spec['Specialization']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="per_page">
                    <option value="10" <?php echo ($perPage === 10) ? 'selected' : ''; ?>>10 per page</option>
                    <option value="25" <?php echo ($perPage === 25) ? 'selected' : ''; ?>>25 per page</option>
                    <option value="50" <?php echo ($perPage === 50) ? 'selected' : ''; ?>>50 per page</option>
                </select>
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="doctors.php" class="btn btn-danger">Clear</a>
            </div>
        </form>
    </div>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Doctor ID</th>
                    <th>Name</th>
                    <th>Specialization</th>
                    <th>Contact</th>
                    <th>Actions</th>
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
                            <td class="actions">
                                <?php if (hasRole(['admin', 'staff'])): ?>
                                    <a href="edit_doctor.php?id=<?php echo urlencode($row['DoctorID']); ?>" class="btn btn-sm btn-primary">Edit</a>
                                    <form method="POST" action="delete_doctor.php" class="d-inline" onsubmit="return confirm('Delete this doctor?');">
                                        <input type="hidden" name="DoctorID" value="<?php echo sanitize($row['DoctorID']); ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center">No doctors found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php echo renderPagination($totalItems, $perPage, $page, $baseUrl); ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

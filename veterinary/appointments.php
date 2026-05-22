<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pagination.php';
requireLogin();

$pageTitle = 'Appointments - Pet Management';
$currentPage = 'appointments';

$perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
if (!in_array($perPage, [10, 25, 50])) $perPage = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

$search = sanitize($_GET['search'] ?? '');
$dateFrom = sanitize($_GET['date_from'] ?? '');
$dateTo = sanitize($_GET['date_to'] ?? '');

$whereClauses = [];
$params = [];
$types = '';

if (!hasRole(['admin', 'staff'])) {
    $whereClauses[] = "a.user_id = ?";
    $params[] = $_SESSION['user_id'];
    $types .= 'i';
}

if (!empty($search)) {
    $whereClauses[] = "(a.AppointmentID LIKE ? OR a.Reason LIKE ? OR p.PetName LIKE ? OR d.Name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'ssss';
}

if (!empty($dateFrom)) {
    $whereClauses[] = "a.Date >= ?";
    $params[] = $dateFrom;
    $types .= 's';
}

if (!empty($dateTo)) {
    $whereClauses[] = "a.Date <= ?";
    $params[] = $dateTo;
    $types .= 's';
}

$whereSQL = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

$countQuery = "SELECT COUNT(*) as total FROM appointment_information a LEFT JOIN pet_information p ON a.PetID = p.PetID LEFT JOIN doctor_information d ON a.DoctorID = d.DoctorID $whereSQL";
$countStmt = mysqli_prepare($DbConnect, $countQuery);
if (!empty($params)) {
    mysqli_stmt_bind_param($countStmt, $types, ...$params);
}
mysqli_stmt_execute($countStmt);
$countResult = mysqli_stmt_get_result($countStmt);
$totalItems = mysqli_fetch_assoc($countResult)['total'];
mysqli_stmt_close($countStmt);

$dataQuery = "SELECT a.*, p.PetName, d.Name as DoctorName FROM appointment_information a LEFT JOIN pet_information p ON a.PetID = p.PetID LEFT JOIN doctor_information d ON a.DoctorID = d.DoctorID $whereSQL ORDER BY a.Date DESC LIMIT ? OFFSET ?";
$dataStmt = mysqli_prepare($DbConnect, $dataQuery);
$allParams = array_merge($params, [$perPage, $offset]);
$allTypes = $types . 'ii';
mysqli_stmt_bind_param($dataStmt, $allTypes, ...$allParams);
mysqli_stmt_execute($dataStmt);
$appointmentData = mysqli_stmt_get_result($dataStmt);

$baseUrl = 'appointments.php?' . http_build_query(array_filter(['search' => $search, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'per_page' => $perPage]));

require_once __DIR__ . '/../includes/header.php';
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container">
    <h1>Appointment Information</h1>
    <?php if (hasRole(['admin', 'staff'])): ?>
        <a href="export_appointments.php" class="btn btn-sm btn-primary mb-15">Export CSV</a>
    <?php endif; ?>
    
    <div class="search-filter">
        <form method="GET" action="">
            <div class="search-row">
                <input type="text" name="search" placeholder="Search appointments..." value="<?php echo sanitize($_GET['search'] ?? ''); ?>">
                <input type="date" name="date_from" value="<?php echo sanitize($_GET['date_from'] ?? ''); ?>">
                <input type="date" name="date_to" value="<?php echo sanitize($_GET['date_to'] ?? ''); ?>">
                <select name="per_page">
                    <option value="10" <?php echo ($perPage === 10) ? 'selected' : ''; ?>>10 per page</option>
                    <option value="25" <?php echo ($perPage === 25) ? 'selected' : ''; ?>>25 per page</option>
                    <option value="50" <?php echo ($perPage === 50) ? 'selected' : ''; ?>>50 per page</option>
                </select>
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="appointments.php" class="btn btn-danger">Clear</a>
            </div>
        </form>
    </div>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Appointment ID</th>
                    <th>Pet</th>
                    <th>Doctor</th>
                    <th>Date</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($appointmentData) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($appointmentData)): ?>
                        <tr>
                            <td><?php echo sanitize($row['AppointmentID']); ?></td>
                            <td><?php echo sanitize($row['PetName'] ?? $row['PetID']); ?></td>
                            <td><?php echo sanitize($row['DoctorName'] ?? $row['DoctorID']); ?></td>
                            <td><?php echo sanitize($row['Date']); ?></td>
                            <td><?php echo sanitize($row['Reason']); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo sanitize($row['status'] ?? 'pending'); ?>">
                                    <?php echo sanitize(ucfirst($row['status'] ?? 'pending')); ?>
                                </span>
                            </td>
                            <td class="actions">
                                <?php if (hasRole(['admin', 'staff']) && ($row['status'] ?? 'pending') === 'pending'): ?>
                                    <form method="POST" action="update_appointment_status.php" class="d-inline">
                                        <input type="hidden" name="AppointmentID" value="<?php echo sanitize($row['AppointmentID']); ?>">
                                        <input type="hidden" name="status" value="confirmed">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                        <button type="submit" class="btn btn-sm btn-success">Confirm</button>
                                    </form>
                                <?php endif; ?>
                                <?php if (hasRole(['admin', 'staff']) && ($row['status'] ?? 'pending') === 'confirmed'): ?>
                                    <form method="POST" action="update_appointment_status.php" class="d-inline">
                                        <input type="hidden" name="AppointmentID" value="<?php echo sanitize($row['AppointmentID']); ?>">
                                        <input type="hidden" name="status" value="completed">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                        <button type="submit" class="btn btn-sm btn-primary">Complete</button>
                                    </form>
                                <?php endif; ?>
                                <?php if (hasRole(['admin', 'staff']) && ($row['status'] ?? 'pending') !== 'cancelled'): ?>
                                    <form method="POST" action="update_appointment_status.php" class="d-inline" onsubmit="return confirm('Cancel this appointment?');">
                                        <input type="hidden" name="AppointmentID" value="<?php echo sanitize($row['AppointmentID']); ?>">
                                        <input type="hidden" name="status" value="cancelled">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Cancel</button>
                                    </form>
                                <?php endif; ?>
                                <?php if (hasRole(['admin', 'staff'])): ?>
                                    <a href="edit_appointment.php?id=<?php echo urlencode($row['AppointmentID']); ?>" class="btn btn-sm btn-primary">Edit</a>
                                    <form method="POST" action="delete_appointment.php" class="d-inline" onsubmit="return confirm('Delete this appointment?');">
                                        <input type="hidden" name="AppointmentID" value="<?php echo sanitize($row['AppointmentID']); ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center">No appointments found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php echo renderPagination($totalItems, $perPage, $page, $baseUrl); ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

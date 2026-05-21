# Phase 6: Advanced Features

**Priority:** P2 - Medium
**Estimated Effort:** 3-4 days

---

## Step 6.1: Appointment Status System

### 6.1.1: Database Changes

Add status column:
```sql
ALTER TABLE `appointment_information` ADD COLUMN `status` ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending' AFTER `Reason`;
```

### 6.1.2: Update `veterinary/appointments.php`

Add status column and action buttons:
```php
<th>Status</th>
<th>Actions</th>
```

Status badges:
```php
<td>
    <span class="status-badge status-<?php echo sanitize($row['status'] ?? 'pending'); ?>">
        <?php echo sanitize(ucfirst($row['status'] ?? 'pending')); ?>
    </span>
</td>
```

Actions (for admin/staff):
```php
<?php if (hasRole(['admin', 'staff']) && ($row['status'] ?? 'pending') === 'pending'): ?>
    <form method="POST" action="update_appointment_status.php" style="display:inline;">
        <input type="hidden" name="AppointmentID" value="<?php echo sanitize($row['AppointmentID']); ?>">
        <input type="hidden" name="status" value="confirmed">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        <button type="submit" class="btn btn-sm btn-success">Confirm</button>
    </form>
<?php endif; ?>
```

### 6.1.3: Create `veterinary/update_appointment_status.php`

```php
<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole(['admin', 'staff']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    redirect('/pet-management/veterinary/appointments.php');
}

$appointmentId = sanitize($_POST['AppointmentID']);
$status = sanitize($_POST['status']);

if (!in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'])) {
    setFlash('error', 'Invalid status');
    redirect('/pet-management/veterinary/appointments.php');
}

$stmt = mysqli_prepare($DbConnect, "UPDATE appointment_information SET status=? WHERE AppointmentID=?");
mysqli_stmt_bind_param($stmt, "ss", $status, $appointmentId);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

setFlash('success', 'Appointment status updated to ' . ucfirst($status));
redirect('/pet-management/veterinary/appointments.php');
?>
```

### 6.1.4: Add Status Badge CSS

```css
.status-badge {
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

.status-confirmed {
    background: #cce5ff;
    color: #004085;
}

.status-completed {
    background: #d4edda;
    color: #155724;
}

.status-cancelled {
    background: #f8d7da;
    color: #721c24;
}
```

---

## Step 6.2: Pet Detail Page

### 6.2.1: Create `adoption/pet_detail.php`

```php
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

// Get adoption history
$adoptStmt = mysqli_prepare($DbConnect, "SELECT * FROM adoption WHERE PetID = ? ORDER BY AdoptionDate DESC");
mysqli_stmt_bind_param($adoptStmt, "s", $petId);
mysqli_stmt_execute($adoptStmt);
$adoptions = mysqli_fetch_all(mysqli_stmt_get_result($adoptStmt), MYSQLI_ASSOC);

// Get appointments
$apptStmt = mysqli_prepare($DbConnect, "SELECT ap.*, d.Name as DoctorName FROM appointment_information ap JOIN doctor_information d ON ap.DoctorID = d.DoctorID WHERE ap.PetID = ? ORDER BY ap.Date DESC");
mysqli_stmt_bind_param($apptStmt, "s", $petId);
mysqli_stmt_execute($apptStmt);
$appointments = mysqli_fetch_all(mysqli_stmt_get_result($apptStmt), MYSQLI_ASSOC);

$pageTitle = $pet['PetName'] . ' - Pet Detail';
require_once __DIR__ . '/../includes/header.php';
?>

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
                    <a href="adopt.php?id=<?php echo urlencode($pet['PetID']); ?>" class="btn btn-success" style="margin-top:15px;">Adopt Now</a>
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
```

### 6.2.2: Add Pet Detail CSS

```css
.pet-detail-header {
    display: flex;
    gap: 30px;
    background: var(--white);
    padding: 30px;
    border-radius: var(--radius);
    box-shadow: var(--shadow);
}

.pet-detail-photo {
    width: 250px;
    height: 250px;
    object-fit: cover;
    border-radius: var(--radius);
}

.pet-detail-info h1 {
    margin: 0 0 15px;
}

.pet-meta {
    display: flex;
    gap: 20px;
    color: var(--gray);
    margin-bottom: 15px;
}

@media (max-width: 768px) {
    .pet-detail-header {
        flex-direction: column;
        align-items: center;
        text-align: center;
    }
    .pet-meta {
        flex-direction: column;
        gap: 5px;
    }
}
```

### 6.2.3: Link from Pet Listing

In `adoption/pets.php`, make pet name clickable:
```php
<td>
    <a href="pet_detail.php?id=<?php echo urlencode($row['PetID']); ?>" class="pet-link">
        <?php echo sanitize($row['PetName']); ?>
    </a>
</td>
```

```css
.pet-link {
    color: var(--primary);
    text-decoration: none;
    font-weight: 600;
}

.pet-link:hover {
    text-decoration: underline;
}
```

---

## Step 6.3: Reports & Export

### 6.3.1: Create `includes/export.php`

```php
<?php
function exportToCSV($filename, $headers, $data) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, $headers);
    
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}
?>
```

### 6.3.2: Create Export Endpoints

**`adoption/export_pets.php`:**
```php
<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/export.php';
requireLogin();
requireRole(['admin', 'staff']);

$result = mysqli_query($DbConnect, "SELECT PetID, PetName, Age, Breed, Status FROM pet_information");
$data = mysqli_fetch_all($result, MYSQLI_NUM);

exportToCSV('pets_export.csv', ['Pet ID', 'Name', 'Age', 'Breed', 'Status'], $data);
?>
```

Create similar files for:
- `adoption/export_adoptions.php`
- `veterinary/export_appointments.php`
- `veterinary/export_doctors.php`
- `veterinary/export_medicines.php`

### 6.3.3: Add Export Buttons

Add to respective listing pages:
```php
<a href="export_pets.php" class="btn btn-sm btn-primary" style="margin-bottom:15px;">📥 Export CSV</a>
```

---

## Step 6.4: Audit Logging

### 6.4.1: Create Audit Log Table

```sql
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `action` VARCHAR(100) NOT NULL,
  `table_name` VARCHAR(100) NOT NULL,
  `record_id` VARCHAR(100),
  `details` TEXT,
  `ip_address` VARCHAR(45),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### 6.4.2: Create `includes/audit.php`

```php
<?php
function logAction($DbConnect, $action, $table, $recordId = null, $details = null) {
    $userId = $_SESSION['user_id'] ?? null;
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    $stmt = mysqli_prepare($DbConnect, "INSERT INTO audit_logs (user_id, action, table_name, record_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "isssss", $userId, $action, $table, $recordId, $details, $ip);
    return mysqli_stmt_execute($stmt);
}
?>
```

### 6.4.3: Add Logging to CRUD Operations

Example in `adoption/delete_pet.php`:
```php
require_once __DIR__ . '/../includes/audit.php';
logAction($DbConnect, 'DELETE', 'pet_information', $petId, 'Pet deleted');
```

### 6.4.4: Create Admin Audit Viewer

**`admin/audit_logs.php`:**
```php
<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole('admin');

$result = mysqli_query($DbConnect, "SELECT al.*, u.username FROM audit_logs al LEFT JOIN users u ON al.user_id = u.id ORDER BY al.created_at DESC LIMIT 100");
$logs = mysqli_fetch_all($result, MYSQLI_ASSOC);

$pageTitle = 'Audit Logs';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <h1>Audit Logs</h1>
    <div class="card">
        <table>
            <thead>
                <tr><th>Date</th><th>User</th><th>Action</th><th>Table</th><th>Record</th><th>IP</th></tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?php echo sanitize($log['created_at']); ?></td>
                        <td><?php echo sanitize($log['username'] ?? 'Unknown'); ?></td>
                        <td><?php echo sanitize($log['action']); ?></td>
                        <td><?php echo sanitize($log['table_name']); ?></td>
                        <td><?php echo sanitize($log['record_id'] ?? '-'); ?></td>
                        <td><?php echo sanitize($log['ip_address']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
```

---

## Step 6.5: Auto-Generate IDs

### 6.5.1: Create `includes/id_generator.php`

```php
<?php
function generatePetId($DbConnect) {
    $result = mysqli_query($DbConnect, "SELECT PetID FROM pet_information ORDER BY PetID DESC LIMIT 1");
    $last = mysqli_fetch_assoc($result);
    if ($last) {
        $num = (int)substr($last['PetID'], 1) + 1;
    } else {
        $num = 101;
    }
    return 'P' . str_pad($num, 3, '0', STR_PAD_LEFT);
}

function generateAppointmentId($DbConnect) {
    $result = mysqli_query($DbConnect, "SELECT AppointmentID FROM appointment_information ORDER BY AppointmentID DESC LIMIT 1");
    $last = mysqli_fetch_assoc($result);
    if ($last) {
        $num = (int)substr($last['AppointmentID'], 1) + 1;
    } else {
        $num = 1;
    }
    return 'A' . str_pad($num, 3, '0', STR_PAD_LEFT);
}

function generateAdoptionId($DbConnect) {
    $result = mysqli_query($DbConnect, "SELECT AdoptionID FROM adoption ORDER BY AdoptionID DESC LIMIT 1");
    $last = mysqli_fetch_assoc($result);
    if ($last) {
        $num = (int)substr($last['AdoptionID'], 2) + 1;
    } else {
        $num = 1;
    }
    return 'AD' . str_pad($num, 3, '0', STR_PAD_LEFT);
}
?>
```

### 6.5.2: Update Forms to Use Auto-Generated IDs

In `adoption/index.php`:
```php
require_once __DIR__ . '/../includes/id_generator.php';
$autoPetId = generatePetId($DbConnect);
```

```php
<div class="form-group">
    <label>Pet ID:</label>
    <input type="text" name="PetID" value="<?php echo $autoPetId; ?>" readonly>
</div>
```

Apply same pattern to appointment and adoption forms.

---

## Testing Checklist

- [ ] Appointment status can be changed (pending → confirmed → completed)
- [ ] Appointment can be cancelled
- [ ] Status badges display correctly
- [ ] Pet detail page shows full info
- [ ] Pet detail shows adoption history
- [ ] Pet detail shows appointments (admin/staff only)
- [ ] Pet name is clickable in listing
- [ ] Export CSV downloads correct data
- [ ] Audit logs record all CRUD actions
- [ ] Admin can view audit logs
- [ ] Auto-generated IDs work correctly
- [ ] Auto-generated IDs are sequential
- [ ] Readonly ID fields cannot be edited

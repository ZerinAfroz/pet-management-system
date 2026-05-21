# Phase 4: Media & Dashboard Analytics

**Priority:** P1 - High
**Estimated Effort:** 2-3 days

---

## Step 4.1: Pet Photo Upload System

### 4.1.1: Database Changes

Add photo column to pet_information:
```sql
ALTER TABLE `pet_information` ADD COLUMN `photo` VARCHAR(255) DEFAULT NULL AFTER `Status`;
```

Update `database/schema.sql` accordingly.

### 4.1.2: Create Upload Directory

```
pet-management/
└── assets/
    └── uploads/
        └── pets/
```

Add to `.gitignore`:
```
assets/uploads/
!assets/uploads/.gitkeep
```

Create empty `.gitkeep` file:
```
assets/uploads/pets/.gitkeep
```

### 4.1.3: Create `includes/upload_helper.php`

```php
<?php
function uploadPetPhoto($file, $petId) {
    $uploadDir = __DIR__ . '/../assets/uploads/pets/';
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $maxSize = 5 * 1024 * 1024; // 5MB

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload error occurred'];
    }

    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'error' => 'Only JPG, PNG, WebP, and GIF allowed'];
    }

    if ($file['size'] > $maxSize) {
        return ['success' => false, 'error' => 'File too large. Max 5MB'];
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $petId . '_' . time() . '.' . $extension;
    $destination = $uploadDir . $filename;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => true, 'filename' => $filename];
    }

    return ['success' => false, 'error' => 'Failed to save file'];
}

function deletePetPhoto($filename) {
    $filePath = __DIR__ . '/../assets/uploads/pets/' . $filename;
    if (file_exists($filePath)) {
        unlink($filePath);
    }
}
?>
```

### 4.1.4: Update `adoption/index.php` (Donate Pet Form)

Add file input:
```php
<div class="form-group">
    <label for="photo">Pet Photo:</label>
    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp,image/gif">
    <small>Optional. Max 5MB. JPG, PNG, WebP, GIF.</small>
</div>
```

Change form to support file upload:
```php
<form method="POST" action="" enctype="multipart/form-data">
```

In the POST handler, after successful DB insert:
```php
if (!empty($_FILES['photo']['name'])) {
    $upload = uploadPetPhoto($_FILES['photo'], $PetID);
    if ($upload['success']) {
        $stmt = mysqli_prepare($DbConnect, "UPDATE pet_information SET photo=? WHERE PetID=?");
        mysqli_stmt_bind_param($stmt, "ss", $upload['filename'], $PetID);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}
```

### 4.1.5: Update `adoption/pets.php` to Show Photos

Add photo column to table:
```php
<th>Photo</th>
```

In the row:
```php
<td>
    <?php if (!empty($row['photo'])): ?>
        <img src="/pet-management/assets/uploads/pets/<?php echo sanitize($row['photo']); ?>" alt="<?php echo sanitize($row['PetName']); ?>" class="pet-thumb">
    <?php else: ?>
        <img src="/pet-management/assets/images/pet.jpg" alt="No photo" class="pet-thumb">
    <?php endif; ?>
</td>
```

Add CSS:
```css
.pet-thumb {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 8px;
    border: 1px solid var(--border);
}
```

### 4.1.6: Update `adoption/edit_pet.php`

Add photo upload field and current photo display:
```php
<div class="form-group">
    <label>Current Photo:</label>
    <?php if (!empty($pet['photo'])): ?>
        <img src="/pet-management/assets/uploads/pets/<?php echo sanitize($pet['photo']); ?>" class="pet-thumb">
    <?php else: ?>
        <p>No photo uploaded</p>
    <?php endif; ?>
</div>
<div class="form-group">
    <label for="photo">Change Photo:</label>
    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp,image/gif">
</div>
```

Handle upload in POST:
```php
if (!empty($_FILES['photo']['name'])) {
    $upload = uploadPetPhoto($_FILES['photo'], $petId);
    if ($upload['success']) {
        // Delete old photo if exists
        if (!empty($pet['photo'])) {
            deletePetPhoto($pet['photo']);
        }
        $stmt = mysqli_prepare($DbConnect, "UPDATE pet_information SET photo=? WHERE PetID=?");
        mysqli_stmt_bind_param($stmt, "ss", $upload['filename'], $petId);
        mysqli_stmt_execute($stmt);
    }
}
```

---

## Step 4.2: Dashboard Analytics

### 4.2.1: Create `includes/dashboard_stats.php`

```php
<?php
function getDashboardStats($DbConnect) {
    $stats = [];

    // Total pets
    $result = mysqli_query($DbConnect, "SELECT COUNT(*) as total FROM pet_information");
    $stats['total_pets'] = mysqli_fetch_assoc($result)['total'];

    // Available pets
    $result = mysqli_query($DbConnect, "SELECT COUNT(*) as total FROM pet_information WHERE Status='available'");
    $stats['available_pets'] = mysqli_fetch_assoc($result)['total'];

    // Adopted pets
    $result = mysqli_query($DbConnect, "SELECT COUNT(*) as total FROM pet_information WHERE Status='adopted'");
    $stats['adopted_pets'] = mysqli_fetch_assoc($result)['total'];

    // Total adoptions
    $result = mysqli_query($DbConnect, "SELECT COUNT(*) as total FROM adoption");
    $stats['total_adoptions'] = mysqli_fetch_assoc($result)['total'];

    // Upcoming appointments
    $result = mysqli_query($DbConnect, "SELECT COUNT(*) as total FROM appointment_information WHERE Date >= CURDATE()");
    $stats['upcoming_appointments'] = mysqli_fetch_assoc($result)['total'];

    // Total doctors
    $result = mysqli_query($DbConnect, "SELECT COUNT(*) as total FROM doctor_information");
    $stats['total_doctors'] = mysqli_fetch_assoc($result)['total'];

    // Total medicines
    $result = mysqli_query($DbConnect, "SELECT COUNT(*) as total FROM medicine_information");
    $stats['total_medicines'] = mysqli_fetch_assoc($result)['total'];

    // Recent adoptions (last 5)
    $result = mysqli_query($DbConnect, "SELECT a.*, p.PetName FROM adoption a JOIN pet_information p ON a.PetID = p.PetID ORDER BY a.AdoptionDate DESC LIMIT 5");
    $stats['recent_adoptions'] = mysqli_fetch_all($result, MYSQLI_ASSOC);

    // Upcoming appointments (next 5)
    $result = mysqli_query($DbConnect, "SELECT ap.*, p.PetName, d.Name as DoctorName FROM appointment_information ap JOIN pet_information p ON ap.PetID = p.PetID JOIN doctor_information d ON ap.DoctorID = d.DoctorID WHERE ap.Date >= CURDATE() ORDER BY ap.Date ASC LIMIT 5");
    $stats['upcoming_appointments_list'] = mysqli_fetch_all($result, MYSQLI_ASSOC);

    return $stats;
}
?>
```

### 4.2.2: Update `dashboard.php`

Replace current content with:

```php
<?php
require_once __DIR__ . '/includes/dashboard_stats.php';
$stats = getDashboardStats($DbConnect);
?>

<div class="container">
    <div class="hero">
        <h1>Welcome to Pet-Vet & Pet-Adoption</h1>
        <p>Manage your pets, book vet appointments, and find loving homes</p>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">🐾</div>
            <div class="stat-number"><?php echo $stats['total_pets']; ?></div>
            <div class="stat-label">Total Pets</div>
        </div>
        <div class="stat-card success">
            <div class="stat-icon">✅</div>
            <div class="stat-number"><?php echo $stats['available_pets']; ?></div>
            <div class="stat-label">Available</div>
        </div>
        <div class="stat-card warning">
            <div class="stat-icon">🏠</div>
            <div class="stat-number"><?php echo $stats['adopted_pets']; ?></div>
            <div class="stat-label">Adopted</div>
        </div>
        <div class="stat-card info">
            <div class="stat-icon">📅</div>
            <div class="stat-number"><?php echo $stats['upcoming_appointments']; ?></div>
            <div class="stat-label">Upcoming Appointments</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">👨‍⚕️</div>
            <div class="stat-number"><?php echo $stats['total_doctors']; ?></div>
            <div class="stat-label">Doctors</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">💊</div>
            <div class="stat-number"><?php echo $stats['total_medicines']; ?></div>
            <div class="stat-label">Medicines</div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="dashboard-grid">
        <div class="card">
            <h2>Recent Adoptions</h2>
            <?php if (!empty($stats['recent_adoptions'])): ?>
                <table>
                    <thead>
                        <tr><th>Pet</th><th>Adopter</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['recent_adoptions'] as $adoption): ?>
                            <tr>
                                <td><?php echo sanitize($adoption['PetName']); ?></td>
                                <td><?php echo sanitize($adoption['AdopterName']); ?></td>
                                <td><?php echo sanitize($adoption['AdoptionDate']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="empty-state">No adoptions yet</p>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>Upcoming Appointments</h2>
            <?php if (!empty($stats['upcoming_appointments_list'])): ?>
                <table>
                    <thead>
                        <tr><th>Pet</th><th>Doctor</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['upcoming_appointments_list'] as $appt): ?>
                            <tr>
                                <td><?php echo sanitize($appt['PetName']); ?></td>
                                <td><?php echo sanitize($appt['DoctorName']); ?></td>
                                <td><?php echo sanitize($appt['Date']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="empty-state">No upcoming appointments</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="options" style="margin-top: 30px;">
        <?php if (hasRole(['admin', 'staff'])): ?>
            <a href="/pet-management/veterinary/index.php" class="option-card">E-VETERINARY</a>
            <a href="/pet-management/adoption/index.php" class="option-card">ADOPT / DONATE</a>
        <?php else: ?>
            <a href="/pet-management/adoption/pets.php" class="option-card">Browse Pets</a>
            <a href="/pet-management/veterinary/index.php" class="option-card">Book Appointment</a>
        <?php endif; ?>
    </div>
</div>
```

### 4.2.3: Add Dashboard CSS

```css
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 20px;
    margin: 30px 0;
}

.stat-card {
    background: var(--white);
    border-radius: var(--radius);
    padding: 25px;
    text-align: center;
    box-shadow: var(--shadow);
    transition: transform 0.2s;
}

.stat-card:hover {
    transform: translateY(-3px);
}

.stat-icon {
    font-size: 32px;
    margin-bottom: 10px;
}

.stat-number {
    font-size: 28px;
    font-weight: bold;
    color: var(--primary);
}

.stat-label {
    font-size: 14px;
    color: var(--gray);
    margin-top: 5px;
}

.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 20px;
    margin: 20px 0;
}

.empty-state {
    text-align: center;
    color: var(--gray);
    padding: 30px;
    font-style: italic;
}

@media (max-width: 768px) {
    .dashboard-grid {
        grid-template-columns: 1fr;
    }
}
```

---

## Step 4.3: UI Polish

### 4.3.1: Loading Spinners

Add to form submit buttons:
```html
<button type="submit" class="btn btn-success btn-block" onclick="this.disabled=true; this.innerHTML='Processing...';">
    Book Appointment
</button>
```

### 4.3.2: Confirmation Modals

Replace inline `onsubmit="return confirm(...)"` with a styled modal:

Add to `includes/footer.php`:
```html
<div id="confirm-modal" class="modal" style="display:none;">
    <div class="modal-content">
        <h3>Confirm Action</h3>
        <p id="confirm-message">Are you sure?</p>
        <div class="modal-actions">
            <button id="confirm-yes" class="btn btn-danger">Yes, Delete</button>
            <button id="confirm-no" class="btn btn-primary">Cancel</button>
        </div>
    </div>
</div>
<script>
function confirmAction(message) {
    return new Promise(resolve => {
        document.getElementById('confirm-message').textContent = message;
        document.getElementById('confirm-modal').style.display = 'flex';
        document.getElementById('confirm-yes').onclick = () => {
            document.getElementById('confirm-modal').style.display = 'none';
            resolve(true);
        };
        document.getElementById('confirm-no').onclick = () => {
            document.getElementById('confirm-modal').style.display = 'none';
            resolve(false);
        };
    });
}
</script>
```

Add modal CSS:
```css
.modal {
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1000;
}

.modal-content {
    background: var(--white);
    padding: 30px;
    border-radius: var(--radius);
    text-align: center;
    max-width: 400px;
}

.modal-actions {
    display: flex;
    gap: 10px;
    justify-content: center;
    margin-top: 20px;
}
```

### 4.3.3: Toast Notifications

Replace flash messages with slide-in toasts. Add to `includes/footer.php`:

```html
<div id="toast-container"></div>
<script>
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = 'toast toast-' + type;
    toast.textContent = message;
    document.getElementById('toast-container').appendChild(toast);
    setTimeout(() => toast.classList.add('show'), 100);
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}
</script>
```

Convert PHP flash to JS toast in `includes/navbar.php`:
```php
<?php if ($flash): ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        showToast('<?php echo addslashes($flash['message']); ?>', '<?php echo $flash['type']; ?>');
    });
    </script>
<?php endif; ?>
```

Add toast CSS:
```css
#toast-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 9999;
}

.toast {
    background: var(--white);
    padding: 15px 25px;
    border-radius: var(--radius);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    margin-bottom: 10px;
    transform: translateX(120%);
    transition: transform 0.3s ease;
    min-width: 250px;
}

.toast.show {
    transform: translateX(0);
}

.toast-success {
    border-left: 4px solid var(--success);
}

.toast-error {
    border-left: 4px solid var(--danger);
}
```

---

## Testing Checklist

- [ ] Can upload pet photo during donation
- [ ] Photo displays in pet listing
- [ ] Default placeholder shows when no photo
- [ ] Can change photo on edit
- [ ] Old photo deleted when replaced
- [ ] File type validation works
- [ ] File size validation works
- [ ] Dashboard shows correct stats
- [ ] Stats update after adding/deleting data
- [ ] Recent adointments list shows correctly
- [ ] Upcoming appointments list shows correctly
- [ ] Toast notifications appear and auto-dismiss
- [ ] Confirmation modal works for delete actions
- [ ] Loading spinner shows during form submit
- [ ] Dashboard is responsive on mobile

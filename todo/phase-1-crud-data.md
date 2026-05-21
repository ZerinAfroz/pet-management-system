# Phase 1: CRUD & Data Management

**Priority:** P0 - Critical
**Estimated Effort:** 2-3 days

---

## Step 1.1: Create Reusable Form Handler Pattern

### Goal
Create a consistent pattern for all CRUD operations that can be reused.

### Files to Create

#### `includes/crud_helper.php`
```php
<?php
function handleCreate($DbConnect, $table, $columns, $values, $types) {
    $placeholders = implode(', ', array_fill(0, count($columns), '?'));
    $cols = implode(', ', $columns);
    $stmt = mysqli_prepare($DbConnect, "INSERT INTO $table ($cols) VALUES ($placeholders)");
    mysqli_stmt_bind_param($stmt, $types, ...$values);
    return mysqli_stmt_execute($stmt);
}

function handleUpdate($DbConnect, $table, $columns, $values, $types, $whereColumn, $whereValue) {
    $setClauses = implode(' = ?, ', $columns) . ' = ?';
    $stmt = mysqli_prepare($DbConnect, "UPDATE $table SET $setClauses WHERE $whereColumn = ?");
    $allValues = array_merge($values, [$whereValue]);
    $allTypes = $types . 's';
    mysqli_stmt_bind_param($stmt, $allTypes, ...$allValues);
    return mysqli_stmt_execute($stmt);
}

function handleDelete($DbConnect, $table, $whereColumn, $whereValue) {
    $stmt = mysqli_prepare($DbConnect, "DELETE FROM $table WHERE $whereColumn = ?");
    mysqli_stmt_bind_param($stmt, "s", $whereValue);
    return mysqli_stmt_execute($stmt);
}

function checkExists($DbConnect, $table, $column, $value) {
    $stmt = mysqli_prepare($DbConnect, "SELECT $column FROM $table WHERE $column = ?");
    mysqli_stmt_bind_param($stmt, "s", $value);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    $exists = mysqli_stmt_num_rows($stmt) > 0;
    mysqli_stmt_close($stmt);
    return $exists;
}
?>
```

---

## Step 1.2: Pet Edit & Delete

### Files to Modify
- `adoption/pets.php` - Add Edit/Delete buttons to table
- `adoption/edit_pet.php` - New edit form page
- `adoption/delete_pet.php` - Delete handler (POST only)

### 1.2.1: Update `adoption/pets.php`

Add two new columns to the table:

```php
<thead>
    <tr>
        <th>Pet ID</th>
        <th>Name</th>
        <th>Age</th>
        <th>Breed</th>
        <th>Status</th>
        <th>Actions</th>
    </tr>
</thead>
<tbody>
    <?php while ($row = mysqli_fetch_assoc($PetData)): ?>
        <tr>
            <td><?php echo sanitize($row['PetID']); ?></td>
            <td><?php echo sanitize($row['PetName']); ?></td>
            <td><?php echo sanitize($row['Age']); ?></td>
            <td><?php echo sanitize($row['Breed']); ?></td>
            <td class="status-<?php echo sanitize(strtolower($row['Status'])); ?>">
                <?php echo sanitize(ucfirst($row['Status'])); ?>
            </td>
            <td class="actions">
                <a href="edit_pet.php?id=<?php echo urlencode($row['PetID']); ?>" class="btn btn-sm btn-primary">Edit</a>
                <form method="POST" action="delete_pet.php" style="display:inline;" onsubmit="return confirm('Delete this pet?');">
                    <input type="hidden" name="PetID" value="<?php echo sanitize($row['PetID']); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                </form>
            </td>
        </tr>
    <?php endwhile; ?>
</tbody>
```

Add CSS for action buttons in `css/style.css`:
```css
.actions { display: flex; gap: 8px; align-items: center; }
.btn-sm { padding: 6px 12px; font-size: 14px; }
```

### 1.2.2: Create `adoption/edit_pet.php`

```php
<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Edit Pet - Pet Management';
$currentPage = 'pets';
$errors = [];

$petId = $_GET['id'] ?? '';
if (empty($petId)) {
    setFlash('error', 'No pet specified');
    redirect('/pet-management/adoption/pets.php');
}

$stmt = mysqli_prepare($DbConnect, "SELECT PetID, PetName, Age, Breed, Status FROM pet_information WHERE PetID = ?");
mysqli_stmt_bind_param($stmt, "s", $petId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$pet = mysqli_fetch_assoc($result);

if (!$pet) {
    setFlash('error', 'Pet not found');
    redirect('/pet-management/adoption/pets.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid request.';
    } else {
        $PetName = sanitize($_POST['PetName']);
        $Age = (int)$_POST['Age'];
        $Breed = sanitize($_POST['Breed']);
        $Status = sanitize($_POST['Status']);

        if (empty($PetName)) $errors['PetName'] = 'Name is required';
        if ($Age < 0) $errors['Age'] = 'Valid age required';
        if (empty($Breed)) $errors['Breed'] = 'Breed is required';
        if (!in_array($Status, ['available', 'adopted'])) $errors['Status'] = 'Valid status required';

        if (empty($errors)) {
            $stmt = mysqli_prepare($DbConnect, "UPDATE pet_information SET PetName=?, Age=?, Breed=?, Status=? WHERE PetID=?");
            mysqli_stmt_bind_param($stmt, "sisss", $PetName, $Age, $Breed, $Status, $petId);
            if (mysqli_stmt_execute($stmt)) {
                setFlash('success', 'Pet updated successfully!');
                redirect('/pet-management/adoption/pets.php');
            }
        }
    }
}

$csrf = generateCSRFToken();
require_once __DIR__ . '/../includes/header.php';
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container">
    <div class="form-container">
        <h2>Edit Pet</h2>
        <?php if (!empty($errors['general'])): ?>
            <div class="flash flash-error"><?php echo sanitize($errors['general']); ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <div class="form-group">
                <label>Pet ID:</label>
                <input type="text" value="<?php echo sanitize($pet['PetID']); ?>" disabled>
            </div>
            <div class="form-group">
                <label>Pet Name:</label>
                <input type="text" name="PetName" value="<?php echo sanitize($_POST['PetName'] ?? $pet['PetName']); ?>" required>
                <?php if (!empty($errors['PetName'])): ?><ul class="error-list"><li><?php echo sanitize($errors['PetName']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Age:</label>
                <input type="number" name="Age" value="<?php echo sanitize($_POST['Age'] ?? $pet['Age']); ?>" min="0" required>
                <?php if (!empty($errors['Age'])): ?><ul class="error-list"><li><?php echo sanitize($errors['Age']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Breed:</label>
                <input type="text" name="Breed" value="<?php echo sanitize($_POST['Breed'] ?? $pet['Breed']); ?>" required>
                <?php if (!empty($errors['Breed'])): ?><ul class="error-list"><li><?php echo sanitize($errors['Breed']); ?></li></ul><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Status:</label>
                <select name="Status" required>
                    <option value="available" <?php echo (($_POST['Status'] ?? $pet['Status']) === 'available') ? 'selected' : ''; ?>>Available</option>
                    <option value="adopted" <?php echo (($_POST['Status'] ?? $pet['Status']) === 'adopted') ? 'selected' : ''; ?>>Adopted</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Update Pet</button>
            <a href="pets.php" class="btn btn-danger btn-block" style="margin-top:10px;">Cancel</a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
```

### 1.2.3: Create `adoption/delete_pet.php`

```php
<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pet-management/adoption/pets.php');
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Invalid request.');
    redirect('/pet-management/adoption/pets.php');
}

$petId = sanitize($_POST['PetID'] ?? '');

// Check if pet has adoption records
$check = mysqli_prepare($DbConnect, "SELECT AdoptionID FROM adoption WHERE PetID = ?");
mysqli_stmt_bind_param($check, "s", $petId);
mysqli_stmt_execute($check);
mysqli_stmt_store_result($check);
if (mysqli_stmt_num_rows($check) > 0) {
    setFlash('error', 'Cannot delete pet with adoption records.');
    redirect('/pet-management/adoption/pets.php');
}
mysqli_stmt_close($check);

$stmt = mysqli_prepare($DbConnect, "DELETE FROM pet_information WHERE PetID = ?");
mysqli_stmt_bind_param($stmt, "s", $petId);
if (mysqli_stmt_execute($stmt)) {
    setFlash('success', 'Pet deleted successfully!');
} else {
    setFlash('error', 'Failed to delete pet.');
}
mysqli_stmt_close($stmt);

redirect('/pet-management/adoption/pets.php');
?>
```

---

## Step 1.3: Appointment Edit & Delete

### Files to Create
- `veterinary/edit_appointment.php`
- `veterinary/delete_appointment.php`

### Files to Modify
- `veterinary/appointments.php` - Add Edit/Delete buttons

### Follow same pattern as Step 1.2
- Add Actions column to appointments table
- Create edit form with dropdowns for PetID and DoctorID
- Create delete handler with confirmation

---

## Step 1.4: Doctor CRUD

### Files to Create
- `veterinary/add_doctor.php`
- `veterinary/edit_doctor.php`
- `veterinary/delete_doctor.php`

### Files to Modify
- `veterinary/doctors.php` - Add Add/Edit/Delete buttons

### Database: `doctor_information`
- Columns: DoctorID (PK), Name, Specialization, Contact
- All fields are strings

---

## Step 1.5: Medicine CRUD

### Files to Create
- `veterinary/add_medicine.php`
- `veterinary/edit_medicine.php`
- `veterinary/delete_medicine.php`

### Files to Modify
- `veterinary/medicines.php` - Add Add/Edit/Delete buttons

### Database: `medicine_information`
- Columns: MedicineID (PK), Name, Description, Price
- Price is DECIMAL(10,2)

---

## Step 1.6: Adoption Workflow

### 1.6.1: Add "Adopt Now" Button to Pet Listing

In `adoption/pets.php`, add a button for available pets:
```php
<?php if ($row['Status'] === 'available'): ?>
    <a href="adopt.php?id=<?php echo urlencode($row['PetID']); ?>" class="btn btn-sm btn-success">Adopt Now</a>
<?php endif; ?>
```

### 1.6.2: Create `adoption/adopt.php`

Form fields:
- Adopter Name (text, required)
- Contact (text, required)
- Address (textarea, required)
- Reason for adoption (textarea, required)
- Auto-generate AdoptionID (format: AD + timestamp)

On submit:
1. Insert into `adoption` table
2. Update pet status to `adopted`
3. Redirect to `records.php` with success message

### 1.6.3: Create `adoption/delete_adoption.php`

- Delete adoption record
- Optionally revert pet status to `available` (ask user with checkbox)

---

## Step 1.7: Update Navbar Links

Add "Add Doctor" and "Add Medicine" buttons to respective pages:
```php
<a href="add_doctor.php" class="btn btn-primary" style="margin-bottom:15px;">+ Add Doctor</a>
```

---

## Testing Checklist

- [ ] Can edit a pet and see changes reflected in listing
- [ ] Can delete a pet (without adoption records)
- [ ] Cannot delete a pet with adoption records (error shown)
- [ ] Can edit an appointment
- [ ] Can delete an appointment
- [ ] Can add a new doctor
- [ ] Can edit a doctor
- [ ] Can delete a doctor
- [ ] Can add a new medicine
- [ ] Can edit a medicine
- [ ] Can delete a medicine
- [ ] Can click "Adopt Now" on available pet
- [ ] Adoption form creates record and updates pet status
- [ ] Adopted pet no longer shows "Adopt Now" button
- [ ] All CSRF tokens work correctly
- [ ] All redirects work after form submission

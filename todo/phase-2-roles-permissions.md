# Phase 2: User Roles & Permissions

**Priority:** P0 - Critical
**Estimated Effort:** 1-2 days

---

## Step 2.1: Database Changes

### 2.1.1: Add Role Column to Users Table

Run in phpMyAdmin or via SQL:
```sql
ALTER TABLE `users` ADD COLUMN `role` ENUM('admin', 'staff', 'user') DEFAULT 'user' AFTER `password`;
```

### 2.1.2: Update Existing Users

```sql
UPDATE `users` SET `role` = 'admin' WHERE `username` = 'admin';
UPDATE `users` SET `role` = 'user' WHERE `username` = 'user';
```

### 2.1.3: Update `database/schema.sql`

Update the users table definition:
```sql
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'staff', 'user') DEFAULT 'user',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

## Step 2.2: Update Auth System

### 2.2.1: Modify `includes/auth.php`

Add role functions:
```php
function getUserRole() {
    return $_SESSION['role'] ?? 'user';
}

function hasRole($roles) {
    if (!is_array($roles)) {
        $roles = [$roles];
    }
    return in_array(getUserRole(), $roles);
}

function requireRole($roles) {
    if (!hasRole($roles)) {
        setFlash('error', 'You do not have permission to access this page.');
        redirect('/pet-management/dashboard.php');
    }
}
```

### 2.2.2: Update Login Function

Modify the `login()` function to also store role:
```php
function login($username, $password) {
    global $DbConnect;
    $stmt = mysqli_prepare($DbConnect, "SELECT id, password, role FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $username;
        $_SESSION['role'] = $user['role'];
        return true;
    }
    return false;
}
```

---

## Step 2.3: Role-Based Access Matrix

### Define Permissions

| Feature | Admin | Staff | User |
|---------|-------|-------|------|
| View Pets | Yes | Yes | Yes |
| Add/Edit/Delete Pets | Yes | Yes | No |
| View Adoption Records | Yes | Yes | No |
| Adopt Pets | Yes | Yes | Yes |
| View Doctors | Yes | Yes | Yes |
| Add/Edit/Delete Doctors | Yes | Yes | No |
| View Medicines | Yes | Yes | Yes |
| Add/Edit/Delete Medicines | Yes | Yes | No |
| View Appointments | Yes | Yes | Own only |
| Book Appointments | Yes | Yes | Yes |
| Edit/Delete Appointments | Yes | Yes | Own only |
| User Management | Yes | No | No |

---

## Step 2.4: Protect Pages with Role Checks

### 2.4.1: Add Role Checks to Admin-Only Pages

At the top of each restricted page, after `requireLogin()`:

**Pet management pages (add/edit/delete):**
```php
requireRole(['admin', 'staff']);
```

**Doctor management pages:**
```php
requireRole(['admin', 'staff']);
```

**Medicine management pages:**
```php
requireRole(['admin', 'staff']);
```

**User management pages (new):**
```php
requireRole(['admin']);
```

### 2.4.2: Filter Appointments by User (for non-admin)

In `veterinary/appointments.php`:
```php
if (hasRole(['admin', 'staff'])) {
    $query = "SELECT * FROM appointment_information";
} else {
    // Users only see their own appointments (requires user_id FK)
    $userId = $_SESSION['user_id'];
    $query = "SELECT * FROM appointment_information WHERE user_id = $userId";
}
```

---

## Step 2.5: Update Navbar Based on Role

### Modify `includes/navbar.php`

Wrap admin/staff-only links:
```php
<?php if (hasRole(['admin', 'staff'])): ?>
    <a href="/pet-management/adoption/index.php" class="<?php echo $current === 'donate' ? 'active' : ''; ?>">Donate</a>
<?php endif; ?>
```

Add admin-only link:
```php
<?php if (hasRole('admin')): ?>
    <a href="/pet-management/admin/users.php" class="<?php echo $current === 'users' ? 'active' : ''; ?>">Users</a>
<?php endif; ?>
```

---

## Step 2.6: Create User Management (Admin Only)

### 2.6.1: Create `admin/users.php`

- List all users with ID, username, role, created_at
- Edit role dropdown
- Delete user button (prevent self-delete)

### 2.6.2: Create `admin/create_user.php`

- Username, Password, Role dropdown
- Hash password with `password_hash()`
- Check for duplicate username

### 2.6.3: Create `admin/edit_user.php`

- Edit username, change password (optional), change role
- Hash new password if provided

### 2.6.4: Create `admin/delete_user.php`

- Delete user (POST only)
- Prevent deleting own account
- Redirect back to users list

---

## Step 2.7: Update `includes/functions.php`

Add role-aware flash messages:
```php
function requireRole($roles) {
    if (!hasRole($roles)) {
        setFlash('error', 'Access denied. You need ' . implode(' or ', (array)$roles) . ' role.');
        redirect('/pet-management/dashboard.php');
    }
}
```

---

## Step 2.8: Update Dashboard Based on Role

### Modify `dashboard.php`

Show different options based on role:
```php
<div class="options">
    <?php if (hasRole(['admin', 'staff'])): ?>
        <a href="/pet-management/veterinary/index.php" class="option-card">E-VETERINARY</a>
        <a href="/pet-management/adoption/index.php" class="option-card">ADOPT / DONATE</a>
    <?php else: ?>
        <a href="/pet-management/adoption/pets.php" class="option-card">Browse Pets</a>
        <a href="/pet-management/veterinary/index.php" class="option-card">Book Appointment</a>
    <?php endif; ?>
    
    <?php if (hasRole('admin')): ?>
        <a href="/pet-management/admin/users.php" class="option-card">Manage Users</a>
    <?php endif; ?>
</div>
```

---

## Testing Checklist

- [ ] Admin can access all pages
- [ ] Staff can access pet/doctor/medicine management
- [ ] Staff cannot access user management
- [ ] User can only view pets, book appointments, adopt
- [ ] User cannot add/edit/delete pets, doctors, medicines
- [ ] User sees only their own appointments
- [ ] Navbar shows/hides links based on role
- [ ] Dashboard shows different options based on role
- [ ] Admin can create new users
- [ ] Admin can edit user roles
- [ ] Admin can delete users (but not self)
- [ ] Non-admin redirected with error when accessing restricted pages
- [ ] Role stored in session after login
- [ ] Logout clears role from session

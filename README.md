# Pet Management System

A web-based platform for managing pet adoption and veterinary services with role-based access control.

## Features

- **User Authentication** — Secure login/registration with bcrypt password hashing and session management
- **Role-Based Access** — Three roles: `admin`, `staff`, `user`; edit/delete/add actions gated to admin/staff
- **Pet Adoption** — Browse pets, view adoption records, donate/add new pets with photo uploads
- **E-Veterinary** — Book appointments, view/manage doctors and medicines
- **Notifications** — Real-time notification dropdown with type-based coloring (info/success/warning/danger)
- **Audit Logging** — All CRUD operations logged with user ID, IP, and details
- **Security** — CSRF tokens on all forms, prepared statements, XSS sanitization, input validation
- **Export** — Data export functionality for tables

## Requirements

- **XAMPP** (Apache + MySQL + PHP 7.4+) or equivalent stack
- Modern web browser

## Setup Instructions

### 1. Install & Start XAMPP

1. Download and install [XAMPP](https://www.apachefriends.org/)
2. Open **XAMPP Control Panel**
3. Start **Apache** and **MySQL**

### 2. Copy Project Files

1. Navigate to your XAMPP `htdocs` directory (typically `C:\xampp\htdocs\`)
2. Place the entire `pet-management` folder inside it
3. The project should be accessible at `http://localhost/pet-management/`

### 3. Create the Database

**Option A — phpMyAdmin (recommended):**

1. Open browser and go to: `http://localhost/phpmyadmin`
2. Click **Import** tab
3. Click **Choose File** and select `database/schema.sql`
4. Click **Go** — this creates the `pet_management` database and all tables
5. Repeat: Click **Import** → choose `database/sample_data.sql` → **Go** — this inserts sample data

**Option B — MySQL CLI:**

```bash
mysql -u root < database/schema.sql
mysql -u root < database/sample_data.sql
```

### 4. Verify Database Connection

The project connects to MySQL at `localhost` as `root` with no password, database `pet_management`.

If your MySQL uses different credentials, edit `includes/db.php`:

```php
$hostName = "localhost";
$hostUser = "root";
$hostpass = "";
$dbName = "pet_management";
```

### 5. Access the Application

Open your browser and go to:

```
http://localhost/pet-management/index.php
```

### 6. Login

| Username | Password | Role |
|----------|----------|------|
| admin    | password | admin |
| user     | password | user |

Log in as **admin** to see all features including admin panel and edit/delete controls.

## Default Credentials

| Username | Password | Role  |
|----------|----------|-------|
| admin    | password | admin |
| user     | password | user  |

New users registered through the app default to the `user` role.

## Project Structure

```
pet-management/
├── admin/
│   ├── audit_logs.php          # View audit log
│   ├── create_user.php         # Create new user (admin)
│   ├── delete_user.php         # Delete user (admin)
│   ├── edit_user.php           # Edit user (admin)
│   └── users.php               # User listing (admin)
├── adoption/
│   ├── adopt.php               # Adoption form
│   ├── edit_pet.php            # Edit pet details
│   ├── index.php               # Donate/add pet form
│   ├── pets.php                # Pet listing
│   └── records.php             # Adoption records
├── assets/
│   ├── images/                 # UI images
│   └── uploads/pets/           # Pet photo uploads
├── css/
│   └── style.css               # Single unified stylesheet
├── database/
│   ├── schema.sql              # Full database schema
│   ├── sample_data.sql         # Seed data
│   └── migrate_add_adoption_fields.sql
├── includes/
│   ├── audit.php               # Audit logging functions
│   ├── auth.php                # Authentication helpers
│   ├── crud_helper.php         # CRUD utility functions
│   ├── dashboard_stats.php     # Dashboard statistics queries
│   ├── db.php                  # Database connection config
│   ├── export.php              # Data export functions
│   ├── footer.php              # Shared footer + JS (toasts, confirm)
│   ├── functions.php           # Global helper functions
│   ├── header.php              # Shared HTML head
│   ├── navbar.php              # Navigation bar component
│   ├── notifications.php       # Notification functions
│   ├── pagination.php          # Pagination helper
│   └── upload_helper.php       # File upload handling
├── veterinary/
│   ├── add_doctor.php          # Add doctor (admin/staff)
│   ├── add_medicine.php        # Add medicine (admin/staff)
│   ├── appointments.php        # Appointment listing
│   ├── doctors.php             # Doctor listing
│   ├── edit_appointment.php    # Edit appointment
│   ├── edit_doctor.php         # Edit doctor
│   ├── edit_medicine.php       # Edit medicine
│   ├── index.php               # Book appointment form
│   └── medicines.php           # Medicine listing
├── dashboard.php               # Main dashboard
├── index.php                   # Login page
├── logout.php                  # Logout handler
├── notifications.php           # Full notification page
├── password_change.php         # Password change form
├── profile.php                 # User profile page
└── register.php                # Registration page
```

## Database Schema

### Tables

| Table | Purpose |
|-------|---------|
| `users` | User accounts with role (`admin`, `staff`, `user`) |
| `pet_information` | Pet records with status (`available` / `adopted`) |
| `adoption` | Adoption records linked to pets and users |
| `doctor_information` | Veterinary doctors |
| `medicine_information` | Medicine inventory with prices |
| `appointment_information` | Appointments with status tracking |
| `notifications` | User notifications with type and read state |
| `audit_logs` | Audit trail for all CRUD operations |

## Security Features

- **Prepared Statements** — All SQL queries use parameterized queries (no SQL injection)
- **CSRF Tokens** — Every form includes a CSRF token
- **Password Hashing** — Passwords stored with bcrypt via `password_hash()`
- **Input Sanitization** — All output sanitized with a custom `sanitize()` function (htmlspecialchars)
- **Session Management** — Protected routes redirect unauthenticated users; full session cleanup on logout
- **Role Gates** — Edit/delete/add actions checked via `hasRole()` before rendering or processing
- **Audit Logging** — All inserts, updates, and deletes logged automatically

## Role Permissions

| Feature | admin | staff | user |
|---------|-------|-------|------|
| Dashboard | ✓ | ✓ | ✓ |
| View lists | ✓ | ✓ | ✓ |
| Add records | ✓ | ✓ | — |
| Edit records | ✓ | ✓ | — |
| Delete records | ✓ | ✓ | — |
| Admin panel (users) | ✓ | — | — |
| Audit logs | ✓ | — | — |

# Pet Management System

A web-based platform for managing pet adoption and veterinary services.

## Features

- **User Authentication** - Secure login with session management and proper logout
- **Pet Adoption** - Browse available pets, view adoption records, donate/add pets
- **E-Veterinary** - View doctors, book appointments (with dropdown selection), browse medicines
- **Security** - SQL injection prevention, CSRF protection, password hashing
- **Validation** - Duplicate ID checks, foreign key validation, input sanitization

## Requirements

- XAMPP (Apache + MySQL + PHP 7.4+)
- Modern web browser

## Setup Instructions

### 1. Start XAMPP
- Open XAMPP Control Panel
- Start **Apache** and **MySQL**

### 2. Create Database
- Open browser and go to: `http://localhost/phpmyadmin`
- Import the database schema:
  1. Click **Import** tab
  2. Choose file: `database/schema.sql`
  3. Click **Go**
- Import sample data:
  1. Click **Import** tab again
  2. Choose file: `database/sample_data.sql`
  3. Click **Go**

### 3. Access the Application
- Open browser and go to: `http://localhost/pet-management/index.php`

### 4. Login
- **Username:** `admin`
- **Password:** `password`

## Project Structure

```
pet-management/
├── css/
│   └── style.css              # Unified stylesheet
├── includes/
│   ├── header.php             # Shared HTML head
│   ├── footer.php             # Shared HTML footer
│   ├── navbar.php             # Navigation component
│   ├── db.php                 # Database connection
│   ├── auth.php               # Authentication logic
│   └── functions.php          # Helper functions
├── database/
│   ├── schema.sql             # Database structure
│   └── sample_data.sql        # Seed data
├── adoption/
│   ├── index.php              # Donate pet form
│   ├── pets.php               # Pet listing
│   └── records.php            # Adoption records
├── veterinary/
│   ├── index.php              # Book appointment form
│   ├── appointments.php       # Appointment listing
│   ├── doctors.php            # Doctor listing
│   └── medicines.php          # Medicine listing
├── index.php                  # Login page
├── dashboard.php              # Main dashboard
└── logout.php                 # Logout handler
```

## Security Features

- **Prepared Statements** - All SQL queries use parameterized queries
- **CSRF Tokens** - All forms include CSRF protection
- **Password Hashing** - Passwords stored using bcrypt
- **Input Sanitization** - All user inputs are sanitized before display
- **Session Management** - Protected routes require authentication, full session cleanup on logout
- **Duplicate Prevention** - Checks for existing PetID and AppointmentID before insert
- **Foreign Key Validation** - Appointment form validates PetID and DoctorID exist before booking

## Default Credentials

| Username | Password |
|----------|----------|
| admin    | password |
| user     | password |

## Notes

- **Appointment Booking** - Uses dropdown menus to select from existing pets and doctors, preventing invalid foreign key errors
- **Duplicate IDs** - The system checks for existing PetID and AppointmentID before inserting and shows a friendly error if a duplicate is found
- **All pages require login** - You will be redirected to the login page if not authenticated

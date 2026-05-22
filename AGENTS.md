# Pet Management System — Agent Guide

## Project Overview
PHP/MySQL web app for pet adoption and veterinary management with role-based access.

## Quick Start
- Dev URL: `http://localhost/pet-management/`
- DB: `pet_management` (root / no password) — config at `includes/db.php`
- Schema: `database/schema.sql` → then `database/sample_data.sql`
- Login: `admin` / `password` (full access) or `user` / `password`

## Key Files
| File | Purpose |
|------|---------|
| `css/style.css` | Single stylesheet (~1550 lines) |
| `includes/navbar.php` | Navigation (dropdowns for Adoption, Vet, Inventory, Admin, User) |
| `includes/footer.php` | Shared JS (toast, confirm modal) |
| `includes/header.php` | HTML head |
| `includes/db.php` | DB connection config |
| `includes/functions.php` | Sanitize, CSRF, redirect, flash, hasRole |
| `includes/auth.php` | Authentication helpers |
| `includes/notifications.php` | Notification CRUD functions |
| `includes/audit.php` | Audit logging |

## Conventions
- **CSS**: All colors via `:root` CSS variables — no hardcoded hex/rgba outside `:root`
- **Currency**: Prices in BDT (not $)
- **Sanitization**: All output via `sanitize()` (htmlspecialchars)
- **Auth gradient**: Purple (`--auth-start`/`--auth-end`)
- **Dashboard gradient**: Blue→purple (stored as variables)
- **Body bg**: `--light: #e9ecef`

## Role System
- `hasRole('admin')` — single role check
- `hasRole(['admin', 'staff'])` — multi-role check
- Edit/delete/add buttons gated to `['admin', 'staff']`
- Admin panel + audit logs: `admin` only

## Security
- CSRF tokens on all forms: `csrf_token()` / `verify_csrf()`
- Prepared statements for all SQL
- Password hashing with bcrypt
- Audit logging for all CRUD

## Icon System (Navbar)
- Dashboard: inline SVG home icon (32px, white stroke 1.44)
- Notifications: inline SVG bell icon (28px, white stroke 1.5)
- Profile: inline SVG user icon (28px, white stroke 1.44)
- All nav items use `display: flex; align-items: center`

## Navbar Layout
- Dashboard → far left (margin-right: auto)
- Center items (Adoption, Vet, Inventory, Admin) → centered via justify-content: center
- Notif + Profile → far right (margin-left: auto)

## Common Commands
```bash
# Start dev (XAMPP)
# Start Apache + MySQL from XAMPP Control Panel

# DB import
mysql -u root < database/schema.sql
mysql -u root < database/sample_data.sql
```

## State
- Branch: `main`
- Remote: `https://github.com/ZerinAfroz/pet-management-system.git`
- All core features built: auth, roles, CRUD, notifications, audit logs, search/pagination, exports

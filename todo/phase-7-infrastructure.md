# Phase 7: Infrastructure & DevOps

**Priority:** P3 - Low
**Estimated Effort:** 1-2 days

---

## Step 7.1: Environment Configuration

### 7.1.1: Create `.env` File

```
DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME=pet_management
APP_URL=http://localhost/pet-management
APP_ENV=development
```

### 7.1.2: Create `includes/env_loader.php`

```php
<?php
function loadEnv($path) {
    if (!file_exists($path)) return;
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        
        if (!array_key_exists($name, $_ENV)) {
            $_ENV[$name] = $value;
            putenv("$name=$value");
        }
    }
}

loadEnv(__DIR__ . '/../.env');
?>
```

### 7.1.3: Update `includes/db.php`

```php
<?php
require_once __DIR__ . '/env_loader.php';

$hostName = getenv('DB_HOST') ?: 'localhost';
$hostUser = getenv('DB_USER') ?: 'root';
$hostpass = getenv('DB_PASS') ?: '';
$dbName = getenv('DB_NAME') ?: 'pet_management';

$DbConnect = mysqli_connect($hostName, $hostUser, $hostpass, $dbName);

if (!$DbConnect) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>
```

### 7.1.4: Update `.gitignore`

Add:
```
.env
.env.local
.env.production
```

### 7.1.5: Create `.env.example`

```
DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME=pet_management
APP_URL=http://localhost/pet-management
APP_ENV=development
```

---

## Step 7.2: Docker Setup

### 7.2.1: Create `Dockerfile`

```dockerfile
FROM php:8.2-apache

RUN docker-php-ext-install mysqli pdo pdo_mysql

RUN a2enmod rewrite

COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html/assets/uploads

EXPOSE 80
```

### 7.2.2: Create `docker-compose.yml`

```yaml
version: '3.8'

services:
  web:
    build: .
    ports:
      - "8080:80"
    volumes:
      - .:/var/www/html
      - ./assets/uploads:/var/www/html/assets/uploads
    depends_on:
      - db
    environment:
      DB_HOST: db
      DB_USER: petuser
      DB_PASS: petpass
      DB_NAME: pet_management

  db:
    image: mysql:8.0
    environment:
      MYSQL_ROOT_PASSWORD: rootpass
      MYSQL_DATABASE: pet_management
      MYSQL_USER: petuser
      MYSQL_PASSWORD: petpass
    ports:
      - "3306:3306"
    volumes:
      - mysql_data:/var/lib/mysql
      - ./database/schema.sql:/docker-entrypoint-initdb.d/01-schema.sql
      - ./database/sample_data.sql:/docker-entrypoint-initdb.d/02-sample-data.sql

volumes:
  mysql_data:
```

### 7.2.3: Add Docker to `.gitignore`

```
mysql_data/
```

### 7.2.4: Update README with Docker Instructions

```markdown
## Docker Setup (Alternative)

```bash
docker-compose up -d
```

Access at: `http://localhost:8080`
```

---

## Step 7.3: Error Handling

### 7.3.1: Create `includes/error_handler.php`

```php
<?php
function customErrorHandler($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) return false;
    
    $logMessage = "[$severity] $message in $file on line $line";
    error_log($logMessage);
    
    if ($_ENV['APP_ENV'] !== 'production') {
        echo "<div style='background:#f8d7da;color:#721c24;padding:15px;margin:20px;border-radius:8px;'>";
        echo "<strong>Error:</strong> " . htmlspecialchars($message);
        echo "<br><small>$file:$line</small>";
        echo "</div>";
    } else {
        echo "<div style='background:#f8d7da;color:#721c24;padding:15px;margin:20px;border-radius:8px;'>";
        echo "Something went wrong. Please try again later.";
        echo "</div>";
    }
    
    return true;
}

set_error_handler('customErrorHandler');

function customExceptionHandler($exception) {
    error_log($exception->getMessage());
    
    if ($_ENV['APP_ENV'] !== 'production') {
        echo "<div style='background:#f8d7da;color:#721c24;padding:15px;margin:20px;border-radius:8px;'>";
        echo "<strong>Exception:</strong> " . htmlspecialchars($exception->getMessage());
        echo "<br><small>" . htmlspecialchars($exception->getFile()) . ":" . $exception->getLine() . "</small>";
        echo "</div>";
    } else {
        echo "<div style='background:#f8d7da;color:#721c24;padding:15px;margin:20px;border-radius:8px;'>";
        echo "Something went wrong. Please try again later.";
        echo "</div>";
    }
}

set_exception_handler('customExceptionHandler');
?>
```

### 7.3.2: Include in `includes/header.php`

```php
require_once __DIR__ . '/error_handler.php';
```

### 7.3.3: Create Custom 404 Page

**`404.php`:**
```php
<?php
http_response_code(404);
?>
<!DOCTYPE html>
<html>
<head>
    <title>404 - Page Not Found</title>
    <link rel="stylesheet" href="/pet-management/css/style.css">
</head>
<body>
    <div style="display:flex;justify-content:center;align-items:center;height:100vh;text-align:center;">
        <div>
            <h1 style="font-size:72px;color:var(--primary);">404</h1>
            <p style="font-size:24px;">Page Not Found</p>
            <a href="/pet-management/dashboard.php" class="btn btn-primary">Go Home</a>
        </div>
    </div>
</body>
</html>
```

### 7.3.4: Create `.htaccess`

```apache
RewriteEngine On

# Redirect to HTTPS (production)
# RewriteCond %{HTTPS} off
# RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# Custom error pages
ErrorDocument 404 /pet-management/404.php

# Prevent directory listing
Options -Indexes

# Security headers
<IfModule mod_headers.c>
    Header set X-Content-Type-Options "nosniff"
    Header set X-Frame-Options "SAMEORIGIN"
    Header set X-XSS-Protection "1; mode=block"
</IfModule>

# Prevent access to sensitive files
<FilesMatch "\.(env|sql|md)$">
    Order allow,deny
    Deny from all
</FilesMatch>
```

---

## Step 7.4: Testing Setup

### 7.4.1: Create Test Directory

```
tests/
├── bootstrap.php
├── Unit/
│   └── FunctionsTest.php
└── Integration/
    └── CrudTest.php
```

### 7.4.2: Create `tests/bootstrap.php`

```php
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Test database
$testDb = mysqli_connect('localhost', 'root', '', 'pet_management_test');
if (!$testDb) {
    die("Test DB connection failed: " . mysqli_connect_error());
}
?>
```

### 7.4.3: Create `phpunit.xml`

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit bootstrap="tests/bootstrap.php" colors="true">
    <testsuites>
        <testsuite name="Unit">
            <directory>tests/Unit</directory>
        </testsuite>
        <testsuite name="Integration">
            <directory>tests/Integration</directory>
        </testsuite>
    </testsuites>
</phpunit>
```

### 7.4.4: Example Test `tests/Unit/FunctionsTest.php`

```php
<?php
require_once __DIR__ . '/../bootstrap.php';

function test_sanitize() {
    $input = '<script>alert("xss")</script>';
    $output = sanitize($input);
    assert($output === '&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;');
    echo "✓ sanitize() test passed\n";
}

function test_validatePetInput_empty() {
    $errors = validatePetInput([]);
    assert(count($errors) === 5);
    echo "✓ validatePetInput() empty test passed\n";
}

test_sanitize();
test_validatePetInput_empty();
echo "\nAll tests passed!\n";
?>
```

Run tests:
```bash
php tests/Unit/FunctionsTest.php
```

---

## Step 7.5: Production Checklist

### 7.5.1: Security Hardening

- [ ] Set `APP_ENV=production` in `.env`
- [ ] Use strong database password
- [ ] Enable HTTPS
- [ ] Set proper file permissions on uploads directory
- [ ] Disable PHP error display
- [ ] Set `session.cookie_httponly = 1`
- [ ] Set `session.cookie_secure = 1` (HTTPS only)
- [ ] Set `session.use_strict_mode = 1`
- [ ] Rate limit login attempts

### 7.5.2: Performance

- [ ] Enable OPcache
- [ ] Use MySQL query caching
- [ ] Compress images before upload
- [ ] Enable gzip compression in `.htaccess`
- [ ] Set browser caching headers

### 7.5.3: Backup

- [ ] Schedule daily database backups
- [ ] Backup uploads directory
- [ ] Test restore procedure

---

## Testing Checklist

- [ ] `.env` file loads correctly
- [ ] Database connects using env variables
- [ ] `.env` is in `.gitignore`
- [ ] Docker compose starts successfully
- [ ] Database initializes via Docker
- [ ] Error handler catches PHP errors
- [ ] Error handler catches exceptions
- [ ] Production mode hides error details
- [ ] 404 page displays for missing routes
- [ ] `.htaccess` blocks access to `.env` files
- [ ] `.htaccess` blocks access to `.sql` files
- [ ] Unit tests pass
- [ ] Security headers are set

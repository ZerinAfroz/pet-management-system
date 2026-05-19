<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? sanitize($pageTitle) : 'Pet Management'; ?></title>
    <link rel="stylesheet" href="/pet-management/css/style.css">
</head>
<body>

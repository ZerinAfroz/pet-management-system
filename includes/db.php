<?php
$hostName = "localhost";
$hostUser = "root";
$hostpass = "";
$dbName = "pet_management";

$DbConnect = mysqli_connect($hostName, $hostUser, $hostpass, $dbName);

if (!$DbConnect) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>

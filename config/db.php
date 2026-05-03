<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "blood_bank_system";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>

<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "book_haven";

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

session_start();
?>
<?php
declare(strict_types=1);

$host   = "localhost";
$user   = "root";
$pass   = "";
$dbname = "quizlah_db";

$conn = mysqli_connect($host, $user, $pass, $dbname);
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

if (!mysqli_set_charset($conn, "utf8mb4")) {
    die("Failed to set charset: " . mysqli_error($conn));
}
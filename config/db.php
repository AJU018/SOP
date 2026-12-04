<?php
$host = "localhost";   // MySQL Hostname dari panel
$user = "root";              // MySQL Username
$pass = "";              // Password akaun hosting kau
$db   = "outing_system_v2";       // Nama database penuh dengan prefix

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>
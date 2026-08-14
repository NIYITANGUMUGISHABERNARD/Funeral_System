<?php
$conn = new mysqli("127.0.0.1", "root", "", "funeral_support_system");

if ($conn->connect_error) {
    die("DATABASE ERROR: " . $conn->connect_error);
}

echo "DATABASE CONNECTED SUCCESSFULLY";
?>

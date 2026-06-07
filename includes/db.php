<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "supermarket_db";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$colCheck = $conn->query("SHOW COLUMNS FROM products LIKE 'supplier'");
if ($colCheck && $colCheck->num_rows === 0) {
    $conn->query("ALTER TABLE products ADD COLUMN supplier VARCHAR(100) DEFAULT NULL AFTER category_id");
}
?>
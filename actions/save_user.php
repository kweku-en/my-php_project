<?php
session_start();
include '../includes/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && $_SESSION['role'] === 'admin') {
    $name = $conn->real_escape_string($_POST['full_name']);
    $user = $conn->real_escape_string($_POST['username']);
    $role = $_POST['role'];
    
    // Hash the password for security!
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $sql = "INSERT INTO users (username, password, role, full_name) VALUES ('$user', '$pass', '$role', '$name')";

    if ($conn->query($sql)) {
        header("Location: ../users.php?success=user_added");
    } else {
        die("Error: " . $conn->error);
    }
}
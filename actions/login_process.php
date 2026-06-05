<?php
session_start();
include '../includes/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user = $conn->real_escape_string($_POST['username']);
    $pass = $_POST['password'];
    $role = $_POST['role']; // From our hidden input

    // 1. Fetch user matching username AND role
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? AND role = ? LIMIT 1");
    $stmt->bind_param("ss", $user, $role);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // 2. Verify encrypted password
        if (password_verify($pass, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role'] = $row['role'];
            $_SESSION['full_name'] = $row['full_name'];

            // Redirect based on role
            if($row['role'] === 'admin') {
                header("Location: ../index.php");
            } else {
                header("Location: ../pos.php");
            }
            exit;
        }
    }
    
    // If we get here, login failed
    header("Location: ../login.php?error=fail");
    exit;
}
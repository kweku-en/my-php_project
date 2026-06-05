<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../inventory.php?error=unauthorized");
    exit;
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Check for sales history
    $checkSales = $conn->query("SELECT id FROM sale_items WHERE product_id = $id LIMIT 1");
    
    if ($checkSales->num_rows > 0) {
        // Option A: Item has sales. We "Hide" it instead of deleting.
        $conn->query("UPDATE products SET is_active = 0 WHERE id = $id");
        header("Location: ../inventory.php?success=hidden");
    } else {
        // Option B: Item has NO sales. It's safe to delete permanently.
        $conn->query("DELETE FROM products WHERE id = $id");
        header("Location: ../inventory.php?success=deleted");
    }
    exit;
}
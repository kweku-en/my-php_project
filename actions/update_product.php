<?php
session_start();
include '../includes/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = intval($_POST['id']);
    $barcode = $conn->real_escape_string($_POST['barcode']);
    $name = $conn->real_escape_string($_POST['product_name']);
    $category = intval($_POST['category_id']);
    $cost = floatval($_POST['cost_price']);
    $selling = floatval($_POST['selling_price']);
    $reorder = intval($_POST['reorder_level']);
    $supplier = !empty($_POST['supplier']) ? "'".$conn->real_escape_string(trim($_POST['supplier']))."'" : "NULL";
    $expiry = !empty($_POST['expiry_date']) ? "'".$conn->real_escape_string($_POST['expiry_date'])."'" : "NULL";

    $sql = "UPDATE products SET 
            barcode = '$barcode', 
            product_name = '$name', 
            category_id = '$category', 
            supplier = $supplier,
            cost_price = '$cost', 
            selling_price = '$selling', 
            reorder_level = '$reorder', 
            expiry_date = $expiry 
            WHERE id = $id";

    if ($conn->query($sql)) {
        header("Location: ../inventory.php?success=updated");
    } else {
        die("Error updating record: " . $conn->error);
    }
}
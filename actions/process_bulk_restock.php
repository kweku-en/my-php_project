<?php
session_start();
include '../includes/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['product_ids'])) {
    $product_ids = $_POST['product_ids'];
    $quantities = $_POST['quantities'];

    $conn->begin_transaction();

    try {
        foreach ($product_ids as $index => $p_id) {
            $p_id = intval($p_id);
            $qty_to_add = intval($quantities[$index]);

            // 1. Get current stock for logging
            $p_info = $conn->query("SELECT stock_quantity FROM products WHERE id = $p_id")->fetch_assoc();
            $old_qty = $p_info['stock_quantity'];
            $new_qty = $old_qty + $qty_to_add;

            // 2. Update Product
            $conn->query("UPDATE products SET stock_quantity = $new_qty WHERE id = $p_id");

            // 3. Record in Log
            $stmt = $conn->prepare("INSERT INTO restock_history (product_id, quantity_added, old_quantity, new_quantity) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iiii", $p_id, $qty_to_add, $old_qty, $new_qty);
            $stmt->execute();
        }

        $conn->commit();
        header("Location: ../inventory.php?success=restocked");
    } catch (Exception $e) {
        $conn->rollback();
        die("Restock failed: " . $e->getMessage());
    }
}
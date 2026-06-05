<?php
error_reporting(0);
header('Content-Type: application/json');
session_start();
require_once '../includes/db.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'No data received']);
    exit;
}

$cart = $data['cart'];
$total = $data['total'];
$payment_method = $data['payment_method'];

$conn->begin_transaction();

try {
    // 1. Record Sale
    $stmt = $conn->prepare("INSERT INTO sales (total_amount, payment_method) VALUES (?, ?)");
    $stmt->bind_param("ds", $total, $payment_method);
    $stmt->execute();
    $sale_id = $conn->insert_id;

    // 2. Loop through cart
    foreach ($cart as $item) {
    $p_id = $item['id'];
    $qty = $item['qty'];

    // 1. CHECK CURRENT STOCK FIRST
    $stock_check = $conn->query("SELECT product_name, stock_quantity FROM products WHERE id = $p_id")->fetch_assoc();
    
    if ($stock_check['stock_quantity'] < $qty) {
        // Stop the whole transaction!
        $conn->rollback();
        echo json_encode([
            'success' => false, 
            'message' => "Insufficient stock for: " . $stock_check['product_name'] . ". Only " . $stock_check['stock_quantity'] . " left."
        ]);
        exit;
    }

    // 2. Proceed if stock is enough
    $price = $item['price'];
    $stmt_item = $conn->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
    $stmt_item->bind_param("iiid", $sale_id, $p_id, $qty, $price);
    $stmt_item->execute();

    // Deduct Stock
    $conn->query("UPDATE products SET stock_quantity = stock_quantity - $qty WHERE id = $p_id");
}

    $conn->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
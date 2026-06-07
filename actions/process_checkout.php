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

    $stock_check = $conn->query("SELECT product_name, stock_quantity, cost_price FROM products WHERE id = $p_id")->fetch_assoc();
    
    if ($stock_check['stock_quantity'] < $qty) {
        $conn->rollback();
        echo json_encode([
            'success' => false, 
            'message' => "Insufficient stock for: " . $stock_check['product_name'] . ". Only " . $stock_check['stock_quantity'] . " left."
        ]);
        exit;
    }

    $price = $item['price'];
    $cost_price = (float) $stock_check['cost_price'];
    $stmt_item = $conn->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, cost_price) VALUES (?, ?, ?, ?, ?)");
    $stmt_item->bind_param("iiidd", $sale_id, $p_id, $qty, $price, $cost_price);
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
<?php
session_start();
header('Content-Type: application/json');
require_once '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$result = $conn->query("SELECT id, barcode, product_name, product_image, selling_price, cost_price, stock_quantity, category_id, expiry_date, supplier
    FROM products WHERE is_active = 1 ORDER BY product_name ASC");

$products = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

echo json_encode(['products' => $products, 'cached_at' => date('c')]);

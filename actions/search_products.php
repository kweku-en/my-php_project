<?php
error_reporting(0);
header('Content-Type: application/json');
require_once '../includes/db.php';

if (!isset($_GET['q'])) {
    echo json_encode([]);
    exit;
}

$q = $conn->real_escape_string(trim($_GET['q']));

if (strlen($q) < 1) {
    echo json_encode([]);
    exit;
}

$query = "SELECT id, barcode, product_name, product_image, selling_price, stock_quantity
          FROM products
          WHERE is_active = 1
          AND (barcode LIKE '%$q%' OR product_name LIKE '%$q%')
          ORDER BY
            CASE WHEN barcode = '$q' THEN 0
                 WHEN product_name LIKE '$q%' THEN 1
                 ELSE 2 END,
            product_name ASC
          LIMIT 8";

$result = $conn->query($query);
$products = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

echo json_encode($products);

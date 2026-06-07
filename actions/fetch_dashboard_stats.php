<?php
include '../includes/db.php';
include '../includes/helpers.php';
header('Content-Type: application/json');

// Today's Sales
$salesQuery = $conn->query("SELECT SUM(total_amount) as total FROM sales WHERE DATE(created_at) = CURDATE()");
$todaySales = $salesQuery->fetch_assoc()['total'] ?? 0;

// Inventory Value
$valueQuery = $conn->query("SELECT SUM(cost_price * stock_quantity) as total FROM products WHERE is_active = 1");
$inventoryVal = $valueQuery->fetch_assoc()['total'] ?? 0;

// Low Stock Count
$lowStockQuery = $conn->query("SELECT COUNT(*) as total FROM products WHERE is_active = 1 AND stock_quantity <= reorder_level AND stock_quantity > 0");
$lowStockCount = $lowStockQuery->fetch_assoc()['total'] ?? 0;

// Out of Stock Count
$outOfStockQuery = $conn->query("SELECT COUNT(*) as total FROM products WHERE is_active = 1 AND stock_quantity <= 0");
$outOfStockCount = $outOfStockQuery->fetch_assoc()['total'] ?? 0;

echo json_encode([
    'todaySales' => formatMoney($todaySales),
    'inventoryVal' => formatMoney($inventoryVal),
    'lowStockCount' => number_format($lowStockCount),
    'outOfStockCount' => number_format($outOfStockCount)
]);
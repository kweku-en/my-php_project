<?php
error_reporting(0); 
header('Content-Type: application/json');
require_once '../includes/db.php';

if (isset($_GET['barcode'])) {
    $searchQuery = $conn->real_escape_string($_GET['barcode']);
    
    if (empty($searchQuery)) {
        echo json_encode(['error' => 'Search query is empty']);
        exit;
    }

    // NEW LOGIC: Search by barcode OR name
    // We use LIKE '%$searchQuery%' to find products even if you only type part of the name
    // Find the query and add "is_active = 1" inside the WHERE logic
    $query = "SELECT id, barcode, product_name, product_image, selling_price, stock_quantity 
          FROM products 
          WHERE is_active = 1 
          AND (barcode = '$searchQuery' OR product_name LIKE '%$searchQuery%') 
          LIMIT 1";

    $result = $conn->query($query);

    if ($result && $result->num_rows > 0) {
        $product = $result->fetch_assoc();
        echo json_encode($product);
    } else {
        echo json_encode(['error' => 'Item not found in inventory.']);
    }
} else {
    echo json_encode(['error' => 'No search term provided.']);
}
?>
<?php
// 1. Enable error reporting to see what is wrong
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include '../includes/db.php'; // Path is correct for files inside /actions

// 2. Check if the user is authorized
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Unauthorized access. Please log in as admin.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 3. Sanitize and collect data
    // Use $conn because that is the variable we created in db.php
    $barcode = $conn->real_escape_string($_POST['barcode']);
    $name = $conn->real_escape_string($_POST['product_name']);
    $category = intval($_POST['category_id']);
    $cost = floatval($_POST['cost_price']);
    $selling = floatval($_POST['selling_price']);
    $qty = intval($_POST['stock_quantity']);
    $reorder = intval($_POST['reorder_level']);
    $supplier = !empty($_POST['supplier']) ? "'".$conn->real_escape_string(trim($_POST['supplier']))."'" : "NULL";
    $expiry = !empty($_POST['expiry_date']) ? "'".$conn->real_escape_string($_POST['expiry_date'])."'" : "NULL";

    // 4. Check if barcode already exists
    $check = $conn->query("SELECT id FROM products WHERE barcode = '$barcode'");
    if ($check && $check->num_rows > 0) {
        header("Location: ../add_product.php?error=exists");
        exit;
    }

    $image_name = "default.png"; // Default

if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] == 0) {
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    $filename = $_FILES['product_image']['name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    if (in_array($ext, $allowed)) {
        // Create a unique name: barcode_timestamp.png
        $image_name = $_POST['barcode'] . "_" . time() . "." . $ext;
        $target = "../uploads/products/" . $image_name;
        
        move_uploaded_file($_FILES['product_image']['tmp_name'], $target);
    }
}

    // 5. Insert Query
    $sql = "INSERT INTO products (barcode, product_name, product_image, category_id, supplier, cost_price, selling_price, stock_quantity, reorder_level, expiry_date) 
        VALUES ('$barcode', '$name', '$image_name', '$category', $supplier, '$cost', '$selling', '$qty', '$reorder', $expiry)";
        
    if ($conn->query($sql)) {
        // SUCCESS: Go to inventory
        header("Location: ../inventory.php?success=added");
        exit;
    } else {
        // FAILURE: Show the specific database error
        echo "<h1>Database Error</h1>";
        echo "Query failed: " . $conn->error . "<br><br>";
        echo "Check if your 'products' table has all these columns: barcode, product_name, category_id, cost_price, selling_price, stock_quantity, reorder_level, expiry_date";
    }
} else {
    header("Location: ../add_product.php");
    exit;
}
?>
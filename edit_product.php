<?php 
include 'includes/db.php'; 
include 'includes/header.php'; 

if ($_SESSION['role'] !== 'admin') {
    // If not admin, send them back to inventory with a message
    header("Location: inventory.php?error=unauthorized");
    exit;
}

// 1. Get the product ID from the URL
if (!isset($_GET['id'])) { header("Location: inventory.php"); exit; }
$id = intval($_GET['id']);

// 2. Fetch current data
$res = $conn->query("SELECT * FROM products WHERE id = $id");
$product = $res->fetch_assoc();

if (!$product) { die("Product not found."); }
?>

<div class="max-w-4xl mx-auto px-4 md:px-0">
    <div class="mb-6">
        <a href="inventory.php" class="text-kwikBlue text-sm font-bold hover:underline">← Back to Inventory</a>
        <h2 class="text-3xl font-black text-kwikDark mt-2">Edit Product: <?php echo $product['product_name']; ?></h2>
    </div>

    <form action="actions/update_product.php" method="POST" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 md:p-8">
        <!-- Hidden field to keep track of which ID we are updating -->
        <input type="hidden" name="id" value="<?php echo $product['id']; ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
            
            <div class="md:col-span-2 bg-gray-50 p-3 md:p-4 rounded-xl border border-gray-200">
                <label class="block text-[10px] font-black text-gray-400 uppercase mb-1">Manufacturer Barcode</label>
                <input type="text" name="barcode" value="<?php echo $product['barcode']; ?>" required 
                    class="w-full p-2 bg-transparent border-b-2 border-gray-300 focus:border-kwikBlue outline-none font-mono text-lg md:text-xl">
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Product Name</label>
                <input type="text" name="product_name" value="<?php echo $product['product_name']; ?>" required 
                    class="w-full p-3 border border-gray-200 rounded-lg outline-none focus:border-kwikBlue">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Category</label>
                <select name="category_id" required class="w-full p-3 border border-gray-200 rounded-lg bg-white">
                    <?php 
                    $cats = $conn->query("SELECT * FROM categories");
                    while($c = $cats->fetch_assoc()) {
                        $selected = ($c['id'] == $product['category_id']) ? 'selected' : '';
                        echo "<option value='".$c['id']."' $selected>".$c['category_name']."</option>";
                    }
                    ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Supplier</label>
                <input type="text" name="supplier" value="<?php echo htmlspecialchars($product['supplier'] ?? ''); ?>"
                    class="w-full p-3 border border-gray-200 rounded-lg outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Expiry Date</label>
                <input type="date" name="expiry_date" value="<?php echo $product['expiry_date']; ?>" 
                    class="w-full p-3 border border-gray-200 rounded-lg outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Cost Price (GH₵)</label>
                <input type="number" step="0.01" name="cost_price" value="<?php echo $product['cost_price']; ?>" required 
                    class="w-full p-3 border border-gray-200 rounded-lg outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-kwikTeal uppercase mb-2">Selling Price (GH₵)</label>
                <input type="number" step="0.01" name="selling_price" value="<?php echo $product['selling_price']; ?>" required 
                    class="w-full p-3 border border-emerald-200 bg-emerald-50 rounded-lg font-bold text-kwikTeal outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-kwikAmber uppercase mb-2">Reorder Level (Alert)</label>
                <input type="number" name="reorder_level" value="<?php echo $product['reorder_level']; ?>" required 
                    class="w-full p-3 border border-orange-200 bg-orange-50 rounded-lg outline-none">
            </div>

            <div class="flex items-end">
                <button type="submit" class="w-full bg-kwikBlue text-white py-4 rounded-xl font-black text-lg shadow-lg hover:bg-blue-700 transition-all">
                    SAVE CHANGES
                </button>
            </div>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
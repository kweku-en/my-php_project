<?php 
include 'includes/db.php'; 
include 'includes/header.php'; 


// Handle Search and Filters
$search = "";
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $conn->real_escape_string($_GET['search']);
}
$cat_filter = isset($_GET['category']) ? $_GET['category'] : '';

$query = "SELECT p.*, c.category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          WHERE p.is_active = 1 AND (p.product_name LIKE '%$search%' OR p.barcode LIKE '%$search%')";


if ($cat_filter != '') {
    $query .= " AND p.category_id = '$cat_filter'";
}

$query .= " ORDER BY p.stock_quantity ASC"; // Show low stock first
$result = $conn->query($query);
?>

<?php if(isset($_GET['success'])): ?>
    <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 p-4 mb-6 rounded-lg">
        <?php 
            if($_GET['success'] == 'hidden') echo "Product has been <strong>archived</strong>. It is hidden from POS and Inventory, but kept for historical records.";
            if($_GET['success'] == 'deleted') echo "Product has been permanently removed.";
        ?>
    </div>
<?php endif; ?>

<?php if(isset($_GET['error'])): ?>
    <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg">
        <?php 
            if($_GET['error'] == 'has_sales') 
                echo "<strong>Cannot Delete:</strong> This product has sales history. You should change its stock to 0 or rename it instead of deleting.";
            elseif($_GET['error'] == 'unauthorized') 
                echo "<strong>Access Denied:</strong> Only Admins can delete products.";
            else 
                echo "<strong>Error:</strong> Failed to delete product.";
        ?>
    </div>
<?php endif; ?>

<?php if(isset($_GET['success']) && $_GET['success'] == 'deleted'): ?>
    <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 p-4 mb-6 rounded-lg">
        Product has been successfully removed from the registry.
    </div>
<?php endif; ?>

<div class="flex justify-between items-center mb-6">
    <h2 class="text-2xl font-bold text-gray-800">Inventory Management</h2>
    <div class="flex gap-3">
    <!-- ONLY show 'Add New Product' to Admins -->
    <?php if ($_SESSION['role'] === 'admin'): ?>
        <button onclick="window.location.href='add_product.php'" class="bg-kwikTeal text-white px-4 py-2 rounded-lg font-bold hover:bg-emerald-600 transition flex items-center gap-2">
            <i class="fa-solid fa-plus"></i> Add New Product
        </button>
    <?php endif; ?>

    <!-- Everyone (Staff & Admin) can see Bulk Restock -->
    <button onclick="window.location.href='bulk_restock.php'" class="bg-kwikBlue text-white px-4 py-2 rounded-lg font-bold hover:bg-blue-700 transition flex items-center gap-2">
        <i class="fa-solid fa-truck-ramp-box"></i> Bulk Restock
    </button>
  </div>
</div>

<!-- Advanced Filtering Bar -->
<div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200 mb-6 flex flex-wrap gap-4 items-end">
    <form method="GET" class="flex flex-wrap gap-4 w-full">
        <div class="flex-1 min-w-[200px]">
            <label class="text-xs font-bold text-gray-400 uppercase">Search</label>
            <input type="text" name="search" value="<?php echo $search; ?>" placeholder="Name or Barcode..." 
                   class="w-full mt-1 p-2 border border-gray-300 rounded-md focus:ring-kwikBlue focus:border-kwikBlue">
        </div>
        
        <div class="w-48">
            <label class="text-xs font-bold text-gray-400 uppercase">Category</label>
            <select name="category" class="w-full mt-1 p-2 border border-gray-300 rounded-md">
                <option value="">All Categories</option>
                <?php
                $cats = $conn->query("SELECT * FROM categories");
                while($c = $cats->fetch_assoc()) {
                    $selected = ($cat_filter == $c['id']) ? 'selected' : '';
                    echo "<option value='".$c['id']."' $selected>".$c['category_name']."</option>";
                }
                ?>
            </select>
        </div>

        <button type="submit" class="bg-gray-100 px-6 py-2 rounded-md font-bold text-gray-600 hover:bg-gray-200">
            Filter
        </button>
    </form>
</div>

<!-- Inventory Table -->
<div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
    <table class="w-full text-left">
        <thead class="bg-gray-50 border-b border-gray-200 uppercase text-xs font-semibold text-gray-500">
            <tr>
                <th class="px-6 py-4 w-16">Photo</th>
                <th class="px-6 py-4">Product Details</th>
                <th class="px-6 py-4">Category</th>
                <th class="px-6 py-4">Price (Retail)</th>
                <th class="px-6 py-4">Current Stock</th>
                <th class="px-6 py-4">Status</th>
                <th class="px-6 py-4 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            <?php while($row = $result->fetch_assoc()): 
                // Determine Status Logic
                $stock = $row['stock_quantity'];
                $threshold = $row['reorder_level'];
                
                if ($stock <= 0) {
                    $status_label = "OUT OF STOCK";
                    $status_css = "bg-red-100 text-kwikRed";
                    $stock_css = "text-kwikRed font-black";
                } elseif ($stock <= $threshold) {
                    $status_label = "LOW STOCK";
                    $status_css = "bg-orange-100 text-kwikAmber";
                    $stock_css = "text-kwikAmber font-bold";
                } else {
                    $status_label = "HEALTHY";
                    $status_css = "bg-emerald-100 text-kwikTeal";
                    $stock_css = "text-gray-700";
                }
            ?>
            <tr class="hover:bg-gray-50 transition">
                <td class="px-6 py-4">
                <div class="w-12 h-12 rounded-lg bg-gray-100 border border-gray-200 overflow-hidden flex items-center justify-center shadow-sm group-hover:scale-110 transition-transform">
                    <?php if(!empty($row['product_image']) && $row['product_image'] != 'default.png'): ?>
                        <img src="uploads/products/<?php echo $row['product_image']; ?>" 
                            class="w-full h-full object-cover">
                    <?php else: ?>
                        <!-- Fallback Icon if no image exists -->
                        <i class="fa-solid fa-box text-gray-300"></i>
                    <?php endif; ?>
                    </div>
                </td>
                <td class="px-6 py-4">
                    <div class="font-bold text-gray-800"><?php echo $row['product_name']; ?></div>
                    <div class="text-xs text-gray-400 font-mono"><?php echo $row['barcode']; ?></div>
                </td>
                <td class="px-6 py-4 text-sm text-gray-600">
                    <?php echo $row['category_name']; ?>
                </td>
                <td class="px-6 py-4 font-semibold">
                    GH₵ <?php echo number_format($row['selling_price'], 2); ?>
                </td>
                <td class="px-6 py-4">
                    <span class="<?php echo $stock_css; ?> text-lg">
                        <?php echo $stock; ?>
                    </span>
                    <span class="text-gray-400 text-xs">/ limit: <?php echo $threshold; ?></span>
                </td>
                <td class="px-6 py-4">
                    <span class="<?php echo $status_css; ?> px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider">
                        <?php echo $status_label; ?>
                    </span>
                </td>
                <td class="px-6 py-4 text-right">
    <div class="flex justify-end gap-4">
        <!-- 1. RESTOCK: Staff and Admin can both do this -->
        <button onclick="openRestockModal(<?php echo $row['id']; ?>, '<?php echo addslashes($row['product_name']); ?>')" 
                class="text-kwikBlue hover:scale-125 transition-transform" title="Quick Restock">
            <i class="fa-solid fa-circle-plus text-xl"></i>
        </button>

        <!-- 2. EDIT & DELETE: Admin Only -->
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="edit_product.php?id=<?php echo $row['id']; ?>" 
               class="text-gray-300 hover:text-kwikBlue transition-all hover:scale-125" title="Edit Product">
                <i class="fa-solid fa-pen-to-square text-xl"></i>
            </a>

            <button onclick="confirmDelete(<?php echo $row['id']; ?>, '<?php echo addslashes($row['product_name']); ?>')" 
                    class="text-gray-300 hover:text-kwikRed transition-all hover:scale-125" title="Delete Product">
                <i class="fa-solid fa-trash-can text-xl"></i>
            </button>
        <?php endif; ?>
    </div>
</td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>


<script>
function openRestockModal(id, name) {
    // This function handles the "Individual Restock" button in the table
    let addQty = prompt(`How many units of "${name}" are you adding to stock?`, "0");
    
    // If user didn't cancel and entered a number greater than 0
    if (addQty !== null && addQty !== "" && parseInt(addQty) > 0) {
        
        // Create a hidden form to send data to our backend
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'actions/restock_product.php';
        
        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'id';
        idInput.value = id;
        form.appendChild(idInput);
        
        const qtyInput = document.createElement('input');
        qtyInput.type = 'hidden';
        qtyInput.name = 'quantity';
        qtyInput.value = addQty;
        form.appendChild(qtyInput);
        
        document.body.appendChild(form);
        form.submit();
    }
}

function confirmDelete(id, name) {
    if (confirm(`⚠️ WARNING: Are you sure you want to delete "${name}"?\n\nThis action cannot be undone and will remove the product from the registry.`)) {
        window.location.href = `actions/delete_product.php?id=${id}`;
    }
}
</script>

<?php include 'includes/footer.php'; ?>
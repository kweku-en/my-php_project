<?php 
include 'includes/db.php'; 
include 'includes/header.php'; 

// BLOCK STAFF ACCESS
if ($_SESSION['role'] !== 'admin') {
    echo "<script>window.location.href='pos.php';</script>"; // Redirect staff to POS
    exit;
}


// 1. Fetch Today's Sales Total
$salesQuery = $conn->query("SELECT SUM(total_amount) as total FROM sales WHERE DATE(created_at) = CURDATE()");
$salesData = $salesQuery->fetch_assoc();
$todaySales = $salesData['total'] ?? 0;

// 2. Fetch Total Inventory Value (at Cost Price)
$valueQuery = $conn->query("SELECT SUM(cost_price * stock_quantity) as total FROM products");
$valueData = $valueQuery->fetch_assoc();
$inventoryVal = $valueData['total'] ?? 0;

// 3. Fetch Low Stock Count (Items above 0 but below threshold)
$lowStockQuery = $conn->query("SELECT COUNT(*) as total FROM products WHERE stock_quantity <= reorder_level AND stock_quantity > 0");
$lowStockData = $lowStockQuery->fetch_assoc();
$lowStockCount = $lowStockData['total'] ?? 0;

// 4. Fetch Out of Stock Count (Items at 0 or less)
$outOfStockQuery = $conn->query("SELECT COUNT(*) as total FROM products WHERE stock_quantity <= 0");
$outOfStockData = $outOfStockQuery->fetch_assoc();
$outOfStockCount = $outOfStockData['total'] ?? 0;

// 5. Fetch Critical Items for the Table (Limited to top 10 most urgent)
$criticalItems = $conn->query("SELECT p.*, c.category_name 
                               FROM products p 
                               LEFT JOIN categories c ON p.category_id = c.id 
                               WHERE p.stock_quantity <= p.reorder_level 
                               ORDER BY p.stock_quantity ASC 
                               LIMIT 10");
?>

<!-- 1. At-a-Glance Metrics -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <p class="text-sm text-gray-500 font-medium uppercase tracking-wider">Today's Sales</p>
        <h3 class="text-3xl font-black text-kwikTeal">GH₵ <?php echo number_format($todaySales, 2); ?></h3>
        <h3 id="stat-sales" class="...">GH₵ <?php echo number_format($todaySales, 2); ?></h3>
    </div>
    
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <p class="text-sm text-gray-500 font-medium uppercase tracking-wider">Stock Value (Cost)</p>
        <h3 class="text-3xl font-black text-kwikBlue">GH₵ <?php echo number_format($inventoryVal, 2); ?></h3>
        <h3 id="stat-inventory" class="...">GH₵ <?php echo number_format($inventoryVal, 2); ?></h3>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <p class="text-sm text-gray-500 font-medium uppercase tracking-wider">Low Stock Alert</p>
        <h3 class="text-3xl font-black text-kwikAmber"><?php echo $lowStockCount; ?> <span class="text-sm font-normal text-gray-400">Items</span></h3>
        <h3 id="stat-low-stock" class="..."><?php echo $lowStockCount; ?></h3>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <p class="text-sm text-gray-500 font-medium uppercase tracking-wider">Out of Stock</p>
        <h3 class="text-3xl font-black text-kwikRed"><?php echo $outOfStockCount; ?> <span class="text-sm font-normal text-gray-400">Items</span></h3>
        <h3 id="stat-out-of-stock" class="..."><?php echo $outOfStockCount; ?></h3>
    </div>
</div>

<!-- 2. Critical Stock Alerts (The Priority Table) -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50">
        <h3 class="font-bold text-gray-800 text-lg flex items-center gap-2">
            <span class="text-kwikRed">⚠️</span> Critical Stock Alerts
        </h3>
        <a href="inventory.php" class="text-kwikBlue text-sm font-bold hover:underline">Manage All Inventory →</a>
    </div>
    
    <table class="w-full text-left">
        <thead class="bg-white border-b uppercase text-[10px] font-black text-gray-400 tracking-widest">
            <tr>
                <th class="px-6 py-4">Product Name</th>
                <th class="px-6 py-4">Category</th>
                <th class="px-6 py-4 text-center">In Stock</th>
                <th class="px-6 py-4">Status</th>
                <th class="px-6 py-4 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 text-sm">
            <?php if($criticalItems->num_rows > 0): ?>
                <?php while($row = $criticalItems->fetch_assoc()): 
                    $isOut = $row['stock_quantity'] <= 0;
                ?>
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4">
                        <div class="font-bold text-gray-800"><?php echo $row['product_name']; ?></div>
                        <div class="text-[10px] text-gray-400 font-mono"><?php echo $row['barcode']; ?></div>
                    </td>
                    <td class="px-6 py-4 text-gray-500 font-medium"><?php echo $row['category_name']; ?></td>
                    <td class="px-6 py-4 text-center font-black <?php echo $isOut ? 'text-kwikRed' : 'text-kwikAmber'; ?>">
                        <?php echo $row['stock_quantity']; ?>
                    </td>
                    <td class="px-6 py-4">
                        <?php if($isOut): ?>
                            <span class="bg-red-100 text-kwikRed px-3 py-1 rounded-full text-[10px] font-black uppercase">Out of Stock</span>
                        <?php else: ?>
                            <span class="bg-orange-100 text-kwikAmber px-3 py-1 rounded-full text-[10px] font-black uppercase">Low Stock</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 text-right">
                        <a href="bulk_restock.php" class="bg-kwikBlue text-white px-3 py-1 rounded text-xs font-bold hover:bg-blue-700">Restock</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="p-20 text-center text-gray-400 italic">
                        ✅ Everything looks good! No stock alerts at the moment.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
function refreshDashboardStats() {
    fetch('actions/fetch_dashboard_stats.php')
        .then(response => response.json())
        .then(data => {
            // Update the numbers on the screen smoothly
            document.getElementById('stat-sales').innerText = "GH₵ " + data.todaySales;
            document.getElementById('stat-inventory').innerText = "GH₵ " + data.inventoryVal;
            document.getElementById('stat-low-stock').innerText = data.lowStockCount;
            document.getElementById('stat-out-of-stock').innerText = data.outOfStockCount;
            
            console.log("Dashboard Auto-Updated");
        })
        .catch(error => console.error('Error fetching stats:', error));
}

// Check for new sales every 5 seconds (5000 milliseconds)
setInterval(refreshDashboardStats, 5000);
</script>

<?php include 'includes/footer.php'; ?>
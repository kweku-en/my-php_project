<?php 
include 'includes/db.php';
include 'includes/helpers.php';
include 'includes/header.php'; 

// BLOCK STAFF ACCESS
if ($_SESSION['role'] !== 'admin') {
    echo "<script>window.location.href='pos.php';</script>";
    exit;
}

// 1. Fetch Stats
$today = date('Y-m-d');
$salesQuery = $conn->query("SELECT SUM(total_amount) as total FROM sales WHERE DATE(created_at) = '$today'");
$todaySales = $salesQuery->fetch_assoc()['total'] ?? 0;

$valueQuery = $conn->query("SELECT SUM(cost_price * stock_quantity) as total FROM products WHERE is_active = 1");
$inventoryVal = $valueQuery->fetch_assoc()['total'] ?? 0;

$lowStockQuery = $conn->query("SELECT COUNT(*) as total FROM products WHERE is_active = 1 AND stock_quantity <= reorder_level AND stock_quantity > 0");
$lowStockCount = $lowStockQuery->fetch_assoc()['total'] ?? 0;

$outOfStockQuery = $conn->query("SELECT COUNT(*) as total FROM products WHERE is_active = 1 AND stock_quantity <= 0");
$outOfStockCount = $outOfStockQuery->fetch_assoc()['total'] ?? 0;

// 2. Fetch Alerts (Seekable pointer for multiple uses)
$criticalItemsRes = $conn->query("SELECT p.*, c.category_name 
                               FROM products p 
                               LEFT JOIN categories c ON p.category_id = c.id 
                               WHERE p.is_active = 1 AND p.stock_quantity <= p.reorder_level 
                               ORDER BY p.stock_quantity ASC 
                               LIMIT 10");
$items = $criticalItemsRes->fetch_all(MYSQLI_ASSOC);
?>

<div class="space-y-6 md:space-y-10 animate-in fade-in duration-500">

    <!-- 1. RESPONSIVE METRICS GRID -->
    <!-- On mobile: 2 columns. On desktop: 4 columns. -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6">
        <div class="bg-white p-5 md:p-6 rounded-[1.5rem] md:rounded-[2rem] border border-gray-100 shadow-sm relative overflow-hidden">
            <div class="w-8 h-8 md:w-10 md:h-10 rounded-xl bg-emerald-50 text-kwikTeal flex items-center justify-center mb-2 md:mb-3"><i class="fa-solid fa-cash-register text-sm md:text-base"></i></div>
            <p class="text-[9px] md:text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Today's Sales</p>
            <h3 class="text-lg md:text-3xl font-black text-kwikTeal stat-val" id="stat-sales"><?php echo formatMoneyDisplay($todaySales); ?></h3>
            <div class="absolute -right-1 -bottom-1 opacity-10 text-kwikTeal md:text-3xl hidden md:block"><i class="fa-solid fa-chart-line"></i></div>
        </div>
        
        <div class="bg-white p-5 md:p-6 rounded-[1.5rem] md:rounded-[2rem] border border-gray-100 shadow-sm relative overflow-hidden">
            <div class="w-8 h-8 md:w-10 md:h-10 rounded-xl bg-blue-50 text-kwikBlue flex items-center justify-center mb-2 md:mb-3"><i class="fa-solid fa-warehouse text-sm md:text-base"></i></div>
            <p class="text-[9px] md:text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Current Stock Value</p>
            <h3 class="text-lg md:text-3xl font-black text-kwikBlue stat-val" id="stat-inventory"><?php echo formatMoneyDisplay($inventoryVal); ?></h3>
            <p class="text-[8px] md:text-[9px] text-gray-400 mt-1 hidden sm:block">At cost · live snapshot</p>
        </div>

        <div class="bg-white p-5 md:p-6 rounded-[1.5rem] md:rounded-[2rem] border border-gray-100 shadow-sm relative overflow-hidden">
            <div class="w-8 h-8 md:w-10 md:h-10 rounded-xl bg-amber-50 text-kwikAmber flex items-center justify-center mb-2 md:mb-3"><i class="fa-solid fa-triangle-exclamation text-sm md:text-base"></i></div>
            <p class="text-[9px] md:text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 text-kwikAmber">Low Stock</p>
            <h3 class="text-lg md:text-3xl font-black text-kwikAmber stat-val" id="stat-low-stock"><?php echo number_format($lowStockCount); ?></h3>
        </div>

        <div class="bg-white p-5 md:p-6 rounded-[1.5rem] md:rounded-[2rem] border border-gray-100 shadow-sm relative overflow-hidden">
            <div class="w-8 h-8 md:w-10 md:h-10 rounded-xl bg-red-50 text-kwikRed flex items-center justify-center mb-2 md:mb-3"><i class="fa-solid fa-box-open text-sm md:text-base"></i></div>
            <p class="text-[9px] md:text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 text-kwikRed">Out of Stock</p>
            <h3 class="text-lg md:text-3xl font-black text-kwikRed stat-val" id="stat-out-of-stock"><?php echo number_format($outOfStockCount); ?></h3>
        </div>
    </div>

    <!-- HEADER FOR ALERTS -->
    <div class="flex justify-between items-end px-2">
        <div>
            <h2 class="text-xl md:text-2xl font-black text-kwikDark tracking-tight">Stock Alerts</h2>
            <a href="inventory.php" class="text-[9px] md:text-xs font-bold text-kwikBlue uppercase tracking-[0.2em]">View All Inventory →</a>
        </div>
        <i class="fa-solid fa-triangle-exclamation text-kwikAmber mb-2 md:text-xl hidden md:block"></i>
    </div>

    <!-- 2. DESKTOP VIEW: Table (Hidden on Mobile) -->
    <div class="hidden md:block bg-white rounded-[2rem] border border-gray-100 shadow-sm overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-gray-50/50 text-[10px] font-black text-gray-400 uppercase tracking-widest">
                <tr>
                    <th class="px-8 py-5">Product Name</th>
                    <th class="px-8 py-5">Category</th>
                    <th class="px-8 py-5 text-center">In Stock</th>
                    <th class="px-8 py-5">Status</th>
                    <th class="px-8 py-5 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach($items as $row): 
                    $isOut = $row['stock_quantity'] <= 0;
                ?>
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-8 py-5">
                        <div class="font-bold text-gray-800"><?php echo $row['product_name']; ?></div>
                        <div class="text-[10px] text-gray-400 font-mono"><?php echo $row['barcode']; ?></div>
                    </td>
                    <td class="px-8 py-5 text-gray-400 font-medium"><?php echo $row['category_name']; ?></td>
                    <td class="px-8 py-5 text-center font-black <?php echo $isOut ? 'text-kwikRed' : 'text-kwikAmber'; ?>">
                        <?php echo $row['stock_quantity']; ?>
                    </td>
                    <td class="px-8 py-5">
                        <span class="<?php echo $isOut ? 'bg-red-50 text-kwikRed' : 'bg-orange-50 text-kwikAmber'; ?> px-3 py-1 rounded-full text-[10px] font-black uppercase">
                            <?php echo $isOut ? 'Out of Stock' : 'Low Stock'; ?>
                        </span>
                    </td>
                    <td class="px-8 py-5 text-right">
                        <a href="bulk_restock.php" class="bg-kwikBlue text-white px-4 py-2 rounded-xl text-xs font-bold shadow-lg shadow-blue-100">Restock</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- 3. MOBILE VIEW: App-Style Cards (Visible only on Mobile) -->
    <div class="md:hidden space-y-4">
        <?php if(count($items) > 0): ?>
            <?php foreach($items as $p): 
                $isOut = $p['stock_quantity'] <= 0;    
            ?>
            <div class="bg-white p-5 rounded-[2rem] border border-gray-100 shadow-sm flex items-center justify-between active:scale-95 transition-all">
                <div class="flex items-center gap-4 overflow-hidden">
                    <div class="w-14 h-14 rounded-2xl bg-gray-50 border border-gray-100 flex items-center justify-center shrink-0">
                         <img src="uploads/products/<?php echo $p['product_image']; ?>" class="w-full h-full object-cover rounded-2xl" onerror="this.src='assets/images/default.png'">
                    </div>
                    <div class="overflow-hidden">
                        <p class="font-black text-gray-800 text-sm truncate"><?php echo $p['product_name']; ?></p>
                        <p class="text-[9px] text-gray-400 uppercase tracking-widest font-bold"><?php echo $p['category_name']; ?></p>
                        <div class="mt-2 flex items-center gap-2">
                             <span class="<?php echo $isOut ? 'text-kwikRed' : 'text-kwikAmber'; ?> font-black text-xs"><?php echo $p['stock_quantity']; ?> in stock</span>
                             <span class="w-1 h-1 rounded-full bg-gray-200"></span>
                             <span class="<?php echo $isOut ? 'text-kwikRed' : 'text-kwikAmber'; ?> text-[9px] font-bold uppercase tracking-tighter"><?php echo $isOut ? 'Empty' : 'Alert'; ?></span>
                        </div>
                    </div>
                </div>
                <a href="bulk_restock.php" class="w-12 h-12 rounded-full bg-blue-50 text-kwikBlue flex items-center justify-center shadow-sm">
                    <i class="fa-solid fa-plus-circle text-xl"></i>
                </a>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="py-10 text-center text-gray-300">
                <i class="fa-solid fa-circle-check text-4xl opacity-20 block mb-2"></i>
                <p class="font-bold text-xs uppercase tracking-widest">Inventory is Healthy</p>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
// Refined Dashboard Stats Refresher
function refreshDashboardStats() {
    fetch('actions/fetch_dashboard_stats.php')
        .then(response => response.json())
        .then(data => {
            // Animates values briefly when they change
            updateVal('stat-sales', "GH₵ " + data.todaySales);
            updateVal('stat-inventory', "GH₵ " + data.inventoryVal);
            updateVal('stat-low-stock', data.lowStockCount);
            updateVal('stat-out-of-stock', data.outOfStockCount);
        })
        .catch(error => console.error('Error:', error));
}

function updateVal(id, newVal) {
    const el = document.getElementById(id);
    if(el && el.innerText !== newVal) {
        el.innerText = newVal;
        el.classList.add('animate-pulse');
        setTimeout(() => el.classList.remove('animate-pulse'), 1000);
    }
}

// Every 6 seconds check for sales
setInterval(refreshDashboardStats, 6000);
</script>

<?php include 'includes/footer.php'; ?>
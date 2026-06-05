<?php 
include 'includes/db.php'; 
include 'includes/header.php'; 

// 1. SECURITY: Only Admin can see this
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo "<script>window.location.href='pos.php';</script>";
    exit;
}

// 2. DATE FILTER LOGIC
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'today';
// Use a generic variable for the column so we don't have alias issues
$col = "sales.created_at"; 

if ($filter == 'week') {
    $date_query = "$col >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    $period_label = "Last 7 Days";
} elseif ($filter == 'month') {
    $date_query = "MONTH($col) = MONTH(CURRENT_DATE()) AND YEAR($col) = YEAR(CURRENT_DATE())";
    $period_label = "This Month (" . date('F') . ")";
} else {
    $date_query = "DATE($col) = CURDATE()";
    $period_label = "Today";
}

// 3. FETCH CORE METRICS
// Removed the alias 's' to prevent the "fetch_assoc on bool" error
$stats_query = "SELECT 
    COUNT(DISTINCT sales.id) as total_tx,
    SUM(sales.total_amount) as revenue,
    SUM((sale_items.unit_price - sale_items.cost_price) * sale_items.quantity) as profit 
    FROM sales 
    LEFT JOIN sale_items ON sales.id = sale_items.sale_id 
    WHERE $date_query";

$stats_res = $conn->query($stats_query);
if (!$stats_res) { die("Stats Query Failed: " . $conn->error); }
$stats = $stats_res->fetch_assoc();

$total_revenue = $stats['revenue'] ?? 0;
$net_profit = $stats['profit'] ?? 0;
$tx_count = $stats['total_tx'] ?? 0;
$margin_pct = ($total_revenue > 0) ? round(($net_profit / $total_revenue) * 100, 1) : 0;

// 4. STOCK VALUATION
$val_query = "SELECT 
    SUM(cost_price * stock_quantity) as total_cost, 
    SUM(selling_price * stock_quantity) as total_retail 
    FROM products WHERE is_active = 1";

$val_res = $conn->query($val_query);
if (!$val_res) { die("Valuation Query Failed: " . $conn->error); }
$val_data = $val_res->fetch_assoc();

$stock_at_cost = $val_data['total_cost'] ?? 0;
$stock_at_retail = $val_data['total_retail'] ?? 0;

// 5. BEST SELLERS
// Note: We reference 'sales.created_at' to match the $date_query
$best_sellers_query = "SELECT p.product_name, SUM(si.quantity) as sold, SUM(si.unit_price * si.quantity) as rev
    FROM sale_items si
    JOIN products p ON si.product_id = p.id
    JOIN sales ON si.sale_id = sales.id
    WHERE $date_query
    GROUP BY si.product_id 
    ORDER BY sold DESC 
    LIMIT 5";

$best_sellers = $conn->query($best_sellers_query);
if (!$best_sellers) { die("Best Sellers Query Failed: " . $conn->error); }
?>

<div class="max-w-6xl mx-auto pb-20">
    
    <!-- Header & Range Filter -->
    <div class="flex flex-col md:flex-row justify-between items-center mb-10 gap-4">
        <div>
            <h2 class="text-4xl font-black text-kwikDark tracking-tighter italic">Financial Intelligence</h2>
            <p class="text-gray-400 font-medium uppercase text-[10px] tracking-widest mt-1">
                Period: <span class="text-kwikBlue"><?php echo $period_label; ?></span>
            </p>
        </div>
        
        <div class="flex bg-white p-1 rounded-2xl shadow-sm border border-gray-100">
            <a href="?filter=today" class="px-6 py-2 rounded-xl text-xs font-bold transition-all <?php echo $filter == 'today' ? 'bg-kwikBlue text-white shadow-lg shadow-blue-100' : 'text-gray-400 hover:text-kwikBlue'; ?>">Today</a>
            <a href="?filter=week" class="px-6 py-2 rounded-xl text-xs font-bold transition-all <?php echo $filter == 'week' ? 'bg-kwikBlue text-white shadow-lg shadow-blue-100' : 'text-gray-400 hover:text-kwikBlue'; ?>">7 Days</a>
            <a href="?filter=month" class="px-6 py-2 rounded-xl text-xs font-bold transition-all <?php echo $filter == 'month' ? 'bg-kwikBlue text-white shadow-lg shadow-blue-100' : 'text-gray-400 hover:text-kwikBlue'; ?>">Month</a>
        </div>
    </div>

    <!-- Core Metrics Row -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-10">
        <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-50">
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Revenue</p>
            <h3 class="text-2xl font-black text-kwikDark italic">GH₵ <?php echo number_format($total_revenue, 2); ?></h3>
        </div>

        <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-50">
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Net Profit</p>
            <h3 class="text-2xl font-black text-kwikTeal italic">GH₵ <?php echo number_format($net_profit, 2); ?></h3>
        </div>

        <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-50">
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Transactions</p>
            <h3 class="text-2xl font-black text-purple-500 italic"><?php echo $tx_count; ?></h3>
        </div>

        <div class="bg-kwikDark p-6 rounded-[2rem] shadow-xl relative overflow-hidden">
            <p class="text-[10px] font-black text-gray-500 uppercase tracking-widest mb-2">Profit Margin</p>
            <h3 class="text-2xl font-black text-white italic"><?php echo $margin_pct; ?>%</h3>
            <div class="absolute right-[-10px] bottom-[-10px] text-5xl text-white/5"><i class="fa-solid fa-chart-pie"></i></div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- LEFT: Stock & Health -->
        <div class="lg:col-span-1 space-y-8">
            
            <!-- Valuation Card -->
            <div class="bg-white p-8 rounded-[2.5rem] shadow-sm border border-gray-50">
                <h4 class="font-black text-kwikDark uppercase text-[10px] tracking-[0.2em] mb-6 flex items-center gap-2">
                    <i class="fa-solid fa-vault text-kwikBlue"></i> Stock Valuation
                </h4>
                <div class="space-y-6">
                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase mb-1">Capital (at Cost)</p>
                        <h5 class="text-2xl font-black text-kwikBlue italic">GH₵ <?php echo number_format($stock_at_cost, 2); ?></h5>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase mb-1">Potential (at Retail)</p>
                        <h5 class="text-2xl font-black text-kwikTeal italic">GH₵ <?php echo number_format($stock_at_retail, 2); ?></h5>
                    </div>
                </div>
            </div>

            <!-- Health Card (Visual from Report 1) -->
            <div class="bg-white p-8 rounded-[2.5rem] shadow-sm border border-gray-50">
                <h4 class="font-black text-kwikDark uppercase text-[10px] tracking-[0.2em] mb-6">Inventory Health</h4>
                <?php
                    $total_items = $conn->query("SELECT COUNT(*) as total FROM products WHERE is_active=1")->fetch_assoc()['total'];
                    $low_items = $conn->query("SELECT COUNT(*) as total FROM products WHERE is_active=1 AND stock_quantity <= reorder_level AND stock_quantity > 0")->fetch_assoc()['total'];
                    $out_items = $conn->query("SELECT COUNT(*) as total FROM products WHERE is_active=1 AND stock_quantity <= 0")->fetch_assoc()['total'];
                    $healthy_items = $total_items - $low_items - $out_items;

                    function getPct($val, $total) { return ($total > 0) ? ($val / $total) * 100 : 0; }
                ?>
                <div class="space-y-5">
                    <div>
                        <div class="flex justify-between text-[10px] font-black mb-2">
                            <span class="text-gray-400 uppercase">Healthy</span>
                            <span class="text-kwikTeal"><?php echo $healthy_items; ?></span>
                        </div>
                        <div class="w-full bg-gray-50 h-2 rounded-full overflow-hidden">
                            <div class="bg-kwikTeal h-full" style="width: <?php echo getPct($healthy_items, $total_items); ?>%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-[10px] font-black mb-2">
                            <span class="text-gray-400 uppercase">Low Stock</span>
                            <span class="text-kwikAmber"><?php echo $low_items; ?></span>
                        </div>
                        <div class="w-full bg-gray-50 h-2 rounded-full overflow-hidden">
                            <div class="bg-kwikAmber h-full" style="width: <?php echo getPct($low_items, $total_items); ?>%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-[10px] font-black mb-2">
                            <span class="text-gray-400 uppercase">Out of Stock</span>
                            <span class="text-kwikRed"><?php echo $out_items; ?></span>
                        </div>
                        <div class="w-full bg-gray-50 h-2 rounded-full overflow-hidden">
                            <div class="bg-kwikRed h-full" style="width: <?php echo getPct($out_items, $total_items); ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT: Best Sellers Table -->
        <div class="lg:col-span-2 bg-white rounded-[2.5rem] shadow-sm border border-gray-50 overflow-hidden">
            <div class="p-8 border-b border-gray-50 flex justify-between items-center bg-gray-50/30">
                <h4 class="font-black text-kwikDark uppercase text-[10px] tracking-[0.2em]">🔥 Performance Rankings</h4>
                <span class="text-[10px] font-bold text-gray-400 italic">Sorted by volume</span>
            </div>
            <table class="w-full text-left">
                <thead class="bg-white border-b border-gray-50">
                    <tr class="text-[9px] font-black text-gray-300 uppercase tracking-widest">
                        <th class="px-8 py-4">Product Name</th>
                        <th class="px-8 py-4 text-center">Qty Sold</th>
                        <th class="px-8 py-4 text-right">Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php while($item = $best_sellers->fetch_assoc()): ?>
                    <tr class="hover:bg-blue-50/50 transition-colors group">
                        <td class="px-8 py-5 font-bold text-gray-700 group-hover:text-kwikBlue transition-colors italic"><?php echo $item['product_name']; ?></td>
                        <td class="px-8 py-5 text-center">
                            <span class="bg-gray-100 text-kwikBlue font-black text-[10px] px-3 py-1 rounded-lg"><?php echo $item['sold']; ?></span>
                        </td>
                        <td class="px-8 py-5 text-right font-black text-kwikDark">GH₵ <?php echo number_format($item['rev'], 2); ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if($best_sellers->num_rows == 0): ?>
                    <tr><td colspan="3" class="py-24 text-center text-gray-300 italic">No sales recorded for this timeframe.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ACTIONABLE TIP (Merged from Report 1) -->
    <div class="mt-10 p-6 bg-blue-50 rounded-[2rem] border border-blue-100 flex items-center gap-6">
        <div class="w-12 h-12 rounded-2xl bg-kwikBlue text-white flex items-center justify-center shrink-0 shadow-lg shadow-blue-200">
            <i class="fa-solid fa-lightbulb text-xl"></i>
        </div>
        <div>
            <h5 class="text-sm font-black text-kwikBlue uppercase tracking-widest">Business Intelligence Tip</h5>
            <p class="text-xs text-blue-700/70 mt-1 leading-relaxed">
                <?php if($out_items > 0): ?>
                    You currently have <strong><?php echo $out_items; ?> items</strong> out of stock. Restocking these could potentially unlock <strong>GH₵ <?php echo number_format($stock_at_retail - $stock_at_cost, 2); ?></strong> in missing profit.
                <?php else: ?>
                    Your current margin is <strong><?php echo $margin_pct; ?>%</strong>. To increase profit without raising prices, try negotiating lower cost prices with your primary suppliers.
                <?php endif; ?>
            </p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
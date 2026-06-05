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
$date_query = "DATE(created_at) = CURDATE()"; // Default: Today
$period_label = "Today";

if ($filter == 'week') {
    $date_query = "created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    $period_label = "Last 7 Days";
} elseif ($filter == 'month') {
    $date_query = "MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())";
    $period_label = "This Month (" . date('F') . ")";
}

// 3. FETCH METRICS
// Revenue
$revenue_res = $conn->query("SELECT SUM(total_amount) as total FROM sales WHERE $date_query")->fetch_assoc();
$total_revenue = $revenue_res['total'] ?? 0;

// Net Profit (Based on snapshot cost_price in sale_items)
$profit_res = $conn->query("SELECT SUM((si.unit_price - si.cost_price) * si.quantity) as profit 
                             FROM sale_items si 
                             JOIN sales s ON si.sale_id = s.id 
                             WHERE $date_query")->fetch_assoc();
$net_profit = $profit_res['profit'] ?? 0;

// Transaction Count
$count_res = $conn->query("SELECT COUNT(id) as total_tx FROM sales WHERE $date_query")->fetch_assoc();
$tx_count = $count_res['total_tx'] ?? 0;

// Stock Valuation (Global - ignoring date filter)
$val_res = $conn->query("SELECT SUM(cost_price * stock_quantity) as total_cost, 
                                 SUM(selling_price * stock_quantity) as total_retail 
                          FROM products WHERE is_active = 1")->fetch_assoc();
$stock_at_cost = $val_res['total_cost'] ?? 0;
$potential_revenue = $val_res['total_retail'] ?? 0;

// Best Sellers
$best_sellers = $conn->query("SELECT p.product_name, SUM(si.quantity) as sold, SUM(si.unit_price * si.quantity) as rev
                              FROM sale_items si
                              JOIN products p ON si.product_id = p.id
                              JOIN sales s ON si.sale_id = s.id
                              WHERE $date_query
                              GROUP BY si.product_id ORDER BY sold DESC LIMIT 5");
?>

<div class="max-w-6xl mx-auto pb-20">
    <!-- Header & Range Filter -->
    <div class="flex flex-col md:flex-row justify-between items-center mb-10 gap-4">
        <div>
            <h2 class="text-4xl font-black text-kwikDark tracking-tighter italic">Financial Intelligence</h2>
            <p class="text-gray-400 font-medium uppercase text-[10px] tracking-widest mt-1">Viewing Performance for: <span class="text-kwikBlue"><?php echo $period_label; ?></span></p>
        </div>
        
        <div class="flex bg-white p-1 rounded-2xl shadow-sm border border-gray-100">
            <a href="?filter=today" class="px-6 py-2 rounded-xl text-xs font-bold transition-all <?php echo $filter == 'today' ? 'bg-kwikBlue text-white shadow-lg shadow-blue-100' : 'text-gray-400 hover:text-kwikBlue'; ?>">Today</a>
            <a href="?filter=week" class="px-6 py-2 rounded-xl text-xs font-bold transition-all <?php echo $filter == 'week' ? 'bg-kwikBlue text-white shadow-lg shadow-blue-100' : 'text-gray-400 hover:text-kwikBlue'; ?>">7 Days</a>
            <a href="?filter=month" class="px-6 py-2 rounded-xl text-xs font-bold transition-all <?php echo $filter == 'month' ? 'bg-kwikBlue text-white shadow-lg shadow-blue-100' : 'text-gray-400 hover:text-kwikBlue'; ?>">Month</a>
        </div>
    </div>

    <!-- Top Core Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-10">
        <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-50 flex flex-col justify-between">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-kwikBlue flex items-center justify-center mb-4"><i class="fa-solid fa-money-bill-trend-up"></i></div>
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Gross Revenue</p>
            <h3 class="text-2xl font-black text-kwikDark">GH₵ <?php echo number_format($total_revenue, 2); ?></h3>
        </div>

        <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-50 flex flex-col justify-between">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-kwikTeal flex items-center justify-center mb-4"><i class="fa-solid fa-hand-holding-dollar"></i></div>
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Net Profit</p>
            <h3 class="text-2xl font-black text-kwikTeal">GH₵ <?php echo number_format($net_profit, 2); ?></h3>
        </div>

        <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-50 flex flex-col justify-between">
            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-500 flex items-center justify-center mb-4"><i class="fa-solid fa-receipt"></i></div>
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Transactions</p>
            <h3 class="text-2xl font-black text-kwikDark"><?php echo $tx_count; ?></h3>
        </div>

        <div class="bg-kwikDark p-6 rounded-[2rem] shadow-xl flex flex-col justify-between relative overflow-hidden">
            <div class="w-10 h-10 rounded-xl bg-white/10 text-white flex items-center justify-center mb-4"><i class="fa-solid fa-percent"></i></div>
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Margin %</p>
            <h3 class="text-2xl font-black text-white"><?php echo $total_revenue > 0 ? round(($net_profit/$total_revenue)*100, 1) : 0; ?>%</h3>
            <div class="absolute bottom-[-10px] right-[-10px] text-6xl text-white/5"><i class="fa-solid fa-chart-area"></i></div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Stock Valuation -->
        <div class="lg:col-span-1 bg-white p-8 rounded-[2.5rem] shadow-sm border border-gray-50">
            <h4 class="font-black text-kwikDark uppercase text-xs tracking-widest mb-8 flex items-center gap-2">
                <i class="fa-solid fa-warehouse text-kwikBlue"></i> Stock Valuation
            </h4>
            
            <div class="space-y-8">
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase mb-1">Capital Invested (Cost)</p>
                    <h5 class="text-2xl font-black text-kwikBlue italic">GH₵ <?php echo number_format($stock_at_cost, 2); ?></h5>
                    <p class="text-[9px] text-gray-400 mt-1 italic">Money spent on current active stock</p>
                </div>
                
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase mb-1">Expected Retail Value</p>
                    <h5 class="text-2xl font-black text-kwikTeal italic">GH₵ <?php echo number_format($potential_revenue, 2); ?></h5>
                    <p class="text-[9px] text-gray-400 mt-1 italic">Projected total if all stock sells</p>
                </div>

                <div class="pt-6 border-t border-gray-50">
                    <p class="text-[10px] font-bold text-gray-400 uppercase mb-1">Projected Total Profit</p>
                    <h5 class="text-xl font-bold text-kwikDark tracking-tight">GH₵ <?php echo number_format($potential_revenue - $stock_at_cost, 2); ?></h5>
                </div>
            </div>
        </div>

        <!-- Best Sellers -->
        <div class="lg:col-span-2 bg-white rounded-[2.5rem] shadow-sm border border-gray-50 overflow-hidden">
            <div class="p-8 border-b border-gray-50 bg-gray-50/30 flex justify-between items-center">
                <h4 class="font-black text-kwikDark uppercase text-xs tracking-widest">🔥 Top 5 Best Sellers</h4>
                <i class="fa-solid fa-fire-flame-curved text-orange-500 animate-pulse"></i>
            </div>
            <table class="w-full text-left">
                <thead class="bg-white">
                    <tr class="text-[10px] font-black text-gray-300 uppercase tracking-widest">
                        <th class="px-8 py-4">Product Name</th>
                        <th class="px-8 py-4 text-center">Volume</th>
                        <th class="px-8 py-4 text-right">Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php while($item = $best_sellers->fetch_assoc()): ?>
                    <tr class="hover:bg-blue-50/30 transition-colors">
                        <td class="px-8 py-5 font-bold text-gray-700"><?php echo $item['product_name']; ?></td>
                        <td class="px-8 py-5 text-center">
                            <span class="bg-gray-100 text-kwikBlue font-black text-[10px] px-3 py-1 rounded-full"><?php echo $item['sold']; ?> Sold</span>
                        </td>
                        <td class="px-8 py-5 text-right font-black text-kwikDark italic">GH₵ <?php echo number_format($item['rev'], 2); ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if($best_sellers->num_rows == 0): ?>
                    <tr><td colspan="3" class="py-20 text-center text-gray-300 italic">No sales data for this period.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
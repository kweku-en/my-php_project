<?php 
include 'includes/db.php';
include 'includes/helpers.php';
include 'includes/header.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo "<script>window.location.href='pos.php';</script>";
    exit;
}

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'today';

if ($filter === 'week') {
    $date_where = "s.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    $period_label = "Last 7 Days";
} elseif ($filter === 'month') {
    $date_where = "MONTH(s.created_at) = MONTH(CURRENT_DATE()) AND YEAR(s.created_at) = YEAR(CURRENT_DATE())";
    $period_label = "This Month (" . date('F') . ")";
} else {
    $date_where = "DATE(s.created_at) = CURDATE()";
    $period_label = "Today";
}

$metrics = fetchSalesMetrics($conn, $date_where);
$total_revenue = $metrics['revenue'];
$net_profit = $metrics['profit'];
$tx_count = $metrics['tx_count'];
$margin_pct = $metrics['margin_pct'];

$val_res = $conn->query("SELECT COALESCE(SUM(cost_price * stock_quantity), 0) as total_cost, 
                                 COALESCE(SUM(selling_price * stock_quantity), 0) as total_retail 
                          FROM products WHERE is_active = 1");
$val_data = $val_res ? $val_res->fetch_assoc() : ['total_cost' => 0, 'total_retail' => 0];
$stock_at_cost = (float) ($val_data['total_cost'] ?? 0);
$potential_revenue = (float) ($val_data['total_retail'] ?? 0);

$best_sellers_res = $conn->query("SELECT p.product_name, SUM(si.quantity) as sold, SUM(si.unit_price * si.quantity) as rev
                              FROM sale_items si
                              JOIN products p ON si.product_id = p.id
                              JOIN sales s ON si.sale_id = s.id
                              WHERE $date_where
                              GROUP BY si.product_id ORDER BY sold DESC LIMIT 5");
$best_sellers = [];
if ($best_sellers_res) {
    while ($row = $best_sellers_res->fetch_assoc()) {
        $best_sellers[] = $row;
    }
}
?>

<div class="report-page-wrap max-w-6xl mx-auto pb-24 px-2 sm:px-4 lg:px-0">

    <!-- Header & filter tabs -->
    <div class="flex flex-col gap-4 mb-6 md:mb-8">
        <div class="flex items-start gap-3">
            <div class="w-11 h-11 md:w-12 md:h-12 rounded-2xl bg-kwikBlue text-white flex items-center justify-center shadow-lg shadow-blue-100 shrink-0">
                <i class="fa-solid fa-chart-pie text-base md:text-lg"></i>
            </div>
            <div class="min-w-0">
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-black text-kwikDark tracking-tighter leading-tight">Financial Intelligence</h2>
                <p class="text-gray-400 font-medium uppercase text-[10px] tracking-widest mt-1">
                    Viewing: <span class="text-kwikBlue font-black"><?php echo $period_label; ?></span>
                </p>
            </div>
        </div>

        <div class="overflow-x-auto -mx-2 px-2 scrollbar-hide">
            <div class="flex bg-white p-1 rounded-2xl shadow-sm border border-gray-100 w-max min-w-full sm:w-auto sm:min-w-0">
                <a href="?filter=today" class="filter-tab flex-1 sm:flex-none justify-center <?php echo $filter === 'today' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-sun"></i> Today
                </a>
                <a href="?filter=week" class="filter-tab flex-1 sm:flex-none justify-center <?php echo $filter === 'week' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-calendar-week"></i> 7 Days
                </a>
                <a href="?filter=month" class="filter-tab flex-1 sm:flex-none justify-center <?php echo $filter === 'month' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-calendar"></i> Month
                </a>
            </div>
        </div>
    </div>

    <!-- Core metrics: 2-col mobile, 4-col desktop -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5 mb-6 md:mb-8">
        <div class="report-card card-d1 bg-white p-4 sm:p-6 rounded-[1.25rem] sm:rounded-[2rem] shadow-sm border border-gray-50">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-blue-50 text-kwikBlue flex items-center justify-center mb-3">
                <i class="fa-solid fa-money-bill-trend-up text-sm"></i>
            </div>
            <p class="text-[9px] sm:text-[10px] font-black text-gray-400 uppercase tracking-widest">Gross Revenue</p>
            <h3 class="report-metric-value text-lg sm:text-2xl font-black text-kwikDark mt-1 leading-tight"><?php echo formatMoneyDisplay($total_revenue); ?></h3>
        </div>

        <div class="report-card card-d2 bg-white p-4 sm:p-6 rounded-[1.25rem] sm:rounded-[2rem] shadow-sm border border-gray-50">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-emerald-50 text-kwikTeal flex items-center justify-center mb-3">
                <i class="fa-solid fa-hand-holding-dollar text-sm"></i>
            </div>
            <p class="text-[9px] sm:text-[10px] font-black text-gray-400 uppercase tracking-widest">Net Profit</p>
            <h3 class="report-metric-value text-lg sm:text-2xl font-black text-kwikTeal mt-1 leading-tight"><?php echo formatMoneyDisplay($net_profit); ?></h3>
        </div>

        <div class="report-card card-d3 bg-white p-4 sm:p-6 rounded-[1.25rem] sm:rounded-[2rem] shadow-sm border border-gray-50">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-purple-50 text-purple-500 flex items-center justify-center mb-3">
                <i class="fa-solid fa-receipt text-sm"></i>
            </div>
            <p class="text-[9px] sm:text-[10px] font-black text-gray-400 uppercase tracking-widest">Transactions</p>
            <h3 class="report-metric-value text-lg sm:text-2xl font-black text-kwikDark mt-1"><?php echo number_format($tx_count); ?></h3>
        </div>

        <div class="report-card card-d4 bg-kwikDark p-4 sm:p-6 rounded-[1.25rem] sm:rounded-[2rem] shadow-xl relative overflow-hidden col-span-2 lg:col-span-1">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white/10 text-white flex items-center justify-center mb-3">
                <i class="fa-solid fa-percent text-sm"></i>
            </div>
            <p class="text-[9px] sm:text-[10px] font-black text-gray-500 uppercase tracking-widest">Margin %</p>
            <h3 class="report-metric-value text-lg sm:text-2xl font-black text-white mt-1"><?php echo number_format($margin_pct, 1); ?>%</h3>
            <div class="absolute bottom-[-8px] right-[-8px] text-5xl text-white/5 pointer-events-none"><i class="fa-solid fa-chart-area"></i></div>
        </div>
    </div>

    <!-- Stock + Best Sellers -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-8">

        <!-- Stock Valuation -->
        <div class="report-card card-d5 bg-white p-5 sm:p-8 rounded-[1.5rem] sm:rounded-[2.5rem] shadow-sm border border-gray-50">
            <h4 class="font-black text-kwikDark uppercase text-[10px] tracking-widest mb-5 sm:mb-8 flex items-center gap-2">
                <i class="fa-solid fa-warehouse text-kwikBlue"></i> Stock Valuation
            </h4>
            <div class="space-y-5 sm:space-y-8">
                <div class="p-4 rounded-2xl bg-blue-50/50 border border-blue-50">
                    <p class="text-[10px] font-bold text-gray-400 uppercase mb-1">Capital Invested</p>
                    <h5 class="text-xl sm:text-2xl font-black text-kwikBlue"><?php echo formatMoneyDisplay($stock_at_cost); ?></h5>
                    <p class="text-[9px] text-gray-400 mt-1 italic">At cost · live snapshot</p>
                </div>
                <div class="p-4 rounded-2xl bg-emerald-50/50 border border-emerald-50">
                    <p class="text-[10px] font-bold text-gray-400 uppercase mb-1">Expected Retail Value</p>
                    <h5 class="text-xl sm:text-2xl font-black text-kwikTeal"><?php echo formatMoneyDisplay($potential_revenue); ?></h5>
                    <p class="text-[9px] text-gray-400 mt-1 italic">If all stock sells at shelf price</p>
                </div>
                <div class="pt-4 border-t border-gray-100">
                    <p class="text-[10px] font-bold text-gray-400 uppercase mb-1">Projected Profit</p>
                    <h5 class="text-lg sm:text-xl font-bold text-kwikDark"><?php echo formatMoneyDisplay($potential_revenue - $stock_at_cost); ?></h5>
                </div>
            </div>
        </div>

        <!-- Best Sellers -->
        <div class="report-card card-d6 lg:col-span-2 bg-white rounded-[1.5rem] sm:rounded-[2.5rem] shadow-sm border border-gray-50 overflow-hidden">
            <div class="px-4 sm:px-8 py-4 sm:py-6 border-b border-gray-50 bg-gray-50/30 flex justify-between items-center">
                <h4 class="font-black text-kwikDark uppercase text-[10px] tracking-widest flex items-center gap-2">
                    <i class="fa-solid fa-fire-flame-curved text-orange-500"></i> Top 5 Best Sellers
                </h4>
                <span class="text-[9px] font-bold text-gray-400 hidden sm:inline"><?php echo $period_label; ?></span>
            </div>

            <?php if (empty($best_sellers)): ?>
                <div class="py-16 text-center text-gray-300 italic text-sm">No sales data for this period.</div>
            <?php else: ?>

            <!-- Desktop table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-white">
                        <tr class="text-[10px] font-black text-gray-300 uppercase tracking-widest">
                            <th class="px-8 py-4">#</th>
                            <th class="px-8 py-4">Product Name</th>
                            <th class="px-8 py-4 text-center">Volume</th>
                            <th class="px-8 py-4 text-right">Revenue</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php foreach ($best_sellers as $i => $item): ?>
                        <tr class="bs-row">
                            <td class="px-8 py-5 text-gray-300 font-black text-sm"><?php echo $i + 1; ?></td>
                            <td class="px-8 py-5 font-bold text-gray-700"><?php echo htmlspecialchars($item['product_name']); ?></td>
                            <td class="px-8 py-5 text-center">
                                <span class="bg-blue-50 text-kwikBlue font-black text-[10px] px-3 py-1 rounded-full"><?php echo number_format($item['sold']); ?> Sold</span>
                            </td>
                            <td class="px-8 py-5 text-right font-black text-kwikDark"><?php echo formatMoneyDisplay($item['rev']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile cards -->
            <div class="md:hidden divide-y divide-gray-50">
                <?php foreach ($best_sellers as $i => $item): ?>
                <div class="bs-mobile-card flex items-center gap-4 px-4 py-4">
                    <div class="w-9 h-9 rounded-xl bg-kwikBlue text-white flex items-center justify-center font-black text-sm shrink-0 shadow-md shadow-blue-100">
                        <?php echo $i + 1; ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-bold text-gray-800 text-sm leading-tight truncate"><?php echo htmlspecialchars($item['product_name']); ?></p>
                        <span class="inline-block mt-1 bg-blue-50 text-kwikBlue font-black text-[9px] px-2 py-0.5 rounded-lg"><?php echo number_format($item['sold']); ?> sold</span>
                    </div>
                    <div class="text-right shrink-0">
                        <p class="font-black text-kwikDark text-sm"><?php echo formatMoneyDisplay($item['rev']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

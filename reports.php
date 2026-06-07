<?php 
include 'includes/db.php';
include 'includes/helpers.php';
include 'includes/header.php'; 

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo "<script>window.location.href='pos.php';</script>";
    exit;
}

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'today';
$compare = isset($_GET['compare']) && $_GET['compare'] === '1';

if ($filter === 'week') {
    $current_where = "s.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    $compare_where = "s.created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY) AND s.created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)";
    $period_label = "Last 7 Days";
    $compare_label = "Previous 7 Days";
} elseif ($filter === 'month') {
    $current_where = "MONTH(s.created_at) = MONTH(CURRENT_DATE()) AND YEAR(s.created_at) = YEAR(CURRENT_DATE())";
    $compare_where = "MONTH(s.created_at) = MONTH(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH)) AND YEAR(s.created_at) = YEAR(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH))";
    $period_label = "This Month (" . date('F') . ")";
    $compare_label = "Last Month";
} else {
    $current_where = "DATE(s.created_at) = CURDATE()";
    $compare_where = "DATE(s.created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
    $period_label = "Today";
    $compare_label = "Yesterday";
}

$current = fetchSalesMetrics($conn, $current_where);
$comparison = $compare ? fetchSalesMetrics($conn, $compare_where) : null;

$rev_change = $compare ? calcChangePct($current['revenue'], $comparison['revenue']) : 0;
$profit_change = $compare ? calcChangePct($current['profit'], $comparison['profit']) : 0;
$tx_change = $compare ? calcChangePct($current['tx_count'], $comparison['tx_count']) : 0;

$val_res = $conn->query("SELECT 
    COALESCE(SUM(cost_price * stock_quantity), 0) as total_cost, 
    COALESCE(SUM(selling_price * stock_quantity), 0) as total_retail 
    FROM products WHERE is_active = 1");
$val_data = $val_res ? $val_res->fetch_assoc() : ['total_cost' => 0, 'total_retail' => 0];
$stock_at_cost = (float) ($val_data['total_cost'] ?? 0);
$stock_at_retail = (float) ($val_data['total_retail'] ?? 0);

$best_sellers = $conn->query("SELECT p.product_name, SUM(si.quantity) as sold, SUM(si.unit_price * si.quantity) as rev
    FROM sale_items si
    JOIN products p ON si.product_id = p.id
    JOIN sales s ON si.sale_id = s.id
    WHERE $current_where
    GROUP BY si.product_id 
    ORDER BY sold DESC 
    LIMIT 5");

$total_items = $conn->query("SELECT COUNT(*) as total FROM products WHERE is_active=1")->fetch_assoc()['total'] ?? 0;
$low_items = $conn->query("SELECT COUNT(*) as total FROM products WHERE is_active=1 AND stock_quantity <= reorder_level AND stock_quantity > 0")->fetch_assoc()['total'] ?? 0;
$out_items = $conn->query("SELECT COUNT(*) as total FROM products WHERE is_active=1 AND stock_quantity <= 0")->fetch_assoc()['total'] ?? 0;
$healthy_items = $total_items - $low_items - $out_items;

function getPct($val, $total) { return ($total > 0) ? ($val / $total) * 100 : 0; }

function buildFilterUrl($filter, $compare) {
    $url = "?filter=$filter";
    if ($compare) $url .= "&compare=1";
    return $url;
}
?>

<div class="max-w-6xl mx-auto px-4 lg:px-0 pb-20">

    <!-- Header -->
    <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center mb-8 gap-6">
        <div>
            <div class="flex items-center gap-3 mb-2">
                <div class="w-12 h-12 rounded-2xl bg-kwikBlue text-white flex items-center justify-center shadow-lg shadow-blue-100">
                    <i class="fa-solid fa-chart-pie text-xl"></i>
                </div>
                <div>
                    <h2 class="text-3xl lg:text-4xl font-black text-kwikDark tracking-tighter">Financial Intelligence</h2>
                    <p class="text-gray-400 font-medium text-[10px] uppercase tracking-widest mt-0.5">
                        Sales Period: <span class="text-kwikBlue font-black"><?php echo $period_label; ?></span>
                    </p>
                </div>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full lg:w-auto">
            <div class="flex bg-white p-1 rounded-2xl shadow-sm border border-gray-100">
                <a href="<?php echo buildFilterUrl('today', $compare); ?>" class="px-5 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2 <?php echo $filter === 'today' ? 'bg-kwikBlue text-white shadow-lg shadow-blue-100' : 'text-gray-400 hover:text-kwikBlue'; ?>">
                    <i class="fa-solid fa-sun"></i> Today
                </a>
                <a href="<?php echo buildFilterUrl('week', $compare); ?>" class="px-5 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2 <?php echo $filter === 'week' ? 'bg-kwikBlue text-white shadow-lg shadow-blue-100' : 'text-gray-400 hover:text-kwikBlue'; ?>">
                    <i class="fa-solid fa-calendar-week"></i> 7 Days
                </a>
                <a href="<?php echo buildFilterUrl('month', $compare); ?>" class="px-5 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2 <?php echo $filter === 'month' ? 'bg-kwikBlue text-white shadow-lg shadow-blue-100' : 'text-gray-400 hover:text-kwikBlue'; ?>">
                    <i class="fa-solid fa-calendar"></i> Month
                </a>
            </div>

            <a href="<?php echo buildFilterUrl($filter, !$compare); ?>"
               class="flex items-center justify-center gap-3 px-5 py-3 rounded-2xl border transition-all font-bold text-xs uppercase tracking-wider <?php echo $compare ? 'bg-kwikDark text-white border-kwikDark shadow-lg' : 'bg-white text-gray-500 border-gray-100 hover:border-kwikBlue hover:text-kwikBlue'; ?>">
                <i class="fa-solid fa-code-compare"></i>
                <?php if ($filter === 'week'): ?>
                    <?php echo $compare ? 'Comparing Weeks' : 'Compare vs Last Week'; ?>
                <?php elseif ($filter === 'month'): ?>
                    <?php echo $compare ? 'Comparing Months' : 'Compare vs Last Month'; ?>
                <?php else: ?>
                    <?php echo $compare ? 'Comparing Days' : 'Compare vs Yesterday'; ?>
                <?php endif; ?>
            </a>
        </div>
    </div>

    <!-- Sales Performance -->
    <div class="mb-4 flex items-center gap-2">
        <i class="fa-solid fa-cash-register text-kwikBlue"></i>
        <h3 class="text-sm font-black text-kwikDark uppercase tracking-[0.2em]">Sales Performance</h3>
        <span class="text-[10px] font-bold text-gray-400">— <?php echo $period_label; ?></span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 lg:gap-5 mb-10">
        <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-50 relative overflow-hidden">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-kwikBlue flex items-center justify-center mb-4"><i class="fa-solid fa-sack-dollar"></i></div>
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Revenue</p>
            <h3 class="text-2xl font-black text-kwikDark"><?php echo formatMoneyDisplay($current['revenue']); ?></h3>
            <?php if ($compare): ?><div class="mt-2"><?php echo renderChangeBadge($rev_change); ?></div><?php endif; ?>
        </div>

        <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-50 relative overflow-hidden">
            <div class="w-10 h-10 rounded-xl bg-orange-50 text-kwikAmber flex items-center justify-center mb-4"><i class="fa-solid fa-boxes-stacked"></i></div>
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Cost of Goods</p>
            <h3 class="text-2xl font-black text-kwikAmber"><?php echo formatMoneyDisplay($current['cogs']); ?></h3>
            <p class="text-[9px] text-gray-400 mt-2 italic">Total product cost sold</p>
        </div>

        <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-50 relative overflow-hidden">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-kwikTeal flex items-center justify-center mb-4"><i class="fa-solid fa-hand-holding-dollar"></i></div>
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Net Profit</p>
            <h3 class="text-2xl font-black text-kwikTeal"><?php echo formatMoneyDisplay($current['profit']); ?></h3>
            <p class="text-[9px] text-gray-400 mt-2 italic">Revenue − COGS</p>
            <?php if ($compare): ?><div class="mt-1"><?php echo renderChangeBadge($profit_change); ?></div><?php endif; ?>
        </div>

        <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-50 relative overflow-hidden">
            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-500 flex items-center justify-center mb-4"><i class="fa-solid fa-receipt"></i></div>
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Transactions</p>
            <h3 class="text-2xl font-black text-purple-500"><?php echo number_format($current['tx_count']); ?></h3>
            <?php if ($compare): ?><div class="mt-2"><?php echo renderChangeBadge($tx_change); ?></div><?php endif; ?>
        </div>

        <div class="bg-kwikDark p-6 rounded-[2rem] shadow-xl relative overflow-hidden">
            <div class="w-10 h-10 rounded-xl bg-white/10 text-white flex items-center justify-center mb-4"><i class="fa-solid fa-percent"></i></div>
            <p class="text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">Profit Margin</p>
            <h3 class="text-2xl font-black text-white"><?php echo number_format($current['margin_pct'], 1); ?>%</h3>
            <div class="absolute right-[-10px] bottom-[-10px] text-5xl text-white/5"><i class="fa-solid fa-chart-pie"></i></div>
        </div>
    </div>

    <?php if ($compare && $comparison): ?>
    <div class="mb-10 bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-100 rounded-[2rem] p-6 lg:p-8">
        <div class="flex items-center gap-2 mb-6">
            <i class="fa-solid fa-arrows-left-right text-kwikBlue"></i>
            <h4 class="text-sm font-black text-kwikDark uppercase tracking-[0.2em]">Period Comparison</h4>
            <span class="text-[10px] font-bold text-gray-400"><?php echo $period_label; ?> vs <?php echo $compare_label; ?></span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white/80 backdrop-blur rounded-2xl p-5 border border-white">
                <p class="text-[10px] font-black text-gray-400 uppercase mb-3"><i class="fa-solid fa-sack-dollar mr-1"></i> Revenue</p>
                <div class="flex justify-between items-end">
                    <div>
                        <p class="text-[9px] text-gray-400 uppercase font-bold"><?php echo $period_label; ?></p>
                        <p class="text-lg font-black text-kwikDark"><?php echo formatMoneyDisplay($current['revenue']); ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-[9px] text-gray-400 uppercase font-bold"><?php echo $compare_label; ?></p>
                        <p class="text-lg font-black text-gray-500"><?php echo formatMoneyDisplay($comparison['revenue']); ?></p>
                    </div>
                </div>
            </div>
            <div class="bg-white/80 backdrop-blur rounded-2xl p-5 border border-white">
                <p class="text-[10px] font-black text-gray-400 uppercase mb-3"><i class="fa-solid fa-hand-holding-dollar mr-1"></i> Net Profit</p>
                <div class="flex justify-between items-end">
                    <div>
                        <p class="text-[9px] text-gray-400 uppercase font-bold"><?php echo $period_label; ?></p>
                        <p class="text-lg font-black text-kwikTeal"><?php echo formatMoneyDisplay($current['profit']); ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-[9px] text-gray-400 uppercase font-bold"><?php echo $compare_label; ?></p>
                        <p class="text-lg font-black text-gray-500"><?php echo formatMoneyDisplay($comparison['profit']); ?></p>
                    </div>
                </div>
            </div>
            <div class="bg-white/80 backdrop-blur rounded-2xl p-5 border border-white">
                <p class="text-[10px] font-black text-gray-400 uppercase mb-3"><i class="fa-solid fa-receipt mr-1"></i> Transactions</p>
                <div class="flex justify-between items-end">
                    <div>
                        <p class="text-[9px] text-gray-400 uppercase font-bold"><?php echo $period_label; ?></p>
                        <p class="text-lg font-black text-purple-500"><?php echo number_format($current['tx_count']); ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-[9px] text-gray-400 uppercase font-bold"><?php echo $compare_label; ?></p>
                        <p class="text-lg font-black text-gray-500"><?php echo number_format($comparison['tx_count']); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Current Stock Valuation (separate from sales) -->
    <div class="mb-4 flex items-center gap-2">
        <i class="fa-solid fa-warehouse text-kwikTeal"></i>
        <h3 class="text-sm font-black text-kwikDark uppercase tracking-[0.2em]">Current Stock Value</h3>
        <span class="text-[10px] font-bold text-gray-400">— Live inventory snapshot (not filtered by sales period)</span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 lg:gap-5 mb-10">
        <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-50">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-kwikBlue flex items-center justify-center mb-4"><i class="fa-solid fa-vault"></i></div>
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Capital at Cost</p>
            <h3 class="text-2xl font-black text-kwikBlue"><?php echo formatMoneyDisplay($stock_at_cost); ?></h3>
            <p class="text-[9px] text-gray-400 mt-2 italic">Money invested in current stock</p>
        </div>
        <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-50">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-kwikTeal flex items-center justify-center mb-4"><i class="fa-solid fa-tags"></i></div>
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Retail Value</p>
            <h3 class="text-2xl font-black text-kwikTeal"><?php echo formatMoneyDisplay($stock_at_retail); ?></h3>
            <p class="text-[9px] text-gray-400 mt-2 italic">If all active stock sells at shelf price</p>
        </div>
        <div class="bg-gradient-to-br from-kwikDark to-gray-900 p-6 rounded-[2rem] shadow-xl text-white">
            <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center mb-4"><i class="fa-solid fa-coins"></i></div>
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Unrealized Profit</p>
            <h3 class="text-2xl font-black text-white"><?php echo formatMoneyDisplay($stock_at_retail - $stock_at_cost); ?></h3>
            <p class="text-[9px] text-gray-500 mt-2 italic">Potential margin on hand</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-1">
            <div class="bg-white p-8 rounded-[2.5rem] shadow-sm border border-gray-50">
                <h4 class="font-black text-kwikDark uppercase text-[10px] tracking-[0.2em] mb-6 flex items-center gap-2">
                    <i class="fa-solid fa-heart-pulse text-kwikTeal"></i> Inventory Health
                </h4>
                <div class="space-y-5">
                    <div>
                        <div class="flex justify-between text-[10px] font-black mb-2">
                            <span class="text-gray-400 uppercase flex items-center gap-1"><i class="fa-solid fa-circle-check text-kwikTeal"></i> Healthy</span>
                            <span class="text-kwikTeal"><?php echo number_format($healthy_items); ?></span>
                        </div>
                        <div class="w-full bg-gray-50 h-2 rounded-full overflow-hidden">
                            <div class="bg-kwikTeal h-full" style="width: <?php echo getPct($healthy_items, $total_items); ?>%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-[10px] font-black mb-2">
                            <span class="text-gray-400 uppercase flex items-center gap-1"><i class="fa-solid fa-triangle-exclamation text-kwikAmber"></i> Low Stock</span>
                            <span class="text-kwikAmber"><?php echo number_format($low_items); ?></span>
                        </div>
                        <div class="w-full bg-gray-50 h-2 rounded-full overflow-hidden">
                            <div class="bg-kwikAmber h-full" style="width: <?php echo getPct($low_items, $total_items); ?>%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-[10px] font-black mb-2">
                            <span class="text-gray-400 uppercase flex items-center gap-1"><i class="fa-solid fa-circle-xmark text-kwikRed"></i> Out of Stock</span>
                            <span class="text-kwikRed"><?php echo number_format($out_items); ?></span>
                        </div>
                        <div class="w-full bg-gray-50 h-2 rounded-full overflow-hidden">
                            <div class="bg-kwikRed h-full" style="width: <?php echo getPct($out_items, $total_items); ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-2 bg-white rounded-[2.5rem] shadow-sm border border-gray-50 overflow-hidden">
            <div class="p-8 border-b border-gray-50 flex justify-between items-center bg-gray-50/30">
                <h4 class="font-black text-kwikDark uppercase text-[10px] tracking-[0.2em] flex items-center gap-2">
                    <i class="fa-solid fa-fire-flame-curved text-orange-500"></i> Performance Rankings
                </h4>
                <span class="text-[10px] font-bold text-gray-400 italic">Sorted by volume · <?php echo $period_label; ?></span>
            </div>
            <table class="w-full text-left">
                <thead class="bg-white border-b border-gray-50">
                    <tr class="text-[9px] font-black text-gray-300 uppercase tracking-widest">
                        <th class="px-4 sm:px-8 py-4">Product Name</th>
                        <th class="px-4 sm:px-8 py-4 text-center">Qty Sold</th>
                        <th class="px-4 sm:px-8 py-4 text-right">Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php if ($best_sellers): while($item = $best_sellers->fetch_assoc()): ?>
                    <tr class="hover:bg-blue-50/50 transition-colors group">
                        <td class="px-4 sm:px-8 py-5 font-bold text-gray-700 group-hover:text-kwikBlue transition-colors text-sm sm:text-base"><?php echo $item['product_name']; ?></td>
                        <td class="px-4 sm:px-8 py-5 text-center">
                            <span class="bg-gray-100 text-kwikBlue font-black text-[10px] px-3 py-1 rounded-lg"><?php echo number_format($item['sold']); ?></span>
                        </td>
                        <td class="px-4 sm:px-8 py-5 text-right font-black text-kwikDark text-sm sm:text-base"><?php echo formatMoneyDisplay($item['rev']); ?></td>
                    </tr>
                    <?php endwhile; endif; ?>
                    <?php if (!$best_sellers || $best_sellers->num_rows == 0): ?>
                    <tr><td colspan="3" class="py-24 text-center text-gray-300 italic">No sales recorded for this timeframe.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-10 p-6 bg-blue-50 rounded-[2rem] border border-blue-100 flex items-center gap-6">
        <div class="w-12 h-12 rounded-2xl bg-kwikBlue text-white flex items-center justify-center shrink-0 shadow-lg shadow-blue-200">
            <i class="fa-solid fa-lightbulb text-xl"></i>
        </div>
        <div>
            <h5 class="text-sm font-black text-kwikBlue uppercase tracking-widest">Business Intelligence Tip</h5>
            <p class="text-xs text-blue-700/70 mt-1 leading-relaxed">
                <?php if($out_items > 0): ?>
                    You currently have <strong><?php echo number_format($out_items); ?> items</strong> out of stock. Restocking could unlock <strong><?php echo formatMoneyDisplay($stock_at_retail - $stock_at_cost); ?></strong> in unrealized margin.
                <?php else: ?>
                    Your <?php echo strtolower($period_label); ?> margin is <strong><?php echo number_format($current['margin_pct'], 1); ?>%</strong> with net profit of <strong><?php echo formatMoneyDisplay($current['profit']); ?></strong>. Consider negotiating lower supplier costs to improve margins.
                <?php endif; ?>
            </p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

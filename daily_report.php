<?php 
include 'includes/db.php';
include 'includes/helpers.php';
include 'includes/header.php'; 

// 1. SECURITY: Only Admin can see this
if ($_SESSION['role'] !== 'admin') {
    echo "<script>window.location.href='pos.php';</script>";
    exit;
}

// 2. FETCH TODAY'S DATA
$today = date('Y-m-d');

// Total Revenue & Transaction Count
$summary = $conn->query("SELECT 
    COUNT(id) as total_tx, 
    SUM(total_amount) as total_revenue 
    FROM sales 
    WHERE DATE(created_at) = '$today'")->fetch_assoc();

$todayMetrics = fetchSalesMetrics($conn, "DATE(s.created_at) = '$today'");

// Payment Method Split
$cashSales = $conn->query("SELECT SUM(total_amount) as total FROM sales WHERE payment_method = 'CASH' AND DATE(created_at) = '$today'")->fetch_assoc();
$momoSales = $conn->query("SELECT SUM(total_amount) as total FROM sales WHERE payment_method = 'MOMO' AND DATE(created_at) = '$today'")->fetch_assoc();

// Top 5 Best Sellers Today
$topItems = $conn->query("SELECT p.product_name, SUM(si.quantity) as qty 
    FROM sale_items si 
    JOIN products p ON si.product_id = p.id 
    JOIN sales s ON si.sale_id = s.id 
    WHERE DATE(s.created_at) = '$today' 
    GROUP BY si.product_id 
    ORDER BY qty DESC LIMIT 5");
?>

<div class="max-w-5xl mx-auto px-4 md:px-0 pb-20">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end mb-8 gap-4">
        <div>
            <h2 class="text-3xl font-black text-kwikDark">Daily Sales Summary</h2>
            <p class="text-gray-500 font-medium"><i class="fa-solid fa-calendar-day mr-2"></i> Report for: <?php echo date('D, M d, Y'); ?></p>
        </div>
        <button onclick="window.print()" class="w-full sm:w-auto bg-white border border-gray-200 px-6 py-3 rounded-xl font-bold text-gray-600 hover:bg-gray-50 transition-all flex items-center justify-center gap-2 shadow-sm">
            <i class="fa-solid fa-print"></i> Print Report
        </button>
    </div>

    <!-- Core Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
        <div class="bg-white p-8 rounded-[2rem] shadow-sm border border-gray-100 relative overflow-hidden">
            <div class="absolute top-0 right-0 p-4 opacity-5 text-4xl text-kwikBlue"><i class="fa-solid fa-sack-dollar"></i></div>
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Total Revenue</p>
            <h3 class="text-3xl font-black text-kwikBlue"><?php echo formatMoneyDisplay($summary['total_revenue'] ?? 0); ?></h3>
            <p class="text-xs text-gray-400 mt-2"><?php echo number_format($summary['total_tx'] ?? 0); ?> Successful Sales</p>
        </div>

        <div class="bg-kwikDark p-8 rounded-[2rem] shadow-xl relative overflow-hidden">
            <div class="absolute top-0 right-0 p-4 opacity-10 text-4xl text-kwikTeal"><i class="fa-solid fa-chart-line"></i></div>
            <p class="text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">Net Profit</p>
            <h3 class="text-3xl font-black text-kwikTeal"><?php echo formatMoneyDisplay($todayMetrics['profit']); ?></h3>
            <p class="text-xs text-gray-500 mt-2">Revenue − COGS (<?php echo formatMoneyDisplay($todayMetrics['cogs']); ?>)</p>
        </div>

        <div class="bg-white p-8 rounded-[2rem] shadow-sm border border-gray-100">
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-4">Cash vs MoMo Split</p>
            <div class="space-y-3">
                <div>
                    <div class="flex justify-between text-xs font-bold mb-1">
                        <span class="text-gray-500">CASH</span>
                        <span class="text-kwikBlue"><?php echo formatMoneyDisplay($cashSales['total'] ?? 0); ?></span>
                    </div>
                    <div class="w-full bg-gray-100 h-2 rounded-full overflow-hidden">
                        <div class="bg-kwikBlue h-full" style="width: <?php echo ($summary['total_revenue'] > 0) ? ($cashSales['total']/$summary['total_revenue'])*100 : 0; ?>%"></div>
                    </div>
                </div>
                <div>
                    <div class="flex justify-between text-xs font-bold mb-1">
                        <span class="text-gray-500">MOMO</span>
                        <span class="text-purple-600"><?php echo formatMoneyDisplay($momoSales['total'] ?? 0); ?></span>
                    </div>
                    <div class="w-full bg-gray-100 h-2 rounded-full overflow-hidden">
                        <div class="bg-purple-500 h-full" style="width: <?php echo ($summary['total_revenue'] > 0) ? ($momoSales['total']/$summary['total_revenue'])*100 : 0; ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tables Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Best Sellers -->
        <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-50 bg-gray-50/50">
                <h4 class="font-black text-gray-800 text-sm uppercase tracking-widest">🔥 Fast Moving Items Today</h4>
            </div>
            <table class="w-full text-left">
                <tbody class="divide-y divide-gray-50">
                    <?php while($item = $topItems->fetch_assoc()): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-4 sm:px-6 py-4 font-bold text-gray-700 text-sm sm:text-base"><?php echo $item['product_name']; ?></td>
                        <td class="px-4 sm:px-6 py-4 text-right">
                            <span class="bg-blue-50 text-kwikBlue px-3 py-1 rounded-lg text-xs font-black">
                                <?php echo $item['qty']; ?> sold
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if($topItems->num_rows == 0): ?>
                        <tr><td class="p-10 text-center text-gray-300 italic">No items sold yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Recent Transaction Log -->
        <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-50 bg-gray-50/50">
                <h4 class="font-black text-gray-800 text-sm uppercase tracking-widest">🕒 Recent Transactions</h4>
            </div>
            <div class="overflow-y-auto max-h-[300px]">
                <table class="w-full text-left">
                    <tbody class="divide-y divide-gray-50">
                        <?php 
                        $recent = $conn->query("SELECT * FROM sales WHERE DATE(created_at) = '$today' ORDER BY created_at DESC LIMIT 10");
                        while($row = $recent->fetch_assoc()):
                        ?>
                        <tr class="text-xs sm:text-sm">
                            <td class="px-4 sm:px-6 py-4 font-medium text-gray-400"><?php echo date('H:i', strtotime($row['created_at'])); ?></td>
                            <td class="px-4 sm:px-6 py-4">
                                <span class="font-bold text-gray-700"><?php echo formatMoneyDisplay($row['total_amount']); ?></span>
                            </td>
                            <td class="px-4 sm:px-6 py-4 text-right">
                                <span class="text-[10px] font-black uppercase <?php echo $row['payment_method'] == 'CASH' ? 'text-blue-500' : 'text-purple-500'; ?>">
                                    <?php echo $row['payment_method']; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Print-Only Styling -->
<style>
@print {
    aside, nav, button { display: none !important; }
    main { padding: 0 !important; margin: 0 !important; }
    .rounded-[2rem] { border-radius: 0 !important; border: 1px solid #eee !important; shadow: none !important; }
}
</style>

<?php include 'includes/footer.php'; ?>
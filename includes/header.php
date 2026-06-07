<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) && strpos($_SERVER['PHP_SELF'], 'login.php') === false) {
    header("Location: login.php");
    exit;
}

$role = isset($_SESSION['role']) ? $_SESSION['role'] : 'staff';
$full_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'User';
$current_page = basename($_SERVER['PHP_SELF']);

function isNavActive($pages) {
    global $current_page;
    return in_array($current_page, (array) $pages);
}

function navLinkClass($pages) {
    return isNavActive($pages)
        ? 'nav-link nav-link-active'
        : 'nav-link';
}

function mobileNavClass($pages) {
    return isNavActive($pages)
        ? 'mobile-nav-link mobile-nav-active'
        : 'mobile-nav-link';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KwikMart POS</title>
    <link rel="stylesheet" href="assets/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="assets/css/tailwind.min.css">
    <link rel="stylesheet" href="assets/css/kwikmart.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 font-sans">
    <div id="offline-status-bar" class="hidden"></div>
    <div class="flex flex-col md:flex-row min-h-screen">

    <!-- DESKTOP SIDEBAR -->
    <aside class="w-64 bg-white border-r border-gray-100 hidden md:block sticky top-0 h-screen overflow-y-auto">
        <div class="p-8">
            <h1 class="text-2xl font-black text-kwikBlue tracking-tighter">🛒 KwikMart</h1>
            <p class="text-[9px] font-bold text-gray-400 uppercase tracking-widest mt-1"><?php echo $_SESSION['role']; ?> Portal</p>
        </div>

        <nav class="mt-2 space-y-1">
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="index.php" class="<?php echo navLinkClass(['index.php']); ?> flex items-center px-8 py-4 border-l-4">
                    <i class="fa-solid fa-chart-line mr-4"></i> Dashboard
                </a>
            <?php endif; ?>

            <a href="pos.php" class="<?php echo navLinkClass(['pos.php']); ?> flex items-center px-8 py-4 border-l-4">
                <i class="fa-solid fa-bolt mr-4"></i> POS / Sales
            </a>

            <a href="inventory.php" class="<?php echo navLinkClass(['inventory.php', 'add_product.php', 'edit_product.php', 'bulk_restock.php']); ?> flex items-center px-8 py-4 border-l-4">
                <i class="fa-solid fa-boxes-stacked mr-4"></i> Inventory
            </a>

            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="reports.php" class="<?php echo navLinkClass(['reports.php', 'report.php', 'daily_report.php']); ?> flex items-center px-8 py-4 border-l-4">
                    <i class="fa-solid fa-file-invoice-dollar mr-4"></i> Financials
                </a>
            <?php endif; ?>

            <a href="actions/logout.php" class="nav-link flex items-center px-8 py-4 text-red-400 hover:bg-red-50 hover:text-kwikRed transition-all border-l-4 border-transparent hover:border-red-500 mt-20">
                <i class="fa-solid fa-right-from-bracket mr-4"></i> Logout
            </a>
        </nav>
    </aside>

    <!-- MOBILE BOTTOM NAVIGATION -->
    <nav class="md:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-gray-100 flex justify-around items-center z-50 pb-safe shadow-[0_-10px_25px_-5px_rgba(0,0,0,0.05)]">
        <?php if ($_SESSION['role'] === 'admin'): ?>
        <a href="index.php" class="<?php echo mobileNavClass(['index.php']); ?> flex flex-col items-center p-3">
            <i class="fa-solid fa-chart-line text-lg"></i>
            <span class="text-[9px] font-bold mt-1 uppercase">Home</span>
        </a>
        <?php endif; ?>

        <a href="inventory.php" class="<?php echo mobileNavClass(['inventory.php', 'add_product.php', 'edit_product.php', 'bulk_restock.php']); ?> flex flex-col items-center p-3">
            <i class="fa-solid fa-boxes-stacked text-lg"></i>
            <span class="text-[9px] font-bold mt-1 uppercase">Stock</span>
        </a>

        <a href="pos.php" class="<?php echo mobileNavClass(['pos.php']); ?> flex flex-col items-center -mt-8">
            <div class="w-14 h-14 bg-kwikBlue text-white rounded-full flex items-center justify-center shadow-xl border-4 border-kwikBg transition-transform duration-200 <?php echo isNavActive('pos.php') ? 'ring-4 ring-blue-200 scale-105' : ''; ?>">
                <i class="fa-solid fa-bolt text-2xl"></i>
            </div>
            <span class="text-[9px] font-bold mt-2 uppercase tracking-tighter italic">Checkout</span>
        </a>

        <?php if ($_SESSION['role'] === 'admin'): ?>
        <a href="reports.php" class="<?php echo mobileNavClass(['reports.php', 'report.php', 'daily_report.php']); ?> flex flex-col items-center p-3">
            <i class="fa-solid fa-receipt text-lg"></i>
            <span class="text-[9px] font-bold mt-1 uppercase">Stats</span>
        </a>
        <?php endif; ?>

        <a href="actions/logout.php" class="mobile-nav-link flex flex-col items-center p-3 text-red-300">
            <i class="fa-solid fa-power-off text-lg"></i>
            <span class="text-[9px] font-bold mt-1 uppercase">Exit</span>
        </a>
    </nav>

    <main class="flex-1 p-4 md:p-8 pb-24 md:pb-8 bg-kwikBg min-h-screen page-enter">

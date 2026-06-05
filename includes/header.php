<?php
// 1. Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Check if user is logged in
// We use strpos instead of str_contains to support older PHP versions
if (!isset($_SESSION['user_id']) && strpos($_SERVER['PHP_SELF'], 'login.php') === false) {
    header("Location: login.php");
    exit;
}

$role = isset($_SESSION['role']) ? $_SESSION['role'] : 'staff';
$full_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'User';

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
    <style>

        body { 
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; 
            background-color: #F9FAFB;
        }
        
        :root {
            --kwikBlue: #0056D2;
            --kwikTeal: #10B981;
            --kwikAmber: #F59E0B;
            --kwikRed: #EF4444;
            --kwikDark: #111827;
        }
        .bg-kwikBlue { background-color: var(--kwikBlue); }
        .text-kwikBlue { color: var(--kwikBlue); }
        .bg-kwikDark { background-color: var(--kwikDark); }
        
    </style>
</head>
<body class="bg-gray-50 font-sans">
    <div class="flex flex-col md:flex-row min-h-screen">
    
    <!-- DESKTOP SIDEBAR: Hidden on Mobile (< 768px) -->
    <aside class="w-64 bg-white border-r border-gray-100 hidden md:block sticky top-0 h-screen overflow-y-auto">
        <div class="p-8">
            <h1 class="text-2xl font-black text-kwikBlue tracking-tighter">🛒 KwikMart</h1>
            <p class="text-[9px] font-bold text-gray-400 uppercase tracking-widest mt-1"><?php echo $_SESSION['role']; ?> Portal</p>
        </div>
        
        <nav class="mt-2 space-y-1">
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="index.php" class="flex items-center px-8 py-4 text-gray-600 hover:bg-blue-50 hover:text-kwikBlue transition-all border-l-4 border-transparent hover:border-kwikBlue">
                    <i class="fa-solid fa-chart-line mr-4"></i> Dashboard
                </a>
            <?php endif; ?>

            <a href="pos.php" class="flex items-center px-8 py-4 text-gray-600 hover:bg-blue-50 hover:text-kwikBlue transition-all border-l-4 border-transparent hover:border-kwikBlue">
                <i class="fa-solid fa-bolt mr-4"></i> POS / Sales
            </a>

            <a href="inventory.php" class="flex items-center px-8 py-4 text-gray-600 hover:bg-blue-50 hover:text-kwikBlue transition-all border-l-4 border-transparent hover:border-kwikBlue">
                <i class="fa-solid fa-boxes-stacked mr-4"></i> Inventory
            </a>

            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="reports.php" class="flex items-center px-8 py-4 text-gray-600 hover:bg-blue-50 hover:text-kwikBlue transition-all border-l-4 border-transparent hover:border-kwikBlue">
                    <i class="fa-solid fa-file-invoice-dollar mr-4"></i> Financials
                </a>
            <?php endif; ?>

            <a href="actions/logout.php" class="flex items-center px-8 py-4 text-red-400 hover:bg-red-50 transition-all border-l-4 border-transparent hover:border-red-500 mt-20">
                <i class="fa-solid fa-right-from-bracket mr-4"></i> Logout
            </a>
        </nav>
    </aside>

    <!-- MOBILE BOTTOM NAVIGATION: Visible only on Mobile (< 768px) -->
    <nav class="md:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-gray-100 flex justify-around items-center z-50 pb-safe shadow-[0_-10px_25px_-5px_rgba(0,0,0,0.05)]">
        
        <?php if ($_SESSION['role'] === 'admin'): ?>
        <a href="index.php" class="flex flex-col items-center p-4 text-gray-400 hover:text-kwikBlue">
            <i class="fa-solid fa-chart-line text-lg"></i>
            <span class="text-[9px] font-bold mt-1 uppercase">Home</span>
        </a>
        <?php endif; ?>

        <a href="inventory.php" class="flex flex-col items-center p-4 text-gray-400 hover:text-kwikBlue">
            <i class="fa-solid fa-boxes-stacked text-lg"></i>
            <span class="text-[9px] font-bold mt-1 uppercase">Stock</span>
        </a>

        <!-- Main Action (Middle) -->
        <a href="pos.php" class="flex flex-col items-center -mt-8">
            <div class="w-14 h-14 bg-kwikBlue text-white rounded-full flex items-center justify-center shadow-xl border-4 border-kwikBg">
                <i class="fa-solid fa-bolt text-2xl"></i>
            </div>
            <span class="text-[9px] font-bold mt-2 text-kwikBlue uppercase tracking-tighter italic">Checkout</span>
        </a>

        <?php if ($_SESSION['role'] === 'admin'): ?>
        <a href="reports.php" class="flex flex-col items-center p-4 text-gray-400 hover:text-kwikBlue">
            <i class="fa-solid fa-receipt text-lg"></i>
            <span class="text-[9px] font-bold mt-1 uppercase">Stats</span>
        </a>
        <?php endif; ?>

        <a href="actions/logout.php" class="flex flex-col items-center p-4 text-red-300">
            <i class="fa-solid fa-power-off text-lg"></i>
            <span class="text-[9px] font-bold mt-1 uppercase">Exit</span>
        </a>
    </nav>

    <!-- MAIN CONTENT AREA -->
    <!-- Added 'pb-24' for mobile only so bottom-nav doesn't hide page content -->
    <main class="flex-1 p-6 md:p-12 pb-24 md:pb-12 bg-kwikBg min-h-screen">
        </aside>
        <main class="flex-1 p-8">
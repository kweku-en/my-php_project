<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KwikMart - Secure Login</title>
    <!-- Local Assets -->
    <link rel="stylesheet" href="assets/css/tailwind.min.css">
    <link rel="stylesheet" href="assets/css/kwikmart.css">
    <link rel="stylesheet" href="assets/fontawesome/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full bg-white rounded-[3rem] shadow-[0_20px_50px_-20px_rgba(0,0,0,0.15)] border border-gray-50 overflow-hidden transition-all duration-500" id="login-card">
        
        <!-- Role Switcher Tabs -->
        <div class="flex p-2 bg-gray-50 m-6 rounded-2xl border border-gray-100">
            <button onclick="switchRole('admin')" id="tab-admin" class="flex-1 py-3 rounded-xl font-bold text-sm transition-all duration-300 bg-kwikBlue text-white shadow-lg shadow-blue-100">
                <i class="fa-solid fa-user-shield mr-2"></i> ADMIN
            </button>
            <button onclick="switchRole('staff')" id="tab-staff" class="flex-1 py-3 rounded-xl font-bold text-sm transition-all duration-300 text-gray-400">
                <i class="fa-solid fa-clipboard-user mr-2"></i> STAFF
            </button>
        </div>

        <div class="px-10 pb-12">
            <!-- Branding -->
            <div class="text-center mb-10">
                <h1 class="text-4xl font-black text-kwikDark tracking-tighter">🛒 KwikMart</h1>
                <p id="role-subtitle" class="text-kwikBlue font-bold text-[10px] uppercase tracking-[0.3em] mt-2">Management Portal</p>
            </div>

            <!-- Error Alerts -->
            <?php if(isset($_GET['error'])): ?>
                <div class="bg-red-50 text-red-500 p-4 rounded-2xl text-xs font-bold mb-6 border border-red-100 animate-bounce text-center">
                    <i class="fa-solid fa-circle-exclamation mr-2"></i> Invalid Username or Password
                </div>
            <?php endif; ?>

            <form action="actions/login_process.php" method="POST" class="space-y-5">
                <!-- Hidden input to tell the backend which role is logging in -->
                <input type="hidden" name="role" id="role-input" value="admin">

                <div>
                    <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2 ml-1">Username</label>
                    <div class="relative">
                        <i class="fa-solid fa-user absolute left-4 top-1/2 -translate-y-1/2 text-gray-300"></i>
                        <input type="text" name="username" required 
                            class="w-full pl-12 pr-4 py-4 bg-gray-50 border border-transparent rounded-2xl outline-none focus:bg-white focus:ring-4 focus:ring-blue-50 focus:border-kwikBlue transition-all font-medium"
                            placeholder="e.g. kwik_admin">
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2 ml-1">Secure Password</label>
                    <div class="relative">
                        <i class="fa-solid fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-gray-300"></i>
                        <input type="password" name="password" required 
                            class="w-full pl-12 pr-4 py-4 bg-gray-50 border border-transparent rounded-2xl outline-none focus:bg-white focus:ring-4 focus:ring-blue-50 focus:border-kwikBlue transition-all font-medium"
                            placeholder="••••••••">
                    </div>
                </div>

                <button type="submit" id="submit-btn" 
                    class="w-full bg-kwikBlue text-white py-5 rounded-2xl font-black text-lg shadow-xl shadow-blue-100 hover:scale-[1.02] active:scale-95 transition-all mt-4 uppercase italic">
                    Enter System ➞
                </button>
            </form>

            <p class="text-center text-gray-300 text-[10px] mt-8 font-medium">KWIKMART POS v2.0 &copy; <?php echo date('Y'); ?></p>
        </div>
    </div>

    <script>
    function switchRole(role) {
        const adminTab = document.getElementById('tab-admin');
        const staffTab = document.getElementById('tab-staff');
        const roleInput = document.getElementById('role-input');
        const subtitle = document.getElementById('role-subtitle');
        const submitBtn = document.getElementById('submit-btn');

        roleInput.value = role;

        if(role === 'admin') {
            // Switch to Admin UI
            adminTab.className = "flex-1 py-3 rounded-xl font-bold text-sm transition-all duration-300 bg-kwikBlue text-white shadow-lg shadow-blue-100";
            staffTab.className = "flex-1 py-3 rounded-xl font-bold text-sm transition-all duration-300 text-gray-400";
            
            subtitle.innerText = "Management Portal";
            subtitle.className = "text-kwikBlue font-bold text-[10px] uppercase tracking-[0.3em] mt-2";
            
            submitBtn.className = "w-full bg-kwikBlue text-white py-5 rounded-2xl font-black text-lg shadow-xl shadow-blue-100 hover:scale-[1.02] active:scale-95 transition-all mt-4 uppercase italic";
        } else {
            // Switch to Staff UI
            staffTab.className = "flex-1 py-3 rounded-xl font-bold text-sm transition-all duration-300 bg-kwikTeal text-white shadow-lg shadow-emerald-100";
            adminTab.className = "flex-1 py-3 rounded-xl font-bold text-sm transition-all duration-300 text-gray-400";
            
            subtitle.innerText = "Cashier Checkout";
            subtitle.className = "text-kwikTeal font-bold text-[10px] uppercase tracking-[0.3em] mt-2";
            
            submitBtn.className = "w-full bg-kwikTeal text-white py-5 rounded-2xl font-black text-lg shadow-xl shadow-emerald-100 hover:scale-[1.02] active:scale-95 transition-all mt-4 uppercase italic";
        }
    }
    </script>
</body>
</html>
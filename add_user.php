<?php 
include 'includes/db.php'; 
include 'includes/header.php'; 
if ($_SESSION['role'] !== 'admin') { header("Location: pos.php"); exit; }
?>

<div class="max-w-md mx-4 sm:mx-auto bg-white p-6 sm:p-10 rounded-2xl sm:rounded-[2.5rem] shadow-xl border border-gray-100 mt-4 sm:mt-10">
    <h2 class="text-2xl font-black text-kwikDark mb-6 text-center text-kwikBlue">New Staff Account</h2>
    
    <form action="actions/save_user.php" method="POST" class="space-y-6">
        <div>
            <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Full Name</label>
            <input type="text" name="full_name" required class="w-full p-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-4 focus:ring-blue-50">
        </div>
        <div>
            <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Username</label>
            <input type="text" name="username" required class="w-full p-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-4 focus:ring-blue-50">
        </div>
        <div>
            <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Password</label>
            <input type="password" name="password" required class="w-full p-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-4 focus:ring-blue-50">
        </div>
        <div>
            <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Assign Role</label>
            <select name="role" class="w-full p-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none">
                <option value="staff">Casheir / Staff</option>
                <option value="admin">Owner / Admin</option>
            </select>
        </div>
        <button type="submit" class="w-full bg-kwikBlue text-white py-5 rounded-2xl font-black text-lg shadow-lg hover:bg-blue-700 transition-all">
            CREATE ACCOUNT
        </button>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
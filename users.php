<?php 
include 'includes/db.php'; 
include 'includes/header.php'; 

if ($_SESSION['role'] !== 'admin') { header("Location: pos.php"); exit; }

$users = $conn->query("SELECT id, username, full_name, role FROM users");
?>

<div class="max-w-5xl mx-auto px-4 md:px-0">
    <div class="flex justify-between items-center mb-8">
        <h2 class="text-3xl font-black text-kwikDark">Staff Management</h2>
        <button onclick="openUserModal()" class="bg-kwikBlue text-white px-6 py-3 rounded-xl font-bold shadow-lg shadow-blue-100">
            <i class="fa-solid fa-user-plus mr-2"></i> Create New Account
        </button>
    </div>

    <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-gray-50 border-b border-gray-100 uppercase text-[10px] font-black text-gray-400 tracking-widest">
                <tr>
                    <th class="px-4 sm:px-8 py-5">Full Name</th>
                    <th class="px-4 sm:px-8 py-5">Username</th>
                    <th class="px-4 sm:px-8 py-5">Role</th>
                    <th class="px-4 sm:px-8 py-5 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php while($u = $users->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-4 sm:px-8 py-5 font-bold text-gray-800 text-sm sm:text-base"><?php echo $u['full_name']; ?></td>
                    <td class="px-4 sm:px-8 py-5 text-gray-500 text-sm sm:text-base"><?php echo $u['username']; ?></td>
                    <td class="px-4 sm:px-8 py-5 text-sm sm:text-base">
                        <span class="<?php echo $u['role'] == 'admin' ? 'bg-purple-100 text-purple-600' : 'bg-blue-100 text-kwikBlue'; ?> px-3 py-1 rounded-full text-[10px] font-black uppercase">
                            <?php echo $u['role']; ?>
                        </span>
                    </td>
                    <td class="px-4 sm:px-8 py-5 text-right">
                        <?php if($u['username'] !== 'admin'): ?>
                        <a href="actions/delete_user.php?id=<?php echo $u['id']; ?>" class="text-gray-300 hover:text-kwikRed transition-colors">
                            <i class="fa-solid fa-trash-can"></i>
                        </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal for New User (Simple Alert for now) -->
<script>
function openUserModal() {
    // In a real app, use a hidden <div> modal. For now, we use a simple form redirect.
    window.location.href = 'add_user.php';
}
</script>

<?php include 'includes/footer.php'; ?>
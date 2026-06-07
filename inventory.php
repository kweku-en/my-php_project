<?php 
include 'includes/db.php';
include 'includes/helpers.php';
include 'includes/inventory_render.php';
include 'includes/header.php';

$filters = getInventoryFilters();
$page = 1;
$inventory = getInventoryProducts($conn, $filters, $page);
$products = $inventory['products'];
$isAdmin = $_SESSION['role'] === 'admin';

function inventoryFilterUrl($filters, $overrides = []) {
    $params = array_merge($filters, $overrides);
    $query = [];
    foreach ($params as $key => $val) {
        if ($val !== '' && $val !== null) {
            $query[$key] = $val;
        }
    }
    return 'inventory.php' . ($query ? '?' . http_build_query($query) : '');
}
?>

<div class="max-w-7xl mx-auto px-2 md:px-0 pb-24">

    <?php if(isset($_GET['success'])): ?>
        <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 p-4 mb-6 rounded-2xl shadow-sm flex items-center gap-3">
            <i class="fa-solid fa-circle-check text-emerald-500"></i>
            <span class="text-sm font-bold">
                <?php 
                    if($_GET['success'] == 'hidden') echo "Product archived and hidden from lists.";
                    elseif($_GET['success'] == 'deleted') echo "Product permanently removed.";
                    elseif($_GET['success'] == 'added') echo "New product registered successfully.";
                    else echo "Changes saved successfully.";
                ?>
            </span>
        </div>
    <?php endif; ?>

    <!-- Header -->
    <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center mb-8 gap-6">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-kwikBlue text-white flex items-center justify-center shadow-lg shadow-blue-100">
                <i class="fa-solid fa-boxes-stacked text-xl"></i>
            </div>
            <div>
                <h2 class="text-2xl md:text-3xl font-black text-kwikDark tracking-tight">Inventory Registry</h2>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1">
                    <span id="inventory-count"><?php echo number_format($inventory['total']); ?></span> active products
                </p>
            </div>
        </div>
        <div class="flex gap-2 w-full lg:w-auto">
            <?php if ($isAdmin): ?>
                <button onclick="window.location.href='add_product.php'" class="flex-1 lg:flex-none bg-kwikTeal text-white px-5 py-3 rounded-xl font-bold hover:bg-emerald-600 transition flex items-center justify-center gap-2 shadow-lg shadow-emerald-100">
                    <i class="fa-solid fa-plus"></i> <span class="text-sm">Add New</span>
                </button>
            <?php endif; ?>
            <button onclick="window.location.href='bulk_restock.php'" class="flex-1 lg:flex-none bg-kwikBlue text-white px-5 py-3 rounded-xl font-bold hover:bg-blue-700 transition flex items-center justify-center gap-2 shadow-lg shadow-blue-100">
                <i class="fa-solid fa-truck-ramp-box"></i> <span class="text-sm">Bulk Restock</span>
            </button>
        </div>
    </div>

    <!-- Quick filter chips -->
    <div class="flex flex-wrap gap-2 mb-4">
        <a href="<?php echo inventoryFilterUrl($filters, ['stock' => '', 'expiry' => '']); ?>" class="px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-wider border transition-all <?php echo $filters['stock'] === '' && $filters['expiry'] === '' ? 'bg-kwikDark text-white border-kwikDark' : 'bg-white text-gray-400 border-gray-100 hover:border-kwikBlue'; ?>">
            <i class="fa-solid fa-grid-2 mr-1"></i> All
        </a>
        <a href="<?php echo inventoryFilterUrl($filters, ['stock' => 'low', 'expiry' => '']); ?>" class="px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-wider border transition-all <?php echo $filters['stock'] === 'low' ? 'bg-kwikAmber text-white border-kwikAmber' : 'bg-white text-gray-400 border-gray-100 hover:border-kwikAmber'; ?>">
            <i class="fa-solid fa-triangle-exclamation mr-1"></i> Low Stock
        </a>
        <a href="<?php echo inventoryFilterUrl($filters, ['stock' => 'out', 'expiry' => '']); ?>" class="px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-wider border transition-all <?php echo $filters['stock'] === 'out' ? 'bg-kwikRed text-white border-kwikRed' : 'bg-white text-gray-400 border-gray-100 hover:border-kwikRed'; ?>">
            <i class="fa-solid fa-box-open mr-1"></i> Out of Stock
        </a>
        <a href="<?php echo inventoryFilterUrl($filters, ['stock' => '', 'expiry' => 'expiring']); ?>" class="px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-wider border transition-all <?php echo $filters['expiry'] === 'expiring' ? 'bg-orange-500 text-white border-orange-500' : 'bg-white text-gray-400 border-gray-100 hover:border-orange-400'; ?>">
            <i class="fa-solid fa-hourglass-half mr-1"></i> Expiring Soon
        </a>
        <a href="<?php echo inventoryFilterUrl($filters, ['stock' => '', 'expiry' => 'expired']); ?>" class="px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-wider border transition-all <?php echo $filters['expiry'] === 'expired' ? 'bg-red-600 text-white border-red-600' : 'bg-white text-gray-400 border-gray-100 hover:border-red-400'; ?>">
            <i class="fa-solid fa-calendar-xmark mr-1"></i> Expired
        </a>
    </div>

    <!-- Advanced filters -->
    <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100 mb-8">
        <div class="flex items-center gap-2 mb-4">
            <i class="fa-solid fa-sliders text-kwikBlue"></i>
            <h3 class="text-xs font-black text-kwikDark uppercase tracking-[0.2em]">Search & Filters</h3>
        </div>
        <form method="GET" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
            <div class="lg:col-span-2">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 block">Search</label>
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-gray-300"></i>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($filters['search']); ?>" placeholder="Name or barcode..."
                       class="w-full pl-11 pr-4 py-3 bg-gray-50 border-0 rounded-xl focus:bg-white focus:ring-4 focus:ring-blue-50 text-sm outline-none">
                </div>
            </div>
            <div>
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 block">Category</label>
                <select name="category" class="w-full p-3 bg-gray-50 border-0 rounded-xl outline-none focus:ring-4 focus:ring-blue-50 text-sm">
                    <option value="">All Categories</option>
                    <?php
                    $cats = $conn->query("SELECT * FROM categories ORDER BY category_name");
                    while($c = $cats->fetch_assoc()) {
                        $selected = ($filters['category'] == $c['id']) ? 'selected' : '';
                        echo "<option value='".$c['id']."' $selected>".htmlspecialchars($c['category_name'])."</option>";
                    }
                    ?>
                </select>
            </div>

            <div>
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 block">Stock Status</label>
                <select name="stock" class="w-full p-3 bg-gray-50 border-0 rounded-xl outline-none focus:ring-4 focus:ring-blue-50 text-sm">
                    <option value="">Any Status</option>
                    <option value="healthy" <?php echo $filters['stock'] === 'healthy' ? 'selected' : ''; ?>>Healthy</option>
                    <option value="low" <?php echo $filters['stock'] === 'low' ? 'selected' : ''; ?>>Low Stock</option>
                    <option value="out" <?php echo $filters['stock'] === 'out' ? 'selected' : ''; ?>>Out of Stock</option>
                </select>
            </div>
            <div class="flex gap-2">
                <input type="hidden" name="expiry" value="<?php echo htmlspecialchars($filters['expiry']); ?>">
                <button type="submit" class="flex-1 bg-kwikBlue text-white py-3 rounded-xl font-black text-xs uppercase tracking-widest hover:bg-blue-700 transition shadow-lg shadow-blue-50">
                    <i class="fa-solid fa-filter mr-1"></i> Apply
                </button>
                <a href="inventory.php" class="px-4 py-3 rounded-xl border border-gray-200 text-gray-400 hover:text-kwikBlue text-xs font-bold flex items-center justify-center" title="Clear filters"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>
    </div>

    <!-- Desktop table -->
    <div class="hidden md:block bg-white rounded-[2rem] border border-gray-50 shadow-sm overflow-hidden">
        <div class="px-8 py-5 border-b border-gray-50 bg-gray-50/40 flex justify-between items-center">
            <h3 class="text-[10px] font-black text-gray-400 uppercase tracking-[0.2em] flex items-center gap-2">
                <i class="fa-solid fa-table-list text-kwikBlue"></i> Product Catalog
            </h3>
            <span class="text-[10px] font-bold text-gray-400" id="showing-label">Showing <?php echo number_format(min(INVENTORY_PER_PAGE, $inventory['total'])); ?> of <?php echo number_format($inventory['total']); ?></span>
        </div>
        <table class="w-full text-left">
            <thead class="bg-gray-50/50">
                <tr class="text-[10px] font-black text-gray-400 uppercase tracking-[0.15em] border-b border-gray-100">
                    <th class="px-6 py-4 w-16"></th>
                    <th class="px-6 py-4">Product</th>
                    <th class="px-6 py-4">Category</th>
                    <th class="px-6 py-4">Price</th>
                    <th class="px-6 py-4 text-center">Stock</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4 text-right pr-10">Actions</th>
                </tr>
            </thead>
            <tbody id="inventory-desktop-body" class="divide-y divide-gray-50">
                <?php echo renderInventoryDesktopRows($products, $isAdmin); ?>
            </tbody>
        </table>
        <?php if (empty($products)): ?>
            <div class="py-20 text-center text-gray-300">
                <i class="fa-solid fa-box-open text-4xl mb-3 opacity-30"></i>
                <p class="italic text-sm">No items match your filters.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Mobile cards -->
    <div id="inventory-mobile-body" class="md:hidden space-y-4">
        <?php echo renderInventoryMobileCards($products, $isAdmin); ?>
        <?php if (empty($products)): ?>
            <div class="py-20 text-center opacity-30 italic text-sm">No items match your filters.</div>
        <?php endif; ?>
    </div>

    <!-- Load more -->
    <div class="mt-8 text-center" id="load-more-wrap" <?php echo !$inventory['has_more'] ? 'style="display:none"' : ''; ?>>
        <button id="load-more-btn" onclick="loadMoreInventory()" class="bg-white border-2 border-kwikBlue text-kwikBlue px-8 py-4 rounded-2xl font-black text-sm uppercase tracking-widest hover:bg-kwikBlue hover:text-white transition-all shadow-sm flex items-center gap-3 mx-auto">
            <i class="fa-solid fa-angles-down"></i> Load More Products
        </button>
        <p class="text-[10px] text-gray-400 mt-3 font-bold" id="load-more-status"></p>
    </div>
</div>

<!-- Delete confirmation modal -->
<div id="delete-modal" class="fixed inset-0 z-[70] hidden items-center justify-center p-4 bg-kwikDark/60 backdrop-blur-sm">
    <div class="bg-white rounded-[2rem] shadow-2xl max-w-md w-full p-8 animate-in">
        <div class="w-14 h-14 rounded-2xl bg-red-50 text-kwikRed flex items-center justify-center mb-5">
            <i class="fa-solid fa-trash-can text-2xl"></i>
        </div>
        <h3 class="text-xl font-black text-kwikDark mb-2">Remove Product?</h3>
        <p class="text-sm text-gray-500 mb-6">Are you sure you want to remove <strong id="delete-product-name" class="text-kwikDark"></strong>? Items with sales history will be archived instead of deleted.</p>
        <div class="flex gap-3">
            <button onclick="closeDeleteModal()" class="flex-1 py-3 rounded-xl border border-gray-200 text-gray-500 font-bold hover:bg-gray-50 transition">Cancel</button>
            <button id="delete-confirm-btn" class="flex-1 py-3 rounded-xl bg-kwikRed text-white font-bold hover:bg-red-600 transition shadow-lg shadow-red-100">Yes, Remove</button>
        </div>
    </div>
</div>

<script>
let inventoryPage = 1;
let inventoryHasMore = <?php echo $inventory['has_more'] ? 'true' : 'false'; ?>;
let inventoryLoading = false;
const inventoryFilters = <?php echo json_encode($filters); ?>;

function openRestockModal(id, name) {
    let addQty = prompt(`Adding units to "${name}":`, "0");
    if (addQty !== null && addQty !== "" && parseInt(addQty) > 0) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'actions/restock_product.php';
        const iD = document.createElement('input'); iD.type = 'hidden'; iD.name = 'id'; iD.value = id;
        const qT = document.createElement('input'); qT.type = 'hidden'; qT.name = 'quantity'; qT.value = addQty;
        form.appendChild(iD); form.appendChild(qT);
        document.body.appendChild(form);
        form.submit();
    }
}

let pendingDeleteId = null;
function confirmDelete(id, name) {
    pendingDeleteId = id;
    document.getElementById('delete-product-name').textContent = name;
    const modal = document.getElementById('delete-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeDeleteModal() {
    pendingDeleteId = null;
    const modal = document.getElementById('delete-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

document.getElementById('delete-confirm-btn').addEventListener('click', () => {
    if (pendingDeleteId) {
        window.location.href = `actions/delete_product.php?id=${pendingDeleteId}`;
    }
});

async function loadMoreInventory() {
    if (inventoryLoading || !inventoryHasMore) return;
    inventoryLoading = true;
    const btn = document.getElementById('load-more-btn');
    const status = document.getElementById('load-more-status');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Loading...';
    inventoryPage++;

    const params = new URLSearchParams({ ...inventoryFilters, page: inventoryPage });
    try {
        const res = await fetch(`actions/fetch_inventory.php?${params}`);
        const data = await res.json();
        document.getElementById('inventory-desktop-body').insertAdjacentHTML('beforeend', data.desktop_html);
        document.getElementById('inventory-mobile-body').insertAdjacentHTML('beforeend', data.mobile_html);
        inventoryHasMore = data.has_more;
        document.getElementById('showing-label').textContent = `Showing ${Number(data.showing).toLocaleString()} of ${Number(data.total).toLocaleString()}`;
        status.textContent = `Loaded ${Number(data.showing).toLocaleString()} of ${Number(data.total).toLocaleString()} products`;
        if (!data.has_more) {
            document.getElementById('load-more-wrap').style.display = 'none';
        }
    } catch (e) {
        status.textContent = 'Failed to load more. Check your connection.';
        inventoryPage--;
    }
    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-angles-down"></i> Load More Products';
    inventoryLoading = false;
}
</script>

<?php include 'includes/footer.php'; ?>

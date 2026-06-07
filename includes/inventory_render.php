<?php

function renderInventoryDesktopRows($products, $isAdmin) {
    ob_start();
    foreach ($products as $row) {
        $meta = getProductStockMeta($row);
        $expiry = getExpiryMeta($row['expiry_date'] ?? null);
        $name = htmlspecialchars($row['product_name']);
        $barcode = htmlspecialchars($row['barcode']);
        $category = htmlspecialchars($row['category_name'] ?? 'Uncategorized');
        $supplier = htmlspecialchars($row['supplier'] ?? '');
        $image = htmlspecialchars($row['product_image']);
        ?>
        <tr class="hover:bg-blue-50/20 transition-colors inventory-row">
            <td class="px-6 py-4">
                <div class="w-12 h-12 rounded-xl bg-gray-100 overflow-hidden flex items-center justify-center border shadow-inner">
                    <img src="uploads/products/<?php echo $image; ?>" class="w-full h-full object-cover" onerror="this.src='assets/images/default.png'">
                </div>
            </td>
            <td class="px-6 py-4">
                <div class="font-bold text-kwikDark"><?php echo $name; ?></div>
                <div class="text-[10px] text-gray-300 font-mono tracking-tighter italic uppercase"><?php echo $barcode; ?></div>
                <?php if ($supplier): ?>
                    <div class="text-[9px] text-gray-400 mt-1"><i class="fa-solid fa-truck-field mr-1"></i><?php echo $supplier; ?></div>
                <?php endif; ?>
            </td>
            <td class="px-6 py-4">
                <span class="text-[10px] font-bold text-gray-400 bg-gray-50 px-2 py-1 rounded uppercase tracking-wider"><?php echo $category; ?></span>
            </td>
            <td class="px-6 py-4 font-black text-kwikDark"><?php echo formatMoneyDisplay($row['selling_price']); ?></td>
            <td class="px-6 py-4 text-center">
                <span class="<?php echo $meta['qty_class']; ?> text-lg"><?php echo number_format($row['stock_quantity']); ?></span>
                <span class="text-[9px] text-gray-400 block font-bold uppercase tracking-tighter">Min: <?php echo number_format($row['reorder_level']); ?></span>
            </td>
            <td class="px-6 py-4">
                <div class="flex flex-col gap-1.5 items-start">
                    <span class="<?php echo $meta['class']; ?> px-3 py-1 rounded-full text-[9px] font-black uppercase tracking-widest"><?php echo $meta['label']; ?></span>
                    <?php if ($expiry): ?>
                        <span class="<?php echo $expiry['class']; ?> px-2 py-0.5 rounded-lg text-[9px] font-bold"><i class="fa-solid fa-calendar-xmark mr-1"></i><?php echo $expiry['label']; ?></span>
                    <?php endif; ?>
                </div>
            </td>
            <td class="px-6 py-4 text-right pr-10">
                <div class="flex justify-end gap-3">
                    <button onclick="openRestockModal(<?php echo $row['id']; ?>, '<?php echo addslashes($row['product_name']); ?>')" class="w-10 h-10 rounded-xl text-kwikBlue hover:bg-blue-50 transition-colors flex items-center justify-center" title="Restock"><i class="fa-solid fa-circle-plus text-lg"></i></button>
                    <?php if ($isAdmin): ?>
                        <a href="edit_product.php?id=<?php echo $row['id']; ?>" class="w-10 h-10 rounded-xl text-gray-300 hover:bg-blue-50 hover:text-kwikBlue transition-colors flex items-center justify-center" title="Edit"><i class="fa-solid fa-pen-to-square text-lg"></i></a>
                        <button onclick="confirmDelete(<?php echo $row['id']; ?>, '<?php echo addslashes($row['product_name']); ?>')" class="w-10 h-10 rounded-xl text-gray-300 hover:bg-red-50 hover:text-kwikRed transition-colors flex items-center justify-center" title="Remove"><i class="fa-solid fa-trash-can text-lg"></i></button>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
        <?php
    }
    return ob_get_clean();
}

function renderInventoryMobileCards($products, $isAdmin) {
    ob_start();
    foreach ($products as $p) {
        $meta = getProductStockMeta($p);
        $expiry = getExpiryMeta($p['expiry_date'] ?? null);
        ?>
        <div class="bg-white p-5 rounded-[2.2rem] border border-gray-100 shadow-sm flex flex-col gap-4 relative overflow-hidden inventory-card">
            <i class="fa-solid <?php echo $meta['icon']; ?> absolute -right-2 -bottom-2 text-6xl opacity-20 pointer-events-none"></i>
            <div class="flex items-center gap-4 relative">
                <div class="w-16 h-16 rounded-2xl bg-gray-50 border overflow-hidden shrink-0 shadow-inner">
                    <img src="uploads/products/<?php echo htmlspecialchars($p['product_image']); ?>" class="w-full h-full object-cover" onerror="this.src='assets/images/default.png'">
                </div>
                <div class="overflow-hidden flex-1 min-w-0">
                    <p class="font-black text-gray-800 tracking-tight leading-tight mb-1 break-words"><?php echo htmlspecialchars($p['product_name']); ?></p>
                    <p class="text-[10px] text-gray-300 font-mono tracking-tighter uppercase mb-2"><?php echo htmlspecialchars($p['barcode']); ?></p>
                    <div class="flex gap-2 flex-wrap">
                        <span class="<?php echo $meta['badge']; ?> text-[9px] font-black uppercase px-2 py-0.5 rounded-lg"><?php echo $meta['label']; ?></span>
                        <span class="bg-gray-100 text-gray-400 text-[9px] font-black uppercase px-2 py-0.5 rounded-lg"><?php echo htmlspecialchars($p['category_name'] ?? ''); ?></span>
                        <?php if ($expiry): ?>
                            <span class="<?php echo $expiry['class']; ?> text-[9px] font-black uppercase px-2 py-0.5 rounded-lg"><?php echo $expiry['label']; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="flex justify-between items-center bg-gray-50/50 -mx-5 -mb-5 mt-2 px-5 py-4 border-t border-gray-100 rounded-b-[2.2rem]">
                <div class="flex items-baseline gap-2">
                    <span class="text-[9px] font-black text-gray-300 uppercase italic">Stock</span>
                    <span class="text-xl font-black <?php echo $meta['qty_class']; ?> tracking-tighter"><?php echo number_format($p['stock_quantity']); ?></span>
                    <span class="text-[10px] font-black text-gray-300"><?php echo formatMoneyDisplay($p['selling_price']); ?></span>
                </div>
                <div class="flex gap-2">
                    <button onclick="openRestockModal(<?php echo $p['id']; ?>, '<?php echo addslashes($p['product_name']); ?>')" class="w-10 h-10 rounded-full bg-kwikBlue text-white shadow-lg shadow-blue-100 flex items-center justify-center"><i class="fa-solid fa-plus text-xs"></i></button>
                    <?php if ($isAdmin): ?>
                        <a href="edit_product.php?id=<?php echo $p['id']; ?>" class="w-10 h-10 rounded-full bg-white border border-gray-100 text-kwikBlue shadow-sm flex items-center justify-center"><i class="fa-solid fa-pen-to-square text-sm"></i></a>
                        <button onclick="confirmDelete(<?php echo $p['id']; ?>, '<?php echo addslashes($p['product_name']); ?>')" class="w-10 h-10 rounded-full bg-white border border-gray-100 text-gray-300 hover:text-kwikRed shadow-sm flex items-center justify-center"><i class="fa-solid fa-trash-can text-sm"></i></button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }
    return ob_get_clean();
}

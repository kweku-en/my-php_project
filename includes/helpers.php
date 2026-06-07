<?php

function formatMoney($amount) {
    return number_format((float) ($amount ?? 0), 2);
}

function formatMoneyDisplay($amount) {
    return 'GH₵ ' . formatMoney($amount);
}

function fetchSalesMetrics($conn, $dateWhere) {
    $salesWhere = str_replace(['s.created_at', 'sales.created_at'], 'created_at', $dateWhere);
    $revenueRes = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as revenue, COUNT(id) as total_tx FROM sales WHERE $salesWhere");
    $revenueRow = $revenueRes ? $revenueRes->fetch_assoc() : ['revenue' => 0, 'total_tx' => 0];

    $cogsRes = $conn->query("SELECT COALESCE(SUM(COALESCE(si.cost_price, p.cost_price) * si.quantity), 0) as cogs
        FROM sale_items si
        JOIN products p ON si.product_id = p.id
        JOIN sales s ON si.sale_id = s.id
        WHERE $dateWhere");
    $cogsRow = $cogsRes ? $cogsRes->fetch_assoc() : ['cogs' => 0];

    $revenue = (float) ($revenueRow['revenue'] ?? 0);
    $cogs = (float) ($cogsRow['cogs'] ?? 0);
    $profit = $revenue - $cogs;

    return [
        'revenue' => $revenue,
        'cogs' => $cogs,
        'profit' => $profit,
        'tx_count' => (int) ($revenueRow['total_tx'] ?? 0),
        'margin_pct' => $revenue > 0 ? round(($profit / $revenue) * 100, 1) : 0,
    ];
}

function calcChangePct($current, $previous) {
    if ($previous == 0) {
        return $current > 0 ? 100 : 0;
    }
    return round((($current - $previous) / $previous) * 100, 1);
}

define('INVENTORY_PER_PAGE', 20);

function getInventoryFilters() {
    return [
        'search' => trim($_GET['search'] ?? ''),
        'category' => $_GET['category'] ?? '',
        'stock' => $_GET['stock'] ?? '',
        'expiry' => $_GET['expiry'] ?? '',
    ];
}

function buildInventoryWhere($conn, $filters) {
    $conditions = ['p.is_active = 1'];

    if ($filters['search'] !== '') {
        $s = $conn->real_escape_string($filters['search']);
        $conditions[] = "(p.product_name LIKE '%$s%' OR p.barcode LIKE '%$s%')";
    }
    if ($filters['category'] !== '') {
        $conditions[] = 'p.category_id = ' . intval($filters['category']);
    }
    if ($filters['stock'] === 'low') {
        $conditions[] = 'p.stock_quantity > 0 AND p.stock_quantity <= p.reorder_level';
    } elseif ($filters['stock'] === 'out') {
        $conditions[] = 'p.stock_quantity <= 0';
    } elseif ($filters['stock'] === 'healthy') {
        $conditions[] = 'p.stock_quantity > p.reorder_level';
    }
    if ($filters['expiry'] === 'expired') {
        $conditions[] = 'p.expiry_date IS NOT NULL AND p.expiry_date < CURDATE()';
    } elseif ($filters['expiry'] === 'expiring') {
        $conditions[] = 'p.expiry_date IS NOT NULL AND p.expiry_date >= CURDATE() AND p.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)';
    }

    return implode(' AND ', $conditions);
}

function getInventoryProducts($conn, $filters, $page = 1, $perPage = INVENTORY_PER_PAGE) {
    $where = buildInventoryWhere($conn, $filters);
    $offset = max(0, ($page - 1) * $perPage);

    $countRes = $conn->query("SELECT COUNT(*) as total FROM products p WHERE $where");
    $total = $countRes ? (int) $countRes->fetch_assoc()['total'] : 0;

    $query = "SELECT p.*, c.category_name 
              FROM products p 
              LEFT JOIN categories c ON p.category_id = c.id 
              WHERE $where 
              ORDER BY p.stock_quantity ASC, p.product_name ASC 
              LIMIT $perPage OFFSET $offset";
    $result = $conn->query($query);
    $products = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
    }

    return [
        'products' => $products,
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'has_more' => ($offset + count($products)) < $total,
    ];
}

function getProductStockMeta($row) {
    $stock = (int) $row['stock_quantity'];
    $threshold = (int) $row['reorder_level'];

    if ($stock <= 0) {
        return ['label' => 'OUT OF STOCK', 'class' => 'bg-red-50 text-kwikRed', 'qty_class' => 'text-kwikRed font-black', 'badge' => 'bg-red-50 text-red-500', 'icon' => 'fa-circle-exclamation text-red-300'];
    }
    if ($stock <= $threshold) {
        return ['label' => 'LOW STOCK', 'class' => 'bg-orange-50 text-kwikAmber', 'qty_class' => 'text-kwikAmber font-bold', 'badge' => 'bg-orange-50 text-orange-500', 'icon' => 'fa-triangle-exclamation text-orange-300'];
    }
    return ['label' => 'HEALTHY', 'class' => 'bg-emerald-50 text-kwikTeal', 'qty_class' => 'text-gray-700 font-bold', 'badge' => 'bg-emerald-50 text-emerald-600', 'icon' => 'fa-circle-check text-emerald-100'];
}

function getExpiryMeta($expiryDate) {
    if (empty($expiryDate)) {
        return null;
    }
    $today = strtotime('today');
    $expiry = strtotime($expiryDate);
    if ($expiry < $today) {
        return ['label' => 'Expired', 'class' => 'bg-red-50 text-kwikRed'];
    }
    $days = (int) floor(($expiry - $today) / 86400);
    if ($days <= 30) {
        return ['label' => 'Expires in ' . $days . 'd', 'class' => 'bg-orange-50 text-kwikAmber'];
    }
    return ['label' => date('M j, Y', $expiry), 'class' => 'bg-gray-50 text-gray-400'];
}

function renderChangeBadge($pct) {
    if ($pct > 0) {
        return '<span class="inline-flex items-center gap-1 text-[10px] font-black text-emerald-600 bg-emerald-50 px-2 py-1 rounded-lg"><i class="fa-solid fa-arrow-trend-up"></i>+' . $pct . '%</span>';
    }
    if ($pct < 0) {
        return '<span class="inline-flex items-center gap-1 text-[10px] font-black text-red-500 bg-red-50 px-2 py-1 rounded-lg"><i class="fa-solid fa-arrow-trend-down"></i>' . $pct . '%</span>';
    }
    return '<span class="inline-flex items-center gap-1 text-[10px] font-black text-gray-400 bg-gray-100 px-2 py-1 rounded-lg"><i class="fa-solid fa-minus"></i>0%</span>';
}

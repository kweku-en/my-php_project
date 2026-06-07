<?php
session_start();
header('Content-Type: application/json');
require_once '../includes/db.php';
require_once '../includes/helpers.php';
require_once '../includes/inventory_render.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$filters = getInventoryFilters();
$page = max(1, intval($_GET['page'] ?? 1));
$data = getInventoryProducts($conn, $filters, $page);
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';

echo json_encode([
    'desktop_html' => renderInventoryDesktopRows($data['products'], $isAdmin),
    'mobile_html' => renderInventoryMobileCards($data['products'], $isAdmin),
    'total' => $data['total'],
    'page' => $data['page'],
    'has_more' => $data['has_more'],
    'showing' => min($data['page'] * $data['per_page'], $data['total']),
]);

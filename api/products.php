<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');

$db = getDB();

// Search by barcode or SKU
if (!empty($_GET['barcode'])) {
    $bc = sanitize($_GET['barcode']);
    $stmt = $db->prepare("SELECT ps.*, pm.model_name, pm.brand_id, pm.category_id, pm.warranty_months,
        pb.brand_name, pc.category_name
        FROM product_skus ps
        JOIN product_models pm ON ps.model_id=pm.id
        JOIN product_brands pb ON pm.brand_id=pb.id
        JOIN product_categories pc ON pm.category_id=pc.id
        WHERE (ps.barcode=? OR ps.sku_code=?) AND ps.status='active'
        LIMIT 5");
    $stmt->execute([$bc, $bc]);
    echo json_encode($stmt->fetchAll());
    exit;
}

// Get SKUs by model
if (!empty($_GET['model_id'])) {
    $stmt = $db->prepare("SELECT * FROM product_skus WHERE model_id=? AND status='active' ORDER BY sku_code");
    $stmt->execute([(int)$_GET['model_id']]);
    echo json_encode($stmt->fetchAll());
    exit;
}

// Get models by brand/category
if (!empty($_GET['brand_id']) || !empty($_GET['category_id'])) {
    $w = ['pm.status=\'active\''];
    $p = [];
    if (!empty($_GET['brand_id']))    { $w[] = 'pm.brand_id=?';    $p[] = (int)$_GET['brand_id']; }
    if (!empty($_GET['category_id'])) { $w[] = 'pm.category_id=?'; $p[] = (int)$_GET['category_id']; }
    $stmt = $db->prepare("SELECT pm.*, pb.brand_name, pc.category_name
        FROM product_models pm
        JOIN product_brands pb ON pm.brand_id=pb.id
        JOIN product_categories pc ON pm.category_id=pc.id
        WHERE ".implode(' AND ',$w)." ORDER BY pm.model_name");
    $stmt->execute($p);
    echo json_encode($stmt->fetchAll());
    exit;
}

echo json_encode([]);

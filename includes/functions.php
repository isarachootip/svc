<?php
require_once __DIR__ . '/config.php';

function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
function sanitize(string $str): string {
    return trim(strip_tags($str));
}
function formatDate(?string $date, string $fmt = 'd/m/Y'): string {
    if (!$date || $date === '0000-00-00') return '-';
    return date($fmt, strtotime($date));
}
function formatDateTime(?string $dt): string {
    if (!$dt || $dt === '0000-00-00 00:00:00') return '-';
    return date('d/m/Y H:i', strtotime($dt));
}
function formatMoney(float $n): string {
    return number_format($n, 2) . ' ฿';
}

// ---- Status Badges ----
function jobStatusBadge(string $status): string {
    $colors = JOB_STATUS_COLORS;
    $labels = JOB_STATUSES;
    $c = $colors[$status] ?? 'bg-gray-100 text-gray-600';
    $l = $labels[$status] ?? $status;
    return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold '.$c.'">'
           .e($l).'</span>';
}
function warrantyBadge(string $type): string {
    $colors = WARRANTY_COLORS;
    $labels = WARRANTY_TYPES;
    $icons  = ['in_warranty'=>'fa-shield-alt','out_warranty'=>'fa-shield','extended'=>'fa-shield-check'];
    $c = $colors[$type]  ?? 'bg-gray-100 text-gray-600';
    $l = $labels[$type]  ?? $type;
    $i = $icons[$type]   ?? 'fa-shield';
    return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold '.$c.'">
        <i class="fas '.$i.' text-xs"></i>'.$l.'</span>';
}
function sourceBadge(string $source): string {
    $colors = [
        'ไทวัสดุ' => 'bg-orange-100 text-orange-700',
        'HomePro' => 'bg-green-100 text-green-700',
        'Online'  => 'bg-gray-100 text-tw-brand',
        'Walk-in' => 'bg-gray-100 text-gray-700',
        'Other'   => 'bg-gray-100 text-gray-600',
    ];
    $c = $colors[$source] ?? 'bg-gray-100 text-gray-600';
    return '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium '.$c.'">'
           .e($source).'</span>';
}

// ---- Generate Job Number ----
function generateJobNo(): string {
    $db   = getDB();
    $date = date('Ymd');
    $stmt = $db->prepare("SELECT COUNT(*) FROM repair_jobs WHERE DATE(created_at) = CURRENT_DATE");
    $stmt->execute();
    $cnt = (int)$stmt->fetchColumn() + 1;
    return 'SVC-'.$date.'-'.str_pad($cnt, 4, '0', STR_PAD_LEFT);
}

// ---- Master data helpers ----
function getBranches(): array {
    return getDB()->query("SELECT * FROM branches WHERE status='active' ORDER BY branch_name")->fetchAll();
}
function getBrands(): array {
    return getDB()->query("SELECT * FROM product_brands WHERE status='active' ORDER BY brand_name")->fetchAll();
}
function getCategories(): array {
    return getDB()->query("SELECT * FROM product_categories WHERE status='active' ORDER BY category_name")->fetchAll();
}
function getModels(int $brandId = 0, int $catId = 0): array {
    $db = getDB();
    $w = ['pm.status=\'active\''];
    $p = [];
    if ($brandId) { $w[] = 'pm.brand_id=?'; $p[] = $brandId; }
    if ($catId)   { $w[] = 'pm.category_id=?'; $p[] = $catId; }
    $stmt = $db->prepare("SELECT pm.*, pb.brand_name, pc.category_name
        FROM product_models pm
        JOIN product_brands pb ON pm.brand_id=pb.id
        JOIN product_categories pc ON pm.category_id=pc.id
        WHERE ".implode(' AND ',$w)." ORDER BY pb.brand_name, pm.model_name");
    $stmt->execute($p);
    return $stmt->fetchAll();
}
function getSkus(int $modelId = 0): array {
    $db = getDB();
    if ($modelId) {
        $stmt = $db->prepare("SELECT * FROM product_skus WHERE model_id=? AND status='active' ORDER BY sku_code");
        $stmt->execute([$modelId]);
    } else {
        $stmt = $db->query("SELECT * FROM product_skus WHERE status='active' ORDER BY sku_code");
    }
    return $stmt->fetchAll();
}
function getUsers(string $role = ''): array {
    $db = getDB();
    if ($role) {
        $stmt = $db->prepare("SELECT * FROM users WHERE role=? AND status='active' ORDER BY full_name");
        $stmt->execute([$role]);
    } else {
        $stmt = $db->query("SELECT * FROM users WHERE status='active' ORDER BY role, full_name");
    }
    return $stmt->fetchAll();
}
function findCustomerByPhone(string $phone): ?array {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM customers WHERE phone=? OR phone2=? LIMIT 1");
    $stmt->execute([$phone, $phone]);
    return $stmt->fetch() ?: null;
}

// ---- Flash messages ----
function flash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $msg];
}
function renderFlash(): void {
    if (empty($_SESSION['flash'])) return;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $cfg = [
        'success' => ['bg-green-50 border-green-400 text-green-800', 'fa-check-circle'],
        'error'   => ['bg-red-50 border-red-400 text-red-800',       'fa-times-circle'],
        'warning' => ['bg-yellow-50 border-yellow-400 text-yellow-800','fa-exclamation-triangle'],
        'info'    => ['bg-tw-brand-soft border-tw-brand text-tw-brand',    'fa-info-circle'],
    ];
    [$cls, $icon] = $cfg[$f['type']] ?? $cfg['info'];
    echo '<div class="border-l-4 p-4 mb-4 rounded-r flex items-center gap-3 '.$cls.'" id="flash-msg">
        <i class="fas '.$icon.' text-lg"></i>
        <span class="flex-1">'.e($f['message']).'</span>
        <button onclick="this.parentElement.remove()" class="text-current opacity-50 hover:opacity-100">
            <i class="fas fa-times"></i></button>
    </div>';
}

// ---- Pagination ----
function pagination(int $total, int $perPage, int $page, string $baseUrl): string {
    if ($total <= $perPage) return '';
    $pages = (int)ceil($total / $perPage);
    $from  = ($page-1)*$perPage + 1;
    $to    = min($page*$perPage, $total);
    $html  = '<div class="flex flex-col sm:flex-row items-center justify-between gap-2 mt-4">';
    $html .= '<span class="text-sm text-gray-500">แสดง '.$from.'-'.$to.' จาก '.number_format($total).' รายการ</span>';
    $html .= '<div class="flex gap-1">';
    if ($page > 1)
        $html .= '<a href="'.$baseUrl.'&page='.($page-1).'" class="px-3 py-1.5 rounded border border-gray-200 text-sm hover:bg-gray-50"><i class="fas fa-chevron-left text-xs"></i></a>';
    for ($i = max(1,$page-2); $i <= min($pages,$page+2); $i++) {
        $act = $i===$page ? 'bg-tw-brand text-white border-tw-brand' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50';
        $html .= '<a href="'.$baseUrl.'&page='.$i.'" class="px-3 py-1.5 rounded border text-sm '.$act.'">'.$i.'</a>';
    }
    if ($page < $pages)
        $html .= '<a href="'.$baseUrl.'&page='.($page+1).'" class="px-3 py-1.5 rounded border border-gray-200 text-sm hover:bg-gray-50"><i class="fas fa-chevron-right text-xs"></i></a>';
    $html .= '</div></div>';
    return $html;
}

// ---- Activity log ----
function logActivity(string $action, string $module, ?int $recordId = null, ?string $desc = null): void {
    try {
        $db = getDB();
        $db->prepare("INSERT INTO activity_logs (user_id,action,module,record_id,description,ip_address) VALUES (?,?,?,?,?,?)")
           ->execute([$_SESSION['user_id']??null, $action, $module, $recordId, $desc, $_SERVER['REMOTE_ADDR']??'127.0.0.1']);
    } catch (Exception $e) { /* silent */ }
}

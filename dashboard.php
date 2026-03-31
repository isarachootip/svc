<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$db   = getDB();
$role = $_SESSION['user_role'];

// Stats
$today    = date('Y-m-d');
$thisMonth = date('Y-m');

// All roles: count by status
$stats = [];
$statusRows = $db->query("SELECT status, COUNT(*) as cnt FROM repair_jobs GROUP BY status")->fetchAll();
foreach ($statusRows as $r) $stats[$r['status']] = (int)$r['cnt'];

$totalJobs   = array_sum($stats);
$inProgress  = ($stats['in_repair'] ?? 0) + ($stats['waiting_parts'] ?? 0) + ($stats['sent_to_center'] ?? 0);
$readyReturn = $stats['ready_return'] ?? 0;
$todayNew    = (int)$db->query("SELECT COUNT(*) FROM repair_jobs WHERE DATE(created_at)='$today'")->fetchColumn();
$overdue     = (int)$db->query("SELECT COUNT(*) FROM repair_jobs WHERE promised_date < '$today' AND status NOT IN ('returned','cancelled','cannot_repair')")->fetchColumn();

// Monthly stats
$monthJobs    = (int)$db->query("SELECT COUNT(*) FROM repair_jobs WHERE TO_CHAR(created_at,'YYYY-MM')='$thisMonth'")->fetchColumn();
$monthReturned= (int)$db->query("SELECT COUNT(*) FROM repair_jobs WHERE TO_CHAR(return_date,'YYYY-MM')='$thisMonth'")->fetchColumn();
$monthRevenue = (float)$db->query("SELECT COALESCE(SUM(total_cost),0) FROM repair_jobs WHERE TO_CHAR(return_date,'YYYY-MM')='$thisMonth' AND payment_status='paid'")->fetchColumn();

// Warranty breakdown
$wStats = $db->query("SELECT warranty_type, COUNT(*) as cnt FROM repair_jobs GROUP BY warranty_type")->fetchAll();
$wCount = array_column($wStats, 'cnt', 'warranty_type');

// Recent jobs
$recent = $db->query("SELECT rj.*, u.full_name as cs_name FROM repair_jobs rj
    LEFT JOIN users u ON rj.cs_id=u.id
    ORDER BY rj.created_at DESC LIMIT 8")->fetchAll();

// Overdue list
$overdueJobs = $db->query("SELECT rj.* FROM repair_jobs rj
    WHERE promised_date < '$today' AND status NOT IN ('returned','cancelled','cannot_repair')
    ORDER BY promised_date ASC LIMIT 5")->fetchAll();

$pageTitle = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>
<?php renderFlash(); ?>

<!-- Welcome -->
<div class="mb-6">
    <h2 class="text-xl font-bold text-gray-800">
        สวัสดี, <?= e($_SESSION['full_name']) ?> <span class="text-tw-brand">👋</span>
    </h2>
    <p class="text-sm text-gray-500"><?= date('l, j F Y') ?> | <?= e(ROLE_NAMES[$role]) ?></p>
</div>

<!-- KPI Cards -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <?php
    $cards = [
        ['รับงานวันนี้',   $todayNew,    'fa-plus-circle',    'from-tw-brand to-tw-brand-hover',    '/modules/cs/index.php'],
        ['กำลังซ่อม',      $inProgress,  'fa-wrench',         'from-amber-400 to-amber-500', '/modules/gr/index.php?status=in_repair'],
        ['พร้อมส่งคืน',   $readyReturn, 'fa-box',            'from-emerald-600 to-emerald-700', '/modules/dc/index.php'],
        ['เกินกำหนด',      $overdue,     'fa-exclamation-triangle', 'from-red-600 to-red-700', '/modules/cs/index.php'],
    ];
    foreach ($cards as [$label, $val, $icon, $grad, $link]):
    ?>
    <a href="<?= APP_URL.$link ?>"
       class="bg-gradient-to-br <?= $grad ?> rounded-lg p-5 text-white shadow-sm hover:shadow-md transition-all hover:-translate-y-0.5">
        <div class="flex items-center justify-between mb-2">
            <i class="fas <?= $icon ?> text-white/80 text-xl"></i>
            <?php if ($label === 'เกินกำหนด' && $val > 0): ?>
            <span class="bg-white/20 text-xs px-1.5 py-0.5 rounded-full">⚠️</span>
            <?php endif; ?>
        </div>
        <div class="text-3xl font-bold"><?= number_format($val) ?></div>
        <div class="text-white/80 text-sm mt-1"><?= $label ?></div>
    </a>
    <?php endforeach; ?>
</div>

<!-- Second row -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-5">
        <div class="flex items-center gap-2 mb-1">
            <div class="w-8 h-8 bg-gray-100 rounded-md flex items-center justify-center">
                <i class="fas fa-clipboard-list text-tw-brand text-sm"></i>
            </div>
            <span class="text-sm text-gray-500">งานทั้งหมด</span>
        </div>
        <div class="text-2xl font-bold text-gray-800"><?= number_format($totalJobs) ?></div>
    </div>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <div class="flex items-center gap-2 mb-1">
            <div class="w-8 h-8 bg-green-100 rounded-xl flex items-center justify-center">
                <i class="fas fa-check-circle text-green-600 text-sm"></i>
            </div>
            <span class="text-sm text-gray-500">ส่งคืนเดือนนี้</span>
        </div>
        <div class="text-2xl font-bold text-gray-800"><?= number_format($monthReturned) ?></div>
    </div>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <div class="flex items-center gap-2 mb-1">
            <div class="w-8 h-8 bg-green-100 rounded-xl flex items-center justify-center">
                <i class="fas fa-shield-alt text-green-600 text-sm"></i>
            </div>
            <span class="text-sm text-gray-500">ในประกัน</span>
        </div>
        <div class="text-2xl font-bold text-gray-800"><?= number_format($wCount['in_warranty'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <div class="flex items-center gap-2 mb-1">
            <div class="w-8 h-8 bg-orange-100 rounded-xl flex items-center justify-center">
                <i class="fas fa-receipt text-orange-600 text-sm"></i>
            </div>
            <span class="text-sm text-gray-500">รายได้เดือนนี้</span>
        </div>
        <div class="text-2xl font-bold text-gray-800"><?= number_format($monthRevenue, 0) ?>฿</div>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-5">

<!-- Status donut summary -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
    <h3 class="font-semibold text-gray-800 mb-4 flex items-center gap-2">
        <i class="fas fa-chart-pie text-tw-brand"></i> สรุปสถานะงาน
    </h3>
    <div class="space-y-2.5">
        <?php
        $displayStatuses = [
            'received'       => ['รอรับเข้าศูนย์', 'bg-tw-brand'],
            'sent_to_center' => ['รับเข้าศูนย์แล้ว', 'bg-gray-500'],
            'in_repair'      => ['กำลังซ่อม', 'bg-yellow-500'],
            'waiting_parts'  => ['รอชิ้นส่วน', 'bg-orange-500'],
            'repaired'       => ['ซ่อมเสร็จ', 'bg-teal-500'],
            'qc_pass'        => ['ผ่าน QC', 'bg-green-500'],
            'ready_return'   => ['พร้อมส่งคืน', 'bg-purple-500'],
            'returned'       => ['ส่งคืนแล้ว', 'bg-green-700'],
        ];
        foreach ($displayStatuses as $sk => [$sl, $sc]):
            $cnt = $stats[$sk] ?? 0;
            if ($cnt === 0) continue;
            $pct = $totalJobs > 0 ? round($cnt/$totalJobs*100) : 0;
        ?>
        <div>
            <div class="flex justify-between text-sm mb-1">
                <span class="text-gray-600"><?= $sl ?></span>
                <span class="font-semibold text-gray-800"><?= $cnt ?></span>
            </div>
            <div class="w-full bg-gray-100 rounded-full h-1.5">
                <div class="<?= $sc ?> h-1.5 rounded-full transition-all" style="width:<?= $pct ?>%"></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Overdue jobs -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
    <h3 class="font-semibold text-gray-800 mb-4 flex items-center gap-2">
        <i class="fas fa-exclamation-triangle text-red-500"></i> เกินกำหนด
        <?php if ($overdue): ?><span class="bg-red-100 text-red-600 text-xs px-2 py-0.5 rounded-full"><?= $overdue ?></span><?php endif; ?>
    </h3>
    <?php if (empty($overdueJobs)): ?>
    <div class="text-center text-gray-400 py-6">
        <i class="fas fa-check-circle text-4xl mb-2 block text-green-400"></i>
        <p class="text-sm">ไม่มีงานเกินกำหนด ✅</p>
    </div>
    <?php else: ?>
    <div class="space-y-2">
        <?php foreach ($overdueJobs as $j): ?>
        <a href="<?= APP_URL ?>/modules/cs/view.php?id=<?= $j['id'] ?>"
           class="flex items-center gap-3 p-3 bg-red-50 border border-red-100 rounded-xl hover:bg-red-100 transition-colors">
            <div class="flex-1 min-w-0">
                <div class="font-mono text-xs text-red-600 font-semibold"><?= e($j['job_no']) ?></div>
                <div class="text-sm font-medium text-gray-700 truncate"><?= e($j['customer_name']) ?></div>
                <div class="text-xs text-gray-400 truncate"><?= e($j['brand_name'].' '.$j['model_name']) ?></div>
            </div>
            <div class="text-right flex-shrink-0">
                <?= jobStatusBadge($j['status']) ?>
                <div class="text-xs text-red-500 mt-1">นัด: <?= formatDate($j['promised_date']) ?></div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Warranty breakdown -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
    <h3 class="font-semibold text-gray-800 mb-4 flex items-center gap-2">
        <i class="fas fa-shield-alt text-green-600"></i> แยกตามประกัน
    </h3>
    <?php
    $wItems = [
        'in_warranty'  => ['ในประกัน',     'bg-green-100 text-green-700',  'fa-shield-alt'],
        'out_warranty' => ['นอกประกัน',    'bg-red-100 text-red-700',      'fa-shield'],
        'extended'     => ['ประกันเพิ่มเติม','bg-amber-50 text-amber-900',  'fa-shield-check'],
    ];
    foreach ($wItems as $wk => [$wl, $wc, $wi]):
        $cnt = $wCount[$wk] ?? 0;
    ?>
    <div class="flex items-center gap-3 p-3 rounded-xl <?= $wc ?> mb-2">
        <div class="w-10 h-10 rounded-xl bg-white/50 flex items-center justify-center">
            <i class="fas <?= $wi ?> text-lg"></i>
        </div>
        <div class="flex-1">
            <div class="font-semibold text-sm"><?= $wl ?></div>
        </div>
        <div class="text-2xl font-bold"><?= $cnt ?></div>
    </div>
    <?php endforeach; ?>

    <!-- Source: ไทวัสดุ -->
    <?php
    $twCount = (int)$db->query("SELECT COUNT(*) FROM repair_jobs WHERE source='ไทวัสดุ'")->fetchColumn();
    ?>
    <div class="mt-4 p-3 bg-orange-50 border border-orange-100 rounded-xl flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-orange-100 flex items-center justify-center">
            <i class="fas fa-store text-orange-600 text-lg"></i>
        </div>
        <div class="flex-1">
            <div class="font-semibold text-sm text-orange-700">จาก ไทวัสดุ</div>
            <div class="text-xs text-orange-500">สินค้าที่ซื้อจาก ไทวัสดุ</div>
        </div>
        <div class="text-2xl font-bold text-orange-700"><?= $twCount ?></div>
    </div>
</div>

</div>

<!-- Recent jobs -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
        <h3 class="font-semibold text-gray-800 flex items-center gap-2">
            <i class="fas fa-clock text-tw-brand"></i> งานซ่อมล่าสุด
        </h3>
        <a href="<?= APP_URL ?>/modules/cs/index.php" class="text-tw-brand hover:text-tw-brand-hover text-sm font-medium">ดูทั้งหมด →</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Job No.</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">ลูกค้า</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden md:table-cell">สินค้า</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden lg:table-cell">ประกัน</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">สถานะ</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden xl:table-cell">วันรับ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($recent as $j): ?>
                <tr class="hover:bg-gray-50 transition-colors cursor-pointer"
                    onclick="window.location='<?= APP_URL ?>/modules/cs/view.php?id=<?= $j['id'] ?>'">
                    <td class="px-4 py-3 font-mono text-tw-brand font-semibold text-xs"><?= e($j['job_no']) ?></td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-gray-800"><?= e($j['customer_name']) ?></div>
                        <div class="text-xs text-gray-400"><?= e($j['customer_phone']) ?></div>
                    </td>
                    <td class="px-4 py-3 hidden md:table-cell">
                        <div class="text-xs font-medium"><?= e($j['brand_name'].' '.$j['model_name']) ?></div>
                        <?php if ($j['serial_no']): ?><div class="text-xs text-gray-400 font-mono">S/N: <?= e($j['serial_no']) ?></div><?php endif; ?>
                    </td>
                    <td class="px-4 py-3 hidden lg:table-cell"><?= warrantyBadge($j['warranty_type']) ?></td>
                    <td class="px-4 py-3"><?= jobStatusBadge($j['status']) ?></td>
                    <td class="px-4 py-3 hidden xl:table-cell text-xs text-gray-400">
                        <?= formatDateTime($j['received_date'] ?: $j['created_at']) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

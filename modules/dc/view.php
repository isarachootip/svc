<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
if (!hasPermission('dc')) { header('Location: '.APP_URL.'/dashboard.php'); exit; }

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT rj.*, u1.full_name as cs_name, u2.full_name as technician_name, b.branch_name
    FROM repair_jobs rj
    LEFT JOIN users u1 ON rj.cs_id=u1.id
    LEFT JOIN users u2 ON rj.technician_id=u2.id
    LEFT JOIN branches b ON rj.branch_id=b.id
    WHERE rj.id=?");
$stmt->execute([$id]);
$job = $stmt->fetch();
if (!$job) { flash('error','ไม่พบข้อมูล'); header('Location: '.APP_URL.'/modules/dc/index.php'); exit; }

$logs = $db->prepare("SELECT rl.*, u.full_name FROM repair_logs rl LEFT JOIN users u ON rl.created_by=u.id WHERE rl.job_id=? ORDER BY rl.created_at ASC");
$logs->execute([$id]); $logs = $logs->fetchAll();

$parts = $db->prepare("SELECT * FROM repair_parts WHERE job_id=? ORDER BY created_at");
$parts->execute([$id]); $parts = $parts->fetchAll();

// Handle return
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action  = sanitize($_POST['action']);
    $note    = sanitize($_POST['note'] ?? '');
    $oldStat = $job['status'];
    $newStat = null;

    if ($action === 'return_to_customer' && $job['status'] === 'ready_return') {
        $newStat = 'returned';
        $payStatus = sanitize($_POST['payment_status'] ?? 'unpaid');
        $db->prepare("UPDATE repair_jobs SET status='returned', return_date=NOW(), payment_status=?, return_note=?, updated_at=NOW() WHERE id=?")
           ->execute([$payStatus, $note, $id]);
        $db->prepare("INSERT INTO repair_logs (job_id,old_status,new_status,note,created_by) VALUES (?,?,?,?,?)")
           ->execute([$id, $oldStat, 'returned', $note, $_SESSION['user_id']]);
        logActivity('RETURN_JOB','dc',$id,"Returned job $job[job_no]");
        flash('success','ส่งคืนสินค้าให้ลูกค้าสำเร็จ!');
        header('Location: '.$_SERVER['REQUEST_URI']); exit;
    }
}

$pageTitle = 'ส่งคืน '.$job['job_no'];
include __DIR__ . '/../../includes/header.php';
?>
<?php renderFlash(); ?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
    <nav class="flex items-center gap-2 text-sm text-gray-500">
        <a href="<?= APP_URL ?>/dashboard.php" class="hover:text-purple-600"><i class="fas fa-home"></i></a>
        <i class="fas fa-chevron-right text-xs"></i>
        <a href="<?= APP_URL ?>/modules/dc/index.php" class="hover:text-purple-600">ส่งคืน</a>
        <i class="fas fa-chevron-right text-xs"></i>
        <span class="font-mono font-semibold text-gray-800"><?= e($job['job_no']) ?></span>
    </nav>
    <button onclick="window.print()"
        class="flex items-center gap-1.5 px-3 py-2 border border-gray-200 rounded-xl text-sm text-gray-600 hover:bg-gray-50">
        <i class="fas fa-print"></i> พิมพ์ใบรับคืน
    </button>
</div>

<!-- Banner -->
<div class="rounded-2xl p-5 mb-5
    <?= $job['status']==='returned' ? 'bg-green-50 border border-green-200' : 'bg-purple-50 border border-purple-200' ?>">
    <div class="flex flex-wrap items-center gap-3 mb-2">
        <span class="text-xl font-bold font-mono text-gray-800"><?= e($job['job_no']) ?></span>
        <?= jobStatusBadge($job['status']) ?>
        <?= warrantyBadge($job['warranty_type']) ?>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
        <div>
            <span class="text-xs text-gray-400">ลูกค้า</span>
            <p class="font-semibold"><?= e($job['customer_name']) ?></p>
        </div>
        <div>
            <span class="text-xs text-gray-400">เบอร์โทร</span>
            <p><?= e($job['customer_phone']) ?></p>
        </div>
        <div>
            <span class="text-xs text-gray-400">สินค้า</span>
            <p class="font-medium"><?= e($job['brand_name'].' '.$job['model_name']) ?></p>
        </div>
        <div>
            <span class="text-xs text-gray-400">S/N</span>
            <p class="font-mono text-sm"><?= e($job['serial_no'] ?: '-') ?></p>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
<div class="xl:col-span-2 space-y-5">

    <!-- Repair summary -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <h3 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
            <i class="fas fa-clipboard-check text-purple-600"></i> สรุปงานซ่อม
        </h3>
        <div class="grid grid-cols-2 gap-4 text-sm mb-4">
            <div>
                <p class="text-xs text-gray-400">อาการที่แจ้ง</p>
                <p class="mt-0.5"><?= e($job['symptom']) ?></p>
            </div>
            <?php if ($job['repair_note']): ?>
            <div>
                <p class="text-xs text-gray-400">บันทึกการซ่อม</p>
                <p class="mt-0.5"><?= e($job['repair_note']) ?></p>
            </div>
            <?php endif; ?>
            <?php if ($job['accessories']): ?>
            <div>
                <p class="text-xs text-gray-400">อุปกรณ์</p>
                <p><?= e($job['accessories']) ?></p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Parts -->
        <?php if (!empty($parts)): ?>
        <div class="border-t pt-4">
            <p class="text-xs font-semibold text-gray-500 uppercase mb-2">อะไหล่ที่ใช้</p>
            <table class="w-full text-sm">
                <thead class="bg-gray-50"><tr>
                    <th class="px-3 py-2 text-left text-xs text-gray-500">อะไหล่</th>
                    <th class="px-3 py-2 text-right text-xs text-gray-500">จำนวน</th>
                    <th class="px-3 py-2 text-right text-xs text-gray-500">รวม</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($parts as $p): ?>
                    <tr>
                        <td class="px-3 py-2"><?= e($p['part_name']) ?></td>
                        <td class="px-3 py-2 text-right"><?= $p['quantity'] ?></td>
                        <td class="px-3 py-2 text-right"><?= formatMoney($p['total_price']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Cost -->
        <div class="border-t pt-4 mt-4">
            <div class="flex justify-between text-sm mb-1">
                <span class="text-gray-500">ค่าอะไหล่</span>
                <span><?= formatMoney($job['parts_cost']) ?></span>
            </div>
            <div class="flex justify-between text-sm mb-1">
                <span class="text-gray-500">ค่าแรง</span>
                <span><?= formatMoney($job['labor_cost']) ?></span>
            </div>
            <?php if ($job['discount'] > 0): ?>
            <div class="flex justify-between text-sm text-red-500 mb-1">
                <span>ส่วนลด</span>
                <span>-<?= formatMoney($job['discount']) ?></span>
            </div>
            <?php endif; ?>
            <div class="flex justify-between font-bold text-tw-brand-hover text-lg border-t pt-2 mt-2">
                <span>ยอดรวม</span>
                <span><?= formatMoney($job['total_cost']) ?></span>
            </div>
            <?php if ($job['warranty_type'] === 'in_warranty'): ?>
            <p class="text-center text-sm text-green-600 mt-1 font-semibold">ในประกัน — ไม่มีค่าใช้จ่าย</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Return action -->
    <?php if ($job['status'] === 'ready_return' && hasPermission('dc')): ?>
    <div class="bg-white rounded-2xl shadow-sm border border-green-200 p-5">
        <h3 class="font-semibold text-green-700 mb-3 flex items-center gap-2">
            <i class="fas fa-hand-holding"></i> ส่งมอบสินค้าให้ลูกค้า
        </h3>
        <form method="POST" class="space-y-4">
            <?php if ($job['warranty_type'] !== 'in_warranty' && $job['total_cost'] > 0): ?>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">สถานะการชำระเงิน</label>
                <div class="flex gap-3">
                    <?php
                    $pstats = ['unpaid'=>['ยังไม่ชำระ','bg-red-500'],'paid'=>['ชำระแล้ว','bg-green-500'],'waived'=>['ยกเว้น','bg-gray-500']];
                    foreach ($pstats as $pk => [$pl, $pc]):
                    ?>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="payment_status" value="<?= $pk ?>"
                            <?= $pk==='paid'?'checked':'' ?> class="accent-green-600">
                        <span class="text-sm"><?= $pl ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php else: ?>
            <input type="hidden" name="payment_status" value="waived">
            <?php endif; ?>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">หมายเหตุการส่งคืน</label>
                <textarea name="note" rows="2"
                    placeholder="เช่น ลูกค้ารับสินค้าแล้ว ตรวจสอบปกติ"
                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500"></textarea>
            </div>

            <button name="action" value="return_to_customer"
                class="w-full bg-green-600 hover:bg-green-700 text-white py-3 rounded-xl font-bold text-lg flex items-center justify-center gap-2"
                onclick="return confirm('ยืนยันส่งคืนสินค้าให้ลูกค้าแล้ว?')">
                <i class="fas fa-check-circle"></i> ยืนยันส่งคืนลูกค้าแล้ว
            </button>
        </form>
    </div>
    <?php elseif ($job['status'] === 'returned'): ?>
    <div class="bg-green-50 border border-green-200 rounded-2xl p-5 text-center">
        <i class="fas fa-check-circle text-green-500 text-4xl mb-2"></i>
        <h3 class="font-bold text-green-700 text-lg">ส่งคืนลูกค้าเรียบร้อยแล้ว</h3>
        <p class="text-sm text-gray-600"><?= formatDateTime($job['return_date']) ?></p>
    </div>
    <?php elseif ($job['status'] === 'cannot_repair'): ?>
    <div class="bg-red-50 border border-red-200 rounded-2xl p-5 text-center">
        <i class="fas fa-times-circle text-red-500 text-4xl mb-2"></i>
        <h3 class="font-bold text-red-700 text-lg">ซ่อมไม่ได้ — คืนสินค้าตามสภาพ</h3>
        <form method="POST" class="mt-3 space-y-2">
            <textarea name="note" rows="2" placeholder="หมายเหตุ..."
                class="w-full border border-red-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-400"></textarea>
            <input type="hidden" name="payment_status" value="waived">
            <button name="action" value="return_to_customer"
                class="w-full bg-red-600 hover:bg-red-700 text-white py-2.5 rounded-xl font-semibold"
                onclick="return confirm('ยืนยันคืนสินค้า?')">
                <i class="fas fa-undo"></i> ยืนยันคืนสินค้าให้ลูกค้า
            </button>
        </form>
    </div>
    <?php endif; ?>

</div><!-- end left -->

<!-- Timeline -->
<div class="space-y-5">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <h3 class="font-semibold text-gray-800 mb-4 flex items-center gap-2">
            <i class="fas fa-history text-purple-600"></i> ประวัติ
        </h3>
        <div class="relative">
            <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gray-100"></div>
            <div class="space-y-3">
                <?php foreach ($logs as $log): ?>
                <div class="flex gap-3 relative">
                    <div class="w-8 h-8 rounded-full bg-purple-100 border-2 border-white flex items-center justify-center flex-shrink-0 z-10 text-xs">
                        <i class="fas fa-circle text-purple-500"></i>
                    </div>
                    <div class="flex-1 pb-2">
                        <div class="text-xs text-gray-400"><?= formatDateTime($log['created_at']) ?></div>
                        <?php if ($log['new_status']): ?>
                        <div class="flex items-center gap-1 mt-0.5 flex-wrap">
                            <?php if ($log['old_status']): ?>
                                <?= jobStatusBadge($log['old_status']) ?>
                                <i class="fas fa-arrow-right text-xs text-gray-300"></i>
                            <?php endif; ?>
                            <?= jobStatusBadge($log['new_status']) ?>
                        </div>
                        <?php endif; ?>
                        <?php if ($log['note']): ?><p class="text-xs text-gray-600 mt-0.5"><?= e($log['note']) ?></p><?php endif; ?>
                        <p class="text-xs text-gray-400"><?= e($log['full_name'] ?? '') ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

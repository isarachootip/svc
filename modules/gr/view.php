<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
if (!hasPermission('gr')) { header('Location: '.APP_URL.'/dashboard.php'); exit; }

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT rj.*, u1.full_name as cs_name, u2.full_name as technician_name,
    b.branch_name FROM repair_jobs rj
    LEFT JOIN users u1 ON rj.cs_id=u1.id
    LEFT JOIN users u2 ON rj.technician_id=u2.id
    LEFT JOIN branches b ON rj.branch_id=b.id
    WHERE rj.id=?");
$stmt->execute([$id]);
$job = $stmt->fetch();
if (!$job) { flash('error','ไม่พบข้อมูล'); header('Location: '.APP_URL.'/modules/gr/index.php'); exit; }

$logs = $db->prepare("SELECT rl.*, u.full_name FROM repair_logs rl LEFT JOIN users u ON rl.created_by=u.id WHERE rl.job_id=? ORDER BY rl.created_at ASC");
$logs->execute([$id]); $logs = $logs->fetchAll();

$technicians = getUsers('GR');

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action  = sanitize($_POST['action']);
    $note    = sanitize($_POST['note'] ?? '');
    $oldStat = $job['status'];
    $newStat = null;

    switch ($action) {
        case 'accept_to_center':
            if ($job['status'] === 'received') {
                $newStat = 'sent_to_center';
                $db->prepare("UPDATE repair_jobs SET status=?, sent_date=NOW(), gr_id=?, updated_at=NOW() WHERE id=?")
                   ->execute([$newStat, $_SESSION['user_id'], $id]);
            }
            break;
        case 'start_repair':
            if ($job['status'] === 'sent_to_center') {
                $newStat = 'in_repair';
                $techId  = (int)($_POST['technician_id'] ?? 0) ?: null;
                $db->prepare("UPDATE repair_jobs SET status=?, repair_start_date=NOW(), technician_id=?, updated_at=NOW() WHERE id=?")
                   ->execute([$newStat, $techId, $id]);
            }
            break;
        case 'waiting_parts':
            if (in_array($job['status'], ['in_repair','sent_to_center'])) {
                $newStat = 'waiting_parts';
                $db->prepare("UPDATE repair_jobs SET status=?, updated_at=NOW() WHERE id=?")->execute([$newStat, $id]);
            }
            break;
        case 'repaired':
            if (in_array($job['status'], ['in_repair','waiting_parts'])) {
                $newStat    = 'repaired';
                $parts_cost = (float)($_POST['parts_cost'] ?? 0);
                $labor_cost = (float)($_POST['labor_cost'] ?? 0);
                $discount   = (float)($_POST['discount']   ?? 0);
                $total      = $parts_cost + $labor_cost - $discount;
                $repair_note= sanitize($_POST['repair_note'] ?? '');
                $db->prepare("UPDATE repair_jobs SET status=?, repair_end_date=NOW(),
                    parts_cost=?, labor_cost=?, discount=?, actual_cost=?, total_cost=?,
                    repair_note=?, updated_at=NOW() WHERE id=?")
                   ->execute([$newStat, $parts_cost, $labor_cost, $discount, $total, $total, $repair_note, $id]);
                // Insert parts
                if (!empty($_POST['part_name'])) {
                    foreach ($_POST['part_name'] as $idx => $pname) {
                        $pname = sanitize($pname);
                        if (!$pname) continue;
                        $pcode = sanitize($_POST['part_code'][$idx] ?? '');
                        $pqty  = (float)($_POST['part_qty'][$idx] ?? 1);
                        $pprice= (float)($_POST['part_price'][$idx] ?? 0);
                        $ptotal= $pqty * $pprice;
                        $db->prepare("INSERT INTO repair_parts (job_id,part_name,part_code,quantity,unit_price,total_price,created_by) VALUES (?,?,?,?,?,?,?)")
                           ->execute([$id,$pname,$pcode,$pqty,$pprice,$ptotal,$_SESSION['user_id']]);
                    }
                }
            }
            break;
        case 'qc_pass':
            if ($job['status'] === 'repaired') {
                $newStat = 'qc_pass';
                $db->prepare("UPDATE repair_jobs SET status=?, updated_at=NOW() WHERE id=?")->execute([$newStat, $id]);
            }
            break;
        case 'qc_fail':
            if ($job['status'] === 'repaired') {
                $newStat = 'qc_fail';
                $db->prepare("UPDATE repair_jobs SET status=?, updated_at=NOW() WHERE id=?")->execute([$newStat, $id]);
            }
            break;
        case 'ready_return':
            if ($job['status'] === 'qc_pass') {
                $newStat = 'ready_return';
                $db->prepare("UPDATE repair_jobs SET status=?, updated_at=NOW() WHERE id=?")->execute([$newStat, $id]);
            }
            break;
        case 'cannot_repair':
            if (in_array($job['status'], ['in_repair','waiting_parts','sent_to_center'])) {
                $newStat = 'cannot_repair';
                $db->prepare("UPDATE repair_jobs SET status=?, updated_at=NOW() WHERE id=?")->execute([$newStat, $id]);
            }
            break;
    }

    if ($newStat) {
        $db->prepare("INSERT INTO repair_logs (job_id,old_status,new_status,note,created_by) VALUES (?,?,?,?,?)")
           ->execute([$id, $oldStat, $newStat, $note, $_SESSION['user_id']]);
        logActivity('UPDATE_STATUS','gr',$id,"$oldStat → $newStat");
        flash('success','อัปเดตสถานะสำเร็จ: '.JOB_STATUSES[$newStat]);
        header('Location: '.$_SERVER['REQUEST_URI']); exit;
    }

    // Re-fetch
    $stmt->execute([$id]); $job = $stmt->fetch();
}

$pageTitle = 'รายละเอียดงานซ่อม '.$job['job_no'];
include __DIR__ . '/../../includes/header.php';
?>
<?php renderFlash(); ?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
    <nav class="flex items-center gap-2 text-sm text-gray-500">
        <a href="<?= APP_URL ?>/dashboard.php" class="hover:text-tw-brand"><i class="fas fa-home"></i></a>
        <i class="fas fa-chevron-right text-xs"></i>
        <a href="<?= APP_URL ?>/modules/gr/index.php" class="hover:text-tw-brand">รับสินค้า</a>
        <i class="fas fa-chevron-right text-xs"></i>
        <span class="font-mono font-semibold text-gray-800"><?= e($job['job_no']) ?></span>
    </nav>
</div>

<!-- Banner -->
<div class="rounded-2xl p-4 mb-5 <?= $job['warranty_type']==='in_warranty'?'bg-green-50 border border-green-200':'bg-orange-50 border border-orange-200' ?>">
    <div class="flex flex-wrap items-center gap-3">
        <span class="text-xl font-bold font-mono text-gray-800"><?= e($job['job_no']) ?></span>
        <?= jobStatusBadge($job['status']) ?>
        <?= warrantyBadge($job['warranty_type']) ?>
        <?= sourceBadge($job['source']) ?>
    </div>
    <div class="text-sm text-gray-600 mt-2 grid grid-cols-2 sm:grid-cols-4 gap-2">
        <div><span class="text-gray-400 text-xs">ลูกค้า</span><br><strong><?= e($job['customer_name']) ?></strong></div>
        <div><span class="text-gray-400 text-xs">เบอร์</span><br><?= e($job['customer_phone']) ?></div>
        <div><span class="text-gray-400 text-xs">สินค้า</span><br><?= e($job['brand_name'].' '.$job['model_name']) ?></div>
        <div><span class="text-gray-400 text-xs">S/N</span><br><span class="font-mono"><?= e($job['serial_no'] ?: '-') ?></span></div>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
<div class="xl:col-span-2 space-y-5">

    <!-- Symptom -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <h3 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
            <i class="fas fa-exclamation-triangle text-orange-500"></i> อาการที่ลูกค้าแจ้ง
        </h3>
        <p class="text-gray-800 bg-orange-50 rounded-xl px-4 py-3 border border-orange-100 text-sm"><?= nl2br(e($job['symptom'])) ?></p>
        <?php if ($job['accessories']): ?>
        <p class="mt-2 text-sm text-gray-600"><strong>อุปกรณ์:</strong> <?= e($job['accessories']) ?></p>
        <?php endif; ?>
        <?php if ($job['item_condition']): ?>
        <p class="mt-1 text-sm text-gray-600"><strong>สภาพสินค้า:</strong> <?= e($job['item_condition']) ?></p>
        <?php endif; ?>
    </div>

    <!-- Action form -->
    <?php
    $canAct = hasPermission('gr');
    $status = $job['status'];
    ?>

    <?php if ($canAct && $status === 'received'): ?>
    <!-- Accept to center -->
    <div class="bg-white rounded-2xl shadow-sm border border-tw-brand/20 p-5">
        <h3 class="font-semibold text-tw-brand-hover mb-3 flex items-center gap-2">
            <i class="fas fa-box-open"></i> รับสินค้าเข้าศูนย์ซ่อม
        </h3>
        <form method="POST" class="space-y-3">
            <textarea name="note" rows="2" placeholder="หมายเหตุการรับสินค้า..."
                class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></textarea>
            <button name="action" value="accept_to_center"
                class="w-full bg-tw-brand hover:bg-tw-brand-hover text-white py-2.5 rounded-xl font-semibold flex items-center justify-center gap-2">
                <i class="fas fa-check-circle"></i> ยืนยันรับสินค้าเข้าศูนย์
            </button>
        </form>
    </div>
    <?php endif; ?>

    <?php if ($canAct && $status === 'sent_to_center'): ?>
    <!-- Start repair -->
    <div class="bg-white rounded-2xl shadow-sm border border-yellow-200 p-5">
        <h3 class="font-semibold text-yellow-700 mb-3 flex items-center gap-2">
            <i class="fas fa-wrench"></i> เริ่มดำเนินการซ่อม
        </h3>
        <form method="POST" class="space-y-3">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ช่างซ่อม / ผู้รับผิดชอบ</label>
                <select name="technician_id" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-yellow-500">
                    <option value="">-- เลือกช่างซ่อม --</option>
                    <?php foreach ($technicians as $t): ?>
                    <option value="<?= $t['id'] ?>"><?= e($t['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <textarea name="note" rows="2" placeholder="หมายเหตุ..."
                class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-yellow-500"></textarea>
            <div class="flex gap-2">
                <button name="action" value="start_repair"
                    class="flex-1 bg-yellow-500 hover:bg-yellow-600 text-white py-2.5 rounded-xl font-semibold flex items-center justify-center gap-2">
                    <i class="fas fa-wrench"></i> เริ่มซ่อม
                </button>
                <button name="action" value="waiting_parts"
                    class="flex-1 bg-orange-500 hover:bg-orange-600 text-white py-2.5 rounded-xl font-semibold flex items-center justify-center gap-2">
                    <i class="fas fa-clock"></i> รอชิ้นส่วน
                </button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <?php if ($canAct && in_array($status, ['in_repair','waiting_parts'])): ?>
    <!-- Repair done form -->
    <div class="bg-white rounded-2xl shadow-sm border border-green-200 p-5">
        <h3 class="font-semibold text-green-700 mb-3 flex items-center gap-2">
            <i class="fas fa-check-double"></i> บันทึกผลการซ่อม
        </h3>
        <form method="POST" class="space-y-4">
            <!-- Parts used -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">อะไหล่ที่ใช้ (ถ้ามี)</label>
                <div id="parts-container" class="space-y-2">
                    <div class="parts-row grid grid-cols-12 gap-2 items-center">
                        <input type="text" name="part_name[]" placeholder="ชื่ออะไหล่"
                            class="col-span-4 border border-gray-200 rounded-lg px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-green-500">
                        <input type="text" name="part_code[]" placeholder="รหัส"
                            class="col-span-2 border border-gray-200 rounded-lg px-2 py-1.5 text-sm font-mono focus:outline-none focus:ring-1 focus:ring-green-500">
                        <input type="number" name="part_qty[]" placeholder="จำนวน" value="1" step="0.01" min="0"
                            class="col-span-2 border border-gray-200 rounded-lg px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-green-500">
                        <input type="number" name="part_price[]" placeholder="ราคา" value="0" step="0.01" min="0"
                            class="col-span-3 border border-gray-200 rounded-lg px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-green-500">
                        <button type="button" onclick="addPartRow()" class="col-span-1 text-green-600 hover:text-green-700">
                            <i class="fas fa-plus-circle"></i>
                        </button>
                    </div>
                </div>
                <div class="grid grid-cols-12 gap-2 mt-1 text-xs text-gray-400 px-1">
                    <span class="col-span-4">ชื่ออะไหล่</span>
                    <span class="col-span-2">รหัส</span>
                    <span class="col-span-2">จำนวน</span>
                    <span class="col-span-3">ราคา/หน่วย</span>
                </div>
            </div>

            <!-- Cost -->
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">ค่าอะไหล่</label>
                    <input type="number" name="parts_cost" value="0" step="0.01" min="0"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">ค่าแรง</label>
                    <input type="number" name="labor_cost" value="0" step="0.01" min="0"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">ส่วนลด</label>
                    <input type="number" name="discount" value="0" step="0.01" min="0"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">บันทึกการซ่อม</label>
                <textarea name="repair_note" rows="2" placeholder="สรุปการซ่อม เปลี่ยนอะไหล่อะไร..."
                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500"></textarea>
            </div>
            <div>
                <textarea name="note" rows="1" placeholder="หมายเหตุ..."
                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500"></textarea>
            </div>
            <div class="flex gap-2">
                <button name="action" value="repaired"
                    class="flex-1 bg-green-600 hover:bg-green-700 text-white py-2.5 rounded-xl font-semibold flex items-center justify-center gap-2">
                    <i class="fas fa-check-double"></i> บันทึกซ่อมเสร็จ
                </button>
                <button name="action" value="cannot_repair"
                    class="flex-1 bg-red-500 hover:bg-red-600 text-white py-2.5 rounded-xl font-semibold flex items-center justify-center gap-2"
                    onclick="return confirm('ยืนยัน: ซ่อมไม่ได้?')">
                    <i class="fas fa-times-circle"></i> ซ่อมไม่ได้
                </button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <?php if ($canAct && $status === 'repaired'): ?>
    <!-- QC -->
    <div class="bg-white rounded-2xl shadow-sm border border-teal-200 p-5">
        <h3 class="font-semibold text-teal-700 mb-3 flex items-center gap-2">
            <i class="fas fa-microscope"></i> ตรวจสอบคุณภาพ (QC)
        </h3>
        <form method="POST" class="space-y-3">
            <textarea name="note" rows="2" placeholder="บันทึก QC..."
                class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500"></textarea>
            <div class="flex gap-2">
                <button name="action" value="qc_pass"
                    class="flex-1 bg-teal-600 hover:bg-teal-700 text-white py-2.5 rounded-xl font-semibold flex items-center justify-center gap-2">
                    <i class="fas fa-thumbs-up"></i> ผ่าน QC
                </button>
                <button name="action" value="qc_fail"
                    class="flex-1 bg-red-500 hover:bg-red-600 text-white py-2.5 rounded-xl font-semibold flex items-center justify-center gap-2">
                    <i class="fas fa-thumbs-down"></i> ไม่ผ่าน QC
                </button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <?php if ($canAct && $status === 'qc_pass'): ?>
    <!-- Ready return -->
    <div class="bg-white rounded-2xl shadow-sm border border-purple-200 p-5">
        <h3 class="font-semibold text-purple-700 mb-3 flex items-center gap-2">
            <i class="fas fa-box"></i> เตรียมส่งคืนลูกค้า
        </h3>
        <form method="POST" class="space-y-3">
            <textarea name="note" rows="2" placeholder="หมายเหตุการเตรียมส่ง..."
                class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500"></textarea>
            <button name="action" value="ready_return"
                class="w-full bg-purple-600 hover:bg-purple-700 text-white py-2.5 rounded-xl font-semibold flex items-center justify-center gap-2">
                <i class="fas fa-box-open"></i> พร้อมส่งคืนลูกค้า
            </button>
        </form>
    </div>
    <?php endif; ?>

</div><!-- end left -->

<!-- Right sidebar: timeline -->
<div class="space-y-5">
    <!-- Job info quick -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 text-sm">
        <h3 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
            <i class="fas fa-info-circle text-tw-brand"></i> ข้อมูลสรุป
        </h3>
        <div class="space-y-2">
            <div class="flex justify-between">
                <span class="text-gray-400">วันรับงาน</span>
                <span><?= formatDateTime($job['received_date'] ?: $job['created_at']) ?></span>
            </div>
            <?php if ($job['promised_date']): ?>
            <div class="flex justify-between">
                <span class="text-gray-400">นัดรับคืน</span>
                <span class="<?= strtotime($job['promised_date']) < time() && !in_array($job['status'],['returned','cancelled']) ? 'text-red-600 font-semibold' : '' ?>">
                    <?= formatDate($job['promised_date']) ?>
                </span>
            </div>
            <?php endif; ?>
            <?php if ($job['cs_name']): ?>
            <div class="flex justify-between">
                <span class="text-gray-400">CS</span>
                <span><?= e($job['cs_name']) ?></span>
            </div>
            <?php endif; ?>
            <?php if ($job['technician_name']): ?>
            <div class="flex justify-between">
                <span class="text-gray-400">ช่างซ่อม</span>
                <span><?= e($job['technician_name']) ?></span>
            </div>
            <?php endif; ?>
            <?php if ($job['total_cost'] > 0): ?>
            <div class="flex justify-between font-semibold text-tw-brand-hover border-t pt-2">
                <span>ยอดรวม</span>
                <span><?= formatMoney($job['total_cost']) ?></span>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Timeline -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <h3 class="font-semibold text-gray-800 mb-4 flex items-center gap-2">
            <i class="fas fa-history text-tw-brand"></i> ประวัติ
        </h3>
        <?php if (empty($logs)): ?>
        <p class="text-sm text-gray-400 text-center py-4">ยังไม่มีประวัติ</p>
        <?php else: ?>
        <div class="relative">
            <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gray-100"></div>
            <div class="space-y-3">
                <?php foreach ($logs as $log): ?>
                <div class="flex gap-3 relative">
                    <div class="w-8 h-8 rounded-full bg-gray-100 border-2 border-white flex items-center justify-center flex-shrink-0 z-10 text-xs">
                        <i class="fas fa-circle text-tw-brand"></i>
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
        <?php endif; ?>
    </div>
</div>
</div>

<script>
function addPartRow() {
    const tpl = `<div class="parts-row grid grid-cols-12 gap-2 items-center">
        <input type="text" name="part_name[]" placeholder="ชื่ออะไหล่"
            class="col-span-4 border border-gray-200 rounded-lg px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-green-500">
        <input type="text" name="part_code[]" placeholder="รหัส"
            class="col-span-2 border border-gray-200 rounded-lg px-2 py-1.5 text-sm font-mono focus:outline-none focus:ring-1 focus:ring-green-500">
        <input type="number" name="part_qty[]" placeholder="จำนวน" value="1" step="0.01" min="0"
            class="col-span-2 border border-gray-200 rounded-lg px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-green-500">
        <input type="number" name="part_price[]" placeholder="ราคา" value="0" step="0.01" min="0"
            class="col-span-3 border border-gray-200 rounded-lg px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-green-500">
        <button type="button" onclick="this.closest('.parts-row').remove()" class="col-span-1 text-red-400 hover:text-red-600">
            <i class="fas fa-minus-circle"></i>
        </button>
    </div>`;
    document.getElementById('parts-container').insertAdjacentHTML('beforeend', tpl);
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

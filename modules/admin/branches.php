<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN']);

$db = getDB();
$pageTitle = 'จัดการสาขา';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');
    $id     = (int)($_POST['id'] ?? 0);
    $code   = sanitize($_POST['branch_code'] ?? '');
    $name   = sanitize($_POST['branch_name'] ?? '');
    $addr   = sanitize($_POST['address'] ?? '');
    $phone  = sanitize($_POST['phone'] ?? '');
    $status = sanitize($_POST['status'] ?? 'active');

    if ($action === 'create') {
        $db->prepare("INSERT INTO branches (branch_code, branch_name, address, phone, status) VALUES (?,?,?,?,?)")
           ->execute([$code, $name, $addr, $phone, $status]);
        flash('success', 'เพิ่มสาขาสำเร็จ');
    } elseif ($action === 'edit') {
        $db->prepare("UPDATE branches SET branch_code=?, branch_name=?, address=?, phone=?, status=? WHERE id=?")
           ->execute([$code, $name, $addr, $phone, $status, $id]);
        flash('success', 'แก้ไขสาขาสำเร็จ');
    }
    header('Location: ' . APP_URL . '/modules/admin/branches.php');
    exit;
}

$branches = $db->query("SELECT * FROM branches ORDER BY branch_code")->fetchAll();
include __DIR__ . '/../../includes/header.php';
?>

<?php renderFlash(); ?>

<div class="flex items-center justify-between mb-5">
    <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
        <i class="fas fa-building text-tw-brand"></i> จัดการสาขา
    </h2>
    <button onclick="document.getElementById('create-modal').classList.remove('hidden')"
        class="inline-flex items-center gap-2 bg-tw-brand hover:bg-tw-brand-hover text-white px-4 py-2 rounded-xl text-sm font-medium">
        <i class="fas fa-plus"></i> เพิ่มสาขา
    </button>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    <?php foreach ($branches as $b): ?>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 card-hover transition-all">
        <div class="flex items-start justify-between mb-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-gray-100 rounded-xl flex items-center justify-center">
                    <i class="fas fa-building text-tw-brand"></i>
                </div>
                <div>
                    <div class="font-semibold text-gray-800"><?= e($b['branch_name']) ?></div>
                    <div class="text-xs text-gray-400 font-mono"><?= e($b['branch_code']) ?></div>
                </div>
            </div>
            <span class="px-2 py-0.5 rounded-full text-xs font-semibold <?= $b['status']==='active' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                <?= $b['status']==='active' ? 'ใช้งาน' : 'ระงับ' ?>
            </span>
        </div>
        <?php if ($b['address']): ?>
        <p class="text-xs text-gray-500 mb-2 flex items-start gap-1"><i class="fas fa-map-marker-alt text-gray-400 mt-0.5"></i><?= e($b['address']) ?></p>
        <?php endif; ?>
        <?php if ($b['phone']): ?>
        <p class="text-xs text-gray-500 flex items-center gap-1"><i class="fas fa-phone text-gray-400"></i><?= e($b['phone']) ?></p>
        <?php endif; ?>
        <div class="mt-3 pt-3 border-t border-gray-100">
            <button onclick="openEdit(<?= htmlspecialchars(json_encode($b)) ?>)"
                class="text-xs text-yellow-600 hover:text-yellow-800 flex items-center gap-1">
                <i class="fas fa-edit"></i> แก้ไข
            </button>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Create Modal -->
<div id="create-modal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md">
        <div class="flex items-center justify-between p-5 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800"><i class="fas fa-plus text-tw-brand mr-2"></i>เพิ่มสาขา</h3>
            <button onclick="document.getElementById('create-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="p-5 space-y-3">
            <input type="hidden" name="action" value="create">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-xs font-medium text-gray-700 mb-1">รหัสสาขา</label><input type="text" name="branch_code" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">ชื่อสาขา</label><input type="text" name="branch_name" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
            </div>
            <div><label class="block text-xs font-medium text-gray-700 mb-1">ที่อยู่</label><textarea name="address" rows="2" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand resize-none"></textarea></div>
            <div><label class="block text-xs font-medium text-gray-700 mb-1">เบอร์โทร</label><input type="tel" name="phone" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
            <div class="flex gap-3 pt-2">
                <button type="submit" class="flex-1 bg-tw-brand hover:bg-tw-brand-hover text-white py-2.5 rounded-xl text-sm font-medium">บันทึก</button>
                <button type="button" onclick="document.getElementById('create-modal').classList.add('hidden')" class="flex-1 bg-gray-100 text-gray-700 py-2.5 rounded-xl text-sm">ยกเลิก</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="edit-modal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md">
        <div class="flex items-center justify-between p-5 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800"><i class="fas fa-edit text-yellow-600 mr-2"></i>แก้ไขสาขา</h3>
            <button onclick="document.getElementById('edit-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="p-5 space-y-3">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit-id">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-xs font-medium text-gray-700 mb-1">รหัสสาขา</label><input type="text" name="branch_code" id="edit-code" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">ชื่อสาขา</label><input type="text" name="branch_name" id="edit-name" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
            </div>
            <div><label class="block text-xs font-medium text-gray-700 mb-1">ที่อยู่</label><textarea name="address" id="edit-addr" rows="2" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand resize-none"></textarea></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-xs font-medium text-gray-700 mb-1">เบอร์โทร</label><input type="tel" name="phone" id="edit-phone" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">สถานะ</label>
                    <select name="status" id="edit-status" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                        <option value="active">ใช้งาน</option><option value="inactive">ระงับ</option>
                    </select>
                </div>
            </div>
            <div class="flex gap-3 pt-2">
                <button type="submit" class="flex-1 bg-yellow-500 hover:bg-yellow-600 text-white py-2.5 rounded-xl text-sm font-medium">บันทึก</button>
                <button type="button" onclick="document.getElementById('edit-modal').classList.add('hidden')" class="flex-1 bg-gray-100 text-gray-700 py-2.5 rounded-xl text-sm">ยกเลิก</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEdit(b) {
    document.getElementById('edit-id').value = b.id;
    document.getElementById('edit-code').value = b.branch_code;
    document.getElementById('edit-name').value = b.branch_name;
    document.getElementById('edit-addr').value = b.address || '';
    document.getElementById('edit-phone').value = b.phone || '';
    document.getElementById('edit-status').value = b.status;
    document.getElementById('edit-modal').classList.remove('hidden');
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

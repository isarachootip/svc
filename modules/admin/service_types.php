<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN']);

$db = getDB();
$pageTitle = 'ประเภทบริการ';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');
    $id     = (int)($_POST['id'] ?? 0);
    $code   = sanitize($_POST['type_code'] ?? '');
    $name   = sanitize($_POST['type_name'] ?? '');
    $desc   = sanitize($_POST['description'] ?? '');
    $sla    = (int)($_POST['sla_hours'] ?? 24);
    $status = sanitize($_POST['status'] ?? 'active');

    if ($action === 'create') {
        $db->prepare("INSERT INTO service_types (type_code, type_name, description, sla_hours, status) VALUES (?,?,?,?,?)")
           ->execute([$code, $name, $desc, $sla, $status]);
        flash('success', 'เพิ่มประเภทบริการสำเร็จ');
    } elseif ($action === 'edit') {
        $db->prepare("UPDATE service_types SET type_code=?, type_name=?, description=?, sla_hours=?, status=? WHERE id=?")
           ->execute([$code, $name, $desc, $sla, $status, $id]);
        flash('success', 'แก้ไขประเภทบริการสำเร็จ');
    }
    header('Location: ' . APP_URL . '/modules/admin/service_types.php');
    exit;
}

$types = $db->query("SELECT * FROM service_types ORDER BY type_code")->fetchAll();
include __DIR__ . '/../../includes/header.php';
?>

<?php renderFlash(); ?>

<div class="flex items-center justify-between mb-5">
    <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
        <i class="fas fa-tags text-tw-brand"></i> ประเภทบริการ
    </h2>
    <button onclick="document.getElementById('create-modal').classList.remove('hidden')"
        class="inline-flex items-center gap-2 bg-tw-brand hover:bg-tw-brand-hover text-white px-4 py-2 rounded-xl text-sm font-medium">
        <i class="fas fa-plus"></i> เพิ่มประเภทบริการ
    </button>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">รหัส</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">ชื่อประเภท</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden md:table-cell">คำอธิบาย</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">SLA (ชม.)</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">สถานะ</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">จัดการ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($types as $t): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-mono text-xs text-tw-brand"><?= e($t['type_code']) ?></td>
                    <td class="px-4 py-3 font-medium text-gray-800"><?= e($t['type_name']) ?></td>
                    <td class="px-4 py-3 hidden md:table-cell text-gray-500 text-xs"><?= e($t['description']??'-') ?></td>
                    <td class="px-4 py-3 text-center">
                        <span class="px-2 py-0.5 bg-gray-100 text-tw-brand-hover rounded-full text-xs font-semibold"><?= $t['sla_hours'] ?> ชม.</span>
                    </td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-semibold <?= $t['status']==='active'?'bg-green-100 text-green-700':'bg-red-100 text-red-700' ?>"><?= $t['status']==='active'?'ใช้งาน':'ระงับ' ?></span></td>
                    <td class="px-4 py-3 text-center">
                        <button onclick="openEdit(<?= htmlspecialchars(json_encode($t)) ?>)" class="p-1.5 text-yellow-600 hover:bg-yellow-100 rounded-lg"><i class="fas fa-edit text-xs"></i></button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create Modal -->
<div id="create-modal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md">
        <div class="flex items-center justify-between p-5 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800"><i class="fas fa-plus text-tw-brand mr-2"></i>เพิ่มประเภทบริการ</h3>
            <button onclick="document.getElementById('create-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="p-5 space-y-3">
            <input type="hidden" name="action" value="create">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-xs font-medium text-gray-700 mb-1">รหัส</label><input type="text" name="type_code" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">ชื่อประเภท</label><input type="text" name="type_name" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">SLA (ชั่วโมง)</label><input type="number" name="sla_hours" value="24" min="1" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div class="col-span-2"><label class="block text-xs font-medium text-gray-700 mb-1">คำอธิบาย</label><textarea name="description" rows="2" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand resize-none"></textarea></div>
            </div>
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
            <h3 class="font-semibold text-gray-800"><i class="fas fa-edit text-yellow-600 mr-2"></i>แก้ไขประเภทบริการ</h3>
            <button onclick="document.getElementById('edit-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="p-5 space-y-3">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit-id">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-xs font-medium text-gray-700 mb-1">รหัส</label><input type="text" name="type_code" id="edit-code" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">ชื่อประเภท</label><input type="text" name="type_name" id="edit-name" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">SLA (ชั่วโมง)</label><input type="number" name="sla_hours" id="edit-sla" min="1" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">สถานะ</label>
                    <select name="status" id="edit-status" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                        <option value="active">ใช้งาน</option><option value="inactive">ระงับ</option>
                    </select>
                </div>
                <div class="col-span-2"><label class="block text-xs font-medium text-gray-700 mb-1">คำอธิบาย</label><textarea name="description" id="edit-desc" rows="2" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand resize-none"></textarea></div>
            </div>
            <div class="flex gap-3 pt-2">
                <button type="submit" class="flex-1 bg-yellow-500 hover:bg-yellow-600 text-white py-2.5 rounded-xl text-sm font-medium">บันทึก</button>
                <button type="button" onclick="document.getElementById('edit-modal').classList.add('hidden')" class="flex-1 bg-gray-100 text-gray-700 py-2.5 rounded-xl text-sm">ยกเลิก</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEdit(t) {
    document.getElementById('edit-id').value = t.id;
    document.getElementById('edit-code').value = t.type_code;
    document.getElementById('edit-name').value = t.type_name;
    document.getElementById('edit-sla').value = t.sla_hours;
    document.getElementById('edit-status').value = t.status;
    document.getElementById('edit-desc').value = t.description || '';
    document.getElementById('edit-modal').classList.remove('hidden');
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

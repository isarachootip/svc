<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN']);

$db = getDB();
$pageTitle = 'จัดการยานพาหนะ';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = sanitize($_POST['action'] ?? '');
    $id      = (int)($_POST['id'] ?? 0);
    $code    = sanitize($_POST['vehicle_code'] ?? '');
    $plate   = sanitize($_POST['license_plate'] ?? '');
    $type    = sanitize($_POST['vehicle_type'] ?? 'van');
    $cap     = (float)($_POST['capacity_weight'] ?? 0);
    $status  = sanitize($_POST['status'] ?? 'available');

    if ($action === 'create') {
        $db->prepare("INSERT INTO vehicles (vehicle_code, license_plate, vehicle_type, capacity_weight, status) VALUES (?,?,?,?,?)")
           ->execute([$code, $plate, $type, $cap, $status]);
        flash('success', 'เพิ่มยานพาหนะสำเร็จ');
    } elseif ($action === 'edit') {
        $db->prepare("UPDATE vehicles SET vehicle_code=?, license_plate=?, vehicle_type=?, capacity_weight=?, status=? WHERE id=?")
           ->execute([$code, $plate, $type, $cap, $status, $id]);
        flash('success', 'แก้ไขยานพาหนะสำเร็จ');
    }
    header('Location: ' . APP_URL . '/modules/admin/vehicles.php');
    exit;
}

$vehicles = $db->query("SELECT * FROM vehicles ORDER BY vehicle_code")->fetchAll();
include __DIR__ . '/../../includes/header.php';
?>

<?php renderFlash(); ?>

<div class="flex items-center justify-between mb-5">
    <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
        <i class="fas fa-car text-tw-brand"></i> จัดการยานพาหนะ
    </h2>
    <button onclick="document.getElementById('create-modal').classList.remove('hidden')"
        class="inline-flex items-center gap-2 bg-tw-brand hover:bg-tw-brand-hover text-white px-4 py-2 rounded-xl text-sm font-medium">
        <i class="fas fa-plus"></i> เพิ่มยานพาหนะ
    </button>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
    <?php
    $typeIcons = ['truck'=>'fa-truck','van'=>'fa-shuttle-van','motorcycle'=>'fa-motorcycle','other'=>'fa-car'];
    $typeLabels = ['truck'=>'รถบรรทุก','van'=>'รถตู้','motorcycle'=>'รถมอเตอร์ไซค์','other'=>'อื่นๆ'];
    $statusColors = ['available'=>'bg-green-100 text-green-700','in_use'=>'bg-gray-100 text-tw-brand-hover','maintenance'=>'bg-yellow-100 text-yellow-700'];
    $statusLabels = ['available'=>'พร้อมใช้','in_use'=>'กำลังใช้','maintenance'=>'ซ่อมบำรุง'];
    foreach ($vehicles as $v):
    ?>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 card-hover transition-all">
        <div class="flex items-start justify-between mb-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-purple-100 rounded-xl flex items-center justify-center">
                    <i class="fas <?= $typeIcons[$v['vehicle_type']] ?? 'fa-car' ?> text-purple-600"></i>
                </div>
                <div>
                    <div class="font-semibold text-gray-800"><?= e($v['license_plate']) ?></div>
                    <div class="text-xs text-gray-400 font-mono"><?= e($v['vehicle_code']) ?></div>
                </div>
            </div>
            <span class="px-2 py-0.5 rounded-full text-xs font-semibold <?= $statusColors[$v['status']] ?? 'bg-gray-100 text-gray-700' ?>">
                <?= $statusLabels[$v['status']] ?? $v['status'] ?>
            </span>
        </div>
        <div class="space-y-1 text-xs text-gray-500">
            <div class="flex items-center gap-2"><i class="fas fa-tag text-gray-400 w-4"></i><?= $typeLabels[$v['vehicle_type']] ?? $v['vehicle_type'] ?></div>
            <div class="flex items-center gap-2"><i class="fas fa-weight text-gray-400 w-4"></i>บรรทุกได้ <?= formatNumber($v['capacity_weight'], 0) ?> กก.</div>
        </div>
        <div class="mt-3 pt-3 border-t border-gray-100">
            <button onclick="openEdit(<?= htmlspecialchars(json_encode($v)) ?>)"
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
            <h3 class="font-semibold text-gray-800"><i class="fas fa-plus text-tw-brand mr-2"></i>เพิ่มยานพาหนะ</h3>
            <button onclick="document.getElementById('create-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="p-5 space-y-3">
            <input type="hidden" name="action" value="create">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-xs font-medium text-gray-700 mb-1">รหัส</label><input type="text" name="vehicle_code" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">ทะเบียน</label><input type="text" name="license_plate" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">ประเภท</label>
                    <select name="vehicle_type" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                        <option value="truck">รถบรรทุก</option><option value="van">รถตู้</option><option value="motorcycle">รถมอเตอร์ไซค์</option><option value="other">อื่นๆ</option>
                    </select>
                </div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">บรรทุกได้ (กก.)</label><input type="number" name="capacity_weight" value="0" min="0" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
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
            <h3 class="font-semibold text-gray-800"><i class="fas fa-edit text-yellow-600 mr-2"></i>แก้ไขยานพาหนะ</h3>
            <button onclick="document.getElementById('edit-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="p-5 space-y-3">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit-id">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-xs font-medium text-gray-700 mb-1">รหัส</label><input type="text" name="vehicle_code" id="edit-code" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">ทะเบียน</label><input type="text" name="license_plate" id="edit-plate" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">ประเภท</label>
                    <select name="vehicle_type" id="edit-type" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                        <option value="truck">รถบรรทุก</option><option value="van">รถตู้</option><option value="motorcycle">รถมอเตอร์ไซค์</option><option value="other">อื่นๆ</option>
                    </select>
                </div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">บรรทุกได้ (กก.)</label><input type="number" name="capacity_weight" id="edit-cap" min="0" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div class="col-span-2"><label class="block text-xs font-medium text-gray-700 mb-1">สถานะ</label>
                    <select name="status" id="edit-status" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                        <option value="available">พร้อมใช้</option><option value="in_use">กำลังใช้</option><option value="maintenance">ซ่อมบำรุง</option>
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
function openEdit(v) {
    document.getElementById('edit-id').value = v.id;
    document.getElementById('edit-code').value = v.vehicle_code;
    document.getElementById('edit-plate').value = v.license_plate;
    document.getElementById('edit-type').value = v.vehicle_type;
    document.getElementById('edit-cap').value = v.capacity_weight;
    document.getElementById('edit-status').value = v.status;
    document.getElementById('edit-modal').classList.remove('hidden');
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

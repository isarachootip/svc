<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN']);

$db = getDB();
$pageTitle = 'จัดการซัพพลายเออร์';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = sanitize($_POST['action'] ?? '');
    $id      = (int)($_POST['id'] ?? 0);
    $code    = sanitize($_POST['supplier_code'] ?? '');
    $name    = sanitize($_POST['supplier_name'] ?? '');
    $contact = sanitize($_POST['contact_name'] ?? '');
    $phone   = sanitize($_POST['phone'] ?? '');
    $email   = sanitize($_POST['email'] ?? '');
    $addr    = sanitize($_POST['address'] ?? '');
    $status  = sanitize($_POST['status'] ?? 'active');

    if ($action === 'create') {
        $db->prepare("INSERT INTO suppliers (supplier_code, supplier_name, contact_name, phone, email, address, status) VALUES (?,?,?,?,?,?,?)")
           ->execute([$code, $name, $contact, $phone, $email, $addr, $status]);
        flash('success', 'เพิ่มซัพพลายเออร์สำเร็จ');
    } elseif ($action === 'edit') {
        $db->prepare("UPDATE suppliers SET supplier_code=?, supplier_name=?, contact_name=?, phone=?, email=?, address=?, status=? WHERE id=?")
           ->execute([$code, $name, $contact, $phone, $email, $addr, $status, $id]);
        flash('success', 'แก้ไขซัพพลายเออร์สำเร็จ');
    }
    header('Location: ' . APP_URL . '/modules/admin/suppliers.php');
    exit;
}

$search = sanitize($_GET['search'] ?? '');
$where = ['1=1']; $params = [];
if ($search) { $where[] = "(supplier_code LIKE ? OR supplier_name LIKE ?)"; $params = ["%$search%","%$search%"]; }
$stmt = $db->prepare("SELECT * FROM suppliers WHERE " . implode(' AND ', $where) . " ORDER BY supplier_name");
$stmt->execute($params);
$suppliers = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<?php renderFlash(); ?>

<div class="flex items-center justify-between mb-5">
    <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
        <i class="fas fa-handshake text-tw-brand"></i> จัดการซัพพลายเออร์
    </h2>
    <button onclick="document.getElementById('create-modal').classList.remove('hidden')"
        class="inline-flex items-center gap-2 bg-tw-brand hover:bg-tw-brand-hover text-white px-4 py-2 rounded-xl text-sm font-medium">
        <i class="fas fa-plus"></i> เพิ่มซัพพลายเออร์
    </button>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-5">
    <form method="GET" class="flex gap-3">
        <div class="flex-1 relative">
            <input type="text" name="search" value="<?= e($search) ?>" placeholder="ค้นหารหัส, ชื่อ..."
                class="w-full border border-gray-200 rounded-lg px-3 py-2 pl-8 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
            <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
        </div>
        <button type="submit" class="bg-tw-brand text-white px-4 py-2 rounded-lg text-sm">ค้นหา</button>
        <a href="?" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg text-sm">รีเซ็ต</a>
    </form>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">รหัส</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">ชื่อ</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden md:table-cell">ผู้ติดต่อ</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden lg:table-cell">โทร</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">สถานะ</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">จัดการ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php if (empty($suppliers)): ?>
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">ไม่พบข้อมูล</td></tr>
                <?php else: ?>
                <?php foreach ($suppliers as $s): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-mono text-xs text-gray-500"><?= e($s['supplier_code']) ?></td>
                    <td class="px-4 py-3 font-medium text-gray-800"><?= e($s['supplier_name']) ?></td>
                    <td class="px-4 py-3 hidden md:table-cell text-gray-500 text-xs"><?= e($s['contact_name']??'-') ?></td>
                    <td class="px-4 py-3 hidden lg:table-cell text-gray-500 text-xs"><?= e($s['phone']??'-') ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-semibold <?= $s['status']==='active'?'bg-green-100 text-green-700':'bg-red-100 text-red-700' ?>"><?= $s['status']==='active'?'ใช้งาน':'ระงับ' ?></span></td>
                    <td class="px-4 py-3 text-center">
                        <button onclick="openEdit(<?= htmlspecialchars(json_encode($s)) ?>)" class="p-1.5 text-yellow-600 hover:bg-yellow-100 rounded-lg"><i class="fas fa-edit text-xs"></i></button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create Modal -->
<div id="create-modal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg">
        <div class="flex items-center justify-between p-5 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800"><i class="fas fa-plus text-tw-brand mr-2"></i>เพิ่มซัพพลายเออร์</h3>
            <button onclick="document.getElementById('create-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="p-5 space-y-3">
            <input type="hidden" name="action" value="create">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-xs font-medium text-gray-700 mb-1">รหัส</label><input type="text" name="supplier_code" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">ชื่อบริษัท</label><input type="text" name="supplier_name" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">ผู้ติดต่อ</label><input type="text" name="contact_name" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">โทรศัพท์</label><input type="tel" name="phone" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div class="col-span-2"><label class="block text-xs font-medium text-gray-700 mb-1">อีเมล</label><input type="email" name="email" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div class="col-span-2"><label class="block text-xs font-medium text-gray-700 mb-1">ที่อยู่</label><textarea name="address" rows="2" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand resize-none"></textarea></div>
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
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg">
        <div class="flex items-center justify-between p-5 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800"><i class="fas fa-edit text-yellow-600 mr-2"></i>แก้ไขซัพพลายเออร์</h3>
            <button onclick="document.getElementById('edit-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="p-5 space-y-3">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit-id">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-xs font-medium text-gray-700 mb-1">รหัส</label><input type="text" name="supplier_code" id="edit-code" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">ชื่อบริษัท</label><input type="text" name="supplier_name" id="edit-name" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">ผู้ติดต่อ</label><input type="text" name="contact_name" id="edit-contact" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">โทรศัพท์</label><input type="tel" name="phone" id="edit-phone" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">อีเมล</label><input type="email" name="email" id="edit-email" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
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
function openEdit(s) {
    document.getElementById('edit-id').value = s.id;
    document.getElementById('edit-code').value = s.supplier_code;
    document.getElementById('edit-name').value = s.supplier_name;
    document.getElementById('edit-contact').value = s.contact_name || '';
    document.getElementById('edit-phone').value = s.phone || '';
    document.getElementById('edit-email').value = s.email || '';
    document.getElementById('edit-status').value = s.status;
    document.getElementById('edit-modal').classList.remove('hidden');
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

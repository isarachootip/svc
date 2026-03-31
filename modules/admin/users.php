<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN']);

$db = getDB();
$pageTitle = 'จัดการผู้ใช้งาน';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');
    if ($action === 'save') {
        $id       = (int)($_POST['id']        ?? 0);
        $username = sanitize($_POST['username'] ?? '');
        $fullname = sanitize($_POST['full_name'] ?? '');
        $role     = sanitize($_POST['role']      ?? '');
        $branchId = (int)($_POST['branch_id']    ?? 1);
        $email    = sanitize($_POST['email']     ?? '');
        $pw       = $_POST['password'] ?? '';

        if ($username && $fullname && $role) {
            if ($id) {
                if ($pw) {
                    $db->prepare("UPDATE users SET username=?,full_name=?,role=?,branch_id=?,email=?,password=?,updated_at=NOW() WHERE id=?")
                       ->execute([$username,$fullname,$role,$branchId,$email,password_hash($pw,PASSWORD_BCRYPT),$id]);
                } else {
                    $db->prepare("UPDATE users SET username=?,full_name=?,role=?,branch_id=?,email=?,updated_at=NOW() WHERE id=?")
                       ->execute([$username,$fullname,$role,$branchId,$email,$id]);
                }
                flash('success','อัปเดตผู้ใช้งานสำเร็จ');
            } else {
                if (!$pw) { flash('error','กรุณากรอกรหัสผ่าน'); }
                else {
                    try {
                        $db->prepare("INSERT INTO users (username,password,full_name,role,branch_id,email) VALUES (?,?,?,?,?,?)")
                           ->execute([$username,password_hash($pw,PASSWORD_BCRYPT),$fullname,$role,$branchId,$email]);
                        flash('success','เพิ่มผู้ใช้งานสำเร็จ');
                    } catch (PDOException $e) { flash('error','Username ซ้ำ'); }
                }
            }
        } else { flash('error','กรุณากรอกข้อมูลให้ครบ'); }
    } elseif ($action === 'toggle') {
        $db->prepare("UPDATE users SET status=CASE WHEN status='active' THEN 'inactive' ELSE 'active' END WHERE id!=1 AND id=?")->execute([(int)$_POST['id']]);
        flash('success','อัปเดตสถานะสำเร็จ');
    }
    header('Location: '.$_SERVER['PHP_SELF']); exit;
}

$editId  = (int)($_GET['edit'] ?? 0);
$editRow = null;
if ($editId) {
    $s = $db->prepare("SELECT * FROM users WHERE id=?");
    $s->execute([$editId]); $editRow = $s->fetch();
}

$branches = getBranches();
$users = $db->query("SELECT u.*, b.branch_name FROM users u LEFT JOIN branches b ON u.branch_id=b.id ORDER BY u.role, u.full_name")->fetchAll();
include __DIR__ . '/../../includes/header.php';
?>
<?php renderFlash(); ?>

<div class="flex items-center justify-between mb-5">
    <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
        <i class="fas fa-users text-tw-brand"></i> ผู้ใช้งาน
    </h2>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
<div class="lg:col-span-1">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <h3 class="font-semibold text-gray-800 mb-4"><?= $editRow ? 'แก้ไขผู้ใช้' : 'เพิ่มผู้ใช้ใหม่' ?></h3>
        <form method="POST" class="space-y-3">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= $editRow['id'] ?? 0 ?>">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Username <span class="text-red-500">*</span></label>
                <input type="text" name="username" required value="<?= e($editRow['username'] ?? '') ?>"
                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Password <?= $editRow ? '(เว้นว่างถ้าไม่เปลี่ยน)' : '<span class="text-red-500">*</span>' ?>
                </label>
                <input type="password" name="password" <?= !$editRow?'required':'' ?>
                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ชื่อ-นามสกุล <span class="text-red-500">*</span></label>
                <input type="text" name="full_name" required value="<?= e($editRow['full_name'] ?? '') ?>"
                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Role <span class="text-red-500">*</span></label>
                <select name="role" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                    <?php foreach (ROLE_NAMES as $k => $v): ?>
                    <option value="<?= $k ?>" <?= ($editRow['role']??'')===$k?'selected':'' ?>><?= $k ?> — <?= e($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">สาขา</label>
                <select name="branch_id" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                    <?php foreach ($branches as $b): ?>
                    <option value="<?= $b['id'] ?>" <?= ($editRow['branch_id']??1)==$b['id']?'selected':'' ?>><?= e($b['branch_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">อีเมล</label>
                <input type="email" name="email" value="<?= e($editRow['email'] ?? '') ?>"
                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
            </div>
            <div class="flex gap-2 pt-1">
                <button type="submit" class="flex-1 bg-tw-brand hover:bg-tw-brand-hover text-white py-2.5 rounded-xl text-sm font-semibold">
                    <i class="fas fa-save mr-1"></i><?= $editRow ? 'บันทึก' : 'เพิ่ม' ?>
                </button>
                <?php if ($editRow): ?>
                <a href="?" class="flex-1 bg-gray-100 text-gray-700 py-2.5 rounded-xl text-sm font-medium text-center">ยกเลิก</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="lg:col-span-2">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Username</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">ชื่อ</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Role</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden lg:table-cell">สาขา</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">สถานะ</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($users as $u): ?>
                    <tr class="hover:bg-gray-50 <?= $u['status']==='inactive'?'opacity-50':'' ?>">
                        <td class="px-4 py-3 font-mono text-xs"><?= e($u['username']) ?></td>
                        <td class="px-4 py-3 font-medium text-sm"><?= e($u['full_name']) ?></td>
                        <td class="px-4 py-3">
                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-gray-100 text-tw-brand-hover"><?= $u['role'] ?></span>
                        </td>
                        <td class="px-4 py-3 hidden lg:table-cell text-xs text-gray-500"><?= e($u['branch_name'] ?? '-') ?></td>
                        <td class="px-4 py-3 text-center">
                            <span class="text-xs px-2 py-0.5 rounded-full font-medium <?= $u['status']==='active'?'bg-green-100 text-green-700':'bg-gray-100 text-gray-500' ?>">
                                <?= $u['status']==='active'?'ใช้งาน':'ปิด' ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="flex items-center justify-center gap-1">
                                <a href="?edit=<?= $u['id'] ?>" class="p-1.5 text-yellow-600 hover:bg-yellow-100 rounded-lg"><i class="fas fa-edit text-xs"></i></a>
                                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                <form method="POST" class="inline" onsubmit="return confirm('ยืนยัน?')">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                    <button type="submit" class="p-1.5 <?= $u['status']==='active'?'text-red-500 hover:bg-red-100':'text-green-600 hover:bg-green-100' ?> rounded-lg">
                                        <i class="fas <?= $u['status']==='active'?'fa-ban':'fa-check' ?> text-xs"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>


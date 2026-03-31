<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
if (!hasPermission('cs')) { header('Location: ' . APP_URL . '/dashboard.php'); exit; }

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . APP_URL . '/modules/cs/index.php'); exit; }

$stmt = $db->prepare("SELECT * FROM service_requests WHERE id = ?");
$stmt->execute([$id]);
$ticket = $stmt->fetch();
if (!$ticket) { flash('error','ไม่พบ Ticket'); header('Location: ' . APP_URL . '/modules/cs/index.php'); exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'customer_name'   => sanitize($_POST['customer_name'] ?? ''),
        'customer_phone'  => sanitize($_POST['customer_phone'] ?? ''),
        'customer_email'  => sanitize($_POST['customer_email'] ?? ''),
        'service_type_id' => (int)($_POST['service_type_id'] ?? 0),
        'priority'        => sanitize($_POST['priority'] ?? 'medium'),
        'subject'         => sanitize($_POST['subject'] ?? ''),
        'description'     => sanitize($_POST['description'] ?? ''),
        'assigned_to'     => (int)($_POST['assigned_to'] ?? 0) ?: null,
        'status'          => sanitize($_POST['status'] ?? 'open'),
    ];
    if (empty($data['customer_name'])) $errors[] = 'กรุณากรอกชื่อลูกค้า';
    if (empty($data['subject'])) $errors[] = 'กรุณากรอกหัวข้อ';

    if (empty($errors)) {
        $db->prepare("UPDATE service_requests SET customer_name=?, customer_phone=?, customer_email=?, service_type_id=?, priority=?, subject=?, description=?, assigned_to=?, status=? WHERE id=?")
           ->execute([$data['customer_name'],$data['customer_phone'],$data['customer_email'],$data['service_type_id'],$data['priority'],$data['subject'],$data['description'],$data['assigned_to'],$data['status'],$id]);
        logActivity('EDIT_TICKET', 'cs', $id);
        flash('success', 'แก้ไข Ticket สำเร็จ');
        header('Location: ' . APP_URL . '/modules/cs/view.php?id=' . $id);
        exit;
    }
    $ticket = array_merge($ticket, $data);
}

$pageTitle = 'แก้ไข Ticket: ' . $ticket['ticket_no'];
$serviceTypes = getServiceTypes();
$csUsers = array_merge(getUsers('CS'), getUsers('CS02'));
include __DIR__ . '/../../includes/header.php';
?>

<nav class="flex items-center gap-2 text-sm text-gray-500 mb-4">
    <a href="<?= APP_URL ?>/dashboard.php" class="hover:text-tw-brand"><i class="fas fa-home"></i></a>
    <i class="fas fa-chevron-right text-xs"></i>
    <a href="<?= APP_URL ?>/modules/cs/index.php" class="hover:text-tw-brand">Ticket</a>
    <i class="fas fa-chevron-right text-xs"></i>
    <a href="<?= APP_URL ?>/modules/cs/view.php?id=<?= $id ?>" class="hover:text-tw-brand"><?= e($ticket['ticket_no']) ?></a>
    <i class="fas fa-chevron-right text-xs"></i>
    <span class="text-gray-800">แก้ไข</span>
</nav>

<?php if (!empty($errors)): ?>
<div class="bg-red-50 border border-red-200 rounded-xl p-4 mb-4">
    <div class="flex items-center gap-2 text-red-700 font-medium mb-2"><i class="fas fa-exclamation-circle"></i> พบข้อผิดพลาด</div>
    <ul class="list-disc list-inside text-sm text-red-600 space-y-1">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<form method="POST" class="space-y-5">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 space-y-5">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <h3 class="font-semibold text-gray-800 mb-4 flex items-center gap-2">
                    <i class="fas fa-user text-tw-brand"></i> ข้อมูลลูกค้า
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">ชื่อลูกค้า <span class="text-red-500">*</span></label>
                        <input type="text" name="customer_name" value="<?= e($ticket['customer_name']) ?>" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">เบอร์โทรศัพท์</label>
                        <input type="tel" name="customer_phone" value="<?= e($ticket['customer_phone']) ?>" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">อีเมล</label>
                        <input type="email" name="customer_email" value="<?= e($ticket['customer_email']) ?>" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <h3 class="font-semibold text-gray-800 mb-4 flex items-center gap-2">
                    <i class="fas fa-ticket-alt text-tw-brand"></i> รายละเอียด Ticket
                </h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">หัวข้อ <span class="text-red-500">*</span></label>
                        <input type="text" name="subject" value="<?= e($ticket['subject']) ?>" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">รายละเอียด</label>
                        <textarea name="description" rows="4" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand resize-none"><?= e($ticket['description']) ?></textarea>
                    </div>
                </div>
            </div>
        </div>
        <div class="space-y-5">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <h3 class="font-semibold text-gray-800 mb-4 flex items-center gap-2">
                    <i class="fas fa-sliders-h text-tw-brand"></i> การตั้งค่า
                </h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">สถานะ</label>
                        <select name="status" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                            <option value="open" <?= $ticket['status']==='open'?'selected':'' ?>>เปิด</option>
                            <option value="in_progress" <?= $ticket['status']==='in_progress'?'selected':'' ?>>กำลังดำเนินการ</option>
                            <option value="pending" <?= $ticket['status']==='pending'?'selected':'' ?>>รอดำเนินการ</option>
                            <option value="resolved" <?= $ticket['status']==='resolved'?'selected':'' ?>>แก้ไขแล้ว</option>
                            <option value="closed" <?= $ticket['status']==='closed'?'selected':'' ?>>ปิด</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">ประเภทบริการ</label>
                        <select name="service_type_id" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                            <option value="">-- เลือกประเภท --</option>
                            <?php foreach ($serviceTypes as $st): ?>
                            <option value="<?= $st['id'] ?>" <?= $ticket['service_type_id']==$st['id']?'selected':'' ?>><?= e($st['type_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">ความสำคัญ</label>
                        <select name="priority" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                            <option value="low" <?= $ticket['priority']==='low'?'selected':'' ?>>ต่ำ</option>
                            <option value="medium" <?= $ticket['priority']==='medium'?'selected':'' ?>>ปานกลาง</option>
                            <option value="high" <?= $ticket['priority']==='high'?'selected':'' ?>>สูง</option>
                            <option value="urgent" <?= $ticket['priority']==='urgent'?'selected':'' ?>>เร่งด่วน</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">มอบหมายให้</label>
                        <select name="assigned_to" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                            <option value="">-- ยังไม่มอบหมาย --</option>
                            <?php foreach ($csUsers as $u): ?>
                            <option value="<?= $u['id'] ?>" <?= $ticket['assigned_to']==$u['id']?'selected':'' ?>><?= e($u['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="flex flex-col gap-2">
                <button type="submit" class="w-full bg-tw-brand hover:bg-tw-brand-hover text-white py-3 rounded-xl font-medium flex items-center justify-center gap-2 transition-all">
                    <i class="fas fa-save"></i> บันทึกการแก้ไข
                </button>
                <a href="<?= APP_URL ?>/modules/cs/view.php?id=<?= $id ?>" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 py-3 rounded-xl font-medium flex items-center justify-center gap-2 transition-all text-center">
                    <i class="fas fa-times"></i> ยกเลิก
                </a>
            </div>
        </div>
    </div>
</form>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

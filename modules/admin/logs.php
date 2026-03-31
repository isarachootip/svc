<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN']);

$db = getDB();
$pageTitle = 'Activity Log';

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 30;
$search  = sanitize($_GET['search'] ?? '');

$where = ['1=1'];
$params = [];
if ($search) { $where[] = "(al.action LIKE ? OR al.module LIKE ? OR u.username LIKE ?)"; $params = ["%$search%","%$search%","%$search%"]; }
$whereStr = implode(' AND ', $where);

$countStmt = $db->prepare("SELECT COUNT(*) FROM activity_logs al LEFT JOIN users u ON al.user_id=u.id WHERE $whereStr");
$countStmt->execute($params);
$total = $countStmt->fetchColumn();

$offset = ($page - 1) * $perPage;
$stmt = $db->prepare("SELECT al.*, u.username, u.full_name FROM activity_logs al LEFT JOIN users u ON al.user_id=u.id WHERE $whereStr ORDER BY al.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$logs = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
    <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
        <i class="fas fa-history text-tw-brand"></i> Activity Log
    </h2>
    <span class="text-sm text-gray-500">ทั้งหมด <?= number_format($total) ?> รายการ</span>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-5">
    <form method="GET" class="flex gap-3">
        <div class="flex-1 relative">
            <input type="text" name="search" value="<?= e($search) ?>" placeholder="ค้นหา action, module, username..."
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
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">เวลา</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">ผู้ใช้</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Action</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Module</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden lg:table-cell">IP Address</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php if (empty($logs)): ?>
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">ไม่พบข้อมูล</td></tr>
                <?php else: ?>
                <?php foreach ($logs as $log): ?>
                <?php
                $actionColors = ['LOGIN'=>'text-green-600','LOGOUT'=>'text-gray-500','CREATE_TICKET'=>'text-tw-brand','EDIT_TICKET'=>'text-yellow-600','UPDATE_STATUS'=>'text-orange-600','ADD_NOTE'=>'text-purple-600','CREATE_GR'=>'text-green-600','INSPECT_GR'=>'text-tw-brand','APPROVE_GR'=>'text-green-700','REJECT_GR'=>'text-red-600','CREATE_DIST'=>'text-purple-600','UPDATE_DIST_STATUS'=>'text-orange-600'];
                $ac = $actionColors[$log['action']] ?? 'text-gray-600';
                ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5 text-gray-400 text-xs whitespace-nowrap"><?= formatDateTime($log['created_at']) ?></td>
                    <td class="px-4 py-2.5">
                        <div class="font-medium text-gray-700 text-xs"><?= e($log['full_name']??'System') ?></div>
                        <div class="text-gray-400 text-xs">@<?= e($log['username']??'-') ?></div>
                    </td>
                    <td class="px-4 py-2.5">
                        <span class="font-mono text-xs font-semibold <?= $ac ?>"><?= e($log['action']) ?></span>
                        <?php if ($log['record_id']): ?>
                        <span class="text-gray-400 text-xs ml-1">#<?= $log['record_id'] ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-2.5">
                        <span class="px-2 py-0.5 bg-gray-100 text-gray-600 rounded text-xs uppercase"><?= e($log['module']) ?></span>
                    </td>
                    <td class="px-4 py-2.5 hidden lg:table-cell text-gray-400 text-xs"><?= e($log['ip_address']??'-') ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($total > $perPage): ?>
    <div class="px-4 py-3 border-t border-gray-100">
        <?= pagination($total, $perPage, $page, '?' . http_build_query(array_filter(['search'=>$search]))) ?>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

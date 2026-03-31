<?php
/**
 * SVC Repair System - Installer v2
 * เปิดหน้านี้เพื่อสร้าง/รีเซ็ตฐานข้อมูล
 */
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'svc_db';

$msgs = [];
$ok   = true;

try {
    $pdo = new PDO("mysql:host=$DB_HOST;charset=utf8mb4", $DB_USER, $DB_PASS,
                   [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $msgs[] = ['ok','เชื่อมต่อ MySQL สำเร็จ'];
} catch (PDOException $e) {
    $ok = false;
    $msgs[] = ['err','ไม่สามารถเชื่อมต่อ MySQL: '.$e->getMessage()];
}

if ($ok) {
    $fresh = isset($_GET['fresh']);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$DB_NAME` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$DB_NAME`");
    $msgs[] = ['ok',"ฐานข้อมูล <strong>$DB_NAME</strong> พร้อม"];

    if ($fresh) {
        $pdo->exec("SET FOREIGN_KEY_CHECKS=0");
        foreach (['activity_logs','repair_logs','repair_parts','repair_jobs',
                  'product_skus','product_models','product_brands','product_categories',
                  'customers','users','branches'] as $t) {
            $pdo->exec("DROP TABLE IF EXISTS `$t`");
        }
        $pdo->exec("SET FOREIGN_KEY_CHECKS=1");
        $msgs[] = ['warn','ลบตารางเก่าทั้งหมดแล้ว'];
    }

    // Read schema file
    $sqlFile = __DIR__ . '/sql/schema.sql';
    if (file_exists($sqlFile)) {
        $sql = file_get_contents($sqlFile);
        // Remove CREATE DATABASE / USE statements (already done)
        $sql = preg_replace('/^CREATE DATABASE.*?;/im', '', $sql);
        $sql = preg_replace('/^USE.*?;/im', '', $sql);
        $sql = preg_replace('/^SET FOREIGN_KEY_CHECKS.*?;/im', '', $sql);
        $sql = preg_replace('/^DROP TABLE.*?;/im', '', $sql);
        // Split and run
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        $tableCount = 0;
        foreach ($statements as $s) {
            if (empty($s) || str_starts_with(strtoupper(ltrim($s)), '--')) continue;
            try {
                $pdo->exec($s);
                if (str_contains(strtoupper($s), 'CREATE TABLE')) $tableCount++;
            } catch (PDOException $e) {
                // Skip "already exists" errors silently for non-fresh installs
                if (!str_contains($e->getMessage(), 'already exists')) {
                    $msgs[] = ['warn', 'SQL Warning: '.substr($e->getMessage(),0,120)];
                }
            }
        }
        if ($tableCount > 0) $msgs[] = ['ok',"สร้างตาราง $tableCount ตาราง สำเร็จ"];
        else $msgs[] = ['warn','ตารางมีอยู่แล้ว (ไม่ได้สร้างใหม่) ใช้ ?fresh=1 เพื่อ reset'];
    }

    // Insert users with proper hash
    $hash = password_hash('1234', PASSWORD_BCRYPT);
    $existUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($existUsers == 0) {
        $stmt = $pdo->prepare("INSERT INTO users (username,password,full_name,role,branch_id,email,status) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute(['test_cs',  $hash,'ทดสอบ CS',    'CS',   1,'cs@svc.com',   'active']);
        $stmt->execute(['test_cs02',$hash,'ทดสอบ CS 02', 'CS02', 1,'cs02@svc.com', 'active']);
        $stmt->execute(['test_gr',  $hash,'ทดสอบ GR',    'GR',   1,'gr@svc.com',   'active']);
        $stmt->execute(['test_gr02',$hash,'ทดสอบ GR 02', 'GR02', 1,'gr02@svc.com', 'active']);
        $stmt->execute(['test_dc',  $hash,'ทดสอบ DC',    'DC',   1,'dc@svc.com',   'active']);
        $stmt->execute(['test_am',  $hash,'ทดสอบ Admin', 'ADMIN',1,'admin@svc.com','active']);
        $msgs[] = ['ok','สร้าง Users 6 บัญชีสำเร็จ (password: 1234)'];

        // Sample repair jobs
        $jobHash = password_hash('1234', PASSWORD_BCRYPT);
        $pdo->exec("INSERT INTO repair_jobs
            (job_no, customer_name, customer_phone, source,
             brand_name, category_name, model_name, sku_code, serial_no,
             warranty_type, warranty_exp_date,
             symptom, accessories, item_condition, status,
             received_date, promised_date, branch_id, cs_id, created_by)
            VALUES
            ('SVC-20260331-0001','คุณสมชาย ใจดี','081-111-1111','ไทวัสดุ',
             'Samsung','โทรทัศน์','Samsung Smart TV 55\" TU7000','UA55TU7000K-BK','SN-20240001',
             'in_warranty','2027-03-01',
             'หน้าจอดับ ไม่มีภาพ','รีโมท, สายไฟ','ปกติ ไม่มีรอยขีดข่วน','received',
             '2026-03-31','2026-04-07',1,1,1),
            ('SVC-20260331-0002','คุณสมหญิง รักดี','082-222-2222','Walk-in',
             'Daikin','เครื่องปรับอากาศ','Daikin Inverter 18000BTU','FTKJ18XV2S-SET','SN-20240002',
             'out_warranty',NULL,
             'แอร์ไม่เย็น น้ำหยด','รีโมท','มีรอยเปรอะด้านล่าง','in_repair',
             '2026-03-30','2026-04-05',1,1,1),
            ('SVC-20260330-0001','คุณสมศักดิ์ มีสุข','083-333-3333','ไทวัสดุ',
             'LG','ตู้เย็น','LG ตู้เย็น 2 ประตู 600L','GN-B602SQCL-SL','SN-20240003',
             'in_warranty','2026-12-31',
             'ตู้เย็นไม่เย็น คอมเพรสเซอร์ไม่ทำงาน','ไม่มี','ปกติ','ready_return',
             '2026-03-28','2026-04-02',1,1,1)");
        $msgs[] = ['ok','เพิ่มข้อมูลตัวอย่าง (Repair Jobs) สำเร็จ'];
    } else {
        $msgs[] = ['warn',"มีข้อมูลอยู่แล้ว ($existUsers users) — ข้าม seed data ใช้ ?fresh=1 เพื่อ reset"];
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>SVC Repair - Installer</title>
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Sarabun',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:2rem;
     background:linear-gradient(135deg,#0f172a 0%,#1e3a8a 50%,#1d4ed8 100%)}
.card{background:#fff;border-radius:1.25rem;padding:2.5rem;width:100%;max-width:640px;box-shadow:0 25px 50px rgba(0,0,0,.4)}
.header{display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem;padding-bottom:1rem;border-bottom:1px solid #e5e7eb}
.icon{width:52px;height:52px;background:linear-gradient(135deg,#1e40af,#2563eb);border-radius:14px;display:flex;align-items:center;justify-content:center}
.icon i{font-size:1.5rem;color:#fff}
h1{font-size:1.375rem;font-weight:700;color:#1e40af}
.sub{font-size:.8125rem;color:#6b7280}
.msg{display:flex;align-items:flex-start;gap:.75rem;padding:.75rem 1rem;border-radius:.75rem;margin-bottom:.5rem;font-size:.875rem}
.ok{background:#f0fdf4;border:1px solid #bbf7d0;color:#166534}
.err{background:#fef2f2;border:1px solid #fecaca;color:#991b1b}
.warn{background:#fffbeb;border:1px solid #fde68a;color:#92400e}
.ok i{color:#22c55e;flex-shrink:0}.err i{color:#ef4444;flex-shrink:0}.warn i{color:#f59e0b;flex-shrink:0}
.accounts{margin-top:1rem;background:#eff6ff;border-radius:.75rem;padding:1rem}
.accounts h3{font-size:.875rem;font-weight:600;color:#1e40af;margin-bottom:.5rem}
.acc-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:.5rem}
.acc-item{background:#fff;border:1px solid #bfdbfe;border-radius:.5rem;padding:.5rem .75rem;font-size:.8125rem}
.acc-role{font-weight:700;color:#1e40af;font-size:.75rem}
.acc-user{color:#374151}
.actions{margin-top:1.5rem;display:flex;gap:.75rem;flex-wrap:wrap}
.btn{display:inline-flex;align-items:center;gap:.5rem;padding:.75rem 1.5rem;border-radius:.875rem;font-size:.9375rem;font-weight:600;text-decoration:none;cursor:pointer;border:none;font-family:'Sarabun',sans-serif;transition:all .2s}
.btn-blue{background:linear-gradient(135deg,#1e40af,#2563eb);color:#fff;box-shadow:0 4px 15px rgba(37,99,235,.3)}
.btn-blue:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(37,99,235,.4)}
.btn-red{background:linear-gradient(135deg,#dc2626,#ef4444);color:#fff}
.btn-red:hover{transform:translateY(-1px)}
</style>
</head>
<body>
<div class="card">
    <div class="header">
        <div class="icon"><i class="fas fa-tools"></i></div>
        <div>
            <h1>SVC Repair System — Installer</h1>
            <div class="sub">ระบบรับสินค้าเข้าซ่อม v2.0</div>
        </div>
    </div>

    <?php foreach ($msgs as [$type, $msg]): ?>
    <div class="msg <?= $type ?>">
        <i class="fas <?= $type==='ok'?'fa-check-circle':($type==='err'?'fa-times-circle':'fa-exclamation-triangle') ?>"></i>
        <span><?= $msg ?></span>
    </div>
    <?php endforeach; ?>

    <?php if ($ok): ?>
    <div class="accounts">
        <h3><i class="fas fa-users"></i> บัญชีผู้ใช้งาน (password: 1234)</h3>
        <div class="acc-grid">
            <?php
            $accs = [
                ['CS','test_cs','รับงานซ่อม'],
                ['CS02','test_cs02','CS Senior'],
                ['GR','test_gr','รับสินค้าเข้า'],
                ['GR02','test_gr02','GR Senior'],
                ['DC','test_dc','ส่งคืนลูกค้า'],
                ['ADMIN','test_am','ผู้ดูแล'],
            ];
            foreach ($accs as [$role,$user,$desc]):
            ?>
            <div class="acc-item">
                <div class="acc-role"><?= $role ?></div>
                <div class="acc-user"><?= $user ?></div>
                <div style="color:#6b7280;font-size:.7rem"><?= $desc ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="actions">
        <a href="index.php" class="btn btn-blue"><i class="fas fa-sign-in-alt"></i> ไปหน้า Login</a>
        <a href="install.php?fresh=1" class="btn btn-red"
           onclick="return confirm('⚠️ จะลบข้อมูลทั้งหมดและสร้างใหม่!\nยืนยัน?')">
            <i class="fas fa-redo"></i> Fresh Install (Reset ทั้งหมด)
        </a>
    </div>
    <?php else: ?>
    <div class="actions">
        <a href="install.php" class="btn btn-blue"><i class="fas fa-redo"></i> ลองใหม่</a>
    </div>
    <?php endif; ?>
</div>
</body>
</html>

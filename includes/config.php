<?php
/**
 * Environment (Docker / server): ตั้งค่าใน docker-compose หรือ .env
 * SVC_DB_HOST, SVC_DB_USER, SVC_DB_PASS, SVC_DB_NAME, SVC_DB_PORT, SVC_APP_URL
 */
function svc_env(string $key, string $default = ''): string {
    $v = getenv($key);
    if ($v === false || $v === '') {
        return $default;
    }
    return $v;
}

// Database — PostgreSQL
define('DB_HOST', svc_env('SVC_DB_HOST', '127.0.0.1'));
define('DB_USER', svc_env('SVC_DB_USER', 'postgres'));
define('DB_PASS', svc_env('SVC_DB_PASS', 'postgres'));
define('DB_NAME', svc_env('SVC_DB_NAME', 'svc_db'));
define('DB_PORT', (int) svc_env('SVC_DB_PORT', '5433'));
define('DB_DRIVER', 'pgsql');

// App
define('APP_NAME', 'SVC Repair');
define('APP_VERSION', '2.0.0');
define('APP_URL', svc_env('SVC_APP_URL', 'http://localhost/project4'));
define('APP_TIMEZONE', 'Asia/Bangkok');
define('SESSION_TIMEOUT', 7200);

date_default_timezone_set(APP_TIMEZONE);

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "pgsql:host=".DB_HOST.";port=".DB_PORT.";dbname=".DB_NAME;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            $pdo->exec("SET client_encoding TO 'UTF8'");
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;padding:20px;background:#fee2e2;color:#991b1b;border-radius:8px;margin:20px">
                <strong>Database Error:</strong> '.$e->getMessage().'
                <br><br>กรุณารัน <a href="'.APP_URL.'/install.php">install.php</a> ก่อน
            </div>');
        }
    }
    return $pdo;
}

if (session_status() === PHP_SESSION_NONE) session_start();

// Roles
define('ROLE_NAMES', [
    'CS'    => 'Customer Service',
    'CS02'  => 'Customer Service (Senior)',
    'GR'    => 'รับสินค้าเข้าศูนย์ซ่อม',
    'GR02'  => 'รับสินค้า (Senior)',
    'DC'    => 'จัดส่งคืนลูกค้า',
    'ADMIN' => 'ผู้ดูแลระบบ',
]);

define('ROLE_PERMISSIONS', [
    'CS'    => ['cs'],
    'CS02'  => ['cs'],
    'GR'    => ['gr'],
    'GR02'  => ['gr'],
    'DC'    => ['dc'],
    'ADMIN' => ['cs','gr','dc','admin'],
]);

// Job Status
define('JOB_STATUSES', [
    'draft'          => 'ร่าง',
    'received'       => 'รับงานแล้ว',
    'sent_to_center' => 'ส่งเข้าศูนย์ซ่อม',
    'in_repair'      => 'กำลังซ่อม',
    'waiting_parts'  => 'รอชิ้นส่วน',
    'repaired'       => 'ซ่อมเสร็จ',
    'qc_pass'        => 'ผ่าน QC',
    'qc_fail'        => 'ไม่ผ่าน QC',
    'ready_return'   => 'พร้อมส่งคืน',
    'returned'       => 'ส่งคืนแล้ว',
    'cannot_repair'  => 'ซ่อมไม่ได้',
    'cancelled'      => 'ยกเลิก',
]);

define('JOB_STATUS_COLORS', [
    'draft'          => 'bg-gray-100 text-gray-600',
    'received'       => 'bg-tw-brand-soft text-tw-brand',
    'sent_to_center' => 'bg-gray-100 text-gray-800',
    'in_repair'      => 'bg-yellow-100 text-yellow-700',
    'waiting_parts'  => 'bg-orange-100 text-orange-700',
    'repaired'       => 'bg-teal-100 text-teal-700',
    'qc_pass'        => 'bg-green-100 text-green-700',
    'qc_fail'        => 'bg-red-100 text-red-700',
    'ready_return'   => 'bg-purple-100 text-purple-700',
    'returned'       => 'bg-green-200 text-green-800',
    'cannot_repair'  => 'bg-red-200 text-red-800',
    'cancelled'      => 'bg-gray-200 text-gray-600',
]);

define('WARRANTY_TYPES', [
    'in_warranty'  => 'ในประกัน',
    'out_warranty' => 'นอกประกัน',
    'extended'     => 'ประกันเพิ่มเติม',
]);

define('WARRANTY_COLORS', [
    'in_warranty'  => 'bg-green-100 text-green-700',
    'out_warranty' => 'bg-red-100 text-red-700',
    'extended'     => 'bg-amber-50 text-amber-900',
]);

define('SOURCES', ['ไทวัสดุ','HomePro','Online','Walk-in','Other']);

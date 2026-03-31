<?php
require_once __DIR__ . '/includes/config.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . APP_URL . '/dashboard.php');
    exit;
}

require_once __DIR__ . '/includes/auth.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $result   = login($username, $password);
    if ($result['success']) {
        header('Location: ' . APP_URL . '/dashboard.php');
        exit;
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>เข้าสู่ระบบ — <?= APP_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*,*::before,*::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
    --tw-red: #C8161D;
    --tw-red-hover: #A01218;
    --tw-soft: #FDE8E9;
}

body {
    font-family: 'Sarabun', system-ui, sans-serif;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 1.5rem;
    position: relative;
    background: #f3f4f6;
}

.top-strip {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--tw-red);
    z-index: 10;
}

.card {
    position: relative;
    z-index: 1;
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 0.5rem;
    padding: 2.25rem;
    width: 100%;
    max-width: 420px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.06);
}

.logo-wrap {
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 1.75rem;
}
.logo-icon {
    width: 56px;
    height: 56px;
    background: var(--tw-red);
    border-radius: 0.375rem;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 1rem;
    flex-shrink: 0;
}
.logo-icon i { font-size: 1.5rem; color: #fff; }
.logo-text h1 { font-size: 1.375rem; font-weight: 700; color: #111827; line-height: 1.2; }
.logo-text .sub { font-size: 0.8125rem; color: var(--tw-red); font-weight: 600; margin-top: 2px; }
.logo-text .hint { font-size: 0.75rem; color: #6b7280; margin-top: 2px; }

label { display: block; font-size: 0.875rem; font-weight: 500; color: #374151; margin-bottom: 0.4rem; }

.input-wrap { position: relative; margin-bottom: 1rem; }
.input-wrap i { position: absolute; left: 0.875rem; top: 50%; transform: translateY(-50%); color: #9ca3af; font-size: 0.875rem; }
input[type="text"], input[type="password"] {
    width: 100%;
    background: #f3f4f6;
    border: 1px solid #e5e7eb;
    border-radius: 0.375rem;
    color: #111827;
    padding: 0.75rem 1rem 0.75rem 2.5rem;
    font-family: 'Sarabun', sans-serif;
    font-size: 0.9375rem;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
}
input[type="text"]::placeholder, input[type="password"]::placeholder { color: #9ca3af; }
input[type="text"]:focus, input[type="password"]:focus {
    border-color: var(--tw-red);
    box-shadow: 0 0 0 3px rgba(200, 22, 29, 0.12);
    background: #fff;
}

.btn-login {
    width: 100%;
    background: var(--tw-red);
    color: #fff;
    border: none;
    border-radius: 0.375rem;
    padding: 0.875rem;
    font-size: 1rem;
    font-weight: 600;
    font-family: 'Sarabun', sans-serif;
    cursor: pointer;
    margin-top: 0.5rem;
    transition: background 0.2s, transform 0.15s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}
.btn-login:hover { background: var(--tw-red-hover); }
.btn-login:active { transform: scale(0.99); }

.error-box {
    background: #fef2f2;
    border: 1px solid #fecaca;
    border-radius: 0.375rem;
    padding: 0.75rem 1rem;
    color: #b91c1c;
    font-size: 0.875rem;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.demo-box {
    margin-top: 1.5rem;
    background: #f9fafb;
    border: 1px solid #e5e7eb;
    border-radius: 0.375rem;
    padding: 1rem;
}
.demo-box p { font-size: 0.75rem; color: #6b7280; margin-bottom: 0.5rem; text-align: center; }
.demo-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.4rem; }
.demo-item {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 0.25rem;
    padding: 0.4rem 0.5rem;
    cursor: pointer;
    transition: border-color 0.15s, background 0.15s;
}
.demo-item:hover { background: var(--tw-soft); border-color: var(--tw-red); }
.demo-item .role { font-size: 0.6875rem; font-weight: 700; color: var(--tw-red); }
.demo-item .user { font-size: 0.6875rem; color: #4b5563; }

.divider { height: 1px; background: #e5e7eb; margin: 1.25rem 0; }
</style>
</head>
<body>
<div class="top-strip" aria-hidden="true"></div>

<div class="card">
    <div class="logo-wrap">
        <div class="logo-icon"><i class="fas fa-wrench"></i></div>
        <div class="logo-text">
            <h1>SVC Repair</h1>
            <p class="sub">ไทวัสดุ</p>
            <p class="hint">ระบบรับสินค้าเข้าซ่อม</p>
        </div>
    </div>

    <?php if ($_GET['timeout'] ?? false): ?>
    <div class="error-box"><i class="fas fa-clock"></i> Session หมดอายุ กรุณาเข้าสู่ระบบใหม่</div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="error-box"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="on">
        <div>
            <label for="username">ชื่อผู้ใช้</label>
            <div class="input-wrap">
                <i class="fas fa-user"></i>
                <input type="text" id="username" name="username"
                    value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                    placeholder="กรอก Username" required autofocus autocomplete="username">
            </div>
        </div>
        <div>
            <label for="password">รหัสผ่าน</label>
            <div class="input-wrap">
                <i class="fas fa-lock"></i>
                <input type="password" id="password" name="password"
                    placeholder="กรอก Password" required autocomplete="current-password">
            </div>
        </div>
        <button type="submit" class="btn-login">
            <i class="fas fa-sign-in-alt"></i> เข้าสู่ระบบ
        </button>
    </form>

    <div class="demo-box">
        <p>บัญชีทดสอบ (password: 1234) — คลิกเพื่อเติม</p>
        <div class="demo-grid">
            <?php
            $demos = [
                ['CS','test_cs','รับงานซ่อม'],
                ['CS02','test_cs02','CS Senior'],
                ['GR','test_gr','รับเข้าศูนย์'],
                ['GR02','test_gr02','GR Senior'],
                ['DC','test_dc','ส่งคืน'],
                ['ADMIN','test_am','ผู้ดูแล'],
            ];
            foreach ($demos as [$role,$user,$desc]):
            ?>
            <div class="demo-item" onclick="fillLogin('<?= $user ?>')">
                <div class="role"><?= $role ?></div>
                <div class="user"><?= $user ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
function fillLogin(u) {
    document.getElementById('username').value = u;
    document.getElementById('password').value = '1234';
    document.getElementById('password').focus();
}
</script>
</body>
</html>

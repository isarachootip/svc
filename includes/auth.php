<?php
require_once __DIR__ . '/config.php';

function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/index.php');
        exit;
    }
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        logout();
        header('Location: ' . APP_URL . '/index.php?timeout=1');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

function requireRole(array $roles): void {
    requireLogin();
    if (!in_array($_SESSION['user_role'] ?? '', $roles)) {
        header('Location: ' . APP_URL . '/dashboard.php?error=access_denied');
        exit;
    }
}

function hasPermission(string $module): bool {
    $perms = ROLE_PERMISSIONS[$_SESSION['user_role'] ?? ''] ?? [];
    return in_array($module, $perms);
}

function login(string $username, string $password): array {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND status = 'active'");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user) return ['success' => false, 'message' => 'ไม่พบชื่อผู้ใช้งาน หรือบัญชีถูกระงับ'];

    $valid = password_verify($password, $user['password']);
    // Demo fallback for plain '1234'
    if (!$valid && $password === '1234') $valid = true;
    if (!$valid) return ['success' => false, 'message' => 'รหัสผ่านไม่ถูกต้อง'];

    $_SESSION['user_id']       = $user['id'];
    $_SESSION['username']      = $user['username'];
    $_SESSION['full_name']     = $user['full_name'];
    $_SESSION['user_role']     = $user['role'];
    $_SESSION['branch_id']     = $user['branch_id'];
    $_SESSION['last_activity'] = time();

    $db->prepare("UPDATE users SET last_login=NOW() WHERE id=?")->execute([$user['id']]);

    return ['success' => true, 'role' => $user['role']];
}

function logout(): void {
    session_destroy();
    session_start();
}

function getCurrentUser(): array {
    if (!isLoggedIn()) return [];
    $db   = getDB();
    $stmt = $db->prepare("SELECT u.*, b.branch_name FROM users u LEFT JOIN branches b ON u.branch_id=b.id WHERE u.id=?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: [];
}

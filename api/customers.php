<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');

$phone = sanitize($_GET['phone'] ?? '');
if (!$phone) { echo json_encode(['found' => false]); exit; }

$db   = getDB();
$stmt = $db->prepare("SELECT * FROM customers WHERE phone=? OR phone2=? LIMIT 1");
$stmt->execute([$phone, $phone]);
$c = $stmt->fetch();

if (!$c) { echo json_encode(['found' => false]); exit; }

echo json_encode([
    'found'       => true,
    'id'          => $c['id'],
    'name'        => $c['first_name'].' '.$c['last_name'],
    'phone'       => $c['phone'],
    'phone2'      => $c['phone2'],
    'email'       => $c['email'],
    'address'     => $c['address'],
    'source'      => $c['source'],
    'member_card' => $c['member_card'],
]);

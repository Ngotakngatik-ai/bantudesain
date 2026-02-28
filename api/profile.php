<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit;
}

$db     = getDB();
$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

// GET — profil sendiri
if ($method === 'GET') {
    $stmt = $db->prepare('SELECT id, name, email, phone, role, created_at FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    echo json_encode(['success'=>true,'data'=>$user]);

// PUT — update nama & phone
} elseif ($method === 'PUT' || $method === 'POST') {
    $data  = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $name  = trim($data['name']  ?? '');
    $phone = trim($data['phone'] ?? '');

    if (!$name) {
        echo json_encode(['success'=>false,'message'=>'Nama tidak boleh kosong.']); exit;
    }

    $stmt = $db->prepare('UPDATE users SET name=?, phone=? WHERE id=?');
    $stmt->execute([$name, $phone, $userId]);

    $_SESSION['user_name'] = $name;
    echo json_encode(['success'=>true,'message'=>'Profil berhasil diperbarui.']);
} else {
    http_response_code(405);
    echo json_encode(['success'=>false,'message'=>'Method not allowed']);
}

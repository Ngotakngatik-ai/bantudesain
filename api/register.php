<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']); exit;
}

$data = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$name     = trim($data['name']     ?? '');
$email    = strtolower(trim($data['email']    ?? ''));
$password = $data['password'] ?? '';
$phone    = trim($data['phone']    ?? '');

// Validasi
if (!$name || !$email || !$password) {
    echo json_encode(['success' => false, 'message' => 'Nama, email, dan password wajib diisi.']); exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success'=>false,'message'=>'Format email tidak valid.']); exit;
}
if (strlen($password) < 8) {
    echo json_encode(['success'=>false,'message'=>'Password minimal 8 karakter.']); exit;
}

$db = getDB();

// Cek email sudah dipakai
$stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    echo json_encode(['success'=>false,'message'=>'Email sudah terdaftar.']); exit;
}

$hash = password_hash($password, PASSWORD_BCRYPT);
$stmt = $db->prepare('INSERT INTO users (name,email,password,phone,role) VALUES (?,?,?,?,?)');
$stmt->execute([$name, $email, $hash, $phone, 'client']);
$userId = $db->lastInsertId();

$_SESSION['user_id']   = $userId;
$_SESSION['user_name'] = $name;
$_SESSION['user_email']= $email;
$_SESSION['user_role'] = 'client';

echo json_encode([
    'success'  => true,
    'message'  => 'Registrasi berhasil!',
    'redirect' => 'client-dashboard.html',
    'user'     => ['id'=>$userId,'name'=>$name,'email'=>$email,'role'=>'client']
]);

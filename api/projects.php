<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

// Auth check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit;
}

$db     = getDB();
$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

// GET — list proyek milik user
if ($method === 'GET') {
    $stmt = $db->prepare('SELECT * FROM projects WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->execute([$userId]);
    $projects = $stmt->fetchAll();
    echo json_encode(['success'=>true,'data'=>$projects]);

// POST — buat proyek baru
} elseif ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    $name        = trim($data['name']         ?? '');
    $serviceType = trim($data['service_type'] ?? '');
    $budget      = trim($data['budget']       ?? '');
    $description = trim($data['description']  ?? '');

    if (!$name || !$serviceType) {
        echo json_encode(['success'=>false,'message'=>'Nama proyek dan jenis layanan wajib diisi.']); exit;
    }

    $stmt = $db->prepare(
        'INSERT INTO projects (user_id,name,service_type,budget,description,status) VALUES (?,?,?,?,?,?)'
    );
    $stmt->execute([$userId, $name, $serviceType, $budget, $description, 'pending']);
    $newId = $db->lastInsertId();

    $stmt = $db->prepare('SELECT * FROM projects WHERE id = ?');
    $stmt->execute([$newId]);
    $project = $stmt->fetch();

    echo json_encode(['success'=>true,'message'=>'Proyek berhasil dibuat!','data'=>$project]);

} else {
    http_response_code(405);
    echo json_encode(['success'=>false,'message'=>'Method not allowed']);
}

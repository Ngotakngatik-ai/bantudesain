<?php
session_start();
header('Content-Type: application/json');
require_once '../../config/db.php';

// Admin only
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success'=>false,'message'=>'Forbidden']); exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success'=>false,'message'=>'Method not allowed']); exit;
}

$data      = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$projectId = (int)($data['project_id'] ?? 0);
$status    = $data['status'] ?? '';
$notes     = trim($data['notes'] ?? '');

$allowed = ['pending','in_progress','review','done','cancelled'];
if (!$projectId || !in_array($status, $allowed)) {
    echo json_encode(['success'=>false,'message'=>'Data tidak valid.']); exit;
}

$db   = getDB();
$stmt = $db->prepare('UPDATE projects SET status=?, notes=? WHERE id=?');
$stmt->execute([$status, $notes, $projectId]);

if ($stmt->rowCount() === 0) {
    echo json_encode(['success'=>false,'message'=>'Proyek tidak ditemukan.']); exit;
}

echo json_encode(['success'=>true,'message'=>'Status berhasil diperbarui.']);

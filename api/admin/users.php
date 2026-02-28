<?php
session_start();
header('Content-Type: application/json');
require_once '../../config/db.php';

// Admin only
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success'=>false,'message'=>'Forbidden']); exit;
}

$db = getDB();
$stmt = $db->query('SELECT id, name, email, phone, role, created_at FROM users ORDER BY created_at DESC');
echo json_encode(['success'=>true,'data'=>$stmt->fetchAll()]);

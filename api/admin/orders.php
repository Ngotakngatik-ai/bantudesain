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

// GET — semua proyek + info klien
$stmt = $db->query(
    'SELECT p.*, u.name AS client_name, u.email AS client_email, u.phone AS client_phone
     FROM projects p
     JOIN users u ON p.user_id = u.id
     ORDER BY p.created_at DESC'
);
$orders = $stmt->fetchAll();

// Stats
$stats = [
    'total'       => 0,
    'pending'     => 0,
    'in_progress' => 0,
    'review'      => 0,
    'done'        => 0,
    'cancelled'   => 0,
];
foreach ($orders as $o) {
    $stats['total']++;
    $s = $o['status'];
    if (isset($stats[$s])) $stats[$s]++;
}

echo json_encode(['success'=>true,'stats'=>$stats,'data'=>$orders]);

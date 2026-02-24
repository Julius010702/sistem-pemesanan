<?php
require_once '../../config/koneksi.php';
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit;
}

$order_id = $_POST['order_id'] ?? null;
$kurir_id = $_POST['kurir_id'] ?? null;

if (!$order_id || !$kurir_id) {
    echo json_encode(['success'=>false,'message'=>'Parameter kurang']); exit;
}

try {
    $stmt = $pdo->prepare("UPDATE pemesanan SET kurir_id = ? WHERE id = ?");
    $stmt->execute([$kurir_id, $order_id]);
    echo json_encode(['success'=>true,'message'=>'Kurir berhasil ditugaskan']);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}

<?php
require_once '../../config/koneksi.php';
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();

try {
    $stmt = $pdo->query("SELECT id, nama_lengkap, no_telepon, no_kendaraan FROM kurir WHERE status_aktif = 'aktif' ORDER BY nama_lengkap");
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'data'=>$data]);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}

<?php
require_once '../../config/koneksi.php';
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();

// simple auth
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit;
}

$order_id = $_POST['order_id'] ?? null;
$status = $_POST['status'] ?? null;
$kurir_id = $_POST['kurir_id'] ?? null;

if (!$order_id || !$status) {
    echo json_encode(['success'=>false,'message'=>'Parameter kurang']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Update kurir jika diberikan
    if ($kurir_id) {
        $stmt = $pdo->prepare("UPDATE pemesanan SET kurir_id = ? WHERE id = ?");
        $stmt->execute([$kurir_id, $order_id]);
    }

    // Update status
    $stmt = $pdo->prepare("UPDATE pemesanan SET status = ? WHERE id = ?");
    $stmt->execute([$status, $order_id]);

    // Jika status jadi 'dalam_pengiriman', buat log tracking awal (opsional)
    if ($status === 'dalam_pengiriman') {
        $stmt = $pdo->prepare("INSERT INTO tracking_kurir (pemesanan_id, latitude, longitude, status, keterangan, updated_at) VALUES (?, NULL, NULL, 'Kurir menuju lokasi', NULL, NOW())");
        $stmt->execute([$order_id]);
    }

    $pdo->commit();
    echo json_encode(['success'=>true,'message'=>'Status dan kurir berhasil diperbarui']);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}

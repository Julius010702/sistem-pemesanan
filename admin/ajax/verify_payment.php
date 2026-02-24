<?php
require_once '../../config/koneksi.php';
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit; }

$payment_id = $_POST['payment_id'] ?? null;
$action = $_POST['action'] ?? null; // 'accept' or 'reject'

if (!$payment_id || !$action) {
    echo json_encode(['success'=>false,'message'=>'Parameter kurang']); exit;
}

try {
    $pdo->beginTransaction();

    $status = ($action === 'accept') ? 'dikonfirmasi' : 'ditolak';
    $stmt = $pdo->prepare("UPDATE pembayaran SET status = ? WHERE id = ?");
    $stmt->execute([$status, $payment_id]);

    if ($action === 'accept') {
        // set related order payment_status? depends on schema: kita update pemesanan.status jika ingin
        $stmt = $pdo->prepare("SELECT pemesanan_id FROM pembayaran WHERE id = ?");
        $stmt->execute([$payment_id]);
        $row = $stmt->fetch();
        if ($row) {
            $stmt2 = $pdo->prepare("UPDATE pemesanan SET status = 'dikonfirmasi' WHERE id = ?");
            $stmt2->execute([$row['pemesanan_id']]);
        }
    }

    $pdo->commit();
    echo json_encode(['success'=>true,'message'=>'Pembayaran ' . ($action==='accept'?'diterima':'ditolak')]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}

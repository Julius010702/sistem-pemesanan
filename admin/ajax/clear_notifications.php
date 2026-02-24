<?php
require_once '../../config/koneksi.php';
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $pdo->exec("DELETE FROM notifikasi");
    echo json_encode(['success' => true, 'message' => 'Semua notifikasi berhasil dihapus.']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

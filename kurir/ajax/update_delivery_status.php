<?php
require_once '../../config/koneksi.php';
requireLogin();
requireRole('kurir');

$kurir_id = $_SESSION['user_id'];
$order_id = $_POST['order_id'] ?? null;
$new_status = $_POST['status'] ?? null;

if (!$order_id || !$new_status) {
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap.']);
    exit;
}

// Pastikan pesanan milik kurir ini
$order = fetchOne("SELECT * FROM pemesanan WHERE id = ? AND kurir_id = ?", [$order_id, $kurir_id]);
if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Pesanan tidak ditemukan.']);
    exit;
}

// Update status pesanan
$stmt = $pdo->prepare("UPDATE pemesanan SET status = ? WHERE id = ?");
$stmt->execute([$new_status, $order_id]);

// Simpan notifikasi ke customer
$customer_id = $order['customer_id'];
$title = "Status Pesanan Diperbarui";
$message = "Pesanan #{$order['nomor_pesanan']} kini berstatus: " . ucfirst(str_replace('_', ' ', $new_status));

$pdo->prepare("INSERT INTO notifikasi (user_id, tipe, judul, pesan, pemesanan_id, is_read, created_at)
               VALUES (?, 'order', ?, ?, ?, 0, NOW())")
    ->execute([$customer_id, $title, $message, $order_id]);

echo json_encode(['success' => true, 'message' => 'Status berhasil diperbarui.']);

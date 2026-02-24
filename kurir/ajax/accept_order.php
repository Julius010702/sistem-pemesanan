<?php
require_once '../../config/koneksi.php';
requireLogin();
requireRole('kurir');

$kurir_id = $_SESSION['user_id'];
$order_id = $_POST['order_id'] ?? null;

if (!$order_id) {
    echo json_encode(['success' => false, 'message' => 'ID pesanan tidak valid.']);
    exit;
}

// Pastikan pesanan tersedia dan belum diambil kurir lain
$order = fetchOne("SELECT * FROM pemesanan WHERE id = ? AND (kurir_id IS NULL OR kurir_id = ?)", [$order_id, $kurir_id]);
if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Pesanan tidak ditemukan atau sudah diambil kurir lain.']);
    exit;
}

// Update pesanan: assign ke kurir
$stmt = $pdo->prepare("UPDATE pemesanan SET kurir_id = ?, status = 'dalam_pengiriman' WHERE id = ?");
$stmt->execute([$kurir_id, $order_id]);

// Tambahkan notifikasi ke customer
$customer_id = $order['customer_id'];
$pdo->prepare("
    INSERT INTO notifikasi (user_id, tipe, judul, pesan, pemesanan_id, is_read, created_at)
    VALUES (?, 'order', 'Pesanan Dalam Pengiriman', 'Pesanan Anda sedang dikirim oleh kurir.', ?, 0, NOW())
")->execute([$customer_id, $order_id]);

echo json_encode(['success' => true, 'message' => 'Pesanan berhasil diterima dan status diperbarui.']);

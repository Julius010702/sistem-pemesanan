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

// Pastikan pesanan memang milik kurir ini
$order = fetchOne("SELECT * FROM pemesanan WHERE id = ? AND kurir_id = ?", [$order_id, $kurir_id]);
if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Pesanan tidak ditemukan atau bukan milik Anda.']);
    exit;
}

// Update status pesanan menjadi selesai
$stmt = $pdo->prepare("UPDATE pemesanan SET status = 'selesai', updated_at = NOW() WHERE id = ?");
$stmt->execute([$order_id]);

// Tambahkan notifikasi ke customer
$pdo->prepare("
    INSERT INTO notifikasi (user_id, tipe, judul, pesan, pemesanan_id, is_read, created_at)
    VALUES (?, 'order', 'Pesanan Telah Selesai', 'Pesanan Anda telah berhasil diantar. Terima kasih!', ?, 0, NOW())
")->execute([$order['customer_id'], $order_id]);

// Tambahkan poin atau update statistik kurir (opsional)
$pdo->prepare("UPDATE kurir SET total_pengiriman = total_pengiriman + 1 WHERE id = ?")->execute([$kurir_id]);

echo json_encode(['success' => true, 'message' => 'Pesanan berhasil diselesaikan.']);

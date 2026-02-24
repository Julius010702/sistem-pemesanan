<?php
require_once '../../config/koneksi.php';
session_start();

header('Content-Type: application/json');

$kurir_id = $_SESSION['user_id'] ?? null;
$pemesanan_id = $_POST['pemesanan_id'] ?? null;
$latitude = $_POST['latitude'] ?? null;
$longitude = $_POST['longitude'] ?? null;
$status = $_POST['status'] ?? 'Dalam Perjalanan';
$keterangan = $_POST['keterangan'] ?? null;

// Validasi dasar
if (!$kurir_id || !$pemesanan_id) {
    echo json_encode(['success' => false, 'message' => 'Kurir atau pesanan tidak valid.']);
    exit;
}

// Cegah error NULL — jika gagal mendapatkan GPS, jangan tulis ke database
if (empty($latitude) || empty($longitude)) {
    echo json_encode(['success' => false, 'message' => 'Koordinat tidak ditemukan (GPS belum aktif).']);
    exit;
}

try {
    // Cek apakah sudah ada tracking untuk pesanan ini
    $check = $pdo->prepare("SELECT id FROM tracking_kurir WHERE kurir_id = ? AND pemesanan_id = ?");
    $check->execute([$kurir_id, $pemesanan_id]);

    if ($check->rowCount() > 0) {
        // Update lokasi terakhir
        $update = $pdo->prepare("
            UPDATE tracking_kurir 
            SET latitude = ?, longitude = ?, status = ?, keterangan = ?, updated_at = NOW()
            WHERE kurir_id = ? AND pemesanan_id = ?
        ");
        $update->execute([$latitude, $longitude, $status, $keterangan, $kurir_id, $pemesanan_id]);
    } else {
        // Insert baru jika belum ada
        $insert = $pdo->prepare("
            INSERT INTO tracking_kurir (kurir_id, pemesanan_id, latitude, longitude, status, keterangan)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $insert->execute([$kurir_id, $pemesanan_id, $latitude, $longitude, $status, $keterangan]);
    }

    echo json_encode(['success' => true, 'message' => 'Lokasi berhasil diperbarui']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

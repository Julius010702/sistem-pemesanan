<?php
require_once '../../config/koneksi.php';

/**
 * Fungsi untuk menambah notifikasi ke tabel `notifikasi`
 * 
 * @param int $user_id ID user yang menerima notifikasi
 * @param string $judul Judul singkat notifikasi
 * @param string $pesan Isi pesan detail
 * @param string $tipe Jenis notifikasi (misalnya: 'pesanan', 'pembayaran', 'sistem')
 * @param int|null $pemesanan_id ID pemesanan terkait (opsional)
 * @return bool True jika berhasil, false jika gagal
 */
function addNotification($user_id, $judul, $pesan, $tipe = 'sistem', $pemesanan_id = null)
{
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifikasi (user_id, tipe, judul, pesan, pemesanan_id, is_read, created_at)
            VALUES (?, ?, ?, ?, ?, 0, NOW())
        ");
        return $stmt->execute([$user_id, $tipe, $judul, $pesan, $pemesanan_id]);
    } catch (Exception $e) {
        error_log("Gagal menambah notifikasi: " . $e->getMessage());
        return false;
    }
}

// Jika file ini dipanggil langsung lewat AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $user_id = $_POST['user_id'] ?? null;
    $judul = $_POST['judul'] ?? '';
    $pesan = $_POST['pesan'] ?? '';
    $tipe = $_POST['tipe'] ?? 'sistem';
    $pemesanan_id = $_POST['pemesanan_id'] ?? null;

    if (!$user_id || !$judul || !$pesan) {
        echo json_encode(['success' => false, 'message' => 'Data tidak lengkap.']);
        exit;
    }

    $success = addNotification($user_id, $judul, $pesan, $tipe, $pemesanan_id);
    echo json_encode([
        'success' => $success,
        'message' => $success ? 'Notifikasi berhasil ditambahkan.' : 'Gagal menambah notifikasi.'
    ]);
}

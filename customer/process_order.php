<?php
require_once '../config/koneksi.php';

// Jalankan session hanya jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Pastikan user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Ambil isi keranjang user
$query = "
    SELECT c.*, m.nama_menu, m.harga
    FROM cart c
    INNER JOIN menu m ON c.menu_id = m.id
    WHERE c.user_id = ?
";
$stmt = $pdo->prepare($query);
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

if (empty($cart_items)) {
    echo "<script>alert('Keranjang Anda kosong!'); window.location='cart.php';</script>";
    exit;
}

// Hitung total harga
$total_harga = 0;
foreach ($cart_items as $item) {
    $total_harga += $item['harga'] * $item['quantity'];
}

// Ambil data user (untuk nama dan alamat)
$stmt = $pdo->prepare("SELECT nama_lengkap, alamat FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$nama_pemesan = $user['nama_lengkap'] ?? 'Pelanggan';
$alamat_pengiriman = $user['alamat'] ?? 'Alamat belum diisi';

// Data tambahan (jika ada form checkout)
$metode_pengambilan = $_POST['metode_pengambilan'] ?? 'delivery';
$metode_pembayaran = $_POST['metode_pembayaran'] ?? 'transfer';
$catatan = $_POST['catatan'] ?? null;
$biaya_pengiriman = ($metode_pengambilan === 'delivery') ? 5000 : 0;

// Buat nomor pesanan unik
$nomor_pesanan = 'ORD' . date('YmdHis') . rand(100, 999);

try {
    $pdo->beginTransaction();

    // === Simpan ke tabel pemesanan ===
    $insert_order = "
        INSERT INTO pemesanan 
        (nomor_pesanan, customer_id, nama_pemesan, total_harga, status, catatan, alamat_pengiriman, metode_pembayaran, metode_pengambilan, biaya_pengiriman, created_at)
        VALUES (?, ?, ?, ?, 'pending', ?, ?, ?, ?, ?, NOW())
    ";
    $stmt = $pdo->prepare($insert_order);
    $stmt->execute([
        $nomor_pesanan,
        $user_id,
        $nama_pemesan,
        $total_harga,
        $catatan,
        $alamat_pengiriman,
        $metode_pembayaran,
        $metode_pengambilan,
        $biaya_pengiriman
    ]);
    $pemesanan_id = $pdo->lastInsertId();

    // === Simpan ke tabel detail_pemesanan ===
    $insert_detail = $pdo->prepare("
        INSERT INTO detail_pemesanan (pemesanan_id, menu_id, quantity, harga, subtotal, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");

    foreach ($cart_items as $item) {
        $subtotal = $item['harga'] * $item['quantity'];
        $insert_detail->execute([
            $pemesanan_id,
            $item['menu_id'],
            $item['quantity'],
            $item['harga'],
            $subtotal
        ]);
    }

    // === Hapus isi keranjang setelah checkout ===
    $pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$user_id]);

    $pdo->commit();

    echo "<script>
        alert('Pesanan berhasil dibuat! Nomor pesanan Anda: $nomor_pesanan');
        window.location='orders.php';
    </script>";

} catch (Exception $e) {
    $pdo->rollBack();
    echo '<pre style="color:red; background:#fff; padding:15px; border-radius:10px; font-family:monospace;">';
    echo '<b>Terjadi Kesalahan:</b><br>' . htmlspecialchars($e->getMessage());
    echo '</pre>';
    exit;
}

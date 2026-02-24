<?php
require_once '../../config/koneksi.php';
session_start();

header('Content-Type: application/json');

// Pastikan user login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$order_id = $_GET['order_id'] ?? 0;

try {
    // Ambil data pesanan
    $stmt = $pdo->prepare("
        SELECT p.*, 
               k.nama_lengkap AS kurir_name,
               k.no_telepon AS kurir_phone,
               k.no_kendaraan,
               k.latitude AS kurir_latitude,
               k.longitude AS kurir_longitude
        FROM pemesanan p
        LEFT JOIN kurir k ON p.kurir_id = k.id
        WHERE p.id = ? AND p.customer_id = ?
    ");
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Pesanan tidak ditemukan']);
        exit;
    }

    // Ambil lokasi restoran (bisa dari tabel "restoran" atau hardcode jika hanya 1 restoran)
    $restaurant_location = [
        'name' => 'Warung Makan Sederhana',
        'address' => 'Jl. El Tari No. 12, Kupang, NTT',
        'latitude' => -10.1718,
        'longitude' => 123.5974
    ];

    // Ambil lokasi kurir (jika tersedia)
    $stmt = $pdo->prepare("
        SELECT latitude, longitude, status, keterangan, updated_at
        FROM tracking_kurir
        WHERE pemesanan_id = ?
        ORDER BY updated_at DESC
        LIMIT 1
    ");
    $stmt->execute([$order_id]);
    $tracking = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($tracking) {
        $current_location = [
            'latitude' => (float)$tracking['latitude'],
            'longitude' => (float)$tracking['longitude'],
            'status' => $tracking['status'] ?: 'Dalam perjalanan',
            'keterangan' => $tracking['keterangan'] ?: '',
            'updated_at' => $tracking['updated_at']
        ];
    } elseif (!empty($order['kurir_latitude']) && !empty($order['kurir_longitude'])) {
        // Jika tidak ada data tracking tapi kolom lat/long ada di tabel kurir
        $current_location = [
            'latitude' => (float)$order['kurir_latitude'],
            'longitude' => (float)$order['kurir_longitude'],
            'status' => 'Kurir aktif',
            'keterangan' => '',
            'updated_at' => date('Y-m-d H:i:s')
        ];
    } else {
        $current_location = null;
    }

    echo json_encode([
        'success' => true,
        'restaurant_location' => $restaurant_location,
        'current_location' => $current_location
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

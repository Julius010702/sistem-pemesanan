<?php
require_once '../../config/koneksi.php';
requireLogin();
requireRole('kurir');

$order_id = $_POST['order_id'] ?? null;
$latitude = $_POST['latitude'] ?? null;
$longitude = $_POST['longitude'] ?? null;
$kurir_id = $_SESSION['user_id'];

if ($order_id && $latitude && $longitude) {
    $stmt = $pdo->prepare("
        INSERT INTO tracking (order_id, kurir_id, latitude, longitude, updated_at)
        VALUES (?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE latitude = VALUES(latitude), longitude = VALUES(longitude), updated_at = NOW()
    ");
    $stmt->execute([$order_id, $kurir_id, $latitude, $longitude]);
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}

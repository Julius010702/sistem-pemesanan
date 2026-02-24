<?php
session_start();
require_once '../config/koneksi.php';

// Pastikan hanya kurir yang login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'kurir') {
    header('Location: ../auth/login.php');
    exit;
}

$kurir_id = $_SESSION['user_id'];
$pemesanan_id = $_GET['id'] ?? null;

if (!$pemesanan_id) {
    header('Location: orders.php');
    exit;
}

// Ambil detail pesanan
$stmt = $pdo->prepare("
    SELECT p.*, u.nama_lengkap AS customer_name, u.alamat AS customer_address,
           u.latitude AS customer_lat, u.longitude AS customer_lng
    FROM pemesanan p
    JOIN users u ON p.customer_id = u.id
    WHERE p.id = ?
");
$stmt->execute([$pemesanan_id]);
$order = $stmt->fetch();

if (!$order) {
    echo "<h3>Pesanan tidak ditemukan!</h3>";
    exit;
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div class="content-wrapper">
    <div class="page-header d-flex justify-content-between align-items-center">
        <h1 class="page-title"><i class="fas fa-map-marked-alt"></i> Peta Pengantaran</h1>
        <a href="order_detail.php?id=<?= $order['id'] ?>" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="card shadow-sm" style="border-radius: 15px;">
        <div class="card-body">
            <h5 class="mb-3"><i class="fas fa-info-circle"></i> Informasi Pesanan</h5>
            <ul class="list-group mb-4">
                <li class="list-group-item"><strong>Nomor Pesanan:</strong> <?= htmlspecialchars($order['nomor_pesanan']) ?></li>
                <li class="list-group-item"><strong>Nama Pemesan:</strong> <?= htmlspecialchars($order['customer_name']) ?></li>
                <li class="list-group-item"><strong>Alamat Pengiriman:</strong> <?= htmlspecialchars($order['customer_address']) ?></li>
            </ul>

            <div id="map" style="height: 550px; border-radius: 15px;"></div>

            <div class="text-center mt-4">
                <button id="btnStartTracking" class="btn btn-success btn-lg">
                    <i class="fas fa-play-circle"></i> Mulai Pengantaran
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Leaflet -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
const orderId = <?= json_encode($pemesanan_id) ?>;
let map, courierMarker, customerMarker;
let isTracking = false;
let watchId = null;

function initMap() {
    // Titik awal - pusatkan di kota Kupang sementara
    map = L.map('map').setView([-10.1718, 123.5974], 13);

    // Tile layer OpenStreetMap
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);

    // Marker pelanggan
    const customerLat = <?= $order['customer_lat'] ?: 'null' ?>;
    const customerLng = <?= $order['customer_lng'] ?: 'null' ?>;

    if (customerLat && customerLng) {
        customerMarker = L.marker([customerLat, customerLng], {
            icon: L.icon({
                iconUrl: 'https://cdn-icons-png.flaticon.com/512/684/684908.png',
                iconSize: [40, 40],
                iconAnchor: [20, 40]
            })
        }).addTo(map)
          .bindPopup("<b>Lokasi Pelanggan</b><br><?= htmlspecialchars($order['customer_name']) ?>");
    }
}

// Mulai tracking lokasi
function startTracking() {
    if (!navigator.geolocation) {
        alert('Browser Anda tidak mendukung GPS.');
        return;
    }

    isTracking = true;
    document.getElementById('btnStartTracking').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim lokasi...';
    document.getElementById('btnStartTracking').disabled = true;

    // Jalankan GPS tracking
    watchId = navigator.geolocation.watchPosition(
        position => {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;

            // Update marker kurir
            if (courierMarker) {
                courierMarker.setLatLng([lat, lng]);
            } else {
                courierMarker = L.marker([lat, lng], {
                    icon: L.icon({
                        iconUrl: 'https://cdn-icons-png.flaticon.com/512/854/854894.png',
                        iconSize: [40, 40],
                        iconAnchor: [20, 40]
                    })
                }).addTo(map)
                  .bindPopup("<b>Lokasi Kurir</b><br>Anda sedang di sini");
            }

            // Kirim lokasi ke server
            sendLocationToServer(lat, lng);
        },
        error => {
            console.error('Gagal mendapatkan lokasi:', error);
        },
        {
            enableHighAccuracy: true,
            maximumAge: 0,
            timeout: 10000
        }
    );
}

// Kirim lokasi ke server
function sendLocationToServer(lat, lng) {
    fetch('ajax/update_location.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `pemesanan_id=${orderId}&latitude=${lat}&longitude=${lng}&status=Sedang Mengantar`
    })
    .then(res => res.json())
    .then(data => {
        if (!data.success) {
            console.error('Gagal update lokasi:', data.message);
        }
    })
    .catch(err => console.error('Error:', err));
}

document.addEventListener('DOMContentLoaded', () => {
    initMap();
    document.getElementById('btnStartTracking').addEventListener('click', startTracking);
});
</script>

<style>
#map {
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}
</style>

<?php require_once 'includes/footer.php'; ?>

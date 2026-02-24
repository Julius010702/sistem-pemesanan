<?php
require_once '../config/koneksi.php';
session_start();

$page_title = 'Lacak Pesanan';

$order_id = $_GET['id'] ?? 0;

// Ambil detail pesanan + info kurir
$stmt = $pdo->prepare("
    SELECT p.*, 
           k.nama_lengkap AS kurir_name,
           k.no_telepon AS kurir_phone,
           k.no_kendaraan
    FROM pemesanan p
    LEFT JOIN kurir k ON p.kurir_id = k.id
    WHERE p.id = ? AND p.customer_id = ?
");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order || $order['status'] !== 'dalam_pengiriman') {
    header('Location: orders.php');
    exit;
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div class="content-wrapper">
    <div class="page-header">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
            <div>
                <h1 class="page-title">Lacak Pesanan Real-Time</h1>
                <div class="page-breadcrumb">
                    <i class="fas fa-home"></i>
                    <a href="orders.php" style="color: inherit; text-decoration: none;">Pesanan</a>
                    <i class="fas fa-chevron-right" style="font-size: 0.7rem; margin: 0 10px;"></i>
                    <span>#<?= $order['nomor_pesanan'] ?></span>
                </div>
            </div>
            <a href="order_detail.php?id=<?= $order['id'] ?>" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left"></i> Kembali ke Detail
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- MAP -->
        <div class="col-lg-8">
            <div class="card" style="border:none;border-radius:15px;box-shadow:0 5px 20px rgba(0,0,0,0.1);overflow:hidden;">
                <div id="map" data-order="<?= $order_id ?>" style="height:600px;width:100%;"></div>
            </div>
        </div>

        <!-- SIDEBAR -->
        <div class="col-lg-4">
            <div class="card mb-4" style="border:none;border-radius:15px;box-shadow:0 5px 20px rgba(0,0,0,0.1);">
                <div class="card-header" style="background:linear-gradient(135deg,var(--primary),#c0392b);color:white;padding:20px;border-radius:15px 15px 0 0;">
                    <h5 style="margin:0;font-weight:700;"><i class="fas fa-motorcycle"></i> Informasi Kurir</h5>
                </div>
                <div class="card-body text-center">
                    <div style="width:100px;height:100px;background:linear-gradient(135deg,var(--primary),#c0392b);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 15px;color:white;font-size:3rem;">
                        <i class="fas fa-user-circle"></i>
                    </div>
                    <h5 style="font-weight:700;"><?= htmlspecialchars($order['kurir_name']) ?></h5>
                    <p style="color:#666;"><i class="fas fa-motorcycle"></i> <?= htmlspecialchars($order['no_kendaraan']) ?></p>
                    <a href="tel:<?= $order['kurir_phone'] ?>" class="btn btn-primary w-100" style="border-radius:10px;">
                        <i class="fas fa-phone"></i> Hubungi Kurir
                    </a>
                </div>
            </div>

            <div class="card mb-4" style="border:none;border-radius:15px;box-shadow:0 5px 20px rgba(0,0,0,0.1);">
                <div class="card-header" style="background:white;border-bottom:2px solid #f0f0f0;padding:20px;">
                    <h5 style="margin:0;font-weight:700;color:var(--dark);">
                        <i class="fas fa-info-circle" style="color:var(--primary);"></i> Status Pengiriman
                    </h5>
                </div>
                <div class="card-body" style="padding:25px;">
                    <div id="trackingStatus" style="text-align:center;padding:30px;">
                        <div class="spinner-border text-primary mb-3" role="status"></div>
                        <p style="color:#666;">Memuat status...</p>
                    </div>
                </div>
            </div>

            <div class="card" style="border:none;border-radius:15px;box-shadow:0 5px 20px rgba(0,0,0,0.1);background:linear-gradient(135deg,#27ae60,#229954);color:white;text-align:center;">
                <div class="card-body" style="padding:25px;">
                    <i class="fas fa-clock" style="font-size:3rem;margin-bottom:15px;"></i>
                    <div style="font-size:0.9rem;opacity:0.9;">Estimasi Tiba</div>
                    <div id="etaTime" style="font-size:2rem;font-weight:700;">
                        <?= $order['estimasi_sampai'] ? date('H:i', strtotime($order['estimasi_sampai'])) : '30-45 menit' ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Leaflet -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<!-- Tracking JS -->
<script src="../assets/js/tracking.js"></script>

<?php require_once 'includes/footer.php'; ?>

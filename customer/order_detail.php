<?php
require_once '../config/koneksi.php';

$page_title = 'Detail Pesanan';

$order_id = $_GET['id'] ?? 0;

// Get order details
$stmt = $pdo->prepare("
    SELECT p.*, 
           u.nama_lengkap as customer_name,
           u.no_telepon as customer_phone,
           k.nama_lengkap as kurir_name,
           k.no_telepon as kurir_phone,
           k.no_kendaraan,
           pb.status as payment_status,
           pb.metode_pembayaran as payment_method,
           pb.bukti_pembayaran
    FROM pemesanan p
    JOIN users u ON p.customer_id = u.id
    LEFT JOIN kurir k ON p.kurir_id = k.id
    LEFT JOIN pembayaran pb ON p.id = pb.pemesanan_id
    WHERE p.id = ? AND p.customer_id = ?
");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: orders.php');
    exit;
}

// Get order items
$stmt = $pdo->prepare("
    SELECT dp.*, m.nama_menu, m.gambar
    FROM detail_pemesanan dp
    JOIN menu m ON dp.menu_id = m.id
    WHERE dp.pemesanan_id = ?
");
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll();

// Get tracking history
$stmt = $pdo->prepare("
    SELECT * FROM tracking_pengiriman
    WHERE pemesanan_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$order_id]);
$tracking_history = $stmt->fetchAll();

$status_info = [
    'pending' => ['color' => '#f39c12', 'icon' => 'clock', 'text' => 'Menunggu Konfirmasi', 'desc' => 'Pesanan Anda sedang menunggu konfirmasi dari resto'],
    'dikonfirmasi' => ['color' => '#3498db', 'icon' => 'check-circle', 'text' => 'Dikonfirmasi', 'desc' => 'Pesanan Anda telah dikonfirmasi'],
    'diproses' => ['color' => '#3498db', 'icon' => 'utensils', 'text' => 'Sedang Diproses', 'desc' => 'Pesanan Anda sedang dimasak'],
    'siap_pickup' => ['color' => '#9b59b6', 'icon' => 'box', 'text' => 'Siap Diambil', 'desc' => 'Pesanan siap diambil di resto'],
    'dalam_pengiriman' => ['color' => '#9b59b6', 'icon' => 'shipping-fast', 'text' => 'Dalam Pengiriman', 'desc' => 'Pesanan sedang diantar ke lokasi Anda'],
    'selesai' => ['color' => '#27ae60', 'icon' => 'check-double', 'text' => 'Selesai', 'desc' => 'Pesanan telah selesai'],
    'dibatalkan' => ['color' => '#e74c3c', 'icon' => 'times-circle', 'text' => 'Dibatalkan', 'desc' => 'Pesanan dibatalkan']
];

$current_status = $status_info[$order['status']] ?? $status_info['pending'];

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div class="content-wrapper">
    <!-- Page Header -->
    <div class="page-header">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
            <div>
                <h1 class="page-title">Detail Pesanan</h1>
                <div class="page-breadcrumb">
                    <i class="fas fa-home"></i>
                    <a href="orders.php" style="color: inherit; text-decoration: none;">Pesanan</a>
                    <i class="fas fa-chevron-right" style="font-size: 0.7rem; margin: 0 10px;"></i>
                    <span>#<?= $order['nomor_pesanan'] ?></span>
                </div>
            </div>
            <?php if ($order['status'] === 'dalam_pengiriman'): ?>
                <a href="tracking_map.php?id=<?= $order['id'] ?>" class="btn btn-primary" style="padding: 12px 25px; border-radius: 10px;">
                    <i class="fas fa-map-marked-alt"></i> Lacak Real-Time
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Order Status Banner -->
    <div class="card mb-4" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); overflow: hidden; background: linear-gradient(135deg, <?= $current_status['color'] ?>, <?= $current_status['color'] ?>dd);">
        <div class="card-body" style="padding: 40px; color: white; position: relative;">
            <div style="position: absolute; right: 30px; top: 30px; font-size: 100px; opacity: 0.1;">
                <i class="fas fa-<?= $current_status['icon'] ?>"></i>
            </div>
            <div style="position: relative; z-index: 1;">
                <div style="font-size: 1rem; opacity: 0.9; margin-bottom: 10px;">#<?= $order['nomor_pesanan'] ?></div>
                <h2 style="font-size: 2.5rem; font-weight: 700; margin-bottom: 10px;">
                    <?= $current_status['text'] ?>
                </h2>
                <p style="font-size: 1.1rem; opacity: 0.9; margin-bottom: 20px;">
                    <?= $current_status['desc'] ?>
                </p>
                <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                    <div>
                        <i class="far fa-calendar"></i> <?= formatDate($order['created_at']) ?>
                    </div>
                    <div>
                        <i class="fas fa-<?= $order['metode_pengambilan'] === 'delivery' ? 'motorcycle' : 'store' ?>"></i>
                        <?= $order['metode_pengambilan'] === 'delivery' ? 'Delivery' : 'Pickup' ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Left Column -->
        <div class="col-lg-8">
            <!-- Order Items -->
            <div class="card mb-4" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
                <div class="card-header" style="background: white; border-bottom: 2px solid #f0f0f0; padding: 25px;">
                    <h5 style="margin: 0; font-weight: 700; color: var(--dark);">
                        <i class="fas fa-shopping-bag" style="color: var(--primary);"></i> Item Pesanan
                    </h5>
                </div>
                <div class="card-body" style="padding: 0;">
                    <?php foreach ($order_items as $item): ?>
                        <div style="padding: 25px; border-bottom: 1px solid #f0f0f0; display: flex; gap: 20px; align-items: center;">
                            <img src="<?= $item['gambar'] ?? 'https://via.placeholder.com/80' ?>" 
                                 alt="<?= htmlspecialchars($item['nama_menu']) ?>"
                                 style="width: 80px; height: 80px; border-radius: 12px; object-fit: cover;">
                            <div style="flex: 1;">
                                <h6 style="font-weight: 700; color: var(--dark); margin-bottom: 5px;">
                                    <?= htmlspecialchars($item['nama_menu']) ?>
                                </h6>
                                <div style="color: #666; margin-bottom: 5px;">
                                    <?= $item['quantity'] ?> x <?= formatRupiah($item['harga']) ?>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 1.3rem; font-weight: 700; color: var(--primary);">
                                    <?= formatRupiah($item['subtotal']) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Delivery Info -->
            <?php if ($order['metode_pengambilan'] === 'delivery'): ?>
                <div class="card mb-4" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
                    <div class="card-header" style="background: white; border-bottom: 2px solid #f0f0f0; padding: 25px;">
                        <h5 style="margin: 0; font-weight: 700; color: var(--dark);">
                            <i class="fas fa-map-marker-alt" style="color: var(--primary);"></i> Informasi Pengiriman
                        </h5>
                    </div>
                    <div class="card-body" style="padding: 25px;">
                        <div style="display: flex; gap: 20px; margin-bottom: 20px;">
                            <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--primary), #c0392b); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.8rem;">
                                <i class="fas fa-map-pin"></i>
                            </div>
                            <div style="flex: 1;">
                                <div style="font-weight: 600; color: #666; margin-bottom: 5px;">Alamat Pengiriman</div>
                                <div style="color: var(--dark); line-height: 1.6;">
                                    <?= nl2br(htmlspecialchars($order['alamat_pengiriman'])) ?>
                                </div>
                            </div>
                        </div>

                        <?php if ($order['kurir_id']): ?>
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 12px; display: flex; gap: 20px; align-items: center;">
                                <div style="width: 60px; height: 60px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; color: var(--primary);">
                                    <i class="fas fa-user-circle"></i>
                                </div>
                                <div style="flex: 1;">
                                    <div style="font-size: 0.85rem; color: #666; margin-bottom: 3px;">Kurir</div>
                                    <div style="font-weight: 700; font-size: 1.1rem; color: var(--dark); margin-bottom: 5px;">
                                        <?= htmlspecialchars($order['kurir_name']) ?>
                                    </div>
                                    <div style="color: #666;">
                                        <i class="fas fa-phone"></i> <?= htmlspecialchars($order['kurir_phone']) ?>
                                    </div>
                                    <div style="color: #666;">
                                        <i class="fas fa-motorcycle"></i> <?= htmlspecialchars($order['no_kendaraan']) ?>
                                    </div>
                                </div>
                                <a href="tel:<?= $order['kurir_phone'] ?>" class="btn btn-primary" style="border-radius: 10px; padding: 12px 20px;">
                                    <i class="fas fa-phone"></i> Hubungi
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Tracking History -->
            <?php if (!empty($tracking_history)): ?>
                <div class="card" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
                    <div class="card-header" style="background: white; border-bottom: 2px solid #f0f0f0; padding: 25px;">
                        <h5 style="margin: 0; font-weight: 700; color: var(--dark);">
                            <i class="fas fa-route" style="color: var(--primary);"></i> Riwayat Tracking
                        </h5>
                    </div>
                    <div class="card-body" style="padding: 25px;">
                        <div style="position: relative;">
                            <?php foreach ($tracking_history as $index => $track): ?>
                                <div style="display: flex; gap: 20px; margin-bottom: <?= $index < count($tracking_history) - 1 ? '30px' : '0' ?>;">
                                    <div style="position: relative;">
                                        <div style="width: 40px; height: 40px; background: <?= $index === 0 ? 'var(--primary)' : '#e0e0e0' ?>; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; z-index: 1; position: relative;">
                                            <i class="fas fa-map-marker-alt"></i>
                                        </div>
                                        <?php if ($index < count($tracking_history) - 1): ?>
                                            <div style="position: absolute; top: 40px; left: 50%; transform: translateX(-50%); width: 2px; height: calc(100% + 30px); background: #e0e0e0;"></div>
                                        <?php endif; ?>
                                    </div>
                                    <div style="flex: 1; padding-top: 5px;">
                                        <div style="font-weight: 700; color: var(--dark); margin-bottom: 5px;">
                                            <?= htmlspecialchars($track['status']) ?>
                                        </div>
                                        <?php if ($track['keterangan']): ?>
                                            <div style="color: #666; margin-bottom: 5px;">
                                                <?= htmlspecialchars($track['keterangan']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <div style="color: #999; font-size: 0.85rem;">
                                            <i class="far fa-clock"></i> <?= date('d M Y, H:i', strtotime($track['created_at'])) ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right Column: Payment Summary -->
        <div class="col-lg-4">
            <!-- Payment Summary -->
            <div class="card mb-4" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); position: sticky; top: 100px;">
                <div class="card-header" style="background: linear-gradient(135deg, var(--primary), #c0392b); color: white; padding: 25px; border-radius: 15px 15px 0 0;">
                    <h5 style="margin: 0; font-weight: 700;">
                        <i class="fas fa-file-invoice-dollar"></i> Rincian Pembayaran
                    </h5>
                </div>
                <div class="card-body" style="padding: 25px;">
                    <!-- Payment Status -->
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 10px; margin-bottom: 20px; text-align: center;">
                        <?php
                        $payment_status_info = [
                            'pending' => ['color' => '#f39c12', 'icon' => 'clock', 'text' => 'Menunggu Pembayaran'],
                            'dikonfirmasi' => ['color' => '#27ae60', 'icon' => 'check-circle', 'text' => 'Pembayaran Diterima'],
                            'ditolak' => ['color' => '#e74c3c', 'icon' => 'times-circle', 'text' => 'Pembayaran Ditolak']
                        ];
                        $payment_info = $payment_status_info[$order['payment_status']] ?? ['color' => '#999', 'icon' => 'info-circle', 'text' => 'Belum dibayar'];
                        ?>
                        <i class="fas fa-<?= $payment_info['icon'] ?>" style="font-size: 2.5rem; color: <?= $payment_info['color'] ?>; margin-bottom: 10px;"></i>
                        <div style="font-weight: 700; color: <?= $payment_info['color'] ?>; font-size: 1.1rem;">
                            <?= $payment_info['text'] ?>
                        </div>
                    </div>

                    <!-- Price Breakdown -->
                    <div style="margin-bottom: 20px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                            <span style="color: #666;">Subtotal</span>
                            <span style="font-weight: 600;"><?= formatRupiah($order['total_harga'] - $order['biaya_pengiriman']) ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0;">
                            <span style="color: #666;">Biaya Pengiriman</span>
                            <span style="font-weight: 600; color: var(--primary);"><?= formatRupiah($order['biaya_pengiriman']) ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
                            <span style="font-size: 1.2rem; font-weight: 700; color: var(--dark);">Total</span>
                            <span style="font-size: 1.5rem; font-weight: 700; color: var(--primary);">
                                <?= formatRupiah($order['total_harga']) ?>
                            </span>
                        </div>
                    </div>

                    <!-- Payment Method -->
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
                        <div style="font-size: 0.85rem; color: #666; margin-bottom: 5px;">Metode Pembayaran</div>
                        <div style="font-weight: 700; color: var(--dark); text-transform: uppercase;">
                            <i class="fas fa-credit-card"></i> <?= $order['payment_method'] ?>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <?php if ($order['payment_status'] === 'pending'): ?>
                        <a href="upload_payment.php?id=<?= $order['id'] ?>" class="btn btn-primary w-100 mb-2" style="padding: 15px; border-radius: 10px; font-weight: 700;">
                            <i class="fas fa-upload"></i> Upload Bukti Pembayaran
                        </a>
                    <?php endif; ?>

                    <?php if ($order['status'] === 'selesai'): ?>
                        <a href="rating.php?id=<?= $order['id'] ?>" class="btn btn-warning w-100" style="padding: 15px; border-radius: 10px; font-weight: 700; color: white;">
                            <i class="fas fa-star"></i> Beri Rating
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
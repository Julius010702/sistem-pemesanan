<?php
require_once '../config/koneksi.php';

$page_title = 'Pesanan Saya';

// Get filter
$status_filter = $_GET['status'] ?? '';

// Build query (FIXED — pakai subquery agar lolos ONLY_FULL_GROUP_BY)
$query = "SELECT p.*, 
          COUNT(dp.id) AS items_count,
          (SELECT pb.status FROM pembayaran pb WHERE pb.pemesanan_id = p.id LIMIT 1) AS payment_status
          FROM pemesanan p
          LEFT JOIN detail_pemesanan dp ON p.id = dp.pemesanan_id
          WHERE p.customer_id = ?";

$params = [$_SESSION['user_id']];

if ($status_filter) {
    $query .= " AND p.status = ?";
    $params[] = $status_filter;
}

$query .= " GROUP BY p.id ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Get status counts
$stmt = $pdo->prepare("
    SELECT status, COUNT(*) as count 
    FROM pemesanan 
    WHERE customer_id = ? 
    GROUP BY status
");
$stmt->execute([$_SESSION['user_id']]);
$status_counts = [];
foreach ($stmt->fetchAll() as $row) {
    $status_counts[$row['status']] = $row['count'];
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div class="content-wrapper">
    <!-- Page Header -->
    <div class="page-header">
        <h1 class="page-title">Pesanan Saya</h1>
        <div class="page-breadcrumb">
            <i class="fas fa-home"></i>
            <span>Pesanan</span>
        </div>
    </div>

    <!-- Status Filter Tabs -->
    <div class="card mb-4" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); overflow: hidden;">
        <div class="card-body" style="padding: 0;">
            <div style="display: flex; flex-wrap: wrap; gap: 0;">
                <a href="orders.php" class="status-tab <?= $status_filter === '' ? 'active' : '' ?>" style="flex: 1; min-width: 150px; padding: 20px; text-align: center; text-decoration: none; border-bottom: 3px solid transparent; transition: all 0.3s ease;">
                    <div style="font-size: 1.5rem; font-weight: 700; color: var(--dark); margin-bottom: 5px;">
                        <?= array_sum($status_counts) ?>
                    </div>
                    <div style="color: #666; font-size: 0.9rem;">Semua</div>
                </a>
                <a href="?status=pending" class="status-tab <?= $status_filter === 'pending' ? 'active' : '' ?>" style="flex: 1; min-width: 150px; padding: 20px; text-align: center; text-decoration: none; border-bottom: 3px solid transparent; transition: all 0.3s ease;">
                    <div style="font-size: 1.5rem; font-weight: 700; color: #f39c12; margin-bottom: 5px;">
                        <?= $status_counts['pending'] ?? 0 ?>
                    </div>
                    <div style="color: #666; font-size: 0.9rem;">Pending</div>
                </a>
                <a href="?status=diproses" class="status-tab <?= $status_filter === 'diproses' ? 'active' : '' ?>" style="flex: 1; min-width: 150px; padding: 20px; text-align: center; text-decoration: none; border-bottom: 3px solid transparent; transition: all 0.3s ease;">
                    <div style="font-size: 1.5rem; font-weight: 700; color: #3498db; margin-bottom: 5px;">
                        <?= $status_counts['diproses'] ?? 0 ?>
                    </div>
                    <div style="color: #666; font-size: 0.9rem;">Diproses</div>
                </a>
                <a href="?status=dalam_pengiriman" class="status-tab <?= $status_filter === 'dalam_pengiriman' ? 'active' : '' ?>" style="flex: 1; min-width: 150px; padding: 20px; text-align: center; text-decoration: none; border-bottom: 3px solid transparent; transition: all 0.3s ease;">
                    <div style="font-size: 1.5rem; font-weight: 700; color: #9b59b6; margin-bottom: 5px;">
                        <?= $status_counts['dalam_pengiriman'] ?? 0 ?>
                    </div>
                    <div style="color: #666; font-size: 0.9rem;">Dikirim</div>
                </a>
                <a href="?status=selesai" class="status-tab <?= $status_filter === 'selesai' ? 'active' : '' ?>" style="flex: 1; min-width: 150px; padding: 20px; text-align: center; text-decoration: none; border-bottom: 3px solid transparent; transition: all 0.3s ease;">
                    <div style="font-size: 1.5rem; font-weight: 700; color: #27ae60; margin-bottom: 5px;">
                        <?= $status_counts['selesai'] ?? 0 ?>
                    </div>
                    <div style="color: #666; font-size: 0.9rem;">Selesai</div>
                </a>
            </div>
        </div>
    </div>

    <!-- Orders List -->
    <?php if (empty($orders)): ?>
        <div class="card" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
            <div class="card-body text-center" style="padding: 80px 40px;">
                <div style="font-size: 6rem; color: #e0e0e0; margin-bottom: 30px;">
                    <i class="fas fa-box-open"></i>
                </div>
                <h3 style="color: var(--dark); margin-bottom: 15px;">Belum Ada Pesanan</h3>
                <p style="color: #999; margin-bottom: 30px; font-size: 1.1rem;">
                    <?= $status_filter ? 'Tidak ada pesanan dengan status ini' : 'Yuk, mulai pesan menu favorit Anda!' ?>
                </p>
                <a href="menu.php" class="btn btn-primary" style="padding: 15px 40px; border-radius: 25px; font-size: 1.1rem;">
                    <i class="fas fa-utensils"></i> Lihat Menu
                </a>
            </div>
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <?php foreach ($orders as $order): 
                $status_info = [
                    'pending' => ['color' => '#f39c12', 'icon' => 'clock', 'text' => 'Menunggu Konfirmasi'],
                    'dikonfirmasi' => ['color' => '#3498db', 'icon' => 'check-circle', 'text' => 'Dikonfirmasi'],
                    'diproses' => ['color' => '#3498db', 'icon' => 'utensils', 'text' => 'Sedang Diproses'],
                    'siap_pickup' => ['color' => '#9b59b6', 'icon' => 'box', 'text' => 'Siap Diambil'],
                    'dalam_pengiriman' => ['color' => '#9b59b6', 'icon' => 'shipping-fast', 'text' => 'Dalam Pengiriman'],
                    'selesai' => ['color' => '#27ae60', 'icon' => 'check-double', 'text' => 'Selesai'],
                    'dibatalkan' => ['color' => '#e74c3c', 'icon' => 'times-circle', 'text' => 'Dibatalkan']
                ];
                $status = $status_info[$order['status']] ?? $status_info['pending'];
            ?>
                <div class="card order-card" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); overflow: hidden; transition: all 0.3s ease; cursor: pointer;" onclick="window.location.href='order_detail.php?id=<?= $order['id'] ?>'">
                    <!-- Order Header -->
                    <div style="background: linear-gradient(135deg, #f8f9fa, #e9ecef); padding: 20px; border-bottom: 2px solid #e0e0e0;">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                            <div>
                                <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px;">
                                    <div style="font-weight: 700; font-size: 1.2rem; color: var(--dark);">
                                        #<?= $order['nomor_pesanan'] ?>
                                    </div>
                                    <span style="background: <?= $status['color'] ?>; color: white; padding: 6px 16px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; gap: 5px;">
                                        <i class="fas fa-<?= $status['icon'] ?>"></i>
                                        <?= $status['text'] ?>
                                    </span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 20px; color: #666; font-size: 0.9rem;">
                                    <span><i class="far fa-calendar"></i> <?= formatDate($order['created_at']) ?></span>
                                    <span><i class="fas fa-box"></i> <?= $order['items_count'] ?> item</span>
                                    <span>
                                        <i class="fas fa-<?= $order['metode_pengambilan'] === 'delivery' ? 'motorcycle' : 'store' ?>"></i>
                                        <?= $order['metode_pengambilan'] === 'delivery' ? 'Delivery' : 'Pickup' ?>
                                    </span>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 0.85rem; color: #666; margin-bottom: 5px;">Total Pembayaran</div>
                                <div style="font-size: 1.8rem; font-weight: 700; color: var(--primary);">
                                    <?= formatRupiah($order['total_harga']) ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Order Body -->
                    <div style="padding: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                            <div style="display: flex; align-items: center; gap: 15px;">
                                <div style="width: 50px; height: 50px; background: linear-gradient(135deg, var(--primary), #c0392b); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white;">
                                    <i class="fas fa-receipt" style="font-size: 1.5rem;"></i>
                                </div>
                                <div>
                                    <div style="font-size: 0.85rem; color: #666; margin-bottom: 3px;">Status Pembayaran</div>
                                    <div style="font-weight: 600; color: var(--dark);">
                                        <?php
                                        $payment_labels = [
                                            'pending' => ['text' => 'Menunggu Pembayaran', 'color' => '#f39c12'],
                                            'dikonfirmasi' => ['text' => 'Pembayaran Diterima', 'color' => '#27ae60'],
                                            'ditolak' => ['text' => 'Pembayaran Ditolak', 'color' => '#e74c3c']
                                        ];
                                        $payment_status = $payment_labels[$order['payment_status']] ?? ['text' => 'Belum dibayar', 'color' => '#999'];
                                        ?>
                                        <span style="color: <?= $payment_status['color'] ?>;">
                                            <?= $payment_status['text'] ?>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div style="display: flex; gap: 10px;">
                                <?php if ($order['status'] === 'dalam_pengiriman'): ?>
                                    <a href="tracking_map.php?id=<?= $order['id'] ?>" class="btn btn-outline-primary" style="border-radius: 8px; padding: 10px 20px;" onclick="event.stopPropagation();">
                                        <i class="fas fa-map-marked-alt"></i> Lacak Pesanan
                                    </a>
                                <?php endif; ?>
                                
                                <?php if ($order['status'] === 'selesai' && !$order['rated']): ?>
                                    <a href="rating.php?id=<?= $order['id'] ?>" class="btn btn-outline-warning" style="border-radius: 8px; padding: 10px 20px;" onclick="event.stopPropagation();">
                                        <i class="fas fa-star"></i> Beri Rating
                                    </a>
                                <?php endif; ?>
                                
                                <a href="order_detail.php?id=<?= $order['id'] ?>" class="btn btn-primary" style="border-radius: 8px; padding: 10px 20px;" onclick="event.stopPropagation();">
                                    <i class="fas fa-eye"></i> Detail
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.status-tab:hover {
    background: #f8f9fa;
}

.status-tab.active {
    border-bottom-color: var(--primary) !important;
    background: rgba(231, 76, 60, 0.05);
}

.order-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 30px rgba(0,0,0,0.12) !important;
}
</style>

<?php require_once 'includes/footer.php'; ?>

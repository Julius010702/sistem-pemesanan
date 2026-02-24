<?php
$page_title = "Dashboard Admin";
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

// Ambil data statistik dashboard
$stats = [
    'total_orders_today' => fetchOne("SELECT COUNT(*) as count FROM pemesanan WHERE DATE(created_at) = CURDATE()")['count'],
    'total_revenue_today' => fetchOne("SELECT COALESCE(SUM(total_harga), 0) as total FROM pemesanan WHERE DATE(created_at) = CURDATE() AND status = 'selesai'")['total'],
    'pending_orders' => fetchOne("SELECT COUNT(*) as count FROM pemesanan WHERE status IN ('pending', 'dikonfirmasi')")['count'],
    'active_deliveries' => fetchOne("SELECT COUNT(*) as count FROM pemesanan WHERE status = 'dalam_pengiriman'")['count'],
    'total_customers' => fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'customer'")['count'],
    'total_menu' => fetchOne("SELECT COUNT(*) as count FROM menu WHERE status = 'tersedia'")['count'],
    'active_couriers' => fetchOne("SELECT COUNT(*) as count FROM kurir WHERE status_aktif = 'aktif'")['count'],
    'pending_payments' => fetchOne("SELECT COUNT(*) as count FROM pembayaran WHERE status = 'pending'")['count']
];

// Pesanan terbaru
$recentOrders = fetchAll("
    SELECT p.*, u.nama_lengkap as customer_name,
           (SELECT COUNT(*) FROM detail_pemesanan WHERE pemesanan_id = p.id) as item_count,
           pb.status as payment_status
    FROM pemesanan p
    JOIN users u ON p.customer_id = u.id
    LEFT JOIN pembayaran pb ON p.id = pb.pemesanan_id
    ORDER BY p.created_at DESC
    LIMIT 10
");

// Menu terlaris 30 hari terakhir
$topMenu = fetchAll("
    SELECT m.nama_menu, SUM(d.quantity) as total_sold, SUM(d.subtotal) as total_revenue
    FROM detail_pemesanan d
    JOIN menu m ON d.menu_id = m.id
    JOIN pemesanan p ON d.pemesanan_id = p.id
    WHERE p.status = 'selesai' AND p.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY m.id
    ORDER BY total_sold DESC
    LIMIT 5
");

// Performa kurir
$courierPerformance = fetchAll("
    SELECT k.nama_lengkap, k.rating, k.total_pengiriman,
           COUNT(p.id) as active_deliveries
    FROM kurir k
    LEFT JOIN pemesanan p ON k.id = p.kurir_id AND p.status = 'dalam_pengiriman'
    WHERE k.status_aktif = 'aktif'
    GROUP BY k.id
    ORDER BY k.rating DESC
    LIMIT 5
");
?>
<!-- CSS tambahan agar responsif dan tidak bisa discroll horizontal -->
<style>
    html, body {
        max-width: 100%;
        overflow-x: hidden;
    }

    .main-content {
        margin-left: var(--sidebar-width);
        padding: 20px;
        overflow-x: hidden;
        width: calc(100% - var(--sidebar-width));
    }

    .content-area {
        overflow-x: hidden;
    }

    .table-responsive {
        border-radius: 10px;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    @media (max-width: 992px) {
        .main-content {
            margin-left: 0;
            width: 100%;
            padding: 15px;
        }

        .topbar {
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }

        .stats-grid {
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        }

        .section {
            padding: 15px;
        }

        table {
            font-size: 0.85rem;
        }
    }

    @media (max-width: 576px) {
        .topbar h5 {
            font-size: 1rem;
        }

        .user-avatar {
            width: 35px;
            height: 35px;
        }

        .welcome-card h2 {
            font-size: 1.3rem;
        }
    }
</style>
<!-- Main Content -->
<div class="main-content" style="margin-left: var(--sidebar-width); min-height: 100vh;">
    <!-- Topbar -->
    <div class="topbar">
        <h5><i class="fas fa-chart-line"></i> Dashboard Overview</h5>
        <div class="topbar-right">
            <div class="user-menu">
                <div class="user-avatar">
                    <?= strtoupper(substr($user['nama_lengkap'], 0, 1)) ?>
                </div>
                <span><?= htmlspecialchars($user['nama_lengkap']) ?></span>
            </div>
        </div>
    </div>

    <!-- Content Area -->
    <div class="content-area">
        <!-- Welcome Card -->
        <div class="welcome-card">
            <h2>Selamat Datang, <?= htmlspecialchars($user['nama_lengkap']) ?>! 👋</h2>
            <p>Berikut adalah ringkasan aktivitas hari ini di <?= APP_NAME ?></p>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-info">
                    <h6>Pesanan Hari Ini</h6>
                    <h3><?= $stats['total_orders_today'] ?></h3>
                </div>
                <div class="stat-icon icon-blue">
                    <i class="fas fa-shopping-bag"></i>
                </div>
            </div>

            <div class="stat-card green">
                <div class="stat-info">
                    <h6>Pendapatan Hari Ini</h6>
                    <h3><?= formatRupiah($stats['total_revenue_today']) ?></h3>
                </div>
                <div class="stat-icon icon-green">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
            </div>

            <div class="stat-card orange">
                <div class="stat-info">
                    <h6>Pesanan Pending</h6>
                    <h3><?= $stats['pending_orders'] ?></h3>
                </div>
                <div class="stat-icon icon-orange">
                    <i class="fas fa-clock"></i>
                </div>
            </div>

            <div class="stat-card red">
                <div class="stat-info">
                    <h6>Dalam Pengiriman</h6>
                    <h3><?= $stats['active_deliveries'] ?></h3>
                </div>
                <div class="stat-icon icon-red">
                    <i class="fas fa-truck"></i>
                </div>
            </div>

            <div class="stat-card purple">
                <div class="stat-info">
                    <h6>Total Customer</h6>
                    <h3><?= $stats['total_customers'] ?></h3>
                </div>
                <div class="stat-icon icon-purple">
                    <i class="fas fa-users"></i>
                </div>
            </div>

            <div class="stat-card blue">
                <div class="stat-info">
                    <h6>Menu Tersedia</h6>
                    <h3><?= $stats['total_menu'] ?></h3>
                </div>
                <div class="stat-icon icon-blue">
                    <i class="fas fa-utensils"></i>
                </div>
            </div>

            <div class="stat-card green">
                <div class="stat-info">
                    <h6>Kurir Aktif</h6>
                    <h3><?= $stats['active_couriers'] ?></h3>
                </div>
                <div class="stat-icon icon-green">
                    <i class="fas fa-motorcycle"></i>
                </div>
            </div>

            <div class="stat-card orange">
                <div class="stat-info">
                    <h6>Pembayaran Pending</h6>
                    <h3><?= $stats['pending_payments'] ?></h3>
                </div>
                <div class="stat-icon icon-orange">
                    <i class="fas fa-credit-card"></i>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Recent Orders -->
            <div class="col-lg-8">
                <div class="section">
                    <div class="section-header">
                        <h5><i class="fas fa-receipt"></i> Pesanan Terbaru</h5>
                        <a href="orders.php">Lihat Semua <i class="fas fa-arrow-right"></i></a>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>No. Pesanan</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $order): ?>
                                <tr>
                                    <td><strong><?= $order['nomor_pesanan'] ?></strong></td>
                                    <td><?= htmlspecialchars($order['customer_name']) ?></td>
                                    <td><strong><?= formatRupiah($order['total_harga']) ?></strong></td>
                                    <td>
                                        <span class="badge bg-<?= 
                                            $order['status'] == 'selesai' ? 'success' : 
                                            ($order['status'] == 'dibatalkan' ? 'danger' : 'warning') 
                                        ?>">
                                            <?= ucwords(str_replace('_', ' ', $order['status'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="order_detail.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-primary btn-action">
                                            <i class="fas fa-eye"></i> Detail
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Top Menu & Courier Performance -->
            <div class="col-lg-4">
                <!-- Top Selling Menu -->
                <div class="section">
                    <div class="section-header">
                        <h5><i class="fas fa-fire"></i> Menu Terlaris</h5>
                    </div>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($topMenu as $index => $item): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold"><?= $index + 1 ?>. <?= htmlspecialchars($item['nama_menu']) ?></div>
                                <small class="text-muted"><?= $item['total_sold'] ?> terjual</small>
                            </div>
                            <span class="badge bg-success"><?= formatRupiah($item['total_revenue']) ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Courier Performance -->
                <div class="section mt-3">
                    <div class="section-header">
                        <h5><i class="fas fa-star"></i> Performa Kurir</h5>
                    </div>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($courierPerformance as $courier): ?>
                        <li class="list-group-item">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong><?= htmlspecialchars($courier['nama_lengkap']) ?></strong>
                                <span class="badge bg-warning">
                                    <i class="fas fa-star"></i> <?= number_format($courier['rating'], 1) ?>
                                </span>
                            </div>
                            <div class="d-flex justify-content-between text-muted small">
                                <span><?= $courier['total_pengiriman'] ?> pengiriman</span>
                                <span><?= $courier['active_deliveries'] ?> aktif</span>
                            </div>
                            <div class="progress mt-2">
                                <div class="progress-bar bg-success" style="width: <?= min(100, $courier['rating'] * 20) ?>%"></div>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

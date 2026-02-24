<?php
$page_title = "Dashboard Kurir";
require_once 'includes/header.php';
require_once 'includes/sidebar.php';



// Statistik kurir
$kurir_id = $user['id'];
$stats = [
    'today_orders' => fetchOne("SELECT COUNT(*) as count FROM pemesanan WHERE kurir_id = ? AND DATE(created_at) = CURDATE()", [$kurir_id])['count'],
    'active_deliveries' => fetchOne("SELECT COUNT(*) as count FROM pemesanan WHERE kurir_id = ? AND status = 'dalam_pengiriman'", [$kurir_id])['count'],
    'completed_today' => fetchOne("SELECT COUNT(*) as count FROM pemesanan WHERE kurir_id = ? AND status = 'selesai' AND DATE(updated_at) = CURDATE()", [$kurir_id])['count'],
    'total_earnings' => fetchOne("SELECT COALESCE(SUM(total_harga),0) as total FROM pemesanan WHERE kurir_id = ? AND status = 'selesai'", [$kurir_id])['total']
];

// Ambil pesanan aktif
$activeOrders = fetchAll("
    SELECT p.*, u.nama_lengkap AS customer_name, u.alamat
    FROM pemesanan p
    JOIN users u ON p.customer_id = u.id
    WHERE p.kurir_id = ? AND p.status IN ('dalam_pengiriman','dikonfirmasi')
    ORDER BY p.created_at DESC
", [$kurir_id]);
?>

<div class="main-content">
    <div class="topbar">
        <h5><i class="fa fa-motorcycle"></i> Dashboard Kurir</h5>
        <div class="user-menu">
            <div class="user-avatar"><?= strtoupper(substr($user['nama_lengkap'], 0, 1)) ?></div>
            <span><?= htmlspecialchars($user['nama_lengkap']) ?></span>
        </div>
    </div>

    <div class="content-area">
        <div class="row g-3">
            <div class="col-md-3">
                <div class="card shadow-sm border-0">
                    <div class="card-body text-center">
                        <h6>Pesanan Hari Ini</h6>
                        <h3 class="fw-bold text-primary"><?= $stats['today_orders'] ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm border-0">
                    <div class="card-body text-center">
                        <h6>Dalam Pengiriman</h6>
                        <h3 class="fw-bold text-warning"><?= $stats['active_deliveries'] ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm border-0">
                    <div class="card-body text-center">
                        <h6>Selesai Hari Ini</h6>
                        <h3 class="fw-bold text-success"><?= $stats['completed_today'] ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm border-0">
                    <div class="card-body text-center">
                        <h6>Total Pendapatan</h6>
                        <h4 class="fw-bold text-dark"><?= formatRupiah($stats['total_earnings']) ?></h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-bold">
                    <i class="fa fa-truck"></i> Pengiriman Aktif
                </div>
                <div class="card-body">
                    <?php if ($activeOrders): ?>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle">
                                <thead>
                                    <tr>
                                        <th>No. Pesanan</th>
                                        <th>Customer</th>
                                        <th>Alamat Tujuan</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($activeOrders as $order): ?>
                                    <tr>
                                        <td>#<?= $order['id'] ?></td>
                                        <td><?= htmlspecialchars($order['customer_name']) ?></td>
                                        <td><?= htmlspecialchars($order['alamat']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= 
                                                $order['status'] == 'selesai' ? 'success' : 
                                                ($order['status'] == 'dalam_pengiriman' ? 'warning' : 'secondary') 
                                            ?>">
                                                <?= ucwords(str_replace('_',' ',$order['status'])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="order_detail.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-primary">
                                                <i class="fa fa-eye"></i> Detail
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted text-center m-0">Belum ada pengiriman aktif saat ini.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

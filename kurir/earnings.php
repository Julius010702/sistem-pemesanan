<?php
$page_title = "Pendapatan Kurir";
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$kurir_id = $_SESSION['user_id'];

// Total pendapatan bulan ini
$totalEarnings = fetchOne("
    SELECT COALESCE(SUM(total_harga), 0) AS total
    FROM pemesanan
    WHERE kurir_id = ? AND status = 'selesai' AND MONTH(created_at) = MONTH(CURDATE())
", [$kurir_id]);

// Riwayat pengantaran
$deliveries = fetchAll("
    SELECT p.id, p.nomor_pesanan, p.total_harga, p.status, p.created_at,
           u.nama_lengkap AS customer_name
    FROM pemesanan p
    JOIN users u ON p.customer_id = u.id
    WHERE p.kurir_id = ?
    ORDER BY p.created_at DESC
", [$kurir_id]);
?>

<div class="main-content">
    <div class="topbar">
        <h5><i class="fa fa-wallet"></i> Riwayat Pendapatan</h5>
    </div>

    <div class="content-area">
        <div class="card bg-success text-white mb-4 shadow">
            <div class="card-body text-center py-4">
                <h4>Total Pendapatan Bulan Ini</h4>
                <h2 class="fw-bold"><?= formatRupiah($totalEarnings['total']); ?></h2>
                <p><i class="fa fa-calendar"></i> <?= date('F Y'); ?></p>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fa fa-truck"></i> Riwayat Pengantaran</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>No. Pesanan</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($deliveries)): ?>
                                <tr><td colspan="5" class="text-center py-4">Belum ada data pengantaran.</td></tr>
                            <?php else: ?>
                                <?php foreach ($deliveries as $d): ?>
                                    <tr>
                                        <td><strong>#<?= htmlspecialchars($d['nomor_pesanan']); ?></strong></td>
                                        <td><?= htmlspecialchars($d['customer_name']); ?></td>
                                        <td><?= formatRupiah($d['total_harga']); ?></td>
                                        <td>
                                            <span class="badge bg-<?= $d['status'] == 'selesai' ? 'success' : 'secondary' ?>">
                                                <?= ucfirst($d['status']); ?>
                                            </span>
                                        </td>
                                        <td><?= date('d M Y H:i', strtotime($d['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

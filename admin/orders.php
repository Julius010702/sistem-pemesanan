<?php
$page_title = "Kelola Pesanan";
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

// Ambil semua pesanan
$stmt = $pdo->query("
    SELECT p.*, u.nama_lengkap AS customer_name,
           (SELECT COUNT(*) FROM detail_pemesanan WHERE pemesanan_id = p.id) AS item_count,
           pb.status AS payment_status
    FROM pemesanan p
    LEFT JOIN users u ON p.customer_id = u.id
    LEFT JOIN pembayaran pb ON pb.pemesanan_id = p.id
    ORDER BY p.created_at DESC
");
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="main-content" style="margin-left: var(--sidebar-width); min-height: 100vh;">
    <div class="topbar">
        <h5><i class="fas fa-receipt"></i> Kelola Pesanan</h5>
    </div>
    <div class="content-area">
        <div class="section">
            <div class="section-header">
                <h5>Daftar Pesanan</h5>
            </div>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>No. Pesanan</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Metode Pembayaran</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($orders): foreach ($orders as $order): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($order['nomor_pesanan']) ?></strong></td>
                            <td><?= htmlspecialchars($order['customer_name']) ?></td>
                            <td><?= formatRupiah($order['total_harga']) ?></td>
                            <td>
                                <span class="badge bg-<?=
                                    $order['status']=='selesai'?'success':($order['status']=='dibatalkan'?'danger':'warning')
                                ?>"><?= ucfirst($order['status']) ?></span>
                            </td>
                            <td><?= htmlspecialchars($order['metode_pembayaran'] ?? '-') ?></td>
                            <td><?= date('d M Y H:i', strtotime($order['created_at'])) ?></td>
                            <td>
                                <a href="order_detail.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-eye"></i> Detail
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="7" class="text-center text-muted">Belum ada pesanan.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>

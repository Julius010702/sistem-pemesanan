<?php
session_start();
require_once '../config/koneksi.php';

// Pastikan kurir login
requireLogin();
requireRole('kurir');

$user = getCurrentUser();

// Ambil daftar pesanan milik kurir
$orders = fetchAll("
    SELECT p.*, u.nama_lengkap AS customer_name, u.alamat, u.no_telepon,
           (SELECT SUM(subtotal) FROM detail_pemesanan WHERE pemesanan_id = p.id) AS total_harga
    FROM pemesanan p
    JOIN users u ON p.customer_id = u.id
    WHERE p.kurir_id = ? OR (p.kurir_id IS NULL AND p.status = 'dikonfirmasi')
    ORDER BY p.created_at DESC
", [$user['id']]);
?>

<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<div class="content-area">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="fas fa-truck"></i> Daftar Pesanan</h4>
        <span class="text-muted">Halo, <b><?= htmlspecialchars($user['nama_lengkap']) ?></b></span>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <?php if (empty($orders)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-box-open fa-3x mb-3"></i>
                    <p>Tidak ada pesanan untuk Anda saat ini.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>No. Pesanan</th>
                                <th>Customer</th>
                                <th>Alamat</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $index => $order): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><strong><?= htmlspecialchars($order['nomor_pesanan']) ?></strong></td>
                                <td><?= htmlspecialchars($order['customer_name']) ?><br>
                                    <small><i class="fas fa-phone"></i> <?= htmlspecialchars($order['no_telepon']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($order['alamat']) ?></td>
                                <td><strong><?= formatRupiah($order['total_harga']) ?></strong></td>
                                <td>
                                    <span class="badge bg-<?= 
                                        $order['status'] == 'selesai' ? 'success' :
                                        ($order['status'] == 'dalam_pengiriman' ? 'primary' :
                                        ($order['status'] == 'dikonfirmasi' ? 'warning' : 'secondary'))
                                    ?>">
                                        <?= ucwords(str_replace('_', ' ', $order['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($order['status'] == 'dikonfirmasi' && !$order['kurir_id']): ?>
                                        <button class="btn btn-success btn-sm btn-accept" data-id="<?= $order['id'] ?>">
                                            <i class="fas fa-check"></i> Terima
                                        </button>
                                    <?php elseif ($order['status'] == 'dalam_pengiriman'): ?>
                                        <button class="btn btn-primary btn-sm btn-complete" data-id="<?= $order['id'] ?>">
                                            <i class="fas fa-flag-checkered"></i> Selesai
                                        </button>
                                        <a href="delivery_map.php?id=<?= $order['id'] ?>" class="btn btn-outline-secondary btn-sm">
                                            <i class="fas fa-map"></i> Lihat Peta
                                        </a>
                                    <?php elseif ($order['status'] == 'selesai'): ?>
                                        <span class="badge bg-success">Selesai</span>
                                    <?php else: ?>
                                        <a href="order_detail.php?id=<?= $order['id'] ?>" class="btn btn-outline-info btn-sm">
                                            <i class="fas fa-eye"></i> Detail
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(".btn-accept").click(function() {
    if (!confirm("Terima pesanan ini?")) return;
    const id = $(this).data("id");

    $.post("ajax/accept_order.php", { order_id: id }, function(res) {
        alert(res.message);
        if (res.success) location.reload();
    }, "json");
});

$(".btn-complete").click(function() {
    if (!confirm("Tandai pesanan ini sebagai selesai?")) return;
    const id = $(this).data("id");

    $.post("ajax/complete_delivery.php", { order_id: id }, function(res) {
        alert(res.message);
        if (res.success) location.reload();
    }, "json");
});
</script>

<?php require_once 'includes/footer.php'; ?>

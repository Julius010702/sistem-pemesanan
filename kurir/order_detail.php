<?php
session_start();
require_once '../config/koneksi.php';

// Pastikan login sebagai kurir
requireLogin();
requireRole('kurir');

$user = getCurrentUser();

// Ambil ID pesanan
$order_id = $_GET['id'] ?? 0;

// Ambil data pesanan + customer
$order = fetchOne("
    SELECT p.*, 
           u.nama_lengkap AS customer_name, 
           u.alamat, 
           u.no_telepon
    FROM pemesanan p
    JOIN users u ON p.customer_id = u.id
    WHERE p.id = ?
", [$order_id]);

if (!$order) {
    header('Location: orders.php');
    exit;
}

// Ambil detail item pesanan
$items = fetchAll("
    SELECT d.*, m.nama_menu 
    FROM detail_pemesanan d
    JOIN menu m ON d.menu_id = m.id
    WHERE d.pemesanan_id = ?
", [$order_id]);
?>

<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<div class="content-area">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="fas fa-file-invoice"></i> Detail Pesanan #<?= htmlspecialchars($order['nomor_pesanan']) ?></h4>
        <a href="orders.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <!-- Detail Pesanan -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-receipt"></i> Rincian Pesanan</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Menu</th>
                                    <th>Jumlah</th>
                                    <th>Harga</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['nama_menu']) ?></td>
                                    <td><?= $item['quantity'] ?></td>
                                    <td><?= formatRupiah($item['harga']) ?></td>
                                    <td><?= formatRupiah($item['subtotal']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" class="text-end">Total</th>
                                    <th><?= formatRupiah($order['total_harga']) ?></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Informasi Pengiriman -->
            <div class="card shadow-sm border-0">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-map-marker-alt"></i> Informasi Pengiriman</h5>
                </div>
                <div class="card-body">
                    <p><strong>Nama Customer:</strong> <?= htmlspecialchars($order['customer_name']) ?></p>
                    <p><strong>No. Telepon:</strong> <?= htmlspecialchars($order['no_telepon']) ?></p>
                    <p><strong>Alamat Tujuan:</strong><br><?= nl2br(htmlspecialchars($order['alamat'])) ?></p>

                    <?php if ($order['catatan']): ?>
                        <p><strong>Catatan:</strong><br><?= nl2br(htmlspecialchars($order['catatan'])) ?></p>
                    <?php endif; ?>

                    <p><strong>Status Saat Ini:</strong> 
                        <span class="badge bg-<?= 
                            $order['status'] == 'selesai' ? 'success' :
                            ($order['status'] == 'dalam_pengiriman' ? 'primary' :
                            ($order['status'] == 'dikonfirmasi' ? 'warning' : 'secondary'))
                        ?>">
                            <?= ucwords(str_replace('_', ' ', $order['status'])) ?>
                        </span>
                    </p>

                    <div class="d-flex gap-2 mt-3">
                        <?php if ($order['status'] == 'dikonfirmasi' && !$order['kurir_id']): ?>
                            <button class="btn btn-success btn-accept" data-id="<?= $order['id'] ?>">
                                <i class="fas fa-check"></i> Terima Pesanan
                            </button>
                        <?php elseif ($order['status'] == 'dalam_pengiriman'): ?>
                            <a href="delivery_map.php?id=<?= $order['id'] ?>" class="btn btn-outline-primary">
                                <i class="fas fa-map"></i> Lihat Peta
                            </a>
                            <button class="btn btn-primary btn-complete" data-id="<?= $order['id'] ?>">
                                <i class="fas fa-flag-checkered"></i> Selesaikan Pengantaran
                            </button>
                        <?php elseif ($order['status'] == 'selesai'): ?>
                            <div class="alert alert-success mb-0">
                                <i class="fas fa-check-circle"></i> Pesanan ini telah selesai dikirim.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar Ringkas -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="fas fa-clock"></i> Informasi Waktu</h5>
                </div>
                <div class="card-body">
                    <p><strong>Dibuat:</strong> <?= date('d M Y, H:i', strtotime($order['created_at'])) ?></p>
                    <?php if (!empty($order['updated_at'])): ?>
                        <p><strong>Diperbarui:</strong> <?= date('d M Y, H:i', strtotime($order['updated_at'])) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card shadow-sm border-0 mt-3">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="fas fa-info-circle"></i> Informasi Lain</h5>
                </div>
                <div class="card-body">
                    <p><strong>Metode Pembayaran:</strong> <?= ucfirst($order['metode_pembayaran'] ?? '-') ?></p>
                    <p><strong>Metode Pengambilan:</strong> <?= ucfirst($order['metode_pengambilan'] ?? '-') ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Script -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(".btn-accept").click(function() {
    if (!confirm("Apakah Anda ingin menerima pesanan ini?")) return;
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

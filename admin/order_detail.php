<?php
$page_title = "Detail Pesanan";
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$id = $_GET['id'] ?? null;
if (!$id) { header('Location: orders.php'); exit; }

// Ambil order
$stmt = $pdo->prepare("
    SELECT p.*, u.nama_lengkap AS customer_name, u.email, pb.status AS payment_status
    FROM pemesanan p
    LEFT JOIN users u ON p.customer_id = u.id
    LEFT JOIN pembayaran pb ON pb.pemesanan_id = p.id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$order) { echo "Pesanan tidak ditemukan"; exit; }

// detail items
$stmt = $pdo->prepare("SELECT d.*, m.nama_menu FROM detail_pemesanan d JOIN menu m ON d.menu_id = m.id WHERE d.pemesanan_id = ?");
$stmt->execute([$id]);
$details = $stmt->fetchAll(PDO::FETCH_ASSOC);

// kurir aktif
$stmt = $pdo->query("SELECT * FROM kurir WHERE status_aktif = 'aktif' ORDER BY nama_lengkap");
$kurir = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="main-content" style="margin-left: var(--sidebar-width); min-height: 100vh;">
    <div class="topbar">
        <h5><i class="fas fa-info-circle"></i> Detail Pesanan</h5>
    </div>
    <div class="content-area">
        <div class="section">
            <div class="section-header">
                <h5>Informasi Pesanan</h5>
                <a href="orders.php" class="btn btn-sm btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
            </div>

            <div class="row mb-4">
                <div class="col-md-6">
                    <p><strong>No. Pesanan:</strong> <?= htmlspecialchars($order['nomor_pesanan']) ?></p>
                    <p><strong>Customer:</strong> <?= htmlspecialchars($order['customer_name']) ?></p>
                    <p><strong>Alamat:</strong> <?= htmlspecialchars($order['alamat_pengiriman']) ?></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Total:</strong> <?= formatRupiah($order['total_harga']) ?></p>
                    <p><strong>Status:</strong> <span class="badge bg-<?=
                        $order['status']=='selesai'?'success':($order['status']=='dibatalkan'?'danger':'warning')
                    ?>"><?= ucfirst($order['status']) ?></span></p>
                    <p><strong>Metode Pembayaran:</strong> <?= htmlspecialchars($order['metode_pembayaran'] ?? '-') ?></p>
                </div>
            </div>

            <h6 class="fw-bold mb-3">Daftar Item</h6>
            <table class="table">
                <thead><tr><th>Menu</th><th>Qty</th><th>Harga</th><th>Subtotal</th></tr></thead>
                <tbody>
                    <?php foreach ($details as $it): ?>
                    <tr>
                        <td><?= htmlspecialchars($it['nama_menu']) ?></td>
                        <td><?= $it['quantity'] ?></td>
                        <td><?= formatRupiah($it['harga']) ?></td>
                        <td><?= formatRupiah($it['subtotal']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="mt-4">
                <h6 class="fw-bold">Atur Kurir & Status</h6>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label>Kurir</label>
                        <select id="kurir_id" class="form-select">
                            <option value="">-- Pilih Kurir --</option>
                            <?php foreach ($kurir as $k): ?>
                                <option value="<?= $k['id'] ?>" <?= $order['kurir_id'] == $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_lengkap']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label>Status</label>
                        <select id="status" class="form-select">
                            <?php
                            $statusOptions = ['pending','dikonfirmasi','diproses','siap_pickup','dalam_pengiriman','selesai','dibatalkan'];
                            foreach ($statusOptions as $s) {
                                $sel = $order['status']==$s ? 'selected' : '';
                                echo "<option value=\"$s\" $sel>" . ucwords(str_replace('_',' ',$s)) . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button id="saveBtn" class="btn btn-success w-100">Simpan Perubahan</button>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
document.getElementById('saveBtn').addEventListener('click', function(){
    const kurir_id = document.getElementById('kurir_id').value;
    const status = document.getElementById('status').value;

    fetch('ajax/update_order_status.php', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `order_id=<?= $order['id'] ?>&kurir_id=${kurir_id}&status=${status}`
    })
    .then(r => r.json())
    .then(res => {
        alert(res.message);
        if (res.success) location.reload();
    })
    .catch(err => alert('Terjadi kesalahan'));
});
</script>

<?php require_once 'includes/footer.php'; ?>

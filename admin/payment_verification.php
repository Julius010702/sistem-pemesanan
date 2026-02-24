<?php
$page_title = "Verifikasi Pembayaran";
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$stmt = $pdo->query("
    SELECT pb.*, p.nomor_pesanan, u.nama_lengkap
    FROM pembayaran pb
    JOIN pemesanan p ON pb.pemesanan_id = p.id
    JOIN users u ON p.customer_id = u.id
    WHERE pb.status = 'pending'
    ORDER BY pb.created_at DESC
");
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="main-content" style="margin-left:var(--sidebar-width);min-height:100vh;">
    <div class="topbar"><h5><i class="fas fa-credit-card"></i> Verifikasi Pembayaran</h5></div>
    <div class="content-area">
        <div class="section">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>#</th><th>No Pesanan</th><th>Nama</th><th>Jumlah</th><th>Bukti</th><th>Tanggal</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($payments as $p): ?>
                        <tr>
                            <td><?= $p['id'] ?></td>
                            <td><?= htmlspecialchars($p['nomor_pesanan']) ?></td>
                            <td><?= htmlspecialchars($p['nama_lengkap']) ?></td>
                            <td><?= formatRupiah($p['jumlah']) ?></td>
                            <td>
                                <?php if ($p['bukti']): ?>
                                    <a href="../uploads/<?= $p['bukti'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary">Lihat</a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td><?= date('d M Y H:i', strtotime($p['created_at'])) ?></td>
                            <td>
                                <button class="btn btn-sm btn-success" onclick="verify(<?= $p['id'] ?>,'accept')">Terima</button>
                                <button class="btn btn-sm btn-danger" onclick="verify(<?= $p['id'] ?>,'reject')">Tolak</button>
                            </td>
                        </tr>
                        <?php endforeach;?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function verify(id, action){
    if (!confirm('Yakin?')) return;
    fetch('ajax/verify_payment.php', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`payment_id=${id}&action=${action}`
    }).then(r=>r.json()).then(j=>{
        alert(j.message);
        if (j.success) location.reload();
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>

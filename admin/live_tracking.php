<?php
$page_title = "Live Tracking";
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$stmt = $pdo->query("SELECT p.*, u.nama_lengkap as customer_name, k.nama_lengkap as kurir_name FROM pemesanan p LEFT JOIN users u ON p.customer_id=u.id LEFT JOIN kurir k ON p.kurir_id=k.id WHERE p.status='dalam_pengiriman' ORDER BY p.created_at DESC");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="main-content" style="margin-left:var(--sidebar-width)">
    <div class="topbar"><h5><i class="fas fa-map-marked-alt"></i> Monitor Pengiriman</h5></div>
    <div class="content-area">
        <div class="section">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>No Pesanan</th><th>Customer</th><th>Kurir</th><th>Alamat</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['nomor_pesanan']) ?></td>
                            <td><?= htmlspecialchars($r['customer_name']) ?></td>
                            <td><?= htmlspecialchars($r['kurir_name'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($r['alamat_pengiriman']) ?></td>
                            <td>
                                <a href="../customer/tracking_map.php?id=<?= $r['id'] ?>" target="_blank" class="btn btn-sm btn-primary">Lihat Map</a>
                            </td>
                        </tr>
                        <?php endforeach;?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>

<?php
$page_title = "Manajemen Kurir";
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

// handle add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nama_lengkap'])) {
    $stmt = $pdo->prepare("INSERT INTO kurir (nama_lengkap, no_telepon, no_kendaraan, status_aktif) VALUES (?, ?, ?, ?)");
    $stmt->execute([$_POST['nama_lengkap'], $_POST['no_telepon'], $_POST['no_kendaraan'], $_POST['status_aktif'] ?? 'aktif']);
    header('Location: kurir_management.php'); exit;
}

$kurirs = $pdo->query("SELECT * FROM kurir ORDER BY nama_lengkap")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="main-content" style="margin-left: var(--sidebar-width); min-height:100vh;">
    <div class="topbar"><h5><i class="fas fa-motorcycle"></i> Manajemen Kurir</h5></div>
    <div class="content-area">
        <div class="section">
            <form method="POST" class="row g-3 mb-4">
                <div class="col-md-4"><input name="nama_lengkap" class="form-control" placeholder="Nama kurir" required></div>
                <div class="col-md-3"><input name="no_telepon" class="form-control" placeholder="No. Telepon" required></div>
                <div class="col-md-3"><input name="no_kendaraan" class="form-control" placeholder="No. Kendaraan"></div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Tambah</button></div>
            </form>

            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Nama</th><th>Telepon</th><th>Kendaraan</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($kurirs as $k): ?>
                        <tr>
                            <td><?= htmlspecialchars($k['nama_lengkap']) ?></td>
                            <td><?= htmlspecialchars($k['no_telepon']) ?></td>
                            <td><?= htmlspecialchars($k['no_kendaraan']) ?></td>
                            <td><?= htmlspecialchars($k['status_aktif']) ?></td>
                            <td>
                                <a href="kurir_edit.php?id=<?= $k['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                <a href="kurir_delete.php?id=<?= $k['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus kurir?')">Hapus</a>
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

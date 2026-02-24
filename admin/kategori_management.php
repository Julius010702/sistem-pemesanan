<?php
$page_title = "Manajemen Kategori";
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nama_kategori'])) {
    $stmt = $pdo->prepare("INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)");
    $stmt->execute([$_POST['nama_kategori'], $_POST['deskripsi'] ?? null]);
    header('Location: kategori_management.php'); exit;
}

$cats = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="main-content" style="margin-left: var(--sidebar-width); min-height:100vh;">
    <div class="topbar"><h5><i class="fas fa-tags"></i> Manajemen Kategori</h5></div>
    <div class="content-area">
        <div class="section">
            <form method="POST" class="row g-3 mb-4">
                <div class="col-md-5"><input name="nama_kategori" class="form-control" placeholder="Nama kategori" required></div>
                <div class="col-md-5"><input name="deskripsi" class="form-control" placeholder="Deskripsi (opsional)"></div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Tambah</button></div>
            </form>

            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Nama</th><th>Deskripsi</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($cats as $c): ?>
                        <tr>
                            <td><?= htmlspecialchars($c['nama_kategori']) ?></td>
                            <td><?= htmlspecialchars($c['deskripsi']) ?></td>
                            <td>
                                <a href="kategori_edit.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                <a href="kategori_delete.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus kategori?')">Hapus</a>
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

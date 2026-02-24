<?php
$page_title = "Manajemen Menu";
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

// ambil menu
$stmt = $pdo->query("SELECT m.*, k.nama_kategori FROM menu m LEFT JOIN kategori k ON m.kategori_id = k.id ORDER BY m.id DESC");
$menus = $stmt->fetchAll(PDO::FETCH_ASSOC);

// kategori utk select
$cats = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="main-content" style="margin-left: var(--sidebar-width); min-height:100vh;">
    <div class="topbar"><h5><i class="fas fa-book-open"></i> Manajemen Menu</h5></div>
    <div class="content-area">
        <div class="section">
            <div class="section-header d-flex justify-content-between align-items-center">
                <h5>Daftar Menu</h5>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMenuModal"><i class="fas fa-plus"></i> Tambah Menu</button>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Gambar</th><th>Nama</th><th>Kategori</th><th>Harga</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($menus as $m): ?>
                        <tr>
                            <td><img src="<?= $m['gambar'] ?: 'https://via.placeholder.com/80' ?>" style="width:80px;height:60px;object-fit:cover;border-radius:8px"></td>
                            <td><?= htmlspecialchars($m['nama_menu']) ?></td>
                            <td><?= htmlspecialchars($m['nama_kategori']) ?></td>
                            <td><?= formatRupiah($m['harga']) ?></td>
                            <td><?= $m['status'] ?></td>
                            <td>
                                <a href="menu_edit.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                <a href="menu_delete.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus menu?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Add Menu (simple form posts to menu_save.php) -->
<div class="modal fade" id="addMenuModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form action="menu_save.php" method="POST" enctype="multipart/form-data" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Tambah Menu</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label>Nama Menu</label>
          <input name="nama_menu" class="form-control" required>
        </div>
        <div class="mb-3">
          <label>Kategori</label>
          <select name="kategori_id" class="form-select" required>
            <?php foreach ($cats as $c): ?>
            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nama_kategori']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label>Harga</label>
          <input name="harga" type="number" class="form-control" required>
        </div>
        <div class="mb-3">
          <label>Deskripsi</label>
          <textarea name="deskripsi" class="form-control"></textarea>
        </div>
        <div class="mb-3">
          <label>Gambar</label>
          <input name="gambar" type="file" class="form-control">
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>

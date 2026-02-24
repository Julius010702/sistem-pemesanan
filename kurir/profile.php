<?php
$page_title = "Profil Kurir";
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$kurir_id = $_SESSION['user_id'];
$kurir = fetchOne("SELECT * FROM users WHERE id = ? AND role = 'kurir'", [$kurir_id]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = $_POST['nama_lengkap'];
    $no_telepon = $_POST['no_telepon'];
    $alamat = $_POST['alamat'];

    // Update foto (jika diunggah)
    if (!empty($_FILES['foto']['name'])) {
        $foto = 'kurir_' . time() . '_' . basename($_FILES['foto']['name']);
        $target_path = '../uploads/kurir/' . $foto;
        move_uploaded_file($_FILES['foto']['tmp_name'], $target_path);

        $pdo->prepare("UPDATE users SET foto = ? WHERE id = ?")->execute([$foto, $kurir_id]);
        $kurir['foto'] = $foto;
    }

    $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, no_telepon = ?, alamat = ? WHERE id = ?");
    $stmt->execute([$nama_lengkap, $no_telepon, $alamat, $kurir_id]);
    $success_message = "Profil berhasil diperbarui!";
    $kurir = fetchOne("SELECT * FROM users WHERE id = ?", [$kurir_id]);
}
?>

<div class="main-content">
    <div class="topbar">
        <h5><i class="fa fa-user"></i> Profil Kurir</h5>
        <div class="user-menu">
            <div class="user-avatar"><?= strtoupper(substr($kurir['nama_lengkap'], 0, 1)) ?></div>
            <span><?= htmlspecialchars($kurir['nama_lengkap']) ?></span>
        </div>
    </div>

    <div class="content-area">
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success"><?= $success_message ?></div>
        <?php endif; ?>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white fw-bold">
                <i class="fa fa-id-card"></i> Informasi Pribadi
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="text-center mb-4">
                        <img src="../uploads/kurir/<?= $kurir['foto'] ?: 'default.png' ?>" 
                             class="rounded-circle mb-2" width="120" height="120" style="object-fit: cover;">
                        <div>
                            <input type="file" name="foto" class="form-control mt-2" accept="image/*">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($kurir['nama_lengkap']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nomor Telepon</label>
                        <input type="text" name="no_telepon" class="form-control" value="<?= htmlspecialchars($kurir['no_telepon']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" class="form-control" rows="3" required><?= htmlspecialchars($kurir['alamat']) ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan Perubahan</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

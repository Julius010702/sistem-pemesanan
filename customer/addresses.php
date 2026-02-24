<?php
require_once '../config/koneksi.php';

$page_title = 'Alamat Pengiriman';

// Get all addresses
$stmt = $pdo->prepare("SELECT * FROM alamat_pengiriman WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$addresses = $stmt->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $label = trim($_POST['label']);
        $nama_penerima = trim($_POST['nama_penerima']);
        $no_telepon = trim($_POST['no_telepon']);
        $alamat_lengkap = trim($_POST['alamat_lengkap']);
        $catatan = trim($_POST['catatan']);
        $is_default = isset($_POST['is_default']) ? 1 : 0;
        
        try {
            $pdo->beginTransaction();
            
            // If setting as default, unset other defaults
            if ($is_default) {
                $stmt = $pdo->prepare("UPDATE alamat_pengiriman SET is_default = 0 WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
            }
            
            if ($action === 'add') {
                $stmt = $pdo->prepare("
                    INSERT INTO alamat_pengiriman (user_id, label, nama_penerima, no_telepon, alamat_lengkap, catatan, is_default)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$_SESSION['user_id'], $label, $nama_penerima, $no_telepon, $alamat_lengkap, $catatan, $is_default]);
                $_SESSION['success'] = 'Alamat berhasil ditambahkan';
            } else {
                $id = $_POST['id'];
                $stmt = $pdo->prepare("
                    UPDATE alamat_pengiriman 
                    SET label = ?, nama_penerima = ?, no_telepon = ?, alamat_lengkap = ?, catatan = ?, is_default = ?
                    WHERE id = ? AND user_id = ?
                ");
                $stmt->execute([$label, $nama_penerima, $no_telepon, $alamat_lengkap, $catatan, $is_default, $id, $_SESSION['user_id']]);
                $_SESSION['success'] = 'Alamat berhasil diperbarui';
            }
            
            $pdo->commit();
            header('Location: addresses.php' . (isset($_GET['redirect']) ? '?redirect=' . $_GET['redirect'] : ''));
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Gagal menyimpan alamat';
        }
    }
    elseif ($action === 'delete') {
        $id = $_POST['id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM alamat_pengiriman WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $_SESSION['user_id']]);
            $_SESSION['success'] = 'Alamat berhasil dihapus';
            header('Location: addresses.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Gagal menghapus alamat';
        }
    }
    elseif ($action === 'set_default') {
        $id = $_POST['id'];
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("UPDATE alamat_pengiriman SET is_default = 0 WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $stmt = $pdo->prepare("UPDATE alamat_pengiriman SET is_default = 1 WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $_SESSION['user_id']]);
            $pdo->commit();
            $_SESSION['success'] = 'Alamat default berhasil diubah';
            header('Location: addresses.php');
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Gagal mengubah alamat default';
        }
    }
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div class="content-wrapper">
    <!-- Page Header -->
    <div class="page-header">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
            <div>
                <h1 class="page-title">Alamat Pengiriman</h1>
                <div class="page-breadcrumb">
                    <i class="fas fa-home"></i>
                    <span>Alamat</span>
                </div>
            </div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAddressModal" style="padding: 12px 25px; border-radius: 10px;">
                <i class="fas fa-plus"></i> Tambah Alamat
            </button>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius: 12px; border: none; box-shadow: 0 3px 15px rgba(39, 174, 96, 0.2);">
            <i class="fas fa-check-circle"></i> <?= $_SESSION['success'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (empty($addresses)): ?>
        <div class="card" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
            <div class="card-body text-center" style="padding: 80px 40px;">
                <div style="font-size: 6rem; color: #e0e0e0; margin-bottom: 30px;">
                    <i class="fas fa-map-marked-alt"></i>
                </div>
                <h3 style="color: var(--dark); margin-bottom: 15px;">Belum Ada Alamat</h3>
                <p style="color: #999; margin-bottom: 30px; font-size: 1.1rem;">
                    Tambahkan alamat pengiriman untuk mempermudah proses checkout
                </p>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAddressModal" style="padding: 15px 40px; border-radius: 25px; font-size: 1.1rem;">
                    <i class="fas fa-plus"></i> Tambah Alamat Baru
                </button>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($addresses as $addr): ?>
                <div class="col-md-6">
                    <div class="card address-card" style="border: 2px solid <?= $addr['is_default'] ? 'var(--primary)' : '#e0e0e0' ?>; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); transition: all 0.3s ease;">
                        <div class="card-body" style="padding: 25px;">
                            <!-- Header -->
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 20px;">
                                <div>
                                    <span style="background: var(--primary); color: white; padding: 5px 15px; border-radius: 20px; font-size: 0.85rem; font-weight: 600;">
                                        <?= htmlspecialchars($addr['label']) ?>
                                    </span>
                                    <?php if ($addr['is_default']): ?>
                                        <span style="background: #27ae60; color: white; padding: 5px 15px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; margin-left: 5px;">
                                            <i class="fas fa-check"></i> Default
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-light" type="button" data-bs-toggle="dropdown" style="border-radius: 8px;">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <a class="dropdown-item" href="#" onclick="editAddress(<?= htmlspecialchars(json_encode($addr)) ?>)">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                        </li>
                                        <?php if (!$addr['is_default']): ?>
                                            <li>
                                                <form method="POST" style="margin: 0;">
                                                    <input type="hidden" name="action" value="set_default">
                                                    <input type="hidden" name="id" value="<?= $addr['id'] ?>">
                                                    <button type="submit" class="dropdown-item">
                                                        <i class="fas fa-star"></i> Jadikan Default
                                                    </button>
                                                </form>
                                            </li>
                                        <?php endif; ?>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form method="POST" onsubmit="return confirm('Hapus alamat ini?')" style="margin: 0;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= $addr['id'] ?>">
                                                <button type="submit" class="dropdown-item text-danger">
                                                    <i class="fas fa-trash"></i> Hapus
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <!-- Content -->
                            <div style="margin-bottom: 15px;">
                                <div style="font-weight: 700; font-size: 1.1rem; color: var(--dark); margin-bottom: 5px;">
                                    <?= htmlspecialchars($addr['nama_penerima']) ?>
                                </div>
                                <div style="color: #666; margin-bottom: 10px;">
                                    <i class="fas fa-phone" style="width: 20px;"></i> <?= htmlspecialchars($addr['no_telepon']) ?>
                                </div>
                            </div>

                            <div style="color: #666; line-height: 1.6; margin-bottom: 15px;">
                                <i class="fas fa-map-marker-alt" style="width: 20px; vertical-align: top; padding-top: 3px;"></i>
                                <?= nl2br(htmlspecialchars($addr['alamat_lengkap'])) ?>
                            </div>

                            <?php if ($addr['catatan']): ?>
                                <div style="background: #f8f9fa; padding: 12px; border-radius: 8px; color: #666; font-size: 0.9rem;">
                                    <i class="fas fa-sticky-note"></i> <em><?= htmlspecialchars($addr['catatan']) ?></em>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Add/Edit Address Modal -->
<div class="modal fade" id="addAddressModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border: none; border-radius: 15px;">
            <div class="modal-header" style="border-bottom: 2px solid #f0f0f0; padding: 25px;">
                <h5 class="modal-title" style="font-weight: 700;"><i class="fas fa-map-marker-alt" style="color: var(--primary);"></i> <span id="modalTitle">Tambah</span> Alamat</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="addressForm">
                <div class="modal-body" style="padding: 25px;">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="addressId">

                    <div class="mb-3">
                        <label class="form-label" style="font-weight: 600;">Label Alamat</label>
                        <select name="label" id="addressLabel" class="form-select" required style="border-radius: 10px; padding: 12px; border: 2px solid #e0e0e0;">
                            <option value="Rumah">Rumah</option>
                            <option value="Kantor">Kantor</option>
                            <option value="Kos">Kos</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-weight: 600;">Nama Penerima</label>
                        <input type="text" name="nama_penerima" id="namaPenerima" class="form-control" required style="border-radius: 10px; padding: 12px; border: 2px solid #e0e0e0;">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-weight: 600;">No. Telepon</label>
                        <input type="tel" name="no_telepon" id="noTelepon" class="form-control" required style="border-radius: 10px; padding: 12px; border: 2px solid #e0e0e0;">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-weight: 600;">Alamat Lengkap</label>
                        <textarea name="alamat_lengkap" id="alamatLengkap" class="form-control" rows="4" required style="border-radius: 10px; padding: 12px; border: 2px solid #e0e0e0;"></textarea>
                        <small class="text-muted">Contoh: Jl. Timor Raya No. 123, RT 01/RW 02, Oesapa, Kupang</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-weight: 600;">Catatan (Opsional)</label>
                        <input type="text" name="catatan" id="catatan" class="form-control" placeholder="Patokan, warna rumah, dll" style="border-radius: 10px; padding: 12px; border: 2px solid #e0e0e0;">
                    </div>

                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_default" id="isDefault" style="width: 20px; height: 20px; cursor: pointer;">
                        <label class="form-check-label" for="isDefault" style="font-weight: 600; cursor: pointer; margin-left: 5px;">
                            Jadikan alamat utama
                        </label>
                    </div>
                </div>
                <div class="modal-footer" style="border-top: 2px solid #f0f0f0; padding: 20px 25px;">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal" style="border-radius: 10px; padding: 10px 20px;">Batal</button>
                    <button type="submit" class="btn btn-primary" style="border-radius: 10px; padding: 10px 30px;">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.address-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 30px rgba(0,0,0,0.15) !important;
}
</style>

<script>
function editAddress(address) {
    document.getElementById('modalTitle').textContent = 'Edit';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('addressId').value = address.id;
    document.getElementById('addressLabel').value = address.label;
    document.getElementById('namaPenerima').value = address.nama_penerima;
    document.getElementById('noTelepon').value = address.no_telepon;
    document.getElementById('alamatLengkap').value = address.alamat_lengkap;
    document.getElementById('catatan').value = address.catatan || '';
    document.getElementById('isDefault').checked = address.is_default == 1;
    
    new bootstrap.Modal(document.getElementById('addAddressModal')).show();
}

// Reset form when modal is closed
document.getElementById('addAddressModal').addEventListener('hidden.bs.modal', function () {
    document.getElementById('modalTitle').textContent = 'Tambah';
    document.getElementById('addressForm').reset();
    document.getElementById('formAction').value = 'add';
    document.getElementById('addressId').value = '';
});
</script>

<?php require_once 'includes/footer.php'; ?>
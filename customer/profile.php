<?php
require_once '../config/koneksi.php';

$page_title = 'Profil Saya';

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Get user statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_orders,
        COALESCE(SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END), 0) as completed_orders,
        COALESCE(SUM(CASE WHEN status = 'selesai' THEN total_harga ELSE 0 END), 0) as total_spending
    FROM pemesanan 
    WHERE customer_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$stats = $stmt->fetch();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $nama_lengkap = trim($_POST['nama_lengkap']);
        $no_telepon = trim($_POST['no_telepon']);
        $alamat = trim($_POST['alamat']);
        
        try {
            $stmt = $pdo->prepare("
                UPDATE users 
                SET nama_lengkap = ?, no_telepon = ?, alamat = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$nama_lengkap, $no_telepon, $alamat, $_SESSION['user_id']]);
            
            $_SESSION['success'] = 'Profil berhasil diperbarui';
            header('Location: profile.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Gagal memperbarui profil';
        }
    }
    elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if ($new_password !== $confirm_password) {
            $error = 'Password baru tidak cocok';
        } elseif (strlen($new_password) < 6) {
            $error = 'Password minimal 6 karakter';
        } elseif (!password_verify($current_password, $user['password'])) {
            $error = 'Password saat ini salah';
        } else {
            try {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed, $_SESSION['user_id']]);
                
                $_SESSION['success'] = 'Password berhasil diubah';
                header('Location: profile.php');
                exit;
            } catch (PDOException $e) {
                $error = 'Gagal mengubah password';
            }
        }
    }
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div class="content-wrapper">
    <!-- Page Header -->
    <div class="page-header">
        <h1 class="page-title">Profil Saya</h1>
        <div class="page-breadcrumb">
            <i class="fas fa-home"></i>
            <span>Profil</span>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius: 12px; border: none; box-shadow: 0 3px 15px rgba(39, 174, 96, 0.2);">
            <i class="fas fa-check-circle"></i> <?= $_SESSION['success'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 12px; border: none; box-shadow: 0 3px 15px rgba(231, 76, 60, 0.2);">
            <i class="fas fa-exclamation-circle"></i> <?= $error ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Left Column: Profile Info & Stats -->
        <div class="col-lg-4">
            <!-- Profile Card -->
            <div class="card mb-4" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); overflow: hidden;">
                <div style="background: linear-gradient(135deg, var(--primary), #c0392b); padding: 40px 20px; text-align: center; color: white;">
                    <div style="width: 120px; height: 120px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; font-size: 4rem; color: var(--primary); box-shadow: 0 5px 20px rgba(0,0,0,0.2);">
                        <i class="fas fa-user-circle"></i>
                    </div>
                    <h4 style="font-weight: 700; margin-bottom: 5px;"><?= htmlspecialchars($user['nama_lengkap']) ?></h4>
                    <p style="opacity: 0.9; margin-bottom: 0;">@<?= htmlspecialchars($user['username']) ?></p>
                </div>
                <div class="card-body" style="padding: 25px;">
                    <div style="margin-bottom: 20px;">
                        <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 15px;">
                            <i class="fas fa-envelope" style="width: 25px; color: var(--primary);"></i>
                            <span style="color: #666;"><?= htmlspecialchars($user['email']) ?></span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 15px;">
                            <i class="fas fa-phone" style="width: 25px; color: var(--primary);"></i>
                            <span style="color: #666;"><?= htmlspecialchars($user['no_telepon'] ?: '-') ?></span>
                        </div>
                        <div style="display: flex; align-items: start; gap: 15px;">
                            <i class="fas fa-map-marker-alt" style="width: 25px; color: var(--primary); padding-top: 3px;"></i>
                            <span style="color: #666;"><?= htmlspecialchars($user['alamat'] ?: '-') ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics -->
            <div class="card" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
                <div class="card-header" style="background: white; border-bottom: 2px solid #f0f0f0; padding: 20px;">
                    <h5 style="margin: 0; font-weight: 700; color: var(--dark);">
                        <i class="fas fa-chart-line" style="color: var(--primary);"></i> Statistik
                    </h5>
                </div>
                <div class="card-body" style="padding: 25px;">
                    <div style="margin-bottom: 25px;">
                        <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 15px;">
                            <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #667eea, #764ba2); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem;">
                                <i class="fas fa-shopping-bag"></i>
                            </div>
                            <div>
                                <div style="font-size: 0.85rem; color: #666;">Total Pesanan</div>
                                <div style="font-size: 1.5rem; font-weight: 700; color: var(--dark);">
                                    <?= $stats['total_orders'] ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div style="margin-bottom: 25px;">
                        <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 15px;">
                            <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #27ae60, #229954); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem;">
                                <i class="fas fa-check-double"></i>
                            </div>
                            <div>
                                <div style="font-size: 0.85rem; color: #666;">Pesanan Selesai</div>
                                <div style="font-size: 1.5rem; font-weight: 700; color: var(--dark);">
                                    <?= $stats['completed_orders'] ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #f39c12, #e67e22); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem;">
                                <i class="fas fa-wallet"></i>
                            </div>
                            <div>
                                <div style="font-size: 0.85rem; color: #666;">Total Belanja</div>
                                <div style="font-size: 1.3rem; font-weight: 700; color: var(--dark);">
                                    <?= formatRupiah($stats['total_spending']) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Edit Forms -->
        <div class="col-lg-8">
            <!-- Edit Profile -->
            <div class="card mb-4" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
                <div class="card-header" style="background: white; border-bottom: 2px solid #f0f0f0; padding: 25px;">
                    <h5 style="margin: 0; font-weight: 700; color: var(--dark);">
                        <i class="fas fa-user-edit" style="color: var(--primary);"></i> Edit Profil
                    </h5>
                </div>
                <div class="card-body" style="padding: 30px;">
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="mb-4">
                            <label class="form-label" style="font-weight: 600; color: var(--dark);">Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" class="form-control" 
                                   value="<?= htmlspecialchars($user['nama_lengkap']) ?>" 
                                   required style="border-radius: 10px; padding: 12px 20px; border: 2px solid #e0e0e0;">
                        </div>

                        <div class="mb-4">
                            <label class="form-label" style="font-weight: 600; color: var(--dark);">Email</label>
                            <input type="email" class="form-control" 
                                   value="<?= htmlspecialchars($user['email']) ?>" 
                                   disabled style="border-radius: 10px; padding: 12px 20px; border: 2px solid #e0e0e0; background: #f8f9fa;">
                            <small class="text-muted">Email tidak dapat diubah</small>
                        </div>

                        <div class="mb-4">
                            <label class="form-label" style="font-weight: 600; color: var(--dark);">No. Telepon</label>
                            <input type="tel" name="no_telepon" class="form-control" 
                                   value="<?= htmlspecialchars($user['no_telepon']) ?>" 
                                   style="border-radius: 10px; padding: 12px 20px; border: 2px solid #e0e0e0;">
                        </div>

                        <div class="mb-4">
                            <label class="form-label" style="font-weight: 600; color: var(--dark);">Alamat</label>
                            <textarea name="alamat" class="form-control" rows="3" 
                                      style="border-radius: 10px; padding: 12px 20px; border: 2px solid #e0e0e0;"><?= htmlspecialchars($user['alamat']) ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary" style="padding: 12px 30px; border-radius: 10px; font-weight: 600;">
                            <i class="fas fa-save"></i> Simpan Perubahan
                        </button>
                    </form>
                </div>
            </div>

            <!-- Change Password -->
            <div class="card" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
                <div class="card-header" style="background: white; border-bottom: 2px solid #f0f0f0; padding: 25px;">
                    <h5 style="margin: 0; font-weight: 700; color: var(--dark);">
                        <i class="fas fa-key" style="color: var(--primary);"></i> Ubah Password
                    </h5>
                </div>
                <div class="card-body" style="padding: 30px;">
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="mb-4">
                            <label class="form-label" style="font-weight: 600; color: var(--dark);">Password Saat Ini</label>
                            <input type="password" name="current_password" class="form-control" 
                                   required style="border-radius: 10px; padding: 12px 20px; border: 2px solid #e0e0e0;">
                        </div>

                        <div class="mb-4">
                            <label class="form-label" style="font-weight: 600; color: var(--dark);">Password Baru</label>
                            <input type="password" name="new_password" class="form-control" 
                                   required minlength="6" style="border-radius: 10px; padding: 12px 20px; border: 2px solid #e0e0e0;">
                            <small class="text-muted">Minimal 6 karakter</small>
                        </div>

                        <div class="mb-4">
                            <label class="form-label" style="font-weight: 600; color: var(--dark);">Konfirmasi Password Baru</label>
                            <input type="password" name="confirm_password" class="form-control" 
                                   required minlength="6" style="border-radius: 10px; padding: 12px 20px; border: 2px solid #e0e0e0;">
                        </div>

                        <button type="submit" class="btn btn-warning" style="padding: 12px 30px; border-radius: 10px; font-weight: 600; color: white;">
                            <i class="fas fa-lock"></i> Ubah Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control:focus {
    border-color: var(--primary) !important;
    box-shadow: 0 0 0 0.2rem rgba(231, 76, 60, 0.25) !important;
}
</style>

<?php require_once 'includes/footer.php'; ?>
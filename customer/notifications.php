<?php
require_once '../config/koneksi.php';

$page_title = 'Notifikasi';

// Mark notification as read if requested
if (isset($_GET['mark_read']) && $_GET['mark_read']) {
    $notif_id = $_GET['mark_read'];
    $stmt = $pdo->prepare("UPDATE notifikasi SET is_read = 1, read_at = NOW() WHERE id = ? AND user_id = ?");
    $stmt->execute([$notif_id, $_SESSION['user_id']]);
    header('Location: notifications.php');
    exit;
}

// Mark all as read
if (isset($_GET['mark_all_read'])) {
    $stmt = $pdo->prepare("UPDATE notifikasi SET is_read = 1, read_at = NOW() WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$_SESSION['user_id']]);
    header('Location: notifications.php');
    exit;
}

// Get notifications
$stmt = $pdo->prepare("
    SELECT * FROM notifikasi 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 50
");
$stmt->execute([$_SESSION['user_id']]);
$notifications = $stmt->fetchAll();

// Get unread count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifikasi WHERE user_id = ? AND is_read = 0");
$stmt->execute([$_SESSION['user_id']]);
$unread_count = $stmt->fetchColumn();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div class="content-wrapper">
    <!-- Page Header -->
    <div class="page-header">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
            <div>
                <h1 class="page-title">Notifikasi</h1>
                <div class="page-breadcrumb">
                    <i class="fas fa-home"></i>
                    <span>Notifikasi</span>
                    <?php if ($unread_count > 0): ?>
                        <span style="background: var(--primary); color: white; padding: 3px 10px; border-radius: 15px; font-size: 0.8rem; margin-left: 10px;">
                            <?= $unread_count ?> baru
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($unread_count > 0): ?>
                <a href="?mark_all_read=1" class="btn btn-outline-primary" style="padding: 10px 20px; border-radius: 10px;">
                    <i class="fas fa-check-double"></i> Tandai Semua Dibaca
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (empty($notifications)): ?>
        <div class="card" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
            <div class="card-body text-center" style="padding: 80px 40px;">
                <div style="font-size: 6rem; color: #e0e0e0; margin-bottom: 30px;">
                    <i class="fas fa-bell-slash"></i>
                </div>
                <h3 style="color: var(--dark); margin-bottom: 15px;">Belum Ada Notifikasi</h3>
                <p style="color: #999; margin-bottom: 30px; font-size: 1.1rem;">
                    Notifikasi Anda akan muncul di sini
                </p>
                <a href="menu.php" class="btn btn-primary" style="padding: 15px 40px; border-radius: 25px; font-size: 1.1rem;">
                    <i class="fas fa-utensils"></i> Lihat Menu
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="card" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
            <div class="card-body" style="padding: 0;">
                <?php 
                $notif_icons = [
                    'pesanan_baru' => ['icon' => 'shopping-cart', 'color' => '#3498db'],
                    'pembayaran_diterima' => ['icon' => 'check-circle', 'color' => '#27ae60'],
                    'pembayaran_dikonfirmasi' => ['icon' => 'check-double', 'color' => '#27ae60'],
                    'pembayaran_ditolak' => ['icon' => 'times-circle', 'color' => '#e74c3c'],
                    'pesanan_dikonfirmasi' => ['icon' => 'clipboard-check', 'color' => '#3498db'],
                    'pesanan_diproses' => ['icon' => 'utensils', 'color' => '#f39c12'],
                    'pesanan_siap_pickup' => ['icon' => 'box', 'color' => '#9b59b6'],
                    'pesanan_dikirim' => ['icon' => 'shipping-fast', 'color' => '#9b59b6'],
                    'kurir_dalam_perjalanan' => ['icon' => 'motorcycle', 'color' => '#9b59b6'],
                    'pesanan_selesai' => ['icon' => 'check-circle', 'color' => '#27ae60'],
                    'pesanan_dibatalkan' => ['icon' => 'ban', 'color' => '#e74c3c'],
                    'pengiriman_update' => ['icon' => 'info-circle', 'color' => '#3498db'],
                    'sistem' => ['icon' => 'cog', 'color' => '#95a5a6'],
                    'promo' => ['icon' => 'tag', 'color' => '#e67e22']
                ];
                
                foreach ($notifications as $index => $notif):
                    $icon_data = $notif_icons[$notif['tipe']] ?? ['icon' => 'bell', 'color' => '#999'];
                    $is_unread = !$notif['is_read'];
                ?>
                    <div class="notif-item" style="padding: 25px; border-bottom: 1px solid #f0f0f0; display: flex; gap: 20px; align-items: start; transition: all 0.3s ease; cursor: pointer; <?= $is_unread ? 'background: #f8f9fa;' : '' ?>" 
                         onclick="window.location.href='<?= $notif['pemesanan_id'] ? 'order_detail.php?id=' . $notif['pemesanan_id'] : '?mark_read=' . $notif['id'] ?>'">
                        
                        <!-- Icon -->
                        <div style="width: 50px; height: 50px; background: <?= $icon_data['color'] ?>; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; flex-shrink: 0;">
                            <i class="fas fa-<?= $icon_data['icon'] ?>"></i>
                        </div>

                        <!-- Content -->
                        <div style="flex: 1; min-width: 0;">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 8px;">
                                <h6 style="font-weight: 700; color: var(--dark); margin: 0; <?= $is_unread ? 'font-weight: 700;' : '' ?>">
                                    <?= htmlspecialchars($notif['judul']) ?>
                                    <?php if ($is_unread): ?>
                                        <span style="background: var(--primary); color: white; padding: 2px 8px; border-radius: 10px; font-size: 0.7rem; margin-left: 8px;">BARU</span>
                                    <?php endif; ?>
                                </h6>
                                <span style="color: #999; font-size: 0.85rem; white-space: nowrap; margin-left: 15px;">
                                    <?php
                                    $time_diff = time() - strtotime($notif['created_at']);
                                    if ($time_diff < 60) {
                                        echo 'Baru saja';
                                    } elseif ($time_diff < 3600) {
                                        echo floor($time_diff / 60) . ' menit lalu';
                                    } elseif ($time_diff < 86400) {
                                        echo floor($time_diff / 3600) . ' jam lalu';
                                    } else {
                                        echo date('d M Y', strtotime($notif['created_at']));
                                    }
                                    ?>
                                </span>
                            </div>
                            <p style="color: #666; margin: 0; line-height: 1.5;">
                                <?= htmlspecialchars($notif['pesan']) ?>
                            </p>
                            <?php if ($notif['pemesanan_id']): ?>
                                <a href="order_detail.php?id=<?= $notif['pemesanan_id'] ?>" 
                                   onclick="event.stopPropagation();"
                                   style="color: var(--primary); text-decoration: none; font-weight: 600; font-size: 0.9rem; margin-top: 8px; display: inline-block;">
                                    Lihat Detail Pesanan <i class="fas fa-arrow-right"></i>
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Unread indicator -->
                        <?php if ($is_unread): ?>
                            <div style="width: 10px; height: 10px; background: var(--primary); border-radius: 50%; flex-shrink: 0; margin-top: 5px;"></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.notif-item:hover {
    background: #f8f9fa !important;
}

.notif-item:last-child {
    border-bottom: none !important;
}
</style>

<?php require_once 'includes/footer.php'; ?>
<?php
$page_title = "Notifikasi";
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

// Ambil semua notifikasi terbaru
$stmt = $pdo->prepare("
    SELECT n.*, u.nama_lengkap AS pengirim 
    FROM notifikasi n
    LEFT JOIN users u ON n.user_id = u.id
    ORDER BY n.created_at DESC
");
$stmt->execute();
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="main-content" style="margin-left: var(--sidebar-width); min-height: 100vh;">
    <!-- Topbar -->
    <div class="topbar">
        <h5><i class="fas fa-bell"></i> Notifikasi</h5>
    </div>

    <!-- Content Area -->
    <div class="content-area">
        <div class="section">
            <div class="section-header d-flex justify-content-between align-items-center">
                <h5>Daftar Notifikasi Terbaru</h5>
                <button class="btn btn-outline-danger btn-sm" onclick="clearNotifications()">
                    <i class="fas fa-trash"></i> Hapus Semua
                </button>
            </div>

            <?php if ($notifications): ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($notifications as $notif): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-start <?= $notif['is_read'] ? '' : 'bg-light' ?>">
                        <div>
                            <div class="fw-bold text-dark mb-1">
                                <i class="fas <?= $notif['tipe'] == 'pesanan' ? 'fa-receipt text-primary' : ($notif['tipe'] == 'pembayaran' ? 'fa-credit-card text-success' : 'fa-info-circle text-secondary') ?>"></i>
                                <?= htmlspecialchars($notif['judul']) ?>
                            </div>
                            <div class="text-muted small mb-1">
                                <?= htmlspecialchars($notif['pesan']) ?>
                            </div>
                            <div class="text-muted small">
                                <i class="far fa-user"></i> <?= htmlspecialchars($notif['pengirim'] ?? 'Sistem') ?> &middot;
                                <i class="far fa-clock"></i> <?= date('d M Y H:i', strtotime($notif['created_at'])) ?>
                            </div>
                        </div>

                        <?php if (!$notif['is_read']): ?>
                            <button class="btn btn-sm btn-outline-primary" onclick="markAsRead(<?= $notif['id'] ?>)">
                                <i class="fas fa-check"></i> Tandai Dibaca
                            </button>
                        <?php endif; ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="text-center text-muted p-4">
                    <i class="fas fa-inbox fa-3x mb-3"></i>
                    <p>Tidak ada notifikasi saat ini.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Tandai notifikasi sebagai dibaca
function markAsRead(id) {
    fetch('ajax/mark_as_read.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'id=' + id
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) location.reload();
        else alert(data.message);
    })
    .catch(() => alert('Terjadi kesalahan koneksi.'));
}

// Hapus semua notifikasi
function clearNotifications() {
    if (!confirm('Yakin ingin menghapus semua notifikasi?')) return;
    fetch('ajax/clear_notifications.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'}
    })
    .then(res => res.json())
    .then(data => {
        alert(data.message);
        if (data.success) location.reload();
    })
    .catch(() => alert('Terjadi kesalahan koneksi.'));
}
</script>

<?php require_once 'includes/footer.php'; ?>

<?php
$page_title = "Notifikasi Kurir";
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$kurir_id = $_SESSION['user_id'];

// Ambil notifikasi
$notifications = fetchAll("
    SELECT * FROM notifikasi
    WHERE user_id = ? 
    ORDER BY created_at DESC
", [$kurir_id]);

// Tandai semua sudah dibaca
$pdo->prepare("UPDATE notifikasi SET is_read = 1, read_at = NOW() WHERE user_id = ?")->execute([$kurir_id]);
?>

<div class="main-content">
    <div class="topbar">
        <h5><i class="fa fa-bell"></i> Notifikasi</h5>
    </div>

    <div class="content-area">
        <div class="card shadow-sm">
            <div class="card-body">
                <?php if (empty($notifications)): ?>
                    <div class="alert alert-info text-center">Belum ada notifikasi untuk Anda.</div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($notifications as $notif): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="fw-bold mb-1"><?= htmlspecialchars($notif['judul']); ?></h6>
                                    <p class="mb-1 text-muted"><?= htmlspecialchars($notif['pesan']); ?></p>
                                    <small class="text-secondary">
                                        <i class="fa fa-clock"></i> <?= date('d M Y H:i', strtotime($notif['created_at'])); ?>
                                    </small>
                                </div>
                                <?php if (!$notif['is_read']): ?>
                                    <span class="badge bg-primary">Baru</span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

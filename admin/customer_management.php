<?php
$page_title = "Manajemen Customer";
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$customers = $pdo->query("SELECT * FROM users WHERE role = 'customer' ORDER BY nama_lengkap")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="main-content" style="margin-left: var(--sidebar-width); min-height:100vh;">
    <div class="topbar"><h5><i class="fas fa-users"></i> Manajemen Customer</h5></div>
    <div class="content-area">
        <div class="section">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Nama</th><th>Email</th><th>Telepon</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($customers as $c): ?>
                        <tr>
                            <td><?= htmlspecialchars($c['nama_lengkap']) ?></td>
                            <td><?= htmlspecialchars($c['email'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($c['telepon'] ?? '-') ?></td>
                            <td>
                                <a href="customer_edit.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                <a href="customer_delete.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus customer?')">Hapus</a>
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

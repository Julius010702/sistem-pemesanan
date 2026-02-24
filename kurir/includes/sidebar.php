<div class="sidebar position-fixed top-0 left-0 h-100 text-white" 
     style="width: var(--sidebar-width); background: linear-gradient(135deg, var(--primary), var(--secondary)); box-shadow: 4px 0 15px rgba(0,0,0,0.1);">
    <div class="p-4 border-bottom border-light">
        <h5 class="fw-bold mb-0"><i class="fa fa-motorcycle"></i> Kurir Panel</h5>
        <small><?= htmlspecialchars($user['nama_lengkap']) ?></small>
    </div>
    <div class="mt-3">
        <a href="index.php" class="d-block py-2 px-4 text-white text-decoration-none <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'bg-white bg-opacity-25 rounded' : '' ?>">
            <i class="fa fa-home"></i> Dashboard
        </a>
        <a href="orders.php" class="d-block py-2 px-4 text-white text-decoration-none <?= basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'bg-white bg-opacity-25 rounded' : '' ?>">
            <i class="fa fa-receipt"></i> Pesanan Saya
        </a>
        <a href="delivery_map.php" class="d-block py-2 px-4 text-white text-decoration-none <?= basename($_SERVER['PHP_SELF']) == 'delivery_map.php' ? 'bg-white bg-opacity-25 rounded' : '' ?>">
            <i class="fa fa-map"></i> Peta Navigasi
        </a>
        <a href="earnings.php" class="d-block py-2 px-4 text-white text-decoration-none <?= basename($_SERVER['PHP_SELF']) == 'earnings.php' ? 'bg-white bg-opacity-25 rounded' : '' ?>">
            <i class="fa fa-wallet"></i> Pendapatan
        </a>
        <a href="notifications.php" class="d-block py-2 px-4 text-white text-decoration-none <?= basename($_SERVER['PHP_SELF']) == 'notifications.php' ? 'bg-white bg-opacity-25 rounded' : '' ?>">
            <i class="fa fa-bell"></i> Notifikasi
        </a>
        <a href="profile.php" class="d-block py-2 px-4 text-white text-decoration-none <?= basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'bg-white bg-opacity-25 rounded' : '' ?>">
            <i class="fa fa-user"></i> Profil Saya
        </a>
        <hr class="border-light">
        <a href="../auth/logout.php" class="d-block py-2 px-4 text-white text-decoration-none">
            <i class="fa fa-sign-out-alt"></i> Keluar
        </a>
    </div>
</div>

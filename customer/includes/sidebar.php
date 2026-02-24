<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<style>
    .sidebar {
        position: fixed;
        left: 0;
        top: 0;
        width: var(--sidebar-width);
        height: 100vh;
        background: white;
        box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        z-index: 1001;
        transition: all 0.3s ease;
        overflow-y: auto;
    }

    .sidebar::-webkit-scrollbar {
        width: 6px;
    }

    .sidebar::-webkit-scrollbar-track {
        background: #f1f1f1;
    }

    .sidebar::-webkit-scrollbar-thumb {
        background: #888;
        border-radius: 3px;
    }

    .sidebar-logo {
        padding: 25px 20px;
        border-bottom: 1px solid #e0e0e0;
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .sidebar-logo-icon {
        width: 50px;
        height: 50px;
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.5rem;
    }

    .sidebar-logo-text {
        flex: 1;
    }

    .sidebar-logo-title {
        font-size: 1.2rem;
        font-weight: 700;
        color: var(--dark);
        line-height: 1.2;
    }

    .sidebar-logo-subtitle {
        font-size: 0.75rem;
        color: #666;
    }

    .sidebar-menu {
        padding: 20px 0;
    }

    .sidebar-menu-label {
        padding: 15px 20px 10px;
        font-size: 0.75rem;
        font-weight: 700;
        color: #999;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .sidebar-menu-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 12px 20px;
        color: #666;
        text-decoration: none;
        transition: all 0.3s ease;
        position: relative;
        margin: 2px 10px;
        border-radius: 10px;
    }

    .sidebar-menu-item:hover {
        background: var(--light);
        color: var(--primary);
        transform: translateX(5px);
    }

    .sidebar-menu-item.active {
        background: linear-gradient(135deg, var(--primary), #e74c3c);
        color: white;
        font-weight: 600;
    }

    .sidebar-menu-item.active::before {
        content: '';
        position: absolute;
        left: 0;
        top: 50%;
        transform: translateY(-50%);
        width: 4px;
        height: 70%;
        background: white;
        border-radius: 0 4px 4px 0;
    }

    .sidebar-menu-icon {
        width: 24px;
        text-align: center;
        font-size: 1.1rem;
    }

    .sidebar-menu-text {
        flex: 1;
    }

    .sidebar-menu-badge {
        background: var(--danger);
        color: white;
        font-size: 0.7rem;
        padding: 3px 8px;
        border-radius: 10px;
        font-weight: 600;
    }

    .sidebar-footer {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        padding: 20px;
        border-top: 1px solid #e0e0e0;
        background: white;
    }

    .sidebar-footer-card {
        background: linear-gradient(135deg, var(--info), var(--success));
        padding: 20px;
        border-radius: 15px;
        color: white;
        text-align: center;
    }

    .sidebar-footer-card h4 {
        font-size: 1rem;
        font-weight: 700;
        margin-bottom: 10px;
    }

    .sidebar-footer-card p {
        font-size: 0.85rem;
        opacity: 0.9;
        margin-bottom: 15px;
    }

    .sidebar-footer-btn {
        background: white;
        color: var(--info);
        padding: 8px 20px;
        border-radius: 25px;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.85rem;
        display: inline-block;
        transition: all 0.3s ease;
    }

    .sidebar-footer-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        color: var(--info);
    }

    /* Mobile Sidebar */
    @media (max-width: 992px) {
        .sidebar {
            left: -260px;
        }

        .sidebar.show {
            left: 0;
        }

        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            display: none;
        }

        .sidebar-overlay.show {
            display: block;
        }
    }
</style>

<!-- Sidebar Overlay (Mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <!-- Logo -->
    <div class="sidebar-logo">
        <div class="sidebar-logo-icon">
            <i class="fas fa-utensils"></i>
        </div>
        <div class="sidebar-logo-text">
            <div class="sidebar-logo-title">Restoran</div>
            <div class="sidebar-logo-subtitle">Nusantara</div>
        </div>
    </div>

    <!-- Menu -->
    <div class="sidebar-menu">
        <div class="sidebar-menu-label">Main Menu</div>
        
        <a href="index.php" class="sidebar-menu-item <?= $current_page == 'index.php' ? 'active' : '' ?>">
            <i class="fas fa-home sidebar-menu-icon"></i>
            <span class="sidebar-menu-text">Dashboard</span>
        </a>

        <a href="menu.php" class="sidebar-menu-item <?= $current_page == 'menu.php' ? 'active' : '' ?>">
            <i class="fas fa-book-open sidebar-menu-icon"></i>
            <span class="sidebar-menu-text">Menu</span>
        </a>

        <a href="cart.php" class="sidebar-menu-item <?= $current_page == 'cart.php' ? 'active' : '' ?>">
            <i class="fas fa-shopping-cart sidebar-menu-icon"></i>
            <span class="sidebar-menu-text">Keranjang</span>
            <?php if ($cart_count > 0): ?>
                <span class="sidebar-menu-badge"><?= $cart_count ?></span>
            <?php endif; ?>
        </a>

        <div class="sidebar-menu-label">Pesanan</div>

        <a href="orders.php" class="sidebar-menu-item <?= $current_page == 'orders.php' ? 'active' : '' ?>">
            <i class="fas fa-shopping-bag sidebar-menu-icon"></i>
            <span class="sidebar-menu-text">Pesanan Saya</span>
        </a>

        <a href="tracking_map.php" class="sidebar-menu-item <?= $current_page == 'tracking_map.php' ? 'active' : '' ?>">
            <i class="fas fa-map-marked-alt sidebar-menu-icon"></i>
            <span class="sidebar-menu-text">Lacak Pesanan</span>
        </a>

        <div class="sidebar-menu-label">Akun</div>

        <a href="profile.php" class="sidebar-menu-item <?= $current_page == 'profile.php' ? 'active' : '' ?>">
            <i class="fas fa-user sidebar-menu-icon"></i>
            <span class="sidebar-menu-text">Profil</span>
        </a>

        <a href="addresses.php" class="sidebar-menu-item <?= $current_page == 'addresses.php' ? 'active' : '' ?>">
            <i class="fas fa-map-marker-alt sidebar-menu-icon"></i>
            <span class="sidebar-menu-text">Alamat</span>
        </a>

        <a href="notifications.php" class="sidebar-menu-item <?= $current_page == 'notifications.php' ? 'active' : '' ?>">
            <i class="fas fa-bell sidebar-menu-icon"></i>
            <span class="sidebar-menu-text">Notifikasi</span>
            <?php if ($notif_count > 0): ?>
                <span class="sidebar-menu-badge"><?= $notif_count ?></span>
            <?php endif; ?>
        </a>
    </div>

    <!-- Footer -->
    <div class="sidebar-footer">
        <div class="sidebar-footer-card">
            <h4>🎁 Promo Spesial!</h4>
            <p>Gratis ongkir untuk pesanan minimal Rp 50.000</p>
            <a href="menu.php" class="sidebar-footer-btn">Pesan Sekarang</a>
        </div>
    </div>
</div>

<script>
    // Mobile menu toggle
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('show');
            sidebarOverlay.classList.toggle('show');
        });

        sidebarOverlay.addEventListener('click', function() {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
        });
    }
</script>
<?php
// Pastikan user sudah login dan role customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../auth/login.php');
    exit();
}

// Get user data
$user = getCurrentUser();
$nama = $user['nama_lengkap'] ?? $_SESSION['username'];

// Get cart count
try {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM cart 
        WHERE user_id = ? AND status = 'active'
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $cart_count = $stmt->fetch()['count'] ?? 0;
} catch (PDOException $e) {
    $cart_count = 0;
}

// Get unread notifications count
try {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM notifications 
        WHERE user_id = ? AND is_read = 0
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $notif_count = $stmt->fetch()['count'] ?? 0;
} catch (PDOException $e) {
    $notif_count = 0;
}

// Current page
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'Customer Dashboard' ?> - Restoran Nusantara</title>
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #d63031;
            --secondary: #fdcb6e;
            --success: #00b894;
            --info: #00cec9;
            --warning: #f39c12;
            --danger: #e74c3c;
            --dark: #2d3436;
            --light: #f5f5f5;
            --sidebar-width: 260px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            min-height: 100vh;
        }

        /* Topbar */
        .topbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 15px 30px;
            position: fixed;
            top: 0;
            left: var(--sidebar-width);
            right: 0;
            z-index: 1000;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--dark);
            cursor: pointer;
        }

        .topbar-search {
            position: relative;
        }

        .topbar-search input {
            padding: 8px 40px 8px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 25px;
            width: 300px;
            transition: all 0.3s ease;
        }

        .topbar-search input:focus {
            outline: none;
            border-color: var(--primary);
            width: 400px;
        }

        .topbar-search button {
            position: absolute;
            right: 5px;
            top: 50%;
            transform: translateY(-50%);
            background: var(--primary);
            border: none;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            color: white;
            cursor: pointer;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .topbar-icon {
            position: relative;
            background: none;
            border: none;
            font-size: 1.3rem;
            color: var(--dark);
            cursor: pointer;
            padding: 10px;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .topbar-icon:hover {
            background: var(--light);
        }

        .topbar-badge {
            position: absolute;
            top: 5px;
            right: 5px;
            background: var(--danger);
            color: white;
            font-size: 0.7rem;
            padding: 2px 6px;
            border-radius: 10px;
            min-width: 18px;
            text-align: center;
        }

        .topbar-user {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 15px;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
        }

        .topbar-user:hover {
            background: var(--light);
        }

        .topbar-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .topbar-username {
            font-weight: 600;
            color: var(--dark);
        }

        /* User Dropdown */
        .user-dropdown {
            position: absolute;
            top: 60px;
            right: 0;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            min-width: 220px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            z-index: 1001;
        }

        .user-dropdown.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .user-dropdown-header {
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
            text-align: center;
        }

        .user-dropdown-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.5rem;
            margin: 0 auto 10px;
        }

        .user-dropdown-name {
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .user-dropdown-email {
            font-size: 0.85rem;
            color: #666;
        }

        .user-dropdown-menu {
            padding: 10px 0;
        }

        .user-dropdown-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 20px;
            color: var(--dark);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .user-dropdown-item:hover {
            background: var(--light);
            color: var(--primary);
        }

        .user-dropdown-item i {
            width: 20px;
            text-align: center;
        }

        .user-dropdown-divider {
            height: 1px;
            background: #e0e0e0;
            margin: 10px 0;
        }

        .user-dropdown-logout {
            color: var(--danger);
        }

        /* Content Area */
        .content-wrapper {
            margin-left: var(--sidebar-width);
            margin-top: 80px;
            padding: 30px;
            min-height: calc(100vh - 80px);
        }

        /* Page Header */
        .page-header {
            margin-bottom: 30px;
        }

        .page-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 10px;
        }

        .page-breadcrumb {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #666;
            font-size: 0.9rem;
        }

        .page-breadcrumb a {
            color: var(--primary);
            text-decoration: none;
        }

        .page-breadcrumb a:hover {
            text-decoration: underline;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .topbar {
                left: 0;
                padding: 15px 20px;
            }

            .menu-toggle {
                display: block;
            }

            .topbar-search input {
                width: 200px;
            }

            .topbar-search input:focus {
                width: 250px;
            }

            .topbar-username {
                display: none;
            }

            .content-wrapper {
                margin-left: 0;
            }
        }

        @media (max-width: 576px) {
            .topbar-search {
                display: none;
            }

            .page-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Topbar -->
    <div class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>
            
            <div class="topbar-search">
                <form action="menu.php" method="GET">
                    <input type="text" name="search" placeholder="Cari menu favorit..." value="<?= $_GET['search'] ?? '' ?>">
                    <button type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
            </div>
        </div>

        <div class="topbar-right">
            <a href="cart.php" class="topbar-icon">
                <i class="fas fa-shopping-cart"></i>
                <?php if ($cart_count > 0): ?>
                    <span class="topbar-badge"><?= $cart_count ?></span>
                <?php endif; ?>
            </a>

            <button class="topbar-icon" onclick="window.location.href='notifications.php'">
                <i class="fas fa-bell"></i>
                <?php if ($notif_count > 0): ?>
                    <span class="topbar-badge"><?= $notif_count ?></span>
                <?php endif; ?>
            </button>

            <div class="topbar-user" id="userDropdownToggle">
                <div class="topbar-avatar">
                    <?= strtoupper(substr($nama, 0, 1)) ?>
                </div>
                <div class="topbar-username"><?= htmlspecialchars($nama) ?></div>
                <i class="fas fa-chevron-down" style="font-size: 0.8rem;"></i>

                <!-- User Dropdown -->
                <div class="user-dropdown" id="userDropdown">
                    <div class="user-dropdown-header">
                        <div class="user-dropdown-avatar">
                            <?= strtoupper(substr($nama, 0, 1)) ?>
                        </div>
                        <div class="user-dropdown-name"><?= htmlspecialchars($nama) ?></div>
                        <div class="user-dropdown-email"><?= htmlspecialchars($user['email']) ?></div>
                    </div>

                    <div class="user-dropdown-menu">
                        <a href="profile.php" class="user-dropdown-item">
                            <i class="fas fa-user"></i>
                            <span>Profil Saya</span>
                        </a>
                        <a href="orders.php" class="user-dropdown-item">
                            <i class="fas fa-shopping-bag"></i>
                            <span>Pesanan Saya</span>
                        </a>
                        <a href="addresses.php" class="user-dropdown-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <span>Alamat</span>
                        </a>
                        <div class="user-dropdown-divider"></div>
                        <a href="../auth/logout.php" class="user-dropdown-item user-dropdown-logout" onclick="return confirm('Yakin ingin logout?')">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // User dropdown toggle
        const userDropdownToggle = document.getElementById('userDropdownToggle');
        const userDropdown = document.getElementById('userDropdown');

        userDropdownToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            userDropdown.classList.toggle('show');
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!userDropdownToggle.contains(e.target)) {
                userDropdown.classList.remove('show');
            }
        });
    </script>
<?php
require_once '../config/koneksi.php';

$page_title = 'Dashboard';

// Get statistics
try {
    // Total orders
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $total_orders = $stmt->fetch()['count'];

    // Active orders
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE user_id = ? AND status IN ('pending', 'processing', 'delivering')");
    $stmt->execute([$_SESSION['user_id']]);
    $active_orders = $stmt->fetch()['count'];

    // Total spending
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE user_id = ? AND status = 'completed'");
    $stmt->execute([$_SESSION['user_id']]);
    $total_spending = $stmt->fetch()['total'];

    // Get recent orders
    $stmt = $pdo->prepare("
        SELECT o.*, 
               COUNT(oi.id) as items_count,
               (SELECT status FROM order_tracking WHERE order_id = o.id ORDER BY created_at DESC LIMIT 1) as current_status
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        WHERE o.user_id = ?
        GROUP BY o.id
        ORDER BY o.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $recent_orders = $stmt->fetchAll();

    // Get popular menu
    $stmt = $pdo->query("
        SELECT m.*, c.name as category_name,
               COALESCE(AVG(r.rating), 0) as avg_rating,
               COUNT(r.id) as review_count
        FROM menu m
        LEFT JOIN categories c ON m.category_id = c.id
        LEFT JOIN ratings r ON m.id = r.menu_id
        WHERE m.is_available = 1
        GROUP BY m.id
        ORDER BY m.views DESC, avg_rating DESC
        LIMIT 4
    ");
    $popular_menu = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $total_orders = $active_orders = $total_spending = 0;
    $recent_orders = $popular_menu = [];
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div class="content-wrapper">
    <!-- Page Header -->
    <div class="page-header">
        <h1 class="page-title">Dashboard</h1>
        <div class="page-breadcrumb">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </div>
    </div>

    <!-- Welcome Card -->
    <div class="card mb-4" style="background: linear-gradient(135deg, var(--primary), #e74c3c); color: white; border: none; border-radius: 20px; overflow: hidden;">
        <div class="card-body" style="padding: 40px; position: relative;">
            <div style="position: absolute; right: 20px; top: 20px; font-size: 100px; opacity: 0.1;">
                <i class="fas fa-hand-sparkles"></i>
            </div>
            <div style="position: relative; z-index: 1;">
                <h2 style="font-size: 2rem; font-weight: 700; margin-bottom: 10px;">
                    Selamat Datang, <?= htmlspecialchars($nama) ?>! 👋
                </h2>
                <p style="font-size: 1.1rem; opacity: 0.9; margin-bottom: 20px;">
                    Nikmati berbagai menu lezat khas Nusantara
                </p>
                <a href="menu.php" class="btn" style="background: white; color: var(--primary); padding: 12px 30px; border-radius: 25px; text-decoration: none; font-weight: 600; display: inline-block; transition: all 0.3s ease;">
                    <i class="fas fa-book-open"></i> Lihat Menu
                </a>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); overflow: hidden;">
                <div class="card-body" style="padding: 25px;">
                    <div style="display: flex; align-items: center; gap: 20px;">
                        <div style="width: 70px; height: 70px; background: linear-gradient(135deg, #667eea, #764ba2); border-radius: 15px; display: flex; align-items: center; justify-content: center; color: white; font-size: 2rem;">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <div>
                            <div style="font-size: 0.9rem; color: #666; margin-bottom: 5px;">Total Pesanan</div>
                            <div style="font-size: 2rem; font-weight: 700; color: var(--dark);"><?= $total_orders ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); overflow: hidden;">
                <div class="card-body" style="padding: 25px;">
                    <div style="display: flex; align-items: center; gap: 20px;">
                        <div style="width: 70px; height: 70px; background: linear-gradient(135deg, #f39c12, #e74c3c); border-radius: 15px; display: flex; align-items: center; justify-content: center; color: white; font-size: 2rem;">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div>
                            <div style="font-size: 0.9rem; color: #666; margin-bottom: 5px;">Pesanan Aktif</div>
                            <div style="font-size: 2rem; font-weight: 700; color: var(--dark);"><?= $active_orders ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); overflow: hidden;">
                <div class="card-body" style="padding: 25px;">
                    <div style="display: flex; align-items: center; gap: 20px;">
                        <div style="width: 70px; height: 70px; background: linear-gradient(135deg, #00b894, #00cec9); border-radius: 15px; display: flex; align-items: center; justify-content: center; color: white; font-size: 2rem;">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <div>
                            <div style="font-size: 0.9rem; color: #666; margin-bottom: 5px;">Total Belanja</div>
                            <div style="font-size: 1.5rem; font-weight: 700; color: var(--dark);"><?= formatRupiah($total_spending) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Recent Orders -->
        <div class="col-lg-8">
            <div class="card" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
                <div class="card-header" style="background: white; border-bottom: 1px solid #e0e0e0; padding: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <h5 style="margin: 0; font-weight: 700; color: var(--dark);">
                            <i class="fas fa-history" style="color: var(--primary);"></i> Pesanan Terbaru
                        </h5>
                        <a href="orders.php" style="color: var(--primary); text-decoration: none; font-weight: 600;">
                            Lihat Semua <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
                <div class="card-body" style="padding: 20px;">
                    <?php if (empty($recent_orders)): ?>
                        <div style="text-align: center; padding: 40px; color: #999;">
                            <i class="fas fa-inbox" style="font-size: 4rem; margin-bottom: 20px; opacity: 0.3;"></i>
                            <p>Belum ada pesanan</p>
                            <a href="menu.php" class="btn btn-primary">Mulai Pesan</a>
                        </div>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 15px;">
                            <?php foreach ($recent_orders as $order): 
                                $status_colors = [
                                    'pending' => '#f39c12',
                                    'processing' => '#3498db',
                                    'delivering' => '#9b59b6',
                                    'completed' => '#27ae60',
                                    'cancelled' => '#e74c3c'
                                ];
                                $status_bg = $status_colors[$order['status']] ?? '#999';
                            ?>
                            <div style="padding: 20px; border: 2px solid #f0f0f0; border-radius: 15px; transition: all 0.3s ease; cursor: pointer;" onclick="window.location.href='order_detail.php?id=<?= $order['id'] ?>'">
                                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                                    <div>
                                        <div style="font-weight: 700; color: var(--dark); margin-bottom: 5px;">
                                            #<?= $order['order_number'] ?>
                                        </div>
                                        <div style="font-size: 0.85rem; color: #666;">
                                            <i class="far fa-clock"></i> <?= formatDate($order['created_at']) ?>
                                        </div>
                                    </div>
                                    <span style="background: <?= $status_bg ?>; color: white; padding: 5px 15px; border-radius: 20px; font-size: 0.85rem; font-weight: 600;">
                                        <?= ucfirst($order['status']) ?>
                                    </span>
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <div style="color: #666;">
                                        <i class="fas fa-box"></i> <?= $order['items_count'] ?> item
                                    </div>
                                    <div style="font-weight: 700; color: var(--primary); font-size: 1.1rem;">
                                        <?= formatRupiah($order['total_amount']) ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Popular Menu -->
        <div class="col-lg-4">
            <div class="card" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
                <div class="card-header" style="background: white; border-bottom: 1px solid #e0e0e0; padding: 20px;">
                    <h5 style="margin: 0; font-weight: 700; color: var(--dark);">
                        <i class="fas fa-fire" style="color: var(--danger);"></i> Menu Popular
                    </h5>
                </div>
                <div class="card-body" style="padding: 20px;">
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <?php foreach ($popular_menu as $menu): ?>
                        <div style="display: flex; gap: 15px; padding: 10px; border-radius: 10px; transition: all 0.3s ease; cursor: pointer;" onclick="window.location.href='menu.php?id=<?= $menu['id'] ?>'">
                            <img src="<?= $menu['image_url'] ?? 'https://via.placeholder.com/80' ?>" 
                                 alt="<?= htmlspecialchars($menu['name']) ?>" 
                                 style="width: 80px; height: 80px; border-radius: 10px; object-fit: cover;">
                            <div style="flex: 1;">
                                <div style="font-weight: 600; color: var(--dark); margin-bottom: 5px;">
                                    <?= htmlspecialchars($menu['name']) ?>
                                </div>
                                <div style="display: flex; align-items: center; gap: 5px; margin-bottom: 5px;">
                                    <div style="color: #f39c12;">
                                        <?php for($i = 0; $i < 5; $i++): ?>
                                            <i class="fas fa-star" style="font-size: 0.8rem;"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <span style="font-size: 0.8rem; color: #666;">(<?= $menu['review_count'] ?>)</span>
                                </div>
                                <div style="font-weight: 700; color: var(--primary);">
                                    <?= formatRupiah($menu['price']) ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <a href="menu.php" class="btn btn-primary w-100 mt-3">
                        <i class="fas fa-book-open"></i> Lihat Semua Menu
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
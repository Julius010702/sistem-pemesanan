<?php
require_once '../config/koneksi.php';

$page_title = 'Keranjang Saya';

// Pastikan user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Ambil data keranjang user
$query = "
    SELECT c.id AS cart_id, 
           m.id AS menu_id,
           m.nama_menu,
           m.harga,
           m.gambar,
           c.quantity,
           (m.harga * c.quantity) AS subtotal
    FROM cart c
    INNER JOIN menu m ON c.menu_id = m.id
    WHERE c.user_id = ?
";

$stmt = $pdo->prepare($query);
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

// Hitung total harga
$total = 0;
foreach ($cart_items as $item) {
    $total += $item['subtotal'];
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div class="content-wrapper">
    <div class="page-header">
        <h1 class="page-title">Keranjang Saya</h1>
        <div class="page-breadcrumb">
            <i class="fas fa-home"></i>
            <span>Keranjang</span>
        </div>
    </div>

    <?php if (empty($cart_items)): ?>
        <div class="card text-center" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); padding: 60px;">
            <i class="fas fa-shopping-cart" style="font-size: 6rem; color: #e0e0e0; margin-bottom: 20px;"></i>
            <h4 style="color: #999;">Keranjang Anda kosong</h4>
            <p style="color: #999;">Yuk, pesan menu favorit Anda!</p>
            <a href="menu.php" class="btn btn-primary mt-3" style="padding: 12px 30px; border-radius: 25px;">
                <i class="fas fa-utensils"></i> Lihat Menu
            </a>
        </div>
    <?php else: ?>
        <div class="card" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
            <div class="card-body" style="padding: 30px;">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Menu</th>
                                <th>Harga</th>
                                <th>Jumlah</th>
                                <th>Subtotal</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cart_items as $item): ?>
                                <tr>
                                    <td style="display: flex; align-items: center; gap: 15px;">
                                        <img src="<?= $item['gambar'] ?: 'https://via.placeholder.com/80x80?text=No+Image' ?>" 
                                             alt="<?= htmlspecialchars($item['nama_menu']) ?>" 
                                             style="width: 80px; height: 80px; object-fit: cover; border-radius: 10px;">
                                        <div>
                                            <strong><?= htmlspecialchars($item['nama_menu']) ?></strong><br>
                                            <small style="color: #999;">ID #<?= $item['menu_id'] ?></small>
                                        </div>
                                    </td>
                                    <td><?= formatRupiah($item['harga']) ?></td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 5px;">
                                            <form method="POST" action="cart_update.php" style="display:inline;">
                                                <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                                <input type="hidden" name="action" value="decrease">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary">-</button>
                                            </form>
                                            <span style="width: 40px; text-align: center; display:inline-block;"><?= $item['quantity'] ?></span>
                                            <form method="POST" action="cart_update.php" style="display:inline;">
                                                <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                                <input type="hidden" name="action" value="increase">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary">+</button>
                                            </form>
                                        </div>
                                    </td>
                                    <td><strong><?= formatRupiah($item['subtotal']) ?></strong></td>
                                    <td>
                                        <form method="POST" action="cart_update.php" style="display:inline;">
                                            <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                            <input type="hidden" name="action" value="remove">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 30px; flex-wrap: wrap; gap: 15px;">
                    <a href="menu.php" class="btn btn-outline-secondary" style="border-radius: 10px;">
                        <i class="fas fa-arrow-left"></i> Lanjutkan Belanja
                    </a>
                    <div style="text-align: right;">
                        <h5 style="color: #666;">Total:</h5>
                        <h2 style="color: var(--primary); font-weight: 700;"><?= formatRupiah($total) ?></h2>
                        <a href="checkout.php" class="btn btn-primary mt-3" style="padding: 12px 30px; border-radius: 10px;">
                            <i class="fas fa-credit-card"></i> Lanjut ke Pembayaran
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>

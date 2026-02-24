<?php
require_once '../config/koneksi.php';

$page_title = 'Checkout';

// Check if cart is empty
$stmt = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
if ($stmt->fetchColumn() == 0) {
    header('Location: cart.php');
    exit;
}

// Get cart items
$stmt = $pdo->prepare("
    SELECT c.*, m.nama_menu, m.harga, m.gambar
    FROM cart c
    JOIN menu m ON c.menu_id = m.id
    WHERE c.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll();

// Calculate totals
$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['harga'] * $item['quantity'];
}

// Get user addresses
$stmt = $pdo->prepare("SELECT * FROM alamat_pengiriman WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$addresses = $stmt->fetchAll();

$biaya_pengiriman = 5000;
$total = $subtotal + $biaya_pengiriman;

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div class="content-wrapper">
    <!-- Page Header -->
    <div class="page-header">
        <h1 class="page-title">Checkout</h1>
        <div class="page-breadcrumb">
            <i class="fas fa-home"></i>
            <span>Keranjang</span>
            <i class="fas fa-chevron-right" style="font-size: 0.7rem; margin: 0 10px;"></i>
            <span>Checkout</span>
        </div>
    </div>

    <form action="process_order.php" method="POST" id="checkoutForm">
        <div class="row g-4">
            <!-- Left Column: Delivery & Payment -->
            <div class="col-lg-8">
                <!-- Delivery Method -->
                <div class="card mb-4" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
                    <div class="card-header" style="background: white; border-bottom: 2px solid #f0f0f0; padding: 25px;">
                        <h5 style="margin: 0; font-weight: 700; color: var(--dark);">
                            <i class="fas fa-shipping-fast" style="color: var(--primary);"></i> Metode Pengambilan
                        </h5>
                    </div>
                    <div class="card-body" style="padding: 25px;">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="delivery-option" onclick="selectDeliveryMethod('delivery')">
                                    <input type="radio" name="metode_pengambilan" value="delivery" id="delivery" checked>
                                    <label for="delivery" style="cursor: pointer; width: 100%; margin: 0;">
                                        <div style="padding: 20px; border: 2px solid #e0e0e0; border-radius: 12px; transition: all 0.3s ease;">
                                            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px;">
                                                <i class="fas fa-motorcycle" style="font-size: 2rem; color: var(--primary);"></i>
                                                <div>
                                                    <div style="font-weight: 700; font-size: 1.1rem; color: var(--dark);">Delivery</div>
                                                    <div style="color: #666; font-size: 0.9rem;">Diantar ke alamat Anda</div>
                                                </div>
                                            </div>
                                            <div style="color: var(--primary); font-weight: 600;">+ <?= formatRupiah($biaya_pengiriman) ?></div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="delivery-option" onclick="selectDeliveryMethod('pickup')">
                                    <input type="radio" name="metode_pengambilan" value="pickup" id="pickup">
                                    <label for="pickup" style="cursor: pointer; width: 100%; margin: 0;">
                                        <div style="padding: 20px; border: 2px solid #e0e0e0; border-radius: 12px; transition: all 0.3s ease;">
                                            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px;">
                                                <i class="fas fa-store" style="font-size: 2rem; color: var(--primary);"></i>
                                                <div>
                                                    <div style="font-weight: 700; font-size: 1.1rem; color: var(--dark);">Pickup</div>
                                                    <div style="color: #666; font-size: 0.9rem;">Ambil sendiri di resto</div>
                                                </div>
                                            </div>
                                            <div style="color: #27ae60; font-weight: 600;">Gratis</div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Delivery Address -->
                <div class="card mb-4 address-section" id="addressSection" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
                    <div class="card-header" style="background: white; border-bottom: 2px solid #f0f0f0; padding: 25px;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <h5 style="margin: 0; font-weight: 700; color: var(--dark);">
                                <i class="fas fa-map-marker-alt" style="color: var(--primary);"></i> Alamat Pengiriman
                            </h5>
                            <a href="addresses.php?redirect=checkout" class="btn btn-sm btn-outline-primary" style="border-radius: 8px;">
                                <i class="fas fa-plus"></i> Tambah Alamat
                            </a>
                        </div>
                    </div>
                    <div class="card-body" style="padding: 25px;">
                        <?php if (empty($addresses)): ?>
                            <div class="text-center" style="padding: 40px;">
                                <i class="fas fa-map-marked-alt" style="font-size: 4rem; color: #e0e0e0; margin-bottom: 20px;"></i>
                                <p style="color: #999; margin-bottom: 20px;">Belum ada alamat tersimpan</p>
                                <a href="addresses.php?redirect=checkout" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Tambah Alamat Baru
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="row g-3">
                                <?php foreach ($addresses as $index => $addr): ?>
                                    <div class="col-12">
                                        <div class="address-option">
                                            <input type="radio" name="alamat_id" value="<?= $addr['id'] ?>" id="addr<?= $addr['id'] ?>" <?= $index === 0 ? 'checked' : '' ?> required>
                                            <label for="addr<?= $addr['id'] ?>" style="cursor: pointer; width: 100%; margin: 0;">
                                                <div style="padding: 20px; border: 2px solid #e0e0e0; border-radius: 12px; transition: all 0.3s ease;">
                                                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 10px;">
                                                        <div>
                                                            <span style="background: var(--primary); color: white; padding: 3px 12px; border-radius: 15px; font-size: 0.8rem; font-weight: 600;">
                                                                <?= htmlspecialchars($addr['label']) ?>
                                                            </span>
                                                            <?php if ($addr['is_default']): ?>
                                                                <span style="background: #27ae60; color: white; padding: 3px 12px; border-radius: 15px; font-size: 0.8rem; font-weight: 600; margin-left: 5px;">
                                                                    Default
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    <div style="font-weight: 700; color: var(--dark); margin-bottom: 5px;">
                                                        <?= htmlspecialchars($addr['nama_penerima']) ?>
                                                    </div>
                                                    <div style="color: #666; margin-bottom: 5px;">
                                                        <?= htmlspecialchars($addr['no_telepon']) ?>
                                                    </div>
                                                    <div style="color: #666;">
                                                        <?= htmlspecialchars($addr['alamat_lengkap']) ?>
                                                    </div>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="card" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
                    <div class="card-header" style="background: white; border-bottom: 2px solid #f0f0f0; padding: 25px;">
                        <h5 style="margin: 0; font-weight: 700; color: var(--dark);">
                            <i class="fas fa-credit-card" style="color: var(--primary);"></i> Metode Pembayaran
                        </h5>
                    </div>
                    <div class="card-body" style="padding: 25px;">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <input type="radio" name="metode_pembayaran" value="transfer" id="transfer" checked>
                                <label for="transfer" style="cursor: pointer; width: 100%; margin: 0;">
                                    <div style="padding: 20px; border: 2px solid #e0e0e0; border-radius: 12px; text-align: center; transition: all 0.3s ease;">
                                        <i class="fas fa-university" style="font-size: 2.5rem; color: var(--primary); margin-bottom: 10px;"></i>
                                        <div style="font-weight: 600;">Transfer Bank</div>
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-4">
                                <input type="radio" name="metode_pembayaran" value="qris" id="qris">
                                <label for="qris" style="cursor: pointer; width: 100%; margin: 0;">
                                    <div style="padding: 20px; border: 2px solid #e0e0e0; border-radius: 12px; text-align: center; transition: all 0.3s ease;">
                                        <i class="fas fa-qrcode" style="font-size: 2.5rem; color: var(--primary); margin-bottom: 10px;"></i>
                                        <div style="font-weight: 600;">QRIS</div>
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-4">
                                <input type="radio" name="metode_pembayaran" value="cod" id="cod">
                                <label for="cod" style="cursor: pointer; width: 100%; margin: 0;">
                                    <div style="padding: 20px; border: 2px solid #e0e0e0; border-radius: 12px; text-align: center; transition: all 0.3s ease;">
                                        <i class="fas fa-money-bill-wave" style="font-size: 2.5rem; color: var(--primary); margin-bottom: 10px;"></i>
                                        <div style="font-weight: 600;">Cash On Delivery</div>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Order Summary -->
            <div class="col-lg-4">
                <div class="card" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); position: sticky; top: 100px;">
                    <div class="card-header" style="background: linear-gradient(135deg, var(--primary), #c0392b); color: white; padding: 25px; border-radius: 15px 15px 0 0;">
                        <h5 style="margin: 0; font-weight: 700;">
                            <i class="fas fa-receipt"></i> Ringkasan Pesanan
                        </h5>
                    </div>
                    <div class="card-body" style="padding: 25px;">
                        <!-- Order Items -->
                        <div style="max-height: 300px; overflow-y: auto; margin-bottom: 20px; padding-right: 10px;">
                            <?php foreach ($cart_items as $item): ?>
                                <div style="display: flex; gap: 15px; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid #f0f0f0;">
                                    <img src="<?= $item['gambar'] ?? 'https://via.placeholder.com/60' ?>" 
                                         alt="<?= htmlspecialchars($item['nama_menu']) ?>"
                                         style="width: 60px; height: 60px; border-radius: 8px; object-fit: cover;">
                                    <div style="flex: 1;">
                                        <div style="font-weight: 600; color: var(--dark); margin-bottom: 5px; font-size: 0.9rem;">
                                            <?= htmlspecialchars($item['nama_menu']) ?>
                                        </div>
                                        <div style="color: #666; font-size: 0.85rem;">
                                            <?= $item['quantity'] ?> x <?= formatRupiah($item['harga']) ?>
                                        </div>
                                        <div style="color: var(--primary); font-weight: 600; font-size: 0.9rem;">
                                            <?= formatRupiah($item['harga'] * $item['quantity']) ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Price Summary -->
                        <div style="margin-bottom: 20px;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                                <span style="color: #666;">Subtotal</span>
                                <span style="font-weight: 600;"><?= formatRupiah($subtotal) ?></span>
                            </div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0;">
                                <span style="color: #666;">Biaya Pengiriman</span>
                                <span id="deliveryFee" style="font-weight: 600; color: var(--primary);"><?= formatRupiah($biaya_pengiriman) ?></span>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="font-size: 1.2rem; font-weight: 700; color: var(--dark);">Total</span>
                                <span id="totalAmount" style="font-size: 1.5rem; font-weight: 700; color: var(--primary);">
                                    <?= formatRupiah($total) ?>
                                </span>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100" style="padding: 15px; border-radius: 10px; font-weight: 700; font-size: 1.1rem;">
                            <i class="fas fa-check-circle"></i> Buat Pesanan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<style>
.delivery-option label div:hover,
.address-option label div:hover,
[type="radio"]:checked + label div {
    border-color: var(--primary) !important;
    background: rgba(231, 76, 60, 0.05);
}

input[type="radio"] {
    display: none;
}
</style>

<script>
const subtotal = <?= $subtotal ?>;
const deliveryFee = <?= $biaya_pengiriman ?>;

function selectDeliveryMethod(method) {
    document.getElementById(method).checked = true;
    updateTotal();
    
    if (method === 'delivery') {
        document.getElementById('addressSection').style.display = 'block';
    } else {
        document.getElementById('addressSection').style.display = 'none';
    }
}

function updateTotal() {
    const isDelivery = document.getElementById('delivery').checked;
    const fee = isDelivery ? deliveryFee : 0;
    const total = subtotal + fee;
    
    document.getElementById('deliveryFee').textContent = formatRupiah(fee);
    document.getElementById('totalAmount').textContent = formatRupiah(total);
}

function formatRupiah(amount) {
    return 'Rp ' + amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

document.querySelectorAll('input[name="metode_pengambilan"]').forEach(radio => {
    radio.addEventListener('change', updateTotal);
});
</script>

<?php require_once 'includes/footer.php'; ?>
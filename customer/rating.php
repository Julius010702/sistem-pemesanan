<?php
require_once '../config/koneksi.php';

$page_title = 'Beri Rating';

$order_id = $_GET['id'] ?? 0;

// Get order details
$stmt = $pdo->prepare("
    SELECT p.*, k.nama_lengkap as kurir_name
    FROM pemesanan p
    LEFT JOIN kurir k ON p.kurir_id = k.id
    WHERE p.id = ? AND p.customer_id = ? AND p.status = 'selesai'
");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: orders.php');
    exit;
}

// Get order items
$stmt = $pdo->prepare("
    SELECT dp.*, m.nama_menu, m.gambar
    FROM detail_pemesanan dp
    JOIN menu m ON dp.menu_id = m.id
    WHERE dp.pemesanan_id = ?
");
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll();

// Check if already rated
$stmt = $pdo->prepare("SELECT COUNT(*) FROM rating_menu WHERE customer_id = ? AND menu_id IN (SELECT menu_id FROM detail_pemesanan WHERE pemesanan_id = ?)");
$stmt->execute([$_SESSION['user_id'], $order_id]);
$already_rated = $stmt->fetchColumn() > 0;

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div class="content-wrapper">
    <!-- Page Header -->
    <div class="page-header">
        <h1 class="page-title">Beri Rating & Ulasan</h1>
        <div class="page-breadcrumb">
            <i class="fas fa-home"></i>
            <a href="orders.php" style="color: inherit; text-decoration: none;">Pesanan</a>
            <i class="fas fa-chevron-right" style="font-size: 0.7rem; margin: 0 10px;"></i>
            <span>#<?= $order['nomor_pesanan'] ?></span>
        </div>
    </div>

    <?php if ($already_rated): ?>
        <div class="alert alert-info" style="border-radius: 12px; border: none; box-shadow: 0 3px 15px rgba(52, 152, 219, 0.2);">
            <i class="fas fa-info-circle"></i> Anda sudah memberikan rating untuk pesanan ini. Rating dapat diperbarui.
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Left Column: Rating Form -->
        <div class="col-lg-8">
            <form id="ratingForm">
                <input type="hidden" name="order_id" value="<?= $order_id ?>">

                <!-- Rate Menu Items -->
                <div class="card mb-4" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
                    <div class="card-header" style="background: white; border-bottom: 2px solid #f0f0f0; padding: 25px;">
                        <h5 style="margin: 0; font-weight: 700; color: var(--dark);">
                            <i class="fas fa-utensils" style="color: var(--primary);"></i> Rating Menu
                        </h5>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <?php foreach ($order_items as $index => $item): ?>
                            <div style="padding: 25px; <?= $index < count($order_items) - 1 ? 'border-bottom: 1px solid #f0f0f0;' : '' ?>">
                                <div style="display: flex; gap: 20px; margin-bottom: 20px;">
                                    <img src="<?= $item['gambar'] ?? 'https://via.placeholder.com/80' ?>" 
                                         alt="<?= htmlspecialchars($item['nama_menu']) ?>"
                                         style="width: 80px; height: 80px; border-radius: 12px; object-fit: cover;">
                                    <div style="flex: 1;">
                                        <h6 style="font-weight: 700; color: var(--dark); margin-bottom: 5px;">
                                            <?= htmlspecialchars($item['nama_menu']) ?>
                                        </h6>
                                        <div style="color: #666;">
                                            <?= $item['quantity'] ?> x <?= formatRupiah($item['harga']) ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Star Rating -->
                                <div class="mb-3">
                                    <label style="font-weight: 600; color: var(--dark); margin-bottom: 10px; display: block;">
                                        Berikan Rating
                                    </label>
                                    <div class="star-rating" data-menu-id="<?= $item['menu_id'] ?>">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star star" data-rating="<?= $i ?>" style="font-size: 2rem; color: #ddd; cursor: pointer; margin-right: 8px; transition: all 0.2s;"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <input type="hidden" name="ratings[<?= $item['menu_id'] ?>]" class="rating-input" value="0">
                                </div>

                                <!-- Comment -->
                                <div>
                                    <label style="font-weight: 600; color: var(--dark); margin-bottom: 10px; display: block;">
                                        Ulasan (Opsional)
                                    </label>
                                    <textarea name="comments[<?= $item['menu_id'] ?>]" 
                                              class="form-control" 
                                              rows="3" 
                                              placeholder="Ceritakan pengalaman Anda dengan menu ini..."
                                              style="border-radius: 10px; padding: 12px; border: 2px solid #e0e0e0;"></textarea>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Rate Kurir -->
                <?php if ($order['kurir_id']): ?>
                    <div class="card mb-4" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
                        <div class="card-header" style="background: white; border-bottom: 2px solid #f0f0f0; padding: 25px;">
                            <h5 style="margin: 0; font-weight: 700; color: var(--dark);">
                                <i class="fas fa-motorcycle" style="color: var(--primary);"></i> Rating Kurir
                            </h5>
                        </div>
                        <div class="card-body" style="padding: 25px;">
                            <div style="display: flex; gap: 20px; margin-bottom: 20px;">
                                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--primary), #c0392b); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 2rem;">
                                    <i class="fas fa-user-circle"></i>
                                </div>
                                <div>
                                    <div style="font-weight: 700; font-size: 1.1rem; color: var(--dark); margin-bottom: 5px;">
                                        <?= htmlspecialchars($order['kurir_name']) ?>
                                    </div>
                                    <div style="color: #666;">Kurir Pengiriman</div>
                                </div>
                            </div>

                            <!-- Star Rating -->
                            <div class="mb-3">
                                <label style="font-weight: 600; color: var(--dark); margin-bottom: 10px; display: block;">
                                    Berikan Rating
                                </label>
                                <div class="star-rating" data-menu-id="kurir">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star star" data-rating="<?= $i ?>" style="font-size: 2rem; color: #ddd; cursor: pointer; margin-right: 8px; transition: all 0.2s;"></i>
                                    <?php endfor; ?>
                                </div>
                                <input type="hidden" name="kurir_rating" class="rating-input" value="0">
                            </div>

                            <!-- Comment -->
                            <div>
                                <label style="font-weight: 600; color: var(--dark); margin-bottom: 10px; display: block;">
                                    Ulasan (Opsional)
                                </label>
                                <textarea name="kurir_comment" 
                                          class="form-control" 
                                          rows="3" 
                                          placeholder="Bagaimana pelayanan kurir kami?"
                                          style="border-radius: 10px; padding: 12px; border: 2px solid #e0e0e0;"></textarea>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Submit Button -->
                <div class="card" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
                    <div class="card-body" style="padding: 25px; text-align: center;">
                        <button type="submit" class="btn btn-primary" style="padding: 15px 60px; border-radius: 10px; font-weight: 700; font-size: 1.1rem;">
                            <i class="fas fa-paper-plane"></i> Kirim Rating
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Right Column: Order Info -->
        <div class="col-lg-4">
            <div class="card" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); position: sticky; top: 100px;">
                <div class="card-header" style="background: linear-gradient(135deg, var(--primary), #c0392b); color: white; padding: 25px; border-radius: 15px 15px 0 0;">
                    <h5 style="margin: 0; font-weight: 700;">
                        <i class="fas fa-receipt"></i> Info Pesanan
                    </h5>
                </div>
                <div class="card-body" style="padding: 25px;">
                    <div style="margin-bottom: 20px;">
                        <div style="font-size: 0.85rem; color: #666; margin-bottom: 5px;">Nomor Pesanan</div>
                        <div style="font-weight: 700; color: var(--dark); font-size: 1.1rem;">
                            #<?= $order['nomor_pesanan'] ?>
                        </div>
                    </div>

                    <div style="margin-bottom: 20px;">
                        <div style="font-size: 0.85rem; color: #666; margin-bottom: 5px;">Tanggal Pesanan</div>
                        <div style="font-weight: 600; color: var(--dark);">
                            <?= date('d M Y, H:i', strtotime($order['created_at'])) ?>
                        </div>
                    </div>

                    <div style="margin-bottom: 20px;">
                        <div style="font-size: 0.85rem; color: #666; margin-bottom: 5px;">Total Pembayaran</div>
                        <div style="font-weight: 700; color: var(--primary); font-size: 1.3rem;">
                            <?= formatRupiah($order['total_harga']) ?>
                        </div>
                    </div>

                    <div style="background: #f8f9fa; padding: 15px; border-radius: 10px; text-align: center;">
                        <i class="fas fa-info-circle" style="color: #3498db; margin-bottom: 10px; font-size: 2rem;"></i>
                        <p style="color: #666; margin: 0; font-size: 0.9rem; line-height: 1.5;">
                            Rating Anda sangat membantu kami untuk terus meningkatkan kualitas layanan
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.star:hover,
.star.active {
    color: #f39c12 !important;
    transform: scale(1.2);
}

.form-control:focus {
    border-color: var(--primary) !important;
    box-shadow: 0 0 0 0.2rem rgba(231, 76, 60, 0.25) !important;
}
</style>

<script>
// Star rating functionality
document.querySelectorAll('.star-rating').forEach(ratingContainer => {
    const stars = ratingContainer.querySelectorAll('.star');
    const input = ratingContainer.parentElement.querySelector('.rating-input');
    
    stars.forEach(star => {
        star.addEventListener('click', function() {
            const rating = this.dataset.rating;
            input.value = rating;
            
            // Update star appearance
            stars.forEach(s => {
                if (s.dataset.rating <= rating) {
                    s.classList.add('active');
                } else {
                    s.classList.remove('active');
                }
            });
        });

        star.addEventListener('mouseenter', function() {
            const rating = this.dataset.rating;
            stars.forEach(s => {
                if (s.dataset.rating <= rating) {
                    s.style.color = '#f39c12';
                } else {
                    s.style.color = '#ddd';
                }
            });
        });
    });

    ratingContainer.addEventListener('mouseleave', function() {
        const currentRating = input.value;
        stars.forEach(s => {
            if (s.dataset.rating <= currentRating) {
                s.style.color = '#f39c12';
            } else {
                s.style.color = '#ddd';
            }
        });
    });
});

// Form submission
document.getElementById('ratingForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalHTML = submitBtn.innerHTML;
    
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';

    fetch('ajax/submit_rating.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            const successDiv = document.createElement('div');
            successDiv.className = 'alert alert-success';
            successDiv.style.borderRadius = '12px';
            successDiv.style.border = 'none';
            successDiv.style.boxShadow = '0 3px 15px rgba(39, 174, 96, 0.2)';
            successDiv.innerHTML = `
                <div style="text-align: center; padding: 20px;">
                    <i class="fas fa-check-circle" style="font-size: 4rem; color: #27ae60; margin-bottom: 20px;"></i>
                    <h4 style="margin-bottom: 10px;">${data.message}</h4>
                    <p style="margin-bottom: 20px;">Terima kasih atas feedback Anda!</p>
                    <a href="orders.php" class="btn btn-primary">Kembali ke Pesanan</a>
                </div>
            `;
            
            document.querySelector('.content-wrapper').innerHTML = '';
            document.querySelector('.content-wrapper').appendChild(successDiv);
        } else {
            alert(data.message || 'Gagal mengirim rating');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalHTML;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Terjadi kesalahan');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalHTML;
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
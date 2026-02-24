<?php
require_once '../config/koneksi.php';

$page_title = 'Menu';

// Get categories
$stmt = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori");
$categories = $stmt->fetchAll();

// Get filter parameters
$kategori_filter = $_GET['kategori'] ?? '';
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'popular';

// Build query
$query = "SELECT m.*, k.nama_kategori,
          COALESCE(AVG(r.rating), 0) as avg_rating,
          COUNT(r.id) as review_count
          FROM menu m
          LEFT JOIN kategori k ON m.kategori_id = k.id
          LEFT JOIN rating_menu r ON m.id = r.menu_id
          WHERE m.status = 'tersedia'";

$params = [];

if ($kategori_filter) {
    $query .= " AND m.kategori_id = ?";
    $params[] = $kategori_filter;
}

if ($search) {
    $query .= " AND (m.nama_menu LIKE ? OR m.deskripsi LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " GROUP BY m.id";

// Add sorting
switch ($sort) {
    case 'price_low':
        $query .= " ORDER BY m.harga ASC";
        break;
    case 'price_high':
        $query .= " ORDER BY m.harga DESC";
        break;
    case 'rating':
        $query .= " ORDER BY avg_rating DESC";
        break;
    default: // popular
        $query .= " ORDER BY review_count DESC, avg_rating DESC";
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$menu_items = $stmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div class="content-wrapper">
    <!-- Page Header -->
    <div class="page-header">
        <h1 class="page-title">Menu Kami</h1>
        <div class="page-breadcrumb">
            <i class="fas fa-home"></i>
            <span>Menu</span>
        </div>
    </div>

    <!-- Search & Filter Section -->
    <div class="card mb-4" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
        <div class="card-body" style="padding: 25px;">
            <form method="GET" action="" id="filterForm">
                <div class="row g-3">
                    <!-- Search -->
                    <div class="col-md-4">
                        <div class="input-group">
                            <span class="input-group-text" style="background: #f8f9fa; border: 1px solid #e0e0e0; border-radius: 10px 0 0 10px;">
                                <i class="fas fa-search"></i>
                            </span>
                            <input type="text" name="search" class="form-control" placeholder="Cari menu..." 
                                   value="<?= htmlspecialchars($search) ?>"
                                   style="border: 1px solid #e0e0e0; border-left: none; border-radius: 0 10px 10px 0;">
                        </div>
                    </div>

                    <!-- Category Filter -->
                    <div class="col-md-3">
                        <select name="kategori" class="form-select" style="border: 1px solid #e0e0e0; border-radius: 10px;">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $kategori_filter == $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Sort -->
                    <div class="col-md-3">
                        <select name="sort" class="form-select" style="border: 1px solid #e0e0e0; border-radius: 10px;">
                            <option value="popular" <?= $sort == 'popular' ? 'selected' : '' ?>>Paling Populer</option>
                            <option value="rating" <?= $sort == 'rating' ? 'selected' : '' ?>>Rating Tertinggi</option>
                            <option value="price_low" <?= $sort == 'price_low' ? 'selected' : '' ?>>Harga Terendah</option>
                            <option value="price_high" <?= $sort == 'price_high' ? 'selected' : '' ?>>Harga Tertinggi</option>
                        </select>
                    </div>

                    <!-- Submit Button -->
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100" style="border-radius: 10px; padding: 10px;">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Menu Grid -->
    <?php if (empty($menu_items)): ?>
        <div class="card" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
            <div class="card-body text-center" style="padding: 60px;">
                <i class="fas fa-utensils" style="font-size: 5rem; color: #e0e0e0; margin-bottom: 20px;"></i>
                <h4 style="color: #999;">Menu tidak ditemukan</h4>
                <p style="color: #999;">Coba ubah filter pencarian Anda</p>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($menu_items as $menu): ?>
                <div class="col-md-4 col-lg-3">
                    <div class="card menu-card" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); overflow: hidden; transition: all 0.3s ease; cursor: pointer; height: 100%;">
                        <!-- Menu Image -->
                        <div style="position: relative; overflow: hidden; height: 200px;">
                            <img src="<?= $menu['gambar'] ?? 'https://via.placeholder.com/300x200?text=No+Image' ?>" 
                                 alt="<?= htmlspecialchars($menu['nama_menu']) ?>" 
                                 style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s ease;">
                            
                            <!-- Category Badge -->
                            <span style="position: absolute; top: 15px; left: 15px; background: white; color: var(--primary); padding: 5px 15px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                                <?= htmlspecialchars($menu['nama_kategori']) ?>
                            </span>

                            <!-- Rating Badge -->
                            <?php if ($menu['review_count'] > 0): ?>
                                <div style="position: absolute; top: 15px; right: 15px; background: rgba(0,0,0,0.7); color: white; padding: 5px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; gap: 5px;">
                                    <i class="fas fa-star" style="color: #f39c12;"></i>
                                    <?= number_format($menu['avg_rating'], 1) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Menu Info -->
                        <div class="card-body" style="padding: 20px;">
                            <h5 style="font-weight: 700; color: var(--dark); margin-bottom: 10px; font-size: 1.1rem;">
                                <?= htmlspecialchars($menu['nama_menu']) ?>
                            </h5>
                            
                            <p style="color: #666; font-size: 0.9rem; margin-bottom: 15px; line-height: 1.5;">
                                <?= strlen($menu['deskripsi']) > 80 ? substr(htmlspecialchars($menu['deskripsi']), 0, 80) . '...' : htmlspecialchars($menu['deskripsi']) ?>
                            </p>

                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                                <div style="font-size: 1.5rem; font-weight: 700; color: var(--primary);">
                                    <?= formatRupiah($menu['harga']) ?>
                                </div>
                                <div style="font-size: 0.85rem; color: #999;">
                                    <i class="fas fa-comments"></i> <?= $menu['review_count'] ?> ulasan
                                </div>
                            </div>

                            <!-- Add to Cart Button -->
                            <button onclick="addToCart(<?= $menu['id'] ?>)" 
                                    class="btn btn-primary w-100" 
                                    style="border-radius: 10px; padding: 12px; font-weight: 600; display: flex; align-items: center; justify-content: center; gap: 10px;">
                                <i class="fas fa-cart-plus"></i> Tambah ke Keranjang
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.menu-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.15) !important;
}

.menu-card:hover img {
    transform: scale(1.1);
}

.form-select:focus,
.form-control:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 0.2rem rgba(231, 76, 60, 0.25);
}
</style>

<script>
// Auto submit form on select change
document.querySelectorAll('#filterForm select').forEach(select => {
    select.addEventListener('change', function() {
        document.getElementById('filterForm').submit();
    });
});

function addToCart(menuId) {
    const button = event.target.closest('button');
    const originalHTML = button.innerHTML;
    
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menambahkan...';

    fetch('ajax/add_to_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `menu_id=${menuId}&quantity=1`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            button.innerHTML = '<i class="fas fa-check"></i> Ditambahkan!';
            button.style.background = '#27ae60';
            
            // Update cart counter if exists
            const cartCounter = document.querySelector('.cart-counter');
            if (cartCounter) {
                cartCounter.textContent = data.cart_count;
            }
            
            setTimeout(() => {
                button.innerHTML = originalHTML;
                button.style.background = '';
                button.disabled = false;
            }, 2000);
        } else {
            alert(data.message || 'Gagal menambahkan ke keranjang');
            button.innerHTML = originalHTML;
            button.disabled = false;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Terjadi kesalahan');
        button.innerHTML = originalHTML;
        button.disabled = false;
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
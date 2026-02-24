<?php
require_once '../../config/koneksi.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$menu_id = $_POST['menu_id'] ?? 0;
$quantity = $_POST['quantity'] ?? 1;

if (!$menu_id || $quantity < 1) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
    exit;
}

try {
    // Check if menu exists and available
    $stmt = $pdo->prepare("SELECT * FROM menu WHERE id = ? AND status = 'tersedia'");
    $stmt->execute([$menu_id]);
    $menu = $stmt->fetch();

    if (!$menu) {
        echo json_encode(['success' => false, 'message' => 'Menu tidak tersedia']);
        exit;
    }

    // Check if item already in cart
    $stmt = $pdo->prepare("SELECT * FROM cart WHERE user_id = ? AND menu_id = ?");
    $stmt->execute([$_SESSION['user_id'], $menu_id]);
    $existing = $stmt->fetch();

    if ($existing) {
        // Update quantity
        $new_quantity = $existing['quantity'] + $quantity;
        $stmt = $pdo->prepare("UPDATE cart SET quantity = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$new_quantity, $existing['id']]);
    } else {
        // Insert new item
        $stmt = $pdo->prepare("INSERT INTO cart (user_id, menu_id, quantity) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $menu_id, $quantity]);
    }

    // Get cart count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $cart_count = $stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'message' => 'Item berhasil ditambahkan ke keranjang',
        'cart_count' => $cart_count
    ]);

} catch (PDOException $e) {
    error_log("Add to cart error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem']);
}
?>
<?php
require_once '../config/koneksi.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$cart_id = $_POST['cart_id'] ?? null;
$action = $_POST['action'] ?? '';

if (!$cart_id || !$action) {
    header('Location: cart.php');
    exit;
}

switch ($action) {
    case 'increase':
        $pdo->prepare("UPDATE cart SET quantity = quantity + 1 WHERE id = ? AND user_id = ?")
            ->execute([$cart_id, $user_id]);
        break;
    case 'decrease':
        $pdo->prepare("UPDATE cart SET quantity = GREATEST(quantity - 1, 1) WHERE id = ? AND user_id = ?")
            ->execute([$cart_id, $user_id]);
        break;
    case 'remove':
        $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?")
            ->execute([$cart_id, $user_id]);
        break;
}

header('Location: cart.php');
exit;

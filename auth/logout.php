<?php
require_once '../config/koneksi.php';

// Pastikan user sudah login
if (isset($_SESSION['user_id'])) {
    // Log aktivitas logout
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, 'logout', 'User logged out', ?)");
        $stmt->execute([$_SESSION['user_id'], $_SERVER['REMOTE_ADDR']]);
    } catch (PDOException $e) {
        // Silent fail - jangan ganggu proses logout
        error_log("Logout log error: " . $e->getMessage());
    }
}

// Simpan pesan sukses sebelum destroy session
$logout_message = "Anda telah berhasil logout. Terima kasih telah menggunakan layanan kami!";

// Hapus semua variabel session
$_SESSION = array();

// Hapus cookie session jika ada
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

// Hancurkan session
session_destroy();

// Start session baru untuk flash message
session_start();
$_SESSION['logout_success'] = $logout_message;

// Redirect ke halaman login
header('Location: login.php');
exit();
?>
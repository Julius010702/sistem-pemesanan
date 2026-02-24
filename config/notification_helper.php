<?php
/**
 * Notification Helper Functions
 * Restoran Nusantara - Sistem Pemesanan Online
 * 
 * This file contains functions for managing notifications
 */

if (!defined('DB_ACCESSED')) {
    require_once 'koneksi.php';
}

/**
 * Create a new notification
 * 
 * @param int $userId User ID to receive notification
 * @param string $type Notification type
 * @param string $title Notification title
 * @param string $message Notification message
 * @param int|null $orderId Related order ID (optional)
 * @return bool Success status
 */
function createNotification($userId, $type, $title, $message, $orderId = null) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifikasi (user_id, tipe, judul, pesan, pemesanan_id, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        
        return $stmt->execute([$userId, $type, $title, $message, $orderId]);
    } catch (PDOException $e) {
        error_log("Notification Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Send notification to multiple users
 * 
 * @param array $userIds Array of user IDs
 * @param string $type Notification type
 * @param string $title Notification title
 * @param string $message Notification message
 * @param int|null $orderId Related order ID (optional)
 * @return int Number of notifications sent
 */
function sendBulkNotification($userIds, $type, $title, $message, $orderId = null) {
    $count = 0;
    foreach ($userIds as $userId) {
        if (createNotification($userId, $type, $title, $message, $orderId)) {
            $count++;
        }
    }
    return $count;
}

/**
 * Mark notification as read
 * 
 * @param int $notificationId Notification ID
 * @return bool Success status
 */
function markNotificationAsRead($notificationId) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            UPDATE notifikasi 
            SET is_read = 1, read_at = NOW() 
            WHERE id = ?
        ");
        
        return $stmt->execute([$notificationId]);
    } catch (PDOException $e) {
        error_log("Mark Read Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Mark all notifications as read for a user
 * 
 * @param int $userId User ID
 * @return bool Success status
 */
function markAllNotificationsAsRead($userId) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            UPDATE notifikasi 
            SET is_read = 1, read_at = NOW() 
            WHERE user_id = ? AND is_read = 0
        ");
        
        return $stmt->execute([$userId]);
    } catch (PDOException $e) {
        error_log("Mark All Read Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get unread notification count
 * 
 * @param int $userId User ID
 * @return int Unread count
 */
function getUnreadNotificationCount($userId) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM notifikasi 
            WHERE user_id = ? AND is_read = 0
        ");
        $stmt->execute([$userId]);
        $result = $stmt->fetch();
        
        return (int) $result['count'];
    } catch (PDOException $e) {
        error_log("Get Unread Count Error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get user notifications
 * 
 * @param int $userId User ID
 * @param int $limit Limit (default: 50)
 * @param int $offset Offset (default: 0)
 * @return array Notifications
 */
function getUserNotifications($userId, $limit = 50, $offset = 0) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM notifikasi 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$userId, $limit, $offset]);
        
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get Notifications Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Delete old notifications
 * 
 * @param int $days Delete notifications older than X days
 * @return int Number of deleted notifications
 */
function deleteOldNotifications($days = 30) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            DELETE FROM notifikasi 
            WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
            AND is_read = 1
        ");
        $stmt->execute([$days]);
        
        return $stmt->rowCount();
    } catch (PDOException $e) {
        error_log("Delete Old Notifications Error: " . $e->getMessage());
        return 0;
    }
}

// ==========================================
// ORDER RELATED NOTIFICATION FUNCTIONS
// ==========================================

/**
 * Notify new order to admin
 * 
 * @param int $orderId Order ID
 * @param string $orderNumber Order number
 * @return bool Success status
 */
function notifyNewOrder($orderId, $orderNumber) {
    global $pdo;
    
    // Get all admin users
    $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'admin'");
    $stmt->execute();
    $admins = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $title = "Pesanan Baru";
    $message = "Pesanan baru #{$orderNumber} telah masuk dan menunggu konfirmasi.";
    
    return sendBulkNotification($admins, 'pesanan_baru', $title, $message, $orderId);
}

/**
 * Notify payment received to admin
 * 
 * @param int $orderId Order ID
 * @param string $orderNumber Order number
 * @return bool Success status
 */
function notifyPaymentReceived($orderId, $orderNumber) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'admin'");
    $stmt->execute();
    $admins = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $title = "Pembayaran Diterima";
    $message = "Bukti pembayaran untuk pesanan #{$orderNumber} telah diunggah dan menunggu verifikasi.";
    
    return sendBulkNotification($admins, 'pembayaran_diterima', $title, $message, $orderId);
}

/**
 * Notify payment confirmed to customer
 * 
 * @param int $customerId Customer ID
 * @param int $orderId Order ID
 * @param string $orderNumber Order number
 * @return bool Success status
 */
function notifyPaymentConfirmed($customerId, $orderId, $orderNumber) {
    $title = "Pembayaran Dikonfirmasi";
    $message = "Pembayaran Anda untuk pesanan #{$orderNumber} telah dikonfirmasi. Pesanan sedang diproses.";
    
    return createNotification($customerId, 'pembayaran_dikonfirmasi', $title, $message, $orderId);
}

/**
 * Notify payment rejected to customer
 * 
 * @param int $customerId Customer ID
 * @param int $orderId Order ID
 * @param string $orderNumber Order number
 * @param string $reason Rejection reason
 * @return bool Success status
 */
function notifyPaymentRejected($customerId, $orderId, $orderNumber, $reason = '') {
    $title = "Pembayaran Ditolak";
    $message = "Pembayaran Anda untuk pesanan #{$orderNumber} ditolak. " . 
               ($reason ? "Alasan: {$reason}. " : "") . 
               "Silakan upload ulang bukti pembayaran yang valid.";
    
    return createNotification($customerId, 'pembayaran_ditolak', $title, $message, $orderId);
}

/**
 * Notify order confirmed to customer
 * 
 * @param int $customerId Customer ID
 * @param int $orderId Order ID
 * @param string $orderNumber Order number
 * @return bool Success status
 */
function notifyOrderConfirmed($customerId, $orderId, $orderNumber) {
    $title = "Pesanan Dikonfirmasi";
    $message = "Pesanan #{$orderNumber} telah dikonfirmasi dan sedang diproses.";
    
    return createNotification($customerId, 'pesanan_dikonfirmasi', $title, $message, $orderId);
}

/**
 * Notify order is being processed
 * 
 * @param int $customerId Customer ID
 * @param int $orderId Order ID
 * @param string $orderNumber Order number
 * @return bool Success status
 */
function notifyOrderProcessing($customerId, $orderId, $orderNumber) {
    $title = "Pesanan Diproses";
    $message = "Pesanan #{$orderNumber} sedang diproses oleh dapur. Mohon tunggu sebentar.";
    
    return createNotification($customerId, 'pesanan_diproses', $title, $message, $orderId);
}

/**
 * Notify order ready for pickup
 * 
 * @param int $customerId Customer ID
 * @param int $orderId Order ID
 * @param string $orderNumber Order number
 * @return bool Success status
 */
function notifyOrderReadyPickup($customerId, $orderId, $orderNumber) {
    $title = "Pesanan Siap Diambil";
    $message = "Pesanan #{$orderNumber} sudah siap dan menunggu untuk diambil atau dikirim.";
    
    return createNotification($customerId, 'pesanan_siap_pickup', $title, $message, $orderId);
}

/**
 * Notify order dispatched
 * 
 * @param int $customerId Customer ID
 * @param int $orderId Order ID
 * @param string $orderNumber Order number
 * @param string $courierName Courier name
 * @return bool Success status
 */
function notifyOrderDispatched($customerId, $orderId, $orderNumber, $courierName) {
    $title = "Pesanan Dikirim";
    $message = "Pesanan #{$orderNumber} sedang dalam perjalanan diantar oleh {$courierName}. Anda dapat melacak pesanan Anda secara real-time.";
    
    return createNotification($customerId, 'pesanan_dikirim', $title, $message, $orderId);
}

/**
 * Notify courier on the way
 * 
 * @param int $customerId Customer ID
 * @param int $orderId Order ID
 * @param string $orderNumber Order number
 * @param int $estimatedMinutes Estimated delivery time in minutes
 * @return bool Success status
 */
function notifyCourierOnTheWay($customerId, $orderId, $orderNumber, $estimatedMinutes = 30) {
    $title = "Kurir Dalam Perjalanan";
    $message = "Kurir sedang dalam perjalanan menuju lokasi Anda. Estimasi tiba dalam {$estimatedMinutes} menit.";
    
    return createNotification($customerId, 'kurir_dalam_perjalanan', $title, $message, $orderId);
}

/**
 * Notify order completed
 * 
 * @param int $customerId Customer ID
 * @param int $orderId Order ID
 * @param string $orderNumber Order number
 * @return bool Success status
 */
function notifyOrderCompleted($customerId, $orderId, $orderNumber) {
    $title = "Pesanan Selesai";
    $message = "Pesanan #{$orderNumber} telah selesai. Terima kasih telah memesan! Jangan lupa berikan rating dan review.";
    
    return createNotification($customerId, 'pesanan_selesai', $title, $message, $orderId);
}

/**
 * Notify order cancelled
 * 
 * @param int $customerId Customer ID
 * @param int $orderId Order ID
 * @param string $orderNumber Order number
 * @param string $reason Cancellation reason
 * @return bool Success status
 */
function notifyOrderCancelled($customerId, $orderId, $orderNumber, $reason = '') {
    $title = "Pesanan Dibatalkan";
    $message = "Pesanan #{$orderNumber} telah dibatalkan. " . 
               ($reason ? "Alasan: {$reason}" : "");
    
    return createNotification($customerId, 'pesanan_dibatalkan', $title, $message, $orderId);
}

/**
 * Notify delivery update
 * 
 * @param int $customerId Customer ID
 * @param int $orderId Order ID
 * @param string $orderNumber Order number
 * @param string $updateMessage Update message
 * @return bool Success status
 */
function notifyDeliveryUpdate($customerId, $orderId, $orderNumber, $updateMessage) {
    $title = "Update Pengiriman";
    $message = "Pesanan #{$orderNumber}: {$updateMessage}";
    
    return createNotification($customerId, 'pengiriman_update', $title, $message, $orderId);
}

// ==========================================
// COURIER NOTIFICATION FUNCTIONS
// ==========================================

/**
 * Notify courier of new delivery assignment
 * 
 * @param int $courierId Courier ID
 * @param int $orderId Order ID
 * @param string $orderNumber Order number
 * @param string $customerName Customer name
 * @param string $address Delivery address
 * @return bool Success status
 */
function notifyCourierNewDelivery($courierId, $orderId, $orderNumber, $customerName, $address) {
    global $pdo;
    
    // Get courier's user_id
    $stmt = $pdo->prepare("SELECT user_id FROM kurir WHERE id = ?");
    $stmt->execute([$courierId]);
    $courier = $stmt->fetch();
    
    if (!$courier) {
        return false;
    }
    
    $title = "Pengiriman Baru";
    $message = "Anda mendapat pengiriman baru untuk pesanan #{$orderNumber}. " .
               "Customer: {$customerName}. " .
               "Alamat: {$address}";
    
    return createNotification($courier['user_id'], 'pesanan_baru', $title, $message, $orderId);
}

// ==========================================
// SYSTEM NOTIFICATION FUNCTIONS
// ==========================================

/**
 * Send system notification to all users
 * 
 * @param string $title Notification title
 * @param string $message Notification message
 * @param string $role Target role (optional: 'all', 'customer', 'admin', 'kurir')
 * @return int Number of notifications sent
 */
function sendSystemNotification($title, $message, $role = 'all') {
    global $pdo;
    
    $query = "SELECT id FROM users";
    if ($role !== 'all') {
        $query .= " WHERE role = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$role]);
    } else {
        $stmt = $pdo->query($query);
    }
    
    $userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    return sendBulkNotification($userIds, 'sistem', $title, $message);
}

/**
 * Send promo notification to customers
 * 
 * @param string $title Promo title
 * @param string $message Promo message
 * @return int Number of notifications sent
 */
function sendPromoNotification($title, $message) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'customer'");
    $stmt->execute();
    $customers = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    return sendBulkNotification($customers, 'promo', $title, $message);
}

// ==========================================
// NOTIFICATION TEMPLATES
// ==========================================

/**
 * Get notification icon based on type
 * 
 * @param string $type Notification type
 * @return string Icon class
 */
function getNotificationIcon($type) {
    $icons = [
        'pesanan_baru' => 'fa-shopping-bag',
        'pembayaran_diterima' => 'fa-credit-card',
        'pembayaran_dikonfirmasi' => 'fa-check-circle',
        'pembayaran_ditolak' => 'fa-times-circle',
        'pesanan_dikonfirmasi' => 'fa-check',
        'pesanan_diproses' => 'fa-cog',
        'pesanan_siap_pickup' => 'fa-box',
        'pesanan_dikirim' => 'fa-truck',
        'kurir_dalam_perjalanan' => 'fa-motorcycle',
        'pesanan_selesai' => 'fa-check-double',
        'pesanan_dibatalkan' => 'fa-ban',
        'pengiriman_update' => 'fa-info-circle',
        'sistem' => 'fa-server',
        'promo' => 'fa-gift'
    ];
    
    return $icons[$type] ?? 'fa-bell';
}

/**
 * Get notification color based on type
 * 
 * @param string $type Notification type
 * @return string Color class
 */
function getNotificationColor($type) {
    $colors = [
        'pesanan_baru' => 'primary',
        'pembayaran_diterima' => 'info',
        'pembayaran_dikonfirmasi' => 'success',
        'pembayaran_ditolak' => 'danger',
        'pesanan_dikonfirmasi' => 'success',
        'pesanan_diproses' => 'warning',
        'pesanan_siap_pickup' => 'info',
        'pesanan_dikirim' => 'primary',
        'kurir_dalam_perjalanan' => 'info',
        'pesanan_selesai' => 'success',
        'pesanan_dibatalkan' => 'danger',
        'pengiriman_update' => 'info',
        'sistem' => 'secondary',
        'promo' => 'success'
    ];
    
    return $colors[$type] ?? 'secondary';
}

/**
 * Format notification time
 * 
 * @param string $datetime Datetime string
 * @return string Formatted time
 */
function formatNotificationTime($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;
    
    if ($diff < 60) {
        return 'Baru saja';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . ' menit yang lalu';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' jam yang lalu';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' hari yang lalu';
    } else {
        return date('d/m/Y H:i', $time);
    }
}

// Ready to use!
?>
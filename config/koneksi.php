<?php
/**
 * Database Connection Configuration
 * Restoran Nusantara - Sistem Pemesanan Online
 * 
 * This file handles database connection using PDO
 * with proper error handling and security measures
 */

// Prevent direct access
if (!defined('DB_ACCESSED')) {
    define('DB_ACCESSED', true);
}

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'sistem_pemesanan');
define('DB_USER', 'root');  // Changed to root for Laragon
define('DB_PASS', '');  // Empty password for Laragon default
define('DB_CHARSET', 'utf8mb4');

// Application Configuration
define('APP_NAME', 'Restoran Nusantara');
define('APP_URL', 'http://localhost/projek_rpl');
define('APP_TIMEZONE', 'Asia/Makassar');

// Set timezone
date_default_timezone_set(APP_TIMEZONE);

// Error Reporting (Development mode)
// Set to 0 in production
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Session Configuration - Must be set BEFORE session_start()
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
    session_start();
}

/**
 * Database Connection Class
 */
class Database {
    private static $instance = null;
    private $pdo;
    
    /**
     * Private constructor to prevent direct instantiation
     */
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET,
                PDO::ATTR_PERSISTENT         => false
            ];
            
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            
        } catch (PDOException $e) {
            $this->handleConnectionError($e);
        }
    }
    
    /**
     * Get database instance (Singleton pattern)
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Get PDO connection
     */
    public function getConnection() {
        return $this->pdo;
    }
    
    /**
     * Prevent cloning of instance
     */
    private function __clone() {}
    
    /**
     * Prevent unserialization of instance
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
    
    /**
     * Handle connection errors
     */
    private function handleConnectionError($e) {
        // Log error (in production, log to file instead of displaying)
        error_log("Database Connection Error: " . $e->getMessage());
        
        // Display user-friendly error page
        http_response_code(503);
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Database Connection Error</title>
            <style>
                * {
                    margin: 0;
                    padding: 0;
                    box-sizing: border-box;
                }
                body {
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    min-height: 100vh;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    padding: 20px;
                }
                .error-container {
                    background: white;
                    padding: 50px 40px;
                    border-radius: 20px;
                    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
                    text-align: center;
                    max-width: 600px;
                    width: 100%;
                }
                .error-icon {
                    font-size: 80px;
                    color: #e74c3c;
                    margin-bottom: 20px;
                }
                h1 {
                    color: #2c3e50;
                    font-size: 1.8rem;
                    margin-bottom: 15px;
                }
                p {
                    color: #7f8c8d;
                    line-height: 1.6;
                    margin-bottom: 20px;
                }
                .error-details {
                    background: #f8f9fa;
                    padding: 15px;
                    border-radius: 10px;
                    margin-top: 20px;
                    text-align: left;
                }
                .error-details strong {
                    color: #2c3e50;
                }
                .error-details code {
                    display: block;
                    margin-top: 10px;
                    padding: 10px;
                    background: #fff;
                    border-radius: 5px;
                    font-size: 0.9rem;
                    color: #e74c3c;
                    word-wrap: break-word;
                }
                .tips {
                    background: #fff3cd;
                    border-left: 4px solid #ffc107;
                    padding: 15px;
                    margin-top: 20px;
                    text-align: left;
                }
                .tips h3 {
                    margin-top: 0;
                    color: #856404;
                    font-size: 1rem;
                }
                .tips ul {
                    margin: 10px 0;
                    padding-left: 20px;
                }
                .tips li {
                    color: #856404;
                    margin: 5px 0;
                    font-size: 0.9rem;
                }
                .btn-retry {
                    display: inline-block;
                    margin-top: 20px;
                    padding: 12px 30px;
                    background: #3498db;
                    color: white;
                    text-decoration: none;
                    border-radius: 50px;
                    font-weight: 600;
                    transition: all 0.3s ease;
                }
                .btn-retry:hover {
                    background: #2980b9;
                    transform: translateY(-2px);
                    box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
                }
            </style>
        </head>
        <body>
            <div class="error-container">
                <div class="error-icon">⚠️</div>
                <h1>Koneksi Database Gagal</h1>
                <p>Maaf, kami tidak dapat terhubung ke database. Silakan periksa konfigurasi.</p>
                
                <?php if (ini_get('display_errors')): ?>
                <div class="error-details">
                    <strong>Detail Error (Development Mode):</strong>
                    <code><?php echo htmlspecialchars($e->getMessage()); ?></code>
                </div>
                <?php endif; ?>

                <div class="tips">
                    <h3>💡 Tips Troubleshooting:</h3>
                    <ul>
                        <li>Pastikan Laragon sudah running (Start All)</li>
                        <li>Cek MySQL service aktif</li>
                        <li>Username: <code>root</code>, Password: <code>(kosong)</code></li>
                        <li>Pastikan database <code>sistem_pemesanan</code> sudah dibuat</li>
                        <li>Buka HeidiSQL/phpMyAdmin untuk verifikasi</li>
                    </ul>
                </div>
                
                <a href="javascript:location.reload()" class="btn-retry">🔄 Coba Lagi</a>
            </div>
        </body>
        </html>
        <?php
        exit();
    }
    
    /**
     * Test database connection
     */
    public function testConnection() {
        try {
            $this->pdo->query("SELECT 1");
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Get database info
     */
    public function getInfo() {
        try {
            $stmt = $this->pdo->query("SELECT VERSION() as version");
            $result = $stmt->fetch();
            return [
                'status' => 'connected',
                'host' => DB_HOST,
                'database' => DB_NAME,
                'version' => $result['version'],
                'charset' => DB_CHARSET
            ];
        } catch (PDOException $e) {
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }
}

// Create database instance
try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
} catch (Exception $e) {
    error_log("Failed to get database instance: " . $e->getMessage());
    die("Database initialization failed");
}

/**
 * Helper Functions
 */

/**
 * Execute a prepared statement
 * 
 * @param string $query SQL query with placeholders
 * @param array $params Parameters to bind
 * @return PDOStatement|false
 */
function executeQuery($query, $params = []) {
    global $pdo;
    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        error_log("Query Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Fetch single row
 * 
 * @param string $query SQL query
 * @param array $params Parameters
 * @return array|false
 */
function fetchOne($query, $params = []) {
    $stmt = executeQuery($query, $params);
    return $stmt ? $stmt->fetch() : false;
}

/**
 * Fetch all rows
 * 
 * @param string $query SQL query
 * @param array $params Parameters
 * @return array
 */
function fetchAll($query, $params = []) {
    $stmt = executeQuery($query, $params);
    return $stmt ? $stmt->fetchAll() : [];
}

/**
 * Insert data and return last insert ID
 * 
 * @param string $table Table name
 * @param array $data Associative array of data
 * @return int|false Last insert ID or false on failure
 */
function insertData($table, $data) {
    global $pdo;
    try {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $query = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute(array_values($data));
        
        return $pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log("Insert Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Update data
 * 
 * @param string $table Table name
 * @param array $data Data to update
 * @param string $where WHERE clause
 * @param array $whereParams WHERE parameters
 * @return bool
 */
function updateData($table, $data, $where, $whereParams = []) {
    global $pdo;
    try {
        $set = [];
        foreach (array_keys($data) as $column) {
            $set[] = "{$column} = ?";
        }
        $setClause = implode(', ', $set);
        
        $query = "UPDATE {$table} SET {$setClause} WHERE {$where}";
        $params = array_merge(array_values($data), $whereParams);
        
        $stmt = $pdo->prepare($query);
        return $stmt->execute($params);
    } catch (PDOException $e) {
        error_log("Update Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Delete data
 * 
 * @param string $table Table name
 * @param string $where WHERE clause
 * @param array $params WHERE parameters
 * @return bool
 */
function deleteData($table, $where, $params = []) {
    global $pdo;
    try {
        $query = "DELETE FROM {$table} WHERE {$where}";
        $stmt = $pdo->prepare($query);
        return $stmt->execute($params);
    } catch (PDOException $e) {
        error_log("Delete Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if record exists
 * 
 * @param string $table Table name
 * @param string $where WHERE clause
 * @param array $params Parameters
 * @return bool
 */
function recordExists($table, $where, $params = []) {
    global $pdo;
    try {
        $query = "SELECT COUNT(*) as count FROM {$table} WHERE {$where}";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result['count'] > 0;
    } catch (PDOException $e) {
        error_log("Record Check Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Begin transaction
 */
function beginTransaction() {
    global $pdo;
    return $pdo->beginTransaction();
}

/**
 * Commit transaction
 */
function commitTransaction() {
    global $pdo;
    return $pdo->commit();
}

/**
 * Rollback transaction
 */
function rollbackTransaction() {
    global $pdo;
    return $pdo->rollBack();
}

/**
 * Sanitize input
 * 
 * @param string $data Input data
 * @return string
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Format currency (IDR)
 * 
 * @param float $amount Amount
 * @return string
 */
function formatRupiah($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

/**
 * Format date
 * 
 * @param string $date Date string
 * @param string $format Format
 * @return string
 */
function formatDate($date, $format = 'd/m/Y H:i') {
    if (empty($date) || $date === '0000-00-00 00:00:00') {
        return '-';
    }
    return date($format, strtotime($date));
}

/**
 * Generate random string
 * 
 * @param int $length Length of string
 * @return string
 */
function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

/**
 * Generate order number
 * 
 * @return string
 */
function generateOrderNumber() {
    global $pdo;
    try {
        $stmt = $pdo->query("CALL sp_generate_order_number()");
        $result = $stmt->fetch();
        return $result['new_number'];
    } catch (PDOException $e) {
        // Fallback if stored procedure fails
        $date = date('Ymd');
        $random = rand(100, 999);
        return "ORD{$date}{$random}";
    }
}

/**
 * Log activity
 * 
 * @param int $userId User ID
 * @param string $action Action performed
 * @param string $description Description
 * @return bool
 */
function logActivity($userId, $action, $description) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $userId,
            $action,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
    } catch (PDOException $e) {
        error_log("Activity Log Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if user is logged in
 * 
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check user role
 * 
 * @param string $role Required role
 * @return bool
 */
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

/**
 * Require login
 * Redirect to login page if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/auth/login.php');
        exit();
    }
}

/**
 * Require specific role
 * 
 * @param string $role Required role
 */
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        http_response_code(403);
        die('Access denied. Insufficient permissions.');
    }
}

/**
 * Get current user data
 * 
 * @return array|false
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return false;
    }
    
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Redirect helper
 * 
 * @param string $url URL to redirect
 */
function redirect($url) {
    header("Location: {$url}");
    exit();
}

/**
 * Flash message helper
 * 
 * @param string $key Message key
 * @param string $message Message content
 * @param string $type Message type (success, error, warning, info)
 */
function setFlashMessage($key, $message, $type = 'info') {
    $_SESSION['flash'][$key] = [
        'message' => $message,
        'type' => $type
    ];
}

/**
 * Get and clear flash message
 * 
 * @param string $key Message key
 * @return array|null
 */
function getFlashMessage($key) {
    if (isset($_SESSION['flash'][$key])) {
        $message = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $message;
    }
    return null;
}

// Database connection successful
// Ready to use!
?>
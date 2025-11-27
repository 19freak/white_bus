<?php
// config.php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'smartbus_uganda');
define('DB_USER', 'root');
define('DB_PASS', '3434bala');
define('DB_CHARSET', 'utf8mb4');

// Application configuration
define('APP_NAME', 'SmartBus Uganda');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/smartbus');
define('UPLOAD_PATH', __DIR__ . '/../uploads/');

// Error reporting
if ($_SERVER['SERVER_NAME'] == 'localhost') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Database connection
try {
    // echo "Connecting to database...";
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// SmartBus Class with utility functions
class SmartBus {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    // Sanitize input data
    public function sanitizeInput($data) {
        if (is_array($data)) {
            return array_map([$this, 'sanitizeInput'], $data);
        }
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }
    
    // Validate email address
    public function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    // Validate phone number (Uganda format)
    public function validatePhone($phone) {
        // Remove any non-digit characters
        $clean_phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Check if it's a valid Uganda phone number
        // Uganda numbers: 2567XXXXXXXX, 07XXXXXXXX, +2567XXXXXXXX
        if (preg_match('/^(256|0|\+256)(7[0-9]{8})$/', $clean_phone, $matches)) {
            return true;
        }
        return false;
    }
    
    // Format phone number to standard format
    public function formatPhone($phone) {
        $clean_phone = preg_replace('/[^0-9]/', '', $phone);
        
        if (preg_match('/^(256|0|\+256)(7[0-9]{8})$/', $clean_phone, $matches)) {
            return '256' . substr($matches[2], 1);
        }
        
        return $phone;
    }
    
    // Generate random booking reference
    public function generateBookingRef() {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $ref = '';
        for ($i = 0; $i < 8; $i++) {
            $ref .= $characters[rand(0, strlen($characters) - 1)];
        }
        return $ref;
    }
    
    // Check if user is logged in
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    // Get user data
    public function getUserData($user_id = null) {
        if ($user_id === null && isset($_SESSION['user_id'])) {
            $user_id = $_SESSION['user_id'];
        }
        
        if ($user_id) {
            try {
                $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                return $stmt->fetch();
            } catch (PDOException $e) {
                return false;
            }
        }
        return false;
    }
    
    // Redirect function
    public function redirect($url) {
        header("Location: $url");
        exit;
    }
    
    // Format currency (Uganda Shillings)
    public function formatCurrency($amount) {
        return 'UGX ' . number_format($amount, 0, '.', ',');
    }
    
    // Calculate arrival time
    public function calculateArrivalTime($departure_time, $duration_minutes) {
        $departure = DateTime::createFromFormat('H:i:s', $departure_time);
        $departure->modify("+$duration_minutes minutes");
        return $departure->format('H:i');
    }
    
    // Get available seats for a trip
    public function getAvailableSeats($trip_id) {
        try {
            // Get total seats for the bus
            $stmt = $this->pdo->prepare("
                SELECT b.total_seats, 
                       COUNT(br.id) as booked_seats 
                FROM trips t 
                JOIN buses b ON t.bus_id = b.id 
                LEFT JOIN bookings br ON t.id = br.trip_id AND br.status = 'confirmed' 
                WHERE t.id = ? 
                GROUP BY t.id
            ");
            $stmt->execute([$trip_id]);
            $result = $stmt->fetch();
            
            if ($result) {
                return $result['total_seats'] - $result['booked_seats'];
            }
            return 0;
        } catch (PDOException $e) {
            return 0;
        }
    }
    
    // Validate date is not in the past
    public function validateFutureDate($date) {
        $input_date = DateTime::createFromFormat('Y-m-d', $date);
        $today = new DateTime();
        return $input_date >= $today;
    }
    
    // Log activity
    public function logActivity($user_id, $action, $details = '') {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $user_id, 
                $action, 
                $details, 
                $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
            ]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
}

// Initialize SmartBus class
$smartBus = new SmartBus($pdo);

// Include functions file if it exists
if (file_exists(__DIR__ . '/functions.php')) {
    require_once __DIR__ . '/functions.php';
}

// Auto-login check (optional feature)
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
    try {
        $token = $_COOKIE['remember_token'];
        $stmt = $pdo->prepare("
            SELECT u.* FROM users u 
            JOIN remember_tokens rt ON u.id = rt.user_id 
            WHERE rt.token = ? AND rt.expires_at > NOW()
        ");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_phone'] = $user['phone'];
            $_SESSION['user_role'] = $user['role'];
        }
    } catch (PDOException $e) {
        // Silent fail for auto-login
    }
}

// CSRF Protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// CSRF Token validation function
function validate_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Global error handler
set_exception_handler(function($exception) {
    error_log("Uncaught exception: " . $exception->getMessage());
    if ($_SERVER['SERVER_NAME'] == 'localhost') {
        die("Error: " . $exception->getMessage());
    } else {
        die("An error occurred. Please try again later.");
    }
});

?>
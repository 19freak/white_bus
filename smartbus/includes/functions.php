<?php
require_once 'db_connect.php';

class SmartBusFunctions {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function sanitizeInput($data) {
        return htmlspecialchars(strip_tags(trim($data)));
    }
    
    public function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
    
    public function validatePhone($phone) {
        return preg_match('/^[\+]?[0-9]{10,15}$/', $phone);
    }
    
    public function sendEmail($to, $subject, $body) {
        // Email sending functionality
        return true; // Placeholder
    }
    
    public function getUserBookings($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT b.*, 
                       bus.bus_number, bus.type as bus_type,
                       r.from_location, r.to_location, r.fare,
                       b.departure_time, b.arrival_time
                FROM bookings b 
                JOIN buses bus ON b.bus_id = bus.id 
                JOIN routes r ON b.route_id = r.id
                WHERE b.user_id = ? 
                ORDER BY b.created_at DESC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getUserBookings error: " . $e->getMessage());
            return [];
        }
    }
    
    public function getAvailableBuses($from, $to, $date) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT bus.*, r.from_location, r.to_location, r.fare, r.distance, r.estimated_time,
                       (SELECT COUNT(*) FROM bookings bk WHERE bk.bus_id = bus.id AND bk.travel_date = ? AND bk.status != 'Cancelled') as booked_seats
                FROM buses bus 
                JOIN routes r ON bus.route_id = r.id
                WHERE r.from_location = ? AND r.to_location = ? AND bus.status = 'Active'
                AND bus.capacity > (SELECT COUNT(*) FROM bookings bk WHERE bk.bus_id = bus.id AND bk.travel_date = ? AND bk.status != 'Cancelled')
            ");
            $stmt->execute([$date, $from, $to, $date]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getAvailableBuses error: " . $e->getMessage());
            return [];
        }
    }
    
    public function getAvailableSeats($busId, $travelDate) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT seat_number FROM bookings 
                WHERE bus_id = ? AND travel_date = ? AND status != 'Cancelled'
            ");
            $stmt->execute([$busId, $travelDate]);
            $bookedSeats = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $bus = $this->pdo->prepare("SELECT capacity FROM buses WHERE id = ?");
            $bus->execute([$busId]);
            $capacity = $bus->fetchColumn();
            
            $allSeats = range(1, $capacity);
            return array_diff($allSeats, $bookedSeats);
        } catch (PDOException $e) {
            error_log("getAvailableSeats error: " . $e->getMessage());
            return [];
        }
    }
    
    public function createBooking($userId, $busId, $routeId, $seatNumber, $travelDate, $passengerName, $passengerEmail, $passengerPhone) {
        try {
            $reference = $this->generateBookingReference();
            $qrCode = $this->generateQRCode($reference);
            
            // Get route fare
            $route = $this->pdo->prepare("SELECT fare FROM routes WHERE id = ?");
            $route->execute([$routeId]);
            $fare = $route->fetchColumn();
            
            $stmt = $this->pdo->prepare("
                INSERT INTO bookings (
                    user_id, bus_id, route_id, seat_number, travel_date, 
                    booking_reference, qr_code, total_amount, 
                    passenger_name, passenger_email, passenger_phone,
                    status, payment_status, created_at
                ) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', 'Pending', NOW())
            ");
            
            $success = $stmt->execute([
                $userId, $busId, $routeId, $seatNumber, $travelDate,
                $reference, $qrCode, $fare,
                $passengerName, $passengerEmail, $passengerPhone
            ]);
            
            return $success ? $reference : false;
        } catch (PDOException $e) {
            error_log("createBooking error: " . $e->getMessage());
            return false;
        }
    }
    
    private function generateBookingReference() {
        return 'SB' . date('YmdHis') . mt_rand(100, 999);
    }
    
    private function generateQRCode($reference) {
        // Simple QR code URL - use a proper QR library in production
        return 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' . urlencode($reference);
    }
    
    public function getBookingByReference($reference) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT b.*, 
                       u.full_name as user_name, u.email as user_email,
                       bus.bus_number, bus.type as bus_type,
                       r.from_location, r.to_location, r.fare,
                       b.departure_time, b.arrival_time
                FROM bookings b 
                JOIN users u ON b.user_id = u.id 
                JOIN buses bus ON b.bus_id = bus.id 
                JOIN routes r ON b.route_id = r.id
                WHERE b.booking_reference = ?
            ");
            $stmt->execute([$reference]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getBookingByReference error: " . $e->getMessage());
            return false;
        }
    }
    
    public function updatePaymentStatus($reference, $status) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE bookings 
                SET payment_status = ?, 
                    payment_date = CASE WHEN ? = 'Paid' THEN NOW() ELSE NULL END,
                    status = CASE WHEN ? = 'Paid' THEN 'Confirmed' ELSE status END
                WHERE booking_reference = ?
            ");
            return $stmt->execute([$status, $status, $status, $reference]);
        } catch (PDOException $e) {
            error_log("updatePaymentStatus error: " . $e->getMessage());
            return false;
        }
    }
    
    public function processPayment($reference, $payment_method, $phone = '') {
        try {
            $this->pdo->beginTransaction();
            
            // Get booking details
            $booking = $this->getBookingByReference($reference);
            if (!$booking) {
                throw new Exception("Booking not found");
            }
            
            // Update booking payment status
            $stmt = $this->pdo->prepare("
                UPDATE bookings 
                SET payment_status = 'Paid', 
                    payment_method = ?, 
                    payment_phone = ?,
                    payment_date = NOW(), 
                    status = 'Confirmed'
                WHERE booking_reference = ?
            ");
            
            $success = $stmt->execute([$payment_method, $phone, $reference]);
            
            if (!$success || $stmt->rowCount() === 0) {
                throw new Exception("Failed to update booking payment status");
            }
            
            // Update bus available seats
            $updateBus = $this->pdo->prepare("
                UPDATE buses 
                SET available_seats = available_seats - 1 
                WHERE id = ? AND available_seats > 0
            ");
            $updateBus->execute([$booking['bus_id']]);
            
            $this->pdo->commit();
            return true;
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Payment processing error: " . $e->getMessage());
            return false;
        }
    }
    
    public function cancelBooking($reference, $userId) {
        try {
            $this->pdo->beginTransaction();
            
            // Verify booking belongs to user and is not already completed
            $stmt = $this->pdo->prepare("
                SELECT * FROM bookings 
                WHERE booking_reference = ? AND user_id = ? AND status NOT IN ('Completed', 'Cancelled')
            ");
            $stmt->execute([$reference, $userId]);
            $booking = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$booking) {
                throw new Exception("Booking not found, already completed, or access denied");
            }
            
            // Update booking status
            $stmt = $this->pdo->prepare("
                UPDATE bookings 
                SET payment_status = 'Refunded', 
                    status = 'Cancelled',
                    cancelled_at = NOW()
                WHERE booking_reference = ?
            ");
            $stmt->execute([$reference]);
            
            // Free up the seat
            $updateBus = $this->pdo->prepare("
                UPDATE buses 
                SET available_seats = available_seats + 1 
                WHERE id = ?
            ");
            $updateBus->execute([$booking['bus_id']]);
            
            $this->pdo->commit();
            return true;
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Booking cancellation error: " . $e->getMessage());
            return false;
        }
    }
    
    public function getDashboardStats() {
        $stats = [];
        
        try {
            // Total bookings
            $stmt = $this->pdo->query("SELECT COUNT(*) as total FROM bookings WHERE payment_status = 'Paid'");
            $stats['total_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
            
            // Total revenue
            $stmt = $this->pdo->query("SELECT SUM(total_amount) as revenue FROM bookings WHERE payment_status = 'Paid'");
            $stats['total_revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['revenue'] ?? 0;
            
            // Active buses
            $stmt = $this->pdo->query("SELECT COUNT(*) as active FROM buses WHERE status = 'Active'");
            $stats['active_buses'] = $stmt->fetch(PDO::FETCH_ASSOC)['active'] ?? 0;
            
            // Today's bookings
            $stmt = $this->pdo->prepare("SELECT COUNT(*) as today FROM bookings WHERE DATE(created_at) = CURDATE() AND payment_status = 'Paid'");
            $stmt->execute();
            $stats['today_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['today'] ?? 0;
            
            // Total users
            $stmt = $this->pdo->query("SELECT COUNT(*) as total FROM users");
            $stats['total_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
            
            // Monthly revenue
            $stmt = $this->pdo->prepare("
                SELECT SUM(total_amount) as monthly_revenue 
                FROM bookings 
                WHERE payment_status = 'Paid' 
                AND MONTH(created_at) = MONTH(CURDATE()) 
                AND YEAR(created_at) = YEAR(CURDATE())
            ");
            $stmt->execute();
            $stats['monthly_revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['monthly_revenue'] ?? 0;
            
            // Pending bookings
            $stmt = $this->pdo->query("SELECT COUNT(*) as pending FROM bookings WHERE payment_status = 'Pending'");
            $stats['pending_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['pending'] ?? 0;
            
        } catch (PDOException $e) {
            error_log("Dashboard stats error: " . $e->getMessage());
            // Set default values on error
            $stats = array_fill_keys([
                'total_bookings', 'total_revenue', 'active_buses', 'today_bookings', 
                'total_users', 'monthly_revenue', 'pending_bookings'
            ], 0);
        }
        
        return $stats;
    }
    
    public function getRecentBookings($limit = 10) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT b.*, u.full_name, bus.bus_number, r.from_location, r.to_location
                FROM bookings b 
                JOIN users u ON b.user_id = u.id 
                JOIN buses bus ON b.bus_id = bus.id 
                JOIN routes r ON b.route_id = r.id
                ORDER BY b.created_at DESC 
                LIMIT ?
            ");
            $stmt->execute([$limit]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getRecentBookings error: " . $e->getMessage());
            return [];
        }
    }
    
    public function searchBookings($searchTerm) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT b.*, u.full_name, bus.bus_number, r.from_location, r.to_location
                FROM bookings b 
                JOIN users u ON b.user_id = u.id 
                JOIN buses bus ON b.bus_id = bus.id 
                JOIN routes r ON b.route_id = r.id
                WHERE b.booking_reference LIKE ? 
                   OR u.full_name LIKE ? 
                   OR u.email LIKE ?
                   OR bus.bus_number LIKE ?
                ORDER BY b.created_at DESC
            ");
            $searchPattern = "%$searchTerm%";
            $stmt->execute([$searchPattern, $searchPattern, $searchPattern, $searchPattern]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("searchBookings error: " . $e->getMessage());
            return [];
        }
    }
    
    public function getRouteStats() {
        try {
            $stmt = $this->pdo->query("
                SELECT r.from_location, r.to_location, 
                       COUNT(b.id) as booking_count, 
                       SUM(b.total_amount) as total_revenue
                FROM routes r
                LEFT JOIN bookings b ON r.id = b.route_id AND b.payment_status = 'Paid'
                GROUP BY r.id, r.from_location, r.to_location
                ORDER BY booking_count DESC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getRouteStats error: " . $e->getMessage());
            return [];
        }
    }
    
    // Helper method to check if user owns the booking
    public function userOwnsBooking($userId, $bookingReference) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as count 
                FROM bookings 
                WHERE user_id = ? AND booking_reference = ?
            ");
            $stmt->execute([$userId, $bookingReference]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (PDOException $e) {
            error_log("userOwnsBooking error: " . $e->getMessage());
            return false;
        }
    }
}

// Initialize the SmartBusFunctions class
$smartBus = new SmartBusFunctions($pdo);
?>
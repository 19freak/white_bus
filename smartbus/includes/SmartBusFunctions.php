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
    
    /**
     * Get user bookings with proper database structure matching
     */
    public function getUserBookings($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    b.id,
                    b.booking_ref as booking_reference,
                    b.passenger_name,
                    b.passenger_phone,
                    b.passenger_email,
                    b.seat_number,
                    b.total_amount as fare,
                    b.status as booking_status,
                    b.payment_status,
                    b.booking_date,
                    t.departure_date as travel_date,
                    t.departure_time,
                    bus.bus_number as bus_name,
                    r.from_city as from_location,
                    r.to_city as to_location
                FROM bookings b
                JOIN trips t ON b.trip_id = t.id
                JOIN buses bus ON t.bus_id = bus.id
                JOIN routes r ON t.route_id = r.id
                WHERE b.user_id = ?
                ORDER BY b.booking_date DESC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getUserBookings error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Enhanced method to get available buses with proper structure
     */
    public function getAvailableBuses($from, $to, $date) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    bus.id,
                    bus.bus_number,
                    bus.type as bus_type,
                    bus.capacity,
                    r.from_city as from_location,
                    r.to_city as to_location,
                    r.fare,
                    t.departure_time,
                    t.arrival_time,
                    t.departure_date,
                    (SELECT COUNT(*) FROM bookings bk 
                     WHERE bk.trip_id = t.id AND bk.travel_date = ? 
                     AND bk.status != 'cancelled') as booked_seats
                FROM buses bus 
                JOIN trips t ON bus.id = t.bus_id
                JOIN routes r ON t.route_id = r.id
                WHERE r.from_city = ? AND r.to_city = ? 
                AND t.departure_date = ? 
                AND bus.status = 'active'
                AND bus.capacity > (
                    SELECT COUNT(*) FROM bookings bk 
                    WHERE bk.trip_id = t.id AND bk.travel_date = ? 
                    AND bk.status != 'cancelled'
                )
            ");
            $stmt->execute([$date, $from, $to, $date, $date]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getAvailableBuses error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get available seats for a specific trip
     */
    public function getAvailableSeats($tripId, $travelDate) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT seat_number FROM bookings 
                WHERE trip_id = ? AND travel_date = ? AND status != 'cancelled'
            ");
            $stmt->execute([$tripId, $travelDate]);
            $bookedSeats = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Get bus capacity from trip
            $busStmt = $this->pdo->prepare("
                SELECT bus.capacity 
                FROM trips t 
                JOIN buses bus ON t.bus_id = bus.id 
                WHERE t.id = ?
            ");
            $busStmt->execute([$tripId]);
            $capacity = $busStmt->fetchColumn();
            
            $allSeats = range(1, $capacity);
            return array_diff($allSeats, $bookedSeats);
        } catch (PDOException $e) {
            error_log("getAvailableSeats error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Create booking with proper database structure
     */
    public function createBooking($userId, $tripId, $seatNumber, $travelDate, $passengerName, $passengerEmail, $passengerPhone) {
        try {
            $reference = $this->generateBookingReference();
            
            // Get trip details and fare
            $tripStmt = $this->pdo->prepare("
                SELECT r.fare, t.bus_id, t.route_id
                FROM trips t 
                JOIN routes r ON t.route_id = r.id 
                WHERE t.id = ?
            ");
            $tripStmt->execute([$tripId]);
            $trip = $tripStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$trip) {
                throw new Exception("Trip not found");
            }
            
            $stmt = $this->pdo->prepare("
                INSERT INTO bookings (
                    user_id, trip_id, seat_number, travel_date, 
                    booking_ref, total_amount, 
                    passenger_name, passenger_email, passenger_phone,
                    status, payment_status, booking_date
                ) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending', NOW())
            ");
            
            $success = $stmt->execute([
                $userId, $tripId, $seatNumber, $travelDate,
                $reference, $trip['fare'],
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
    
    /**
     * Get booking by reference - updated for your structure
     */
    public function getBookingByReference($reference) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    b.*,
                    t.departure_date, t.departure_time, t.arrival_time,
                    bus.bus_number, bus.type as bus_type,
                    r.from_city as from_location, r.to_city as to_location, r.fare
                FROM bookings b
                JOIN trips t ON b.trip_id = t.id
                JOIN buses bus ON t.bus_id = bus.id
                JOIN routes r ON t.route_id = r.id
                WHERE b.booking_ref = ?
            ");
            $stmt->execute([$reference]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getBookingByReference error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update payment status
     */
    public function updatePaymentStatus($reference, $status) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE bookings 
                SET payment_status = ?, 
                    payment_date = CASE WHEN ? = 'paid' THEN NOW() ELSE NULL END,
                    status = CASE WHEN ? = 'paid' THEN 'confirmed' ELSE status END
                WHERE booking_ref = ?
            ");
            return $stmt->execute([$status, $status, $status, $reference]);
        } catch (PDOException $e) {
            error_log("updatePaymentStatus error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Process payment with transaction safety
     */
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
                SET payment_status = 'paid', 
                    payment_method = ?, 
                    payment_phone = ?,
                    payment_date = NOW(), 
                    status = 'confirmed'
                WHERE booking_ref = ?
            ");
            
            $success = $stmt->execute([$payment_method, $phone, $reference]);
            
            if (!$success || $stmt->rowCount() === 0) {
                throw new Exception("Failed to update booking payment status");
            }
            
            $this->pdo->commit();
            return true;
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Payment processing error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Cancel booking with user verification
     */
    public function cancelBooking($reference, $userId) {
        try {
            $this->pdo->beginTransaction();
            
            // Verify booking belongs to user and is cancellable
            $stmt = $this->pdo->prepare("
                SELECT * FROM bookings 
                WHERE booking_ref = ? AND user_id = ? 
                AND status NOT IN ('completed', 'cancelled')
            ");
            $stmt->execute([$reference, $userId]);
            $booking = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$booking) {
                throw new Exception("Booking not found, already completed/cancelled, or access denied");
            }
            
            // Update booking status
            $stmt = $this->pdo->prepare("
                UPDATE bookings 
                SET payment_status = 'refunded', 
                    status = 'cancelled',
                    cancelled_at = NOW()
                WHERE booking_ref = ?
            ");
            $stmt->execute([$reference]);
            
            $this->pdo->commit();
            return true;
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Booking cancellation error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Check if user owns the booking
     */
    public function userOwnsBooking($userId, $bookingReference) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as count 
                FROM bookings 
                WHERE user_id = ? AND booking_ref = ?
            ");
            $stmt->execute([$userId, $bookingReference]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (PDOException $e) {
            error_log("userOwnsBooking error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get booking by ID with user verification
     */
    public function getBookingById($bookingId, $userId = null) {
        try {
            $sql = "
                SELECT 
                    b.*,
                    t.departure_date, t.departure_time, t.arrival_time,
                    bus.bus_number, bus.type as bus_type,
                    r.from_city as from_location, r.to_city as to_location, r.fare
                FROM bookings b
                JOIN trips t ON b.trip_id = t.id
                JOIN buses bus ON t.bus_id = bus.id
                JOIN routes r ON t.route_id = r.id
                WHERE b.id = ?
            ";
            
            if ($userId) {
                $sql .= " AND b.user_id = ?";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([$bookingId, $userId]);
            } else {
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([$bookingId]);
            }
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getBookingById error: " . $e->getMessage());
            return false;
        }
    }
}

// Initialize the SmartBusFunctions class
$smartBus = new SmartBusFunctions($pdo);
?>
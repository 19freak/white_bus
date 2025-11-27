<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Enhanced session and authentication check
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Validate user_id to prevent SQL injection
$user_id = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
if (!$user_id) {
    $_SESSION['error'] = "Invalid user session. Please login again.";
    header('Location: login.php');
    exit;
}

// Get user bookings with enhanced security and error handling
try {
    $stmt = $pdo->prepare("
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
    
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Database error in bookings page - User ID: $user_id - Error: " . $e->getMessage());
    $bookings = [];
    $_SESSION['error'] = "Unable to load your bookings. Please try again later.";
}


$page_title = "My Bookings";
include 'includes/header.php';
?>

<style>
    
    .booking-card {
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        transition: all 0.3s ease;
        overflow: hidden;
    }
    
    .booking-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    }
    
    .booking-header {
        background: linear-gradient(135deg, #1a56db, #1e3a8a);
        color: white;
        padding: 1.5rem;
    }
    
    .booking-status {
        font-size: 0.875rem;
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-weight: 600;
    }
    
    .route-arrow {
        color: #6b7280;
        margin: 0 0.5rem;
    }
    
    .booking-detail {
        display: flex;
        align-items: center;
        margin-bottom: 0.75rem;
    }
    
    .booking-detail i {
        width: 20px;
        color: #6b7280;
        margin-right: 0.75rem;
    }
    
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        background: white;
        border-radius: 12px;
        border: 2px dashed #e5e7eb;
    }
    
    .empty-state i {
        font-size: 4rem;
        color: #9ca3af;
        margin-bottom: 1.5rem;
    }
    
    .action-btn {
        padding: 0.5rem 1rem;
        font-size: 0.875rem;
        border-radius: 8px;
        transition: all 0.3s ease;
    }
    
    .qr-modal .modal-content {
        border-radius: 12px;
        border: none;
    }
    
    .qr-code {
        width: 200px;
        height: 200px;
        background: #f8fafc;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto;
        border: 2px dashed #e5e7eb;
    }
    
    .status-badge {
        font-size: 0.75rem;
        padding: 0.3rem 0.6rem;
        border-radius: 15px;
        font-weight: 600;
    }
</style>

<div class="container my-5">
    <div class="row mb-5">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="section-title mb-2">My Bookings</h2>
                    <p class="text-muted">Manage and view your bus ticket bookings</p>
                </div>
                <a href="booking.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i> New Booking
                </a>
            </div>
        </div>
    </div>
    
    <?php if (count($bookings) > 0): ?>
        <div class="row">
            <?php foreach ($bookings as $booking): ?>
                <div class="col-lg-6 mb-4">
                    <div class="booking-card">
                        <div class="booking-header">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h5 class="mb-1">Bus <?php echo htmlspecialchars($booking['bus_name']); ?></h5>
                                    <p class="mb-0 opacity-90">Booking #<?php echo $booking['booking_reference']; ?></p>
                                </div>
                                <div class="text-end">
                                    <span class="status-badge bg-<?php 
                                        echo $booking['payment_status'] == 'paid' ? 'success' : 
                                             ($booking['payment_status'] == 'pending' ? 'warning' : 'danger'); 
                                    ?>">
                                        <?php echo ucfirst($booking['payment_status']); ?>
                                    </span>
                                    <br>
                                    <span class="status-badge bg-<?php 
                                        echo $booking['booking_status'] == 'confirmed' ? 'info' : 
                                             ($booking['booking_status'] == 'pending' ? 'secondary' : 
                                             ($booking['booking_status'] == 'cancelled' ? 'danger' : 'success')); 
                                    ?> mt-1">
                                        <?php echo ucfirst($booking['booking_status']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card-body p-4">
                            <!-- Route Information -->
                            <div class="mb-4">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div class="text-center">
                                        <div class="fw-bold text-primary"><?php echo htmlspecialchars($booking['from_location']); ?></div>
                                        <small class="text-muted">Departure</small>
                                    </div>
                                    <div class="route-arrow">
                                        <i class="fas fa-arrow-right fa-lg"></i>
                                    </div>
                                    <div class="text-center">
                                        <div class="fw-bold text-primary"><?php echo htmlspecialchars($booking['to_location']); ?></div>
                                        <small class="text-muted">Destination</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Booking Details -->
                            <div class="row mb-4">
                                <div class="col-6">
                                    <div class="booking-detail">
                                        <i class="fas fa-calendar-alt"></i>
                                        <div>
                                            <small class="text-muted d-block">Travel Date</small>
                                            <strong><?php echo date('M j, Y', strtotime($booking['travel_date'])); ?></strong>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="booking-detail">
                                        <i class="fas fa-clock"></i>
                                        <div>
                                            <small class="text-muted d-block">Departure Time</small>
                                            <strong><?php echo date('g:i A', strtotime($booking['departure_time'])); ?></strong>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="booking-detail">
                                        <i class="fas fa-couch"></i>
                                        <div>
                                            <small class="text-muted d-block">Seat Number</small>
                                            <strong><?php echo $booking['seat_number'] ?: 'Not assigned'; ?></strong>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="booking-detail">
                                        <i class="fas fa-tag"></i>
                                        <div>
                                            <small class="text-muted d-block">Total Amount</small>
                                            <strong class="text-success">UGX <?php echo number_format($booking['fare']); ?></strong>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="booking-detail">
                                        <i class="fas fa-user"></i>
                                        <div>
                                            <small class="text-muted d-block">Passenger</small>
                                            <strong><?php echo htmlspecialchars($booking['passenger_name']); ?></strong>
                                            <?php if ($booking['passenger_phone']): ?>
                                                <br><small class="text-muted"><?php echo $booking['passenger_phone']; ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="d-flex gap-2 flex-wrap">
                                <button class="btn btn-outline-primary action-btn download-ticket" 
                                        data-booking-id="<?php echo $booking['id']; ?>">
                                    <i class="fas fa-download me-1"></i> Download
                                </button>
                                <button class="btn btn-outline-secondary action-btn show-qr" 
                                        data-booking-ref="<?php echo $booking['booking_reference']; ?>"
                                        data-booking-details="<?php echo htmlspecialchars($booking['from_location'] . ' to ' . $booking['to_location'] . ' - ' . $booking['travel_date']); ?>">
                                    <i class="fas fa-qrcode me-1"></i> QR Code
                                </button>
                                <?php if ($booking['payment_status'] == 'pending' && $booking['booking_status'] != 'cancelled'): ?>
                                    <button class="btn btn-warning action-btn pay-now" 
                                            data-booking-id="<?php echo $booking['id']; ?>"
                                            data-amount="<?php echo $booking['fare']; ?>">
                                        <i class="fas fa-credit-card me-1"></i> Pay Now
                                    </button>
                                <?php endif; ?>
                                <?php if (($booking['booking_status'] == 'confirmed' || $booking['booking_status'] == 'pending') && $booking['payment_status'] != 'paid'): ?>
                                    <button class="btn btn-outline-danger action-btn cancel-booking" 
                                            data-booking-id="<?php echo $booking['id']; ?>">
                                        <i class="fas fa-times me-1"></i> Cancel
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-ticket-alt"></i>
            <h4 class="text-gray-600 mb-3">No Bookings Found</h4>
            <p class="text-muted mb-4">You haven't made any bookings yet. Start your journey by booking a bus ticket.</p>
            <a href="booking.php" class="btn btn-primary btn-lg">
                <i class="fas fa-bus me-2"></i> Book Your First Trip
            </a>
        </div>
    <?php endif; ?>
</div>

<!-- QR Code Modal -->
<div class="modal fade qr-modal" id="qrModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Booking QR Code</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <div class="qr-code mb-3">
                    <i class="fas fa-qrcode fa-4x text-muted"></i>
                </div>
                <h6 id="qrBookingRef" class="mb-2"></h6>
                <p id="qrBookingDetails" class="text-muted small"></p>
                <p class="text-muted small mt-3">Show this QR code to the bus conductor</p>
            </div>
        </div>
    </div>
</div>

<!-- Cancel Booking Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Cancel Booking</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to cancel this booking? This action cannot be undone.</p>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Cancellation fees may apply depending on the timing.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep Booking</button>
                <button type="button" class="btn btn-danger" id="confirmCancel">Cancel Booking</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // QR Code Modal
    const qrModal = new bootstrap.Modal(document.getElementById('qrModal'));
    const showQrButtons = document.querySelectorAll('.show-qr');
    
    showQrButtons.forEach(button => {
        button.addEventListener('click', function() {
            const bookingRef = this.getAttribute('data-booking-ref');
            const bookingDetails = this.getAttribute('data-booking-details');
            
            document.getElementById('qrBookingRef').textContent = 'Ref: ' + bookingRef;
            document.getElementById('qrBookingDetails').textContent = bookingDetails;
            
            qrModal.show();
        });
    });
    
    // Download Ticket
    const downloadButtons = document.querySelectorAll('.download-ticket');
    downloadButtons.forEach(button => {
        button.addEventListener('click', function() {
            const bookingId = this.getAttribute('data-booking-id');
            // Simulate download
            this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Downloading...';
            this.disabled = true;
            
            setTimeout(() => {
                this.innerHTML = '<i class="fas fa-download me-1"></i> Download';
                this.disabled = false;
                alert('Ticket download started for booking #' + bookingId);
            }, 1500);
        });
    });
    
    // Cancel Booking
    const cancelModal = new bootstrap.Modal(document.getElementById('cancelModal'));
    const cancelButtons = document.querySelectorAll('.cancel-booking');
    let currentBookingId = null;
    
    cancelButtons.forEach(button => {
        button.addEventListener('click', function() {
            currentBookingId = this.getAttribute('data-booking-id');
            cancelModal.show();
        });
    });
    
    document.getElementById('confirmCancel').addEventListener('click', function() {
        if (currentBookingId) {
            // Simulate cancellation
            this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Cancelling...';
            this.disabled = true;
            
            setTimeout(() => {
                // AJAX call to cancel booking
                fetch('cancel_booking.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'booking_id=' + currentBookingId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        cancelModal.hide();
                        alert('Booking cancelled successfully.');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while cancelling the booking.');
                });
            }, 1000);
        }
    });
    
    // Pay Now
    const payButtons = document.querySelectorAll('.pay-now');
    payButtons.forEach(button => {
        button.addEventListener('click', function() {
            const bookingId = this.getAttribute('data-booking-id');
            const amount = this.getAttribute('data-amount');
            
            // Redirect to payment page
            window.location.href = 'payment.php?booking_id=' + bookingId + '&amount=' + amount;
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>
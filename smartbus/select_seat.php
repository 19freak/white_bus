<?php

require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header('Location: login.php');
    exit;
}

// Get parameters from URL
$trip_id = filter_var($_GET['trip_id'] ?? 0, FILTER_VALIDATE_INT);
$date = trim($_GET['date'] ?? '');
$from = trim($_GET['from'] ?? '');
$to = trim($_GET['to'] ?? '');

// Validate required parameters
if (!$trip_id || !$date || !$from || !$to) {
    header('Location: booking.php');
    exit;
}

// Fetch trip details
try {
    $stmt = $pdo->prepare("
        SELECT 
            t.id AS trip_id,
            t.departure_time,
            t.arrival_time,
            t.price AS fare,
            b.id AS bus_id,
            b.bus_number,
            b.bus_name,
            b.bus_type,
            b.total_seats,
            b.amenities,
            r.id AS route_id,
            r.from_city,
            r.to_city,
            r.distance_km,
            TIMESTAMPDIFF(MINUTE, t.departure_time, t.arrival_time) AS duration_minutes
        FROM trips t
        INNER JOIN buses b ON t.bus_id = b.id
        INNER JOIN routes r ON t.route_id = r.id
        WHERE t.id = ? AND t.status = 'active'
    ");
    $stmt->execute([$trip_id]);
    $trip = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$trip) {
        throw new Exception('Trip not found');
    }

    // Fetch booked seats for this trip and date
    $stmt = $pdo->prepare("
        SELECT seat_number 
        FROM bookings 
        WHERE trip_id = ? 
        AND booking_date = ? 
        AND status NOT IN ('cancelled', 'failed')
    ");
    $stmt->execute([$trip_id, $date]);
    $booked_seats = $stmt->fetchAll(PDO::FETCH_COLUMN);

} catch (Exception $e) {
    $_SESSION['error'] = 'Error loading trip details';
    header('Location: booking.php');
    exit;
}

$page_title = "Select Seats";
include 'includes/header.php';
?>

<style>
.seat-selection-container {
    max-width: 1200px;
    margin: 0 auto;
}

.trip-info-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 15px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}

.trip-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
}

.route-info {
    display: flex;
    align-items: center;
    gap: 1rem;
    font-size: 1.5rem;
    font-weight: bold;
}

.fare-display {
    background: rgba(255,255,255,0.2);
    padding: 1rem 2rem;
    border-radius: 10px;
    text-align: center;
}

.fare-amount {
    font-size: 2rem;
    font-weight: bold;
}

.bus-layout-container {
    background: white;
    border-radius: 15px;
    padding: 2rem;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.bus-layout {
    max-width: 400px;
    margin: 0 auto;
    background: #f8f9fa;
    border-radius: 15px;
    padding: 2rem 1.5rem;
    position: relative;
}

.driver-section {
    text-align: center;
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 2px dashed #dee2e6;
}

.driver-icon {
    width: 60px;
    height: 60px;
    background: #667eea;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 0.5rem;
    color: white;
    font-size: 1.5rem;
}

.seats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-top: 1rem;
}

.seat {
    aspect-ratio: 1;
    border: 2px solid #dee2e6;
    border-radius: 8px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    background: white;
    position: relative;
}

.seat i {
    font-size: 1.5rem;
    margin-bottom: 0.25rem;
}

.seat-number {
    font-size: 0.75rem;
    font-weight: bold;
}

.seat.available:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
    border-color: #667eea;
}

.seat.available {
    background: #e8f5e9;
    border-color: #4caf50;
    color: #2e7d32;
}

.seat.selected {
    background: #667eea;
    border-color: #667eea;
    color: white;
    transform: scale(1.05);
}

.seat.booked {
    background: #ffebee;
    border-color: #f44336;
    color: #c62828;
    cursor: not-allowed;
    opacity: 0.6;
}

.seat-legend {
    display: flex;
    justify-content: center;
    gap: 2rem;
    margin-top: 2rem;
    flex-wrap: wrap;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.legend-box {
    width: 30px;
    height: 30px;
    border-radius: 5px;
    border: 2px solid;
}

.booking-summary {
    background: white;
    border-radius: 15px;
    padding: 2rem;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    position: sticky;
    top: 100px;
}

.summary-item {
    display: flex;
    justify-content: space-between;
    padding: 0.75rem 0;
    border-bottom: 1px solid #dee2e6;
}

.summary-item:last-child {
    border-bottom: none;
}

.total-amount {
    font-size: 1.5rem;
    font-weight: bold;
    color: #667eea;
}

.selected-seats-list {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-top: 0.5rem;
}

.seat-badge {
    background: #667eea;
    color: white;
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.875rem;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.seat-badge .remove-seat {
    cursor: pointer;
    font-weight: bold;
    opacity: 0.8;
}

.seat-badge .remove-seat:hover {
    opacity: 1;
}

@media (max-width: 768px) {
    .trip-header {
        flex-direction: column;
        text-align: center;
    }
    
    .seats-grid {
        grid-template-columns: repeat(4, 1fr);
        gap: 10px;
    }
    
    .booking-summary {
        position: static;
        margin-top: 2rem;
    }
}
</style>

<div class="container my-5">
    <div class="seat-selection-container">
        
        <!-- Trip Information Card -->
        <div class="trip-info-card">
            <div class="trip-header">
                <div>
                    <div class="route-info">
                        <span><?= htmlspecialchars($trip['from_city']) ?></span>
                        <i class="fas fa-arrow-right"></i>
                        <span><?= htmlspecialchars($trip['to_city']) ?></span>
                    </div>
                    <div class="mt-3">
                        <i class="fas fa-bus me-2"></i><?= htmlspecialchars($trip['bus_name'] ?? $trip['bus_number']) ?>
                        <span class="ms-3">
                            <i class="fas fa-calendar me-2"></i><?= date('F j, Y', strtotime($date)) ?>
                        </span>
                    </div>
                    <div class="mt-2">
                        <i class="fas fa-clock me-2"></i>
                        <?= date('g:i A', strtotime($trip['departure_time'])) ?> - 
                        <?= date('g:i A', strtotime($trip['arrival_time'])) ?>
                        <span class="ms-3">(<?= round($trip['duration_minutes'] / 60, 1) ?> hours)</span>
                    </div>
                </div>
                <div class="fare-display">
                    <div>Fare per seat</div>
                    <div class="fare-amount">UGX <?= number_format($trip['fare']) ?></div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Seat Layout -->
            <div class="col-lg-8 mb-4">
                <div class="bus-layout-container">
                    <h4 class="mb-4 text-center">
                        <i class="fas fa-chair me-2 text-primary"></i>Select Your Seats
                    </h4>
                    
                    <div class="bus-layout">
                        <!-- Driver Section -->
                        <div class="driver-section">
                            <div class="driver-icon">
                                <i class="fas fa-steering-wheel"></i>
                            </div>
                            <small class="text-muted">Driver</small>
                        </div>

                        <!-- Seats Grid -->
                        <div class="seats-grid" id="seatsGrid">
                            <?php
                            $total_seats = $trip['total_seats'];
                            for ($i = 1; $i <= $total_seats; $i++) {
                                $seat_number = 'S' . str_pad($i, 2, '0', STR_PAD_LEFT);
                                $is_booked = in_array($seat_number, $booked_seats);
                                $seat_class = $is_booked ? 'seat booked' : 'seat available';
                                $data_attr = $is_booked ? '' : 'data-seat="' . $seat_number . '"';
                                ?>
                                <div class="<?= $seat_class ?>" <?= $data_attr ?>>
                                    <i class="fas fa-chair"></i>
                                    <span class="seat-number"><?= $seat_number ?></span>
                                </div>
                                <?php
                            }
                            ?>
                        </div>
                    </div>

                    <!-- Legend -->
                    <div class="seat-legend">
                        <div class="legend-item">
                            <div class="legend-box" style="background: #e8f5e9; border-color: #4caf50;"></div>
                            <span>Available</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-box" style="background: #667eea; border-color: #667eea;"></div>
                            <span>Selected</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-box" style="background: #ffebee; border-color: #f44336;"></div>
                            <span>Booked</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Booking Summary -->
            <div class="col-lg-4">
                <div class="booking-summary">
                    <h5 class="mb-4">
                        <i class="fas fa-receipt me-2 text-primary"></i>Booking Summary
                    </h5>

                    <div class="summary-item">
                        <span>Selected Seats:</span>
                        <strong id="seatCount">0</strong>
                    </div>

                    <div id="selectedSeatsList" class="mb-3" style="display: none;">
                        <small class="text-muted">Seats:</small>
                        <div class="selected-seats-list" id="seatBadges"></div>
                    </div>

                    <div class="summary-item">
                        <span>Fare per Seat:</span>
                        <strong>UGX <?= number_format($trip['fare']) ?></strong>
                    </div>

                    <div class="summary-item">
                        <span>Total Amount:</span>
                        <strong class="total-amount" id="totalAmount">UGX 0</strong>
                    </div>

                    <form id="bookingForm" method="POST" action="confirmation.php">
                        <input type="hidden" name="trip_id" value="<?= $trip_id ?>">
                        <input type="hidden" name="bus_id" value="<?= $trip['bus_id'] ?>">
                        <input type="hidden" name="route_id" value="<?= $trip['route_id'] ?>">
                        <input type="hidden" name="booking_date" value="<?= htmlspecialchars($date) ?>">
                        <input type="hidden" name="from_city" value="<?= htmlspecialchars($from) ?>">
                        <input type="hidden" name="to_city" value="<?= htmlspecialchars($to) ?>">
                        <input type="hidden" name="fare" value="<?= $trip['fare'] ?>">
                        <input type="hidden" name="selected_seats" id="selectedSeatsInput">
                        <input type="hidden" name="total_amount" id="totalAmountInput">
                        
                        <button type="submit" class="btn btn-primary btn-lg w-100 mt-4" id="proceedBtn" disabled>
                            <i class="fas fa-arrow-right me-2"></i>Proceed to Confirmation
                        </button>
                    </form>

                    <div class="mt-3 text-center">
                        <a href="booking.php?from=<?= urlencode($from) ?>&to=<?= urlencode($to) ?>&date=<?= $date ?>" 
                           class="text-muted">
                            <i class="fas fa-arrow-left me-1"></i>Back to Bus Selection
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Seat selection logic
const farePerSeat = <?= $trip['fare'] ?>;
const selectedSeats = new Set();
const maxSeats = 5; // Maximum seats per booking

// Handle seat selection
document.getElementById('seatsGrid').addEventListener('click', (e) => {
    const seat = e.target.closest('.seat.available');
    if (!seat) return;

    const seatNumber = seat.dataset.seat;

    if (seat.classList.contains('selected')) {
        // Deselect seat
        seat.classList.remove('selected');
        selectedSeats.delete(seatNumber);
    } else {
        // Check max seats limit
        if (selectedSeats.size >= maxSeats) {
            showAlert(`You can select maximum ${maxSeats} seats at a time`, 'warning');
            return;
        }
        // Select seat
        seat.classList.add('selected');
        selectedSeats.add(seatNumber);
    }

    updateSummary();
});

// Update booking summary
function updateSummary() {
    const seatCount = selectedSeats.size;
    const totalAmount = seatCount * farePerSeat;

    // Update count
    document.getElementById('seatCount').textContent = seatCount;
    document.getElementById('totalAmount').textContent = `UGX ${totalAmount.toLocaleString()}`;

    // Update hidden inputs
    document.getElementById('selectedSeatsInput').value = Array.from(selectedSeats).join(',');
    document.getElementById('totalAmountInput').value = totalAmount;

    // Update seat badges
    const badgesContainer = document.getElementById('seatBadges');
    const seatsListDiv = document.getElementById('selectedSeatsList');
    
    if (seatCount > 0) {
        seatsListDiv.style.display = 'block';
        badgesContainer.innerHTML = Array.from(selectedSeats).map(seat => `
            <span class="seat-badge">
                ${seat}
                <span class="remove-seat" onclick="removeSeat('${seat}')">×</span>
            </span>
        `).join('');
    } else {
        seatsListDiv.style.display = 'none';
    }

    // Enable/disable proceed button
    document.getElementById('proceedBtn').disabled = seatCount === 0;
}

// Remove seat from selection
function removeSeat(seatNumber) {
    const seat = document.querySelector(`[data-seat="${seatNumber}"]`);
    if (seat) {
        seat.classList.remove('selected');
        selectedSeats.delete(seatNumber);
        updateSummary();
    }
}

// Form validation
document.getElementById('bookingForm').addEventListener('submit', (e) => {
    if (selectedSeats.size === 0) {
        e.preventDefault();
        showAlert('Please select at least one seat', 'warning');
        return false;
    }
    
    // Show loading state
    const btn = document.getElementById('proceedBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
});

// Alert function
function showAlert(message, type = 'info') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed top-0 start-50 translate-middle-x mt-3`;
    alertDiv.style.zIndex = '9999';
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.body.appendChild(alertDiv);
    
    setTimeout(() => alertDiv.remove(), 5000);
}

// Prevent accidental navigation
window.addEventListener('beforeunload', (e) => {
    if (selectedSeats.size > 0) {
        e.preventDefault();
        e.returnValue = '';
    }
});
</script>

<?php include 'includes/footer.php'; ?>
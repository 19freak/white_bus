<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$page_title = "Select Seats & Book";
include 'includes/header.php';

// Get trip info from GET
$trip_id = $_GET['trip_id'] ?? 0;
$date = $_GET['date'] ?? '';

if (!$trip_id || !$date) {
    echo "<div class='alert alert-danger text-center'>Invalid trip or date.</div>";
    include 'includes/footer.php';
    exit;
}

// Fetch trip and bus details
$stmt = $pdo->prepare("
    SELECT t.id AS trip_id, b.id AS bus_id, b.bus_number, b.total_seats, b.bus_type,
           r.from_city, r.to_city, t.departure_time, t.arrival_time, t.price AS fare
    FROM trips t
    INNER JOIN buses b ON t.bus_id = b.id
    INNER JOIN routes r ON t.route_id = r.id
    WHERE t.id = ?
");
$stmt->execute([$trip_id]);
$trip = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$trip) {
    echo "<div class='alert alert-danger text-center'>Trip not found.</div>";
    include 'includes/footer.php';
    exit;
}

// Handle booking submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $seats = $_POST['seats'] ?? [];
    if (empty($seats)) {
        $error = "Please select at least one seat.";
    } else {
        $pdo->beginTransaction();
        try {
            $stmtBooking = $pdo->prepare("
                INSERT INTO bookings (user_id, trip_id, booking_date, seat_number, status, created_at)
                VALUES (?, ?, ?, ?, 'confirmed', NOW())
            ");
            foreach ($seats as $seat) {
                $stmtBooking->execute([$_SESSION['user_id'], $trip_id, $date, $seat]);
            }
            $pdo->commit();

            // Generate booking reference
            $reference = strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));

            echo "
            <div class='container my-5'>
                <div class='row justify-content-center'>
                    <div class='col-lg-8'>
                        <div class='card shadow-lg border-0'>
                            <div class='card-header bg-success text-white text-center py-4'>
                                <h3><i class='fas fa-check-circle me-2'></i>Booking Confirmed!</h3>
                            </div>
                            <div class='card-body p-5'>
                                <div class='alert alert-success text-center mb-4'>
                                    <h4 class='mb-3'>Your booking has been confirmed!</h4>
                                    <p>Reference Number: <strong>{$reference}</strong></p>
                                </div>
                                <div class='row'>
                                    <div class='col-md-6 mb-4'>
                                        <h5>Booking Details</h5>
                                        <p><strong>Full Name:</strong> {$_SESSION['user_name']}</p>
                                        <p><strong>Email:</strong> {$_SESSION['user_email']}</p>
                                        <p><strong>Phone:</strong> {$_SESSION['user_phone']}</p>
                                    </div>
                                    <div class='col-md-6 mb-4'>
                                        <h5>Trip Details</h5>
                                        <p><strong>Bus:</strong> {$trip['bus_number']}</p>
                                        <p><strong>Route:</strong> {$trip['from_city']} → {$trip['to_city']}</p>
                                        <p><strong>Date:</strong> {$date}</p>
                                        <p><strong>Time:</strong> ".date('g:i A', strtotime($trip['departure_time']))."</p>
                                        <p><strong>Seats:</strong> ".implode(', ', $seats)."</p>
                                        <p><strong>Total Fare:</strong> <span class='text-success fw-bold'>UGX ".number_format(count($seats) * $trip['fare'])."</span></p>
                                    </div>
                                </div>
                                <div class='text-center mt-4'>
                                    <a href='payment.php?ref={$reference}' class='btn btn-primary btn-lg me-3'>
                                        <i class='fas fa-credit-card me-2'></i>Proceed to Payment
                                    </a>
                                    <a href='booking.php' class='btn btn-outline-secondary btn-lg'>
                                        <i class='fas fa-plus me-2'></i>Book Another Ticket
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            ";
            include 'includes/footer.php';
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Booking failed: " . $e->getMessage();
        }
    }
}

// Fetch booked seats to mark as occupied
$stmtSeats = $pdo->prepare("SELECT seat_number FROM bookings WHERE trip_id = ? AND booking_date = ?");
$stmtSeats->execute([$trip_id, $date]);
$occupiedSeats = $stmtSeats->fetchAll(PDO::FETCH_COLUMN);

// Display seat selection
$totalSeats = $trip['total_seats'] ?? 40;
?>

<div class="container my-5">
    <h2 class="text-center mb-4">Select Your Seats for <?php echo $trip['from_city']; ?> → <?php echo $trip['to_city']; ?> on <?php echo $date; ?></h2>
    <?php if (!empty($error)) echo "<div class='alert alert-danger text-center'>$error</div>"; ?>
    <form method="POST">
        <div class="seat-layout d-grid gap-2" style="grid-template-columns: repeat(8, 60px); justify-content:center;">
            <?php for ($i=1; $i<=$totalSeats; $i++): 
                $occupied = in_array($i, $occupiedSeats) ? 'occupied' : '';
                ?>
                <button type="button" class="seat-btn <?php echo $occupied; ?>" data-seat="<?php echo $i; ?>">
                    <?php echo $i; ?>
                </button>
            <?php endfor; ?>
        </div>
        <input type="hidden" name="seats[]" id="selectedSeats">
        <div class="text-center mt-4">
            <button type="submit" class="btn btn-success btn-lg">Confirm Booking</button>
        </div>
    </form>
</div>

<script>
let selected = [];
document.querySelectorAll('.seat-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        if(this.classList.contains('occupied')) return;
        this.classList.toggle('selected');
        const seat = this.dataset.seat;
        if(this.classList.contains('selected')) selected.push(seat);
        else selected = selected.filter(s => s != seat);
        document.getElementById('selectedSeats').value = selected;
    });
});
</script>

<?php include 'includes/footer.php'; ?>

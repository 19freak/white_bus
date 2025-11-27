<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$page_title = "Book Tickets";
include 'includes/header.php';

$confirmation = null;
$error_message = null;


    

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_booking'])) {
    $trip_id = $_POST['trip_id'];
    $date = $_POST['travel_date'];
    $seat_number = $_POST['seat_number'];
    $user_id = $_SESSION['user_id'];
    $payment_method = $_POST['payment_method'] ?? 'cash';

    try {
        // Get trip info
        $stmt = $pdo->prepare("
            SELECT t.id AS trip_id, t.price AS fare, b.bus_number, r.from_city, r.to_city, t.departure_time, t.arrival_time 
            FROM trips t 
            JOIN routes r ON t.route_id = r.id 
            JOIN buses b ON t.bus_id = b.id 
            WHERE t.id = :trip_id
        ");
        $stmt->execute([':trip_id' => $trip_id]);
        $trip = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($trip) {
            // Get user info for passenger details
            $user_stmt = $pdo->prepare("SELECT full_name, email, phone FROM users WHERE id = :user_id");
            $user_stmt->execute([':user_id' => $user_id]);
            $user = $user_stmt->fetch(PDO::FETCH_ASSOC);

            $pdo->beginTransaction();

            $booking_ref = 'BKG' . strtoupper(substr(uniqid(), -6));

            // Insert into bookings with passenger info
            $insert = $pdo->prepare("
                INSERT INTO bookings 
                (user_id, trip_id, passenger_name, passenger_phone, passenger_email, seat_number, total_amount, payment_status, status, booking_ref, booking_date)
                VALUES 
                (:user_id, :trip_id, :passenger_name, :passenger_phone, :passenger_email, :seat_number, :fare, 'pending', 'confirmed', :booking_ref, NOW())
            ");
            $insert->execute([
                ':user_id' => $user_id,
                ':trip_id' => $trip_id,
                ':passenger_name' => $user['full_name'],
                ':passenger_phone' => $user['phone'],
                ':passenger_email' => $user['email'],
                ':seat_number' => $seat_number,
                ':fare' => $trip['fare'],
                ':booking_ref' => $booking_ref
            ]);

            $booking_id = $pdo->lastInsertId();

            // Insert into payments (added payment_ref)
            $payment_ref = 'PAY' . strtoupper(substr(uniqid(), -6)); // generate unique payment reference
            $payment_insert = $pdo->prepare("
                INSERT INTO payments (booking_id, payment_ref, amount, payment_method, payment_status, payment_date)
                VALUES (:booking_id, :payment_ref, :amount, :payment_method, 'pending', NOW())
            ");
            $payment_insert->execute([
                ':booking_id' => $booking_id,
                ':payment_ref' => $payment_ref,
                ':amount' => $trip['fare'],
                ':payment_method' => $payment_method
            ]);

            $pdo->commit();

            $confirmation = [
                'booking_ref' => $booking_ref,
                'fare' => $trip['fare'],
                'from_city' => $trip['from_city'],
                'to_city' => $trip['to_city'],
                'bus_number' => $trip['bus_number'],
                'departure_time' => $trip['departure_time'],
                'arrival_time' => $trip['arrival_time'],
                'seat_number' => $seat_number,
                'payment_method' => $payment_method
            ];
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error_message = "Booking failed: " . $e->getMessage();
    }
}


$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$date = $_GET['date'] ?? '';
$buses = [];

if ($from && $to && $date) {
    $stmt = $pdo->prepare("
        SELECT 
            t.id AS trip_id,
            b.bus_number,
            b.bus_type,
            b.amenities,
            b.total_seats,
            r.from_city,
            r.to_city,
            t.departure_time,
            t.arrival_time,
            t.price AS fare,
            TIMESTAMPDIFF(MINUTE, t.departure_time, t.arrival_time) AS estimated_duration_minutes,
            (b.total_seats - IFNULL(booked.booked_count,0)) AS available_seats
        FROM trips t
        INNER JOIN buses b ON t.bus_id = b.id
        INNER JOIN routes r ON t.route_id = r.id
        LEFT JOIN (
            SELECT trip_id, COUNT(*) AS booked_count
            FROM bookings
            WHERE status != 'cancelled'
            GROUP BY trip_id
        ) booked ON t.id = booked.trip_id
        WHERE r.from_city = :from AND r.to_city = :to
        ORDER BY t.departure_time ASC
    ");
    $stmt->execute([':from' => $from, ':to' => $to]);
    $buses = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>


<div class="container my-5">
    <div class="row mb-5 text-center">
        <h1 class="fw-bold text-primary">Book Your Journey</h1>
        <p class="lead text-muted">Find and confirm your bus ticket instantly</p>
    </div>

    <?php if ($error_message): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
    <?php endif; ?>

    <?php if (!$confirmation): ?>
        <!-- Search Form -->
        <div class="card p-4 mb-5 shadow-sm border-0">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">From City</label>
                    <select name="from" class="form-select" required>
                        <option value="">Select</option>
                        <?php
                        $cities = ['Kampala','Mbarara','Gulu','Jinja','Arua','Fort Portal','Masaka'];
                        foreach ($cities as $city) {
                            echo '<option value="'.$city.'" '.($from==$city?'selected':'').'>'.$city.'</option>';
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">To City</label>
                    <select name="to" class="form-select" required>
                        <option value="">Select</option>
                        <?php
                        foreach ($cities as $city) {
                            echo '<option value="'.$city.'" '.($to==$city?'selected':'').'>'.$city.'</option>';
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Travel Date</label>
                    <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($date) ?>" required>
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button class="btn btn-primary w-100"><i class="fas fa-search"></i></button>
                </div>
            </form>
        </div>

        <?php if ($from && $to && $date): ?>
            <h4 class="mb-4 text-secondary">
                Available Buses — <?= htmlspecialchars($from) ?> to <?= htmlspecialchars($to) ?> on <?= date('F j, Y', strtotime($date)) ?>
            </h4>

            <?php if (count($buses)): ?>
                <div class="row">
                    <?php foreach ($buses as $bus): ?>
                        <div class="col-md-6 mb-4">
                            <div class="card shadow-sm border-0 h-100">
                                <div class="card-body">
                                    <h5><i class="fas fa-bus text-primary me-2"></i><?= htmlspecialchars($bus['bus_number']) ?> — <?= ucfirst($bus['bus_type']) ?></h5>
                                    <p><?= htmlspecialchars($bus['from_city']) ?> → <?= htmlspecialchars($bus['to_city']) ?></p>
                                    <p><strong>Fare:</strong> UGX <?= number_format($bus['fare']) ?></p>
                                    <p><strong>Available Seats:</strong> <?= $bus['available_seats'] ?></p>
                                    
                                    <form method="POST">
                                        <input type="hidden" name="trip_id" value="<?= $bus['trip_id'] ?>">
                                        <input type="hidden" name="travel_date" value="<?= $date ?>">
                                        <div class="mb-2">
                                            <label class="form-label">Seat Number</label>
                                            <input type="text" name="seat_number" class="form-control" placeholder="e.g. A1" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Payment Method</label>
                                            <select name="payment_method" class="form-select" required>
                                                <option value="cash">Cash</option>
                                                <option value="mobile_money">Mobile Money</option>
                                                <option value="card">Card</option>
                                            </select>
                                        </div>
                                        <button type="submit" name="confirm_booking" class="btn btn-success w-100 fw-bold">
                                            <i class="fas fa-check-circle me-2"></i>Confirm Booking
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-warning text-center">No buses found for that route and date.</div>
            <?php endif; ?>
        <?php endif; ?>
    <?php else: ?>
        <!-- Booking Confirmation -->
        <div class="card shadow-lg border-0">
            <div class="card-header bg-success text-white text-center py-4">
                <h3><i class="fas fa-check-circle me-2"></i>Booking Confirmed!</h3>
            </div>
            <div class="card-body p-4">
                <h5 class="text-center mb-3">Booking reference: 
                    <strong class="text-primary"><?= htmlspecialchars($confirmation['booking_ref']) ?></strong>
                </h5>
                <p><strong>Bus Number:</strong> <?= htmlspecialchars($confirmation['bus_number']) ?></p>
                <p><strong>Route:</strong> <?= htmlspecialchars($confirmation['from_city']) ?> → <?= htmlspecialchars($confirmation['to_city']) ?></p>
                <p><strong>Seat:</strong> <?= htmlspecialchars($confirmation['seat_number']) ?></p>
                <p><strong>Fare:</strong> UGX <?= number_format($confirmation['fare']) ?></p>
                <p><strong>Payment Method:</strong> <?= ucfirst($confirmation['payment_method']) ?></p>
                <p><strong>Departure:</strong> <?= date('g:i A', strtotime($confirmation['departure_time'])) ?></p>
                <p><strong>Arrival:</strong> <?= date('g:i A', strtotime($confirmation['arrival_time'])) ?></p>
                <div class="text-center mt-4">
                    <a href="booking.php" class="btn btn-outline-primary me-2">Book Another Trip</a>
                    <a href="my_bookings.php" class="btn btn-success">View My Bookings</a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

<?php
// Start session
session_start();

// Check if user is logged in as admin
if (!isset($_SESSION['admin_id'])) {
    die('Access Denied. Please log in as an administrator.');
}

// Include config
require_once '../includes/config.php';
require_once '../includes/functions.php'; // Include functions for sanitizeInput

// Get action and booking ID
$action = isset($_GET['action']) ? $smartBus->sanitizeInput($_GET['action']) : 'list';
$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle Print Action
if ($action == 'print' && $booking_id > 0) {
    // Fetch the booking data - Using the same query structure as the original file
    $stmt = $pdo->prepare("
        SELECT 
            b.id,
            b.booking_ref,
            b.passenger_name,
            b.passenger_phone,
            b.passenger_email,
            b.seat_number,
            b.total_amount,
            b.status,
            b.payment_status,
            b.booking_date,
            u.full_name as user_name, -- Assuming 'printed by' is the admin who created the booking
            t.departure_date,
            t.departure_time,
            t.arrival_time,
            t.price as trip_price, -- Using trip price for total amount if needed
            r.from_city,
            r.to_city,
            bus.bus_number,
            bus.bus_type
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        JOIN trips t ON b.trip_id = t.id
        JOIN routes r ON t.route_id = r.id
        JOIN buses bus ON t.bus_id = bus.id
        WHERE b.id = ?
    ");
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        die('Booking not found.');
    }

    // Generate a unique code for the QR code (you can customize this)
    $qr_data = "WHITEBUS-{$booking['booking_ref']}-{$booking['id']}";

    // Format the date and time for display
    $issued_on = date('D jS M Y', strtotime($booking['booking_date'])) . ' - ' . date('h:i A', strtotime($booking['booking_date']));
    $paid_with = strtoupper($booking['payment_status']); // e.g., "PAID" becomes "CASH" or "CARD"

    // Set headers for printing
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: inline; filename="receipt_' . $booking['booking_ref'] . '.html"');

    // Output the receipt HTML
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Whitebus Receipt</title>
        <style>
            body {
                font-family: monospace, Courier, sans-serif;
                padding: 20px;
                max-width: 350px;
                margin: 0 auto;
                background: white;
            }
            .receipt {
                border: 1px solid #ccc;
                padding: 15px;
                background: white;
            }
            .header {
                text-align: center;
                margin-bottom: 15px;
                border-bottom: 1px dashed #999;
                padding-bottom: 10px;
            }
            .header h1 {
                margin: 0;
                font-size: 1.4em;
                letter-spacing: 1px;
            }
            .header p {
                margin: 3px 0;
                font-size: 0.8em;
                color: #666;
            }
            .detail-row {
                display: flex;
                justify-content: space-between;
                padding: 3px 0;
                font-size: 0.9em;
            }
            .label {
                font-weight: bold;
                min-width: 120px;
            }
            .value {
                flex: 1;
                text-align: left;
                padding-left: 5px;
            }
            .total {
                margin-top: 15px;
                padding-top: 10px;
                border-top: 1px dashed #999;
                font-size: 1.2em;
                font-weight: bold;
            }
            .qr-code {
                text-align: center;
                margin-top: 15px;
            }
            .footer {
                text-align: center;
                margin-top: 15px;
                font-size: 0.8em;
                color: #777;
                border-top: 1px dashed #999;
                padding-top: 10px;
            }
            @media print {
                body * {
                    visibility: visible !important;
                }
                .no-print {
                    display: none !important;
                }
                @page {
                    size: auto;
                    margin: 0;
                }
                body {
                    margin: 0;
                    padding: 0;
                }
            }
        </style>
    </head>
    <body>
        <div class="receipt">
            <div class="header">
                <h1>WHITEBUS TICKET</h1>
                <!-- Add your actual contact details here -->
                <p>+256 XXX XXX XXX | +256 XXX XXX XXX</p>
                <p>Your Bus Station Address</p>
                <p>Kampala, Uganda</p>
            </div>

            <div class="detail-row">
                <span class="label">Customer Name</span>
                <span class="value"><?php echo htmlspecialchars($booking['passenger_name']); ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Phone number</span>
                <span class="value"><?php echo htmlspecialchars($booking['passenger_phone']); ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Ticket Code</span>
                <span class="value"><?php echo htmlspecialchars($booking['booking_ref']); ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Seat No</span>
                <span class="value"><?php echo htmlspecialchars($booking['seat_number']); ?></span>
            </div>
            <div class="detail-row">
                <span class="label">From</span>
                <span class="value"><?php echo htmlspecialchars($booking['from_city']); ?></span>
            </div>
            <div class="detail-row">
                <span class="label">To</span>
                <span class="value"><?php echo htmlspecialchars($booking['to_city']); ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Bus</span>
                <span class="value"><?php echo htmlspecialchars($booking['bus_number']); ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Conductor</span>
                <span class="value">[Conductor Name]</span> <!-- Update this as needed -->
            </div>
            <div class="detail-row">
                <span class="label">Bus Route</span>
                <span class="value"><?php echo htmlspecialchars($booking['bus_type']); ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Paid with</span>
                <span class="value"><?php echo htmlspecialchars($paid_with); ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Issued On</span>
                <span class="value"><?php echo htmlspecialchars($issued_on); ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Printed By</span>
                <span class="value"><?php echo htmlspecialchars($booking['user_name']); ?></span>
            </div>

            <div class="total">
                PAID: UGX <?php echo number_format($booking['total_amount'], 0, '.', ','); ?>
                <br>
                CODE: <?php echo substr(md5($qr_data), 0, 6); ?> <!-- Simple 6-digit code -->
            </div>

            <div class="qr-code">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=<?php echo urlencode($qr_data); ?>" alt="QR Code">
            </div>

            <div class="footer">
                Thank you for travelling with us.
            </div>
        </div>

        <script>
            // Automatically trigger print when page loads
            window.onload = function() {
                window.print();
                // Optionally, close the window after printing
                // setTimeout(function() { window.close(); }, 500);
            };
        </script>
    </body>
    </html>
    <?php
    exit; // Stop execution here for print action
}

// --- The rest of your existing code for list, view, edit, create actions goes below ---
// Get filter parameters
$status_filter = isset($_GET['status']) ? $smartBus->sanitizeInput($_GET['status']) : '';
$search_filter = isset($_GET['search']) ? $smartBus->sanitizeInput($_GET['search']) : '';

// Build the query with filters
$query = "SELECT b.*, u.full_name as user_name, u.email as user_email, u.phone as user_phone,
                 t.departure_date, t.departure_time, t.arrival_time, t.price as trip_price,
                 r.from_city, r.to_city, r.distance_km, r.estimated_duration_minutes,
                 bus.bus_number, bus.bus_type, bus.total_seats
          FROM bookings b
          JOIN users u ON b.user_id = u.id
          JOIN trips t ON b.trip_id = t.id
          JOIN routes r ON t.route_id = r.id
          JOIN buses bus ON t.bus_id = bus.id";
$params = [];

if ($status_filter) {
    $query .= " WHERE b.status = ?";
    $params[] = $status_filter;
} else {
    $query .= " WHERE 1"; // Always true condition to allow adding more filters later
}

if ($search_filter) {
    $query .= " AND (b.booking_ref LIKE ? OR u.full_name LIKE ?)";
    $params[] = "%$search_filter%";
    $params[] = "%$search_filter%";
}

$query .= " ORDER BY b.booking_date DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

// Get booking details for view/edit
$booking = null;
if ($booking_id > 0) {
    $stmt = $pdo->prepare("SELECT b.*, u.full_name as user_name, u.email as user_email, u.phone as user_phone,
                           t.*, r.from_city, r.to_city, r.distance_km, r.estimated_duration_minutes,
                           bus.bus_number, bus.bus_type
                           FROM bookings b
                           JOIN users u ON b.user_id = u.id
                           JOIN trips t ON b.trip_id = t.id
                           JOIN routes r ON t.route_id = r.id
                           JOIN buses bus ON t.bus_id = bus.id
                           WHERE b.id = ?");
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch();
}

// Get users and trips for create form
$users_stmt = $pdo->query("SELECT id, full_name FROM users WHERE role = 'user' ORDER BY full_name");
$users = $users_stmt->fetchAll();

$trips_stmt = $pdo->query("SELECT t.id, t.departure_date, t.departure_time, r.from_city, r.to_city, t.price
                           FROM trips t
                           JOIN routes r ON t.route_id = r.id
                           WHERE t.status = 'active'
                           ORDER BY t.departure_date, t.departure_time");
$trips = $trips_stmt->fetchAll();

// Handle Create Booking
if (isset($_POST['create_booking'])) {
    $user_id = (int)$_POST['user_id'];
    $trip_id = (int)$_POST['trip_id'];
    $passenger_name = $smartBus->sanitizeInput($_POST['passenger_name']);
    $passenger_phone = $smartBus->sanitizeInput($_POST['passenger_phone']);
    $passenger_email = $smartBus->sanitizeInput($_POST['passenger_email']);
    $seat_number = $smartBus->sanitizeInput($_POST['seat_number']);
    $total_amount = (float)$_POST['total_amount'];

    try {
        // Generate unique booking reference
        $booking_ref = 'WB' . strtoupper(uniqid());

        $stmt = $pdo->prepare("INSERT INTO bookings (user_id, trip_id, booking_ref, passenger_name, passenger_phone, passenger_email, seat_number, total_amount, status, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'confirmed', 'paid')");
        $stmt->execute([$user_id, $trip_id, $booking_ref, $passenger_name, $passenger_phone, $passenger_email, $seat_number, $total_amount]);

        $_SESSION['success_message'] = 'Booking created successfully!';
        header('Location: bookings.php');
        exit;
    } catch (PDOException $e) {
        $error = 'Error creating booking: ' . $e->getMessage();
    }
}

// Handle Update Booking
if (isset($_POST['update_booking'])) {
    $booking_id = (int)$_POST['booking_id'];
    $status = $smartBus->sanitizeInput($_POST['status']);
    $payment_status = $smartBus->sanitizeInput($_POST['payment_status']);
    $seat_number = $smartBus->sanitizeInput($_POST['seat_number']);

    try {
        $stmt = $pdo->prepare("UPDATE bookings SET status = ?, payment_status = ?, seat_number = ? WHERE id = ?");
        $stmt->execute([$status, $payment_status, $seat_number, $booking_id]);

        $_SESSION['success_message'] = 'Booking updated successfully!';
        header('Location: bookings.php?action=view&id=' . $booking_id);
        exit;
    } catch (PDOException $e) {
        $error = 'Error updating booking: ' . $e->getMessage();
    }
}

$page_title = "Bookings Management";
include 'includes/header.php';
?>

<style>
    /* Add your existing CSS styles here */
    .bookings-table {background: white;border-radius: 12px;border: 1px solid #e5e7eb;overflow: hidden;box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);}
    .table th {background: #f8fafc;border-bottom: 2px solid #e5e7eb;font-weight: 600;color: #374151;padding: 1rem;}
    .table td {padding: 1rem;vertical-align: middle;}
    .status-badge {font-size: 0.75rem;padding: 0.4rem 0.8rem;border-radius: 20px;font-weight: 600;text-transform: uppercase;letter-spacing: 0.5px;}
</style>

<div class="admin-header">
    <div class="container-fluid">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="fas fa-ticket-alt text-white"></i>
                        </div>
                    </div>
                    <div>
                        <h1 class="h3 mb-1 fw-bold text-dark">
                            <?php
                            switch($action) {
                                case 'create': echo 'Create Booking'; break;
                                case 'view': echo 'Booking Details'; break;
                                case 'edit': echo 'Edit Booking'; break;
                                default: echo 'Bookings Management';
                            }
                            ?>
                        </h1>
                        <p class="text-muted mb-0">
                            <?php
                            switch($action) {
                                case 'create': echo 'Create a new booking manually'; break;
                                case 'view': echo 'View booking details and information'; break;
                                case 'edit': echo 'Update booking information'; break;
                                default: echo 'Manage all bus ticket bookings';
                            }
                            ?>
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 text-end">
                <?php if ($action == 'list'): ?>
                    <a href="bookings.php?action=create" class="btn btn-primary px-4"><i class="fas fa-plus-circle me-2"></i>Create Booking</a>
                <?php else: ?>
                    <a href="bookings.php" class="btn btn-outline-primary px-4"><i class="fas fa-arrow-left me-2"></i>Back to List</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <div class="col-md-9">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title mb-4">
                        <?php
                        switch($action) {
                            case 'create': echo 'New Booking Form'; break;
                            case 'view': echo 'Booking Details'; break;
                            case 'edit': echo 'Edit Booking'; break;
                            default: echo 'Bookings List';
                        }
                        ?>
                    </h4>

                    <?php if ($action == 'list'): ?>
                        <!-- Filters -->
                        <div class="filter-card mb-4">
                            <form method="GET" class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold">Status</label>
                                    <select class="form-select" name="status">
                                        <option value="">All Statuses</option>
                                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="confirmed" <?php echo $status_filter == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                        <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    </select>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label fw-semibold">Search</label>
                                    <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search_filter); ?>" placeholder="Search by booking ref or user name">
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary me-2"><i class="fas fa-search me-2"></i>Filter</button>
                                    <a href="bookings.php" class="btn btn-outline-secondary"><i class="fas fa-times me-2"></i>Clear</a>
                                </div>
                            </form>
                        </div>

                        <!-- Bookings Table -->
                        <div class="bookings-table">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Ref</th>
                                        <th>Passenger</th>
                                        <th>Trip</th>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bookings as $b): ?>
                                    <tr>
                                        <td><?php echo $b['id']; ?></td>
                                        <td><?php echo htmlspecialchars($b['booking_ref']); ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="me-3">
                                                    <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                                        <i class="fas fa-user text-white"></i>
                                                    </div>
                                                </div>
                                                <div>
                                                    <div class="fw-semibold"><?php echo htmlspecialchars($b['passenger_name']); ?></div>
                                                    <small class="text-muted"><?php echo htmlspecialchars($b['passenger_phone']); ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div><?php echo htmlspecialchars($b['from_city']); ?> - <?php echo htmlspecialchars($b['to_city']); ?></div>
                                            <small class="text-muted"><?php echo date('M j, Y', strtotime($b['departure_date'])); ?> | <?php echo $b['departure_time']; ?></small>
                                        </td>
                                        <td><?php echo date('M j, Y', strtotime($b['booking_date'])); ?></td>
                                        <td>UGX <?php echo number_format($b['total_amount'], 0); ?></td>
                                        <td>
                                            <span class="status-badge 
                                                <?php echo $b['status'] == 'confirmed' ? 'bg-success' : ''; ?>
                                                <?php echo $b['status'] == 'pending' ? 'bg-warning' : ''; ?>
                                                <?php echo $b['status'] == 'cancelled' ? 'bg-danger' : ''; ?>
                                                <?php echo $b['status'] == 'completed' ? 'bg-info' : ''; ?>">
                                                <?php echo ucfirst($b['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex">
                                                <a href="bookings.php?action=view&id=<?php echo $b['id']; ?>" class="btn btn-sm btn-outline-info action-btn me-1"><i class="fas fa-eye"></i></a>
                                                <a href="bookings.php?action=edit&id=<?php echo $b['id']; ?>" class="btn btn-sm btn-outline-warning action-btn me-1"><i class="fas fa-edit"></i></a>
                                                <a href="bookings.php?action=print&id=<?php echo $b['id']; ?>" class="btn btn-sm btn-outline-info action-btn me-1" target="_blank"><i class="fas fa-print"></i></a>
                                                <a href="bookings.php?action=download_pdf&id=<?php echo $b['id']; ?>" class="btn btn-sm btn-outline-success action-btn"><i class="fas fa-file-pdf"></i></a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($bookings)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">No bookings found matching your criteria.</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php elseif ($action == 'create' || $action == 'edit'): ?>
                        <!-- Create/Edit Booking Form -->
                        <div class="row justify-content-center">
                            <div class="col-lg-8">
                                <div class="form-card">
                                    <div class="card-header bg-transparent border-bottom py-3">
                                        <h5 class="mb-0 fw-bold"><?php echo $action == 'create' ? 'Create New Booking' : 'Edit Booking #' . $booking['booking_ref']; ?></h5>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST">
                                            <?php if ($action == 'edit'): ?>
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                <input type="hidden" name="update_booking" value="1">
                                            <?php else: ?>
                                                <input type="hidden" name="create_booking" value="1">
                                            <?php endif; ?>
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label fw-semibold">User</label>
                                                    <select class="form-select" name="user_id" required <?php echo $action == 'edit' ? 'disabled' : ''; ?>>
                                                        <option value="">Select User</option>
                                                        <?php foreach ($users as $user): ?>
                                                            <option value="<?php echo $user['id']; ?>"
                                                                <?php echo ($action == 'edit' && $booking['user_id'] == $user['id']) || (isset($_POST['user_id']) && $_POST['user_id'] == $user['id']) ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($user['full_name']); ?> (<?php echo htmlspecialchars($user['email']); ?>)
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label fw-semibold">Trip</label>
                                                    <select class="form-select" name="trip_id" required <?php echo $action == 'edit' ? 'disabled' : ''; ?>>
                                                        <option value="">Select Trip</option>
                                                        <?php foreach ($trips as $trip): ?>
                                                            <option value="<?php echo $trip['id']; ?>"
                                                                data-price="<?php echo $trip['price']; ?>"
                                                                <?php echo ($action == 'edit' && $booking['trip_id'] == $trip['id']) || (isset($_POST['trip_id']) && $_POST['trip_id'] == $trip['id']) ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($trip['from_city']); ?> - <?php echo htmlspecialchars($trip['to_city']); ?> (<?php echo $trip['departure_date']; ?> - <?php echo $trip['departure_time']; ?>) - UGX <?php echo number_format($trip['price'], 0); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-4 mb-3">
                                                    <label class="form-label fw-semibold">Passenger Name</label>
                                                    <input type="text" class="form-control" name="passenger_name" value="<?php echo $action == 'edit' ? htmlspecialchars($booking['passenger_name']) : (isset($_POST['passenger_name']) ? htmlspecialchars($_POST['passenger_name']) : ''); ?>" required>
                                                </div>
                                                <div class="col-md-4 mb-3">
                                                    <label class="form-label fw-semibold">Passenger Phone</label>
                                                    <input type="tel" class="form-control" name="passenger_phone" value="<?php echo $action == 'edit' ? htmlspecialchars($booking['passenger_phone']) : (isset($_POST['passenger_phone']) ? htmlspecialchars($_POST['passenger_phone']) : ''); ?>" required>
                                                </div>
                                                <div class="col-md-4 mb-3">
                                                    <label class="form-label fw-semibold">Passenger Email</label>
                                                    <input type="email" class="form-control" name="passenger_email" value="<?php echo $action == 'edit' ? htmlspecialchars($booking['passenger_email']) : (isset($_POST['passenger_email']) ? htmlspecialchars($_POST['passenger_email']) : ''); ?>" required>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label fw-semibold">Seat Number</label>
                                                    <input type="text" class="form-control" name="seat_number" value="<?php echo $action == 'edit' ? htmlspecialchars($booking['seat_number']) : (isset($_POST['seat_number']) ? htmlspecialchars($_POST['seat_number']) : ''); ?>" required>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label fw-semibold">Total Amount (UGX)</label>
                                                    <input type="number" class="form-control" name="total_amount" value="<?php echo $action == 'edit' ? $booking['total_amount'] : (isset($_POST['total_amount']) ? $_POST['total_amount'] : ''); ?>" step="1000" required>
                                                </div>
                                            </div>
                                            <?php if ($action == 'edit'): ?>
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label fw-semibold">Status</label>
                                                    <select class="form-select" name="status" required>
                                                        <option value="pending" <?php echo $booking['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                        <option value="confirmed" <?php echo $booking['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                        <option value="cancelled" <?php echo $booking['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                        <option value="completed" <?php echo $booking['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label fw-semibold">Payment Status</label>
                                                    <select class="form-select" name="payment_status" required>
                                                        <option value="pending" <?php echo $booking['payment_status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                        <option value="paid" <?php echo $booking['payment_status'] == 'paid' ? 'selected' : ''; ?>>Paid</option>
                                                        <option value="refunded" <?php echo $booking['payment_status'] == 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                            <div class="text-end">
                                                <button type="submit" class="btn btn-primary px-4">
                                                    <i class="fas fa-save me-2"></i>
                                                    <?php echo $action == 'create' ? 'Create Booking' : 'Update Booking'; ?>
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php elseif ($action == 'view'): ?>
                        <!-- Booking Details View -->
                        <?php if ($booking): ?>
                        <div class="booking-details-card">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Booking Reference:</span>
                                        <span class="detail-value fw-bold text-primary"><?php echo htmlspecialchars($booking['booking_ref']); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Passenger Name:</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($booking['passenger_name']); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Passenger Phone:</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($booking['passenger_phone']); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Passenger Email:</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($booking['passenger_email']); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Seat Number:</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($booking['seat_number']); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Total Amount:</span>
                                        <span class="detail-value fw-bold">UGX <?php echo number_format($booking['total_amount'], 0); ?></span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Status:</span>
                                        <span class="detail-value">
                                            <span class="status-badge 
                                                <?php echo $booking['status'] == 'confirmed' ? 'bg-success' : ''; ?>
                                                <?php echo $booking['status'] == 'pending' ? 'bg-warning' : ''; ?>
                                                <?php echo $booking['status'] == 'cancelled' ? 'bg-danger' : ''; ?>
                                                <?php echo $booking['status'] == 'completed' ? 'bg-info' : ''; ?>">
                                                <?php echo ucfirst($booking['status']); ?>
                                            </span>
                                        </span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Payment Status:</span>
                                        <span class="detail-value">
                                            <span class="status-badge 
                                                <?php echo $booking['payment_status'] == 'paid' ? 'bg-success' : ''; ?>
                                                <?php echo $booking['payment_status'] == 'pending' ? 'bg-warning' : ''; ?>
                                                <?php echo $booking['payment_status'] == 'refunded' ? 'bg-info' : ''; ?>">
                                                <?php echo ucfirst($booking['payment_status']); ?>
                                            </span>
                                        </span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Booking Date:</span>
                                        <span class="detail-value"><?php echo date('M j, Y g:i A', strtotime($booking['booking_date'])); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Trip Date:</span>
                                        <span class="detail-value"><?php echo date('M j, Y', strtotime($booking['departure_date'])); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Departure Time:</span>
                                        <span class="detail-value"><?php echo $booking['departure_time']; ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Trip Details -->
                            <div class="trip-details-section mt-4">
                                <h5 class="mb-3 fw-bold" style="color: #667eea;"><i class="fas fa-bus me-2"></i>Trip Information</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="detail-item">
                                            <span class="detail-label">Route:</span>
                                            <span class="detail-value"><?php echo htmlspecialchars($booking['from_city']); ?> - <?php echo htmlspecialchars($booking['to_city']); ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="detail-label">Distance:</span>
                                            <span class="detail-value"><?php echo $booking['distance_km']; ?> km</span>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="detail-item">
                                            <span class="detail-label">Bus Number:</span>
                                            <span class="detail-value"><?php echo htmlspecialchars($booking['bus_number']); ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="detail-label">Bus Type:</span>
                                            <span class="detail-value"><?php echo htmlspecialchars($booking['bus_type']); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- User Details -->
                            <div class="user-details-section mt-4">
                                <h5 class="mb-3 fw-bold" style="color: #667eea;"><i class="fas fa-user me-2"></i>Booked By</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="detail-item">
                                            <span class="detail-label">Name:</span>
                                            <span class="detail-value"><?php echo htmlspecialchars($booking['user_name']); ?></span>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="detail-item">
                                            <span class="detail-label">Email:</span>
                                            <span class="detail-value"><?php echo htmlspecialchars($booking['user_email']); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 text-end">
                            <a href="bookings.php?action=edit&id=<?php echo $booking['id']; ?>" class="btn btn-warning btn-sm me-2"><i class="fas fa-edit me-2"></i>Edit</a>
                            <a href="bookings.php?action=print&id=<?php echo $booking['id']; ?>" class="btn btn-info btn-sm me-2" target="_blank"><i class="fas fa-print me-2"></i>Print</a>
                            <a href="bookings.php?action=download_pdf&id=<?php echo $booking['id']; ?>" class="btn btn-success btn-sm"><i class="fas fa-file-pdf me-2"></i>Download PDF</a>
                        </div>
                        <?php else: ?>
                            <div class="alert alert-danger">Booking not found.</div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include footer -->
<?php include 'includes/footer.php'; ?>
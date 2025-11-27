<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Check if an ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error_message'] = "Invalid booking ID.";
    header('Location: bookings.php');
    exit;
}

$booking_id = intval($_GET['id']);

try {
    // Fetch booking details with related data
    $stmt = $pdo->prepare("
        SELECT 
            b.id as booking_id,
            b.ticket_code,
            b.seat_number,
            b.payment_method,
            b.total_amount,
            b.status,
            b.created_at,
            u.full_name as customer_name,
            u.phone as phone_number,
            t.departure_time,
            t.arrival_time,
            r.departure_city as from_city,
            r.arrival_city as to_city,
            r.distance,
            r.base_price,
            bu.bus_number,
            bu.bus_type,
            c.name as conductor_name,
            CONCAT(r.departure_city, ' - ', r.arrival_city) as route_name
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        JOIN trips t ON b.trip_id = t.id
        JOIN routes r ON t.route_id = r.id
        JOIN buses bu ON t.bus_id = bu.id
        LEFT JOIN conductors c ON t.conductor_id = c.id
        WHERE b.id = ?
    ");
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        $_SESSION['error_message'] = "Booking not found.";
        header('Location: bookings.php');
        exit;
    }

    // Get the admin who printed this ticket (optional, for "Printed By" field)
    $printed_by = $_SESSION['admin_name'] ?? 'Admin User'; // You might need to store admin name in session or fetch it

} catch (PDOException $e) {
    error_log("Ticket print error: " . $e->getMessage());
    $_SESSION['error_message'] = "Error fetching booking details.";
    header('Location: bookings.php');
    exit;
}

$page_title = "Print Ticket";
include 'includes/header.php';
?>

<style>
    /* Print Styles */
    @media print {
        body {
            margin: 0;
            padding: 0;
            font-family: 'Courier New', Courier, monospace;
            font-size: 12pt;
            line-height: 1.4;
            color: #000;
            background: #fff;
        }
        .container-fluid, .row, .col-lg-10, .card, .card-header, .card-body {
            padding: 0;
            margin: 0;
            border: none;
            box-shadow: none;
            background: transparent;
        }
        .print-ticket {
            width: 80mm; /* Standard thermal printer width */
            margin: 0 auto;
            padding: 5mm;
            font-size: 10pt;
            line-height: 1.3;
            border: none;
            box-shadow: none;
            background: #fff;
            position: relative;
        }
        .ticket-header {
            text-align: center;
            margin-bottom: 5mm;
            padding-bottom: 5mm;
            border-bottom: 1px dashed #000;
        }
        .ticket-header h1 {
            font-size: 16pt;
            font-weight: bold;
            margin: 0;
            letter-spacing: 1px;
        }
        .ticket-header p {
            font-size: 8pt;
            margin: 2pt 0;
            line-height: 1;
        }
        .ticket-details {
            margin-bottom: 5mm;
            padding-bottom: 5mm;
            border-bottom: 1px dashed #000;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            margin: 2pt 0;
        }
        .detail-label {
            font-weight: bold;
            min-width: 70pt;
        }
        .detail-value {
            text-align: right;
            max-width: 150pt;
            word-wrap: break-word;
        }
        .payment-info {
            margin-bottom: 5mm;
            padding-bottom: 5mm;
            border-bottom: 1px dashed #000;
        }
        .payment-amount {
            font-size: 16pt;
            font-weight: bold;
            text-align: center;
            margin: 5pt 0;
        }
        .qr-code-container {
            text-align: center;
            margin-top: 5mm;
        }
        .qr-code {
            width: 30mm;
            height: 30mm;
            margin: 0 auto;
        }
        .thank-you {
            text-align: center;
            font-size: 8pt;
            margin-top: 5mm;
            font-style: italic;
        }
        .no-print {
            display: none;
        }
    }

    /* Screen Styles */
    @media screen {
        body {
            background: #f8fafc;
            padding: 20px;
        }
        .container-fluid {
            padding: 0;
        }
        .print-ticket {
            width: 80mm;
            margin: 20px auto;
            padding: 10px;
            background: #fff;
            border: 1px solid #e5e7eb;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            font-family: 'Courier New', Courier, monospace;
            font-size: 12pt;
            line-height: 1.4;
        }
        .ticket-header {
            text-align: center;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px dashed #ccc;
        }
        .ticket-header h1 {
            font-size: 18pt;
            font-weight: bold;
            margin: 0;
            letter-spacing: 1px;
        }
        .ticket-header p {
            font-size: 9pt;
            margin: 2pt 0;
            line-height: 1;
        }
        .ticket-details {
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px dashed #ccc;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            margin: 3pt 0;
        }
        .detail-label {
            font-weight: bold;
            min-width: 80pt;
        }
        .detail-value {
            text-align: right;
            max-width: 160pt;
            word-wrap: break-word;
        }
        .payment-info {
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px dashed #ccc;
        }
        .payment-amount {
            font-size: 18pt;
            font-weight: bold;
            text-align: center;
            margin: 5pt 0;
        }
        .qr-code-container {
            text-align: center;
            margin-top: 10px;
        }
        .qr-code {
            width: 40mm;
            height: 40mm;
            margin: 0 auto;
        }
        .thank-you {
            text-align: center;
            font-size: 9pt;
            margin-top: 10px;
            font-style: italic;
        }
        .btn-print {
            display: block;
            width: 100%;
            margin-top: 20px;
            padding: 10px;
            font-size: 14pt;
            font-weight: bold;
            text-align: center;
        }
    }
</style>

<div class="container-fluid">
    <?php include 'includes/sidebar.php'; ?>
    <!-- Main Content -->
    <div class="col-lg-10">
        <div class="page-header">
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
                                <h1 class="h3 mb-1 fw-bold text-dark">Print Ticket</h1>
                                <p class="text-muted mb-0">View and print your bus ticket</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 text-end">
                        <button class="btn btn-primary px-4 py-2 rounded-pill" onclick="window.print()">
                            <i class="fas fa-print me-2"></i>Print Ticket
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-10 mx-auto">
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">Ticket Preview</h5>
                    </div>
                    <div class="card-body">
                        <!-- The actual ticket -->
                        <div class="print-ticket">
                            <!-- Header -->
                            <div class="ticket-header">
                                <h1>LINK BUS TICKET</h1>
                                <p>+256 751 206 424 | +256 782 099 992</p>
                                <p>1st Floor Solar House</p>
                                <p>Plot 63 Muteesa I Road, Katwe</p>
                            </div>

                            <!-- Booking Details -->
                            <div class="ticket-details">
                                <div class="detail-row">
                                    <span class="detail-label">Customer Name</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($booking['customer_name']); ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Phone number</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($booking['phone_number']); ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Ticket Code</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($booking['ticket_code']); ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Seat No</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($booking['seat_number']); ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">From</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($booking['from_city']); ?> Terminal</span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">To</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($booking['to_city']); ?> Terminal</span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Bus</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($booking['bus_type'] . ' - ' . $booking['bus_number']); ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Conductor</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($booking['conductor_name'] ?: 'Not Assigned'); ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Bus Route</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($booking['route_name']); ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Paid with</span>
                                    <span class="detail-value"><?php echo strtoupper(htmlspecialchars($booking['payment_method'])); ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Issued On</span>
                                    <span class="detail-value"><?php echo date('D jS M Y', strtotime($booking['created_at'])) . '-' . date('h:i a', strtotime($booking['created_at'])); ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Printed By</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($printed_by); ?></span>
                                </div>
                            </div>

                            <!-- Payment Info -->
                            <div class="payment-info">
                                <div class="payment-amount">
                                    PAID: UGX <?php echo number_format($booking['total_amount'], 0, '.', ','); ?>
                                </div>
                                <div class="payment-amount">
                                    CODE: <?php echo substr($booking['ticket_code'], -6); ?>
                                </div>
                            </div>

                            <!-- QR Code -->
                            <div class="qr-code-container">
                                <!-- Generate QR Code using a library like endroid/QRCode or a CDN service -->
                                <!-- For simplicity, we'll use a placeholder. In a real app, generate this dynamically -->
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=<?php echo urlencode('BOOKING_ID:' . $booking['booking_id'] . '|TICKET:' . $booking['ticket_code'] . '|AMOUNT:' . $booking['total_amount']); ?>" alt="QR Code" class="qr-code">
                            </div>

                            <!-- Thank You Message -->
                            <div class="thank-you">
                                Thank you for travelling with us.
                            </div>
                        </div>

                        <!-- Print Button for Screen -->
                        <button class="btn btn-primary btn-print no-print" onclick="window.print()">
                            <i class="fas fa-print me-2"></i>Print This Ticket
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
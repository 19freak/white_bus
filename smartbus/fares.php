<?php


require_once 'includes/config.php';
require_once 'includes/functions.php';
// session_start();

$page_title = "Fares & Routes";


// AJAX Request Handlers



if (isset($_GET['ajax']) && $_GET['ajax'] === 'routes') {
    header('Content-Type: application/json');
    
    try {
        $from_city = trim($_GET['from_city'] ?? '');
        $to_city   = trim($_GET['to_city'] ?? '');

        $sql = "
            SELECT 
                r.id, 
                r.from_city, 
                r.to_city, 
                r.distance_km, 
                r.estimated_duration_minutes AS duration, 
                r.base_price AS fare,
                COUNT(DISTINCT t.id) AS trip_count
            FROM routes r
            LEFT JOIN trips t ON r.id = t.route_id AND t.status = 'active'
            WHERE r.status = 'active'
        ";

        $params = [];
        
        if (!empty($from_city)) {
            $sql .= " AND LOWER(r.from_city) LIKE LOWER(:from_city)";
            $params[':from_city'] = "%$from_city%";
        }
        
        if (!empty($to_city)) {
            $sql .= " AND LOWER(r.to_city) LIKE LOWER(:to_city)";
            $params[':to_city'] = "%$to_city%";
        }

        $sql .= " GROUP BY r.id ORDER BY r.from_city, r.to_city";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $routes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $routes]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error fetching routes']);
    }
    exit;
}

/**
 * Fetch available buses for a specific route
 */
if (isset($_GET['ajax']) && $_GET['ajax'] === 'buses' && isset($_GET['route_id'])) {
    header('Content-Type: application/json');
    
    try {
        $route_id = filter_var($_GET['route_id'], FILTER_VALIDATE_INT);
        
        if (!$route_id) {
            throw new Exception('Invalid route ID');
        }

        $stmt = $pdo->prepare("
            SELECT id, bus_name, capacity, bus_type 
            FROM buses 
            WHERE status = 'active'
            ORDER BY bus_name
        ");
        $stmt->execute();
        
        $buses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $buses]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error fetching buses']);
    }
    exit;
}

/**
 * Handle booking creation
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'book') {
    header('Content-Type: application/json');
    
    try {
        // Validate user session
        if (!isset($_SESSION['user_id'])) {
            throw new Exception('Please log in to make a booking');
        }

        // Validate and sanitize input
        $user_id     = $_SESSION['user_id'];
        $route_id    = filter_var($_POST['route_id'], FILTER_VALIDATE_INT);
        $bus_id      = filter_var($_POST['bus_id'], FILTER_VALIDATE_INT);
        $seat_number = trim($_POST['seat_number']);
        $travel_date = $_POST['travel_date'];

        // Validation
        if (!$route_id || !$bus_id) {
            throw new Exception('Invalid route or bus selection');
        }

        if (empty($seat_number)) {
            throw new Exception('Seat number is required');
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $travel_date)) {
            throw new Exception('Invalid date format');
        }

        if (strtotime($travel_date) < strtotime(date('Y-m-d'))) {
            throw new Exception('Travel date cannot be in the past');
        }

        // Check if seat is already booked
        $checkStmt = $pdo->prepare("
            SELECT id FROM bookings 
            WHERE bus_id = ? 
            AND seat_number = ? 
            AND travel_date = ? 
            AND status != 'cancelled'
        ");
        $checkStmt->execute([$bus_id, $seat_number, $travel_date]);
        
        if ($checkStmt->fetch()) {
            throw new Exception('This seat is already booked for the selected date');
        }

        // Generate unique booking reference
        $reference = 'BKG' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));

        // Insert booking
        $stmt = $pdo->prepare("
            INSERT INTO bookings 
            (booking_ref, user_id, route_id, bus_id, seat_number, travel_date, status, payment_status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, 'confirmed', 'pending', NOW())
        ");
        
        $stmt->execute([
            $reference, 
            $user_id, 
            $route_id, 
            $bus_id, 
            $seat_number, 
            $travel_date
        ]);

        echo json_encode([
            'success' => true, 
            'reference' => $reference,
            'message' => 'Booking created successfully'
        ]);
        
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode([
            'success' => false, 
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

// =============================
// Load Initial Route Data
// =============================
try {
    $stmt = $pdo->query("
        SELECT 
            r.id, 
            r.from_city, 
            r.to_city, 
            r.distance_km, 
            r.estimated_duration_minutes AS duration, 
            r.base_price AS fare,
            COUNT(DISTINCT t.id) AS trip_count
        FROM routes r
        LEFT JOIN trips t ON r.id = t.route_id AND t.status = 'active'
        WHERE r.status = 'active'
        GROUP BY r.id
        ORDER BY r.from_city, r.to_city
    ");
    $routes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $routes = [];
    $error_message = "Error loading routes. Please try again later.";
}

include 'includes/header.php';
?>

<div class="container my-5">
    <!-- Page Header -->
    <div class="text-center mb-5">
        <h1 class="display-5 fw-bold text-primary mb-2">Available Routes & Fares</h1>
        <p class="text-muted">Search and book your journey with ease</p>
    </div>

    <!-- Error Message -->
    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?= htmlspecialchars($error_message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Search Form -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form id="filterForm" class="row g-3">
                <div class="col-md-5">
                    <label for="from_city_search" class="form-label">
                        <i class="bi bi-geo-alt-fill text-primary me-1"></i>From
                    </label>
                    <input 
                        type="text" 
                        class="form-control form-control-lg" 
                        id="from_city_search" 
                        name="from_city" 
                        placeholder="Enter departure city"
                        autocomplete="off"
                    >
                </div>
                <div class="col-md-5">
                    <label for="to_city_search" class="form-label">
                        <i class="bi bi-geo-fill text-success me-1"></i>To
                    </label>
                    <input 
                        type="text" 
                        class="form-control form-control-lg" 
                        id="to_city_search" 
                        name="to_city" 
                        placeholder="Enter destination city"
                        autocomplete="off"
                    >
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-lg w-100">
                        <i class="bi bi-search me-1"></i>Search
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Loading Indicator -->
    <div id="loadingIndicator" class="text-center py-5 d-none">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
        <p class="mt-3 text-muted">Searching routes...</p>
    </div>

    <!-- Routes Table -->
    <div id="routesContainer" class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 5%">#</th>
                            <th style="width: 20%">From</th>
                            <th style="width: 20%">To</th>
                            <th class="text-center" style="width: 12%">Distance</th>
                            <th class="text-center" style="width: 12%">Duration</th>
                            <th class="text-end" style="width: 15%">Fare</th>
                            <th class="text-center" style="width: 8%">Trips</th>
                            <th class="text-center" style="width: 8%">Action</th>
                        </tr>
                    </thead>
                    <tbody id="routesTable">
                        <?php if (empty($routes)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox display-4 d-block mb-3"></i>
                                    No routes available
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($routes as $i => $r): ?>
                                <tr>
                                    <td class="text-center text-muted"><?= $i + 1 ?></td>
                                    <td>
                                        <i class="bi bi-geo-alt-fill text-primary me-2"></i>
                                        <strong><?= htmlspecialchars($r['from_city']) ?></strong>
                                    </td>
                                    <td>
                                        <i class="bi bi-geo-fill text-success me-2"></i>
                                        <strong><?= htmlspecialchars($r['to_city']) ?></strong>
                                    </td>
                                    <td class="text-center"><?= number_format($r['distance_km']) ?> km</td>
                                    <td class="text-center"><?= number_format($r['duration'] / 60, 1) ?> hrs</td>
                                    <td class="text-end">
                                        <span class="badge bg-success-subtle text-success fs-6 fw-semibold">
                                            UGX <?= number_format($r['fare']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-info-subtle text-info"><?= $r['trip_count'] ?></span>
                                    </td>
                                    <td class="text-center">
                                        <a 
                                            href="booking.php?from=<?= urlencode($r['from_city']) ?>&to=<?= urlencode($r['to_city']) ?>&date=<?= date('Y-m-d') ?>" 
                                            class="btn btn-success btn-sm"
                                        >
                                            <i class="bi bi-ticket-perforated me-1"></i>Book
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// =============================
// Global Variables & Utilities
// =============================
const routesTable = document.getElementById('routesTable');
const loadingIndicator = document.getElementById('loadingIndicator');
const routesContainer = document.getElementById('routesContainer');

// Utility: Show loading state
function showLoading(show = true) {
    if (show) {
        loadingIndicator.classList.remove('d-none');
        routesContainer.classList.add('d-none');
    } else {
        loadingIndicator.classList.add('d-none');
        routesContainer.classList.remove('d-none');
    }
}

// Utility: Show toast notification
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `alert alert-${type} alert-dismissible fade show position-fixed top-0 start-50 translate-middle-x mt-3`;
    toast.style.zIndex = '9999';
    toast.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 5000);
}

// Utility: Escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Utility: Format currency
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-UG').format(amount);
}

// =============================
// Route Search & Display
// =============================

// Render routes table
function renderRoutes(routes) {
    if (!routes || routes.length === 0) {
        routesTable.innerHTML = `
            <tr>
                <td colspan="8" class="text-center py-5 text-muted">
                    <i class="bi bi-inbox display-4 d-block mb-3"></i>
                    <p class="mb-0">No routes found matching your search</p>
                </td>
            </tr>
        `;
        return;
    }

    routesTable.innerHTML = routes.map((r, i) => `
        <tr>
            <td class="text-center text-muted">${i + 1}</td>
            <td>
                <i class="bi bi-geo-alt-fill text-primary me-2"></i>
                <strong>${escapeHtml(r.from_city)}</strong>
            </td>
            <td>
                <i class="bi bi-geo-fill text-success me-2"></i>
                <strong>${escapeHtml(r.to_city)}</strong>
            </td>
            <td class="text-center">${formatCurrency(r.distance_km)} km</td>
            <td class="text-center">${(r.duration / 60).toFixed(1)} hrs</td>
            <td class="text-end">
                <span class="badge bg-success-subtle text-success fs-6 fw-semibold">
                    UGX ${formatCurrency(r.fare)}
                </span>
            </td>
            <td class="text-center">
                <span class="badge bg-info-subtle text-info">${r.trip_count}</span>
            </td>
            <td class="text-center">
                <a 
                    href="booking.php?from=${encodeURIComponent(r.from_city)}&to=${encodeURIComponent(r.to_city)}&date=${new Date().toISOString().split('T')[0]}" 
                    class="btn btn-success btn-sm"
                >
                    <i class="bi bi-ticket-perforated me-1"></i>Book
                </a>
            </td>
        </tr>
    `).join('');
}

// Handle search form submission
document.getElementById('filterForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const from = formData.get('from_city').trim();
    const to = formData.get('to_city').trim();

    showLoading(true);

    try {
        const response = await fetch(
            `fare.php?ajax=routes&from_city=${encodeURIComponent(from)}&to_city=${encodeURIComponent(to)}`
        );
        
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }

        const result = await response.json();
        
        if (result.success) {
            renderRoutes(result.data);
        } else {
            showToast(result.message || 'Error loading routes', 'danger');
        }
    } catch (error) {
        console.error('Search error:', error);
        showToast('Failed to search routes. Please try again.', 'danger');
    } finally {
        showLoading(false);
    }
});

// =============================
// Booking Modal
// =============================

// Open booking modal
async function openBookingModal(route) {
    // Populate route information
    document.getElementById('route_id').value = route.id;
    document.getElementById('from_city_modal').value = route.from_city;
    document.getElementById('to_city_modal').value = route.to_city;
    document.getElementById('route_display').textContent = 
        `${route.from_city} → ${route.to_city}`;
    document.getElementById('fare_display').textContent = `UGX ${formatCurrency(route.fare)}`;

    // Reset form
    document.getElementById('bookingForm').reset();
    document.getElementById('bookingForm').classList.remove('was-validated');

    // Load buses
    const busSelect = document.getElementById('bus_id');
    busSelect.innerHTML = '<option value="">Loading buses...</option>';
    busSelect.disabled = true;

    try {
        const response = await fetch(`fare.php?ajax=buses&route_id=${route.id}`);
        const result = await response.json();

        if (result.success && result.data.length > 0) {
            busSelect.innerHTML = `
                <option value="">-- Select a bus --</option>
                ${result.data.map(b => 
                    `<option value="${b.id}">${escapeHtml(b.bus_name)} ${b.bus_type ? `(${b.bus_type})` : ''}</option>`
                ).join('')}
            `;
            busSelect.disabled = false;
        } else {
            busSelect.innerHTML = '<option value="">No buses available</option>';
            showToast('No buses available for this route', 'warning');
        }
    } catch (error) {
        console.error('Error loading buses:', error);
        busSelect.innerHTML = '<option value="">Error loading buses</option>';
        showToast('Failed to load buses', 'danger');
    }

    modal.show();
}

// Event delegation for book buttons
document.addEventListener('click', (e) => {
    if (e.target.closest('.bookBtn')) {
        const button = e.target.closest('.bookBtn');
        try {
            const route = JSON.parse(button.dataset.route);
            openBookingModal(route);
        } catch (error) {
            console.error('Error parsing route data:', error);
            showToast('Error loading route information', 'danger');
        }
    }
});

// Handle booking form submission
document.getElementById('bookingForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    // Validate form
    if (!e.target.checkValidity()) {
        e.target.classList.add('was-validated');
        return;
    }

    const submitBtn = document.getElementById('confirmBookingBtn');
    const originalText = submitBtn.innerHTML;
    
    // Disable button and show loading
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';

    try {
        const formData = new FormData(e.target);
        formData.append('ajax', 'book');

        const response = await fetch('fare.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            modal.hide();
            showToast('Booking created successfully! Redirecting...', 'success');
            
            // Redirect to booking details page
            setTimeout(() => {
                window.location.href = `bookings.php?ref=${result.reference}`;
            }, 1500);
        } else {
            showToast(result.message || 'Booking failed. Please try again.', 'danger');
        }
    } catch (error) {
        console.error('Booking error:', error);
        showToast('An error occurred while processing your booking. Please try again.', 'danger');
    } finally {
        // Re-enable button
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    }
});

// Reset validation on modal close
document.getElementById('bookingModal').addEventListener('hidden.bs.modal', () => {
    document.getElementById('bookingForm').classList.remove('was-validated');
});
</script>

<?php include 'includes/footer.php'; ?>
<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$page_title = "Manage Bookings";
include 'includes/header.php';

// --- Handle actions ---
$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);

// Delete booking
if ($action === 'delete' && $id > 0) {
    try {
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['success_message'] = "Booking deleted successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error deleting booking: " . $e->getMessage();
    }
    header('Location: manage_bookings.php');
    exit;
}

// Update booking status
if (($_POST['action'] ?? '') === 'update_status') {
    $booking_id = intval($_POST['booking_id']);
    $status = trim($_POST['status']);
    
    if (!empty($booking_id) && !empty($status)) {
        try {
            $stmt = $pdo->prepare("UPDATE bookings SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$status, $booking_id]);
            $_SESSION['success_message'] = "Booking status updated successfully!";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error updating booking status: " . $e->getMessage();
        }
    } else {
        $_SESSION['error_message'] = "Invalid booking ID or status.";
    }

    header('Location: manage_bookings.php');
    exit;
}

// --- Search & Filters ---
$search = trim($_GET['search'] ?? '');
$status_filter = trim($_GET['status'] ?? '');
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Simple query using only bookings table
$query = "
    SELECT 
        b.*,
        b.booking_date as travel_date
    FROM bookings b
    WHERE 1=1
";

$params = [];

// Apply filters dynamically
if ($search !== '') {
    $query .= " AND (b.booking_ref LIKE ? OR b.passenger_name LIKE ? OR b.passenger_email LIKE ? OR b.passenger_phone LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
}

if ($status_filter !== '') {
    $query .= " AND b.status = ?";
    $params[] = $status_filter;
}

if ($date_from !== '') {
    $query .= " AND DATE(b.booking_date) >= ?";
    $params[] = $date_from;
}

if ($date_to !== '') {
    $query .= " AND DATE(b.booking_date) <= ?";
    $params[] = $date_to;
}

$query .= " ORDER BY b.booking_date DESC";

// --- Pagination ---
$items_per_page = 10;
$current_page = max(1, intval($_GET['page'] ?? 1));
$offset = ($current_page - 1) * $items_per_page;

// Total count for pagination
$count_query = "SELECT COUNT(*) AS total FROM ($query) AS filtered";
$stmt = $pdo->prepare($count_query);
$stmt->execute($params);
$total_items = $stmt->fetch()['total'] ?? 0;
$total_pages = max(1, ceil($total_items / $items_per_page));

// Add LIMIT/OFFSET
$query .= " LIMIT ? OFFSET ?";
$params[] = $items_per_page;
$params[] = $offset;

// Fetch data
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Status statistics ---
$status_counts_stmt = $pdo->query("
    SELECT status, COUNT(*) AS count 
    FROM bookings 
    GROUP BY status
");
$status_counts = $status_counts_stmt->fetchAll(PDO::FETCH_ASSOC);
?>


<style>
    :root {
        --primary: #1a56db;
        --primary-dark: #1e3a8a;
        --secondary: #0e9f6e;
        --warning: #f59e0b;
        --danger: #dc2626;
        --info: #3b82f6;
        --dark: #1f2937;
        --light: #f9fafb;
        --gray: #6b7280;
        --border: #e5e7eb;
    }
    
    .page-header {
        background: white;
        border-bottom: 1px solid var(--border);
        padding: 1.5rem 0;
        margin-bottom: 2rem;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }
    
    .filter-card {
        background: white;
        border-radius: 16px;
        border: 1px solid var(--border);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        margin-bottom: 2rem;
    }
    
    .booking-card {
        background: white;
        border-radius: 16px;
        border: 1px solid var(--border);
        transition: all 0.3s ease;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        margin-bottom: 1.5rem;
        overflow: hidden;
    }
    
    .booking-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    }
    
    .booking-header {
        background: linear-gradient(135deg, var(--light) 0%, #f8fafc 100%);
        border-bottom: 1px solid var(--border);
        padding: 1.25rem 1.5rem;
    }
    
    .booking-body {
        padding: 1.5rem;
    }
    
    .status-badge {
        font-size: 0.75rem;
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .route-info {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        color: white;
        border-radius: 12px;
        padding: 1rem;
        margin: 1rem 0;
    }
    
    .info-item {
        display: flex;
        align-items: center;
        margin-bottom: 0.5rem;
        font-size: 0.9rem;
    }
    
    .info-item i {
        width: 20px;
        margin-right: 0.5rem;
        opacity: 0.9;
    }
    
    .action-buttons .btn {
        border-radius: 10px;
        font-weight: 600;
        padding: 0.5rem 1rem;
        margin-right: 0.5rem;
        margin-bottom: 0.5rem;
    }
    
    .pagination .page-link {
        border-radius: 10px;
        margin: 0 0.25rem;
        border: 1px solid var(--border);
        color: var(--dark);
        font-weight: 500;
    }
    
    .pagination .page-item.active .page-link {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        border-color: var(--primary);
    }
    
    .filter-badge {
        background: var(--light);
        border: 1px solid var(--border);
        border-radius: 20px;
        padding: 0.5rem 1rem;
        margin-right: 0.5rem;
        margin-bottom: 0.5rem;
        display: inline-flex;
        align-items: center;
        font-size: 0.875rem;
        font-weight: 500;
    }
    
    .filter-badge .close {
        margin-left: 0.5rem;
        cursor: pointer;
        opacity: 0.7;
    }
    
    .filter-badge .close:hover {
        opacity: 1;
    }
    
    .stats-card {
        background: white;
        border-radius: 12px;
        border: 1px solid var(--border);
        padding: 1.5rem;
        text-align: center;
        transition: all 0.3s ease;
    }
    
    .stats-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 15px -3px rgba(0, 0, 0, 0.1);
    }
    
    .stats-value {
        font-size: 2rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
    }
    
    .stats-label {
        color: var(--gray);
        font-weight: 600;
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .empty-state {
        text-align: center;
        padding: 3rem 2rem;
        color: var(--gray);
    }
    
    .empty-state i {
        font-size: 4rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }
</style>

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
                        <h1 class="h3 mb-1 fw-bold text-dark">Manage Bookings</h1>
                        <p class="text-muted mb-0">View and manage all bus bookings</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 text-end">
                <a href="manage_bookings.php?action=create" class="btn btn-primary px-4 py-2 rounded-pill">
                    <i class="fas fa-plus-circle me-2"></i>Create Booking
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <?php include 'includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="col-lg-10">
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <?php foreach ($status_counts as $stat): ?>
                <div class="col-md-2 mb-3">
                    <div class="stats-card">
                        <div class="stats-value text-<?php 
                            echo $stat['status'] == 'confirmed' ? 'success' : 
                                 ($stat['status'] == 'pending' ? 'warning' : 
                                 ($stat['status'] == 'cancelled' ? 'danger' : 'secondary')); 
                        ?>">
                            <?php echo $stat['count']; ?>
                        </div>
                        <div class="stats-label">
                            <?php echo ucfirst($stat['status']); ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <div class="col-md-2 mb-3">
                <div class="stats-card">
                    <div class="stats-value text-primary">
                        <?php echo $total_items; ?>
                    </div>
                    <div class="stats-label">
                        Total Bookings
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-card">
            <div class="card-body">
                <form method="GET" action="manage_bookings.php">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Search</label>
                            <input type="text" class="form-control rounded-pill" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Booking ref, name, email...">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Status</label>
                            <select class="form-select rounded-pill" name="status">
                                <option value="">All Status</option>
                                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold">From Date</label>
                            <input type="date" class="form-control rounded-pill" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold">To Date</label>
                            <input type="date" class="form-control rounded-pill" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary rounded-pill me-2 px-4">
                                <i class="fas fa-filter me-2"></i>Filter
                            </button>
                            <a href="manage_bookings.php" class="btn btn-outline-secondary rounded-pill px-4">
                                <i class="fas fa-refresh me-2"></i>Reset
                            </a>
                        </div>
                    </div>
                </form>

                <!-- Active Filters -->
                <?php if ($search || $status_filter || $date_from || $date_to): ?>
                    <div class="mt-3">
                        <small class="text-muted fw-semibold me-2">Active Filters:</small>
                        <?php if ($search): ?>
                            <span class="filter-badge">
                                Search: "<?php echo htmlspecialchars($search); ?>"
                                <a href="manage_bookings.php?<?php echo http_build_query(array_merge($_GET, ['search' => ''])); ?>" class="close">&times;</a>
                            </span>
                        <?php endif; ?>
                        <?php if ($status_filter): ?>
                            <span class="filter-badge">
                                Status: <?php echo ucfirst($status_filter); ?>
                                <a href="manage_bookings.php?<?php echo http_build_query(array_merge($_GET, ['status' => ''])); ?>" class="close">&times;</a>
                            </span>
                        <?php endif; ?>
                        <?php if ($date_from): ?>
                            <span class="filter-badge">
                                From: <?php echo htmlspecialchars($date_from); ?>
                                <a href="manage_bookings.php?<?php echo http_build_query(array_merge($_GET, ['date_from' => ''])); ?>" class="close">&times;</a>
                            </span>
                        <?php endif; ?>
                        <?php if ($date_to): ?>
                            <span class="filter-badge">
                                To: <?php echo htmlspecialchars($date_to); ?>
                                <a href="manage_bookings.php?<?php echo http_build_query(array_merge($_GET, ['date_to' => ''])); ?>" class="close">&times;</a>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Bookings List -->
        <div class="row">
            <div class="col-12">
                <?php if (empty($bookings)): ?>
                    <div class="empty-state">
                        <i class="fas fa-ticket-alt"></i>
                        <h5 class="text-muted mb-2">No Bookings Found</h5>
                        <p class="text-muted mb-4">No bookings match your current filters.</p>
                        <a href="manage_bookings.php" class="btn btn-primary rounded-pill px-4">
                            <i class="fas fa-refresh me-2"></i>Clear Filters
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($bookings as $booking): ?>
                        <div class="booking-card">
                            <div class="booking-header">
                                <div class="row align-items-center">
                                    <div class="col-md-4">
                                        <div class="d-flex align-items-center">
                                            <div class="bg-primary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                                <i class="fas fa-ticket-alt text-primary"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-1 fw-bold">#<?php echo $booking['booking_ref']; ?></h6>
                                                <small class="text-muted">Booked: <?php echo date('M j, Y g:i A', strtotime($booking['booking_date'])); ?></small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="fw-semibold"><?php echo htmlspecialchars($booking['passenger_name']); ?></div>
                                        <small class="text-muted"><?php echo htmlspecialchars($booking['passenger_email']); ?></small>
                                    </div>
                                    <div class="col-md-3">
                                        <span class="status-badge bg-<?php 
                                            echo $booking['status'] == 'confirmed' ? 'success' : 
                                                 ($booking['status'] == 'pending' ? 'warning' : 
                                                 ($booking['status'] == 'cancelled' ? 'danger' : 'secondary')); 
                                        ?>">
                                            <i class="fas fa-circle me-1 small"></i><?php echo ucfirst($booking['status']); ?>
                                        </span>
                                    </div>
                                    <div class="col-md-2 text-end">
                                        <div class="h5 mb-0 fw-bold text-success">UGX <?php echo number_format($booking['total_amount']); ?></div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="booking-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="route-info">
                                            <div class="row text-center">
                                                <div class="col-5">
                                                    <div class="fw-bold fs-5">N/A</div>
                                                    <small>Departure</small>
                                                </div>
                                                <div class="col-2">
                                                    <i class="fas fa-arrow-right text-warning"></i>
                                                </div>
                                                <div class="col-5">
                                                    <div class="fw-bold fs-5">N/A</div>
                                                    <small>Arrival</small>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="info-item">
                                            <i class="fas fa-bus text-muted"></i>
                                            <span>Bus Info: N/A</span>
                                        </div>
                                        <div class="info-item">
                                            <i class="fas fa-road text-muted"></i>
                                            <span>Distance: N/A • Price: N/A</span>
                                        </div>
                                        <div class="info-item">
                                            <i class="fas fa-user text-muted"></i>
                                            <span>Seat: <?php echo htmlspecialchars($booking['seat_number']); ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <i class="fas fa-phone text-muted"></i>
                                            <span><?php echo htmlspecialchars($booking['passenger_phone']); ?></span>
                                        </div>
                                        <div class="info-item">
                                            <i class="fas fa-credit-card text-muted"></i>
                                            <span>
                                                Payment: 
                                                <span class="fw-semibold text-<?php echo $booking['payment_status'] === 'completed' ? 'success' : 'warning'; ?>">
                                                    <?php echo ucfirst($booking['payment_status'] ?? 'pending'); ?>
                                                </span>
                                                <?php if ($booking['total_amount']): ?>
                                                    (UGX <?php echo number_format($booking['total_amount']); ?>)
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        <div class="info-item">
                                            <i class="fas fa-calendar text-muted"></i>
                                            <span>Travel: <?php echo date('M j, Y', strtotime($booking['booking_date'])); ?></span>
                                        </div>
                                        
                                        <div class="action-buttons mt-3">
                                            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#statusModal<?php echo $booking['id']; ?>">
                                                <i class="fas fa-edit me-1"></i>Update Status
                                            </button>
                                            <a href="bookings.php?action=view&id=<?php echo $booking['id']; ?>" class="btn btn-outline-info btn-sm">
                                                <i class="fas fa-eye me-1"></i>View Details
                                            </a>
                                            <a href="manage_bookings.php?action=edit&id=<?php echo $booking['id']; ?>" class="btn btn-outline-warning btn-sm">
                                                <i class="fas fa-edit me-1"></i>Edit
                                            </a>
                                            <button type="button" class="btn btn-outline-danger btn-sm" onclick="confirmDelete(<?php echo $booking['id']; ?>)">
                                                <i class="fas fa-trash me-1"></i>Delete
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Status Update Modal -->
                        <div class="modal fade" id="statusModal<?php echo $booking['id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-sm">
                                <div class="modal-content">
                                    <form method="POST" action="manage_bookings.php">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                        
                                        <div class="modal-header">
                                            <h6 class="modal-title fw-bold">Update Booking Status</h6>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Status</label>
                                                <select class="form-select" name="status" required>
                                                    <option value="pending" <?php echo $booking['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="confirmed" <?php echo $booking['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                    <option value="cancelled" <?php echo $booking['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                    <option value="completed" <?php echo $booking['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary rounded-pill">Update Status</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav aria-label="Bookings pagination">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?php echo $current_page == 1 ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page - 1])); ?>">
                                        <i class="fas fa-chevron-left me-1"></i>Previous
                                    </a>
                                </li>
                                
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $i == $current_page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                                
                                <li class="page-item <?php echo $current_page == $total_pages ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page + 1])); ?>">
                                        Next<i class="fas fa-chevron-right ms-1"></i>
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(bookingId) {
    if (confirm('Are you sure you want to delete this booking? This action cannot be undone.')) {
        window.location.href = 'manage_bookings.php?action=delete&id=' + bookingId;
    }
}

// Auto-close alerts after 5 seconds
setTimeout(() => {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);
</script>

<?php include 'includes/footer.php'; ?>
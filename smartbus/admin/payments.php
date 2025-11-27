<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$page_title = "Manage Payments";
include 'includes/header.php';

// Handle actions
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? 0;

// Update payment status
if ($_POST['action'] ?? '' === 'update_payment_status') {
    $payment_id = $_POST['payment_id'];
    $status = $_POST['status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE payments SET payment_status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$status, $payment_id]);
        
        // If payment is completed, update booking status to confirmed
        if ($status === 'completed') {
            $stmt = $pdo->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = (SELECT booking_id FROM payments WHERE id = ?)");
            $stmt->execute([$payment_id]);
        }
        
        $_SESSION['success_message'] = "Payment status updated successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error updating payment status: " . $e->getMessage();
    }
    header('Location: payments.php');
    exit;
}

// Refund payment
if ($action === 'refund' && $id) {
    try {
        $stmt = $pdo->prepare("UPDATE payments SET payment_status = 'refunded', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        
        // Update booking status to cancelled
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = (SELECT booking_id FROM payments WHERE id = ?)");
        $stmt->execute([$id]);
        
        $_SESSION['success_message'] = "Payment refunded successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error refunding payment: " . $e->getMessage();
    }
    header('Location: payments.php');
    exit;
}

// Search and filter parameters
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$payment_method = $_GET['payment_method'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$min_amount = $_GET['min_amount'] ?? '';
$max_amount = $_GET['max_amount'] ?? '';

// Build query with filters
$query = "
    SELECT p.*, 
           b.booking_ref, b.total_amount, b.status as booking_status,
           u.full_name as user_name, u.email as user_email, u.phone as user_phone,
           t.departure_time, t.arrival_time,
           r.from_city, r.to_city,
           bus.bus_number
    FROM payments p
    JOIN bookings b ON p.booking_id = b.id
    JOIN users u ON b.user_id = u.id
    JOIN trips t ON b.trip_id = t.id
    JOIN routes r ON t.route_id = r.id
    JOIN buses bus ON t.bus_id = bus.id
    WHERE 1=1
";

$params = [];

if (!empty($search)) {
    $query .= " AND (p.transaction_id LIKE ? OR b.booking_ref LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
}

if (!empty($status_filter)) {
    $query .= " AND p.payment_status = ?";
    $params[] = $status_filter;
}

if (!empty($payment_method)) {
    $query .= " AND p.payment_method = ?";
    $params[] = $payment_method;
}

if (!empty($date_from)) {
    $query .= " AND DATE(p.payment_date) >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $query .= " AND DATE(p.payment_date) <= ?";
    $params[] = $date_to;
}

if (!empty($min_amount)) {
    $query .= " AND p.amount >= ?";
    $params[] = $min_amount;
}

if (!empty($max_amount)) {
    $query .= " AND p.amount <= ?";
    $params[] = $max_amount;
}

$query .= " ORDER BY p.payment_date DESC";

// Pagination
$items_per_page = 10;
$current_page = $_GET['page'] ?? 1;
$offset = ($current_page - 1) * $items_per_page;

// Get total count
$count_query = "SELECT COUNT(*) as total FROM ($query) as filtered";
$stmt = $pdo->prepare($count_query);
$stmt->execute($params);
$total_items = $stmt->fetch()['total'];
$total_pages = ceil($total_items / $items_per_page);

// Add pagination to main query
$query .= " LIMIT ? OFFSET ?";
$params[] = $items_per_page;
$params[] = $offset;

// Execute main query
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Get payment statistics
$stats_query = "
    SELECT 
        COUNT(*) as total_payments,
        COALESCE(SUM(CASE WHEN payment_status = 'completed' THEN amount ELSE 0 END), 0) as total_revenue,
        COALESCE(SUM(CASE WHEN payment_status = 'pending' THEN amount ELSE 0 END), 0) as pending_amount,
        COUNT(CASE WHEN payment_status = 'completed' THEN 1 END) as completed_count,
        COUNT(CASE WHEN payment_status = 'pending' THEN 1 END) as pending_count,
        COUNT(CASE WHEN payment_status = 'failed' THEN 1 END) as failed_count,
        COUNT(CASE WHEN payment_status = 'refunded' THEN 1 END) as refunded_count
    FROM payments
";
$stats_stmt = $pdo->query($stats_query);
$payment_stats = $stats_stmt->fetch();

// Get payment method distribution
$method_stats_stmt = $pdo->query("
    SELECT payment_method, COUNT(*) as count, COALESCE(SUM(amount), 0) as amount
    FROM payments 
    WHERE payment_status = 'completed'
    GROUP BY payment_method
");
$method_stats = $method_stats_stmt->fetchAll();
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
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .stat-card {
        background: white;
        border-radius: 16px;
        border: 1px solid var(--border);
        padding: 1.5rem;
        text-align: center;
        transition: all 0.3s ease;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        position: relative;
        overflow: hidden;
    }
    
    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
    }
    
    .stat-card.revenue::before { background: linear-gradient(90deg, var(--secondary), #10b981); }
    .stat-card.pending::before { background: linear-gradient(90deg, var(--warning), #f59e0b); }
    .stat-card.completed::before { background: linear-gradient(90deg, var(--primary), #3b82f6); }
    .stat-card.failed::before { background: linear-gradient(90deg, var(--danger), #ef4444); }
    
    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    }
    
    .stat-value {
        font-size: 2rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
    }
    
    .stat-card.revenue .stat-value { color: var(--secondary); }
    .stat-card.pending .stat-value { color: var(--warning); }
    .stat-card.completed .stat-value { color: var(--primary); }
    .stat-card.failed .stat-value { color: var(--danger); }
    
    .stat-label {
        color: var(--gray);
        font-weight: 600;
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .stat-trend {
        font-size: 0.8rem;
        font-weight: 600;
        margin-top: 0.5rem;
    }
    
    .trend-up { color: var(--secondary); }
    .trend-down { color: var(--danger); }
    
    .filter-card {
        background: white;
        border-radius: 16px;
        border: 1px solid var(--border);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        margin-bottom: 2rem;
    }
    
    .payment-card {
        background: white;
        border-radius: 16px;
        border: 1px solid var(--border);
        transition: all 0.3s ease;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        margin-bottom: 1.5rem;
        overflow: hidden;
    }
    
    .payment-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    }
    
    .payment-header {
        background: linear-gradient(135deg, var(--light) 0%, #f8fafc 100%);
        border-bottom: 1px solid var(--border);
        padding: 1.25rem 1.5rem;
    }
    
    .payment-body {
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
    
    .method-badge {
        background: var(--light);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 0.5rem 1rem;
        font-size: 0.8rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
    }
    
    .method-badge i {
        margin-right: 0.5rem;
    }
    
    .amount-display {
        font-size: 1.5rem;
        font-weight: 800;
        color: var(--dark);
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
        opacity: 0.7;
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
    
    .method-stats {
        background: white;
        border-radius: 16px;
        border: 1px solid var(--border);
        padding: 1.5rem;
        margin-bottom: 2rem;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .method-progress {
        height: 8px;
        border-radius: 4px;
        background: var(--light);
        margin: 0.5rem 0;
        overflow: hidden;
    }
    
    .method-progress-bar {
        height: 100%;
        border-radius: 4px;
        transition: width 0.3s ease;
    }
</style>

<div class="page-header">
    <div class="container-fluid">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="fas fa-credit-card text-white"></i>
                        </div>
                    </div>
                    <div>
                        <h1 class="h3 mb-1 fw-bold text-dark">Payment Management</h1>
                        <p class="text-muted mb-0">View and manage all payment transactions</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 text-end">
                <a href="reports.php?type=payments" class="btn btn-primary px-4 py-2 rounded-pill">
                    <i class="fas fa-chart-bar me-2"></i>Payment Reports
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <?php include 'includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="col-lg-10">
        <!-- Payment Statistics -->
        <div class="stats-grid">
            <div class="stat-card revenue">
                <div class="stat-value">UGX <?php echo number_format($payment_stats['total_revenue']); ?></div>
                <div class="stat-label">Total Revenue</div>
                <div class="stat-trend trend-up">
                    <i class="fas fa-arrow-up me-1"></i>15% from last month
                </div>
            </div>
            
            <div class="stat-card pending">
                <div class="stat-value">UGX <?php echo number_format($payment_stats['pending_amount']); ?></div>
                <div class="stat-label">Pending Payments</div>
                <div class="stat-trend trend-down">
                    <i class="fas fa-clock me-1"></i><?php echo $payment_stats['pending_count']; ?> transactions
                </div>
            </div>
            
            <div class="stat-card completed">
                <div class="stat-value"><?php echo number_format($payment_stats['completed_count']); ?></div>
                <div class="stat-label">Completed Payments</div>
                <div class="stat-trend trend-up">
                    <i class="fas fa-check-circle me-1"></i>92% success rate
                </div>
            </div>
            
            <div class="stat-card failed">
                <div class="stat-value"><?php echo number_format($payment_stats['failed_count']); ?></div>
                <div class="stat-label">Failed Payments</div>
                <div class="stat-trend trend-down">
                    <i class="fas fa-exclamation-triangle me-1"></i>8% failure rate
                </div>
            </div>
        </div>

        <!-- Payment Method Statistics -->
        <div class="method-stats">
            <h5 class="fw-bold mb-3">Payment Method Distribution</h5>
            <div class="row">
                <?php foreach ($method_stats as $method): 
                    $percentage = $payment_stats['total_revenue'] > 0 ? ($method['amount'] / $payment_stats['total_revenue']) * 100 : 0;
                    $method_icon = $method['payment_method'] === 'mobile_money' ? 'fa-mobile-alt' : 
                                  ($method['payment_method'] === 'credit_card' ? 'fa-credit-card' : 'fa-university');
                    $method_color = $method['payment_method'] === 'mobile_money' ? 'var(--primary)' : 
                                   ($method['payment_method'] === 'credit_card' ? 'var(--secondary)' : 'var(--warning)');
                ?>
                    <div class="col-md-4 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="method-badge">
                                <i class="fas <?php echo $method_icon; ?> me-2"></i>
                                <?php echo ucwords(str_replace('_', ' ', $method['payment_method'])); ?>
                            </span>
                            <span class="fw-bold"><?php echo number_format($percentage, 1); ?>%</span>
                        </div>
                        <div class="method-progress">
                            <div class="method-progress-bar" style="width: <?php echo $percentage; ?>%; background: <?php echo $method_color; ?>"></div>
                        </div>
                        <div class="d-flex justify-content-between mt-1">
                            <small class="text-muted"><?php echo $method['count']; ?> transactions</small>
                            <small class="fw-bold">UGX <?php echo number_format($method['amount']); ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-card">
            <div class="card-body">
                <form method="GET" action="payments.php">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Search</label>
                            <input type="text" class="form-control rounded-pill" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Transaction ID, booking ref, name...">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Status</label>
                            <select class="form-select rounded-pill" name="status">
                                <option value="">All Status</option>
                                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="failed" <?php echo $status_filter === 'failed' ? 'selected' : ''; ?>>Failed</option>
                                <option value="refunded" <?php echo $status_filter === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Method</label>
                            <select class="form-select rounded-pill" name="payment_method">
                                <option value="">All Methods</option>
                                <option value="mobile_money" <?php echo $payment_method === 'mobile_money' ? 'selected' : ''; ?>>Mobile Money</option>
                                <option value="credit_card" <?php echo $payment_method === 'credit_card' ? 'selected' : ''; ?>>Credit Card</option>
                                <option value="bank_transfer" <?php echo $payment_method === 'bank_transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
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
                            <a href="payments.php" class="btn btn-outline-secondary rounded-pill px-4">
                                <i class="fas fa-refresh me-2"></i>Reset
                            </a>
                        </div>
                    </div>
                    
                    <!-- Amount Range -->
                    <div class="row g-3 mt-2">
                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Min Amount</label>
                            <input type="number" class="form-control rounded-pill" name="min_amount" value="<?php echo htmlspecialchars($min_amount); ?>" 
                                   placeholder="0" min="0">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Max Amount</label>
                            <input type="number" class="form-control rounded-pill" name="max_amount" value="<?php echo htmlspecialchars($max_amount); ?>" 
                                   placeholder="1000000" min="0">
                        </div>
                    </div>
                </form>

                <!-- Active Filters -->
                <?php if ($search || $status_filter || $payment_method || $date_from || $date_to || $min_amount || $max_amount): ?>
                    <div class="mt-3">
                        <small class="text-muted fw-semibold me-2">Active Filters:</small>
                        <?php if ($search): ?>
                            <span class="filter-badge">
                                Search: "<?php echo htmlspecialchars($search); ?>"
                                <a href="payments.php?<?php echo http_build_query(array_merge($_GET, ['search' => ''])); ?>" class="close">&times;</a>
                            </span>
                        <?php endif; ?>
                        <?php if ($status_filter): ?>
                            <span class="filter-badge">
                                Status: <?php echo ucfirst($status_filter); ?>
                                <a href="payments.php?<?php echo http_build_query(array_merge($_GET, ['status' => ''])); ?>" class="close">&times;</a>
                            </span>
                        <?php endif; ?>
                        <?php if ($payment_method): ?>
                            <span class="filter-badge">
                                Method: <?php echo ucwords(str_replace('_', ' ', $payment_method)); ?>
                                <a href="payments.php?<?php echo http_build_query(array_merge($_GET, ['payment_method' => ''])); ?>" class="close">&times;</a>
                            </span>
                        <?php endif; ?>
                        <?php if ($date_from): ?>
                            <span class="filter-badge">
                                From: <?php echo htmlspecialchars($date_from); ?>
                                <a href="payments.php?<?php echo http_build_query(array_merge($_GET, ['date_from' => ''])); ?>" class="close">&times;</a>
                            </span>
                        <?php endif; ?>
                        <?php if ($date_to): ?>
                            <span class="filter-badge">
                                To: <?php echo htmlspecialchars($date_to); ?>
                                <a href="payments.php?<?php echo http_build_query(array_merge($_GET, ['date_to' => ''])); ?>" class="close">&times;</a>
                            </span>
                        <?php endif; ?>
                        <?php if ($min_amount): ?>
                            <span class="filter-badge">
                                Min: UGX <?php echo number_format($min_amount); ?>
                                <a href="payments.php?<?php echo http_build_query(array_merge($_GET, ['min_amount' => ''])); ?>" class="close">&times;</a>
                            </span>
                        <?php endif; ?>
                        <?php if ($max_amount): ?>
                            <span class="filter-badge">
                                Max: UGX <?php echo number_format($max_amount); ?>
                                <a href="payments.php?<?php echo http_build_query(array_merge($_GET, ['max_amount' => ''])); ?>" class="close">&times;</a>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Payments List -->
        <div class="row">
            <div class="col-12">
                <?php if (empty($payments)): ?>
                    <div class="empty-state">
                        <i class="fas fa-credit-card"></i>
                        <h5 class="text-muted mb-2">No Payments Found</h5>
                        <p class="text-muted mb-4">No payments match your current filters.</p>
                        <a href="payments.php" class="btn btn-primary rounded-pill px-4">
                            <i class="fas fa-refresh me-2"></i>Clear Filters
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($payments as $payment): ?>
                        <div class="payment-card">
                            <div class="payment-header">
                                <div class="row align-items-center">
                                    <div class="col-md-4">
                                        <div class="d-flex align-items-center">
                                            <div class="bg-primary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                                <i class="fas fa-receipt text-primary"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-1 fw-bold"><?php echo $payment['transaction_id']; ?></h6>
                                                <small class="text-muted">Paid: <?php echo date('M j, Y g:i A', strtotime($payment['payment_date'])); ?></small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="fw-semibold"><?php echo htmlspecialchars($payment['user_name']); ?></div>
                                        <small class="text-muted">Booking: #<?php echo $payment['booking_ref']; ?></small>
                                    </div>
                                    <div class="col-md-3">
                                        <span class="status-badge bg-<?php 
                                            echo $payment['payment_status'] == 'completed' ? 'success' : 
                                                 ($payment['payment_status'] == 'pending' ? 'warning' : 
                                                 ($payment['payment_status'] == 'failed' ? 'danger' : 'info')); 
                                        ?>">
                                            <i class="fas fa-circle me-1 small"></i><?php echo ucfirst($payment['payment_status']); ?>
                                        </span>
                                    </div>
                                    <div class="col-md-2 text-end">
                                        <div class="amount-display text-success">UGX <?php echo number_format($payment['amount']); ?></div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="payment-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <i class="fas fa-route text-muted"></i>
                                            <span><?php echo htmlspecialchars($payment['from_city']); ?> → <?php echo htmlspecialchars($payment['to_city']); ?></span>
                                        </div>
                                        <div class="info-item">
                                            <i class="fas fa-bus text-muted"></i>
                                            <span>Bus: <?php echo htmlspecialchars($payment['bus_number']); ?></span>
                                        </div>
                                        <div class="info-item">
                                            <i class="fas fa-calendar text-muted"></i>
                                            <span>Travel: <?php echo date('M j, Y', strtotime($payment['departure_time'])); ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <i class="fas fa-wallet text-muted"></i>
                                            <span>
                                                Method: 
                                                <span class="method-badge">
                                                    <i class="fas <?php 
                                                        echo $payment['payment_method'] === 'mobile_money' ? 'fa-mobile-alt' : 
                                                             ($payment['payment_method'] === 'credit_card' ? 'fa-credit-card' : 'fa-university'); 
                                                    ?> me-1"></i>
                                                    <?php echo ucwords(str_replace('_', ' ', $payment['payment_method'])); ?>
                                                </span>
                                            </span>
                                        </div>
                                        <div class="info-item">
                                            <i class="fas fa-ticket-alt text-muted"></i>
                                            <span>
                                                Booking Status: 
                                                <span class="fw-semibold text-<?php 
                                                    echo $payment['booking_status'] == 'confirmed' ? 'success' : 
                                                         ($payment['booking_status'] == 'pending' ? 'warning' : 'danger'); 
                                                ?>">
                                                    <?php echo ucfirst($payment['booking_status']); ?>
                                                </span>
                                            </span>
                                        </div>
                                        <div class="info-item">
                                            <i class="fas fa-phone text-muted"></i>
                                            <span><?php echo htmlspecialchars($payment['user_phone']); ?></span>
                                        </div>
                                        
                                        <div class="action-buttons mt-3">
                                            <?php if ($payment['payment_status'] === 'pending'): ?>
                                                <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#statusModal<?php echo $payment['id']; ?>">
                                                    <i class="fas fa-check me-1"></i>Mark Complete
                                                </button>
                                            <?php endif; ?>
                                            
                                            <?php if ($payment['payment_status'] === 'completed'): ?>
                                                <button type="button" class="btn btn-outline-warning btn-sm" onclick="confirmRefund(<?php echo $payment['id']; ?>)">
                                                    <i class="fas fa-undo me-1"></i>Refund
                                                </button>
                                            <?php endif; ?>
                                            
                                            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#statusModal<?php echo $payment['id']; ?>">
                                                <i class="fas fa-edit me-1"></i>Update Status
                                            </button>
                                            
                                            <a href="bookings.php?action=view&id=<?php echo $payment['booking_id']; ?>" class="btn btn-outline-info btn-sm">
                                                <i class="fas fa-eye me-1"></i>View Booking
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Status Update Modal -->
                        <div class="modal fade" id="statusModal<?php echo $payment['id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-sm">
                                <div class="modal-content">
                                    <form method="POST" action="payments.php">
                                        <input type="hidden" name="action" value="update_payment_status">
                                        <input type="hidden" name="payment_id" value="<?php echo $payment['id']; ?>">
                                        
                                        <div class="modal-header">
                                            <h6 class="modal-title fw-bold">Update Payment Status</h6>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Status</label>
                                                <select class="form-select" name="status" required>
                                                    <option value="pending" <?php echo $payment['payment_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="completed" <?php echo $payment['payment_status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                    <option value="failed" <?php echo $payment['payment_status'] === 'failed' ? 'selected' : ''; ?>>Failed</option>
                                                    <option value="refunded" <?php echo $payment['payment_status'] === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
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
                        <nav aria-label="Payments pagination">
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
function confirmRefund(paymentId) {
    if (confirm('Are you sure you want to refund this payment? This will also cancel the associated booking.')) {
        window.location.href = 'payments.php?action=refund&id=' + paymentId;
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
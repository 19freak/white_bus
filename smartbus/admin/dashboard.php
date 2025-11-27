<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Get dashboard statistics
try {
    // Total bookings
    $stmt = $pdo->query("SELECT COUNT(*) as total_bookings FROM bookings");
    $totalBookings = $stmt->fetch()['total_bookings'];
    
    // Total revenue
    $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total_revenue FROM payments WHERE payment_status = 'completed'");
    $totalRevenue = $stmt->fetch()['total_revenue'];
    
    // Total users
    $stmt = $pdo->query("SELECT COUNT(*) as total_users FROM users");
    $totalUsers = $stmt->fetch()['total_users'];
    
    // Total buses
    $stmt = $pdo->query("SELECT COUNT(*) as total_buses FROM buses WHERE status = 'active'");
    $totalBuses = $stmt->fetch()['total_buses'];
    
    // Pending bookings count
    $stmt = $pdo->query("SELECT COUNT(*) as pending_bookings FROM bookings WHERE status = 'pending'");
    $pendingBookings = $stmt->fetch()['pending_bookings'];
    
    // Recent bookings
    $stmt = $pdo->query("
        SELECT b.*, u.full_name as user_name, r.from_city, r.to_city 
        FROM bookings b 
        JOIN users u ON b.user_id = u.id 
        JOIN trips t ON b.trip_id = t.id 
        JOIN routes r ON t.route_id = r.id 
        ORDER BY b.booking_date DESC 
        LIMIT 5
    ");
    $recentBookings = $stmt->fetchAll();
    
    // Revenue chart data (last 7 days)
    $stmt = $pdo->query("
        SELECT DATE(payment_date) as date, COALESCE(SUM(amount), 0) as revenue 
        FROM payments 
        WHERE payment_status = 'completed' 
        AND payment_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(payment_date) 
        ORDER BY date
    ");
    $revenueData = $stmt->fetchAll();
    
    // Popular routes
    $stmt = $pdo->query("
        SELECT r.from_city, r.to_city, COUNT(b.id) as booking_count
        FROM bookings b
        JOIN trips t ON b.trip_id = t.id
        JOIN routes r ON t.route_id = r.id
        WHERE b.status = 'confirmed'
        GROUP BY r.from_city, r.to_city
        ORDER BY booking_count DESC
        LIMIT 5
    ");
    $popularRoutes = $stmt->fetchAll();
    
    // Today's revenue
    $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as today_revenue FROM payments WHERE payment_status = 'completed' AND DATE(payment_date) = CURDATE()");
    $todayRevenue = $stmt->fetch()['today_revenue'];
    
} catch (PDOException $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $totalBookings = $totalRevenue = $totalUsers = $totalBuses = $pendingBookings = $todayRevenue = 0;
    $recentBookings = $revenueData = $popularRoutes = [];
}

$page_title = "Admin Dashboard";
include 'includes/header.php';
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
    
    .dashboard-card {
        background: white;
        border-radius: 16px;
        border: 1px solid var(--border);
        transition: all 0.3s ease;
        overflow: hidden;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    }
    
    .dashboard-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    }
    
    .stat-card {
        text-align: center;
        padding: 2rem 1.5rem;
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
        background: linear-gradient(90deg, var(--primary), var(--secondary));
    }
    
    .stat-icon {
        width: 70px;
        height: 70px;
        margin: 0 auto 1.5rem;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.75rem;
        position: relative;
    }
    
    .stat-icon::after {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: 16px;
        opacity: 0.1;
    }
    
    .stat-value {
        font-size: 2.5rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
        background: linear-gradient(135deg, var(--dark), var(--gray));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    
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
    
    .revenue-chart {
        background: white;
        border-radius: 16px;
        border: 1px solid var(--border);
        padding: 2rem;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .chart-container {
        height: 300px;
        position: relative;
    }
    
    .recent-bookings {
        background: white;
        border-radius: 16px;
        border: 1px solid var(--border);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .booking-item {
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid var(--border);
        transition: all 0.3s ease;
        cursor: pointer;
    }
    
    .booking-item:hover {
        background: linear-gradient(90deg, rgba(26, 86, 219, 0.03), transparent);
        transform: translateX(4px);
    }
    
    .booking-item:last-child {
        border-bottom: none;
    }
    
    .status-badge {
        font-size: 0.75rem;
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .quick-stats {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        color: white;
        border-radius: 16px;
        padding: 2rem;
        margin-bottom: 2rem;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    }
    
    .sidebar {
        background: white;
        border-radius: 16px;
        border: 1px solid var(--border);
        padding: 1.5rem;
        height: fit-content;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .nav-link {
        color: var(--dark);
        padding: 1rem 1.25rem;
        border-radius: 12px;
        margin-bottom: 0.5rem;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        font-weight: 500;
    }
    
    .nav-link:hover, .nav-link.active {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        color: white;
        transform: translateX(8px);
    }
    
    .nav-link i {
        width: 24px;
        margin-right: 0.75rem;
        font-size: 1.1rem;
    }
    
    .admin-header {
        background: white;
        border-bottom: 1px solid var(--border);
        padding: 1.5rem 0;
        margin-bottom: 2rem;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }
    
    .route-badge {
        background: linear-gradient(135deg, var(--light), #f8fafc);
        color: var(--dark);
        padding: 0.75rem 1rem;
        border-radius: 12px;
        font-size: 0.875rem;
        font-weight: 600;
        border: 1px solid var(--border);
    }
    
    .progress-bar {
        background: linear-gradient(90deg, var(--primary), var(--secondary));
        height: 6px;
        border-radius: 3px;
        margin-top: 0.75rem;
        position: relative;
        overflow: hidden;
    }
    
    .progress-bar::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
        animation: shimmer 2s infinite;
    }
    
    @keyframes shimmer {
        0% { transform: translateX(-100%); }
        100% { transform: translateX(100%); }
    }
    
    .quick-actions .btn {
        border: 2px solid transparent;
        border-radius: 12px;
        padding: 1.5rem 1rem;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .quick-actions .btn:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    }
    
    .notification-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        background: var(--danger);
        color: white;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        font-size: 0.7rem;
        display: flex;
        align-items: center;
        justify-content: center;
    }
</style>

<div class="admin-header">
    <div class="container-fluid">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="fas fa-tachometer-alt text-white"></i>
                        </div>
                    </div>
                    <div>
                        <h1 class="h3 mb-1 fw-bold text-dark">Dashboard Overview</h1>
                        <p class="text-muted mb-0">Welcome back, <?php echo htmlspecialchars($_SESSION['admin_name']); ?>!</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 text-end">
                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle px-4 py-2 rounded-pill" type="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-2"></i><?php echo htmlspecialchars($_SESSION['admin_name']); ?>
                        <span class="badge bg-primary ms-2"><?php echo ucfirst($_SESSION['admin_role']); ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3">
                        <li><a class="dropdown-item py-2" href="profile.php"><i class="fas fa-user me-2 text-primary"></i>Profile</a></li>
                        <li><a class="dropdown-item py-2" href="settings.php"><i class="fas fa-cog me-2 text-warning"></i>Settings</a></li>
                        <li><hr class="dropdown-divider my-2"></li>
                        <li><a class="dropdown-item py-2 text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
  <?php include 'includes/sidebar.php'; ?>
        <!-- Main Content -->
        <div class="col-lg-10">
            <!-- Quick Stats -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="quick-stats">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h3 class="mb-2">Today's Overview</h3>
                                <p class="mb-0 opacity-90">Real-time business performance metrics</p>
                            </div>
                            <div class="col-md-4 text-end">
                                <div class="bg-white bg-opacity-20 rounded-pill px-3 py-2 d-inline-block">
                                    <i class="fas fa-sync-alt me-2"></i>
                                    <span id="lastUpdate">Just now</span>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-4">
                            <div class="col-md-3 mb-3 mb-md-0">
                                <div class="text-center">
                                    <div class="h2 fw-bold mb-1"><?php echo number_format($totalBookings); ?></div>
                                    <div class="opacity-90">Total Bookings</div>
                                    <div class="stat-trend trend-up mt-1">
                                        <i class="fas fa-arrow-up me-1"></i>12% from last month
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3 mb-md-0">
                                <div class="text-center">
                                    <div class="h2 fw-bold mb-1">UGX <?php echo number_format($todayRevenue); ?></div>
                                    <div class="opacity-90">Today's Revenue</div>
                                    <div class="stat-trend trend-up mt-1">
                                        <i class="fas fa-arrow-up me-1"></i>8% from yesterday
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3 mb-md-0">
                                <div class="text-center">
                                    <div class="h2 fw-bold mb-1"><?php echo number_format($pendingBookings); ?></div>
                                    <div class="opacity-90">Pending Bookings</div>
                                    <div class="stat-trend trend-down mt-1">
                                        <i class="fas fa-clock me-1"></i>Needs attention
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <div class="h2 fw-bold mb-1"><?php echo number_format($totalUsers); ?></div>
                                    <div class="opacity-90">Active Users</div>
                                    <div class="stat-trend trend-up mt-1">
                                        <i class="fas fa-arrow-up me-1"></i>5 new today
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3 mb-4">
                    <div class="dashboard-card stat-card">
                        <div class="stat-icon" style="background: rgba(26, 86, 219, 0.1); color: var(--primary);">
                            <i class="fas fa-ticket-alt"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($totalBookings); ?></div>
                        <div class="stat-label">Total Bookings</div>
                        <div class="stat-trend trend-up">
                            <i class="fas fa-arrow-up me-1"></i>12.5% increase
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-4">
                    <div class="dashboard-card stat-card">
                        <div class="stat-icon" style="background: rgba(14, 159, 110, 0.1); color: var(--secondary);">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <div class="stat-value">UGX <?php echo number_format($totalRevenue); ?></div>
                        <div class="stat-label">Total Revenue</div>
                        <div class="stat-trend trend-up">
                            <i class="fas fa-arrow-up me-1"></i>18.2% growth
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-4">
                    <div class="dashboard-card stat-card">
                        <div class="stat-icon" style="background: rgba(245, 158, 11, 0.1); color: var(--warning);">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($totalUsers); ?></div>
                        <div class="stat-label">Registered Users</div>
                        <div class="stat-trend trend-up">
                            <i class="fas fa-arrow-up me-1"></i>23 new this week
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-4">
                    <div class="dashboard-card stat-card">
                        <div class="stat-icon" style="background: rgba(220, 38, 38, 0.1); color: var(--danger);">
                            <i class="fas fa-bus"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($totalBuses); ?></div>
                        <div class="stat-label">Active Buses</div>
                        <div class="stat-trend trend-up">
                            <i class="fas fa-arrow-up me-1"></i>2 new added
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <!-- Revenue Chart -->
                <div class="col-lg-8 mb-4">
                    <div class="revenue-chart">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <h5 class="mb-1 fw-bold">Revenue Analytics</h5>
                                <p class="text-muted mb-0">Last 7 days performance</p>
                            </div>
                            <div class="dropdown">
                                <button class="btn btn-light dropdown-toggle rounded-pill" type="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-calendar me-2"></i>Last 7 Days
                                </button>
                                <ul class="dropdown-menu shadow border-0 rounded-3">
                                    <li><a class="dropdown-item" href="#" data-period="today">Today</a></li>
                                    <li><a class="dropdown-item active" href="#" data-period="7days">Last 7 Days</a></li>
                                    <li><a class="dropdown-item" href="#" data-period="30days">Last 30 Days</a></li>
                                    <li><a class="dropdown-item" href="#" data-period="month">This Month</a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="chart-container">
                            <canvas id="revenueChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Popular Routes -->
                <div class="col-lg-4 mb-4">
                    <div class="dashboard-card h-100">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <h5 class="mb-0 fw-bold">Popular Routes</h5>
                        </div>
                        <div class="card-body">
                            <?php if (count($popularRoutes) > 0): ?>
                                <?php 
                                $maxBookings = max(array_column($popularRoutes, 'booking_count'));
                                foreach ($popularRoutes as $route): 
                                    $percentage = ($route['booking_count'] / $maxBookings) * 100;
                                ?>
                                    <div class="mb-4">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="route-badge">
                                                <i class="fas fa-route me-2 text-primary"></i>
                                                <?php echo htmlspecialchars($route['from_city']); ?> → <?php echo htmlspecialchars($route['to_city']); ?>
                                            </span>
                                            <span class="fw-bold text-dark"><?php echo $route['booking_count']; ?></span>
                                        </div>
                                        <div class="progress-bar" style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-route fa-3x text-muted mb-3"></i>
                                    <p class="text-muted mb-0">No route data available</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <!-- Recent Bookings -->
                <div class="col-12 mb-4">
                    <div class="recent-bookings">
                        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-0 fw-bold">Recent Bookings</h5>
                                <p class="text-muted mb-0 small">Latest customer reservations</p>
                            </div>
                            <a href="bookings.php" class="btn btn-primary rounded-pill px-4">
                                <i class="fas fa-eye me-2"></i>View All
                            </a>
                        </div>
                        <div class="card-body p-0">
                            <?php if (count($recentBookings) > 0): ?>
                                <?php foreach ($recentBookings as $booking): ?>
                                    <div class="booking-item" onclick="window.location.href='bookings.php?action=view&id=<?php echo $booking['id']; ?>'">
                                        <div class="row align-items-center">
                                            <div class="col-md-3">
                                                <div class="fw-bold text-primary">#<?php echo $booking['booking_ref']; ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($booking['user_name']); ?></small>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-route text-muted me-2"></i>
                                                    <span><?php echo htmlspecialchars($booking['from_city']); ?> → <?php echo htmlspecialchars($booking['to_city']); ?></span>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <span class="status-badge bg-<?php 
                                                    echo $booking['status'] == 'confirmed' ? 'success' : 
                                                         ($booking['status'] == 'pending' ? 'warning' : 
                                                         ($booking['status'] == 'cancelled' ? 'danger' : 'secondary')); 
                                                ?>">
                                                    <i class="fas fa-circle me-1 small"></i><?php echo ucfirst($booking['status']); ?>
                                                </span>
                                            </div>
                                            <div class="col-md-2">
                                                <span class="fw-bold text-success">UGX <?php echo number_format($booking['total_amount']); ?></span>
                                            </div>
                                            <div class="col-md-2 text-end">
                                                <small class="text-muted"><?php echo date('M j, g:i A', strtotime($booking['booking_date'])); ?></small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-ticket-alt fa-4x text-muted mb-3 opacity-50"></i>
                                    <h6 class="text-muted mb-2">No Recent Bookings</h6>
                                    <p class="text-muted small mb-0">New bookings will appear here</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="row">
                <div class="col-12">
                    <div class="dashboard-card">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <h5 class="mb-0 fw-bold">Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="row quick-actions">
                                <div class="col-md-3 mb-3">
                                    <a href="trips.php?action=create" class="btn btn-outline-primary w-100 h-100 py-4 d-flex flex-column align-items-center justify-content-center">
                                        <i class="fas fa-plus-circle fa-2x mb-3 text-primary"></i>
                                        <span class="fw-bold">Create Trip</span>
                                        <small class="text-muted mt-1">Schedule new journey</small>
                                    </a>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <a href="manage_bookings.php?action=create" class="btn btn-outline-success w-100 h-100 py-4 d-flex flex-column align-items-center justify-content-center">
                                        <i class="fas fa-ticket-alt fa-2x mb-3 text-success"></i>
                                        <span class="fw-bold">New Booking</span>
                                        <small class="text-muted mt-1">Manual reservation</small>
                                    </a>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <a href="manage_buses.php?action=create" class="btn btn-outline-warning w-100 h-100 py-4 d-flex flex-column align-items-center justify-content-center">
                                        <i class="fas fa-bus fa-2x mb-3 text-warning"></i>
                                        <span class="fw-bold">Add Bus</span>
                                        <small class="text-muted mt-1">Register new vehicle</small>
                                    </a>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <a href="reports.php" class="btn btn-outline-info w-100 h-100 py-4 d-flex flex-column align-items-center justify-content-center">
                                        <i class="fas fa-chart-bar fa-2x mb-3 text-info"></i>
                                        <span class="fw-bold">Generate Report</span>
                                        <small class="text-muted mt-1">Business analytics</small>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Revenue Chart
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    
    // Prepare chart data
    const revenueData = {
        labels: [
            <?php 
            $labels = [];
            $dataPoints = [];
            foreach ($revenueData as $data) {
                $labels[] = "'" . date('M j', strtotime($data['date'])) . "'";
                $dataPoints[] = $data['revenue'];
            }
            // If no data, show empty chart
            if (empty($labels)) {
                for ($i = 6; $i >= 0; $i--) {
                    $date = date('M j', strtotime("-$i days"));
                    $labels[] = "'$date'";
                    $dataPoints[] = 0;
                }
            }
            echo implode(', ', $labels);
            ?>
        ],
        datasets: [{
            label: 'Daily Revenue (UGX)',
            data: [<?php echo implode(', ', $dataPoints); ?>],
            backgroundColor: 'rgba(26, 86, 219, 0.1)',
            borderColor: '#1a56db',
            borderWidth: 3,
            tension: 0.4,
            fill: true,
            pointBackgroundColor: '#1a56db',
            pointBorderColor: '#ffffff',
            pointBorderWidth: 2,
            pointRadius: 5,
            pointHoverRadius: 7
        }]
    };

    const revenueChart = new Chart(revenueCtx, {
        type: 'line',
        data: revenueData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(26, 86, 219, 0.9)',
                    titleColor: '#ffffff',
                    bodyColor: '#ffffff',
                    borderColor: '#1a56db',
                    borderWidth: 1,
                    callbacks: {
                        label: function(context) {
                            return 'UGX ' + context.parsed.y.toLocaleString();
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    },
                    ticks: {
                        callback: function(value) {
                            return 'UGX ' + value.toLocaleString();
                        }
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            }
        }
    });

    // Update timestamp
    function updateTimestamp() {
        const now = new Date();
        document.getElementById('lastUpdate').textContent = 
            'Updated: ' + now.toLocaleTimeString();
    }

    // Auto refresh dashboard every 30 seconds
    setInterval(() => {
        updateTimestamp();
        // You can implement AJAX refresh here to update statistics
        console.log('Auto-refresh dashboard...');
    }, 30000);

    // Initialize timestamp
    updateTimestamp();

    // Period selector functionality
    document.querySelectorAll('.dropdown-item[data-period]').forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const period = this.getAttribute('data-period');
            
            // Update dropdown text
            const dropdown = this.closest('.dropdown');
            const button = dropdown.querySelector('.dropdown-toggle');
            const text = this.textContent;
            button.innerHTML = `<i class="fas fa-calendar me-2"></i>${text}`;
            
            // Update active state
            dropdown.querySelectorAll('.dropdown-item').forEach(i => i.classList.remove('active'));
            this.classList.add('active');
            
            // Here you would typically make an AJAX call to update the chart
            console.log('Selected period:', period);
            // updateChartData(period);
        });
    });

    // Real-time notifications (placeholder)
    function checkNotifications() {
        // Implement real-time notification checks
        // This could be done via WebSockets or AJAX polling
    }

    // Initialize notification check
    setInterval(checkNotifications, 60000);
    checkNotifications();
});
</script>

<?php include 'includes/footer.php'; ?>
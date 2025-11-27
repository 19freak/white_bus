<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$page_title = "Reports Dashboard";

// ================= OVERALL STATISTICS =================
try {
    $overall_stats = $pdo->query("
        SELECT 
            COUNT(b.id) AS total_bookings,
            COALESCE(SUM(b.total_amount), 0) AS total_revenue,
            COALESCE(SUM(p.amount), 0) AS total_payments
        FROM bookings b
        LEFT JOIN payments p ON b.id = p.booking_id
    ")->fetch(PDO::FETCH_ASSOC);

    $overall_stats = $overall_stats ?: [
        'total_bookings' => 0,
        'total_revenue' => 0,
        'total_payments' => 0
    ];
} catch (PDOException $e) {
    $overall_stats = ['total_bookings' => 0, 'total_revenue' => 0, 'total_payments' => 0];
    error_log("Overall stats error: " . $e->getMessage());
}

// ================= USER STATISTICS =================
try {
    $user_summary = $pdo->query("
        SELECT 
            COUNT(*) AS total_users,
            SUM(email_verified = 1) AS verified_users,
            COUNT(DISTINCT CASE WHEN DATE(created_at) = CURDATE() THEN id END) AS new_today
        FROM users
    ")->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $user_summary = ['total_users' => 0, 'verified_users' => 0, 'new_today' => 0];
    error_log("User summary error: " . $e->getMessage());
}

// ================= BOOKINGS BY DAY (CHART) =================
try {
    $bookings_by_day = $pdo->query("
        SELECT DATE(created_at) AS date, COUNT(*) AS count
        FROM bookings
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY DATE(created_at)
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $bookings_by_day = [];
    error_log("Bookings by day error: " . $e->getMessage());
}

// ================= TOP ROUTES =================
try {
    $top_routes = $pdo->query("
        SELECT 
            r.id, r.departure_city, r.arrival_city,
            COUNT(b.id) AS total_bookings,
            COALESCE(SUM(b.total_amount), 0) AS total_revenue
        FROM routes r
        LEFT JOIN bookings b ON r.id = b.route_id
        GROUP BY r.id
        ORDER BY total_bookings DESC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $top_routes = [];
    error_log("Top routes error: " . $e->getMessage());
}

// ================= BUS PERFORMANCE =================
try {
    $bus_stats = $pdo->query("
        SELECT 
            bu.bus_number,
            COUNT(b.id) AS total_trips,
            COALESCE(SUM(b.total_amount), 0) AS total_revenue
        FROM buses bu
        LEFT JOIN bookings b ON bu.id = b.bus_id
        GROUP BY bu.id
        ORDER BY total_trips DESC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $bus_stats = [];
    error_log("Bus stats error: " . $e->getMessage());
}

// ================= TOP USERS =================
try {
    $user_stats = $pdo->query("
        SELECT 
            u.full_name, -- Fixed: Use correct column name
            COUNT(b.id) AS total_bookings,
            COALESCE(SUM(b.total_amount), 0) AS total_spent
        FROM users u
        LEFT JOIN bookings b ON u.id = b.user_id
        WHERE u.role = 'user'
        GROUP BY u.id
        ORDER BY total_spent DESC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $user_stats = [];
    error_log("User stats error: " . $e->getMessage());
}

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
    .report-card {
        background: white;
        border-radius: 16px;
        border: 1px solid var(--border);
        transition: all 0.3s ease;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        margin-bottom: 2rem;
        overflow: hidden;
    }
    .report-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    }
    .card-header {
        background: linear-gradient(135deg, var(--light) 0%, #f8fafc 100%);
        border-bottom: 1px solid var(--border);
        padding: 1.25rem 1.5rem;
    }
    .card-body {
        padding: 1.5rem;
    }
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
        background: linear-gradient(90deg, var(--primary), var(--secondary));
    }
    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    }
    .stat-value {
        font-size: 2rem;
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
    .chart-container {
        height: 300px;
        position: relative;
        margin: 1rem 0;
    }
    .mini-chart {
        height: 200px;
        position: relative;
    }
    .progress-bar {
        height: 8px;
        border-radius: 4px;
        background: var(--light);
        margin: 0.5rem 0;
        overflow: hidden;
    }
    .progress-fill {
        height: 100%;
        border-radius: 4px;
        transition: width 0.3s ease;
    }
    .table-responsive {
        border-radius: 12px;
        overflow: hidden;
    }
    .table th {
        background: var(--light);
        border-bottom: 2px solid var(--border);
        font-weight: 700;
        color: var(--dark);
        text-transform: uppercase;
        font-size: 0.8rem;
        letter-spacing: 0.5px;
    }
    .table td {
        vertical-align: middle;
        border-color: var(--border);
    }
    .badge {
        font-size: 0.75rem;
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .export-buttons .btn {
        border-radius: 10px;
        font-weight: 600;
        padding: 0.5rem 1.5rem;
        margin-right: 0.5rem;
        margin-bottom: 0.5rem;
    }
    .nav-pills .nav-link {
        border-radius: 10px;
        padding: 0.75rem 1.5rem;
        margin-right: 0.5rem;
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: var(--dark);
        border: 1px solid var(--border);
    }
    .nav-pills .nav-link.active {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        border-color: var(--primary);
        color: white;
    }
    .metric-card {
        background: linear-gradient(135deg, var(--light) 0%, #f8fafc 100%);
        border-radius: 12px;
        padding: 1rem;
        margin-bottom: 1rem;
        border: 1px solid var(--border);
    }
    .metric-value {
        font-size: 1.5rem;
        font-weight: 800;
        color: var(--dark);
        margin-bottom: 0.25rem;
    }
    .metric-label {
        color: var(--gray);
        font-size: 0.8rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }
</style>

<div class="page-header">
    <div class="container-fluid">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="fas fa-chart-bar text-white"></i>
                        </div>
                    </div>
                    <div>
                        <h1 class="h3 mb-1 fw-bold text-dark">Reports Dashboard</h1>
                        <p class="text-muted mb-0">Comprehensive business intelligence and insights</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 text-end">
                <div class="export-buttons">
                    <a href="reports.php?export=csv" class="btn btn-success">
                        <i class="fas fa-file-csv me-2"></i>Export Full Report
                    </a>
                    <button class="btn btn-primary" onclick="window.print()">
                        <i class="fas fa-print me-2"></i>Print Dashboard
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <?php include 'includes/sidebar.php'; ?>
    <!-- Main Content -->
    <div class="col-lg-10">
        <div class="row mb-4">
            <!-- Total Bookings -->
            <div class="col-md-3 mb-4">
                <div class="stat-card">
                    <div class="stat-value"><?php echo number_format($overall_stats['total_bookings'] ?? 0); ?></div>
                    <div class="stat-label">Total Bookings</div>
                    <div class="stat-trend trend-up">
                        <i class="fas fa-chart-line me-1"></i>Overall Performance
                    </div>
                </div>
            </div>

            <!-- Total Revenue -->
            <div class="col-md-3 mb-4">
                <div class="stat-card">
                    <div class="stat-value">UGX <?php echo number_format($overall_stats['total_revenue'] ?? 0); ?></div>
                    <div class="stat-label">Total Revenue</div>
                    <div class="stat-trend trend-up">
                        <i class="fas fa-coins me-1"></i>Gross Earnings
                    </div>
                </div>
            </div>

            <!-- Total Payments -->
            <div class="col-md-3 mb-4">
                <div class="stat-card">
                    <div class="stat-value">UGX <?php echo number_format($overall_stats['total_payments'] ?? 0); ?></div>
                    <div class="stat-label">Payments Recorded</div>
                    <div class="stat-trend trend-up">
                        <i class="fas fa-credit-card me-1"></i>Processed Transactions
                    </div>
                </div>
            </div>

            <!-- Verified Users -->
            <div class="col-md-3 mb-4">
                <div class="stat-card">
                    <div class="stat-value"><?php echo number_format($user_summary['verified_users'] ?? 0); ?></div>
                    <div class="stat-label">Verified Users</div>
                    <div class="stat-trend trend-up">
                        <i class="fas fa-user-check me-1"></i>Active Users
                    </div>
                </div>
            </div>
        </div>

        <!-- Bookings Chart -->
        <div class="report-card">
            <div class="card-header">
                <h5 class="mb-0 fw-bold">Bookings (Last 30 Days)</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="bookingsChart"></canvas>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Top Routes -->
            <div class="col-lg-4 mb-4">
                <div class="report-card">
                    <div class="card-header">
                        <h5 class="mb-0 fw-bold">Top Routes by Bookings</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($top_routes)): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Route</th>
                                            <th>Bookings</th>
                                            <th>Revenue (UGX)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($top_routes as $route): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($route['departure_city'] . " → " . $route['arrival_city']); ?></td>
                                            <td><?php echo number_format($route['total_bookings']); ?></td>
                                            <td><?php echo number_format($route['total_revenue']); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted text-center py-4">No route data available.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Bus Performance -->
            <div class="col-lg-4 mb-4">
                <div class="report-card">
                    <div class="card-header">
                        <h5 class="mb-0 fw-bold">Top Performing Buses</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($bus_stats)): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Bus Number</th>
                                            <th>Trips</th>
                                            <th>Revenue (UGX)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($bus_stats as $bus): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($bus['bus_number']); ?></td>
                                            <td><?php echo number_format($bus['total_trips']); ?></td>
                                            <td><?php echo number_format($bus['total_revenue']); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted text-center py-4">No bus data available.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Top Users -->
            <div class="col-lg-4 mb-4">
                <div class="report-card">
                    <div class="card-header">
                        <h5 class="mb-0 fw-bold">Top Users by Spending</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($user_stats)): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Bookings</th>
                                            <th>Spent (UGX)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($user_stats as $user): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($user['full_name']); ?></td> <!-- Fixed: Use correct column name -->
                                            <td><?php echo number_format($user['total_bookings']); ?></td>
                                            <td><?php echo number_format($user['total_spent']); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted text-center py-4">No user data available.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('bookingsChart').getContext('2d');
    const bookingsChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_column($bookings_by_day, 'date')); ?>,
            datasets: [{
                label: 'Bookings',
                data: <?php echo json_encode(array_column($bookings_by_day, 'count')); ?>,
                borderColor: '#1a56db',
                backgroundColor: 'rgba(26, 86, 219, 0.1)',
                borderWidth: 3,
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return value; // Show integer counts
                        }
                    }
                }
            }
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>
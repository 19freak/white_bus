<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_route'])) {
        // Add new route with validation
        $from_city = trim($_POST['from_city']);
        $to_city = trim($_POST['to_city']);
        $distance_km = floatval($_POST['distance_km']);
        $estimated_duration_minutes = intval($_POST['estimated_duration_minutes']);
        $base_price = floatval($_POST['base_price']);
        
        // Basic validation
        $errors = [];
        if (empty($from_city) || empty($to_city)) {
            $errors[] = "From city and To city are required.";
        }
        if ($from_city === $to_city) {
            $errors[] = "From city and To city cannot be the same.";
        }
        if ($distance_km <= 0) {
            $errors[] = "Distance must be greater than 0.";
        }
        if ($estimated_duration_minutes <= 0) {
            $errors[] = "Duration must be greater than 0.";
        }
        if ($base_price <= 0) {
            $errors[] = "Base price must be greater than 0.";
        }
        
        if (empty($errors)) {
            try {
                // Check if route already exists
                $check_stmt = $pdo->prepare("SELECT id FROM routes WHERE from_city = ? AND to_city = ?");
                $check_stmt->execute([$from_city, $to_city]);
                if ($check_stmt->fetch()) {
                    $_SESSION['error_message'] = "Route from $from_city to $to_city already exists!";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO routes (from_city, to_city, distance_km, estimated_duration_minutes, base_price, status) VALUES (?, ?, ?, ?, ?, 'active')");
                    $stmt->execute([$from_city, $to_city, $distance_km, $estimated_duration_minutes, $base_price]);
                    $_SESSION['success_message'] = "Route added successfully!";
                }
            } catch (PDOException $e) {
                $_SESSION['error_message'] = "Error adding route: " . $e->getMessage();
            }
        } else {
            $_SESSION['error_message'] = implode(" ", $errors);
        }
    } elseif (isset($_POST['update_route'])) {
        // Update route
        $route_id = intval($_POST['route_id']);
        $from_city = trim($_POST['from_city']);
        $to_city = trim($_POST['to_city']);
        $distance_km = floatval($_POST['distance_km']);
        $estimated_duration_minutes = intval($_POST['estimated_duration_minutes']);
        $base_price = floatval($_POST['base_price']);
        $status = $_POST['status'];
        
        try {
            $stmt = $pdo->prepare("UPDATE routes SET from_city = ?, to_city = ?, distance_km = ?, estimated_duration_minutes = ?, base_price = ?, status = ? WHERE id = ?");
            $stmt->execute([$from_city, $to_city, $distance_km, $estimated_duration_minutes, $base_price, $status, $route_id]);
            $_SESSION['success_message'] = "Route updated successfully!";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error updating route: " . $e->getMessage();
        }
    } elseif (isset($_POST['delete_route'])) {
        // Delete route
        $route_id = intval($_POST['route_id']);
        
        try {
            // Check if route has trips
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM trips WHERE route_id = ?");
            $stmt->execute([$route_id]);
            $trips_count = $stmt->fetchColumn();
            
            if ($trips_count > 0) {
                $_SESSION['error_message'] = "Cannot delete route with existing trips!";
            } else {
                $stmt = $pdo->prepare("DELETE FROM routes WHERE id = ?");
                $stmt->execute([$route_id]);
                $_SESSION['success_message'] = "Route deleted successfully!";
            }
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error deleting route: " . $e->getMessage();
        }
    } elseif (isset($_POST['toggle_status'])) {
        // Toggle route status
        $route_id = intval($_POST['route_id']);
        
        try {
            $stmt = $pdo->prepare("SELECT status FROM routes WHERE id = ?");
            $stmt->execute([$route_id]);
            $current_status = $stmt->fetchColumn();
            
            $new_status = ($current_status === 'active') ? 'inactive' : 'active';
            
            $update_stmt = $pdo->prepare("UPDATE routes SET status = ? WHERE id = ?");
            $update_stmt->execute([$new_status, $route_id]);
            
            $_SESSION['success_message'] = "Route status updated to $new_status!";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error updating route status: " . $e->getMessage();
        }
    }
    
    header('Location: routes.php');
    exit;
}

// Handle filters and search
$filter_status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'id';

// Build query with filters - FIXED: Using correct database field names
$query = "SELECT r.*, 
          COUNT(t.id) as total_trips,
          COUNT(DISTINCT b.id) as total_bookings
          FROM routes r 
          LEFT JOIN trips t ON r.id = t.route_id AND t.status IN ('scheduled', 'active')
          LEFT JOIN bookings b ON t.id = b.trip_id AND b.status = 'confirmed'
          WHERE 1=1";

$params = [];

if (!empty($filter_status)) {
    $query .= " AND r.status = ?";
    $params[] = $filter_status;
}

if (!empty($search)) {
    $query .= " AND (r.from_city LIKE ? OR r.to_city LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

$query .= " GROUP BY r.id";

// Add sorting - FIXED: Using correct database field names
switch ($sort) {
    case 'from_city':
        $query .= " ORDER BY r.from_city ASC";
        break;
    case 'to_city':
        $query .= " ORDER BY r.to_city ASC";
        break;
    case 'distance':
        $query .= " ORDER BY r.distance_km DESC";
        break;
    case 'duration':
        $query .= " ORDER BY r.estimated_duration_minutes DESC";
        break;
    case 'price':
        $query .= " ORDER BY r.base_price DESC";
        break;
    case 'trips':
        $query .= " ORDER BY total_trips DESC";
        break;
    case 'bookings':
        $query .= " ORDER BY total_bookings DESC";
        break;
    default:
        $query .= " ORDER BY r.id ASC";
        break;
}

// Get routes
try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $routes = $stmt->fetchAll();
    
    // Get route statistics
    $stmt = $pdo->query("SELECT COUNT(*) as total_routes FROM routes");
    $totalRoutes = $stmt->fetch()['total_routes'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as active_routes FROM routes WHERE status = 'active'");
    $activeRoutes = $stmt->fetch()['active_routes'];
    
    $stmt = $pdo->query("SELECT SUM(distance_km) as total_distance FROM routes WHERE status = 'active'");
    $totalDistance = $stmt->fetch()['total_distance'];
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT route_id) as routes_with_trips FROM trips WHERE status IN ('scheduled', 'active')");
    $routesWithTrips = $stmt->fetch()['routes_with_trips'];
    
    // Get popular routes
    $stmt = $pdo->query("
        SELECT r.from_city, r.to_city, COUNT(b.id) as booking_count
        FROM routes r 
        JOIN trips t ON r.id = t.route_id 
        JOIN bookings b ON t.id = b.trip_id 
        WHERE b.status = 'confirmed'
        AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY r.id 
        ORDER BY booking_count DESC 
        LIMIT 5
    ");
    $popularRoutes = $stmt->fetchAll();
    
    // Get unique cities for dropdowns
    $stmt = $pdo->query("SELECT DISTINCT from_city as city FROM routes UNION SELECT DISTINCT to_city as city FROM routes ORDER BY city");
    $cities = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Routes page error: " . $e->getMessage());
    $routes = $popularRoutes = $cities = [];
    $totalRoutes = $activeRoutes = $totalDistance = $routesWithTrips = 0;
    $_SESSION['error_message'] = "Database error: " . $e->getMessage();
}

$page_title = "Route Management";
include 'includes/header.php';
?>

<style>
    .route-card {
        background: white;
        border-radius: 16px;
        border: 1px solid #e5e7eb;
        transition: all 0.3s ease;
        overflow: hidden;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .route-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    }
    
    .route-header {
        background: linear-gradient(135deg, #1a56db 0%, #1e40af 100%);
        color: white;
        padding: 1.5rem;
        position: relative;
        overflow: hidden;
    }
    
    .route-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,0 L100,100 Z" fill="rgba(255,255,255,0.1)"/></svg>');
        background-size: cover;
    }
    
    .route-path {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 1rem;
    }
    
    .city {
        text-align: center;
        flex: 1;
    }
    
    .city-name {
        font-size: 1.25rem;
        font-weight: 700;
        margin-bottom: 0.25rem;
    }
    
    .city-label {
        font-size: 0.8rem;
        opacity: 0.8;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .route-arrow {
        margin: 0 1.5rem;
        color: rgba(255, 255, 255, 0.7);
        font-size: 1.5rem;
    }
    
    .route-stats {
        display: flex;
        justify-content: space-around;
        text-align: center;
    }
    
    .stat {
        flex: 1;
    }
    
    .stat-value {
        font-size: 1.1rem;
        font-weight: 700;
        margin-bottom: 0.25rem;
    }
    
    .stat-label {
        font-size: 0.75rem;
        opacity: 0.8;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .route-details {
        padding: 1.5rem;
    }
    
    .detail-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #e5e7eb;
    }
    
    .detail-item:last-child {
        margin-bottom: 0;
        padding-bottom: 0;
        border-bottom: none;
    }
    
    .detail-label {
        color: #6b7280;
        font-weight: 500;
        font-size: 0.875rem;
    }
    
    .detail-value {
        font-weight: 600;
        color: #1f2937;
    }
    
    .price-badge {
        background: linear-gradient(135deg, #0e9f6e 0%, #0d8a5f 100%);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 700;
        font-size: 0.875rem;
    }
    
    .distance-badge {
        background: linear-gradient(135deg, #1a56db 0%, #2563eb 100%);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.875rem;
    }
    
    .trips-badge {
        background: rgba(245, 158, 11, 0.1);
        color: #f59e0b;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.875rem;
        border: 1px solid rgba(245, 158, 11, 0.3);
    }
    
    .bookings-badge {
        background: rgba(139, 92, 246, 0.1);
        color: #8b5cf6;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.875rem;
        border: 1px solid rgba(139, 92, 246, 0.3);
    }
    
    .status-badge {
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 700;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .status-active { background: rgba(14, 159, 110, 0.1); color: #0e9f6e; border: 1px solid rgba(14, 159, 110, 0.3); }
    .status-inactive { background: rgba(107, 114, 128, 0.1); color: #6b7280; border: 1px solid rgba(107, 114, 128, 0.3); }
    
    .action-buttons {
        display: flex;
        gap: 0.5rem;
        margin-top: 1rem;
    }
    
    .action-btn {
        flex: 1;
        padding: 0.75rem;
        border: none;
        border-radius: 12px;
        font-weight: 600;
        font-size: 0.875rem;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        text-decoration: none;
    }
    
    .action-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    
    .btn-edit { background: rgba(59, 130, 246, 0.1); color: #1a56db; border: 1px solid rgba(59, 130, 246, 0.3); }
    .btn-edit:hover { background: #1a56db; color: white; }
    
    .btn-delete { background: rgba(220, 38, 38, 0.1); color: #dc2626; border: 1px solid rgba(220, 38, 38, 0.3); }
    .btn-delete:hover { background: #dc2626; color: white; }
    
    .btn-schedule { background: rgba(14, 159, 110, 0.1); color: #0e9f6e; border: 1px solid rgba(14, 159, 110, 0.3); }
    .btn-schedule:hover { background: #0e9f6e; color: white; }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .stat-item {
        background: white;
        border-radius: 16px;
        padding: 1.5rem;
        text-align: center;
        border: 1px solid #e5e7eb;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        position: relative;
        overflow: hidden;
    }
    
    .stat-item::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #1a56db, #0e9f6e);
    }
    
    .stat-number {
        font-size: 2.5rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
        background: linear-gradient(135deg, #1a56db, #0e9f6e);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    
    .stat-text {
        color: #6b7280;
        font-weight: 600;
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .filter-card {
        background: white;
        border-radius: 16px;
        border: 1px solid #e5e7eb;
        padding: 1.5rem;
        margin-bottom: 2rem;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .form-control, .form-select {
        border: 2px solid #e5e7eb;
        border-radius: 12px;
        padding: 0.75rem 1rem;
        font-size: 0.9rem;
        transition: all 0.3s ease;
    }
    
    .form-control:focus, .form-select:focus {
        border-color: #1a56db;
        box-shadow: 0 0 0 3px rgba(26, 86, 219, 0.1);
    }
    
    .chart-container {
        background: white;
        border-radius: 16px;
        border: 1px solid #e5e7eb;
        padding: 1.5rem;
        height: 100%;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .chart-placeholder {
        height: 300px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .empty-state {
        text-align: center;
        padding: 3rem 2rem;
    }
    
    .empty-state-icon {
        font-size: 4rem;
        color: #e5e7eb;
        margin-bottom: 1.5rem;
    }
    
    .popular-route-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 1rem;
        border-bottom: 1px solid #e5e7eb;
        transition: all 0.3s ease;
    }
    
    .popular-route-item:hover {
        background: linear-gradient(90deg, rgba(26, 86, 219, 0.03), transparent);
    }
    
    .popular-route-item:last-child {
        border-bottom: none;
    }
    
    .route-info {
        flex: 1;
    }
    
    .route-stats-small {
        text-align: right;
    }
    
    .progress-bar {
        height: 6px;
        background: #e5e7eb;
        border-radius: 3px;
        overflow: hidden;
        margin-top: 0.5rem;
    }
    
    .progress-fill {
        height: 100%;
        background: linear-gradient(90deg, #1a56db, #0e9f6e);
        border-radius: 3px;
        transition: width 0.3s ease;
    }
</style>

<div class="admin-header">
    <div class="container-fluid">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="fas fa-route text-white"></i>
                        </div>
                    </div>
                    <div>
                        <h1 class="h3 mb-1 fw-bold text-dark">Route Management</h1>
                        <p class="text-muted mb-0">Manage bus routes and pricing</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 text-end">
                <button class="btn btn-primary px-4 py-2 rounded-pill" data-bs-toggle="modal" data-bs-target="#addRouteModal">
                    <i class="fas fa-plus-circle me-2"></i>Add New Route
                </button>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <div class="col-lg-10">
            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number"><?php echo number_format($totalRoutes); ?></div>
                    <div class="stat-text">Total Routes</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo number_format($activeRoutes); ?></div>
                    <div class="stat-text">Active Routes</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo number_format($totalDistance); ?></div>
                    <div class="stat-text">Total Distance (km)</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo number_format($routesWithTrips); ?></div>
                    <div class="stat-text">Routes with Trips</div>
                </div>
            </div>
            
            <div class="row mb-4">
                <!-- Popular Routes Chart -->
                <div class="col-lg-8 mb-4">
                    <div class="chart-container">
                        <h5 class="fw-bold mb-3">Popular Routes (Last 30 Days)</h5>
                        <div class="chart-placeholder">
                            <canvas id="popularRoutesChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="col-lg-4 mb-4">
                    <div class="chart-container">
                        <h5 class="fw-bold mb-3">Top Routes by Bookings</h5>
                        <div>
                            <?php if (count($popularRoutes) > 0): 
                                $maxBookings = max(array_column($popularRoutes, 'booking_count'));
                            ?>
                                <?php foreach ($popularRoutes as $route): 
                                    $percentage = ($route['booking_count'] / $maxBookings) * 100;
                                ?>
                                    <div class="popular-route-item">
                                        <div class="route-info">
                                            <div class="fw-bold text-dark">
                                                <?php echo htmlspecialchars($route['from_city']); ?> → <?php echo htmlspecialchars($route['to_city']); ?>
                                            </div>
                                            <div class="small text-muted"><?php echo $route['booking_count']; ?> bookings</div>
                                            <div class="progress-bar">
                                                <div class="progress-fill" style="width: <?php echo $percentage; ?>%"></div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="empty-state py-4">
                                    <i class="fas fa-route empty-state-icon"></i>
                                    <p class="text-muted mb-0">No booking data available</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="filter-card">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="active" <?php echo $filter_status === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $filter_status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Sort By</label>
                        <select name="sort" class="form-select">
                            <option value="id" <?php echo $sort === 'id' ? 'selected' : ''; ?>>ID</option>
                            <option value="from_city" <?php echo $sort === 'from_city' ? 'selected' : ''; ?>>From City</option>
                            <option value="to_city" <?php echo $sort === 'to_city' ? 'selected' : ''; ?>>To City</option>
                            <option value="distance" <?php echo $sort === 'distance' ? 'selected' : ''; ?>>Longest Distance</option>
                            <option value="duration" <?php echo $sort === 'duration' ? 'selected' : ''; ?>>Longest Duration</option>
                            <option value="price" <?php echo $sort === 'price' ? 'selected' : ''; ?>>Highest Price</option>
                            <option value="trips" <?php echo $sort === 'trips' ? 'selected' : ''; ?>>Most Trips</option>
                            <option value="bookings" <?php echo $sort === 'bookings' ? 'selected' : ''; ?>>Most Bookings</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Search</label>
                        <input type="text" name="search" class="form-control" placeholder="Search by city names..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100 rounded-pill">
                            <i class="fas fa-filter me-2"></i>Filter
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Routes Grid -->
            <div class="row">
                <?php if (count($routes) > 0): ?>
                    <?php foreach ($routes as $route): 
                        // Convert minutes to hours for display
                        $duration_hours = round($route['estimated_duration_minutes'] / 60, 1);
                    ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="route-card">
                                <div class="route-header">
                                    <div class="route-path">
                                        <div class="city">
                                            <div class="city-name"><?php echo htmlspecialchars($route['from_city']); ?></div>
                                            <div class="city-label">From</div>
                                        </div>
                                        <div class="route-arrow">
                                            <i class="fas fa-long-arrow-alt-right"></i>
                                        </div>
                                        <div class="city">
                                            <div class="city-name"><?php echo htmlspecialchars($route['to_city']); ?></div>
                                            <div class="city-label">To</div>
                                        </div>
                                    </div>
                                    <div class="route-stats">
                                        <div class="stat">
                                            <div class="stat-value"><?php echo number_format($route['distance_km'], 1); ?> km</div>
                                            <div class="stat-label">Distance</div>
                                        </div>
                                        <div class="stat">
                                            <div class="stat-value"><?php echo $duration_hours; ?>h</div>
                                            <div class="stat-label">Duration</div>
                                        </div>
                                        <div class="stat">
                                            <div class="stat-value">UGX <?php echo number_format($route['base_price']); ?></div>
                                            <div class="stat-label">Price</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="route-details">
                                    <div class="detail-item">
                                        <span class="detail-label">Base Price</span>
                                        <span class="price-badge">UGX <?php echo number_format($route['base_price']); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Total Trips</span>
                                        <span class="trips-badge"><?php echo $route['total_trips']; ?> trips</span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Total Bookings</span>
                                        <span class="bookings-badge"><?php echo $route['total_bookings']; ?> bookings</span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Created</span>
                                        <span class="detail-value small"><?php echo date('M j, Y', strtotime($route['created_at'])); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Status</span>
                                        <span class="status-badge status-<?php echo $route['status']; ?>">
                                            <i class="fas fa-circle me-1 small"></i><?php echo ucfirst($route['status']); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="action-buttons">
                                        <button class="action-btn btn-edit" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editRouteModal"
                                                data-route-id="<?php echo $route['id']; ?>"
                                                data-from-city="<?php echo htmlspecialchars($route['from_city']); ?>"
                                                data-to-city="<?php echo htmlspecialchars($route['to_city']); ?>"
                                                data-distance="<?php echo $route['distance_km']; ?>"
                                                data-duration="<?php echo $route['estimated_duration_minutes']; ?>"
                                                data-base-price="<?php echo $route['base_price']; ?>"
                                                data-status="<?php echo $route['status']; ?>">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <a href="trips.php?route_id=<?php echo $route['id']; ?>&action=create" class="action-btn btn-schedule">
                                            <i class="fas fa-calendar-plus"></i> Schedule
                                        </a>
                                        <form method="POST" class="d-inline action-btn-form" style="flex: 1;" onsubmit="return confirm('Are you sure you want to delete this route?');">
                                            <input type="hidden" name="route_id" value="<?php echo $route['id']; ?>">
                                            <button type="submit" name="delete_route" class="action-btn btn-delete w-100" <?php echo $route['total_trips'] > 0 ? 'disabled' : ''; ?>>
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="dashboard-card">
                            <div class="empty-state">
                                <div class="empty-state-icon">
                                    <i class="fas fa-route"></i>
                                </div>
                                <h5 class="mb-2">No Routes Found</h5>
                                <p class="text-muted mb-4">Create your first route to get started.</p>
                                <button class="btn btn-primary px-4 py-2 rounded-pill" data-bs-toggle="modal" data-bs-target="#addRouteModal">
                                    <i class="fas fa-plus-circle me-2"></i>Add First Route
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Add Route Modal -->
<div class="modal fade" id="addRouteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Add New Route</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="from_city">From City *</label>
                                <input type="text" class="form-control" id="from_city" name="from_city" list="cities-list" required>
                                <datalist id="cities-list">
                                    <?php foreach ($cities as $city): ?>
                                        <option value="<?php echo htmlspecialchars($city['city']); ?>">
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="to_city">To City *</label>
                                <input type="text" class="form-control" id="to_city" name="to_city" list="cities-list" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="distance_km">Distance (km) *</label>
                                <input type="number" class="form-control" id="distance_km" name="distance_km" required min="1" step="0.01" placeholder="e.g., 250.5">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="estimated_duration_minutes">Duration (minutes) *</label>
                                <input type="number" class="form-control" id="estimated_duration_minutes" name="estimated_duration_minutes" required min="1" placeholder="e.g., 240">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <div class="form-group">
                                <label class="form-label" for="base_price">Base Price (UGX) *</label>
                                <input type="number" class="form-control" id="base_price" name="base_price" required min="1000" step="1000" placeholder="e.g., 25000">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_route" class="btn btn-primary rounded-pill px-4">Add Route</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Route Modal -->
<div class="modal fade" id="editRouteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Route</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <input type="hidden" id="edit_route_id" name="route_id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="edit_from_city">From City *</label>
                                <input type="text" class="form-control" id="edit_from_city" name="from_city" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="edit_to_city">To City *</label>
                                <input type="text" class="form-control" id="edit_to_city" name="to_city" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="edit_distance_km">Distance (km) *</label>
                                <input type="number" class="form-control" id="edit_distance_km" name="distance_km" required min="1" step="0.01">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="edit_estimated_duration_minutes">Duration (minutes) *</label>
                                <input type="number" class="form-control" id="edit_estimated_duration_minutes" name="estimated_duration_minutes" required min="1">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="edit_base_price">Base Price (UGX) *</label>
                                <input type="number" class="form-control" id="edit_base_price" name="base_price" required min="1000" step="1000">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="edit_status">Status</label>
                                <select class="form-select" id="edit_status" name="status" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_route" class="btn btn-primary rounded-pill px-4">Update Route</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Popular Routes Chart
    const popularRoutesCtx = document.getElementById('popularRoutesChart').getContext('2d');
    
    const popularRoutesData = {
        labels: [
            <?php 
            $labels = [];
            $dataPoints = [];
            foreach ($popularRoutes as $route) {
                $labels[] = "'" . htmlspecialchars($route['from_city'] . ' → ' . $route['to_city']) . "'";
                $dataPoints[] = $route['booking_count'];
            }
            // If no data, show empty chart
            if (empty($labels)) {
                $labels = ["'No data'"];
                $dataPoints = [0];
            }
            echo implode(', ', $labels);
            ?>
        ],
        datasets: [{
            label: 'Bookings',
            data: [<?php echo implode(', ', $dataPoints); ?>],
            backgroundColor: [
                'rgba(26, 86, 219, 0.8)',
                'rgba(14, 159, 110, 0.8)',
                'rgba(245, 158, 11, 0.8)',
                'rgba(220, 38, 38, 0.8)',
                'rgba(139, 92, 246, 0.8)'
            ],
            borderColor: [
                '#1a56db',
                '#0e9f6e',
                '#f59e0b',
                '#dc2626',
                '#8b5cf6'
            ],
            borderWidth: 2
        }]
    };

    const popularRoutesChart = new Chart(popularRoutesCtx, {
        type: 'bar',
        data: popularRoutesData,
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
                        stepSize: 1
                    }
                }
            }
        }
    });

    // Edit route modal handler
    const editRouteModal = document.getElementById('editRouteModal');
    if (editRouteModal) {
        editRouteModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            document.getElementById('edit_route_id').value = button.getAttribute('data-route-id');
            document.getElementById('edit_from_city').value = button.getAttribute('data-from-city');
            document.getElementById('edit_to_city').value = button.getAttribute('data-to-city');
            document.getElementById('edit_distance_km').value = button.getAttribute('data-distance');
            document.getElementById('edit_estimated_duration_minutes').value = button.getAttribute('data-duration');
            document.getElementById('edit_base_price').value = button.getAttribute('data-base-price');
            document.getElementById('edit_status').value = button.getAttribute('data-status');
        });
    }
    
    // Auto-calculate duration based on distance
    const distanceInput = document.getElementById('distance_km');
    const durationInput = document.getElementById('estimated_duration_minutes');
    if (distanceInput && durationInput) {
        distanceInput.addEventListener('input', function() {
            const distance = parseFloat(this.value);
            if (distance && !isNaN(distance)) {
                // Estimate duration: 1 minute per 1.125km (approx 67.5 km/h average speed)
                const estimatedDuration = Math.round(distance * 1.125);
                durationInput.value = estimatedDuration;
            }
        });
    }
    
    // Show success/error messages
    <?php if (isset($_SESSION['success_message'])): ?>
        showNotification('<?php echo $_SESSION['success_message']; ?>', 'success');
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error_message'])): ?>
        showNotification('<?php echo $_SESSION['error_message']; ?>', 'error');
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>
});

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type === 'success' ? 'success' : 'danger'} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    notification.innerHTML = `
        <div class="d-flex align-items-center">
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'} me-2"></i>
            <span>${message}</span>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        if (notification.parentNode) {
            notification.parentNode.removeChild(notification);
        }
    }, 5000);
}
</script>

<?php include 'includes/footer.php'; ?>
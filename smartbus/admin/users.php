<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_user'])) {
        // Update user
        $user_id = $_POST['user_id'];
        $fullname = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $role = $_POST['role'];
        
        // Prevent changing own role
        if ($user_id == $_SESSION['admin_id'] && $role !== 'admin') {
            $_SESSION['error_message'] = "You cannot change your own role!";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, role = ? WHERE id = ?");
                $stmt->execute([$fullname, $email, $phone, $role, $user_id]);
                $_SESSION['success_message'] = "User updated successfully!";
            } catch (PDOException $e) {
                $_SESSION['error_message'] = "Error updating user: " . $e->getMessage();
            }
        }
    } elseif (isset($_POST['delete_user'])) {
        // Delete user
        $user_id = $_POST['user_id'];
        
        // Prevent self-deletion
        if ($user_id == $_SESSION['admin_id']) {
            $_SESSION['error_message'] = "You cannot delete your own account!";
        } else {
            try {
                // Check user role
                $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user_role = $stmt->fetchColumn();
                
                // Prevent deleting other admins
                if ($user_role === 'admin') {
                    $_SESSION['error_message'] = "Cannot delete admin users!";
                } else {
                    // Check if user has bookings
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ?");
                    $stmt->execute([$user_id]);
                    $bookings_count = $stmt->fetchColumn();
                    
                    if ($bookings_count > 0) {
                        $_SESSION['error_message'] = "Cannot delete user with existing bookings!";
                    } else {
                        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                        $stmt->execute([$user_id]);
                        $_SESSION['success_message'] = "User deleted successfully!";
                    }
                }
            } catch (PDOException $e) {
                $_SESSION['error_message'] = "Error deleting user: " . $e->getMessage();
            }
        }
    } elseif (isset($_POST['reset_password'])) {
        // Reset user password
        $user_id = $_POST['user_id'];
        $new_password = password_hash('123456', PASSWORD_DEFAULT); // Default reset password
        
        try {
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$new_password, $user_id]);
            $_SESSION['success_message'] = "Password reset successfully! Default password: 123456";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error resetting password: " . $e->getMessage();
        }
    } elseif (isset($_POST['toggle_verification'])) {
        // Toggle email verification
        $user_id = $_POST['user_id'];
        
        try {
            $stmt = $pdo->prepare("SELECT email_verified FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $current_status = $stmt->fetchColumn();
            
            $new_status = ($current_status == 1) ? 0 : 1;
            
            $update_stmt = $pdo->prepare("UPDATE users SET email_verified = ? WHERE id = ?");
            $update_stmt->execute([$new_status, $user_id]);
            
            $status_text = $new_status ? 'verified' : 'unverified';
            $_SESSION['success_message'] = "Email status updated to $status_text!";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error updating email verification: " . $e->getMessage();
        }
    }
    
    header('Location: users.php');
    exit;
}

// Handle filters and search
$filter_role = $_GET['role'] ?? '';
$filter_verified = $_GET['verified'] ?? '';
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'newest';

// Build query
$query = "SELECT u.*, 
          COUNT(b.id) as total_bookings,
          COALESCE(SUM(CASE WHEN b.status = 'confirmed' THEN b.total_amount ELSE 0 END), 0) as total_spent
          FROM users u 
          LEFT JOIN bookings b ON u.id = b.user_id 
          WHERE 1=1";

$params = [];

if (!empty($filter_role)) {
    $query .= " AND u.role = ?";
    $params[] = $filter_role;
}

if ($filter_verified !== '') {
    $query .= " AND u.email_verified = ?";
    $params[] = (int)$filter_verified; // Cast to integer for safety
}

if (!empty($search)) {
    $query .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$query .= " GROUP BY u.id";

// Add sorting
switch ($sort) {
    case 'name':
        $query .= " ORDER BY u.full_name ASC";
        break;
    case 'bookings':
        $query .= " ORDER BY total_bookings DESC";
        break;
    case 'spent':
        $query .= " ORDER BY total_spent DESC";
        break;
    case 'oldest':
        $query .= " ORDER BY u.created_at ASC";
        break;
    case 'newest':
    default:
        $query .= " ORDER BY u.created_at DESC";
        break;
}

// Get users
try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
    
    // Get user statistics
    $stmt = $pdo->query("SELECT COUNT(*) as total_users FROM users");
    $totalUsers = $stmt->fetch()['total_users'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as verified_users FROM users WHERE email_verified = 1");
    $verifiedUsers = $stmt->fetch()['verified_users'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as new_today FROM users WHERE DATE(created_at) = CURDATE()");
    $newToday = $stmt->fetch()['new_today'];
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT user_id) as booking_users FROM bookings WHERE status = 'confirmed'");
    $bookingUsers = $stmt->fetch()['booking_users'];
    
    // Get user growth data for chart
    $stmt = $pdo->query("
        SELECT DATE(created_at) as date, COUNT(*) as count 
        FROM users 
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at) 
        ORDER BY date ASC
    ");
    $userGrowth = $stmt->fetchAll();
    
    // Get top users by bookings - FIXED GROUP BY clause
    $stmt = $pdo->query("
        SELECT u.full_name, u.email, COUNT(b.id) as booking_count,
               COALESCE(SUM(b.total_amount), 0) as total_spent
        FROM users u 
        LEFT JOIN bookings b ON u.id = b.user_id AND b.status = 'confirmed'
        WHERE u.role = 'user'
        GROUP BY u.id, u.full_name, u.email
        ORDER BY booking_count DESC 
        LIMIT 5
    ");
    $topUsers = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Users page error: " . $e->getMessage());
    $users = $topUsers = $userGrowth = [];
    $totalUsers = $verifiedUsers = $newToday = $bookingUsers = 0;
    $_SESSION['error_message'] = "Database error: " . $e->getMessage();
}

$page_title = "User Management";
include 'includes/header.php';
?>

<style>
    .user-card {
        background: white;
        border-radius: 16px;
        border: 1px solid #e5e7eb;
        transition: all 0.3s ease;
        overflow: hidden;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .user-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    }
    
    .user-header {
        background: linear-gradient(135deg, #1a56db 0%, #1e40af 100%);
        color: white;
        padding: 1.5rem;
        position: relative;
        overflow: hidden;
        text-align: center;
    }
    
    .user-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,0 L100,100 Z" fill="rgba(255,255,255,0.1)"/></svg>');
        background-size: cover;
    }
    
    .user-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1rem;
        border: 3px solid rgba(255, 255, 255, 0.3);
        font-size: 2rem;
    }
    
    .user-name {
        font-size: 1.25rem;
        font-weight: 700;
        margin-bottom: 0.25rem;
    }
    
    .user-email {
        font-size: 0.9rem;
        opacity: 0.9;
    }
    
    .user-details {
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
    
    .stats-badge {
        background: linear-gradient(135deg, #1a56db 0%, #2563eb 100%);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.875rem;
    }
    
    .spent-badge {
        background: linear-gradient(135deg, #0e9f6e 0%, #0d8a5f 100%);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 700;
        font-size: 0.875rem;
    }
    
    .role-badge {
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 700;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .role-admin { background: rgba(220, 38, 38, 0.1); color: #dc2626; border: 1px solid rgba(220, 38, 38, 0.3); }
    .role-user { background: rgba(59, 130, 246, 0.1); color: #1a56db; border: 1px solid rgba(59, 130, 246, 0.3); }
    
    .action-buttons {
        display: flex;
        gap: 0.5rem;
    }
    
    .action-btn {
        padding: 0.5rem;
        border: none;
        border-radius: 8px;
        font-size: 0.75rem;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
    }
    
    .action-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    
    .btn-edit { background: rgba(59, 130, 246, 0.1); color: #1a56db; border: 1px solid rgba(59, 130, 246, 0.3); }
    .btn-edit:hover { background: #1a56db; color: white; }
    
    .btn-delete { background: rgba(220, 38, 38, 0.1); color: #dc2626; border: 1px solid rgba(220, 38, 38, 0.3); }
    .btn-delete:hover { background: #dc2626; color: white; }
    
    .btn-reset { background: rgba(245, 158, 11, 0.1); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.3); }
    .btn-reset:hover { background: #f59e0b; color: white; }
    
    .btn-verify { background: rgba(14, 159, 110, 0.1); color: #0e9f6e; border: 1px solid rgba(14, 159, 110, 0.3); }
    .btn-verify:hover { background: #0e9f6e; color: white; }
    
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
    
    .top-user-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 1rem;
        border-bottom: 1px solid #e5e7eb;
        transition: all 0.3s ease;
    }
    
    .top-user-item:hover {
        background: linear-gradient(90deg, rgba(26, 86, 219, 0.03), transparent);
    }
    
    .top-user-item:last-child {
        border-bottom: none;
    }
    
    .user-rank {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: linear-gradient(135deg, #1a56db, #1e40af);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.875rem;
    }
    
    .user-info {
        flex: 1;
        margin-left: 1rem;
    }
    
    .user-stats {
        text-align: right;
    }
    
    .table-responsive {
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .table {
        margin: 0;
        border-collapse: separate;
        border-spacing: 0;
    }
    
    .table thead th {
        background: linear-gradient(135deg, #1a56db 0%, #1e40af 100%);
        color: white;
        border: none;
        padding: 1.25rem 1rem;
        font-weight: 600;
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .table tbody td {
        padding: 1.25rem 1rem;
        border-bottom: 1px solid #e5e7eb;
        vertical-align: middle;
    }
    
    .table tbody tr:last-child td {
        border-bottom: none;
    }
    
    .table tbody tr:hover {
        background: linear-gradient(90deg, rgba(26, 86, 219, 0.03), transparent);
    }
    
    .email-verified-badge {
        padding: 0.25rem 0.5rem;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    
    .email-verified-true { background: rgba(14, 159, 110, 0.1); color: #0e9f6e; border: 1px solid rgba(14, 159, 110, 0.3); }
    .email-verified-false { background: rgba(107, 114, 128, 0.1); color: #6b7280; border: 1px solid rgba(107, 114, 128, 0.3); }
</style>

<div class="admin-header">
    <div class="container-fluid">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="fas fa-users text-white"></i>
                        </div>
                    </div>
                    <div>
                        <h1 class="h3 mb-1 fw-bold text-dark">User Management</h1>
                        <p class="text-muted mb-0">Manage and monitor all system users</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 text-end">
                <button class="btn btn-primary px-4 py-2 rounded-pill" onclick="exportUsers()">
                    <i class="fas fa-download me-2"></i>Export Users
                </button>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="col-lg-10">
            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number"><?php echo number_format($totalUsers); ?></div>
                    <div class="stat-text">Total Users</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo number_format($verifiedUsers); ?></div>
                    <div class="stat-text">Verified Users</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo number_format($newToday); ?></div>
                    <div class="stat-text">New Today</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo number_format($bookingUsers); ?></div>
                    <div class="stat-text">Booked Users</div>
                </div>
            </div>
            
            <div class="row mb-4">
                <!-- User Growth Chart -->
                <div class="col-lg-8 mb-4">
                    <div class="chart-container">
                        <h5 class="fw-bold mb-3">User Growth (Last 30 Days)</h5>
                        <div class="chart-placeholder">
                            <canvas id="growthChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Top Users -->
                <div class="col-lg-4 mb-4">
                    <div class="chart-container">
                        <h5 class="fw-bold mb-3">Top Users by Bookings</h5>
                        <div>
                            <?php if (count($topUsers) > 0): ?>
                                <?php foreach ($topUsers as $index => $user): ?>
                                    <div class="top-user-item">
                                        <div class="user-rank"><?php echo $index + 1; ?></div>
                                        <div class="user-info">
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($user['full_name'] ?: 'No Name'); ?></div>
                                            <div class="small text-muted"><?php echo htmlspecialchars($user['email']); ?></div>
                                        </div>
                                        <div class="user-stats">
                                            <div class="fw-bold text-primary"><?php echo $user['booking_count']; ?> bookings</div>
                                            <div class="small text-success">UGX <?php echo number_format($user['total_spent']); ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="empty-state py-4">
                                    <i class="fas fa-users empty-state-icon"></i>
                                    <p class="text-muted mb-0">No user data available</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="filter-card">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-2">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select">
                            <option value="">All Roles</option>
                            <option value="admin" <?php echo $filter_role === 'admin' ? 'selected' : ''; ?>>Admin</option>
                            <option value="user" <?php echo $filter_role === 'user' ? 'selected' : ''; ?>>User</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Verification</label>
                        <select name="verified" class="form-select">
                            <option value="">All</option>
                            <option value="1" <?php echo $filter_verified === '1' ? 'selected' : ''; ?>>Verified</option>
                            <option value="0" <?php echo $filter_verified === '0' ? 'selected' : ''; ?>>Unverified</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Sort By</label>
                        <select name="sort" class="form-select">
                            <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                            <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                            <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Name (A-Z)</option>
                            <option value="bookings" <?php echo $sort === 'bookings' ? 'selected' : ''; ?>>Most Bookings</option>
                            <option value="spent" <?php echo $sort === 'spent' ? 'selected' : ''; ?>>Most Spent</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Search</label>
                        <input type="text" name="search" class="form-control" placeholder="Name, Email, Phone..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100 rounded-pill">
                            <i class="fas fa-filter me-2"></i>Filter
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Users Table -->
            <div class="dashboard-card">
                <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0 fw-bold">All Users</h5>
                        <p class="text-muted mb-0 small">Manage user accounts and permissions</p>
                    </div>
                    <div class="text-muted small">
                        Showing <?php echo count($users); ?> users
                    </div>
                </div>
                <div class="card-body p-0">
                    <?php if (count($users) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Contact</th>
                                        <th>Role</th>
                                        <th>Email Status</th>
                                        <th>Bookings</th>
                                        <th>Total Spent</th>
                                        <th>Joined</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="bg-primary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                                        <i class="fas fa-user text-primary"></i>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($user['full_name'] ?: 'No Name'); ?></div>
                                                        <small class="text-muted">ID: <?php echo $user['id']; ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="small">
                                                    <div><i class="fas fa-phone me-2 text-muted"></i><?php echo htmlspecialchars($user['phone']); ?></div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="role-badge role-<?php echo $user['role']; ?>">
                                                    <i class="fas fa-<?php echo $user['role'] === 'admin' ? 'shield-alt' : 'user'; ?> me-1 small"></i><?php echo ucfirst($user['role']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="email-verified-badge email-verified-<?php echo $user['email_verified'] ? 'true' : 'false'; ?>">
                                                    <i class="fas fa-<?php echo $user['email_verified'] ? 'check-circle' : 'times-circle'; ?> me-1"></i>
                                                    <?php echo $user['email_verified'] ? 'Verified' : 'Not Verified'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="stats-badge"><?php echo $user['total_bookings']; ?> bookings</span>
                                            </td>
                                            <td>
                                                <span class="spent-badge">UGX <?php echo number_format($user['total_spent']); ?></span>
                                            </td>
                                            <td>
                                                <small class="text-muted"><?php echo date('M j, Y', strtotime($user['created_at'])); ?></small>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="action-btn btn-edit" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#editUserModal"
                                                            data-user-id="<?php echo $user['id']; ?>"
                                                            data-full_name="<?php echo htmlspecialchars($user['full_name']); ?>"
                                                            data-email="<?php echo htmlspecialchars($user['email']); ?>"
                                                            data-phone="<?php echo htmlspecialchars($user['phone']); ?>"
                                                            data-role="<?php echo $user['role']; ?>"
                                                            title="Edit User">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                        <button type="submit" name="toggle_verification" class="action-btn btn-verify" title="Toggle Email Verification">
                                                            <i class="fas fa-<?php echo $user['email_verified'] ? 'times' : 'check'; ?>"></i>
                                                        </button>
                                                    </form>
                                                    <button class="action-btn btn-reset" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#resetPasswordModal"
                                                            data-user-id="<?php echo $user['id']; ?>"
                                                            data-fullname="<?php echo htmlspecialchars($user['full_name'] ?: $user['email']); ?>"
                                                            title="Reset Password">
                                                        <i class="fas fa-key"></i>
                                                    </button>
                                                    <?php if ($user['id'] != $_SESSION['admin_id'] && $user['role'] !== 'admin'): ?>
                                                    <button class="action-btn btn-delete" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#deleteUserModal"
                                                            data-user-id="<?php echo $user['id']; ?>"
                                                            data-fullname="<?php echo htmlspecialchars($user['full_name'] ?: $user['email']); ?>"
                                                            title="Delete User">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                    <?php else: ?>
                                                    <button class="action-btn btn-delete" disabled style="opacity: 0.3; cursor: not-allowed;" title="Cannot delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <h5 class="mb-2">No Users Found</h5>
                            <p class="text-muted mb-4">No user accounts match your current filters.</p>
                            <a href="users.php" class="btn btn-primary px-4 py-2 rounded-pill">
                                <i class="fas fa-refresh me-2"></i>Clear Filters
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <input type="hidden" id="edit_user_id" name="user_id">
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="form-label" for="edit_fullname">Full Name</label>
                        <input type="text" class="form-control" id="edit_fullname" name="fullname" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label" for="edit_email">Email Address</label>
                        <input type="email" class="form-control" id="edit_email" name="email" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label" for="edit_phone">Phone Number</label>
                        <input type="tel" class="form-control" id="edit_phone" name="phone" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="edit_role">Role</label>
                        <select class="form-select" id="edit_role" name="role" required>
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                        <small class="text-muted">Note: You cannot change your own role</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_user" class="btn btn-primary rounded-pill px-4">Update User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-key me-2"></i>Reset Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <input type="hidden" id="reset_user_id" name="user_id">
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <div class="bg-warning bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-key fa-2x text-warning"></i>
                        </div>
                        <h5 class="fw-bold">Reset Password</h5>
                        <p class="text-muted">Reset password for <span id="reset_user_name" class="fw-bold text-dark"></span>?</p>
                        <p class="text-muted small">Password will be reset to: <code>123456</code></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="reset_password" class="btn btn-warning rounded-pill px-4">Reset Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete User Modal -->
<div class="modal fade" id="deleteUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-trash me-2"></i>Delete User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <input type="hidden" id="delete_user_id" name="user_id">
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <div class="bg-danger bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-exclamation-triangle fa-2x text-danger"></i>
                        </div>
                        <h5 class="fw-bold">Confirm Deletion</h5>
                        <p class="text-muted">Are you sure you want to delete user <span id="delete_user_name" class="fw-bold text-dark"></span>? This action cannot be undone.</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_user" class="btn btn-danger rounded-pill px-4">Delete User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // User Growth Chart
    const growthCtx = document.getElementById('growthChart').getContext('2d');
    
    const growthData = {
        labels: [
            <?php 
            $labels = [];
            $dataPoints = [];
            foreach ($userGrowth as $data) {
                $labels[] = "'" . date('M j', strtotime($data['date'])) . "'";
                $dataPoints[] = $data['count'];
            }
            // If no data, show empty chart
            if (empty($labels)) {
                for ($i = 29; $i >= 0; $i--) {
                    $date = date('M j', strtotime("-$i days"));
                    $labels[] = "'$date'";
                    $dataPoints[] = 0;
                }
            }
            echo implode(', ', $labels);
            ?>
        ],
        datasets: [{
            label: 'New Users',
            data: [<?php echo implode(', ', $dataPoints); ?>],
            backgroundColor: 'rgba(26, 86, 219, 0.1)',
            borderColor: '#1a56db',
            borderWidth: 3,
            tension: 0.4,
            fill: true
        }]
    };

    const growthChart = new Chart(growthCtx, {
        type: 'line',
        data: growthData,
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

    // Edit user modal handler
    const editUserModal = document.getElementById('editUserModal');
    if (editUserModal) {
        editUserModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            document.getElementById('edit_user_id').value = button.getAttribute('data-user-id');
            document.getElementById('edit_fullname').value = button.getAttribute('data-fullname');
            document.getElementById('edit_email').value = button.getAttribute('data-email');
            document.getElementById('edit_phone').value = button.getAttribute('data-phone');
            document.getElementById('edit_role').value = button.getAttribute('data-role');
        });
    }
    
    // Reset password modal handler
    const resetPasswordModal = document.getElementById('resetPasswordModal');
    if (resetPasswordModal) {
        resetPasswordModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            document.getElementById('reset_user_id').value = button.getAttribute('data-user-id');
            document.getElementById('reset_user_name').textContent = button.getAttribute('data-fullname');
        });
    }
    
    // Delete user modal handler
    const deleteUserModal = document.getElementById('deleteUserModal');
    if (deleteUserModal) {
        deleteUserModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            document.getElementById('delete_user_id').value = button.getAttribute('data-user-id');
            document.getElementById('delete_user_name').textContent = button.getAttribute('data-fullname');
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

function exportUsers() {
    // Get current filter parameters
    const params = new URLSearchParams(window.location.search);
    
    // Redirect to export script with current filters
    window.location.href = `export_users.php?${params.toString()}`;
}
</script>

<?php include 'includes/footer.php'; ?>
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
  <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-2 mb-4">
            <div class="sidebar sticky-top">
                <nav class="nav flex-column">
                    <a class="nav-link active" href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a class="nav-link" href="manage_bookings.php">
                        <i class="fas fa-ticket-alt"></i> Bookings
                    </a>
                    </a>
                    <a class="nav-link" href="manage_buses.php">
                        <i class="fas fa-bus"></i> Buses
                    </a>
                    <a class="nav-link" href="routes.php">
                        <i class="fas fa-route"></i> Routes
                    </a>
                    <a class="nav-link" href="trips.php">
                        <i class="fas fa-calendar-alt"></i> Trips
                    </a>
                    <a class="nav-link" href="users.php">
                        <i class="fas fa-users"></i> Users
                    </a>
                    <a class="nav-link" href="payments.php">
                        <i class="fas fa-credit-card"></i> Payments
                    </a>
                    <a class="nav-link" href="reports.php">
                        <i class="fas fa-chart-bar"></i> Reports
                    </a>
                    <?php if ($_SESSION['admin_role'] == 'super_admin'): ?>
                    <a class="nav-link" href="admins.php">
                        <i class="fas fa-user-shield"></i> Admins
                    </a>
                    <?php endif; ?>
                </nav>
                
                <!-- System Status -->
                <div class="mt-4 pt-3 border-top">
                    <h6 class="text-muted text-uppercase small fw-bold mb-3">System Status</h6>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small">Database</span>
                        <span class="badge bg-success small">Online</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small">Server Load</span>
                        <span class="badge bg-warning small">Medium</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="small">Last Backup</span>
                        <span class="badge bg-info small">Today</span>
                    </div>
                </div>
            </div>
        </div>
        
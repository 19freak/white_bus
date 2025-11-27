<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Check if super admin
if ($_SESSION['admin_role'] !== 'super_admin') {
    $_SESSION['error_message'] = "Access denied. Super admin privileges required.";
    header('Location: dashboard.php');
    exit;
}

$page_title = "Manage Administrators";
include 'includes/header.php';

// Handle actions
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? 0;

// Delete admin
if ($action === 'delete' && $id) {
    // Prevent self-deletion
    if ($id == $_SESSION['admin_id']) {
        $_SESSION['error_message'] = "You cannot delete your own account!";
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['success_message'] = "Admin deleted successfully!";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error deleting admin: " . $e->getMessage();
        }
    }
    header('Location: admins.php');
    exit;
}

// Add/Edit admin
if ($_POST['action'] ?? '' === 'save_admin') {
    $admin_id = $_POST['admin_id'] ?? 0;
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $status = $_POST['status'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Name is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    // Check if email exists (for new admins or when email is changed)
    if ($admin_id) {
        $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ? AND id != ?");
        $stmt->execute([$email, $admin_id]);
    } else {
        $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
        $stmt->execute([$email]);
    }
    
    if ($stmt->fetch()) {
        $errors[] = "Email already exists";
    }
    
    if (!$admin_id && empty($password)) {
        $errors[] = "Password is required for new admins";
    }
    
    if (!empty($password) && $password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    if (empty($errors)) {
        try {
            if ($admin_id) {
                // Update existing admin
                if (!empty($password)) {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE admins SET name = ?, email = ?, role = ?, status = ?, password = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$name, $email, $role, $status, $hashed_password, $admin_id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE admins SET name = ?, email = ?, role = ?, status = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$name, $email, $role, $status, $admin_id]);
                }
                $_SESSION['success_message'] = "Admin updated successfully!";
            } else {
                // Create new admin
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO admins (name, email, password, role, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
                $stmt->execute([$name, $email, $hashed_password, $role, $status]);
                $_SESSION['success_message'] = "Admin created successfully!";
            }
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error saving admin: " . $e->getMessage();
        }
        header('Location: admins.php');
        exit;
    } else {
        $_SESSION['error_message'] = implode("<br>", $errors);
    }
}

// Toggle admin status
if ($action === 'toggle_status' && $id) {
    // Prevent self-deactivation
    if ($id == $_SESSION['admin_id']) {
        $_SESSION['error_message'] = "You cannot deactivate your own account!";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE admins SET status = IF(status = 'active', 'inactive', 'active'), updated_at = NOW() WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['success_message'] = "Admin status updated successfully!";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error updating admin status: " . $e->getMessage();
        }
    }
    header('Location: admins.php');
    exit;
}

// Search and filter parameters
$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Build query with filters
$query = "SELECT * FROM admins WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (name LIKE ? OR email LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term]);
}

if (!empty($role_filter)) {
    $query .= " AND role = ?";
    $params[] = $role_filter;
}

if (!empty($status_filter)) {
    $query .= " AND status = ?";
    $params[] = $status_filter;
}

$query .= " ORDER BY created_at DESC";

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
$admins = $stmt->fetchAll();

// Get admin statistics
$stats_query = "
    SELECT 
        COUNT(*) as total_admins,
        COUNT(CASE WHEN status = 'active' THEN 1 END) as active_admins,
        COUNT(CASE WHEN status = 'inactive' THEN 1 END) as inactive_admins,
        COUNT(CASE WHEN role = 'super_admin' THEN 1 END) as super_admins,
        COUNT(CASE WHEN role = 'admin' THEN 1 END) as regular_admins
    FROM admins
";
$stats_stmt = $pdo->query($stats_query);
$admin_stats = $stats_stmt->fetch();

// Get admin for editing
$edit_admin = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
    $stmt->execute([$id]);
    $edit_admin = $stmt->fetch();
}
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
    }
    
    .stat-card.total::before { background: linear-gradient(90deg, var(--primary), #3b82f6); }
    .stat-card.active::before { background: linear-gradient(90deg, var(--secondary), #10b981); }
    .stat-card.inactive::before { background: linear-gradient(90deg, var(--warning), #f59e0b); }
    .stat-card.super::before { background: linear-gradient(90deg, var(--danger), #ef4444); }
    
    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    }
    
    .stat-value {
        font-size: 2rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
    }
    
    .stat-card.total .stat-value { color: var(--primary); }
    .stat-card.active .stat-value { color: var(--secondary); }
    .stat-card.inactive .stat-value { color: var(--warning); }
    .stat-card.super .stat-value { color: var(--danger); }
    
    .stat-label {
        color: var(--gray);
        font-weight: 600;
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .filter-card {
        background: white;
        border-radius: 16px;
        border: 1px solid var(--border);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        margin-bottom: 2rem;
    }
    
    .admin-card {
        background: white;
        border-radius: 16px;
        border: 1px solid var(--border);
        transition: all 0.3s ease;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        margin-bottom: 1.5rem;
        overflow: hidden;
    }
    
    .admin-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    }
    
    .admin-header {
        background: linear-gradient(135deg, var(--light) 0%, #f8fafc 100%);
        border-bottom: 1px solid var(--border);
        padding: 1.25rem 1.5rem;
    }
    
    .admin-body {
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
    
    .role-badge {
        background: var(--light);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 0.5rem 1rem;
        font-size: 0.8rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
    }
    
    .role-badge i {
        margin-right: 0.5rem;
    }
    
    .admin-avatar {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.5rem;
        font-weight: 700;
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
    
    .modal-header {
        background: linear-gradient(135deg, var(--light) 0%, #f8fafc 100%);
        border-bottom: 1px solid var(--border);
    }
    
    .form-section {
        background: var(--light);
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        border: 1px solid var(--border);
    }
    
    .form-section-title {
        font-weight: 700;
        color: var(--dark);
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
    }
    
    .form-section-title i {
        margin-right: 0.5rem;
        color: var(--primary);
    }
</style>

<div class="page-header">
    <div class="container-fluid">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="fas fa-users-cog text-white"></i>
                        </div>
                    </div>
                    <div>
                        <h1 class="h3 mb-1 fw-bold text-dark">Manage Administrators</h1>
                        <p class="text-muted mb-0">Manage system administrators and their permissions</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 text-end">
                <button type="button" class="btn btn-primary px-4 py-2 rounded-pill" data-bs-toggle="modal" data-bs-target="#adminModal">
                    <i class="fas fa-plus-circle me-2"></i>Add Admin
                </button>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <?php include 'includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="col-lg-10">
        <!-- Admin Statistics -->
        <div class="stats-grid">
            <div class="stat-card total">
                <div class="stat-value"><?php echo number_format($admin_stats['total_admins']); ?></div>
                <div class="stat-label">Total Admins</div>
            </div>
            
            <div class="stat-card active">
                <div class="stat-value"><?php echo number_format($admin_stats['active_admins']); ?></div>
                <div class="stat-label">Active Admins</div>
            </div>
            
            <div class="stat-card inactive">
                <div class="stat-value"><?php echo number_format($admin_stats['inactive_admins']); ?></div>
                <div class="stat-label">Inactive Admins</div>
            </div>
            
            <div class="stat-card super">
                <div class="stat-value"><?php echo number_format($admin_stats['super_admins']); ?></div>
                <div class="stat-label">Super Admins</div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-card">
            <div class="card-body">
                <form method="GET" action="admins.php">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Search</label>
                            <input type="text" class="form-control rounded-pill" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Name or email...">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Role</label>
                            <select class="form-select rounded-pill" name="role">
                                <option value="">All Roles</option>
                                <option value="super_admin" <?php echo $role_filter === 'super_admin' ? 'selected' : ''; ?>>Super Admin</option>
                                <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Status</label>
                            <select class="form-select rounded-pill" name="status">
                                <option value="">All Status</option>
                                <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary rounded-pill me-2 px-4 w-100">
                                <i class="fas fa-filter me-2"></i>Filter
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Active Filters -->
                <?php if ($search || $role_filter || $status_filter): ?>
                    <div class="mt-3">
                        <small class="text-muted fw-semibold me-2">Active Filters:</small>
                        <?php if ($search): ?>
                            <span class="filter-badge">
                                Search: "<?php echo htmlspecialchars($search); ?>"
                                <a href="admins.php?<?php echo http_build_query(array_merge($_GET, ['search' => ''])); ?>" class="close">&times;</a>
                            </span>
                        <?php endif; ?>
                        <?php if ($role_filter): ?>
                            <span class="filter-badge">
                                Role: <?php echo ucwords(str_replace('_', ' ', $role_filter)); ?>
                                <a href="admins.php?<?php echo http_build_query(array_merge($_GET, ['role' => ''])); ?>" class="close">&times;</a>
                            </span>
                        <?php endif; ?>
                        <?php if ($status_filter): ?>
                            <span class="filter-badge">
                                Status: <?php echo ucfirst($status_filter); ?>
                                <a href="admins.php?<?php echo http_build_query(array_merge($_GET, ['status' => ''])); ?>" class="close">&times;</a>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Admins List -->
        <div class="row">
            <div class="col-12">
                <?php if (empty($admins)): ?>
                    <div class="empty-state">
                        <i class="fas fa-users-cog"></i>
                        <h5 class="text-muted mb-2">No Administrators Found</h5>
                        <p class="text-muted mb-4">No administrators match your current filters.</p>
                        <a href="admins.php" class="btn btn-primary rounded-pill px-4">
                            <i class="fas fa-refresh me-2"></i>Clear Filters
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($admins as $admin): ?>
                        <div class="admin-card">
                            <div class="admin-header">
                                <div class="row align-items-center">
                                    <div class="col-md-4">
                                        <div class="d-flex align-items-center">
                                            <div class="admin-avatar me-3">
                                                <?php echo strtoupper(substr($admin['name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($admin['username']); ?></h6>
                                                <small class="text-muted"><?php echo htmlspecialchars($admin['email']); ?></small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <span class="role-badge">
                                            <i class="fas <?php echo $admin['role'] === 'super_admin' ? 'fa-crown text-warning' : 'fa-user-shield text-primary'; ?>"></i>
                                            <?php echo ucwords(str_replace('_', ' ', $admin['role'])); ?>
                                        </span>
                                    </div>
                                    <div class="col-md-3">
                                        <span class="status-badge bg-<?php echo $admin['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                            <i class="fas fa-circle me-1 small"></i><?php echo ucfirst($admin['status']); ?>
                                        </span>
                                    </div>
                                    <div class="col-md-2 text-end">
                                        <small class="text-muted">Joined: <?php echo date('M j, Y', strtotime($admin['created_at'])); ?></small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="admin-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <i class="fas fa-id-card text-muted"></i>
                                            <span>ID: <?php echo $admin['id']; ?></span>
                                        </div>
                                        <div class="info-item">
                                            <i class="fas fa-calendar text-muted"></i>
                                            <span>Last Login: <?php echo $admin['last_login'] ? date('M j, Y g:i A', strtotime($admin['last_login'])) : 'Never'; ?></span>
                                        </div>
                                        <div class="info-item">
                                            <i class="fas fa-clock text-muted"></i>
                                            <span>Last Updated: <?php echo $admin['updated_at'] ? date('M j, Y g:i A', strtotime($admin['updated_at'])) : 'Never'; ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <i class="fas fa-shield-alt text-muted"></i>
                                            <span>
                                                Permissions: 
                                                <span class="fw-semibold">
                                                    <?php echo $admin['role'] === 'super_admin' ? 'Full System Access' : 'Limited Access'; ?>
                                                </span>
                                            </span>
                                        </div>
                                        <div class="info-item">
                                            <i class="fas fa-database text-muted"></i>
                                            <span>Account Created: <?php echo date('M j, Y', strtotime($admin['created_at'])); ?></span>
                                        </div>
                                        
                                        <div class="action-buttons mt-3">
                                            <button type="button" class="btn btn-outline-primary btn-sm" 
                                                    onclick="editAdmin(<?php echo $admin['id']; ?>, '<?php echo htmlspecialchars($admin['username']); ?>', '<?php echo htmlspecialchars($admin['email']); ?>', '<?php echo $admin['role']; ?>', '<?php echo $admin['status']; ?>')">
                                                <i class="fas fa-edit me-1"></i>Edit
                                            </button>
                                            
                                            <?php if ($admin['id'] != $_SESSION['admin_id']): ?>
                                                <button type="button" class="btn btn-outline-<?php echo $admin['status'] === 'active' ? 'warning' : 'success'; ?> btn-sm" 
                                                        onclick="toggleStatus(<?php echo $admin['id']; ?>, '<?php echo $admin['status']; ?>')">
                                                    <i class="fas fa-power-off me-1"></i><?php echo $admin['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>
                                                </button>
                                                
                                                <button type="button" class="btn btn-outline-danger btn-sm" 
                                                        onclick="confirmDelete(<?php echo $admin['id']; ?>, '<?php echo htmlspecialchars($admin['username']); ?>')">
                                                    <i class="fas fa-trash me-1"></i>Delete
                                                </button>
                                            <?php else: ?>
                                                <span class="badge bg-info">Current User</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav aria-label="Admins pagination">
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

<!-- Add/Edit Admin Modal -->
<div class="modal fade" id="adminModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="admins.php">
                <input type="hidden" name="action" value="save_admin">
                <input type="hidden" name="admin_id" id="admin_id" value="0">
                
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalTitle">Add New Administrator</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                
                <div class="modal-body">
                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="fas fa-user"></i>Basic Information
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Full Name *</label>
                                <input type="text" class="form-control" name="name" id="name" required 
                                       placeholder="Enter full name">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Email Address *</label>
                                <input type="email" class="form-control" name="email" id="email" required 
                                       placeholder="Enter email address">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="fas fa-shield-alt"></i>Role & Permissions
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Role *</label>
                                <select class="form-select" name="role" id="role" required>
                                    <option value="admin">Admin</option>
                                    <option value="super_admin">Super Admin</option>
                                </select>
                                <small class="form-text text-muted">
                                    Super Admins have full system access including user management.
                                </small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Status *</label>
                                <select class="form-select" name="status" id="status" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="fas fa-lock"></i>Security
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" id="passwordLabel">Password *</label>
                                <input type="password" class="form-control" name="password" id="password" 
                                       placeholder="Enter password">
                                <small class="form-text text-muted" id="passwordHelp">
                                    Minimum 8 characters with letters and numbers.
                                </small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Confirm Password *</label>
                                <input type="password" class="form-control" name="confirm_password" id="confirm_password" 
                                       placeholder="Confirm password">
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill">Save Administrator</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editAdmin(id, name, email, role, status) {
    document.getElementById('admin_id').value = id;
    document.getElementById('name').value = name;
    document.getElementById('email').value = email;
    document.getElementById('role').value = role;
    document.getElementById('status').value = status;
    document.getElementById('modalTitle').textContent = 'Edit Administrator';
    document.getElementById('passwordLabel').innerHTML = 'Password <small class="text-muted">(Leave blank to keep current)</small>';
    document.getElementById('passwordHelp').textContent = 'Leave blank to keep current password';
    document.getElementById('password').required = false;
    document.getElementById('confirm_password').required = false;
    
    const modal = new bootstrap.Modal(document.getElementById('adminModal'));
    modal.show();
}

function toggleStatus(adminId, currentStatus) {
    const action = currentStatus === 'active' ? 'deactivate' : 'activate';
    if (confirm(`Are you sure you want to ${action} this administrator?`)) {
        window.location.href = `admins.php?action=toggle_status&id=${adminId}`;
    }
}

function confirmDelete(adminId, adminName) {
    if (confirm(`Are you sure you want to delete administrator "${adminName}"? This action cannot be undone and will permanently remove their access.`)) {
        window.location.href = `admins.php?action=delete&id=${adminId}`;
    }
}

// Reset modal when closed
document.getElementById('adminModal').addEventListener('hidden.bs.modal', function () {
    document.getElementById('admin_id').value = '0';
    document.getElementById('name').value = '';
    document.getElementById('email').value = '';
    document.getElementById('role').value = 'admin';
    document.getElementById('status').value = 'active';
    document.getElementById('password').value = '';
    document.getElementById('confirm_password').value = '';
    document.getElementById('modalTitle').textContent = 'Add New Administrator';
    document.getElementById('passwordLabel').innerHTML = 'Password *';
    document.getElementById('passwordHelp').textContent = 'Minimum 8 characters with letters and numbers.';
    document.getElementById('password').required = true;
    document.getElementById('confirm_password').required = true;
});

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
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_bus'])) {
        // Add new bus
        $bus_number = trim($_POST['plate_number']);
        $bus_type = trim($_POST['bus_type']);
        $total_seats = (int)$_POST['capacity'];
        $amenities = trim($_POST['facilities']);
        
        // Validation
        if (empty($bus_number) || empty($bus_type) || empty($total_seats) || $total_seats <= 0) {
            $_SESSION['error_message'] = "Please fill all required fields correctly.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO buses (bus_number, bus_type, total_seats, amenities, status) VALUES (?, ?, ?, ?, 'active')");
                $stmt->execute([$bus_number, $bus_type, $total_seats, $amenities]);
                $_SESSION['success_message'] = "Bus added successfully!";
            } catch (PDOException $e) {
                $_SESSION['error_message'] = "Error adding bus: " . $e->getMessage();
            }
        }
    } elseif (isset($_POST['update_bus'])) {
        // Update bus
        $bus_id = (int)$_POST['bus_id'];
        $bus_number = trim($_POST['plate_number']);
        $bus_type = trim($_POST['bus_type']);
        $total_seats = (int)$_POST['capacity'];
        $amenities = trim($_POST['facilities']);
        $status = trim($_POST['status']);
        
        // Validation
        if (empty($bus_number) || empty($bus_type) || empty($total_seats) || $total_seats <= 0) {
            $_SESSION['error_message'] = "Please fill all required fields correctly.";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE buses SET bus_number = ?, bus_type = ?, total_seats = ?, amenities = ?, status = ? WHERE id = ?");
                $stmt->execute([$bus_number, $bus_type, $total_seats, $amenities, $status, $bus_id]);
                $_SESSION['success_message'] = "Bus updated successfully!";
            } catch (PDOException $e) {
                $_SESSION['error_message'] = "Error updating bus: " . $e->getMessage();
            }
        }
    } elseif (isset($_POST['delete_bus'])) {
        // Delete bus
        $bus_id = (int)$_POST['bus_id'];
        
        try {
            // Check if bus has active trips
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM trips WHERE bus_id = ? AND departure_time > NOW()");
            $stmt->execute([$bus_id]);
            $active_trips = $stmt->fetchColumn();
            
            if ($active_trips > 0) {
                $_SESSION['error_message'] = "Cannot delete bus with active trips!";
            } else {
                $stmt = $pdo->prepare("DELETE FROM buses WHERE id = ?");
                $stmt->execute([$bus_id]);
                $_SESSION['success_message'] = "Bus deleted successfully!";
            }
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error deleting bus: " . $e->getMessage();
        }
    }
    
    header('Location: manage_buses.php');
    exit;
}

// Get all buses
try {
    $stmt = $pdo->query("SELECT * FROM buses ORDER BY created_at DESC");
    $buses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get bus statistics
    $stmt = $pdo->query("SELECT COUNT(*) as total_buses FROM buses");
    $totalBuses = $stmt->fetch(PDO::FETCH_ASSOC)['total_buses'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as active_buses FROM buses WHERE status = 'active'");
    $activeBuses = $stmt->fetch(PDO::FETCH_ASSOC)['active_buses'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as maintenance_buses FROM buses WHERE status = 'maintenance'");
    $maintenanceBuses = $stmt->fetch(PDO::FETCH_ASSOC)['maintenance_buses'];
    
    $stmt = $pdo->query("SELECT SUM(total_seats) as total_capacity FROM buses WHERE status = 'active'");
    $totalCapacity = $stmt->fetch(PDO::FETCH_ASSOC)['total_capacity'];
    $totalCapacity = $totalCapacity ?: 0; // Default to 0 if NULL
    
} catch (PDOException $e) {
    error_log("Buses page error: " . $e->getMessage());
    $buses = [];
    $totalBuses = $activeBuses = $maintenanceBuses = $totalCapacity = 0;
}

$page_title = "Manage Buses";
include 'includes/header.php';
?>

<style>
    /* Reuse dashboard styles and add bus-specific styles */
    .bus-card {
        background: white;
        border-radius: 16px;
        border: 1px solid var(--border);
        transition: all 0.3s ease;
        overflow: hidden;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .bus-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    }
    
    .bus-header {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        color: white;
        padding: 1.5rem;
        position: relative;
        overflow: hidden;
    }
    
    .bus-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,0 L100,100 Z" fill="rgba(255,255,255,0.1)"/></svg>');
        background-size: cover;
    }
    
    .bus-plate {
        font-size: 1.5rem;
        font-weight: 800;
        letter-spacing: 1px;
        margin-bottom: 0.5rem;
    }
    
    .bus-type {
        font-size: 0.9rem;
        opacity: 0.9;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .bus-details {
        padding: 1.5rem;
    }
    
    .detail-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid var(--border);
    }
    
    .detail-item:last-child {
        margin-bottom: 0;
        padding-bottom: 0;
        border-bottom: none;
    }
    
    .detail-label {
        color: var(--gray);
        font-weight: 500;
        font-size: 0.875rem;
    }
    
    .detail-value {
        font-weight: 600;
        color: var(--dark);
    }
    
    .capacity-badge {
        background: linear-gradient(135deg, var(--secondary) 0%, #0d8a5f 100%);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 700;
        font-size: 0.875rem;
    }
    
    .status-badge {
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 700;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .status-active { background: rgba(14, 159, 110, 0.1); color: var(--secondary); border: 1px solid rgba(14, 159, 110, 0.3); }
    .status-maintenance { background: rgba(245, 158, 11, 0.1); color: var(--warning); border: 1px solid rgba(245, 158, 11, 0.3); }
    .status-inactive { background: rgba(107, 114, 128, 0.1); color: var(--gray); border: 1px solid rgba(107, 114, 128, 0.3); }
    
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
    }
    
    .action-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    
    .btn-edit { background: rgba(59, 130, 246, 0.1); color: var(--info); border: 1px solid rgba(59, 130, 246, 0.3); }
    .btn-edit:hover { background: var(--info); color: white; }
    
    .btn-delete { background: rgba(220, 38, 38, 0.1); color: var(--danger); border: 1px solid rgba(220, 38, 38, 0.3); }
    .btn-delete:hover { background: var(--danger); color: white; }
    
    .modal-content {
        border-radius: 16px;
        border: none;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    }
    
    .modal-header {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        color: white;
        border-radius: 16px 16px 0 0;
        padding: 1.5rem;
        border-bottom: none;
    }
    
    .modal-body {
        padding: 2rem;
    }
    
    .form-group {
        margin-bottom: 1.5rem;
    }
    
    .form-label {
        font-weight: 600;
        color: var(--dark);
        margin-bottom: 0.5rem;
        display: block;
    }
    
    .form-control {
        border: 2px solid var(--border);
        border-radius: 12px;
        padding: 0.75rem 1rem;
        font-size: 1rem;
        transition: all 0.3s ease;
    }
    
    .form-control:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(26, 86, 219, 0.1);
    }
    
    .empty-state {
        text-align: center;
        padding: 3rem 2rem;
    }
    
    .empty-state-icon {
        font-size: 4rem;
        color: var(--border);
        margin-bottom: 1.5rem;
    }
    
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
        border: 1px solid var(--border);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .stat-value {
        font-size: 2.5rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
        background: linear-gradient(135deg, var(--primary), var(--secondary));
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
</style>

<div class="admin-header">
    <div class="container-fluid">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="fas fa-bus text-white"></i>
                        </div>
                    </div>
                    <div>
                        <h1 class="h3 mb-1 fw-bold text-dark">Bus Fleet Management</h1>
                        <p class="text-muted mb-0">Manage your bus fleet and availability</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 text-end">
                <button class="btn btn-primary px-4 py-2 rounded-pill" data-bs-toggle="modal" data-bs-target="#addBusModal">
                    <i class="fas fa-plus-circle me-2"></i>Add New Bus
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
                    <div class="stat-value"><?php echo $totalBuses; ?></div>
                    <div class="stat-label">Total Buses</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?php echo $activeBuses; ?></div>
                    <div class="stat-label">Active Buses</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?php echo $maintenanceBuses; ?></div>
                    <div class="stat-label">In Maintenance</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?php echo $totalCapacity; ?></div>
                    <div class="stat-label">Total Capacity</div>
                </div>
            </div>
            
            <!-- Buses Grid -->
            <div class="row">
                <?php if (count($buses) > 0): ?>
                    <?php foreach ($buses as $bus): ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="bus-card">
                                <div class="bus-header">
                                    <div class="bus-plate"><?php echo htmlspecialchars($bus['bus_number']); ?></div>
                                    <div class="bus-type"><?php echo htmlspecialchars($bus['bus_type']); ?></div>
                                </div>
                                <div class="bus-details">
                                    <div class="detail-item">
                                        <span class="detail-label">Capacity</span>
                                        <span class="capacity-badge"><?php echo $bus['total_seats']; ?> seats</span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Status</span>
                                        <span class="status-badge status-<?php echo $bus['status']; ?>">
                                            <i class="fas fa-circle me-1 small"></i><?php echo ucfirst($bus['status']); ?>
                                        </span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Facilities</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($bus['amenities'] ?: 'N/A'); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Added On</span>
                                        <span class="detail-value"><?php echo date('M j, Y', strtotime($bus['created_at'])); ?></span>
                                    </div>
                                    
                                    <div class="action-buttons">
                                        <button class="action-btn btn-edit" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editBusModal"
                                                data-bus-id="<?php echo $bus['id']; ?>"
                                                data-bus-number="<?php echo htmlspecialchars($bus['bus_number']); ?>"
                                                data-bus-type="<?php echo htmlspecialchars($bus['bus_type']); ?>"
                                                data-total-seats="<?php echo $bus['total_seats']; ?>"
                                                data-amenities="<?php echo htmlspecialchars($bus['amenities']); ?>"
                                                data-status="<?php echo $bus['status']; ?>">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="action-btn btn-delete" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#deleteBusModal"
                                                data-bus-id="<?php echo $bus['id']; ?>"
                                                data-bus-number="<?php echo htmlspecialchars($bus['bus_number']); ?>">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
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
                                    <i class="fas fa-bus"></i>
                                </div>
                                <h5 class="mb-2">No Buses Found</h5>
                                <p class="text-muted mb-4">Get started by adding your first bus to the fleet.</p>
                                <button class="btn btn-primary px-4 py-2 rounded-pill" data-bs-toggle="modal" data-bs-target="#addBusModal">
                                    <i class="fas fa-plus-circle me-2"></i>Add Your First Bus
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Add Bus Modal -->
<div class="modal fade" id="addBusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-white"><i class="fas fa-plus-circle me-2"></i>Add New Bus</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="plate_number">Bus Number</label>
                                <input type="text" class="form-control" id="plate_number" name="plate_number" required 
                                       placeholder="e.g., BUS001">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="bus_type">Bus Type</label>
                                <select class="form-control" id="bus_type" name="bus_type" required>
                                    <option value="">Select Bus Type</option>
                                    <option value="Standard">Standard</option>
                                    <option value="Executive">Executive</option>
                                    <option value="VIP">VIP</option>
                                    <option value="Luxury">Luxury</option>
                                    <option value="Double Decker">Double Decker</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="capacity">Passenger Capacity</label>
                                <input type="number" class="form-control" id="capacity" name="capacity" required 
                                       min="1" max="100" placeholder="e.g., 45">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="facilities">Facilities</label>
                                <input type="text" class="form-control" id="facilities" name="facilities" 
                                       placeholder="e.g., AC, WiFi, USB Charging">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_bus" class="btn btn-primary rounded-pill px-4">Add Bus</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Bus Modal -->
<div class="modal fade" id="editBusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-white"><i class="fas fa-edit me-2"></i>Edit Bus</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <input type="hidden" id="edit_bus_id" name="bus_id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="edit_plate_number">Bus Number</label>
                                <input type="text" class="form-control" id="edit_plate_number" name="plate_number" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="edit_bus_type">Bus Type</label>
                                <select class="form-control" id="edit_bus_type" name="bus_type" required>
                                    <option value="Standard">Standard</option>
                                    <option value="Executive">Executive</option>
                                    <option value="VIP">VIP</option>
                                    <option value="Luxury">Luxury</option>
                                    <option value="Double Decker">Double Decker</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="edit_capacity">Passenger Capacity</label>
                                <input type="number" class="form-control" id="edit_capacity" name="capacity" required min="1" max="100">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="edit_facilities">Facilities</label>
                                <input type="text" class="form-control" id="edit_facilities" name="facilities">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="edit_status">Status</label>
                                <select class="form-control" id="edit_status" name="status" required>
                                    <option value="active">Active</option>
                                    <option value="maintenance">Maintenance</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_bus" class="btn btn-primary rounded-pill px-4">Update Bus</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Bus Modal -->
<div class="modal fade" id="deleteBusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-white"><i class="fas fa-trash me-2"></i>Delete Bus</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <input type="hidden" id="delete_bus_id" name="bus_id">
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <div class="bg-danger bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-exclamation-triangle fa-2x text-danger"></i>
                        </div>
                        <h5 class="fw-bold">Confirm Deletion</h5>
                        <p class="text-muted">Are you sure you want to delete bus <span id="delete_bus_plate" class="fw-bold text-dark"></span>? This action cannot be undone.</p>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_bus" class="btn btn-danger rounded-pill px-4">Delete Bus</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Edit bus modal handler
    const editBusModal = document.getElementById('editBusModal');
    if (editBusModal) {
        editBusModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const busId = button.getAttribute('data-bus-id');
            const busNumber = button.getAttribute('data-bus-number');
            const busType = button.getAttribute('data-bus-type');
            const totalSeats = button.getAttribute('data-total-seats');
            const amenities = button.getAttribute('data-amenities');
            const status = button.getAttribute('data-status');
            
            document.getElementById('edit_bus_id').value = busId;
            document.getElementById('edit_plate_number').value = busNumber;
            document.getElementById('edit_bus_type').value = busType;
            document.getElementById('edit_capacity').value = totalSeats;
            document.getElementById('edit_facilities').value = amenities;
            document.getElementById('edit_status').value = status;
        });
    }
    
    // Delete bus modal handler
    const deleteBusModal = document.getElementById('deleteBusModal');
    if (deleteBusModal) {
        deleteBusModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const busId = button.getAttribute('data-bus-id');
            const busNumber = button.getAttribute('data-bus-number');
            
            document.getElementById('delete_bus_id').value = busId;
            document.getElementById('delete_bus_plate').textContent = busNumber;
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
    // Create notification element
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
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.parentNode.removeChild(notification);
        }
    }, 5000);
}
</script>

<?php include 'includes/footer.php'; ?>
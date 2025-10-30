<?php
$pageTitle = 'Admin Dashboard';
require_once '../includes/header.php';
requireAdmin();

// Get statistics
$stats = [];

// Total users
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'client'");
$stmt->execute();
$stats['users'] = $stmt->fetchColumn();

// Total services
$stmt = $pdo->prepare("SELECT COUNT(*) FROM services WHERE status = 'active'");
$stmt->execute();
$stats['services'] = $stmt->fetchColumn();

// Total appointments
$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments");
$stmt->execute();
$stats['appointments'] = $stmt->fetchColumn();

// Pending appointments
$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE status = 'pending'");
$stmt->execute();
$stats['pending'] = $stmt->fetchColumn();

// This month's revenue
$stmt = $pdo->prepare("SELECT SUM(total_amount) FROM appointments WHERE status IN ('confirmed', 'completed') AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())");
$stmt->execute();
$stats['revenue'] = $stmt->fetchColumn() ?? 0;

// Recent appointments
$stmt = $pdo->prepare("
    SELECT a.*, s.name as service_name, u.full_name as client_name 
    FROM appointments a 
    JOIN services s ON a.service_id = s.id 
    JOIN users u ON a.user_id = u.id 
    ORDER BY a.created_at DESC 
    LIMIT 10
");
$stmt->execute();
$recentAppointments = $stmt->fetchAll();

// Upcoming appointments (next 7 days)
$stmt = $pdo->prepare("
    SELECT a.*, s.name as service_name, u.full_name as client_name 
    FROM appointments a 
    JOIN services s ON a.service_id = s.id 
    JOIN users u ON a.user_id = u.id 
    WHERE a.appointment_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    AND a.status IN ('pending', 'confirmed')
    ORDER BY a.appointment_date, a.appointment_time
");
$stmt->execute();
$upcomingAppointments = $stmt->fetchAll();
?>

<div class="container-fluid my-4">
    <div class="row">
        <div class="col-12">
            <h2 class="mb-4"><i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard</h2>
            
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4 class="card-title"><?php echo $stats['users']; ?></h4>
                                    <p class="card-text">Total Clients</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-users fa-2x"></i>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <a href="users.php" class="text-white text-decoration-none">
                                <small>View All <i class="fas fa-arrow-right"></i></small>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4 class="card-title"><?php echo $stats['services']; ?></h4>
                                    <p class="card-text">Active Services</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-spa fa-2x"></i>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <a href="services.php" class="text-white text-decoration-none">
                                <small>Manage <i class="fas fa-arrow-right"></i></small>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4 class="card-title"><?php echo $stats['appointments']; ?></h4>
                                    <p class="card-text">Total Appointments</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-calendar-alt fa-2x"></i>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <a href="appointments.php" class="text-white text-decoration-none">
                                <small>View All <i class="fas fa-arrow-right"></i></small>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4 class="card-title"><?php echo $stats['pending']; ?></h4>
                                    <p class="card-text">Pending Approval</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-clock fa-2x"></i>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <a href="appointments.php?status=pending" class="text-white text-decoration-none">
                                <small>Review <i class="fas fa-arrow-right"></i></small>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Revenue Card -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card border-success">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>This Month's Revenue</h5>
                        </div>
                        <div class="card-body text-center">
                            <h2 class="text-success"><?php echo formatCurrency($stats['revenue']); ?></h2>
                            <p class="text-muted">From confirmed and completed appointments</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-cogs me-2"></i>Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="services.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Add New Service
                                </a>
                                <a href="appointments.php?status=pending" class="btn btn-warning">
                                    <i class="fas fa-clock me-2"></i>Review Pending Appointments
                                </a>
                                <a href="settings.php" class="btn btn-secondary">
                                    <i class="fas fa-cog me-2"></i>Salon Settings
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tables -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-calendar-check me-2"></i>Upcoming Appointments</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($upcomingAppointments)): ?>
                                <p class="text-muted text-center">No upcoming appointments in the next 7 days.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Client</th>
                                                <th>Service</th>
                                                <th>Date</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach (array_slice($upcomingAppointments, 0, 5) as $appointment): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($appointment['client_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($appointment['service_name']); ?></td>
                                                    <td>
                                                        <small>
                                                            <?php echo date('M j', strtotime($appointment['appointment_date'])); ?><br>
                                                            <?php echo formatTime($appointment['appointment_time']); ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <span class="appointment-status status-<?php echo $appointment['status']; ?>">
                                                            <?php echo ucfirst($appointment['status']); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="text-center">
                                    <a href="appointments.php" class="btn btn-sm btn-outline-primary">View All</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Recent Activity</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recentAppointments)): ?>
                                <p class="text-muted text-center">No recent appointments.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Client</th>
                                                <th>Service</th>
                                                <th>Date</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach (array_slice($recentAppointments, 0, 5) as $appointment): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($appointment['client_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($appointment['service_name']); ?></td>
                                                    <td>
                                                        <small>
                                                            <?php echo formatDate($appointment['appointment_date']); ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <span class="appointment-status status-<?php echo $appointment['status']; ?>">
                                                            <?php echo ucfirst($appointment['status']); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="text-center">
                                    <a href="appointments.php" class="btn btn-sm btn-outline-primary">View All</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
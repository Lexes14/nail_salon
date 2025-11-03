<?php
$pageTitle = 'User Details';
require_once '../includes/header.php';
requireAdmin();

$userId = (int)($_GET['id'] ?? 0);

// Get user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    setFlashMessage('error', 'User not found.');
    header('Location: users.php');
    exit();
}

// Get user's appointments with statistics
$stmt = $pdo->prepare("
    SELECT 
        a.*,
        s.name as service_name,
        s.price
    FROM appointments a
    JOIN services s ON a.service_id = s.id
    WHERE a.user_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT 10
");
$stmt->execute([$userId]);
$appointments = $stmt->fetchAll();

// Get appointment statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_appointments,
        SUM(CASE WHEN a.status = 'pending' THEN 1 ELSE 0 END) as pending_count,
        SUM(CASE WHEN a.status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_count,
        SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) as completed_count,
        SUM(CASE WHEN a.status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_count,
        SUM(CASE WHEN a.status = 'completed' THEN s.price ELSE 0 END) as total_revenue
    FROM appointments a
    JOIN services s ON a.service_id = s.id
    WHERE a.user_id = ?
");
$stmt->execute([$userId]);
$stats = $stmt->fetch();

// Status colors
$statusColors = [
    'pending' => 'warning',
    'confirmed' => 'info',
    'completed' => 'success',
    'cancelled' => 'danger'
];
?>

<div class="container-fluid my-4">
    <div class="row">
        <div class="col-12">
            <!-- Back Button -->
            <div class="mb-3">
                <a href="users.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Users
                </a>
            </div>

            <!-- User Information Card -->
            <div class="card shadow mb-4">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">
                            <i class="fas fa-user-circle me-2"></i>User Details
                        </h4>
                        <span class="badge bg-light text-dark fs-6">
                            <i class="fas fa-shield-alt me-1"></i><?php echo ucfirst($user['role']); ?>
                        </span>
                    </div>
                </div>
                
                <div class="card-body">
                    <div class="row">
                        <!-- Personal Information -->
                        <div class="col-md-6 mb-4">
                            <h5 class="border-bottom pb-2 mb-3">
                                <i class="fas fa-id-card me-2 text-primary"></i>Personal Information
                            </h5>
                            <div class="mb-3">
                                <strong>Full Name:</strong><br>
                                <span class="fs-5"><?php echo htmlspecialchars($user['full_name']); ?></span>
                            </div>
                            <div class="mb-3">
                                <strong>Username:</strong><br>
                                <span class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></span>
                            </div>
                            <div class="mb-3">
                                <strong>User ID:</strong><br>
                                <span class="text-muted">#<?php echo $user['id']; ?></span>
                            </div>
                        </div>

                        <!-- Contact Information -->
                        <div class="col-md-6 mb-4">
                            <h5 class="border-bottom pb-2 mb-3">
                                <i class="fas fa-address-book me-2 text-primary"></i>Contact Information
                            </h5>
                            <div class="mb-3">
                                <strong>Email:</strong><br>
                                <a href="mailto:<?php echo htmlspecialchars($user['email']); ?>">
                                    <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($user['email']); ?>
                                </a>
                            </div>
                            <div class="mb-3">
                                <strong>Phone:</strong><br>
                                <?php if (!empty($user['phone'])): ?>
                                    <a href="tel:<?php echo htmlspecialchars($user['phone']); ?>">
                                        <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($user['phone']); ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">Not provided</span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($user['address'])): ?>
                            <div class="mb-3">
                                <strong>Address:</strong><br>
                                <span><?php echo nl2br(htmlspecialchars($user['address'])); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Account Information -->
                    <div class="row">
                        <div class="col-12 mb-3">
                            <h5 class="border-bottom pb-2 mb-3">
                                <i class="fas fa-info-circle me-2 text-primary"></i>Account Information
                            </h5>
                        </div>
                        <div class="col-md-4 mb-3">
                            <strong>Account Created:</strong><br>
                            <span><?php echo date('F d, Y', strtotime($user['created_at'])); ?></span><br>
                            <small class="text-muted"><?php echo date('g:i A', strtotime($user['created_at'])); ?></small>
                        </div>
                        <div class="col-md-4 mb-3">
                            <strong>Last Updated:</strong><br>
                            <?php if (!empty($user['updated_at'])): ?>
                                <span><?php echo date('F d, Y', strtotime($user['updated_at'])); ?></span><br>
                                <small class="text-muted"><?php echo date('g:i A', strtotime($user['updated_at'])); ?></small>
                            <?php else: ?>
                                <span class="text-muted">Never</span>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-4 mb-3">
                            <strong>Account Status:</strong><br>
                            <span class="badge bg-success">Active</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Total Appointments</h6>
                                    <h2 class="mb-0"><?php echo $stats['total_appointments']; ?></h2>
                                </div>
                                <i class="fas fa-calendar-check fa-3x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Completed</h6>
                                    <h2 class="mb-0"><?php echo $stats['completed_count']; ?></h2>
                                </div>
                                <i class="fas fa-check-circle fa-3x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Pending</h6>
                                    <h2 class="mb-0"><?php echo $stats['pending_count']; ?></h2>
                                </div>
                                <i class="fas fa-clock fa-3x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Total Revenue</h6>
                                    <h2 class="mb-0"><?php echo formatCurrency($stats['total_revenue']); ?></h2>
                                </div>
                                <i class="fas fa-dollar-sign fa-3x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Appointments -->
            <div class="card shadow">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-history me-2"></i>Recent Appointments (Last 10)
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($appointments)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                            <h5>No Appointments Yet</h5>
                            <p class="text-muted">This user hasn't made any appointments.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Service</th>
                                        <th>Date & Time</th>
                                        <th>Status</th>
                                        <th>Price</th>
                                        <th>Booked On</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($appointments as $appointment): ?>
                                        <tr>
                                            <td>#<?php echo $appointment['id']; ?></td>
                                            <td><?php echo htmlspecialchars($appointment['service_name']); ?></td>
                                            <td>
                                                <i class="fas fa-calendar me-1"></i><?php echo formatDate($appointment['appointment_date']); ?><br>
                                                <small class="text-muted">
                                                    <i class="fas fa-clock me-1"></i><?php echo formatTime($appointment['appointment_time']); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $statusColors[$appointment['status']]; ?>">
                                                    <?php echo ucfirst($appointment['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo formatCurrency($appointment['price']); ?></td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo date('M d, Y', strtotime($appointment['created_at'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <a href="appointment_details.php?id=<?php echo $appointment['id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary"
                                                   title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($stats['total_appointments'] > 10): ?>
                            <div class="text-center mt-3">
                                <a href="appointments.php?user_id=<?php echo $userId; ?>" class="btn btn-outline-primary">
                                    <i class="fas fa-list me-2"></i>View All Appointments (<?php echo $stats['total_appointments']; ?>)
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
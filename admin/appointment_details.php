<?php
$pageTitle = 'Appointment Details';
require_once '../includes/header.php';
requireLogin();

$appointmentId = (int)($_GET['id'] ?? 0);

// Get appointment details
// Admins can view all appointments, regular users can only view their own
if ($_SESSION['role'] === 'admin') {
    $stmt = $pdo->prepare("
        SELECT a.*, 
               s.name as service_name, 
               s.description as service_description,
               s.duration,
               s.price
        FROM appointments a 
        JOIN services s ON a.service_id = s.id 
        WHERE a.id = ?
    ");
    $stmt->execute([$appointmentId]);
} else {
    $stmt = $pdo->prepare("
        SELECT a.*, 
               s.name as service_name, 
               s.description as service_description,
               s.duration,
               s.price
        FROM appointments a 
        JOIN services s ON a.service_id = s.id 
        WHERE a.id = ? AND a.user_id = ?
    ");
    $stmt->execute([$appointmentId, $_SESSION['user_id']]);
}

$appointment = $stmt->fetch();

if (!$appointment) {
    setFlashMessage('error', 'Appointment not found.');
    header('Location: index.php');
    exit();
}

// Get user info separately
$stmt = $pdo->prepare("SELECT full_name, email, phone FROM users WHERE id = ?");
$stmt->execute([$appointment['user_id']]);
$clientInfo = $stmt->fetch();

// Determine status badge color
$statusColors = [
    'pending' => 'warning',
    'confirmed' => 'info',
    'completed' => 'success',
    'cancelled' => 'danger'
];
$statusColor = $statusColors[$appointment['status']] ?? 'secondary';

// Check if can reschedule or cancel (24 hours before appointment)
$appointmentDateTime = strtotime($appointment['appointment_date'] . ' ' . $appointment['appointment_time']);
$now = time();
$hoursUntilAppointment = ($appointmentDateTime - $now) / 3600;

$canReschedule = $appointment['status'] == 'pending' && $hoursUntilAppointment >= 24;
$canCancel = in_array($appointment['status'], ['pending', 'confirmed']) && $hoursUntilAppointment >= 24;
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <!-- Back Button -->
            <div class="mb-3">
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Appointments
                </a>
            </div>

            <!-- Appointment Details Card -->
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">
                            <i class="fas fa-calendar-check me-2"></i>Appointment Details
                        </h4>
                        <span class="badge bg-<?php echo $statusColor; ?> fs-6">
                            <?php echo ucfirst($appointment['status']); ?>
                        </span>
                    </div>
                </div>
                
                <div class="card-body">
                    <!-- Service Information -->
                    <div class="mb-4">
                        <h5 class="border-bottom pb-2 mb-3">
                            <i class="fas fa-concierge-bell me-2 text-primary"></i>Service Information
                        </h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <strong>Service:</strong><br>
                                <span class="fs-5"><?php echo htmlspecialchars($appointment['service_name']); ?></span>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Price:</strong><br>
                                <span class="fs-5 text-success"><?php echo formatCurrency($appointment['price']); ?></span>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Duration:</strong><br>
                                <span><?php echo $appointment['duration']; ?> minutes</span>
                            </div>
                            <?php if ($appointment['service_description']): ?>
                            <div class="col-12">
                                <strong>Description:</strong><br>
                                <p class="text-muted mb-0"><?php echo nl2br(htmlspecialchars($appointment['service_description'])); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Appointment Schedule -->
                    <div class="mb-4">
                        <h5 class="border-bottom pb-2 mb-3">
                            <i class="fas fa-clock me-2 text-primary"></i>Schedule
                        </h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <strong>Date:</strong><br>
                                <span class="fs-5">
                                    <i class="fas fa-calendar me-2"></i>
                                    <?php echo formatDate($appointment['appointment_date']); ?>
                                </span>
                                <br>
                                <small class="text-muted">
                                    <?php echo date('l', strtotime($appointment['appointment_date'])); ?>
                                </small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Time:</strong><br>
                                <span class="fs-5">
                                    <i class="fas fa-clock me-2"></i>
                                    <?php echo formatTime($appointment['appointment_time']); ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Client Information -->
                    <div class="mb-4">
                        <h5 class="border-bottom pb-2 mb-3">
                            <i class="fas fa-user me-2 text-primary"></i>Client Information
                        </h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <strong>Name:</strong><br>
                                <?php echo htmlspecialchars($clientInfo['full_name']); ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Email:</strong><br>
                                <?php echo htmlspecialchars($clientInfo['email']); ?>
                            </div>
                            <?php if ($clientInfo['phone']): ?>
                            <div class="col-md-6 mb-3">
                                <strong>Phone:</strong><br>
                                <?php echo htmlspecialchars($clientInfo['phone']); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Additional Notes -->
                    <?php if ($appointment['notes']): ?>
                    <div class="mb-4">
                        <h5 class="border-bottom pb-2 mb-3">
                            <i class="fas fa-sticky-note me-2 text-primary"></i>Notes
                        </h5>
                        <div class="alert alert-info">
                            <?php echo nl2br(htmlspecialchars($appointment['notes'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Cancellation Reason -->
                    <?php if ($appointment['status'] == 'cancelled' && $appointment['cancellation_reason']): ?>
                    <div class="mb-4">
                        <h5 class="border-bottom pb-2 mb-3">
                            <i class="fas fa-ban me-2 text-danger"></i>Cancellation Reason
                        </h5>
                        <div class="alert alert-danger">
                            <?php echo nl2br(htmlspecialchars($appointment['cancellation_reason'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Timestamps -->
                    <div class="mb-3">
                        <h5 class="border-bottom pb-2 mb-3">
                            <i class="fas fa-info-circle me-2 text-primary"></i>Record Information
                        </h5>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <small class="text-muted">
                                    <strong>Booked on:</strong><br>
                                    <?php echo date('M d, Y \a\t g:i A', strtotime($appointment['created_at'])); ?>
                                </small>
                            </div>
                            <?php if ($appointment['updated_at']): ?>
                            <div class="col-md-6 mb-2">
                                <small class="text-muted">
                                    <strong>Last updated:</strong><br>
                                    <?php echo date('M d, Y \a\t g:i A', strtotime($appointment['updated_at'])); ?>
                                </small>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex gap-2 flex-wrap justify-content-end mt-4">
                        <?php if ($canReschedule): ?>
                        <a href="reschedule.php?id=<?php echo $appointment['id']; ?>" 
                           class="btn btn-warning">
                            <i class="fas fa-calendar-alt me-2"></i>Reschedule
                        </a>
                        <?php endif; ?>

                        <?php if ($canCancel): ?>
                        <a href="cancel.php?id=<?php echo $appointment['id']; ?>" 
                           class="btn btn-danger"
                           onclick="return confirm('Are you sure you want to cancel this appointment?')">
                            <i class="fas fa-times-circle me-2"></i>Cancel Appointment
                        </a>
                        <?php endif; ?>

                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
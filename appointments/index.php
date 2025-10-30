<?php
$pageTitle = 'My Appointments';
require_once '../includes/header.php';
requireLogin();

// Get user's appointments
$stmt = $pdo->prepare("
    SELECT a.*, s.name as service_name, s.duration, s.price 
    FROM appointments a 
    JOIN services s ON a.service_id = s.id 
    WHERE a.user_id = ? 
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$stmt->execute([$_SESSION['user_id']]);
$appointments = $stmt->fetchAll();
?>

<div class="container my-5">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-calendar-alt me-2"></i>My Appointments</h2>
                <a href="book.php" class="btn btn-primary">
                    <i class="fas fa-calendar-plus me-2"></i>Book New Appointment
                </a>
            </div>
            
            <?php if (empty($appointments)): ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                        <h4>No appointments found</h4>
                        <p class="text-muted">You haven't booked any appointments yet.</p>
                        <a href="book.php" class="btn btn-primary">
                            <i class="fas fa-calendar-plus me-2"></i>Book Your First Appointment
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($appointments as $appointment): ?>
                        <div class="col-lg-6 mb-4">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <span><strong><?php echo htmlspecialchars($appointment['service_name']); ?></strong></span>
                                    <span class="appointment-status status-<?php echo $appointment['status']; ?>">
                                        <?php echo ucfirst($appointment['status']); ?>
                                    </span>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-6">
                                            <small class="text-muted">Date:</small><br>
                                            <strong><?php echo formatDate($appointment['appointment_date']); ?></strong>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted">Time:</small><br>
                                            <strong><?php echo formatTime($appointment['appointment_time']); ?></strong>
                                        </div>
                                    </div>
                                    
                                    <hr>
                                    
                                    <div class="row">
                                        <div class="col-6">
                                            <small class="text-muted">Duration:</small><br>
                                            <span><?php echo $appointment['duration']; ?> minutes</span>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted">Amount:</small><br>
                                            <strong><?php echo formatCurrency($appointment['total_amount']); ?></strong>
                                        </div>
                                    </div>
                                    
                                    <?php if ($appointment['payment_screenshot']): ?>
                                        <hr>
                                        <div class="mb-2">
                                            <small class="text-muted">Payment Proof:</small><br>
                                            <img src="../uploads/payments/<?php echo $appointment['payment_screenshot']; ?>" 
                                                 class="img-thumbnail" style="max-width: 100px; cursor: pointer;" 
                                                 onclick="showImageModal(this.src)" alt="Payment Screenshot">
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($appointment['notes']): ?>
                                        <hr>
                                        <div>
                                            <small class="text-muted">Notes:</small><br>
                                            <span><?php echo nl2br(htmlspecialchars($appointment['notes'])); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <hr>
                                    
                                    <div class="text-center">
                                        <?php if ($appointment['status'] === 'pending' && canReschedule($appointment['appointment_date'], $appointment['appointment_time'])): ?>
                                            <a href="reschedule.php?id=<?php echo $appointment['id']; ?>" 
                                               class="btn btn-warning btn-sm me-2">
                                                <i class="fas fa-calendar-alt me-1"></i>Reschedule
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if (in_array($appointment['status'], ['pending', 'confirmed'])): ?>
                                            <a href="cancel.php?id=<?php echo $appointment['id']; ?>" 
                                               class="btn btn-danger btn-sm"
                                               onclick="return confirm('Are you sure you want to cancel this appointment?')">
                                                <i class="fas fa-times me-1"></i>Cancel
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="card-footer text-muted text-center">
                                    <small>Booked on <?php echo formatDate($appointment['created_at']); ?></small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Image Modal -->
<div class="modal fade" id="imageModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Payment Screenshot</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <img id="modalImage" src="" class="img-fluid" alt="Payment Screenshot">
            </div>
        </div>
    </div>
</div>

<script>
function showImageModal(src) {
    document.getElementById('modalImage').src = src;
    new bootstrap.Modal(document.getElementById('imageModal')).show();
}
</script>

<?php require_once '../includes/footer.php'; ?>
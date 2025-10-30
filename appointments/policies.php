<?php
$pageTitle = 'Shop Policies';
require_once '../includes/header.php';
requireLogin();

// Check if booking details exist in session
if (!isset($_SESSION['booking'])) {
    header('Location: book.php');
    exit();
}

$booking = $_SESSION['booking'];
$policies = getSetting($pdo, 'shop_policies');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['agree'])) {
        // User agreed, redirect to payment
        header('Location: payment.php');
        exit();
    } else {
        // User declined, clear booking and redirect to home
        unset($_SESSION['booking']);
        setFlashMessage('info', 'Booking cancelled. You must agree to our policies to proceed with the appointment.');
        header('Location: ../index.php');
        exit();
    }
}
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header text-center">
                    <h3><i class="fas fa-file-contract me-2"></i>Shop Policies & Terms</h3>
                    <div class="progress mt-3" style="height: 5px;">
                        <div class="progress-bar" role="progressbar" style="width: 66%"></div>
                    </div>
                    <small class="text-muted">Step 2 of 3: Review Policies</small>
                </div>
                <div class="card-body">
                    <!-- Booking Summary -->
                    <div class="card bg-light mb-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-calendar-check me-2"></i>Your Appointment Details</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <strong>Service:</strong><br>
                                    <?php echo htmlspecialchars($booking['service_name']); ?>
                                </div>
                                <div class="col-md-3">
                                    <strong>Date:</strong><br>
                                    <?php echo formatDate($booking['appointment_date']); ?>
                                </div>
                                <div class="col-md-3">
                                    <strong>Time:</strong><br>
                                    <?php echo formatTime($booking['appointment_time']); ?>
                                </div>
                                <div class="col-md-3">
                                    <strong>Price:</strong><br>
                                    <span class="h5 text-primary"><?php echo formatCurrency($booking['service_price']); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Policies Content -->
                    <div class="border rounded p-4 mb-4" style="max-height: 400px; overflow-y: auto; background-color: #fafafa;">
                        <?php if ($policies): ?>
                            <?php echo nl2br(htmlspecialchars($policies)); ?>
                        <?php else: ?>
                            <h5>SALON POLICIES AND TERMS OF SERVICE</h5>
                            
                            <h6>1. APPOINTMENT BOOKING</h6>
                            <ul>
                                <li>All appointments must be booked online through our system</li>
                                <li>A 50% downpayment is required to confirm your booking</li>
                                <li>Appointments can be rescheduled up to 24 hours before the scheduled time</li>
                            </ul>
                            
                            <h6>2. PAYMENT TERMS</h6>
                            <ul>
                                <li>Downpayment must be made via GCash</li>
                                <li>Upload proof of payment immediately after booking</li>
                                <li>Remaining balance to be paid at the salon</li>
                                <li>No refunds for completed services</li>
                            </ul>
                            
                            <h6>3. CANCELLATION POLICY</h6>
                            <ul>
                                <li>Free cancellation up to 24 hours before appointment</li>
                                <li>Late cancellations or no-shows will forfeit the downpayment</li>
                                <li>Emergency cancellations will be handled case by case</li>
                            </ul>
                            
                            <h6>4. HEALTH AND SAFETY</h6>
                            <ul>
                                <li>Please inform us of any allergies or medical conditions</li>
                                <li>We maintain high hygiene standards and sanitize all equipment</li>
                                <li>If you feel unwell, please reschedule your appointment</li>
                            </ul>
                            
                            <h6>5. SALON RULES</h6>
                            <ul>
                                <li>Please arrive 5 minutes early for your appointment</li>
                                <li>Late arrivals may result in shortened service time</li>
                                <li>Children must be accompanied by adults</li>
                                <li>No outside food or drinks allowed</li>
                            </ul>
                        <?php endif; ?>
                    </div>
                    
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Important:</strong> By proceeding with this booking, you acknowledge that you have read and agree to abide by all the policies and terms stated above.
                    </div>
                    
                    <form method="POST">
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="agreeCheck" required>
                            <label class="form-check-label" for="agreeCheck">
                                <strong>I have read and agree to the shop policies and terms of service</strong>
                            </label>
                        </div>
                        
                        <div class="row">
                            <div class="col-6">
                                <button type="submit" name="decline" class="btn btn-outline-secondary btn-lg w-100">
                                    <i class="fas fa-times me-2"></i>I Decline
                                </button>
                            </div>
                            <div class="col-6">
                                <button type="submit" name="agree" class="btn btn-primary btn-lg w-100" id="agreeBtn" disabled>
                                    <i class="fas fa-check me-2"></i>I Agree - Continue
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('agreeCheck').addEventListener('change', function() {
    document.getElementById('agreeBtn').disabled = !this.checked;
});
</script>

<?php require_once '../includes/footer.php'; ?>
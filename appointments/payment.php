<?php
$pageTitle = 'Payment';
require_once '../includes/header.php';
requireLogin();

// Check if booking details exist in session
if (!isset($_SESSION['booking'])) {
    header('Location: book.php');
    exit();
}

$booking = $_SESSION['booking'];
$gcashNumber = getSetting($pdo, 'gcash_number');
$gcashName = getSetting($pdo, 'gcash_name');
$downpaymentPercentage = (int)(getSetting($pdo, 'downpayment_percentage') ?? 50);
$downpaymentAmount = $booking['service_price'] * ($downpaymentPercentage / 100);
$remainingAmount = $booking['service_price'] - $downpaymentAmount;

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $notes = sanitize($_POST['notes'] ?? '');
    
    // Handle file upload
    if (!isset($_FILES['payment_screenshot']) || $_FILES['payment_screenshot']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Please upload your payment screenshot.';
    } else {
        $uploadDir = '../uploads/payments/';
        $uploadResult = uploadFile($_FILES['payment_screenshot'], $uploadDir, ['jpg', 'jpeg', 'png']);
        
        if (!$uploadResult['success']) {
            $error = $uploadResult['message'];
        } else {
            try {
                $pdo->beginTransaction();
                
                // Create appointment
                $stmt = $pdo->prepare("
                    INSERT INTO appointments (user_id, service_id, appointment_date, appointment_time, 
                                            total_amount, payment_screenshot, notes, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
                ");
                $stmt->execute([
                    $_SESSION['user_id'],
                    $booking['service_id'],
                    $booking['appointment_date'],
                    $booking['appointment_time'],
                    $booking['service_price'],
                    $uploadResult['filename'],
                    $notes
                ]);
                
                $appointmentId = $pdo->lastInsertId();
                
                // Create transaction record
                $stmt = $pdo->prepare("
                    INSERT INTO transactions (appointment_id, amount, payment_screenshot, status) 
                    VALUES (?, ?, ?, 'pending')
                ");
                $stmt->execute([$appointmentId, $downpaymentAmount, $uploadResult['filename']]);
                
                $pdo->commit();
                
                // Clear booking session
                unset($_SESSION['booking']);
                
                setFlashMessage('success', 'Appointment booked successfully! We will verify your payment and confirm your appointment soon.');
                header('Location: index.php');
                exit();
                
            } catch (Exception $e) {
                $pdo->rollBack();
                
                // Clean up uploaded file
                if (file_exists($uploadDir . $uploadResult['filename'])) {
                    unlink($uploadDir . $uploadResult['filename']);
                }
                
                $error = 'Failed to create appointment. Please try again.';
            }
        }
    }
}
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header text-center">
                    <h3><i class="fas fa-credit-card me-2"></i>Payment & Confirmation</h3>
                    <div class="progress mt-3" style="height: 5px;">
                        <div class="progress-bar" role="progressbar" style="width: 100%"></div>
                    </div>
                    <small class="text-muted">Step 3 of 3: Complete Payment</small>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <!-- Booking Summary -->
                    <div class="card bg-light mb-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-calendar-check me-2"></i>Appointment Summary</h5>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>Service:</strong> <?php echo htmlspecialchars($booking['service_name']); ?><br>
                                    <strong>Date:</strong> <?php echo formatDate($booking['appointment_date']); ?><br>
                                    <strong>Time:</strong> <?php echo formatTime($booking['appointment_time']); ?>
                                </div>
                                <div class="col-md-6">
                                    <strong>Total Amount:</strong> <?php echo formatCurrency($booking['service_price']); ?><br>
                                    <strong>Downpayment (<?php echo $downpaymentPercentage; ?>%):</strong> 
                                    <span class="text-primary h6"><?php echo formatCurrency($downpaymentAmount); ?></span><br>
                                    <strong>Balance (pay at salon):</strong> <?php echo formatCurrency($remainingAmount); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Payment Instructions -->
                    <div class="card border-primary mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-mobile-alt me-2"></i>GCash Payment Instructions</h5>
                        </div>
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h6 class="text-primary">Step 1: Send Payment</h6>
                                    <p class="mb-2">Send <strong><?php echo formatCurrency($downpaymentAmount); ?></strong> to:</p>
                                    <div class="bg-light p-3 rounded mb-3">
                                        <div class="row">
                                            <div class="col-6">
                                                <strong>GCash Number:</strong><br>
                                                <span class="h5 text-primary"><?php echo $gcashNumber; ?></span>
                                            </div>
                                            <div class="col-6">
                                                <strong>Account Name:</strong><br>
                                                <span class="h6"><?php echo htmlspecialchars($gcashName); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <h6 class="text-primary">Step 2: Take Screenshot</h6>
                                    <p>After sending the payment, take a screenshot of the successful transaction and upload it below.</p>
                                </div>
                                <div class="col-md-4 text-center">
                                    <i class="fab fa-google-wallet fa-5x text-primary mb-2"></i>
                                    <p class="text-muted">GCash Payment</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Upload Form -->
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-4">
                            <label for="payment_screenshot" class="form-label">
                                <strong>Upload Payment Screenshot *</strong>
                            </label>
                            <input type="file" class="form-control" id="payment_screenshot" 
                                   name="payment_screenshot" accept="image/*" required>
                            <div class="form-text">
                                Accepted formats: JPG, JPEG, PNG. Maximum file size: 5MB
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="notes" class="form-label">Additional Notes (Optional)</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3" 
                                      placeholder="Any special requests or notes for your appointment..."></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>What happens next?</strong><br>
                            After submitting your payment proof, we will verify your payment within 24 hours and confirm your appointment. 
                            You will be able to view your appointment status in your account.
                        </div>
                        
                        <div class="text-center">
                            <a href="book.php" class="btn btn-outline-secondary btn-lg me-3">
                                <i class="fas fa-arrow-left me-2"></i>Back to Booking
                            </a>
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-check me-2"></i>Submit & Complete Booking
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Preview uploaded image
document.getElementById('payment_screenshot').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            // Remove existing preview
            const existingPreview = document.getElementById('imagePreview');
            if (existingPreview) {
                existingPreview.remove();
            }
            
            // Create new preview
            const preview = document.createElement('div');
            preview.id = 'imagePreview';
            preview.className = 'mt-3 text-center';
            preview.innerHTML = `
                <p class="text-muted">Payment Screenshot Preview:</p>
                <img src="${e.target.result}" class="img-thumbnail" style="max-width: 300px; max-height: 200px;">
            `;
            
            document.getElementById('payment_screenshot').parentNode.appendChild(preview);
        };
        reader.readAsDataURL(file);
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
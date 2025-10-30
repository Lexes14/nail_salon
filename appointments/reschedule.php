<?php
$pageTitle = 'Reschedule Appointment';
require_once '../includes/header.php';
requireLogin();

$appointmentId = (int)($_GET['id'] ?? 0);

// Get appointment details
$stmt = $pdo->prepare("
    SELECT a.*, s.name as service_name, s.duration 
    FROM appointments a 
    JOIN services s ON a.service_id = s.id 
    WHERE a.id = ? AND a.user_id = ? AND a.status = 'pending'
");
$stmt->execute([$appointmentId, $_SESSION['user_id']]);
$appointment = $stmt->fetch();

if (!$appointment) {
    setFlashMessage('error', 'Appointment not found or cannot be rescheduled.');
    header('Location: index.php');
    exit();
}

// Check if rescheduling is allowed
if (!canReschedule($appointment['appointment_date'], $appointment['appointment_time'])) {
    setFlashMessage('error', 'Appointments can only be rescheduled up to 24 hours before the scheduled time.');
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newDate = $_POST['appointment_date'];
    $newTime = $_POST['appointment_time'];
    
    if (empty($newDate) || empty($newTime)) {
        $error = 'Please select both date and time.';
    } elseif (strtotime($newDate) < strtotime(date('Y-m-d'))) {
        $error = 'Appointment date cannot be in the past.';
    } elseif (!isSlotAvailable($pdo, $newDate, $newTime, $appointmentId)) {
        $error = 'Selected time slot is not available.';
    } else {
        $stmt = $pdo->prepare("UPDATE appointments SET appointment_date = ?, appointment_time = ?, updated_at = NOW() WHERE id = ?");
        if ($stmt->execute([$newDate, $newTime, $appointmentId])) {
            setFlashMessage('success', 'Appointment rescheduled successfully!');
            header('Location: index.php');
            exit();
        } else {
            $error = 'Failed to reschedule appointment. Please try again.';
        }
    }
}

// Generate available dates (next 30 days, excluding Sundays)
$availableDates = [];
for ($i = 1; $i <= 30; $i++) {
    $date = date('Y-m-d', strtotime("+$i days"));
    $dayOfWeek = date('N', strtotime($date));
    if ($dayOfWeek != 7) {
        $availableDates[] = $date;
    }
}
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header text-center">
                    <h3><i class="fas fa-calendar-alt me-2"></i>Reschedule Appointment</h3>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <!-- Current Appointment Details -->
                    <div class="card bg-light mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Current Appointment</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <strong>Service:</strong><br>
                                    <?php echo htmlspecialchars($appointment['service_name']); ?>
                                </div>
                                <div class="col-md-4">
                                    <strong>Current Date:</strong><br>
                                    <?php echo formatDate($appointment['appointment_date']); ?>
                                </div>
                                <div class="col-md-4">
                                    <strong>Current Time:</strong><br>
                                    <?php echo formatTime($appointment['appointment_time']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <form method="POST">
                        <h5 class="mb-3">Select New Date & Time</h5>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="appointment_date" class="form-label">New Date *</label>
                                    <select class="form-select" id="appointment_date" name="appointment_date" required onchange="checkAvailability()">
                                        <option value="">Select date...</option>
                                        <?php foreach ($availableDates as $date): ?>
                                            <option value="<?php echo $date; ?>">
                                                <?php echo formatDate($date) . ' (' . date('l', strtotime($date)) . ')'; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="appointment_time" class="form-label">New Time *</label>
                                    <select class="form-select" id="appointment_time" name="appointment_time" required disabled>
                                        <option value="">Select date first...</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Note:</strong> This will change your appointment to the new selected date and time. All other details remain the same.
                        </div>
                        
                        <div class="text-center">
                            <a href="index.php" class="btn btn-outline-secondary btn-lg me-3">
                                <i class="fas fa-arrow-left me-2"></i>Cancel
                            </a>
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-save me-2"></i>Reschedule Appointment
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const timeSlots = <?php echo json_encode(generateTimeSlots()); ?>;
const currentAppointmentId = <?php echo $appointmentId; ?>;

async function checkAvailability() {
    const dateSelect = document.getElementById('appointment_date');
    const timeSelect = document.getElementById('appointment_time');
    
    if (!dateSelect.value) {
        timeSelect.disabled = true;
        timeSelect.innerHTML = '<option value="">Select date first...</option>';
        return;
    }
    
    try {
        const response = await fetch('check_availability.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'date=' + encodeURIComponent(dateSelect.value) + '&exclude_id=' + currentAppointmentId
        });
        
        const data = await response.json();
        
        timeSelect.innerHTML = '<option value="">Select time...</option>';
        
        Object.entries(timeSlots).forEach(([time, display]) => {
            if (data.available_slots.includes(time)) {
                const option = document.createElement('option');
                option.value = time;
                option.textContent = display;
                timeSelect.appendChild(option);
            }
        });
        
        timeSelect.disabled = false;
        
    } catch (error) {
        console.error('Error checking availability:', error);
        timeSelect.innerHTML = '<option value="">Error loading times</option>';
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
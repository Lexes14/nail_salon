<?php
$pageTitle = 'Book Appointment';
require_once '../includes/header.php';
requireLogin();

// Get services
$stmt = $pdo->prepare("SELECT * FROM services WHERE status = 'active' ORDER BY name");
$stmt->execute();
$services = $stmt->fetchAll();

// Get selected service if specified
$selectedServiceId = $_GET['service_id'] ?? null;
$selectedService = null;
if ($selectedServiceId) {
    foreach ($services as $service) {
        if ($service['id'] == $selectedServiceId) {
            $selectedService = $service;
            break;
        }
    }
}

$error = '';
$step = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $serviceId = (int)$_POST['service_id'];
    $appointmentDate = $_POST['appointment_date'];
    $appointmentTime = $_POST['appointment_time'];
    $appointmentTime = date('H:i:s', strtotime($appointmentTime));


    // Validation
    if (empty($serviceId) || empty($appointmentDate) || empty($appointmentTime)) {
        $error = 'Please fill in all required fields.';
    } elseif (strtotime($appointmentDate) < strtotime(date('Y-m-d'))) {
        $error = 'Appointment date cannot be in the past.';
    } elseif (!isSlotAvailable($pdo, $appointmentDate, $appointmentTime)) {
        $error = 'Selected time slot is not available.';
    } else {
        // Get service details
        $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ? AND status = 'active'");
        $stmt->execute([$serviceId]);
        $service = $stmt->fetch();

        if (!$service) {
            $error = 'Invalid service selected.';
        } else {
            // Store booking details in session for next step
            $_SESSION['booking'] = [
                'service_id' => $serviceId,
                'service_name' => $service['name'],
                'service_price' => $service['price'],
                'appointment_date' => $appointmentDate,
                'appointment_time' => $appointmentTime
            ];

            // Redirect to policies page
            header('Location: policies.php');
            exit();
        }
    }
}

// Generate available dates (next 30 days, excluding Sundays)
$availableDates = [];
for ($i = 1; $i <= 30; $i++) {
    $date = date('Y-m-d', strtotime("+$i days"));
    $dayOfWeek = date('N', strtotime($date));
    if ($dayOfWeek != 7) { // Exclude Sundays
        $availableDates[] = $date;
    }
}
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header text-center">
                    <h3><i class="fas fa-calendar-plus me-2"></i>Book Your Appointment</h3>
                    <div class="progress mt-3" style="height: 5px;">
                        <div class="progress-bar" role="progressbar" style="width: 33%"></div>
                    </div>
                    <small class="text-muted">Step 1 of 3: Select Service & Time</small>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <?php if (empty($services)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                            <h4>No Services Available</h4>
                            <p class="text-muted">Please check back later for available services.</p>
                            <a href="../services/index.php" class="btn btn-primary">View Services</a>
                        </div>
                    <?php else: ?>
                        <form method="POST" id="bookingForm">
                            <div class="mb-4">
                                <label for="service_id" class="form-label">Select Service *</label>
                                <select class="form-select" id="service_id" name="service_id" required onchange="updateServiceDetails()">
                                    <option value="">Choose a service...</option>
                                    <?php foreach ($services as $service): ?>
                                        <option value="<?php echo $service['id']; ?>"
                                            data-price="<?php echo $service['price']; ?>"
                                            data-duration="<?php echo $service['duration']; ?>"
                                            <?php echo ($selectedService && $selectedService['id'] == $service['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($service['name']); ?> - <?php echo formatCurrency($service['price']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div id="serviceDetails" class="mb-4" style="<?php echo $selectedService ? '' : 'display: none;'; ?>">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6>Service Details:</h6>
                                        <div class="row">
                                            <div class="col-sm-6">
                                                <strong>Price:</strong> <span id="servicePrice"><?php echo $selectedService ? formatCurrency($selectedService['price']) : ''; ?></span>
                                            </div>
                                            <div class="col-sm-6">
                                                <strong>Duration:</strong> <span id="serviceDuration"><?php echo $selectedService ? $selectedService['duration'] . ' minutes' : ''; ?></span>
                                            </div>
                                        </div>
                                        <?php if ($selectedService && $selectedService['description']): ?>
                                            <p class="mt-2 mb-0"><?php echo htmlspecialchars($selectedService['description']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="appointment_date" class="form-label">Appointment Date *</label>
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
                                        <label for="appointment_time" class="form-label">Appointment Time *</label>
                                        <select class="form-select" id="appointment_time" name="appointment_time" required disabled>
                                            <option value="">Select date first...</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="text-center">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-arrow-right me-2"></i>Continue to Policies
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const services = <?php echo json_encode($services); ?>;
    const timeSlots = <?php echo json_encode(generateTimeSlots()); ?>;

    function updateServiceDetails() {
        const serviceSelect = document.getElementById('service_id');
        const serviceDetails = document.getElementById('serviceDetails');
        const selectedOption = serviceSelect.options[serviceSelect.selectedIndex];

        if (selectedOption.value) {
            const price = selectedOption.dataset.price;
            const duration = selectedOption.dataset.duration;

            document.getElementById('servicePrice').textContent = '₱' + parseFloat(price).toLocaleString('en-US', {
                minimumFractionDigits: 2
            });
            document.getElementById('serviceDuration').textContent = duration + ' minutes';
            serviceDetails.style.display = 'block';
        } else {
            serviceDetails.style.display = 'none';
        }
    }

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
                body: 'date=' + encodeURIComponent(dateSelect.value)
            });

            const data = await response.json();

            timeSelect.innerHTML = '<option value="">Select time...</option>';

            Object.entries(data.available_slots).forEach(([time, label]) => {
                const option = document.createElement('option');
                option.value = time;
                option.textContent = label;
                timeSelect.appendChild(option);
            });


            timeSelect.disabled = false;

        } catch (error) {
            console.error('Error checking availability:', error);
            timeSelect.innerHTML = '<option value="">Error loading times</option>';
        }
    }
</script>

<?php require_once '../includes/footer.php'; ?>
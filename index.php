<?php
$pageTitle = 'Home';
require_once 'includes/header.php';

// Get featured services (limit 6)
$stmt = $pdo->prepare("SELECT * FROM services WHERE status = 'active' ORDER BY created_at DESC LIMIT 6");
$stmt->execute();
$services = $stmt->fetchAll();
?>

<div class="hero-section text-center">
    <div class="container">
        <h1 class="display-4 fw-bold mb-4">Welcome to <?php echo getSetting($pdo, 'salon_name'); ?></h1>
        <p class="lead mb-4">Experience premium nail care services in a relaxing and luxurious environment</p>
        <?php if (!isLoggedIn()): ?>
            <a href="users/register.php" class="btn btn-light btn-lg me-3">
                <i class="fas fa-user-plus me-2"></i>Get Started
            </a>
        <?php endif; ?>
        <a href="services/index.php" class="btn btn-outline-light btn-lg">
            <i class="fas fa-spa me-2"></i>View Services
        </a>
    </div>
</div>

<div class="container my-5">
    <?php if (isLoggedIn()): ?>
        <div class="row mb-5">
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center">
                        <h3 class="card-title">
                            <i class="fas fa-user-circle me-2"></i>Welcome back, <?php echo $_SESSION['full_name']; ?>!
                        </h3>
                        <p class="card-text">Ready to book your next appointment?</p>
                        <a href="appointments/book.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-calendar-plus me-2"></i>Book Appointment
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <h2 class="text-center mb-5">
        <i class="fas fa-star me-2" style="color: var(--primary-color);"></i>Our Services
    </h2>
    
    <div class="row">
        <?php foreach ($services as $service): ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card service-card h-100">
                    <?php if ($service['image']): ?>
                        <img src="uploads/services/<?php echo $service['image']; ?>" 
                             class="card-img-top" style="height: 200px; object-fit: cover;" 
                             alt="<?php echo htmlspecialchars($service['name']); ?>">
                    <?php else: ?>
                        <div class="card-img-top bg-light d-flex align-items-center justify-content-center" 
                             style="height: 200px;">
                            <i class="fas fa-spa fa-3x" style="color: var(--primary-color);"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?php echo htmlspecialchars($service['name']); ?></h5>
                        <p class="card-text flex-grow-1"><?php echo htmlspecialchars($service['description']); ?></p>
                        <div class="mt-auto">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="h5 mb-0" style="color: var(--primary-color);">
                                    <?php echo formatCurrency($service['price']); ?>
                                </span>
                                <span class="text-muted">
                                    <i class="fas fa-clock me-1"></i><?php echo $service['duration']; ?> mins
                                </span>
                            </div>
                            <?php if (isLoggedIn()): ?>
                                <a href="appointments/book.php?service_id=<?php echo $service['id']; ?>" 
                                   class="btn btn-primary btn-sm w-100">
                                    <i class="fas fa-calendar-plus me-1"></i>Book Now
                                </a>
                            <?php else: ?>
                                <a href="users/login.php" class="btn btn-outline-primary btn-sm w-100">
                                    <i class="fas fa-sign-in-alt me-1"></i>Login to Book
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <div class="text-center mt-4">
        <a href="services/index.php" class="btn btn-outline-primary btn-lg">
            <i class="fas fa-th-large me-2"></i>View All Services
        </a>
    </div>
</div>

<div class="container-fluid py-5" style="background: white;">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h3 style="color: var(--primary-color);">Why Choose Us?</h3>
                <ul class="list-unstyled mt-3">
                    <li class="mb-2">
                        <i class="fas fa-check-circle me-2" style="color: var(--primary-color);"></i>
                        Professional and experienced nail technicians
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check-circle me-2" style="color: var(--primary-color);"></i>
                        High-quality products and sterilized equipment
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check-circle me-2" style="color: var(--primary-color);"></i>
                        Relaxing and comfortable environment
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check-circle me-2" style="color: var(--primary-color);"></i>
                        Easy online booking system
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check-circle me-2" style="color: var(--primary-color);"></i>
                        Flexible rescheduling options
                    </li>
                </ul>
            </div>
            <div class="col-md-6 text-center">
                <div class="bg-light p-4 rounded-3">
                    <i class="fas fa-spa fa-5x mb-3" style="color: var(--primary-color);"></i>
                    <h4>Book Your Appointment Today!</h4>
                    <p class="text-muted">Experience the best nail care services</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
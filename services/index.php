<?php
$pageTitle = 'Our Services';
require_once '../includes/header.php';

// Get all active services
$stmt = $pdo->prepare("SELECT * FROM services WHERE status = 'active' ORDER BY name");
$stmt->execute();
$services = $stmt->fetchAll();
?>

<div class="hero-section text-center">
    <div class="container">
        <h1 class="display-5 fw-bold mb-4">Our Premium Services</h1>
        <p class="lead">Discover our wide range of professional nail care services</p>
    </div>
</div>

<div class="container my-5">
    <div class="row">
        <?php if (empty($services)): ?>
            <div class="col-12">
                <div class="text-center py-5">
                    <i class="fas fa-spa fa-4x text-muted mb-3"></i>
                    <h4>No services available at the moment</h4>
                    <p class="text-muted">Please check back later for our amazing services!</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($services as $service): ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card service-card h-100">
                        <?php if ($service['image']): ?>
                            <img src="../uploads/services/<?php echo $service['image']; ?>" 
                                 class="card-img-top" style="height: 250px; object-fit: cover;" 
                                 alt="<?php echo htmlspecialchars($service['name']); ?>">
                        <?php else: ?>
                            <div class="card-img-top bg-light d-flex align-items-center justify-content-center" 
                                 style="height: 250px;">
                                <i class="fas fa-spa fa-4x" style="color: var(--primary-color);"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?php echo htmlspecialchars($service['name']); ?></h5>
                            <p class="card-text flex-grow-1"><?php echo htmlspecialchars($service['description']); ?></p>
                            
                            <div class="mt-auto">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="h4 mb-0" style="color: var(--primary-color);">
                                        <?php echo formatCurrency($service['price']); ?>
                                    </span>
                                    <span class="badge bg-secondary">
                                        <i class="fas fa-clock me-1"></i><?php echo $service['duration']; ?> mins
                                    </span>
                                </div>
                                
                                <?php if (isLoggedIn()): ?>
                                    <a href="../appointments/book.php?service_id=<?php echo $service['id']; ?>" 
                                       class="btn btn-primary w-100">
                                        <i class="fas fa-calendar-plus me-2"></i>Book Now
                                    </a>
                                <?php else: ?>
                                    <a href="../users/login.php" class="btn btn-outline-primary w-100">
                                        <i class="fas fa-sign-in-alt me-2"></i>Login to Book
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <?php if (!empty($services) && !isLoggedIn()): ?>
        <div class="text-center mt-5">
            <div class="card">
                <div class="card-body">
                    <h4>Ready to book your appointment?</h4>
                    <p class="text-muted">Create an account to start booking our amazing services</p>
                    <a href="../users/register.php" class="btn btn-primary btn-lg me-3">
                        <i class="fas fa-user-plus me-2"></i>Register Now
                    </a>
                    <a href="../users/login.php" class="btn btn-outline-primary btn-lg">
                        <i class="fas fa-sign-in-alt me-2"></i>Login
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
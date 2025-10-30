</main>
    
    <footer class="mt-5 py-4" style="background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%); color: white;">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><i class="fas fa-spa me-2"></i><?php echo getSetting($pdo, 'salon_name'); ?></h5>
                    <p class="mb-1"><?php echo getSetting($pdo, 'salon_address'); ?></p>
                    <p class="mb-1">Phone: <?php echo getSetting($pdo, 'salon_phone'); ?></p>
                    <p class="mb-0">Hours: <?php echo getSetting($pdo, 'business_hours'); ?></p>
                </div>
                <div class="col-md-6 text-md-end">
                    <h6>Follow Us</h6>
                    <div class="social-links">
                        <a href="#" class="text-white me-3"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-twitter"></i></a>
                    </div>
                    <p class="mt-3 mb-0">&copy; <?php echo date('Y'); ?> <?php echo getSetting($pdo, 'salon_name'); ?>. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                var bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>
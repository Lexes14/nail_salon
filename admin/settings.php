<?php
$pageTitle = 'Salon Settings';
require_once '../includes/header.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $settings = [
        'salon_name' => sanitize($_POST['salon_name']),
        'salon_address' => sanitize($_POST['salon_address']),
        'salon_phone' => sanitize($_POST['salon_phone']),
        'business_hours' => sanitize($_POST['business_hours']),
        'gcash_number' => sanitize($_POST['gcash_number']),
        'gcash_name' => sanitize($_POST['gcash_name']),
        'downpayment_percentage' => (int)$_POST['downpayment_percentage'],
        'shop_policies' => $_POST['shop_policies'] // Don't sanitize as we need line breaks
    ];
    
    $success = true;
    foreach ($settings as $name => $value) {
        if (!updateSetting($pdo, $name, $value)) {
            $success = false;
            break;
        }
    }
    
    if ($success) {
        setFlashMessage('success', 'Settings updated successfully!');
    } else {
        setFlashMessage('error', 'Failed to update settings. Please try again.');
    }
    
    header('Location: settings.php');
    exit();
}

// Get current settings
$currentSettings = [];
$settingNames = ['salon_name', 'salon_address', 'salon_phone', 'business_hours', 'gcash_number', 'gcash_name', 'downpayment_percentage', 'shop_policies'];
foreach ($settingNames as $name) {
    $currentSettings[$name] = getSetting($pdo, $name) ?? '';
}
?>

<div class="container-fluid my-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-cog me-2"></i>Salon Settings</h2>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>
            
            <form method="POST">
                <div class="row">
                    <div class="col-md-6">
                        <!-- Salon Information -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-store me-2"></i>Salon Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="salon_name" class="form-label">Salon Name *</label>
                                    <input type="text" class="form-control" id="salon_name" name="salon_name" 
                                           value="<?php echo htmlspecialchars($currentSettings['salon_name']); ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="salon_address" class="form-label">Address</label>
                                    <textarea class="form-control" id="salon_address" name="salon_address" rows="3"><?php echo htmlspecialchars($currentSettings['salon_address']); ?></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="salon_phone" class="form-label">Phone Number</label>
                                    <input type="text" class="form-control" id="salon_phone" name="salon_phone" 
                                           value="<?php echo htmlspecialchars($currentSettings['salon_phone']); ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="business_hours" class="form-label">Business Hours</label>
                                    <input type="text" class="form-control" id="business_hours" name="business_hours" 
                                           value="<?php echo htmlspecialchars($currentSettings['business_hours']); ?>"
                                           placeholder="e.g., 9:00 AM - 7:00 PM">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Payment Settings -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-credit-card me-2"></i>Payment Settings</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="gcash_number" class="form-label">GCash Number *</label>
                                    <input type="text" class="form-control" id="gcash_number" name="gcash_number" 
                                           value="<?php echo htmlspecialchars($currentSettings['gcash_number']); ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="gcash_name" class="form-label">GCash Account Name *</label>
                                    <input type="text" class="form-control" id="gcash_name" name="gcash_name" 
                                           value="<?php echo htmlspecialchars($currentSettings['gcash_name']); ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="downpayment_percentage" class="form-label">Downpayment Percentage</label>
                                    <div class="input-group">
                                        <input type="number" class="form-control" id="downpayment_percentage" name="downpayment_percentage" 
                                               min="1" max="100" value="<?php echo $currentSettings['downpayment_percentage'] ?: 50; ?>">
                                        <span class="input-group-text">%</span>
                                    </div>
                                    <div class="form-text">Percentage of service price required as downpayment</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <!-- Shop Policies -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-file-contract me-2"></i>Shop Policies</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="shop_policies" class="form-label">Terms & Conditions</label>
                                    <textarea class="form-control" id="shop_policies" name="shop_policies" rows="20" 
                                              placeholder="Enter your salon's terms and conditions, policies, and rules..."><?php echo htmlspecialchars($currentSettings['shop_policies']); ?></textarea>
                                    <div class="form-text">These policies will be shown to clients before they confirm their appointment.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body text-center">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save me-2"></i>Save Settings
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
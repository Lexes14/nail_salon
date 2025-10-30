<?php
$pageTitle = 'Manage Services';
require_once '../includes/header.php';
requireAdmin();

// Handle service creation/update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $price = (float)$_POST['price'];
    $duration = (int)$_POST['duration'];
    $status = $_POST['status'] ?? 'active';
    
    if (empty($name) || $price <= 0 || $duration <= 0) {
        setFlashMessage('error', 'Please fill in all required fields with valid values.');
    } else {
        if ($action === 'create') {
            // Handle image upload
            $imageName = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../uploads/services/';
                $uploadResult = uploadFile($_FILES['image'], $uploadDir, ['jpg', 'jpeg', 'png']);
                if ($uploadResult['success']) {
                    $imageName = $uploadResult['filename'];
                } else {
                    setFlashMessage('error', $uploadResult['message']);
                    header('Location: services.php');
                    exit();
                }
            }
            
            $stmt = $pdo->prepare("INSERT INTO services (name, description, price, duration, image, status) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$name, $description, $price, $duration, $imageName, $status])) {
                setFlashMessage('success', 'Service created successfully!');
            } else {
                setFlashMessage('error', 'Failed to create service.');
            }
        } elseif ($action === 'update') {
            $serviceId = (int)$_POST['service_id'];
            
            // Handle image upload
            $updateImage = '';
            $params = [$name, $description, $price, $duration, $status];
            
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../uploads/services/';
                $uploadResult = uploadFile($_FILES['image'], $uploadDir, ['jpg', 'jpeg', 'png']);
                if ($uploadResult['success']) {
                    // Delete old image
                    $stmt = $pdo->prepare("SELECT image FROM services WHERE id = ?");
                    $stmt->execute([$serviceId]);
                    $oldImage = $stmt->fetchColumn();
                    if ($oldImage && file_exists($uploadDir . $oldImage)) {
                        unlink($uploadDir . $oldImage);
                    }
                    
                    $updateImage = ', image = ?';
                    $params[] = $uploadResult['filename'];
                } else {
                    setFlashMessage('error', $uploadResult['message']);
                    header('Location: services.php');
                    exit();
                }
            }
            
            $params[] = $serviceId;
            $stmt = $pdo->prepare("UPDATE services SET name = ?, description = ?, price = ?, duration = ?, status = ? $updateImage WHERE id = ?");
            if ($stmt->execute($params)) {
                setFlashMessage('success', 'Service updated successfully!');
            } else {
                setFlashMessage('error', 'Failed to update service.');
            }
        }
    }
    
    header('Location: services.php');
    exit();
}

// Handle service deletion
if (isset($_GET['delete'])) {
    $serviceId = (int)$_GET['delete'];
    
    // Check if service has appointments
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE service_id = ?");
    $stmt->execute([$serviceId]);
    $appointmentCount = $stmt->fetchColumn();
    
    if ($appointmentCount > 0) {
        setFlashMessage('error', 'Cannot delete service. It has existing appointments.');
    } else {
        // Delete image file
        $stmt = $pdo->prepare("SELECT image FROM services WHERE id = ?");
        $stmt->execute([$serviceId]);
        $image = $stmt->fetchColumn();
        if ($image && file_exists("../uploads/services/$image")) {
            unlink("../uploads/services/$image");
        }
        
        $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
        if ($stmt->execute([$serviceId])) {
            setFlashMessage('success', 'Service deleted successfully!');
        } else {
            setFlashMessage('error', 'Failed to delete service.');
        }
    }
    
    header('Location: services.php');
    exit();
}

// Get services
$stmt = $pdo->prepare("SELECT * FROM services ORDER BY name");
$stmt->execute();
$services = $stmt->fetchAll();

// Get service for editing
$editService = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([$editId]);
    $editService = $stmt->fetch();
}
?>

<div class="container-fluid my-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-spa me-2"></i>Manage Services</h2>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>
            
            <div class="row">
                <!-- Service Form -->
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-<?php echo $editService ? 'edit' : 'plus'; ?> me-2"></i>
                                <?php echo $editService ? 'Edit Service' : 'Add New Service'; ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="action" value="<?php echo $editService ? 'update' : 'create'; ?>">
                                <?php if ($editService): ?>
                                    <input type="hidden" name="service_id" value="<?php echo $editService['id']; ?>">
                                <?php endif; ?>
                                
                                <div class="mb-3">
                                    <label for="name" class="form-label">Service Name *</label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo $editService ? htmlspecialchars($editService['name']) : ''; ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"><?php echo $editService ? htmlspecialchars($editService['description']) : ''; ?></textarea>
                                </div>
                                
                                <div class="row">
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label for="price" class="form-label">Price (₱) *</label>
                                            <input type="number" class="form-control" id="price" name="price" 
                                                   min="0" step="0.01" value="<?php echo $editService ? $editService['price'] : ''; ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label for="duration" class="form-label">Duration (mins) *</label>
                                            <input type="number" class="form-control" id="duration" name="duration" 
                                                   min="1" value="<?php echo $editService ? $editService['duration'] : ''; ?>" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="image" class="form-label">Service Image</label>
                                    <input type="file" class="form-control" id="image" name="image" accept="image/*">
                                    <?php if ($editService && $editService['image']): ?>
                                        <div class="mt-2">
                                            <img src="../uploads/services/<?php echo $editService['image']; ?>" 
                                                 class="img-thumbnail" style="max-width: 100px;">
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="active" <?php echo (!$editService || $editService['status'] === 'active') ? 'selected' : ''; ?>>Active</option>
                                        <option value="inactive" <?php echo ($editService && $editService['status'] === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                    </select>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i><?php echo $editService ? 'Update Service' : 'Create Service'; ?>
                                    </button>
                                </div>
                                
                                <?php if ($editService): ?>
                                    <div class="d-grid mt-2">
                                        <a href="services.php" class="btn btn-outline-secondary">
                                            <i class="fas fa-times me-2"></i>Cancel Edit
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Services List -->
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-list me-2"></i>Services List</h5>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($services)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-spa fa-3x text-muted mb-3"></i>
                                    <h5>No Services Found</h5>
                                    <p class="text-muted">Create your first service to get started.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-dark">
                                            <tr>
                                                <th>Image</th>
                                                <th>Name</th>
                                                <th>Price</th>
                                                <th>Duration</th>
                                                <th>Status</th>
                                                <th width="150">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($services as $service): ?>
                                                <tr>
                                                    <td>
                                                        <?php if ($service['image']): ?>
                                                            <img src="../uploads/services/<?php echo $service['image']; ?>" 
                                                                 class="img-thumbnail" style="width: 50px; height: 50px; object-fit: cover;">
                                                        <?php else: ?>
                                                            <div class="bg-light d-flex align-items-center justify-content-center" 
                                                                 style="width: 50px; height: 50px;">
                                                                <i class="fas fa-spa text-muted"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($service['name']); ?></strong>
                                                        <?php if ($service['description']): ?>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars(substr($service['description'], 0, 50)); ?>...</small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><strong><?php echo formatCurrency($service['price']); ?></strong></td>
                                                    <td><?php echo $service['duration']; ?> mins</td>
                                                    <td>
                                                        <span class="badge <?php echo $service['status'] === 'active' ? 'bg-success' : 'bg-secondary'; ?>">
                                                            <?php echo ucfirst($service['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <a href="?edit=<?php echo $service['id']; ?>" class="btn btn-outline-primary" title="Edit">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            <a href="?delete=<?php echo $service['id']; ?>" 
                                                               class="btn btn-outline-danger" title="Delete"
                                                               onclick="return confirm('Are you sure you want to delete this service?')">
                                                                <i class="fas fa-trash"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
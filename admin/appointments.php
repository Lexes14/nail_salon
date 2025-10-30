<?php
$pageTitle = 'Manage Appointments';
require_once '../includes/header.php';
requireAdmin();

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $appointmentId = (int)$_POST['appointment_id'];
    $action = $_POST['action'];
    
    switch ($action) {
        case 'confirm':
            $stmt = $pdo->prepare("UPDATE appointments SET status = 'confirmed', updated_at = NOW() WHERE id = ?");
            if ($stmt->execute([$appointmentId])) {
                setFlashMessage('success', 'Appointment confirmed successfully.');
            }
            break;
            
        case 'complete':
            $stmt = $pdo->prepare("UPDATE appointments SET status = 'completed', updated_at = NOW() WHERE id = ?");
            if ($stmt->execute([$appointmentId])) {
                setFlashMessage('success', 'Appointment marked as completed.');
            }
            break;
            
        case 'cancel':
            $stmt = $pdo->prepare("UPDATE appointments SET status = 'cancelled', updated_at = NOW() WHERE id = ?");
            if ($stmt->execute([$appointmentId])) {
                setFlashMessage('success', 'Appointment cancelled.');
            }
            break;
    }
    
    header('Location: appointments.php');
    exit();
}

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    $action = $_POST['bulk_action'];
    $selectedIds = $_POST['selected_appointments'] ?? [];
    
    if (!empty($selectedIds) && in_array($action, ['confirm', 'complete', 'cancel'])) {
        $placeholders = str_repeat('?,', count($selectedIds) - 1) . '?';
        $sql = "UPDATE appointments SET status = ?, updated_at = NOW() WHERE id IN ($placeholders)";
        $params = array_merge([$action === 'confirm' ? 'confirmed' : ($action === 'complete' ? 'completed' : 'cancelled')], $selectedIds);
        
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute($params)) {
            setFlashMessage('success', 'Bulk action completed successfully.');
        }
    }
    
    header('Location: appointments.php');
    exit();
}

// Filters
$statusFilter = $_GET['status'] ?? '';
$dateFilter = $_GET['date'] ?? '';
$searchFilter = $_GET['search'] ?? '';

// Build query
$where = ['1=1'];
$params = [];

if ($statusFilter) {
    $where[] = 'a.status = ?';
    $params[] = $statusFilter;
}

if ($dateFilter) {
    $where[] = 'a.appointment_date = ?';
    $params[] = $dateFilter;
}

if ($searchFilter) {
    $where[] = '(u.full_name LIKE ? OR s.name LIKE ? OR u.email LIKE ?)';
    $searchTerm = '%' . $searchFilter . '%';
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
}

$whereClause = implode(' AND ', $where);

// Get appointments with pagination
$page = (int)($_GET['page'] ?? 1);
$perPage = 20;
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM appointments a 
    JOIN services s ON a.service_id = s.id 
    JOIN users u ON a.user_id = u.id 
    WHERE $whereClause
");
$stmt->execute($params);
$totalRecords = $stmt->fetchColumn();
$totalPages = ceil($totalRecords / $perPage);

$stmt = $pdo->prepare("
    SELECT a.*, s.name as service_name, s.duration, u.full_name as client_name, u.email as client_email, u.phone as client_phone
    FROM appointments a 
    JOIN services s ON a.service_id = s.id 
    JOIN users u ON a.user_id = u.id 
    WHERE $whereClause
    ORDER BY a.appointment_date DESC, a.appointment_time DESC, a.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$appointments = $stmt->fetchAll();
?>

<div class="container-fluid my-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-calendar-alt me-2"></i>Manage Appointments</h2>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>
            
            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Statuses</option>
                                <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="confirmed" <?php echo $statusFilter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                <option value="completed" <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="cancelled" <?php echo $statusFilter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="date" class="form-label">Date</label>
                            <input type="date" class="form-control" id="date" name="date" value="<?php echo $dateFilter; ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="search" class="form-label">Search</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   placeholder="Client name, service, or email..." value="<?php echo htmlspecialchars($searchFilter); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-1"></i>Filter
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <?php if (empty($appointments)): ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                        <h4>No appointments found</h4>
                        <p class="text-muted">No appointments match your current filters.</p>
                    </div>
                </div>
            <?php else: ?>
                <!-- Bulk Actions -->
                <form method="POST" id="bulkForm">
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <div class="d-flex align-items-center">
                                        <input type="checkbox" id="selectAll" class="form-check-input me-2">
                                        <label for="selectAll" class="form-check-label">Select All</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="d-flex">
                                        <select name="bulk_action" class="form-select me-2">
                                            <option value="">Bulk Actions...</option>
                                            <option value="confirm">Confirm Selected</option>
                                            <option value="complete">Mark as Completed</option>
                                            <option value="cancel">Cancel Selected</option>
                                        </select>
                                        <button type="submit" class="btn btn-primary" onclick="return confirmBulkAction()">Apply</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th width="50">
                                            <input type="checkbox" class="form-check-input" disabled>
                                        </th>
                                        <th>Client</th>
                                        <th>Service</th>
                                        <th>Date & Time</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Payment</th>
                                        <th width="200">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($appointments as $appointment): ?>
                                        <tr>
                                            <td>
                                                <input type="checkbox" name="selected_appointments[]" 
                                                       value="<?php echo $appointment['id']; ?>" class="form-check-input appointment-checkbox">
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($appointment['client_name']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($appointment['client_email']); ?></small>
                                                <?php if ($appointment['client_phone']): ?>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($appointment['client_phone']); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($appointment['service_name']); ?></strong><br>
                                                <small class="text-muted"><?php echo $appointment['duration']; ?> minutes</small>
                                            </td>
                                            <td>
                                                <strong><?php echo formatDate($appointment['appointment_date']); ?></strong><br>
                                                <small><?php echo formatTime($appointment['appointment_time']); ?></small>
                                            </td>
                                            <td>
                                                <strong><?php echo formatCurrency($appointment['total_amount']); ?></strong>
                                            </td>
                                            <td>
                                                <span class="appointment-status status-<?php echo $appointment['status']; ?>">
                                                    <?php echo ucfirst($appointment['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($appointment['payment_screenshot']): ?>
                                                    <img src="../uploads/payments/<?php echo $appointment['payment_screenshot']; ?>" 
                                                         class="img-thumbnail" style="max-width: 50px; cursor: pointer;" 
                                                         onclick="showImageModal(this.src)" alt="Payment">
                                                <?php else: ?>
                                                    <span class="text-muted">No proof</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <?php if ($appointment['status'] === 'pending'): ?>
                                                        <button type="button" class="btn btn-success" 
                                                                onclick="updateStatus(<?php echo $appointment['id']; ?>, 'confirm')">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($appointment['status'] === 'confirmed'): ?>
                                                        <button type="button" class="btn btn-primary" 
                                                                onclick="updateStatus(<?php echo $appointment['id']; ?>, 'complete')">
                                                            <i class="fas fa-check-double"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (in_array($appointment['status'], ['pending', 'confirmed'])): ?>
                                                        <button type="button" class="btn btn-danger" 
                                                                onclick="updateStatus(<?php echo $appointment['id']; ?>, 'cancel')">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    
                                                    <a href="appointment_details.php?id=<?php echo $appointment['id']; ?>" 
                                                       class="btn btn-outline-primary">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </form>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <nav class="mt-4">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">Previous</a>
                            </li>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Image Modal -->
<div class="modal fade" id="imageModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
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
// Select all functionality
document.getElementById('selectAll').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.appointment-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = this.checked;
    });
});

// Show image modal
function showImageModal(src) {
    document.getElementById('modalImage').src = src;
    new bootstrap.Modal(document.getElementById('imageModal')).show();
}

// Update appointment status
function updateStatus(appointmentId, action) {
    const actionText = action === 'confirm' ? 'confirm' : 
                      action === 'complete' ? 'mark as completed' : 'cancel';
    
    if (confirm(`Are you sure you want to ${actionText} this appointment?`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="appointment_id" value="${appointmentId}">
            <input type="hidden" name="action" value="${action}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Confirm bulk action
function confirmBulkAction() {
    const selected = document.querySelectorAll('.appointment-checkbox:checked');
    const action = document.querySelector('select[name="bulk_action"]').value;
    
    if (selected.length === 0) {
        alert('Please select at least one appointment.');
        return false;
    }
    
    if (!action) {
        alert('Please select an action.');
        return false;
    }
    
    return confirm(`Are you sure you want to ${action} ${selected.length} appointment(s)?`);
}
</script>

<?php require_once '../includes/footer.php'; ?>
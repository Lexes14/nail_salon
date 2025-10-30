<?php
$pageTitle = 'Manage Users';
require_once '../includes/header.php';
requireAdmin();

// Handle user role updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_role'])) {
    $userId = (int)$_POST['user_id'];
    $newRole = $_POST['role'];
    
    if (in_array($newRole, ['client', 'admin']) && $userId !== $_SESSION['user_id']) {
        $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
        if ($stmt->execute([$newRole, $userId])) {
            setFlashMessage('success', 'User role updated successfully.');
        } else {
            setFlashMessage('error', 'Failed to update user role.');
        }
    } else {
        setFlashMessage('error', 'Invalid role or cannot modify your own role.');
    }
    
    header('Location: users.php');
    exit();
}

// Handle user deletion
if (isset($_GET['delete'])) {
    $userId = (int)$_GET['delete'];
    
    if ($userId !== $_SESSION['user_id']) {
        // Check if user has appointments
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE user_id = ?");
        $stmt->execute([$userId]);
        $appointmentCount = $stmt->fetchColumn();
        
        if ($appointmentCount > 0) {
            setFlashMessage('error', 'Cannot delete user. They have existing appointments.');
        } else {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            if ($stmt->execute([$userId])) {
                setFlashMessage('success', 'User deleted successfully.');
            } else {
                setFlashMessage('error', 'Failed to delete user.');
            }
        }
    } else {
        setFlashMessage('error', 'You cannot delete your own account.');
    }
    
    header('Location: users.php');
    exit();
}

// Get users with pagination
$page = (int)($_GET['page'] ?? 1);
$perPage = 20;
$offset = ($page - 1) * $perPage;
$search = $_GET['search'] ?? '';
$roleFilter = $_GET['role'] ?? '';

// Build query
$where = ['1=1'];
$params = [];

if ($search) {
    $where[] = '(full_name LIKE ? OR email LIKE ? OR username LIKE ?)';
    $searchTerm = '%' . $search . '%';
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
}

if ($roleFilter) {
    $where[] = 'role = ?';
    $params[] = $roleFilter;
}

$whereClause = implode(' AND ', $where);

// Get total count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE $whereClause");
$stmt->execute($params);
$totalRecords = $stmt->fetchColumn();
$totalPages = ceil($totalRecords / $perPage);

// Get users
$stmt = $pdo->prepare("
    SELECT u.*, 
           COUNT(a.id) as appointment_count,
           MAX(a.created_at) as last_appointment
    FROM users u 
    LEFT JOIN appointments a ON u.id = a.user_id 
    WHERE $whereClause 
    GROUP BY u.id 
    ORDER BY u.created_at DESC 
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$users = $stmt->fetchAll();
?>

<div class="container-fluid my-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-users me-2"></i>Manage Users</h2>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>
            
            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="search" class="form-label">Search Users</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   placeholder="Name, email, or username..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="role" class="form-label">Role</label>
                            <select class="form-select" id="role" name="role">
                                <option value="">All Roles</option>
                                <option value="client" <?php echo $roleFilter === 'client' ? 'selected' : ''; ?>>Client</option>
                                <option value="admin" <?php echo $roleFilter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-1"></i>Filter
                                </button>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <a href="users.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Clear Filters
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <?php if (empty($users)): ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-users fa-4x text-muted mb-3"></i>
                        <h4>No users found</h4>
                        <p class="text-muted">No users match your current filters.</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>User Info</th>
                                    <th>Contact</th>
                                    <th>Role</th>
                                    <th>Appointments</th>
                                    <th>Joined</th>
                                    <th width="150">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($user['full_name']); ?></strong><br>
                                            <small class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></small>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($user['email']); ?><br>
                                            <?php if ($user['phone']): ?>
                                                <small class="text-muted"><?php echo htmlspecialchars($user['phone']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($user['id'] === $_SESSION['user_id']): ?>
                                                <span class="badge bg-success">
                                                    <i class="fas fa-crown me-1"></i><?php echo ucfirst($user['role']); ?> (You)
                                                </span>
                                            <?php else: ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <select name="role" class="form-select form-select-sm" onchange="this.form.submit()">
                                                        <option value="client" <?php echo $user['role'] === 'client' ? 'selected' : ''; ?>>Client</option>
                                                        <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                                    </select>
                                                    <input type="hidden" name="update_role" value="1">
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo $user['appointment_count']; ?></strong> appointments<br>
                                            <?php if ($user['last_appointment']): ?>
                                                <small class="text-muted">Last: <?php echo formatDate($user['last_appointment']); ?></small>
                                            <?php else: ?>
                                                <small class="text-muted">No appointments</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo formatDate($user['created_at']); ?>
                                        </td>
                                        <td>
                                            <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="user_details.php?id=<?php echo $user['id']; ?>" 
                                                       class="btn btn-outline-primary" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="?delete=<?php echo $user['id']; ?>" 
                                                       class="btn btn-outline-danger" title="Delete User"
                                                       onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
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

<?php require_once '../includes/footer.php'; ?>
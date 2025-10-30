<?php
/**
 * Installation Script for Nail Salon Appointment System
 * Run this file once after copying all files to check system requirements
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

$errors = [];
$warnings = [];
$success = [];

// Check PHP version
if (version_compare(PHP_VERSION, '7.4.0') >= 0) {
    $success[] = "✅ PHP Version: " . PHP_VERSION . " (OK)";
} else {
    $errors[] = "❌ PHP Version: " . PHP_VERSION . " (Requires PHP 7.4+)";
}

// Check required extensions
$required_extensions = ['pdo', 'pdo_mysql', 'gd', 'session', 'json'];
foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        $success[] = "✅ PHP Extension: $ext (OK)";
    } else {
        $errors[] = "❌ PHP Extension: $ext (Missing)";
    }
}

// Check upload settings
$max_upload = ini_get('upload_max_filesize');
$max_post = ini_get('post_max_size');
$success[] = "✅ Upload Limit: $max_upload (Max Post: $max_post)";

// Check folder permissions
$folders_to_check = [
    'uploads/',
    'uploads/payments/',
    'uploads/services/'
];

foreach ($folders_to_check as $folder) {
    if (!file_exists($folder)) {
        if (mkdir($folder, 0755, true)) {
            $success[] = "✅ Created folder: $folder";
        } else {
            $errors[] = "❌ Cannot create folder: $folder";
        }
    } else {
        if (is_writable($folder)) {
            $success[] = "✅ Folder writable: $folder";
        } else {
            $warnings[] = "⚠️ Folder may not be writable: $folder";
        }
    }
}

// Test database connection
$db_config = [
    'host' => 'localhost',
    'username' => 'root',
    'password' => '',
    'database' => 'nail_salon'
];

try {
    $pdo = new PDO(
        "mysql:host={$db_config['host']};dbname={$db_config['database']};charset=utf8",
        $db_config['username'],
        $db_config['password']
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if tables exist
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (count($tables) >= 4) {
        $success[] = "✅ Database connection successful (" . count($tables) . " tables found)";
        
        // Check if admin user exists
        $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
        $admin_count = $stmt->fetchColumn();
        
        if ($admin_count > 0) {
            $success[] = "✅ Admin user exists";
        } else {
            $warnings[] = "⚠️ No admin user found";
        }
    } else {
        $warnings[] = "⚠️ Database exists but tables not found. Please import database_setup.sql";
    }
    
} catch (PDOException $e) {
    $errors[] = "❌ Database connection failed: " . $e->getMessage();
    $errors[] = "   Make sure MySQL is running and database 'nail_salon' exists";
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation Check - Nail Salon System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #ffeef4 0%, #f8e8f2 100%); }
        .card { border: none; border-radius: 15px; box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
        .status-success { color: #28a745; }
        .status-warning { color: #ffc107; }
        .status-error { color: #dc3545; }
    </style>
</head>
<body>
    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card">
                    <div class="card-header bg-primary text-white text-center">
                        <h2><i class="fas fa-spa me-2"></i>Nail Salon System - Installation Check</h2>
                    </div>
                    <div class="card-body">
                        
                        <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <h5><i class="fas fa-exclamation-triangle me-2"></i>Errors Found</h5>
                            <?php foreach ($errors as $error): ?>
                                <div class="status-error"><?php echo $error; ?></div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($warnings)): ?>
                        <div class="alert alert-warning">
                            <h5><i class="fas fa-exclamation-circle me-2"></i>Warnings</h5>
                            <?php foreach ($warnings as $warning): ?>
                                <div class="status-warning"><?php echo $warning; ?></div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($success)): ?>
                        <div class="alert alert-success">
                            <h5><i class="fas fa-check-circle me-2"></i>System Status</h5>
                            <?php foreach ($success as $item): ?>
                                <div class="status-success"><?php echo $item; ?></div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        
                        <hr>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h5>📋 Installation Steps</h5>
                                <ol>
                                    <li>Start XAMPP (Apache + MySQL)</li>
                                    <li>Create database "nail_salon" in phpMyAdmin</li>
                                    <li>Import <code>database_setup.sql</code></li>
                                    <li>Copy all files to <code>htdocs/nail_salon/</code></li>
                                    <li>Run this installation check</li>
                                    <li>Delete this <code>install.php</code> file</li>
                                </ol>
                            </div>
                            <div class="col-md-6">
                                <h5>🔑 Default Login</h5>
                                <div class="bg-light p-3 rounded">
                                    <strong>Admin Account:</strong><br>
                                    Username: <code>admin</code><br>
                                    Password: <code>admin123</code>
                                </div>
                                <div class="mt-2 bg-light p-3 rounded">
                                    <strong>Client Account:</strong><br>
                                    Register new account on the website
                                </div>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <div class="text-center">
                            <?php if (empty($errors)): ?>
                                <div class="alert alert-success">
                                    <h4>🎉 Installation Check Complete!</h4>
                                    <p>Your system appears to be ready. You can now access your nail salon website.</p>
                                </div>
                                <a href="index.php" class="btn btn-primary btn-lg me-3">
                                    <i class="fas fa-home me-2"></i>Go to Website
                                </a>
                                <a href="admin/index.php" class="btn btn-success btn-lg">
                                    <i class="fas fa-tachometer-alt me-2"></i>Admin Panel
                                </a>
                            <?php else: ?>
                                <div class="alert alert-danger">
                                    <h4>❌ Installation Issues Found</h4>
                                    <p>Please fix the errors above before proceeding.</p>
                                </div>
                                <button onclick="location.reload()" class="btn btn-primary">
                                    <i class="fas fa-refresh me-2"></i>Recheck System
                                </button>
                            <?php endif; ?>
                        </div>
                        
                        <hr>
                        
                        <div class="row text-center">
                            <div class="col-md-4">
                                <h6>📧 Need Help?</h6>
                                <p class="text-muted">Check the README.md file for detailed instructions</p>
                            </div>
                            <div class="col-md-4">
                                <h6>🔧 Troubleshooting</h6>
                                <p class="text-muted">Enable PHP error reporting if issues persist</p>
                            </div>
                            <div class="col-md-4">
                                <h6>🚀 Next Steps</h6>
                                <p class="text-muted">Configure salon settings in admin panel</p>
                            </div>
                        </div>
                        
                        <div class="mt-4 p-3 bg-warning bg-opacity-10 rounded">
                            <strong>⚠️ Security Note:</strong> 
                            Delete this <code>install.php</code> file after successful installation for security reasons.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
</body>
</html>
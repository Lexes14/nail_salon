<?php
/**
 * Quick Setup Script
 * This will create all necessary folders and missing files
 */

echo "<h2>🔧 Setting up Nail Salon System...</h2>";

// Create directories
$directories = [
    'config',
    'includes', 
    'users',
    'services',
    'appointments',
    'admin',
    'uploads',
    'uploads/payments',
    'uploads/services'
];

echo "<h3>📁 Creating directories...</h3>";
foreach ($directories as $dir) {
    if (!file_exists($dir)) {
        if (mkdir($dir, 0755, true)) {
            echo "✅ Created: $dir<br>";
        } else {
            echo "❌ Failed to create: $dir<br>";
        }
    } else {
        echo "✅ Already exists: $dir<br>";
    }
}

// Create .htaccess for uploads folder
$htaccess_content = "# Deny direct access to uploaded files\nDeny from all\n<Files ~ \"\\.(jpe?g|png|gif)$\">\nOrder allow,deny\nAllow from all\n</Files>";
file_put_contents('uploads/.htaccess', $htaccess_content);

echo "<h3>✅ Setup Complete!</h3>";
echo "<p>Now you can proceed with the installation:</p>";
echo "<ol>";
echo "<li>Make sure XAMPP is running (Apache + MySQL)</li>";
echo "<li>Create database 'nail_salon' in phpMyAdmin</li>";
echo "<li>Import the database_setup.sql file</li>";
echo "<li>Copy all the system files to their proper locations</li>";
echo "<li>Visit <a href='install.php'>install.php</a> to check system requirements</li>";
echo "</ol>";

echo "<hr>";
echo "<h4>🗂️ Required Files Structure:</h4>";
echo "<pre>";
echo "nail_salon/
├── config/
│   ├── database.php
│   └── functions.php
├── includes/
│   ├── header.php
│   └── footer.php
├── users/
│   ├── register.php
│   ├── login.php
│   ├── logout.php
│   └── profile.php
├── services/
│   └── index.php
├── appointments/
│   ├── index.php
│   ├── book.php
│   ├── policies.php
│   ├── payment.php
│   ├── reschedule.php
│   ├── cancel.php
│   └── check_availability.php
├── admin/
│   ├── index.php
│   ├── appointments.php
│   ├── services.php
│   ├── users.php
│   └── settings.php
├── uploads/
│   ├── payments/
│   └── services/
├── index.php
├── database_setup.sql
├── install.php
├── setup.php (this file)
└── README.md
";
echo "</pre>";

echo "<p><strong>⚠️ Important:</strong> Make sure to copy all the PHP files I provided in the previous artifacts to their respective folders!</p>";
?>
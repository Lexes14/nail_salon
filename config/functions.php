<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /nail_salon/users/login.php');
        exit();
    }
}

// Redirect if not admin
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: /nail_salon/index.php');
        exit();
    }
}

// Sanitize input
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Format currency
function formatCurrency($amount) {
    return '₱' . number_format($amount, 2);
}

// Format date
function formatDate($date) {
    return date('F j, Y', strtotime($date));
}

// Format time
function formatTime($time) {
    return date('g:i A', strtotime($time));
}

// Generate time slots (9 AM to 7 PM, 1-hour intervals)
function generateTimeSlots() {
    $start = new DateTime('09:00');
    $end   = new DateTime('19:00'); // salon closes at 7 PM
    $interval = new DateInterval('PT2H'); // every 2 hours
    $slots = [];

    while ($start < $end) {
        $timeKey   = $start->format('H:i:s');   // for database and comparison
        $timeLabel = $start->format('g:i A');   // for user dropdown
        $slots[$timeKey] = $timeLabel;
        $start->add($interval);
    }

    return $slots;
}

// Check if appointment slot is available
function isSlotAvailable($pdo, $date, $time, $excludeId = null) {
    $sql = "SELECT id FROM appointments WHERE appointment_date = ? AND appointment_time = ? AND status != 'cancelled'";
    $params = [$date, $time];
    
    if ($excludeId) {
        $sql .= " AND id != ?";
        $params[] = $excludeId;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount() === 0;
}

// Upload file
function uploadFile($file, $uploadDir, $allowedTypes = ['jpg', 'jpeg', 'png', 'gif']) {
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return ['success' => false, 'message' => 'No file uploaded'];
    }
    
    $fileName = $file['name'];
    $fileSize = $file['size'];
    $fileTmp = $file['tmp_name'];
    $fileError = $file['error'];
    
    if ($fileError !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Upload error occurred'];
    }
    
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    
    if (!in_array($fileExt, $allowedTypes)) {
        return ['success' => false, 'message' => 'Invalid file type'];
    }
    
    if ($fileSize > 5000000) { // 5MB limit
        return ['success' => false, 'message' => 'File too large'];
    }
    
    $newFileName = uniqid('', true) . '.' . $fileExt;
    $fileDestination = $uploadDir . $newFileName;
    
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    if (move_uploaded_file($fileTmp, $fileDestination)) {
        return ['success' => true, 'filename' => $newFileName];
    } else {
        return ['success' => false, 'message' => 'Failed to upload file'];
    }
}

// Get setting value
function getSetting($pdo, $name) {
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_name = ?");
    $stmt->execute([$name]);
    $result = $stmt->fetch();
    return $result ? $result['setting_value'] : null;
}

// Update setting
function updateSetting($pdo, $name, $value) {
    $stmt = $pdo->prepare("INSERT INTO settings (setting_name, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
    return $stmt->execute([$name, $value, $value]);
}

// Check if rescheduling is allowed (24 hours before appointment)
function canReschedule($appointmentDate, $appointmentTime) {
    $appointmentDateTime = new DateTime($appointmentDate . ' ' . $appointmentTime);
    $now = new DateTime();
    $timeDiff = $appointmentDateTime->getTimestamp() - $now->getTimestamp();
    return $timeDiff >= 86400; // 24 hours in seconds
}

// Flash messages
function setFlashMessage($type, $message) {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function getFlashMessages() {
    $messages = isset($_SESSION['flash']) ? $_SESSION['flash'] : [];
    unset($_SESSION['flash']);
    return $messages;
}

function displayFlashMessages() {
    $messages = getFlashMessages();
    foreach ($messages as $flash) {
        $alertClass = $flash['type'] === 'success' ? 'alert-success' : 
                     ($flash['type'] === 'error' ? 'alert-danger' : 'alert-info');
        echo "<div class='alert $alertClass alert-dismissible fade show' role='alert'>";
        echo $flash['message'];
        echo "<button type='button' class='btn-close' data-bs-dismiss='alert'></button>";
        echo "</div>";
    }
}
?>
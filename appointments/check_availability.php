<?php
require_once '../config/database.php';
require_once '../config/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['date'])) {
    echo json_encode(['error' => 'Invalid request']);
    exit();
}

$date = $_POST['date'];
$excludeId = isset($_POST['exclude_id']) ? (int)$_POST['exclude_id'] : null;
$allSlots = generateTimeSlots();
$availableSlots = [];

// Fetch booked times for the selected date
$sql = "SELECT appointment_time FROM appointments WHERE appointment_date = ? AND status != 'cancelled'";
$params = [$date];

if ($excludeId) {
    $sql .= " AND id != ?";
    $params[] = $excludeId;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookedTimes = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Normalize booked times to match format (H:i:s)
$bookedTimes = array_map(fn($t) => date('H:i:s', strtotime($t)), $bookedTimes);

// Filter only available slots - keep the key-value pairs
foreach ($allSlots as $time => $label) {
    if (!in_array($time, $bookedTimes)) {
        $availableSlots[$time] = $label;
    }
}

echo json_encode(['available_slots' => $availableSlots]);
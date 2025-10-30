<?php
require_once '../config/database.php';
require_once '../config/functions.php';
requireLogin();

$appointmentId = (int)($_GET['id'] ?? 0);

// Get appointment details
$stmt = $pdo->prepare("
    SELECT a.*, s.name as service_name 
    FROM appointments a 
    JOIN services s ON a.service_id = s.id 
    WHERE a.id = ? AND a.user_id = ? AND a.status IN ('pending', 'confirmed')
");
$stmt->execute([$appointmentId, $_SESSION['user_id']]);
$appointment = $stmt->fetch();

if (!$appointment) {
    setFlashMessage('error', 'Appointment not found or cannot be cancelled.');
    header('Location: index.php');
    exit();
}

// Cancel the appointment
$stmt = $pdo->prepare("UPDATE appointments SET status = 'cancelled', updated_at = NOW() WHERE id = ?");
if ($stmt->execute([$appointmentId])) {
    setFlashMessage('success', 'Appointment cancelled successfully.');
} else {
    setFlashMessage('error', 'Failed to cancel appointment. Please try again.');
}

header('Location: index.php');
exit();
?>
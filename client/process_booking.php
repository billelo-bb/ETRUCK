<?php
session_start();
require_once 'db_connection.php';

$data = json_decode(file_get_contents('php://input'), true);

// التحقق من البيانات
if (!isset($data['vehicle_id'], $data['customer_id'], $data['start_date'], $data['end_date'], $data['total_cost'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit();
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO rentals (vehicle_id, customer_id, start_date, end_date, driver_id, total_price, status)
        VALUES (?, ?, ?, ?, ?, ?, 'Pending')
    ");
    $stmt->execute([
        $data['vehicle_id'],
        $data['customer_id'],
        $data['start_date'],
        $data['end_date'],
        $data['driver_id'] ?: null,
        $data['total_cost']
    ]);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    error_log("Booking error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
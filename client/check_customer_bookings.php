<?php
session_start();
require_once 'db_connection.php';

header('Content-Type: application/json');

// Get input data
$customer_id = isset($_POST['customer_id']) ? (int)$_POST['customer_id'] : null;
$start_date = isset($_POST['start_date']) ? $_POST['start_date'] : null;
$end_date = isset($_POST['end_date']) ? $_POST['end_date'] : null;

// Validate input
if (!$customer_id || !$start_date || !$end_date) {
    echo json_encode(['success' => false, 'message' => 'Missing customer_id, start_date, or end_date']);
    exit();
}

try {
    // Validate date format
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    if ($start >= $end) {
        echo json_encode(['success' => false, 'message' => 'End date must be after start date']);
        exit();
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Invalid date format']);
    exit();
}

try {
    // Check for existing bookings in the selected date range
    $stmt = $pdo->prepare("
        SELECT rental_id, driver_id
        FROM rentals
        WHERE customer_id = :customer_id
        AND status NOT IN ('Cancelled', 'Completed')
        AND (
            (start_date <= :end_date AND end_date >= :start_date)
        )
    ");
    $stmt->execute([
        'customer_id' => $customer_id,
        'start_date' => $start_date,
        'end_date' => $end_date
    ]);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $has_bookings = count($bookings) > 0;
    $has_booking_without_driver = false;

    foreach ($bookings as $booking) {
        if (is_null($booking['driver_id'])) {
            $has_booking_without_driver = true;
            break;
        }
    }

    echo json_encode([
        'success' => true,
        'has_bookings' => $has_bookings,
        'has_booking_without_driver' => $has_booking_without_driver
    ]);
} catch (Exception $e) {
    error_log("Error checking customer bookings: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to check bookings']);
}
?>
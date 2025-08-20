<?php
session_start();
require_once 'db_connection.php';

header('Content-Type: application/json');

// Get input data
$start_date = isset($_POST['start_date']) ? $_POST['start_date'] : null;
$end_date = isset($_POST['end_date']) ? $_POST['end_date'] : null;

// Validate input
if (!$start_date || !$end_date) {
    echo json_encode(['success' => false, 'message' => 'Missing start_date or end_date']);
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
    // Fetch drivers who are available and verified, and have no bookings overlapping with the selected dates
    $stmt = $pdo->prepare("
        SELECT d.driver_id, d.first_name, d.last_name
        FROM drivers d
        WHERE d.availability = 'Available'
        AND d.verification_status = 'Verified'
        AND d.driver_id NOT IN (
            SELECT r.driver_id
            FROM rentals r
            WHERE r.driver_id IS NOT NULL
            AND r.status NOT IN ('Cancelled', 'Completed')
            AND (
                (r.start_date <= :end_date AND r.end_date >= :start_date)
            )
        )
        ORDER BY d.first_name, d.last_name
    ");
    $stmt->execute([
        'start_date' => $start_date,
        'end_date' => $end_date
    ]);
    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'drivers' => $drivers
    ]);
} catch (Exception $e) {
    error_log("Error fetching available drivers: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to fetch drivers']);
}
?>
<?php
session_start();
require_once 'db_connection.php';

header('Content-Type: application/json');

if (!isset($_SESSION['customer_id']) || !isset($_POST['rental_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized or invalid request']);
    exit();
}

$customer_id = $_SESSION['customer_id'];
$rental_id = $_POST['rental_id'];

try {
    // Verify the reservation belongs to the customer and is in Pending or On Hold status
    $stmt = $pdo->prepare("SELECT status FROM rentals WHERE rental_id = ? AND customer_id = ?");
    $stmt->execute([$rental_id, $customer_id]);
    $reservation = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($reservation && in_array($reservation['status'], ['Pending', 'On Hold'])) {
        // Delete the reservation
        $delete_stmt = $pdo->prepare("DELETE FROM rentals WHERE rental_id = ?");
        $delete_stmt->execute([$rental_id]);

        // Add notification
        $notification_stmt = $pdo->prepare("INSERT INTO notifications (type, content, sent_date, status) VALUES (?, ?, ?, ?)");
        $notification_stmt->execute(['Cancellation', 'Your reservation has been cancelled.', date('Y-m-d'), 'Sent']);
        $notification_id = $pdo->lastInsertId();

        $user_type_stmt = $pdo->prepare("INSERT INTO user_types (notification_id, customer_id) VALUES (?, ?)");
        $user_type_stmt->execute([$notification_id, $customer_id]);

        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid reservation or not allowed to cancel']);
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>
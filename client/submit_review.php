<?php
session_start();
require_once 'db_connection.php';

header('Content-Type: application/json');

if (!isset($_SESSION['customer_id']) || !isset($_POST['rental_id']) || !isset($_POST['rating']) || !isset($_POST['comment'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$customer_id = $_SESSION['customer_id'];
$rental_id = $_POST['rental_id'];
$rating = (int)$_POST['rating'];
$comment = trim($_POST['comment']);

if ($rating < 1 || $rating > 5 || empty($comment)) {
    echo json_encode(['success' => false, 'message' => 'Please provide a valid rating (1-5) and comment']);
    exit();
}

try {
    // Verify the reservation is Completed and belongs to the customer
    $stmt = $pdo->prepare("SELECT status FROM rentals WHERE rental_id = ? AND customer_id = ?");
    $stmt->execute([$rental_id, $customer_id]);
    $reservation = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($reservation && $reservation['status'] === 'Completed') {
        // Check if a review already exists
        $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE rental_id = ? AND customer_id = ?");
        $check_stmt->execute([$rental_id, $customer_id]);
        if ($check_stmt->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'message' => 'You have already reviewed this reservation']);
            exit();
        }

        // Insert the review
        $insert_stmt = $pdo->prepare("INSERT INTO reviews (rental_id, customer_id, rating, comment, review_date) VALUES (?, ?, ?, ?, ?)");
        $insert_stmt->execute([$rental_id, $customer_id, $rating, $comment, date('Y-m-d')]);

        // Add notification
        $notification_stmt = $pdo->prepare("INSERT INTO notifications (type, content, sent_date, status) VALUES (?, ?, ?, ?)");
        $notification_stmt->execute(['Review', 'Thank you for your review!', date('Y-m-d'), 'Sent']);
        $notification_id = $pdo->lastInsertId();

        $user_type_stmt = $pdo->prepare("INSERT INTO user_types (notification_id, customer_id) VALUES (?, ?)");
        $user_type_stmt->execute([$notification_id, $customer_id]);

        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid reservation or not completed']);
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>
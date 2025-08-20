<?php
session_start();
require_once 'db_connection.php';

header('Content-Type: application/json');

if (!isset($_SESSION['customer_id']) || !isset($_POST['rental_id']) || !isset($_POST['amount']) || !isset($_POST['method'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$customer_id = $_SESSION['customer_id'];
$rental_id = $_POST['rental_id'];
$amount = (float)$_POST['amount'];
$method = $_POST['method'];
$card_details = isset($_POST['card_details']) ? trim($_POST['card_details']) : '';

if ($amount <= 0 || !in_array($method, ['Credit Card', 'Bank Transfer', 'Cash'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid amount or payment method']);
    exit();
}

// Validate card details for non-Cash methods
if ($method !== 'Cash' && empty($card_details)) {
    echo json_encode(['success' => false, 'message' => 'Card details are required for this payment method']);
    exit();
}

try {
    // Verify the reservation belongs to the customer and is in Completed status
    $stmt = $pdo->prepare("SELECT status, total_price FROM rentals WHERE rental_id = ? AND customer_id = ?");
    $stmt->execute([$rental_id, $customer_id]);
    $reservation = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($reservation && $reservation['status'] === 'Completed') {
        // Check if the reservation is already paid
        $payment_check_stmt = $pdo->prepare("SELECT SUM(amount) as total_paid FROM payments WHERE rental_id = ? AND status = 'Completed'");
        $payment_check_stmt->execute([$rental_id]);
        $total_paid = (float)$payment_check_stmt->fetchColumn();

        if ($total_paid > 0) {
            echo json_encode(['success' => false, 'message' => 'Reservation is already paid']);
            exit();
        }

        // Validate the payment amount
        $total_price = $reservation['total_price'];
        if (abs($amount - $total_price) > 0.01) {
            echo json_encode(['success' => false, 'message' => 'Amount must be exactly ' . number_format($total_price, 2) . ' DZD']);
            exit();
        }

        // Insert the payment
        $payment_stmt = $pdo->prepare("
            INSERT INTO payments (rental_id, amount, method, payment_date, status)
            VALUES (?, ?, ?, ?, ?)
        ");
        $payment_stmt->execute([$rental_id, $amount, $method, date('Y-m-d'), 'Completed']);
        $payment_id = $pdo->lastInsertId();

        // Update or create invoice
        $invoice_check_stmt = $pdo->prepare("SELECT invoice_id FROM invoices WHERE rental_id = ?");
        $invoice_check_stmt->execute([$rental_id]);
        if ($invoice_check_stmt->fetchColumn()) {
            // Update existing invoice
            $invoice_stmt = $pdo->prepare("
                UPDATE invoices 
                SET total_amount = ?, taxes = ?, payment_id = ?, due_date = ?
                WHERE rental_id = ?
            ");
            $taxes = $amount * 0.1; // Example: 10% tax
            $invoice_stmt->execute([$amount, $taxes, $payment_id, date('Y-m-d'), $rental_id]);
        } else {
            // Create new invoice
            $invoice_stmt = $pdo->prepare("
                INSERT INTO invoices (rental_id, payment_id, total_amount, taxes, due_date)
                VALUES (?, ?, ?, ?, ?)
            ");
            $taxes = $amount * 0.1; // Example: 10% tax
            $invoice_stmt->execute([$rental_id, $payment_id, $amount, $taxes, date('Y-m-d')]);
        }

        // Add notification
        $notification_stmt = $pdo->prepare("
            INSERT INTO notifications (type, content, sent_date, status)
            VALUES (?, ?, ?, ?)
        ");
        $notification_stmt->execute(['Payment', 'Your payment of ' . $amount . ' DZD was successful.', date('Y-m-d'), 'Sent']);
        $notification_id = $pdo->lastInsertId();

        $user_type_stmt = $pdo->prepare("INSERT INTO user_types (notification_id, customer_id) VALUES (?, ?)");
        $user_type_stmt->execute([$notification_id, $customer_id]);

        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid reservation or not in Completed status']);
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>
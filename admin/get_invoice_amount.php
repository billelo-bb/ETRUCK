<?php
header('Content-Type: application/json');
require_once '../config/database.php';

$rental_id = filter_input(INPUT_GET, 'rental_id', FILTER_VALIDATE_INT);

if ($rental_id) {
    $sql = "SELECT total_amount FROM invoices WHERE rental_id = ? AND payment_id IS NULL";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $rental_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    if ($result) {
        echo json_encode(['total_amount' => $result['total_amount']]);
    } else {
        echo json_encode(['error' => 'No unpaid invoice found']);
    }
    $stmt->close();
} else {
    echo json_encode(['error' => 'Invalid rental ID']);
}
$conn->close();
?>
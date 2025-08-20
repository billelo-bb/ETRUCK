<?php
session_start();
require_once 'db_connection.php';

if (!isset($_GET['rental_id']) || !is_numeric($_GET['rental_id'])) {
    echo json_encode(['error' => 'Invalid rental ID']);
    exit;
}

$rental_id = intval($_GET['rental_id']);
$customer_id = $_SESSION['customer_id'] ?? null;

// التأكد أن الحجز يخص المستخدم الحالي
$stmt = $pdo->prepare("SELECT r.*, v.brand, v.model FROM rentals r JOIN vehicles v ON r.vehicle_id = v.vehicle_id WHERE r.rental_id = ? AND r.customer_id = ?");
$stmt->execute([$rental_id, $customer_id]);
$rental = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$rental) {
    echo json_encode(['error' => 'Rental not found or unauthorized']);
    exit;
}

$total_paid = $pdo->query("SELECT SUM(amount) FROM payments WHERE rental_id = $rental_id AND status = 'Completed'")->fetchColumn();

echo json_encode([
    'rental_id' => $rental['rental_id'],
    'status' => $rental['status'],
    'brand' => $rental['brand'],
    'model' => $rental['model'],
    'start_date' => $rental['start_date'],
    'end_date' => $rental['end_date'],
    'total_price' => $rental['total_price'],
    'paid' => $total_paid >= $rental['total_price']
]);
?>
<?php
session_start();
header('Content-Type: application/json');

require_once 'db_connection.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || !isset($_SESSION['customer_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$customer_id = $_SESSION['customer_id'];
$stmt = $pdo->prepare("SELECT status FROM customers WHERE customer_id = ?");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();

if ($customer['status'] !== 'Accepted') {
    echo json_encode(['success' => false, 'message' => 'Account not activated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['vehicle_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$vehicle_id = intval($_POST['vehicle_id']);

// Check if already favorited
$stmt = $pdo->prepare("SELECT favorite_id FROM favorites WHERE customer_id = ? AND vehicle_id = ?");
$stmt->execute([$customer_id, $vehicle_id]);
$favorite = $stmt->fetch();

if ($favorite) {
    // Remove from favorites
    $stmt = $pdo->prepare("DELETE FROM favorites WHERE customer_id = ? AND vehicle_id = ?");
    $stmt->execute([$customer_id, $vehicle_id]);
    echo json_encode(['success' => true, 'favorited' => false]);
} else {
    // Add to favorites
    $stmt = $pdo->prepare("INSERT INTO favorites (customer_id, vehicle_id, date_added) VALUES (?, ?, CURDATE())");
    $stmt->execute([$customer_id, $vehicle_id]);
    echo json_encode(['success' => true, 'favorited' => true]);
}
?>
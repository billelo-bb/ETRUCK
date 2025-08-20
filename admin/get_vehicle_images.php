<?php
header('Content-Type: application/json');
session_start();

$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    echo json_encode(['error' => 'Connection error']);
    exit;
}
$conn->set_charset("utf8mb4");

if (!isset($_GET['vehicle_id']) || !is_numeric($_GET['vehicle_id'])) {
    echo json_encode(['error' => 'Invalid vehicle ID']);
    exit;
}

$vehicle_id = (int)$_GET['vehicle_id'];
$sql = "SELECT image FROM vehicle_images WHERE vehicle_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $vehicle_id);
$stmt->execute();
$result = $stmt->get_result();

$images = [];
while ($row = $result->fetch_assoc()) {
    $images[] = $row['image'];
}

echo json_encode(['images' => $images]);

$stmt->close();
$conn->close();
?>
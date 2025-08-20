<?php
$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    die("Connection error: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($action == 'delete') {
    $payment_id = $_POST['payment_id'];

    $stmt = $conn->prepare("DELETE FROM payments WHERE payment_id = ?");
    $stmt->bind_param("i", $payment_id);

    if ($stmt->execute()) {
        header("Location: payment.php?message=Payment+deleted+successfully");
    } else {
        header("Location: payment.php?error=Failed+to+delete+payment");
    }
    $stmt->close();
}

$conn->close();
?>
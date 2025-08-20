<?php
header('Content-Type: application/json');
require_once 'db_connection.php';

$email = $_POST['email'] ?? '';
$username = $_POST['username'] ?? '';

if (!$email || !$username) {
    echo json_encode(['error' => 'Missing required fields']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['error' => 'Invalid email format']);
    exit;
}

if (strlen($username) < 3) {
    echo json_encode(['error' => 'Username must be at least 3 characters']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM owners WHERE email = ?");
    $stmt->execute([$email]);
    $emailExists = $stmt->fetchColumn() > 0;

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM owners WHERE username = ?");
    $stmt->execute([$username]);
    $usernameExists = $stmt->fetchColumn() > 0;

    echo json_encode([
        'emailAvailable' => !$emailExists,
        'usernameAvailable' => !$usernameExists
    ]);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error']);
}
?>
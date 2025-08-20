<?php
header('Content-Type: application/json');

require_once 'db_connection.php';

$response = [
    'emailAvailable' => true,
    'usernameAvailable' => true,
    'error' => null
];

try {
    // Check email if provided
    if (isset($_POST['email']) && !empty($_POST['email'])) {
        $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $response['emailAvailable'] = false;
            $response['error'] = 'Invalid email format';
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE email = ?');
            $stmt->execute([$email]);
            $response['emailAvailable'] = $stmt->fetchColumn() == 0;
        }
    }

    // Check username if provided
    if (isset($_POST['username']) && !empty($_POST['username'])) {
        $username = filter_var(trim($_POST['username']), FILTER_SANITIZE_STRING);
        if (strlen($username) < 3) {
            $response['usernameAvailable'] = false;
            $response['error'] = 'Username must be at least 3 characters';
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE username = ?');
            $stmt->execute([$username]);
            $response['usernameAvailable'] = $stmt->fetchColumn() == 0;
        }
    }

} catch (PDOException $e) {
    $response['emailAvailable'] = false;
    $response['usernameAvailable'] = false;
    $response['error'] = 'Database error: ' . $e->getMessage();
}

echo json_encode($response);
exit;
?>
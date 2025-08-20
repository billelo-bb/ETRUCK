<?php
session_start();

$isLoggedIn = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;

require_once 'db_connection.php';

if ($isLoggedIn) {
    if (!isset($_SESSION['customer_id']) || !is_numeric($_SESSION['customer_id'])) {
        session_unset();
        session_destroy();
        header("Location: login.php");
        exit();
    }
    $customer_id = $_SESSION['customer_id'];
    $stmt = $pdo->prepare("SELECT status FROM customers WHERE customer_id = ?");
    $stmt->execute([$customer_id]);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$customer || $customer['status'] !== 'Blocked') {
        header("Location: index.php");
        exit();
    }
} else {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-TRUCK | Account Blocked</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style/style.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background: #f3f4f6;
        }
        .blocked-container {
            text-align: center;
            background: #ffffff;
            padding: 2rem;
            border-radius: 0.5rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            max-width: 400px;
            width: 90%;
        }
        .blocked-container h1 {
            font-size: 1.5rem;
            color: #1f2937;
            margin-bottom: 1rem;
        }
        .blocked-container p {
            color: #4b5563;
            margin-bottom: 1.5rem;
        }
        .blocked-container a {
            display: inline-block;
            background: #1e40af;
            color: #ffffff;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            font-weight: 500;
            text-decoration: none;
            transition: background 0.2s ease;
        }
        .blocked-container a:hover {
            background: #1e3a8a;
        }
    </style>
</head>
<body>
    <div class="blocked-container">
        <h1>Your Account is Blocked</h1>
        <p>Your account has been blocked. Please contact support for more information.</p>
        <a href="mailto:support@etruck.com">Contact Support</a>
        <a href="logout.php" class="mt-4">Log Out</a>
    </div>
</body>
</html>
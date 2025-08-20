<?php
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "memoirebd");
if ($conn->connect_error) {
    die("Connection error: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// Verify CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['error'] = "Invalid CSRF token.";
    header("Location: settings.php");
    exit();
}

// Process form submission
$site_name = trim($_POST['site_name']);
$default_currency = trim($_POST['default_currency']);
$notifications_enabled = isset($_POST['notifications_enabled']) ? '1' : '0';

$errors = [];

if (strlen($site_name) < 3) {
    $errors[] = "Site name must be at least 3 characters long.";
}
if (strlen($default_currency) !== 3) {
    $errors[] = "Default currency must be a 3-letter code (e.g., DZD, USD).";
}

if (empty($errors)) {
    // Update settings
    $updates = [
        'site_name' => $site_name,
        'default_currency' => $default_currency,
        'notifications_enabled' => $notifications_enabled
    ];

    $success = true;
    foreach ($updates as $key => $value) {
        $stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
        $stmt->bind_param("ss", $value, $key);
        if (!$stmt->execute()) {
            $success = false;
        }
        $stmt->close();
    }

    if ($success) {
        $_SESSION['success'] = "Settings updated successfully.";
    } else {
        $_SESSION['error'] = "Failed to update settings.";
    }
} else {
    $_SESSION['error'] = implode(" ", $errors);
}

header("Location: settings.php");
exit();
?>
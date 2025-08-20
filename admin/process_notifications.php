<?php
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    die("Connection error: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// Verify CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['error'] = "Invalid CSRF token.";
    header("Location: notifications.php");
    exit();
}

$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($action === 'add') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $sent_date = $_POST['sent_date'] ?? '';
    $status = $_POST['status'] ?? '';
    $recipient_type = $_POST['recipient_type'] ?? 'none';
    $recipient_id = filter_input(INPUT_POST, 'recipient_id', FILTER_VALIDATE_INT) ?: null;

    // Server-side validation
    $today = new DateTime();
    $sent_date_obj = DateTime::createFromFormat('Y-m-d\TH:i', $sent_date);
    if (!$title || !$content || !$sent_date || !$status) {
        $_SESSION['error'] = "All fields are required.";
    } elseif (strlen($content) < 5) {
        $_SESSION['error'] = "Content must be at least 5 characters long.";
    } elseif (!$sent_date_obj || $sent_date_obj > $today) {
        $_SESSION['error'] = "Sent date cannot be in the future.";
    } elseif (!in_array($status, ['pending', 'sent', 'delivered', 'failed'])) {
        $_SESSION['error'] = "Invalid status value.";
    } elseif ($recipient_type !== 'none' && !$recipient_id) {
        $_SESSION['error'] = "Recipient ID is required for selected recipient type.";
    } else {
        // Insert notification
        $stmt = $conn->prepare("INSERT INTO notifications (title, content, sent_date, status, admin_id, delivery_type, type) VALUES (?, ?, ?, ?, 1, 'in_app', 'info')");
        $stmt->bind_param("ssss", $title, $content, $sent_date, $status);
        
        if ($stmt->execute()) {
            $notification_id = $conn->insert_id;

            // Insert recipient into user_types if specified
            if ($recipient_type !== 'none' && $recipient_id) {
                $column = $recipient_type . '_id';
                $stmt = $conn->prepare("INSERT INTO user_types (notification_id, $column) VALUES (?, ?)");
                $stmt->bind_param("ii", $notification_id, $recipient_id);
                if (!$stmt->execute()) {
                    $_SESSION['error'] = "Failed to assign recipient.";
                }
                $stmt->close();
            }

            $_SESSION['success'] = "Notification added successfully.";
        } else {
            $_SESSION['error'] = "Failed to add notification.";
        }
        $stmt->close();
    }
} elseif ($action === 'edit') {
    $idNotification = filter_input(INPUT_POST, 'idNotification', FILTER_VALIDATE_INT);
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $sent_date = $_POST['sent_date'] ?? '';
    $status = $_POST['status'] ?? '';
    $recipient_type = $_POST['recipient_type'] ?? 'none';
    $recipient_id = filter_input(INPUT_POST, 'recipient_id', FILTER_VALIDATE_INT) ?: null;

    // Server-side validation
    $today = new DateTime();
    $sent_date_obj = DateTime::createFromFormat('Y-m-d\TH:i', $sent_date);
    if (!$idNotification) {
        $_SESSION['error'] = "Invalid notification ID.";
    } elseif (!$title || !$content || !$sent_date || !$status) {
        $_SESSION['error'] = "All fields are required.";
    } elseif (strlen($content) < 5) {
        $_SESSION['error'] = "Content must be at least 5 characters long.";
    } elseif (!$sent_date_obj || $sent_date_obj > $today) {
        $_SESSION['error'] = "Sent date cannot be in the future.";
    } elseif (!in_array($status, ['pending', 'sent', 'delivered', 'failed'])) {
        $_SESSION['error'] = "Invalid status value.";
    } elseif ($recipient_type !== 'none' && !$recipient_id) {
        $_SESSION['error'] = "Recipient ID is required for selected recipient type.";
    } else {
        // Update notification
        $stmt = $conn->prepare("UPDATE notifications SET title = ?, content = ?, sent_date = ?, status = ? WHERE notification_id = ?");
        $stmt->bind_param("ssssi", $title, $content, $sent_date, $status, $idNotification);
        
        if ($stmt->execute()) {
            // Update recipient in user_types
            $stmt = $conn->prepare("DELETE FROM user_types WHERE notification_id = ?");
            $stmt->bind_param("i", $idNotification);
            $stmt->execute();
            $stmt->close();

            if ($recipient_type !== 'none' && $recipient_id) {
                $column = $recipient_type . '_id';
                $stmt = $conn->prepare("INSERT INTO user_types (notification_id, $column) VALUES (?, ?)");
                $stmt->bind_param("ii", $idNotification, $recipient_id);
                if (!$stmt->execute()) {
                    $_SESSION['error'] = "Failed to update recipient.";
                }
                $stmt->close();
            }

            $_SESSION['success'] = "Notification updated successfully.";
        } else {
            $_SESSION['error'] = "Failed to update notification.";
        }
        $stmt->close();
    }
} elseif ($action === 'delete') {
    $idNotification = filter_input(INPUT_POST, 'idNotification', FILTER_VALIDATE_INT);
    
    if ($idNotification) {
        $stmt = $conn->prepare("DELETE FROM notifications WHERE notification_id = ?");
        $stmt->bind_param("i", $idNotification);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Notification deleted successfully.";
        } else {
            $_SESSION['error'] = "Failed to delete notification.";
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = "Invalid notification ID.";
    }
}

header("Location: notifications.php");
exit();
?>
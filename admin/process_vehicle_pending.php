<?php
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    error_log("Process DB Connection Error: " . $conn->connect_error);
    $_SESSION['error'] = "Connection error: " . $conn->connect_error;
    header("Location: Vehicles.php");
    exit;
}
$conn->set_charset("utf8mb4");

// Validate CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['error'] = "Invalid CSRF token.";
    header("Location: Vehicles.php");
    exit;
}

// Handle vehicle acceptance
if (isset($_POST['action']) && $_POST['action'] === 'accept_vehicle') {
    $vehicle_id = (int)$_POST['vehicle_id'];
    
    // Check if vehicle exists and is pending
    $check_sql = "SELECT owner_id, brand, model FROM vehicles WHERE vehicle_id = ? AND verification_status = 'Pending'";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $vehicle_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows === 0) {
        $_SESSION['error'] = "Vehicle not found or not pending.";
        $check_stmt->close();
        header("Location: Vehicles.php");
        exit;
    }
    
    $vehicle = $check_result->fetch_assoc();
    $owner_id = $vehicle['owner_id'];
    $brand = $vehicle['brand'];
    $model = $vehicle['model'];
    $check_stmt->close();
    
    // Update verification status to Verified
    $sql = "UPDATE vehicles SET verification_status = 'Verified' WHERE vehicle_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $vehicle_id);
    
    if ($stmt->execute()) {
        // Create notification for owner
        $sql = "INSERT INTO notifications (title, content, delivery_type, sent_date, status, admin_id, type)
                VALUES (?, ?, 'in_app', NOW(), 'pending', 1, 'Vehicle Status Update')";
        $notify_stmt = $conn->prepare($sql);
        $title = "Vehicle Approved";
        $content = "Your vehicle ($brand $model) has been approved.";
        $notify_stmt->bind_param("ss", $title, $content);
        $notify_stmt->execute();
        $notification_id = $conn->insert_id;
        $notify_stmt->close();
        
        $sql = "INSERT INTO user_types (notification_id, owner_id) VALUES (?, ?)";
        $user_stmt = $conn->prepare($sql);
        $user_stmt->bind_param("ii", $notification_id, $owner_id);
        $user_stmt->execute();
        $user_stmt->close();
        
        $_SESSION['success'] = "Vehicle approved successfully.";
    } else {
        $_SESSION['error'] = "Failed to approve vehicle: " . $stmt->error;
    }
    $stmt->close();
    header("Location: Vehicles.php");
    exit;
}

// Handle vehicle rejection
if (isset($_POST['action']) && $_POST['action'] === 'reject_vehicle') {
    $vehicle_id = (int)$_POST['vehicle_id'];
    
    // Check if vehicle exists and is pending
    $check_sql = "SELECT owner_id, brand, model, vehicle_document, insurance_document FROM vehicles WHERE vehicle_id = ? AND verification_status = 'Pending'";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $vehicle_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows === 0) {
        $_SESSION['error'] = "Vehicle not found or not pending.";
        $check_stmt->close();
        header("Location: Vehicles.php");
        exit;
    }
    
    $vehicle = $check_result->fetch_assoc();
    $owner_id = $vehicle['owner_id'];
    $brand = $vehicle['brand'];
    $model = $vehicle['model'];
    $vehicle_document = $vehicle['vehicle_document'];
    $insurance_document = $vehicle['insurance_document'];
    $check_stmt->close();
    
    // Delete associated images
    $image_sql = "SELECT image FROM vehicle_images WHERE vehicle_id = ?";
    $image_stmt = $conn->prepare($image_sql);
    $image_stmt->bind_param("i", $vehicle_id);
    $image_stmt->execute();
    $image_result = $image_stmt->get_result();
    while ($image = $image_result->fetch_assoc()) {
        if (file_exists($image['image'])) {
            unlink($image['image']);
        }
    }
    $image_stmt->close();
    
    // Delete vehicle images from database
    $delete_image_sql = "DELETE FROM vehicle_images WHERE vehicle_id = ?";
    $delete_image_stmt = $conn->prepare($delete_image_sql);
    $delete_image_stmt->bind_param("i", $vehicle_id);
    $delete_image_stmt->execute();
    $delete_image_stmt->close();
    
    // Delete vehicle and associated documents
    if ($vehicle_document && file_exists($vehicle_document)) {
        unlink($vehicle_document);
    }
    if ($insurance_document && file_exists($insurance_document)) {
        unlink($insurance_document);
    }
    
    $sql = "DELETE FROM vehicles WHERE vehicle_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $vehicle_id);
    
    if ($stmt->execute()) {
        // Create notification for owner
        $sql = "INSERT INTO notifications (title, content, delivery_type, sent_date, status, admin_id, type)
                VALUES (?, ?, 'in_app', NOW(), 'pending', 1, 'Vehicle Status Update')";
        $notify_stmt = $conn->prepare($sql);
        $title = "Vehicle Rejected";
        $content = "Your vehicle ($brand $model) has been rejected.";
        $notify_stmt->bind_param("ss", $title, $content);
        $notify_stmt->execute();
        $notification_id = $conn->insert_id;
        $notify_stmt->close();
        
        $sql = "INSERT INTO user_types (notification_id, owner_id) VALUES (?, ?)";
        $user_stmt = $conn->prepare($sql);
        $user_stmt->bind_param("ii", $notification_id, $owner_id);
        $user_stmt->execute();
        $user_stmt->close();
        
        $_SESSION['success'] = "Vehicle rejected and deleted successfully.";
    } else {
        $_SESSION['error'] = "Failed to reject vehicle: " . $stmt->error;
    }
    $stmt->close();
    header("Location: Vehicles.php");
    exit;
}

// Invalid action
$_SESSION['error'] = "Invalid action.";
header("Location: Vehicles.php");
exit;
?>
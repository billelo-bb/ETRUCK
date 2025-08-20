<?php
// Database connection
$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    die("Connection error: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// Initialize alert variables
$alert_message = "";
$alert_class = "";

$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($action === 'add') {
    $vehicle_id = filter_input(INPUT_POST, 'vehicle_id', FILTER_VALIDATE_INT);
    $customer_id = filter_input(INPUT_POST, 'customer_id', FILTER_VALIDATE_INT);
    $driver_id = filter_input(INPUT_POST, 'driver_id', FILTER_VALIDATE_INT) ?: null;
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $status = $_POST['status'];
    $total_price = filter_input(INPUT_POST, 'total_price', FILTER_VALIDATE_FLOAT);
    $completed_by = null; // Adjust based on your needs

    if ($vehicle_id && $customer_id && $start_date && $end_date && $status && $total_price !== false) {
        // Check vehicle availability
        $check_sql = "SELECT rental_id FROM rentals 
                      WHERE vehicle_id = ? 
                      AND ((start_date <= ? AND end_date >= ?) OR (start_date <= ? AND end_date >= ?))
                      AND status NOT IN ('Cancelled', 'Declined')";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("issss", $vehicle_id, $end_date, $start_date, $start_date, $end_date);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $alert_message = "Vehicle is not available for the selected dates.";
            $alert_class = "error";
        } else {
            $stmt = $conn->prepare("INSERT INTO rentals (vehicle_id, customer_id, driver_id, start_date, end_date, status, total_price, completed_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iiisssds", $vehicle_id, $customer_id, $driver_id, $start_date, $end_date, $status, $total_price, $completed_by);

            if ($stmt->execute()) {
                $alert_message = "Rental added successfully.";
                $alert_class = "success";
            } else {
                $alert_message = "Failed to add rental.";
                $alert_class = "error";
            }
            $stmt->close();
        }
        $check_stmt->close();
    } else {
        $alert_message = "Invalid input data.";
        $alert_class = "error";
    }
} elseif ($action === 'edit') {
    $rental_id = filter_input(INPUT_POST, 'rental_id', FILTER_VALIDATE_INT);
    $vehicle_id = filter_input(INPUT_POST, 'vehicle_id', FILTER_VALIDATE_INT);
    $customer_id = filter_input(INPUT_POST, 'customer_id', FILTER_VALIDATE_INT);
    $driver_id = filter_input(INPUT_POST, 'driver_id', FILTER_VALIDATE_INT) ?: null;
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $status = $_POST['status'];
    $total_price = filter_input(INPUT_POST, 'total_price', FILTER_VALIDATE_FLOAT);

    if ($rental_id && $vehicle_id && $customer_id && $start_date && $end_date && $status && $total_price !== false) {
        // Check vehicle availability, excluding current rental
        $check_sql = "SELECT rental_id FROM rentals 
                      WHERE vehicle_id = ? 
                      AND ((start_date <= ? AND end_date >= ?) OR (start_date <= ? AND end_date >= ?))
                      AND status NOT IN ('Cancelled', 'Declined')
                      AND rental_id != ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("issssi", $vehicle_id, $end_date, $start_date, $start_date, $end_date, $rental_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $alert_message = "Vehicle is not available for the selected dates.";
            $alert_class = "error";
        } else {
            $stmt = $conn->prepare("UPDATE rentals SET vehicle_id = ?, customer_id = ?, driver_id = ?, start_date = ?, end_date = ?, status = ?, total_price = ? WHERE rental_id = ?");
            $stmt->bind_param("iiisssdi", $vehicle_id, $customer_id, $driver_id, $start_date, $end_date, $status, $total_price, $rental_id);

            if ($stmt->execute()) {
                $alert_message = "Rental updated successfully.";
                $alert_class = "success";
            } else {
                $alert_message = "Failed to update rental.";
                $alert_class = "error";
            }
            $stmt->close();
        }
        $check_stmt->close();
    } else {
        $alert_message = "Invalid input data.";
        $alert_class = "error";
    }
} elseif ($action === 'delete') {
    $rental_id = filter_input(INPUT_POST, 'rental_id', FILTER_VALIDATE_INT);

    if ($rental_id) {
        // Delete associated payments
        $payment_stmt = $conn->prepare("DELETE FROM payments WHERE rental_id = ?");
        $payment_stmt->bind_param("i", $rental_id);
        $payment_stmt->execute();
        $payment_stmt->close();

        // Delete rental
        $stmt = $conn->prepare("DELETE FROM rentals WHERE rental_id = ?");
        $stmt->bind_param("i", $rental_id);

        if ($stmt->execute()) {
            $alert_message = "Rental deleted successfully.";
            $alert_class = "success";
        } else {
            $alert_message = "Failed to delete rental.";
            $alert_class = "error";
        }
        $stmt->close();
    } else {
        $alert_message = "Invalid rental ID.";
        $alert_class = "error";
    }
} elseif ($action === 'block') {
    // Block customer
    $customer_id = filter_input(INPUT_POST, 'customer_id', FILTER_VALIDATE_INT);

    if ($customer_id) {
        $sql = "UPDATE customers SET status = 'Blocked' WHERE customer_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $customer_id);

        if ($stmt->execute()) {
            $alert_message = "Customer blocked successfully!";
            $alert_class = "success";
        } else {
            $alert_message = "Error blocking customer: " . $conn->error;
            $alert_class = "error";
        }
        $stmt->close();
    } else {
        $alert_message = "Invalid customer ID.";
        $alert_class = "error";
    }
} else {
    $alert_message = "Invalid action.";
    $alert_class = "error";
}

// Redirect with alert parameters
if (!empty($alert_message)) {
    header("Location: reservations.php?alert_message=" . urlencode($alert_message) . "&alert_class=" . urlencode($alert_class));
    exit();
}

$conn->close();
?>
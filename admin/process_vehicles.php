<?php
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    $_SESSION['error'] = "Connection error: " . $conn->connect_error;
    header("Location: Vehicles.php");
    exit;
}
$conn->set_charset("utf8mb4");

// Ensure CSRF token is valid
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['error'] = "Invalid CSRF token.";
    header("Location: Vehicles.php");
    exit;
}

// Handle actions
$action = $_POST['action'] ?? '';

if ($action === 'add') {
    // Validate required fields
    $required_fields = ['brand', 'model', 'year', 'license_plate', 'type', 'owner_id', 'daily_rate', 'location', 'available_without_driver'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || empty(trim($_POST[$field]))) {
            $_SESSION['error'] = "All required fields must be filled.";
            header("Location: Vehicles.php");
            exit;
        }
    }

    // Assign form data
    $brand = trim($_POST['brand']);
    $model = trim($_POST['model']);
    $year = (int)$_POST['year'];
    $license_plate = trim($_POST['license_plate']);
    $type = trim($_POST['type']);
    $owner_id = (int)$_POST['owner_id'];
    $color = isset($_POST['color']) && !empty(trim($_POST['color'])) ? trim($_POST['color']) : null;
    $status = isset($_POST['status']) && !empty(trim($_POST['status'])) ? trim($_POST['status']) : 'Available';
    $description = isset($_POST['description']) && !empty(trim($_POST['description'])) ? trim($_POST['description']) : null;
    $available_without_driver = (int)$_POST['available_without_driver'];
    $daily_rate = (float)$_POST['daily_rate'];
    $weight = isset($_POST['weight']) && !empty(trim($_POST['weight'])) ? (float)$_POST['weight'] : null;
    $location = trim($_POST['location']);

    // Validate three images
    if (!isset($_FILES['vehicle_images']) || empty($_FILES['vehicle_images']['name'][0]) || count(array_filter($_FILES['vehicle_images']['name'])) !== 3) {
        $_SESSION['error'] = "Exactly 3 vehicle images are required.";
        header("Location: Vehicles.php");
        exit;
    }

    // Validate image files
    $allowed_image_ext = ['jpg', 'jpeg', 'png'];
    $image_paths = [];
    foreach ($_FILES['vehicle_images']['tmp_name'] as $index => $tmp_name) {
        if ($_FILES['vehicle_images']['error'][$index] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['vehicle_images']['name'][$index], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed_image_ext)) {
                $_SESSION['error'] = "Vehicle images must be JPG, JPEG, or PNG.";
                header("Location: Vehicles.php");
                exit;
            }
            if ($_FILES['vehicle_images']['size'][$index] > 2 * 1024 * 1024) {
                $_SESSION['error'] = "Each vehicle image must not exceed 2MB.";
                header("Location: Vehicles.php");
                exit;
            }
            // Generate unique filename
            $filename = 'vehicle_img_' . time() . '_' . $index . '.' . $ext;
            $destination = '../Uploads/vehicule/' . $filename;
            if (move_uploaded_file($tmp_name, $destination)) {
                $image_paths[] = $destination;
            } else {
                $_SESSION['error'] = "Failed to upload vehicle image.";
                header("Location: Vehicles.php");
                exit;
            }
        } else {
            $_SESSION['error'] = "Error uploading vehicle image.";
            header("Location: Vehicles.php");
            exit;
        }
    }

    // Handle vehicle document
    $vehicle_document = null;
    if (isset($_FILES['vehicle_document']) && $_FILES['vehicle_document']['error'] === UPLOAD_ERR_OK) {
        if ($_FILES['vehicle_document']['size'] > 5 * 1024 * 1024) {
            $_SESSION['error'] = "Vehicle document must not exceed 5MB.";
            header("Location: Vehicles.php");
            exit;
        }
        $ext = strtolower(pathinfo($_FILES['vehicle_document']['name'], PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            $_SESSION['error'] = "Vehicle document must be a PDF.";
            header("Location: Vehicles.php");
            exit;
        }
        $filename = 'vehicle_doc_' . time() . '.' . $ext;
        $destination = '../Uploads/vehicule/' . $filename;
        if (move_uploaded_file($_FILES['vehicle_document']['tmp_name'], $destination)) {
            $vehicle_document = $destination;
        } else {
            $_SESSION['error'] = "Failed to upload vehicle document.";
            header("Location: Vehicles.php");
            exit;
        }
    }

    // Handle insurance document
    $insurance_document = null;
    if (isset($_FILES['insurance_document']) && $_FILES['insurance_document']['error'] === UPLOAD_ERR_OK) {
        if ($_FILES['insurance_document']['size'] > 5 * 1024 * 1024) {
            $_SESSION['error'] = "Insurance document must not exceed 5MB.";
            header("Location: Vehicles.php");
            exit;
        }
        $ext = strtolower(pathinfo($_FILES['insurance_document']['name'], PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            $_SESSION['error'] = "Insurance document must be a PDF.";
            header("Location: Vehicles.php");
            exit;
        }
        $filename = 'insurance_doc_' . time() . '.' . $ext;
        $destination = '../Uploads/vehicule/' . $filename;
        if (move_uploaded_file($_FILES['insurance_document']['tmp_name'], $destination)) {
            $insurance_document = $destination;
        } else {
            $_SESSION['error'] = "Failed to upload insurance document.";
            header("Location: Vehicles.php");
            exit;
        }
    }

    // Insert vehicle into database
    $sql = "INSERT INTO vehicles (brand, model, year, license_plate, type, owner_id, color, status, description, available_without_driver, vehicle_document, insurance_document, location, daily_rate, weight) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $_SESSION['error'] = "Database error: " . $conn->error;
        header("Location: Vehicles.php");
        exit;
    }

    // Bind parameters (15 parameters)
    $stmt->bind_param(
        "ssississsdssidd",
        $brand,
        $model,
        $year,
        $license_plate,
        $type,
        $owner_id,
        $color,
        $status,
        $description,
        $available_without_driver,
        $vehicle_document,
        $insurance_document,
        $location,
        $daily_rate,
        $weight
    );

    if ($stmt->execute()) {
        $vehicle_id = $conn->insert_id;

        // Insert images into vehicle_images table
        $image_sql = "INSERT INTO vehicle_images (vehicle_id, image, is_primary) VALUES (?, ?, ?)";
        $image_stmt = $conn->prepare($image_sql);
        if (!$image_stmt) {
            $_SESSION['error'] = "Database error: " . $conn->error;
            header("Location: Vehicles.php");
            exit;
        }

        foreach ($image_paths as $index => $image_path) {
            $is_primary = $index === 0 ? 1 : 0; // Set first image as primary
            $image_stmt->bind_param("isi", $vehicle_id, $image_path, $is_primary);
            if (!$image_stmt->execute()) {
                $_SESSION['error'] = "Failed to save vehicle image to database.";
                header("Location: Vehicles.php");
                exit;
            }
        }
        $image_stmt->close();

        $_SESSION['success'] = "Vehicle added successfully.";
    } else {
        $_SESSION['error'] = "Failed to add vehicle: " . $stmt->error;
    }

    $stmt->close();
    header("Location: Vehicles.php");
    exit;
}

if ($action === 'edit') {
    // Validate required fields
    $required_fields = ['vehicle_id', 'brand', 'model', 'year', 'license_plate', 'type', 'owner_id', 'daily_rate', 'location', 'available_without_driver'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || empty(trim($_POST[$field]))) {
            $_SESSION['error'] = "All required fields must be filled.";
            header("Location: Vehicles.php");
            exit;
        }
    }

    // Assign form data
    $vehicle_id = (int)$_POST['vehicle_id'];
    $brand = trim($_POST['brand']);
    $model = trim($_POST['model']);
    $year = (int)$_POST['year'];
    $license_plate = trim($_POST['license_plate']);
    $type = trim($_POST['type']);
    $owner_id = (int)$_POST['owner_id'];
    $color = isset($_POST['color']) && !empty(trim($_POST['color'])) ? trim($_POST['color']) : null;
    $status = isset($_POST['status']) && !empty(trim($_POST['status'])) ? trim($_POST['status']) : 'Available';
    $description = isset($_POST['description']) && !empty(trim($_POST['description'])) ? trim($_POST['description']) : null;
    $available_without_driver = (int)$_POST['available_without_driver'];
    $daily_rate = (float)$_POST['daily_rate'];
    $weight = isset($_POST['weight']) && !empty(trim($_POST['weight'])) ? (float)$_POST['weight'] : null;
    $location = trim($_POST['location']);

    // Check if vehicle exists and retrieve existing documents
    $check_sql = "SELECT vehicle_id, vehicle_document, insurance_document FROM vehicles WHERE vehicle_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $vehicle_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    if ($check_result->num_rows === 0) {
        $_SESSION['error'] = "Vehicle not found.";
        $check_stmt->close();
        header("Location: Vehicles.php");
        exit;
    }
    $existing_vehicle = $check_result->fetch_assoc();
    $old_vehicle_document = $existing_vehicle['vehicle_document'];
    $old_insurance_document = $existing_vehicle['insurance_document'];
    $check_stmt->close();

    // Check if new images are uploaded
    $image_paths = [];
    if (isset($_FILES['vehicle_images']) && !empty($_FILES['vehicle_images']['name'][0])) {
        if (count(array_filter($_FILES['vehicle_images']['name'])) !== 3) {
            $_SESSION['error'] = "Exactly 3 vehicle images are required when updating images.";
            header("Location: Vehicles.php");
            exit;
        }

        // Validate image files
        $allowed_image_ext = ['jpg', 'jpeg', 'png'];
        foreach ($_FILES['vehicle_images']['tmp_name'] as $index => $tmp_name) {
            if ($_FILES['vehicle_images']['error'][$index] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['vehicle_images']['name'][$index], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed_image_ext)) {
                    $_SESSION['error'] = "Vehicle images must be JPG, JPEG, or PNG.";
                    header("Location: Vehicles.php");
                    exit;
                }
                if ($_FILES['vehicle_images']['size'][$index] > 2 * 1024 * 1024) {
                    $_SESSION['error'] = "Each vehicle image must not exceed 2MB.";
                    header("Location: Vehicles.php");
                    exit;
                }
                // Generate unique filename
                $filename = 'vehicle_img_' . time() . '_' . $index . '.' . $ext;
                $destination = '../Uploads/vehicule/' . $filename;
                if (move_uploaded_file($tmp_name, $destination)) {
                    $image_paths[] = $destination;
                } else {
                    $_SESSION['error'] = "Failed to upload vehicle image.";
                    header("Location: Vehicles.php");
                    exit;
                }
            } else {
                $_SESSION['error'] = "Error uploading vehicle image.";
                header("Location: Vehicles.php");
                exit;
            }
        }
    }

    // Handle vehicle document
    $vehicle_document = $old_vehicle_document;
    $new_vehicle_document = null;
    if (isset($_FILES['vehicle_document']) && $_FILES['vehicle_document']['error'] === UPLOAD_ERR_OK) {
        if ($_FILES['vehicle_document']['size'] > 5 * 1024 * 1024) {
            $_SESSION['error'] = "Vehicle document must not exceed 5MB.";
            header("Location: Vehicles.php");
            exit;
        }
        $ext = strtolower(pathinfo($_FILES['vehicle_document']['name'], PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            $_SESSION['error'] = "Vehicle document must be a PDF.";
            header("Location: Vehicles.php");
            exit;
        }
        $filename = 'vehicle_doc_' . time() . '.' . $ext;
        $destination = '../Uploads/vehicule/' . $filename;
        if (move_uploaded_file($_FILES['vehicle_document']['tmp_name'], $destination)) {
            $new_vehicle_document = $destination;
            $vehicle_document = $new_vehicle_document;
        } else {
            $_SESSION['error'] = "Failed to upload vehicle document.";
            header("Location: Vehicles.php");
            exit;
        }
    }

    // Handle insurance document
    $insurance_document = $old_insurance_document;
    $new_insurance_document = null;
    if (isset($_FILES['insurance_document']) && $_FILES['insurance_document']['error'] === UPLOAD_ERR_OK) {
        if ($_FILES['insurance_document']['size'] > 5 * 1024 * 1024) {
            $_SESSION['error'] = "Insurance document must not exceed 5MB.";
            header("Location: Vehicles.php");
            exit;
        }
        $ext = strtolower(pathinfo($_FILES['insurance_document']['name'], PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            $_SESSION['error'] = "Insurance document must be a PDF.";
            header("Location: Vehicles.php");
            exit;
        }
        $filename = 'insurance_doc_' . time() . '.' . $ext;
        $destination = '../Uploads/vehicule/' . $filename;
        if (move_uploaded_file($_FILES['insurance_document']['tmp_name'], $destination)) {
            $new_insurance_document = $destination;
            $insurance_document = $new_insurance_document;
        } else {
            $_SESSION['error'] = "Failed to upload insurance document.";
            header("Location: Vehicles.php");
            exit;
        }
    }

    // Update vehicle in database
    $sql = "UPDATE vehicles SET brand = ?, model = ?, year = ?, license_plate = ?, type = ?, owner_id = ?, color = ?, status = ?, description = ?, available_without_driver = ?, daily_rate = ?, weight = ?, location = ?, vehicle_document = ?, insurance_document = ? WHERE vehicle_id = ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $_SESSION['error'] = "Database error: " . $conn->error;
        header("Location: Vehicles.php");
        exit;
    }

    // Log parameters for debugging
    $params = [
        $brand,
        $model,
        $year,
        $license_plate,
        $type,
        $owner_id,
        $color,
        $status,
        $description,
        $available_without_driver,
        $daily_rate,
        $weight,
        $location,
        $vehicle_document,
        $insurance_document,
        $vehicle_id
    ];
    error_log("Edit action - Types: ssississsdiddssi, Params count: " . count($params) . ", Params: " . json_encode(array_map(function($v) { return is_null($v) ? 'NULL' : $v; }, $params)));

    // Bind parameters (16 parameters)
    $stmt->bind_param(
        "ssississsdiddssi",
        $brand,
        $model,
        $year,
        $license_plate,
        $type,
        $owner_id,
        $color,
        $status,
        $description,
        $available_without_driver,
        $daily_rate,
        $weight,
        $location,
        $vehicle_document,
        $insurance_document,
        $vehicle_id
    );

    if ($stmt->execute()) {
        // Delete old documents if new ones were uploaded
        if ($new_vehicle_document && $old_vehicle_document && file_exists($old_vehicle_document)) {
            unlink($old_vehicle_document);
        }
        if ($new_insurance_document && $old_insurance_document && file_exists($old_insurance_document)) {
            unlink($old_insurance_document);
        }

        // Update images if new ones were uploaded
        if (!empty($image_paths)) {
            // Delete existing images
            $delete_sql = "SELECT image FROM vehicle_images WHERE vehicle_id = ?";
            $delete_stmt = $conn->prepare($delete_sql);
            $delete_stmt->bind_param("i", $vehicle_id);
            $delete_stmt->execute();
            $result = $delete_stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                if (file_exists($row['image'])) {
                    unlink($row['image']);
                }
            }
            $delete_stmt->close();

            $delete_sql = "DELETE FROM vehicle_images WHERE vehicle_id = ?";
            $delete_stmt = $conn->prepare($delete_sql);
            $delete_stmt->bind_param("i", $vehicle_id);
            $delete_stmt->execute();
            $delete_stmt->close();

            // Insert new images
            $image_sql = "INSERT INTO vehicle_images (vehicle_id, image, is_primary) VALUES (?, ?, ?)";
            $image_stmt = $conn->prepare($image_sql);
            if (!$image_stmt) {
                $_SESSION['error'] = "Database error: " . $conn->error;
                header("Location: Vehicles.php");
                exit;
            }
            foreach ($image_paths as $index => $image_path) {
                $is_primary = $index === 0 ? 1 : 0;
                $image_stmt->bind_param("isi", $vehicle_id, $image_path, $is_primary);
                if (!$image_stmt->execute()) {
                    $_SESSION['error'] = "Failed to save vehicle image to database.";
                    header("Location: Vehicles.php");
                    exit;
                }
            }
            $image_stmt->close();
        }

        $_SESSION['success'] = "Vehicle updated successfully.";
    } else {
        $_SESSION['error'] = "Failed to update vehicle: " . $stmt->error;
    }

    $stmt->close();
    header("Location: Vehicles.php");
    exit;
}

if ($action === 'delete') {
    if (!isset($_POST['vehicle_id']) || empty($_POST['vehicle_id'])) {
        $_SESSION['error'] = "Vehicle ID is required.";
        header("Location: Vehicles.php");
        exit;
    }

    $vehicle_id = (int)$_POST['vehicle_id'];

    // Check if vehicle exists and retrieve documents
    $check_sql = "SELECT vehicle_document, insurance_document FROM vehicles WHERE vehicle_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $vehicle_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    if ($check_result->num_rows === 0) {
        $_SESSION['error'] = "Vehicle not found.";
        $check_stmt->close();
        header("Location: Vehicles.php");
        exit;
    }
    $vehicle = $check_result->fetch_assoc();
    $check_stmt->close();

    // Delete associated images from disk
    $image_sql = "SELECT image FROM vehicle_images WHERE vehicle_id = ?";
    $image_stmt = $conn->prepare($image_sql);
    $image_stmt->bind_param("i", $vehicle_id);
    $image_stmt->execute();
    $image_result = $image_stmt->get_result();
    while ($row = $image_result->fetch_assoc()) {
        if (file_exists($row['image'])) {
            unlink($row['image']);
        }
    }
    $image_stmt->close();

    // Delete images from database
    $delete_image_sql = "DELETE FROM vehicle_images WHERE vehicle_id = ?";
    $delete_image_stmt = $conn->prepare($delete_image_sql);
    $delete_image_stmt->bind_param("i", $vehicle_id);
    $delete_image_stmt->execute();
    $delete_image_stmt->close();

    // Delete vehicle documents from disk
    if ($vehicle['vehicle_document'] && file_exists($vehicle['vehicle_document'])) {
        unlink($vehicle['vehicle_document']);
    }
    if ($vehicle['insurance_document'] && file_exists($vehicle['insurance_document'])) {
        unlink($vehicle['insurance_document']);
    }

    // Delete vehicle from database
    $delete_sql = "DELETE FROM vehicles WHERE vehicle_id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    $delete_stmt->bind_param("i", $vehicle_id);
    if ($delete_stmt->execute()) {
        $_SESSION['success'] = "Vehicle deleted successfully.";
    } else {
        $_SESSION['error'] = "Failed to delete vehicle: " . $delete_stmt->error;
    }
    $delete_stmt->close();

    header("Location: Vehicles.php");
    exit;
}

$_SESSION['error'] = "Invalid action.";
header("Location: Vehicles.php");
exit;

$conn->close();
?>
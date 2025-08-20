<?php
session_start();
if (!isset($_SESSION['owner_id'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    error_log("Process DB Connection Error: " . $conn->connect_error);
    die("Connection error: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// Helper function to create a notification
function createNotification($conn, $owner_id, $title, $content, $type = 'info', $delivery_type = 'in_app') {
    $sql = "INSERT INTO notifications (title, content, delivery_type, sent_date, status, admin_id, type)
            VALUES (?, ?, ?, NOW(), 'pending', 1, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $title, $content, $delivery_type, $type);
    $stmt->execute();
    $notification_id = $conn->insert_id;
    $stmt->close();

    $sql = "INSERT INTO user_types (notification_id, owner_id) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $notification_id, $owner_id);
    $stmt->execute();
    $stmt->close();

    return $notification_id;
}

// Validate CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $response = ['error' => "Invalid CSRF token."];
    if (isset($_POST['action']) && $_POST['action'] === 'mark_notification_delivered') {
        header('Content-Type: application/json');
        echo json_encode($response);
    } else {
        $_SESSION['error'] = $response['error'];
        $redirect = isset($_POST['action']) && $_POST['action'] == 'add_issue' ? 'issues.php' : 
                    (isset($_POST['action']) && in_array($_POST['action'], ['mark_notification_read', 'delete_notification']) ? 'notifications.php' : 'rentals.php');
        header("Location: $redirect");
    }
    exit;
}

// Check PHP upload settings
$max_file_uploads = ini_get('max_file_uploads');
if ($max_file_uploads < 3) {
    error_log("max_file_uploads is set to $max_file_uploads, which is too low for three images");
    $_SESSION['error'] = "Server configuration error: Cannot upload multiple files. Contact administrator.";
    header("Location: vehicles.php");
    exit;
}

// File upload helper function
function uploadFile($file, $field_name, $target_dir = "Uploads/documents/", $is_array = false, $index = null) {
    if ($is_array) {
        if (!isset($file[$index]) || $file[$index]['size'] == 0 || $file[$index]['error'] == UPLOAD_ERR_NO_FILE) {
            error_log("No file provided for $field_name at index $index");
            return ['success' => false, 'error' => "No file uploaded for $field_name at index $index."];
        }
        $file = $file[$index];
    } else {
        if (!$file || $file['size'] == 0 || $file['error'] == UPLOAD_ERR_NO_FILE) {
            error_log("No file provided for $field_name");
            return ['success' => false, 'error' => "No file uploaded for $field_name."];
        }
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error_messages = [
            UPLOAD_ERR_INI_SIZE => "File exceeds the maximum size allowed by the server.",
            UPLOAD_ERR_FORM_SIZE => "File exceeds the maximum size allowed by the form.",
            UPLOAD_ERR_PARTIAL => "File was only partially uploaded.",
            UPLOAD_ERR_NO_TMP_DIR => "Missing a temporary folder.",
            UPLOAD_ERR_CANT_WRITE => "Failed to write file to disk.",
            UPLOAD_ERR_EXTENSION => "A PHP extension stopped the file upload."
        ];
        $error = $error_messages[$file['error']] ?? "Unknown upload error.";
        error_log("Upload error for $field_name: $error (Error code: {$file['error']})");
        return ['success' => false, 'error' => $error];
    }
    $allowed_types = $field_name === 'vehicle_image' ? ['image/jpeg', 'image/png', 'image/jpg'] : ['application/pdf'];
    $allowed_extensions = $field_name === 'vehicle_image' ? ['jpg', 'jpeg', 'png'] : ['pdf'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $max_size = 2 * 1024 * 1024; // 2MB
    error_log("File details for $field_name: Type=" . $file['type'] . ", Size=" . $file['size'] . ", Name=" . $file['name'] . ", Extension=" . $file_extension);
    if (!in_array($file['type'], $allowed_types) || !in_array($file_extension, $allowed_extensions)) {
        error_log("Invalid type or extension for $field_name: Type=" . $file['type'] . ", Extension=" . $file_extension);
        return ['success' => false, 'error' => "Invalid file type for $field_name. Must be " . implode(" or ", $allowed_extensions) . "."];
    }
    if ($file['size'] > $max_size) {
        error_log("File size too large for $field_name: Size=" . $file['size']);
        return ['success' => false, 'error' => "File size for $field_name exceeds 2MB."];
    }
    // Sanitize filename
    $filename = preg_replace("/[^a-zA-Z0-9.-]/", "_", basename($file['name']));
    $filename = uniqid() . "_" . $filename;
    $target_path = $target_dir . $filename;
    if (!file_exists($target_dir)) {
        if (!mkdir($target_dir, 0775, true)) {
            error_log("Failed to create directory: $target_dir");
            return ['success' => false, 'error' => "Failed to create upload directory."];
        }
    }
    if (!is_writable($target_dir)) {
        error_log("Directory not writable: $target_dir");
        return ['success' => false, 'error' => "Upload directory is not writable."];
    }
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        error_log("File uploaded successfully for $field_name to $target_path");
        return ['success' => true, 'path' => $target_path];
    }
    error_log("Failed to move uploaded file for $field_name to $target_path");
    return ['success' => false, 'error' => "Failed to save file for $field_name."];
}

$action = isset($_POST['action']) ? $_POST['action'] : '';
$owner_id = $_SESSION['owner_id'];

// Log raw $_FILES and $_POST for debugging
error_log("Processing $action with POST: " . print_r($_POST, true));
error_log("Processing $action with FILES: " . print_r($_FILES, true));

if ($action == 'add_vehicle') {
    $required_fields = ['brand', 'model', 'year', 'license_plate', 'type', 'color', 'daily_rate', 'location'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || empty(trim($_POST[$field]))) {
            $_SESSION['error'] = "All required fields must be filled.";
            header("Location: vehicles.php");
            exit;
        }
    }

    $brand = trim($_POST['brand']);
    $model = trim($_POST['model']);
    $year = (int)$_POST['year'];
    $license_plate = trim($_POST['license_plate']);
    $type = trim($_POST['type']);
    $color = trim($_POST['color']);
    $daily_rate = (float)$_POST['daily_rate'];
    $weight = !empty(trim($_POST['weight'])) ? (float)$_POST['weight'] : null;
    $location = trim($_POST['location']);
    $description = trim($_POST['description']) ?: null;
    $available_without_driver = isset($_POST['available_without_driver']) ? 1 : 0;
    $status = 'Available';

    // Handle vehicle document
    $vehicle_document_result = uploadFile($_FILES['vehicle_document'], 'vehicle_document', 'Uploads/vehicule/');
    if (!$vehicle_document_result['success'] && $vehicle_document_result['error'] !== "No file uploaded for vehicle_document.") {
        $_SESSION['error'] = "Vehicle document error: " . $vehicle_document_result['error'];
        header("Location: vehicles.php");
        exit;
    }
    $vehicle_document = $vehicle_document_result['success'] ? $vehicle_document_result['path'] : null;

    // Handle insurance document
    $insurance_document_result = uploadFile($_FILES['insurance_document'], 'insurance_document', 'Uploads/vehicule/');
    if (!$insurance_document_result['success'] && $insurance_document_result['error'] !== "No file uploaded for insurance_document.") {
        $_SESSION['error'] = "Insurance document error: " . $insurance_document_result['error'];
        header("Location: vehicles.php");
        exit;
    }
    $insurance_document = $insurance_document_result['success'] ? $insurance_document_result['path'] : null;

    // Handle images (primary_image is required, others are optional)
    $image_fields = [
        'primary_image' => true, // Required
        'secondary_image' => false, // Optional
        'tertiary_image' => false // Optional
    ];
    $image_paths = [];
    foreach ($image_fields as $field => $is_required) {
        if (!isset($_FILES[$field]) || $_FILES[$field]['size'] == 0) {
            if ($is_required) {
                $_SESSION['error'] = "Primary image is required.";
                header("Location: vehicles.php");
                exit;
            }
            continue;
        }
        $image_result = uploadFile($_FILES[$field], 'vehicle_image', '../Uploads/vehicule/');
        if (!$image_result['success']) {
            $_SESSION['error'] = "$field error: " . $image_result['error'];
            header("Location: vehicles.php");
            exit;
        }
        $image_paths[$field] = $image_result['path'];
    }

    // Insert vehicle with Pending status
    $sql = "INSERT INTO vehicles (owner_id, brand, model, year, license_plate, type, color, daily_rate, weight, location, description, available_without_driver, vehicle_document, insurance_document, status, verification_status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ississdsdssisss", $owner_id, $brand, $model, $year, $license_plate, $type, $color, $daily_rate, $weight, $location, $description, $available_without_driver, $vehicle_document, $insurance_document, $status);
    if ($stmt->execute()) {
        $vehicle_id = $conn->insert_id;
        // Insert images
        if (!empty($image_paths)) {
            $sql = "INSERT INTO vehicle_images (vehicle_id, image, is_primary) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql);
            foreach ($image_paths as $field => $path) {
                $is_primary = ($field === 'primary_image') ? 1 : 0;
                $stmt->bind_param("isi", $vehicle_id, $path, $is_primary);
                if (!$stmt->execute()) {
                    error_log("Failed to insert vehicle image for $field for vehicle_id $vehicle_id");
                    $_SESSION['error'] = "Failed to save vehicle images.";
                    header("Location: vehicles.php");
                    exit;
                }
            }
            $stmt->close();
        }
        // Create notification for vehicle addition
        createNotification($conn, $owner_id, "Vehicle Added", "Your vehicle ($brand $model) has been added and is pending verification.", "Vehicle Status Update");
        $_SESSION['success'] = "Vehicle added successfully. Awaiting admin approval.";
    } else {
        $_SESSION['error'] = "Failed to add vehicle: " . $stmt->error;
    }
    
    header("Location: vehicles.php");
    exit;
}elseif ($action == 'edit_vehicle') {
    $required_fields = ['vehicle_id', 'brand', 'model', 'year', 'license_plate', 'type', 'color', 'daily_rate', 'location'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || empty(trim($_POST[$field]))) {
            $_SESSION['error'] = "All required fields must be filled.";
            header("Location: vehicles.php");
            exit;
        }
    }

    $vehicle_id = (int)$_POST['vehicle_id'];
    $brand = trim($_POST['brand']);
    $model = trim($_POST['model']);
    $year = (int)$_POST['year'];
    $license_plate = trim($_POST['license_plate']);
    $type = trim($_POST['type']);
    $color = trim($_POST['color']);
    $daily_rate = (float)$_POST['daily_rate'];
    $weight = !empty(trim($_POST['weight'])) ? (float)$_POST['weight'] : null;
    $location = trim($_POST['location']);
    $description = trim($_POST['description']) ?: null;
    $available_without_driver = isset($_POST['available_without_driver']) ? 1 : 0;

    // Check if vehicle exists
    $check_sql = "SELECT vehicle_document, insurance_document FROM vehicles WHERE vehicle_id = ? AND owner_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ii", $vehicle_id, $owner_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    if ($check_result->num_rows === 0) {
        $_SESSION['error'] = "Vehicle not found.";
        $check_stmt->close();
        header("Location: vehicles.php");
        exit;
    }
    $existing_vehicle = $check_result->fetch_assoc();
    $old_vehicle_document = $existing_vehicle['vehicle_document'];
    $old_insurance_document = $existing_vehicle['insurance_document'];
    $check_stmt->close();

    $vehicle_document_result = uploadFile($_FILES['vehicle_document'], 'vehicle_document', 'Uploads/vehicule/');
    if (!$vehicle_document_result['success'] && $vehicle_document_result['error'] !== "No file uploaded for vehicle_document.") {
        $_SESSION['error'] = "Vehicle document error: " . $vehicle_document_result['error'];
        header("Location: vehicles.php");
        exit;
    }
    $vehicle_document = $vehicle_document_result['success'] ? $vehicle_document_result['path'] : $old_vehicle_document;

    $insurance_document_result = uploadFile($_FILES['insurance_document'], 'insurance_document', 'Uploads/vehicule/');
    if (!$insurance_document_result['success'] && $insurance_document_result['error'] !== "No file uploaded for insurance_document.") {
        $_SESSION['error'] = "Insurance document error: " . $insurance_document_result['error'];
        header("Location: vehicles.php");
        exit;
    }
    $insurance_document = $insurance_document_result['success'] ? $insurance_document_result['path'] : $old_insurance_document;

    $image_paths = [];
    $vehicle_images = $_FILES['vehicle_images'];
    $new_images_uploaded = count(array_filter($vehicle_images['name'])) > 0;
    if ($new_images_uploaded) {
        $image_count = count(array_filter($vehicle_images['name']));
        if ($image_count !== 3) {
            $_SESSION['error'] = "Exactly three vehicle images are required when updating images, but $image_count provided.";
            error_log("Incorrect image count in edit: $image_count");
            header("Location: vehicles.php");
            exit;
        }
        // Verify all indices exist and have valid files
        for ($i = 0; $i < 3; $i++) {
            if (!isset($vehicle_images['name'][$i]) || $vehicle_images['name'][$i] === '' || $vehicle_images['size'][$i] == 0) {
                $_SESSION['error'] = "Missing or invalid vehicle image at index " . ($i + 1) . ".";
                error_log("Missing or invalid image at index $i in edit: " . print_r($vehicle_images, true));
                header("Location: vehicles.php");
                exit;
            }
        }
        for ($i = 0; $i < 3; $i++) {
            $image_result = uploadFile($vehicle_images, "vehicle_image", 'Uploads/vehicule/', true, $i);
            if (!$image_result['success']) {
                $_SESSION['error'] = "Vehicle image " . ($i + 1) . " error: " . $image_result['error'];
                error_log("Image upload failed for index $i in edit: " . $image_result['error']);
                header("Location: vehicles.php");
                exit;
            }
            $image_paths[] = $image_result['path'];
        }
    }

    $sql = "UPDATE vehicles SET brand = ?, model = ?, year = ?, license_plate = ?, type = ?, color = ?, daily_rate = ?, weight = ?, location = ?, description = ?, available_without_driver = ?, vehicle_document = ?, insurance_document = ? WHERE vehicle_id = ? AND owner_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssissdsdssissii", $brand, $model, $year, $license_plate, $type, $color, $daily_rate, $weight, $location, $description, $available_without_driver, $vehicle_document, $insurance_document, $vehicle_id, $owner_id);
    if ($stmt->execute()) {
        // Delete old documents if replaced
        if ($vehicle_document !== $old_vehicle_document && $old_vehicle_document && file_exists($old_vehicle_document)) {
            unlink($old_vehicle_document);
        }
        if ($insurance_document !== $old_insurance_document && $old_insurance_document && file_exists($old_insurance_document)) {
            unlink($old_insurance_document);
        }

        // Update images if new ones were uploaded
        if ($new_images_uploaded) {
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
            for ($i = 0; $i < 3; $i++) {
                $is_primary = $i === 0 ? 1 : 0;
                $image_stmt->bind_param("isi", $vehicle_id, $image_paths[$i], $is_primary);
                if (!$image_stmt->execute()) {
                    $_SESSION['error'] = "Failed to save vehicle images.";
                    header("Location: vehicles.php");
                    exit;
                }
            }
            $image_stmt->close();
        }
        // Create notification for vehicle update
        createNotification($conn, $owner_id, "Vehicle Updated", "Your vehicle ($brand $model) has been updated.", "Vehicle Status Update");
        $_SESSION['success'] = "Vehicle updated successfully.";
    } else {
        $_SESSION['error'] = "Failed to update vehicle: " . $stmt->error;
    }
    $stmt->close();
    header("Location: vehicles.php");
    exit;

} elseif ($action == 'delete_vehicle') {
    $vehicle_id = (int)$_POST['vehicle_id'];

    // Fetch documents and images to delete
    $sql = "SELECT vehicle_document, insurance_document FROM vehicles WHERE vehicle_id = ? AND owner_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $vehicle_id, $owner_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        $_SESSION['error'] = "Vehicle not found.";
        $stmt->close();
        header("Location: vehicles.php");
        exit;
    }
    $vehicle = $result->fetch_assoc();
    $stmt->close();

    // Delete images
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

    // Delete vehicle
    $sql = "DELETE FROM vehicles WHERE vehicle_id = ? AND owner_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $vehicle_id, $owner_id);
    if ($stmt->execute()) {
        // Delete documents
        if ($vehicle['vehicle_document'] && file_exists($vehicle['vehicle_document'])) {
            unlink($vehicle['vehicle_document']);
        }
        if ($vehicle['insurance_document'] && file_exists($vehicle['insurance_document'])) {
            unlink($vehicle['insurance_document']);
        }
        // Create notification for vehicle deletion
        createNotification($conn, $owner_id, "Vehicle Deleted", "Your vehicle has been deleted.", "Vehicle Status Update");
        $_SESSION['success'] = "Vehicle deleted successfully.";
    } else {
        $_SESSION['error'] = "Failed to delete vehicle: " . $stmt->error;
    }
    $stmt->close();
    header("Location: vehicles.php");
    exit;

} elseif ($action == 'edit_profile') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $address = trim($_POST['address']) ?: null;
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = !empty(trim($_POST['password'])) ? password_hash(trim($_POST['password']), PASSWORD_BCRYPT) : null;
    $bank_account = trim($_POST['bank_account']) ?: null;

    $identity_document_result = uploadFile($_FILES['identity_document'], 'identity_document');
    if (!$identity_document_result['success'] && $identity_document_result['error'] !== "No file uploaded for identity_document.") {
        $_SESSION['error'] = "Identity document error: " . $identity_document_result['error'];
        header("Location: profile.php");
        exit;
    }
    $identity_document = $identity_document_result['success'] ? $identity_document_result['path'] : null;

    $commercial_document_result = uploadFile($_FILES['commercial_document'], 'commercial_document');
    if (!$commercial_document_result['success'] && $commercial_document_result['error'] !== "No file uploaded for commercial_document.") {
        $_SESSION['error'] = "Commercial document error: " . $commercial_document_result['error'];
        header("Location: profile.php");
        exit;
    }
    $commercial_document = $commercial_document_result['success'] ? $commercial_document_result['path'] : null;

    $check_sql = "SELECT owner_id FROM owners WHERE (email = ? OR username = ?) AND owner_id != ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ssi", $email, $username, $owner_id);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows > 0) {
        $_SESSION['error'] = "Email or username already exists.";
        $check_stmt->close();
        header("Location: profile.php");
        exit;
    }
    $check_stmt->close();

    $sql = "UPDATE owners SET first_name = ?, last_name = ?, address = ?, phone = ?, email = ?, username = ?, bank_account = ?"
           . ($password ? ", password = ?" : "")
           . ($identity_document ? ", identity_document = ?" : "")
           . ($commercial_document ? ", commercial_document = ?" : "")
           . " WHERE owner_id = ?";
    $params = array_filter([
        $first_name, $last_name, $address, $phone, $email, $username, $bank_account,
        $password, $identity_document, $commercial_document, $owner_id
    ], function($param) { return $param !== null; });
    $types = str_repeat("s", count($params) - 1) . "i";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    if ($stmt->execute()) {
        // Create notification for profile update
        createNotification($conn, $owner_id, "Profile Updated", "Your profile has been successfully updated.", "Profile Update");
        $_SESSION['success'] = "Profile updated successfully.";
    } else {
        $_SESSION['error'] = "Failed to update profile.";
    }
    $stmt->close();
    header("Location: profile.php");
    exit;

} elseif ($action == 'delete_profile') {
    $sql = "DELETE FROM owners WHERE owner_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $owner_id);
    if ($stmt->execute()) {
        session_destroy();
        $_SESSION['success'] = "Account deleted successfully.";
        header("Location: login.php");
    } else {
        $_SESSION['error'] = "Failed to delete account.";
    }
    $stmt->close();
    header("Location: profile.php");
    exit;

} elseif ($action == 'add_issue') {
    $rental_id = (int)$_POST['rental_id'];
    $description = trim($_POST['description']);
    $status = 'Open';
    $reported_date = date('Y-m-d');

    $sql = "SELECT r.rental_id FROM rentals r JOIN vehicles v ON r.vehicle_id = v.vehicle_id WHERE r.rental_id = ? AND v.owner_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $rental_id, $owner_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows == 0) {
        $_SESSION['error'] = "Invalid rental ID.";
        $stmt->close();
        header("Location: issues.php");
        exit;
    }
    $stmt->close();

    $sql = "INSERT INTO issues (rental_id, description, status, reported_date) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isss", $rental_id, $description, $status, $reported_date);
    if ($stmt->execute()) {
        // Create notification for issue reported
        createNotification($conn, $owner_id, "Issue Reported", "An issue has been reported for rental ID $rental_id: $description", "Issue Update");
        $_SESSION['success'] = "Issue reported successfully.";
    } else {
        $_SESSION['error'] = "Failed to report issue.";
    }
    $stmt->close();
    header("Location: issues.php");
    exit;

} elseif ($action == 'accept_rental') {
    $rental_id = (int)$_POST['rental_id'];
    $sql = "UPDATE rentals r 
            JOIN vehicles v ON r.vehicle_id = v.vehicle_id 
            SET r.status = 'Confirmed' 
            WHERE r.rental_id = ? AND v.owner_id = ? AND r.status = 'Pending'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $rental_id, $owner_id);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        // Create notification for rental acceptance
        createNotification($conn, $owner_id, "Rental Accepted", "Rental ID $rental_id has been confirmed.", "Rental Update");
        $_SESSION['success'] = "Rental accepted successfully.";
    } else {
        $_SESSION['error'] = "Failed to accept rental or not pending.";
    }
    $stmt->close();
    header("Location: rentals.php");
    exit;

} elseif ($action == 'refuse_rental') {
    $rental_id = (int)$_POST['rental_id'];
    $sql = "UPDATE rentals r 
            JOIN vehicles v ON r.vehicle_id = v.vehicle_id 
            SET r.status = 'Declined' 
            WHERE r.rental_id = ? AND v.owner_id = ? AND r.status = 'Pending'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $rental_id, $owner_id);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        // Create notification for rental refusal
        createNotification($conn, $owner_id, "Rental Declined", "Rental ID $rental_id has been declined.", "Rental Update");
        $_SESSION['success'] = "Rental declined successfully.";
    } else {
        $_SESSION['error'] = "Failed to decline rental or not pending.";
    }
    $stmt->close();
    header("Location: rentals.php");
    exit;

} elseif ($action == 'edit_rental') {
    $rental_id = (int)$_POST['rental_id'];
    $start_date = trim($_POST['start_date']);
    $end_date = trim($_POST['end_date']);
    $total_price = (float)$_POST['total_price'];

    if (strtotime($start_date) < strtotime(date('Y-m-d'))) {
        $_SESSION['error'] = "Start date cannot be in the past.";
        header("Location: rentals.php");
        exit;
    }
    if (strtotime($end_date) <= strtotime($start_date)) {
        $_SESSION['error'] = "End date must be after start date.";
        header("Location: rentals.php");
        exit;
    }
    if ($total_price < 0) {
        $_SESSION['error'] = "Total price cannot be negative.";
        header("Location: rentals.php");
        exit;
    }

    $sql = "UPDATE rentals r 
            JOIN vehicles v ON r.vehicle_id = v.vehicle_id 
            SET r.start_date = ?, r.end_date = ?, r.total_price = ? 
            WHERE r.rental_id = ? AND v.owner_id = ? AND r.status = 'Confirmed'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssdi", $start_date, $end_date, $total_price, $rental_id, $owner_id);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        // Create notification for rental update
        createNotification($conn, $owner_id, "Rental Updated", "Rental ID $rental_id has been updated.", "Rental Update");
        $_SESSION['success'] = "Rental updated successfully.";
    } else {
        $_SESSION['error'] = "Failed to update rental or not confirmed.";
    }
    $stmt->close();
    header("Location: rentals.php");
    exit;

} elseif ($action == 'complete_rental') {
    $rental_id = (int)$_POST['rental_id'];
    $sql = "UPDATE rentals r 
            JOIN vehicles v ON r.vehicle_id = v.vehicle_id 
            SET r.status = 'Completed' 
            WHERE r.rental_id = ? AND v.owner_id = ? AND r.status = 'Confirmed' 
            AND (r.completed_by = 'owner' OR r.completed_by = 'both')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $rental_id, $owner_id);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        // Create notification for rental completion
        createNotification($conn, $owner_id, "Rental Completed", "Rental ID $rental_id has been marked as completed.", "Rental Update");
        $_SESSION['success'] = "Rental marked as completed successfully.";
    } else {
        $_SESSION['error'] = "Failed to complete rental or not permitted.";
    }
    $stmt->close();
    header("Location: rentals.php");
    exit;

} elseif ($action == 'mark_notification_delivered') {
    $notification_id = (int)$_POST['notification_id'];

    // Verify notification belongs to owner
    $stmt = $conn->prepare("
        SELECT ut.owner_id 
        FROM notifications n 
        JOIN user_types ut ON n.notification_id = ut.notification_id 
        WHERE n.notification_id = ? AND ut.owner_id = ?
    ");
    $stmt->bind_param("ii", $notification_id, $owner_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows == 0) {
        $response = ['error' => "Invalid notification or unauthorized access."];
        header('Content-Type: application/json');
        echo json_encode($response);
        $stmt->close();
        exit;
    }
    $stmt->close();

    // Update status to delivered
    $stmt = $conn->prepare("UPDATE notifications SET status = 'delivered' WHERE notification_id = ?");
    $stmt->bind_param("i", $notification_id);
    if ($stmt->execute()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => "Notification marked as delivered."]);
    } else {
        $response = ['error' => "Failed to mark notification as delivered."];
        header('Content-Type: application/json');
        echo json_encode($response);
    }
    $stmt->close();
    exit;

} elseif ($action == 'mark_notification_read') {
    $notification_id = (int)$_POST['notification_id'];

    // Verify notification belongs to owner
    $stmt = $conn->prepare("
        SELECT ut.owner_id 
        FROM notifications n 
        JOIN user_types ut ON n.notification_id = ut.notification_id 
        WHERE n.notification_id = ? AND ut.owner_id = ?
    ");
    $stmt->bind_param("ii", $notification_id, $owner_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows == 0) {
        $_SESSION['error'] = "Invalid notification or unauthorized access.";
        header("Location: notifications.php");
        $stmt->close();
        exit;
    }
    $stmt->close();

    // Update status to read
    $stmt = $conn->prepare("UPDATE notifications SET status = 'read' WHERE notification_id = ?");
    $stmt->bind_param("i", $notification_id);
    if ($stmt->execute()) {
        $_SESSION['success'] = "Notification marked as read.";
    } else {
        $_SESSION['error'] = "Failed to mark notification as read: " . $stmt->error;
        error_log("Mark Notification Read Error: " . $stmt->error);
    }
    $stmt->close();
    header("Location: notifications.php");
    exit;

} elseif ($action == 'delete_notification') {
    $notification_id = (int)$_POST['notification_id'];

    // Verify notification belongs to owner
    $stmt = $conn->prepare("
        SELECT ut.owner_id 
        FROM notifications n 
        JOIN user_types ut ON n.notification_id = ut.notification_id 
        WHERE n.notification_id = ? AND ut.owner_id = ?
    ");
    $stmt->bind_param("ii", $notification_id, $owner_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows == 0) {
        $_SESSION['error'] = "Invalid notification or unauthorized access.";
        header("Location: notifications.php");
        $stmt->close();
        exit;
    }
    $stmt->close();

    // Delete from user_types first to maintain referential integrity
    $stmt = $conn->prepare("DELETE FROM user_types WHERE notification_id = ? AND owner_id = ?");
    $stmt->bind_param("ii", $notification_id, $owner_id);
    if ($stmt->execute()) {
        // Delete the notification
        $stmt = $conn->prepare("DELETE FROM notifications WHERE notification_id = ?");
        $stmt->bind_param("i", $notification_id);
        if ($stmt->execute()) {
            $_SESSION['success'] = "Notification deleted successfully.";
        } else {
            $_SESSION['error'] = "Failed to delete notification: " . $stmt->error;
            error_log("Delete Notification Error: " . $stmt->error);
        }
    } else {
        $_SESSION['error'] = "Failed to delete notification association: " . $stmt->error;
        error_log("Delete User Types Error: " . $stmt->error);
    }
    $stmt->close();
    header("Location: notifications.php");
    exit;

} else {
    $_SESSION['error'] = "Invalid action.";
    header("Location: index.php");
    exit;
}

$conn->close();
?>
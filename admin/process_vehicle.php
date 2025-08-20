<?php
session_start();

$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    $_SESSION['error'] = "Database connection failed.";
    header("Location: Vehicles.php");
    exit;
}
$conn->set_charset("utf8mb4");

// Log all incoming requests for debugging
$action = $_POST['action'] ?? 'none';
file_put_contents('debug.log', date('Y-m-d H:i:s') . " - Action: $action, POST: " . json_encode($_POST) . "\n", FILE_APPEND);

// Validate CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['error'] = "Invalid CSRF token.";
    file_put_contents('debug.log', date('Y-m-d H:i:s') . " - CSRF token validation failed\n", FILE_APPEND);
    header("Location: Vehicles.php");
    exit;
}

if (!isset($_POST['action']) || !in_array($_POST['action'], ['add', 'edit', 'delete'])) {
    $_SESSION['error'] = "Invalid action.";
    file_put_contents('debug.log', date('Y-m-d H:i:s') . " - Invalid action: $action\n", FILE_APPEND);
    header("Location: Vehicles.php");
    exit;
}

$action = $_POST['action'];

switch ($action) {
    case 'add':
        // Validate inputs
        $brand = trim($_POST['brand'] ?? '');
        $model = trim($_POST['model'] ?? '');
        $year = (int)($_POST['year'] ?? 0);
        $license_plate = trim($_POST['license_plate'] ?? '');
        $type = trim($_POST['type'] ?? '');
        $owner_id = (int)($_POST['owner_id'] ?? 0);
        $color = trim($_POST['color'] ?? '') ?: null;
        $status = trim($_POST['status'] ?? '');
        $daily_rate = (float)($_POST['daily_rate'] ?? 0);
        $weight = !empty($_POST['weight']) ? (float)$_POST['weight'] : null;
        $location = trim($_POST['location'] ?? '');
        $available_without_driver = (int)($_POST['available_without_driver'] ?? 0);
        $description = trim($_POST['description'] ?? '') ?: null;

        if (empty($brand) || empty($model) || $year < 1900 || $year > date('Y') || empty($license_plate) || empty($type) || $owner_id <= 0 || empty($status) || $daily_rate < 0 || empty($location)) {
            $_SESSION['error'] = "All required fields must be filled correctly.";
            header("Location: Vehicles.php");
            exit;
        }

        // Validate files
        if (count($_FILES['vehicle_images']['name']) !== 3) {
            $_SESSION['error'] = "Exactly 3 images are required.";
            header("Location: Vehicles.php");
            exit;
        }

        $allowed_image_types = ['image/jpeg', 'image/png'];
        $allowed_pdf_types = ['application/pdf'];
        $max_image_size = 2 * 1024 * 1024; // 2MB
        $max_pdf_size = 5 * 1024 * 1024; // 5MB
        $upload_dir = 'Uploads/vehicule/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $image_paths = [];
        for ($i = 0; $i < 3; $i++) {
            if ($_FILES['vehicle_images']['size'][$i] > $max_image_size || !in_array($_FILES['vehicle_images']['type'][$i], $allowed_image_types)) {
                $_SESSION['error'] = "Invalid image file at position " . ($i + 1) . ".";
                header("Location: Vehicles.php");
                exit;
            }
            $ext = pathinfo($_FILES['vehicle_images']['name'][$i], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $ext;
            $destination = $upload_dir . $filename;
            if (!move_uploaded_file($_FILES['vehicle_images']['tmp_name'][$i], $destination)) {
                $_SESSION['error'] = "Failed to upload image at position " . ($i + 1) . ".";
                header("Location: Vehicles.php");
                exit;
            }
            $image_paths[] = $destination;
        }

        $vehicle_document = null;
        if (!empty($_FILES['vehicle_document']['name']) && $_FILES['vehicle_document']['size'] > 0) {
            if ($_FILES['vehicle_document']['size'] > $max_pdf_size || $_FILES['vehicle_document']['type'] !== 'application/pdf') {
                $_SESSION['error'] = "Invalid vehicle document.";
                header("Location: Vehicles.php");
                exit;
            }
            $ext = pathinfo($_FILES['vehicle_document']['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $ext;
            $destination = $upload_dir . $filename;
            if (move_uploaded_file($_FILES['vehicle_document']['tmp_name'], $destination)) {
                $vehicle_document = $destination;
            }
        }

        $insurance_document = null;
        if (!empty($_FILES['insurance_document']['name']) && $_FILES['insurance_document']['size'] > 0) {
            if ($_FILES['insurance_document']['size'] > $max_pdf_size || $_FILES['insurance_document']['type'] !== 'application/pdf') {
                $_SESSION['error'] = "Invalid insurance document.";
                header("Location: Vehicles.php");
                exit;
            }
            $ext = pathinfo($_FILES['insurance_document']['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $ext;
            $destination = $upload_dir . $filename;
            if (move_uploaded_file($_FILES['insurance_document']['tmp_name'], $destination)) {
                $insurance_document = $destination;
            }
        }

        // Insert vehicle
        $sql = "INSERT INTO vehicles (brand, model, year, license_plate, type, owner_id, color, status, daily_rate, weight, location, available_without_driver, vehicle_document, insurance_document, description) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssississsdssiss", $brand, $model, $year, $license_plate, $type, $owner_id, $color, $status, $daily_rate, $weight, $location, $available_without_driver, $vehicle_document, $insurance_document, $description);
        if ($stmt->execute()) {
            $vehicle_id = $conn->insert_id;
            // Insert images
            $sql_image = "INSERT INTO vehicle_images (vehicle_id, image, is_primary) VALUES (?, ?, ?)";
            $stmt_image = $conn->prepare($sql_image);
            $is_primary = 1;
            foreach ($image_paths as $image) {
                $stmt_image->bind_param("isi", $vehicle_id, $image, $is_primary);
                $stmt_image->execute();
                $is_primary = 0;
            }
            $_SESSION['success'] = "Vehicle added successfully.";
        } else {
            $_SESSION['error'] = "Failed to add vehicle: " . $conn->error;
            file_put_contents('debug.log', date('Y-m-d H:i:s') . " - Add vehicle error: " . $conn->error . "\n", FILE_APPEND);
        }
        $stmt->close();
        header("Location: Vehicles.php");
        exit;

    case 'edit':
        $vehicle_id = (int)($_POST['vehicle_id'] ?? 0);
        $brand = trim($_POST['brand'] ?? '');
        $model = trim($_POST['model'] ?? '');
        $year = (int)($_POST['year'] ?? 0);
        $license_plate = trim($_POST['license_plate'] ?? '');
        $type = trim($_POST['type'] ?? '');
        $owner_id = (int)($_POST['owner_id'] ?? 0);
        $color = trim($_POST['color'] ?? '') ?: null;
        $status = trim($_POST['status'] ?? '');
        $daily_rate = (float)($_POST['daily_rate'] ?? 0);
        $weight = !empty($_POST['weight']) ? (float)$_POST['weight'] : null;
        $location = trim($_POST['location'] ?? '');
        $available_without_driver = (int)($_POST['available_without_driver'] ?? 0);
        $description = trim($_POST['description'] ?? '') ?: null;

        if ($vehicle_id <= 0 || empty($brand) || empty($model) || $year < 1900 || $year > date('Y') || empty($license_plate) || empty($type) || $owner_id <= 0 || empty($status) || $daily_rate < 0 || empty($location)) {
            $_SESSION['error'] = "All required fields must be filled correctly.";
            header("Location: Vehicles.php");
            exit;
        }

        $upload_dir = 'Uploads/vehicule/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $image_paths = [];
        if (!empty($_FILES['vehicle_images']['name'][0])) {
            if (count($_FILES['vehicle_images']['name']) !== 3) {
                $_SESSION['error'] = "Exactly 3 images are required.";
                header("Location: Vehicles.php");
                exit;
            }
            $allowed_image_types = ['image/jpeg', 'image/png'];
            $max_image_size = 2 * 1024 * 1024; // 2MB
            for ($i = 0; $i < 3; $i++) {
                if ($_FILES['vehicle_images']['size'][$i] > $max_image_size || !in_array($_FILES['vehicle_images']['type'][$i], $allowed_image_types)) {
                    $_SESSION['error'] = "Invalid image file at position " . ($i + 1) . ".";
                    header("Location: Vehicles.php");
                    exit;
                }
                $ext = pathinfo($_FILES['vehicle_images']['name'][$i], PATHINFO_EXTENSION);
                $filename = uniqid() . '.' . $ext;
                $destination = $upload_dir . $filename;
                if (!move_uploaded_file($_FILES['vehicle_images']['tmp_name'][$i], $destination)) {
                    $_SESSION['error'] = "Failed to upload image at position " . ($i + 1) . ".";
                    header("Location: Vehicles.php");
                    exit;
                }
                $image_paths[] = $destination;
            }
            // Delete old images
            $sql = "SELECT image FROM vehicle_images WHERE vehicle_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $vehicle_id);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                if (file_exists($row['image'])) {
                    unlink($row['image']);
                }
            }
            $stmt->close();
            $sql = "DELETE FROM vehicle_images WHERE vehicle_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $vehicle_id);
            $stmt->execute();
            $stmt->close();
        }

        $vehicle_document = null;
        if (!empty($_FILES['vehicle_document']['name']) && $_FILES['vehicle_document']['size'] > 0) {
            $allowed_pdf_types = ['application/pdf'];
            $max_pdf_size = 5 * 1024 * 1024; // 5MB
            if ($_FILES['vehicle_document']['size'] > $max_pdf_size || $_FILES['vehicle_document']['type'] !== 'application/pdf') {
                $_SESSION['error'] = "Invalid vehicle document.";
                header("Location: Vehicles.php");
                exit;
            }
            $ext = pathinfo($_FILES['vehicle_document']['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $ext;
            $destination = $upload_dir . $filename;
            if (move_uploaded_file($_FILES['vehicle_document']['tmp_name'], $destination)) {
                $vehicle_document = $destination;
                // Delete old document
                $sql = "SELECT vehicle_document FROM vehicles WHERE vehicle_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $vehicle_id);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc() && $row['vehicle_document'] && file_exists($row['vehicle_document'])) {
                    unlink($row['vehicle_document']);
                }
                $stmt->close();
            }
        }

        $insurance_document = null;
        if (!empty($_FILES['insurance_document']['name']) && $_FILES['insurance_document']['size'] > 0) {
            $allowed_pdf_types = ['application/pdf'];
            $max_pdf_size = 5 * 1024 * 1024; // 5MB
            if ($_FILES['insurance_document']['size'] > $max_pdf_size || $_FILES['insurance_document']['type'] !== 'application/pdf') {
                $_SESSION['error'] = "Invalid insurance document.";
                header("Location: Vehicles.php");
                exit;
            }
            $ext = pathinfo($_FILES['insurance_document']['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $ext;
            $destination = $upload_dir . $filename;
            if (move_uploaded_file($_FILES['insurance_document']['tmp_name'], $destination)) {
                $insurance_document = $destination;
                // Delete old document
                $sql = "SELECT insurance_document FROM vehicles WHERE vehicle_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $vehicle_id);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc() && $row['insurance_document'] && file_exists($row['insurance_document'])) {
                    unlink($row['insurance_document']);
                }
                $stmt->close();
            }
        }

        // Update vehicle
        $sql = "UPDATE vehicles SET brand = ?, model = ?, year = ?, license_plate = ?, type = ?, owner_id = ?, color = ?, status = ?, daily_rate = ?, weight = ?, location = ?, available_without_driver = ?,
                vehicle_document = COALESCE(?, vehicle_document), insurance_document = COALESCE(?, insurance_document), description = ? WHERE vehicle_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssississsdssissi", $brand, $model, $year, $license_plate, $type, $owner_id, $color, $status, $daily_rate, $weight, $location, $available_without_driver, $vehicle_document, $insurance_document, $description, $vehicle_id);
        if ($stmt->execute()) {
            if (!empty($image_paths)) {
                $sql_image = "INSERT INTO vehicle_images (vehicle_id, image, is_primary) VALUES (?, ?, ?)";
                $stmt_image = $conn->prepare($sql_image);
                $is_primary = 1;
                foreach ($image_paths as $image) {
                    $stmt_image->bind_param("isi", $vehicle_id, $image, $is_primary);
                    $stmt_image->execute();
                    $is_primary = 0;
                }
                $stmt_image->close();
            }
            $_SESSION['success'] = "Vehicle updated successfully.";
        } else {
            $_SESSION['error'] = "Failed to update vehicle: " . $conn->error;
            file_put_contents('debug.log', date('Y-m-d H:i:s') . " - Update vehicle error: " . $conn->error . "\n", FILE_APPEND);
        }
        $stmt->close();
        header("Location: Vehicles.php");
        exit;

    case 'delete':
        $vehicle_id = (int)($_POST['vehicle_id'] ?? 0);
        if ($vehicle_id <= 0) {
            $_SESSION['error'] = "Invalid vehicle ID.";
            header("Location: Vehicles.php");
            exit;
        }

        // Fetch files to delete
        $sql = "SELECT vehicle_document, insurance_document FROM vehicles WHERE vehicle_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $vehicle_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            if ($row['vehicle_document'] && file_exists($row['vehicle_document'])) {
                unlink($row['vehicle_document']);
            }
            if ($row['insurance_document'] && file_exists($row['insurance_document'])) {
                unlink($row['insurance_document']);
            }
        }
        $stmt->close();

        $sql = "SELECT image FROM vehicle_images WHERE vehicle_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $vehicle_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            if (file_exists($row['image'])) {
                unlink($row['image']);
            }
        }
        $stmt->close();

        // Delete vehicle and associated records
        $sql = "DELETE FROM vehicle_images WHERE vehicle_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $vehicle_id);
        $stmt->execute();
        $stmt->close();

        $sql = "DELETE FROM vehicles WHERE vehicle_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $vehicle_id);
        if ($stmt->execute()) {
            $_SESSION['success'] = "Vehicle deleted successfully.";
        } else {
            $_SESSION['error'] = "Failed to delete vehicle: " . $conn->error;
            file_put_contents('debug.log', date('Y-m-d H:i:s') . " - Delete vehicle error: " . $conn->error . "\n", FILE_APPEND);
        }
        $stmt->close();
        header("Location: Vehicles.php");
        exit;

    default:
        $_SESSION['error'] = "Invalid action.";
        file_put_contents('debug.log', date('Y-m-d H:i:s') . " - Default case reached: $action\n", FILE_APPEND);
        header("Location: Vehicles.php");
        exit;
}

$conn->close();
?>
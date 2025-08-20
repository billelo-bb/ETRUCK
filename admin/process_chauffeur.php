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
    error_log("Invalid CSRF token at " . date('Y-m-d H:i:s'));
    header("Location: Chauffeur.php");
    exit;
}

// Base directory for uploads (absolute path relative to project root)
$base_upload_dir = dirname(__DIR__) . '/Chauffeur/Uploads/';

// Function to send email (placeholder, implement with PHPMailer)
function sendEmail($to, $subject, $message) {
    // Replace with PHPMailer implementation
    // Example:
    /*
    use PHPMailer\PHPMailer\PHPMailer;
    require 'vendor/autoload.php';
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.example.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'your_email@example.com';
        $mail->Password = 'your_password';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->setFrom('from@example.com', 'RentalDB');
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = nl2br($message);
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email sending failed: {$mail->ErrorInfo}");
        return false;
    }
    */
    // Temporary simulation
    $headers = "From: no-reply@rentaldb.com\r\n";
    return mail($to, $subject, $message, $headers);
}

// Handle actions
$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($action === 'add') {
    // Validate inputs
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $license_number = trim($_POST['license_number'] ?? '');
    $birth_date = trim($_POST['birth_date'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $license_type = trim($_POST['license_type'] ?? '');
    $experience_years = isset($_POST['experience_years']) ? (int)$_POST['experience_years'] : 0;

    // Input validation
    if (!preg_match("/^[A-Za-z\s]{1,50}$/", $first_name) || !preg_match("/^[A-Za-z\s]{1,50}$/", $last_name)) {
        $_SESSION['error'] = "Invalid name. Use letters and spaces, 1-50 characters.";
        header("Location: Chauffeur.php");
        exit;
    }
    if ($address && strlen($address) > 255) {
        $_SESSION['error'] = "Address must not exceed 255 characters.";
        header("Location: Chauffeur.php");
        exit;
    }
    if (!preg_match("/^[0-9]{10,20}$/", $phone)) {
        $_SESSION['error'] = "Invalid phone number. Use 10-20 digits.";
        header("Location: Chauffeur.php");
        exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $_SESSION['error'] = "Invalid email address.";
        header("Location: Chauffeur.php");
        exit;
    }
    if (!preg_match("/^[A-Za-z0-9_]{3,50}$/", $username)) {
        $_SESSION['error'] = "Invalid username. Use letters, numbers, or underscores, 3-50 characters.";
        header("Location: Chauffeur.php");
        exit;
    }
    if (strlen($password) < 8) {
        $_SESSION['error'] = "Password must be at least 8 characters.";
        header("Location: Chauffeur.php");
        exit;
    }
    if (!preg_match("/^[A-Za-z0-9]{1,50}$/", $license_number)) {
        $_SESSION['error'] = "Invalid license number. Use letters and numbers, 1-50 characters.";
        header("Location: Chauffeur.php");
        exit;
    }
    if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $birth_date)) {
        $_SESSION['error'] = "Invalid birth date.";
        header("Location: Chauffeur.php");
        exit;
    }
    if (!in_array($gender, ['M', 'F'])) {
        $_SESSION['error'] = "Invalid gender.";
        header("Location: Chauffeur.php");
        exit;
    }
    if (empty($license_type) || strlen($license_type) > 50) {
        $_SESSION['error'] = "Invalid license type. Must be 1-50 characters.";
        header("Location: Chauffeur.php");
        exit;
    }
    if ($experience_years < 0) {
        $_SESSION['error'] = "Experience years cannot be negative.";
        header("Location: Chauffeur.php");
        exit;
    }

    // Check for duplicates
    $stmt = $conn->prepare("SELECT driver_id FROM drivers WHERE email = ? OR username = ?");
    $stmt->bind_param("ss", $email, $username);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $_SESSION['error'] = "Email or username already exists.";
        header("Location: Chauffeur.php");
        exit;
    }
    $stmt->close();

    // Handle file upload (license document only)
    $license_document = null;
    $allowed_types = ['application/pdf', 'image/jpeg', 'image/png'];
    $max_size = 2 * 1024 * 1024; // 2MB

    if (isset($_FILES['license_document']) && $_FILES['license_document']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['license_document'];
        if (!in_array($file['type'], $allowed_types) || $file['size'] > $max_size) {
            $_SESSION['error'] = "Invalid license document. Must be PDF, JPG, or PNG, max 2MB.";
            header("Location: Chauffeur.php");
            exit;
        }
        $license_dir = $base_upload_dir . 'licenses/';
        if (!is_dir($license_dir)) {
            mkdir($license_dir, 0777, true);
        }
        $file_name = 'license_' . uniqid() . '_' . basename($file['name']);
        $file_path = $license_dir . $file_name;
        if (!move_uploaded_file($file['tmp_name'], $file_path)) {
            $_SESSION['error'] = "Failed to upload license document.";
            header("Location: Chauffeur.php");
            exit;
        }
        $license_document = '/MEMOIRE/Chauffeur/Uploads/licenses/' . $file_name;
    } else {
        $_SESSION['error'] = "License document is required.";
        header("Location: Chauffeur.php");
        exit;
    }

    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert driver
    $stmt = $conn->prepare("
        INSERT INTO drivers (
            first_name, last_name, address, phone, email, username, password, 
            license_number, birth_date, gender, license_type, experience_years, 
            license_document, verification_status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')
    ");
    $stmt->bind_param(
        "sssssssssssis",
        $first_name, $last_name, $address, $phone, $email, $username, $hashed_password,
        $license_number, $birth_date, $gender, $license_type, $experience_years, 
        $license_document
    );
    if ($stmt->execute()) {
        // Verify inserted status
        $new_driver_id = $conn->insert_id;
        $stmt = $conn->prepare("SELECT verification_status FROM drivers WHERE driver_id = ?");
        $stmt->bind_param("i", $new_driver_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        if ($result['verification_status'] !== 'Pending') {
            error_log("Unexpected verification_status for driver_id $new_driver_id: " . $result['verification_status'] . " at " . date('Y-m-d H:i:s'));
            $_SESSION['error'] = "Driver added, but verification status is incorrect. Check logs.";
        } else {
            $_SESSION['success'] = "Driver added successfully with Pending status.";
        }
    } else {
        // Delete uploaded file if insert fails
        if ($license_document) {
            $file_path = str_replace('/MEMOIRE/Chauffeur/Uploads/licenses/', $base_upload_dir . 'licenses/', $license_document);
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        $_SESSION['error'] = "Failed to add driver: " . $stmt->error;
    }
    $stmt->close();
    header("Location: Chauffeur.php");
    exit;
}

if ($action === 'edit') {
    // Validate inputs
    $driver_id = isset($_POST['driver_id']) ? (int)$_POST['driver_id'] : 0;
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $license_number = trim($_POST['license_number'] ?? '');
    $birth_date = trim($_POST['birth_date'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $license_type = trim($_POST['license_type'] ?? '');
    $experience_years = isset($_POST['experience_years']) ? (int)$_POST['experience_years'] : 0;
    $verification_status = trim($_POST['verification_status'] ?? '');

    // Input validation
    if ($driver_id <= 0) {
        $_SESSION['error'] = "Invalid driver ID.";
        header("Location: Chauffeur.php");
        exit;
    }
    if (!preg_match("/^[A-Za-z\s]{1,50}$/", $first_name) || !preg_match("/^[A-Za-z\s]{1,50}$/", $last_name)) {
        $_SESSION['error'] = "Invalid name. Use letters and spaces, 1-50 characters.";
        header("Location: Chauffeur.php");
        exit;
    }
    if ($address && strlen($address) > 255) {
        $_SESSION['error'] = "Address must not exceed 255 characters.";
        header("Location: Chauffeur.php");
        exit;
    }
    if (!preg_match("/^[0-9]{10,20}$/", $phone)) {
        $_SESSION['error'] = "Invalid phone number. Use 10-20 digits.";
        header("Location: Chauffeur.php");
        exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $_SESSION['error'] = "Invalid email address.";
        header("Location: Chauffeur.php");
        exit;
    }
    if (!preg_match("/^[A-Za-z0-9_]{3,50}$/", $username)) {
        $_SESSION['error'] = "Invalid username. Use letters, numbers, or underscores, 3-50 characters.";
        header("Location: Chauffeur.php");
        exit;
    }
    if ($password && strlen($password) < 8) {
        $_SESSION['error'] = "Password must be at least 8 characters if provided.";
        header("Location: Chauffeur.php");
        exit;
    }
    if (!preg_match("/^[A-Za-z0-9]{1,50}$/", $license_number)) {
        $_SESSION['error'] = "Invalid license number. Use letters and numbers, 1-50 characters.";
        header("Location: Chauffeur.php");
        exit;
    }
    if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $birth_date)) {
        $_SESSION['error'] = "Invalid birth date.";
        header("Location: Chauffeur.php");
        exit;
    }
    if (!in_array($gender, ['M', 'F'])) {
        $_SESSION['error'] = "Invalid gender.";
        header("Location: Chauffeur.php");
        exit;
    }
    if (empty($license_type) || strlen($license_type) > 50) {
        $_SESSION['error'] = "Invalid license type. Must be 1-50 characters.";
        header("Location: Chauffeur.php");
        exit;
    }
    if ($experience_years < 0) {
        $_SESSION['error'] = "Experience years cannot be negative.";
        header("Location: Chauffeur.php");
        exit;
    }
    if (!in_array($verification_status, ['Pending', 'Verified', 'Rejected'])) {
        $_SESSION['error'] = "Invalid verification status.";
        header("Location: Chauffeur.php");
        exit;
    }

    // Check for duplicates (excluding current driver)
    $stmt = $conn->prepare("SELECT driver_id FROM drivers WHERE (email = ? OR username = ?) AND driver_id != ?");
    $stmt->bind_param("ssi", $email, $username, $driver_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $_SESSION['error'] = "Email or username already exists.";
        header("Location: Chauffeur.php");
        exit;
    }
    $stmt->close();

    // Fetch existing license document to delete later if replaced
    $stmt = $conn->prepare("SELECT license_document FROM drivers WHERE driver_id = ?");
    $stmt->bind_param("i", $driver_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $existing = $result->fetch_assoc();
    $old_license_document = $existing['license_document'] ?? null;
    $stmt->close();

    // Handle file upload (license document only)
    $license_document = $old_license_document;
    $allowed_types = ['application/pdf', 'image/jpeg', 'image/png'];
    $max_size = 2 * 1024 * 1024; // 2MB

    if (isset($_FILES['license_document']) && $_FILES['license_document']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['license_document'];
        if (!in_array($file['type'], $allowed_types) || $file['size'] > $max_size) {
            $_SESSION['error'] = "Invalid license document. Must be PDF, JPG, or PNG, max 2MB.";
            header("Location: Chauffeur.php");
            exit;
        }
        $license_dir = $base_upload_dir . 'licenses/';
        if (!is_dir($license_dir)) {
            mkdir($license_dir, 0777, true);
        }
        $file_name = 'license_' . uniqid() . '_' . basename($file['name']);
        $file_path = $license_dir . $file_name;
        if (!move_uploaded_file($file['tmp_name'], $file_path)) {
            $_SESSION['error'] = "Failed to upload license document.";
            header("Location: Chauffeur.php");
            exit;
        }
        $license_document = '/MEMOIRE/Chauffeur/Uploads/licenses/' . $file_name;
    }

    // Prepare update query
    $query = "
        UPDATE drivers SET
            first_name = ?,
            last_name = ?,
            address = ?,
            phone = ?,
            email = ?,
            username = ?,
            license_number = ?,
            birth_date = ?,
            gender = ?,
            license_type = ?,
            experience_years = ?,
            verification_status = ?,
            license_document = ?
    ";
    $params = [
        $first_name, $last_name, $address, $phone, $email, $username,
        $license_number, $birth_date, $gender, $license_type, $experience_years, 
        $verification_status, $license_document
    ];
    $types = "ssssssssssiss";

    if ($password) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $query .= ", password = ?";
        $params[] = $hashed_password;
        $types .= "s";
    }

    $query .= " WHERE driver_id = ?";
    $params[] = $driver_id;
    $types .= "i";

    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    if ($stmt->execute()) {
        // Delete old document if replaced
        if ($license_document !== $old_license_document && $old_license_document) {
            $old_path = str_replace('/MEMOIRE/Chauffeur/Uploads/licenses/', $base_upload_dir . 'licenses/', $old_license_document);
            if (file_exists($old_path)) {
                unlink($old_path);
            }
            // Check legacy path
            $legacy_path = str_replace('Uploads/documents/', dirname(__DIR__) . '/Uploads/documents/', $old_license_document);
            if (file_exists($legacy_path)) {
                unlink($legacy_path);
            }
        }
        $_SESSION['success'] = "Driver updated successfully.";
    } else {
        // Delete new uploaded file if update fails
        if ($license_document && $license_document !== $old_license_document) {
            $file_path = str_replace('/MEMOIRE/Chauffeur/Uploads/licenses/', $base_upload_dir . 'licenses/', $license_document);
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        $_SESSION['error'] = "Failed to update driver: " . $stmt->error;
    }
    $stmt->close();
    header("Location: Chauffeur.php");
    exit;
}

if ($action === 'delete' || $action === 'reject') {
    $driver_id = isset($_POST['driver_id']) ? (int)$_POST['driver_id'] : 0;
    if ($driver_id <= 0) {
        $_SESSION['error'] = "Invalid driver ID.";
        header("Location: Chauffeur.php");
        exit;
    }

    // Fetch document to delete
    $stmt = $conn->prepare("SELECT license_document FROM drivers WHERE driver_id = ?");
    $stmt->bind_param("i", $driver_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $license_document = $row['license_document'] ?? null;
    $stmt->close();

    // Delete driver
    $stmt = $conn->prepare("DELETE FROM drivers WHERE driver_id = ?");
    $stmt->bind_param("i", $driver_id);
    if ($stmt->execute()) {
        // Delete associated document
        if ($license_document) {
            $file_path = str_replace('/MEMOIRE/Chauffeur/Uploads/licenses/', $base_upload_dir . 'licenses/', $license_document);
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            // Check legacy path
            $legacy_path = str_replace('Uploads/documents/', dirname(__DIR__) . '/Uploads/documents/', $license_document);
            if (file_exists($legacy_path)) {
                unlink($legacy_path);
            }
        }
        $_SESSION['success'] = $action === 'delete' ? "Driver deleted successfully." : "Driver rejected and deleted successfully.";
    } else {
        $_SESSION['error'] = "Failed to delete driver: " . $stmt->error;
    }
    $stmt->close();
    header("Location: Chauffeur.php");
    exit;
}

if ($action === 'accept') {
    $driver_id = isset($_POST['driver_id']) ? (int)$_POST['driver_id'] : 0;
    error_log("Accept action triggered for driver_id: $driver_id at " . date('Y-m-d H:i:s'));
    if ($driver_id <= 0) {
        $_SESSION['error'] = "Invalid driver ID.";
        header("Location: Chauffeur.php");
        exit;
    }

    $stmt = $conn->prepare("UPDATE drivers SET verification_status = 'Verified' WHERE driver_id = ?");
    $stmt->bind_param("i", $driver_id);
    if ($stmt->execute()) {
        $_SESSION['success'] = "Driver accepted successfully.";
    } else {
        $_SESSION['error'] = "Failed to accept driver: " . $stmt->error;
    }
    $stmt->close();
    header("Location: Chauffeur.php");
    exit;
}

if ($action === 'notify') {
    $driver_id = isset($_POST['driver_id']) ? (int)$_POST['driver_id'] : 0;
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $title = "Driver Notification"; // Default title, can be customized

    // Input validation
    if ($driver_id <= 0) {
        $_SESSION['error'] = "Invalid driver ID.";
        header("Location: Chauffeur.php");
        exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Invalid email address.";
        header("Location: Chauffeur.php");
        exit;
    }
    if (empty($title)) {
        $_SESSION['error'] = "Notification title is required.";
        header("Location: Chauffeur.php");
        exit;
    }
    if (strlen($message) < 5) {
        $_SESSION['error'] = "Message must be at least 5 characters.";
        header("Location: Chauffeur.php");
        exit;
    }

    // Log notification attempt
    error_log("Attempting to send notification for driver_id: $driver_id, email: $email, title: $title at " . date('Y-m-d H:i:s'));

    // Insert into notifications table
    $delivery_type = 'email'; // Adjust to 'in_app' if needed
    $status = 'sent';
    $admin_id = 1; // Default admin_id from schema
    $type = 'info';
    $stmt = $conn->prepare("
        INSERT INTO notifications (
            title, content, delivery_type, sent_date, status, admin_id, type
        ) VALUES (?, ?, ?, NOW(), ?, ?, ?)
    ");
    $stmt->bind_param("ssssis", $title, $message, $delivery_type, $status, $admin_id, $type);
    if ($stmt->execute()) {
        $notification_id = $conn->insert_id;
        // Insert into user_types to link to driver
        $stmt = $conn->prepare("
            INSERT INTO user_types (notification_id, driver_id)
            VALUES (?, ?)
        ");
        $stmt->bind_param("ii", $notification_id, $driver_id);
        if ($stmt->execute()) {
            // Send email
            if (sendEmail($email, $title, $message)) {
                $_SESSION['success'] = "Notification sent successfully.";
            } else {
                $_SESSION['success'] = "Notification stored, but email sending failed.";
            }
        } else {
            $_SESSION['error'] = "Failed to link notification to driver: " . $conn->error;
        }
    } else {
        $_SESSION['error'] = "Failed to send notification: " . $conn->error;
    }
    $stmt->close();
    header("Location: Chauffeur.php");
    exit;
}

$_SESSION['error'] = "Invalid action.";
header("Location: Chauffeur.php");
exit;

$conn->close();
?>
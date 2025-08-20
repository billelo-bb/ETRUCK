<?php
session_start();

// Utility function to check if username or email exists
function checkUsernameOrEmailExists($conn, $username, $email, $exclude_table = null, $exclude_id = null) {
    $tables = [
        'customers' => 'customer_id',
        'owners' => 'owner_id',
        'drivers' => 'driver_id',
        'administrators' => 'admin_id'
    ];

    foreach ($tables as $table => $id_column) {
        if ($table === $exclude_table && $exclude_id !== null) {
            $sql = "SELECT COUNT(*) as count FROM $table WHERE (username = ? OR email = ?) AND $id_column != ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $username, $email, $exclude_id);
        } else {
            $sql = "SELECT COUNT(*) as count FROM $table WHERE username = ? OR email = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $username, $email);
        }
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        if ($result['count'] > 0) {
            $stmt->close();
            return true;
        }
        $stmt->close();
    }
    return false;
}

// Database connection
$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    $_SESSION['error'] = "Connection error: " . $conn->connect_error;
    header("Location: users.php");
    exit;
}
$conn->set_charset("utf8mb4");

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['action'], $_POST['csrf_token'])) {
    $_SESSION['error'] = "Invalid request.";
    header("Location: users.php");
    exit;
}

if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['error'] = "Invalid CSRF token.";
    header("Location: users.php");
    exit;
}

$action = $_POST['action'];

// Define upload directory relative to the web root
$upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/MEMOIRE/client/Uploads/';
$upload_url = '/MEMOIRE/client/Uploads/';

// Create directory if it doesn't exist
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

if ($action === 'add') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $address = trim($_POST['address']) ?: null;
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = password_hash(trim($_POST['password']), PASSWORD_BCRYPT);
    $birth_date = !empty($_POST['birth_date']) ? $_POST['birth_date'] : null;
    $gender = !empty($_POST['gender']) ? $_POST['gender'] : null;
    $driver_license_number = !empty($_POST['driver_license_number']) ? trim($_POST['driver_license_number']) : null;
    $license_expiry_date = !empty($_POST['license_expiry_date']) ? $_POST['license_expiry_date'] : null;
    $status = 'Accepted'; // Automatically set to Accepted for admin-added clients
    $identity_document = null;
    $license_document = null;

    // Validate inputs
    if (!preg_match("/^[A-Za-z\s]{1,50}$/", $first_name) || !preg_match("/^[A-Za-z\s]{1,50}$/", $last_name)) {
        $_SESSION['error'] = "Names must contain letters and spaces only, up to 50 characters.";
        header("Location: users.php");
        exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Invalid email address.";
        header("Location: users.php");
        exit;
    }
    if (!preg_match("/^[0-9]{10,20}$/", $phone)) {
        $_SESSION['error'] = "Phone number must be 10-20 digits.";
        header("Location: users.php");
        exit;
    }
    if (!preg_match("/^[A-Za-z0-9_]{3,50}$/", $username)) {
        $_SESSION['error'] = "Username must be 3-50 characters, letters, numbers, or underscores.";
        header("Location: users.php");
        exit;
    }
    if (strlen(trim($_POST['password'])) < 8) {
        $_SESSION['error'] = "Password must be at least 8 characters.";
        header("Location: users.php");
        exit;
    }
    if ($driver_license_number && !preg_match("/^[A-Za-z0-9]{1,50}$/", $driver_license_number)) {
        $_SESSION['error'] = "Driver license number must be up to 50 characters, letters, or numbers.";
        header("Location: users.php");
        exit;
    }

    // Check if username or email exists
    if (checkUsernameOrEmailExists($conn, $username, $email)) {
        $_SESSION['error'] = "Username or email is already taken.";
        header("Location: users.php");
        exit;
    }

    // Handle identity document (required)
    if (!isset($_FILES['identity_document']) || $_FILES['identity_document']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['error'] = "Identity document is required.";
        header("Location: users.php");
        exit;
    }
    if ($_FILES['identity_document']['size'] > 2 * 1024 * 1024) {
        $_SESSION['error'] = "Identity document must not exceed 2MB.";
        header("Location: users.php");
        exit;
    }
    $ext = strtolower(pathinfo($_FILES['identity_document']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'])) {
        $_SESSION['error'] = "Identity document must be a PDF or image (jpg, jpeg, png).";
        header("Location: users.php");
        exit;
    }
    $identity_filename = 'identity_' . uniqid() . '.' . $ext;
    $identity_document = $upload_dir . $identity_filename;
    $identity_document_url = $upload_url . $identity_filename;
    move_uploaded_file($_FILES['identity_document']['tmp_name'], $identity_document);

    // Handle license document (optional)
    if (isset($_FILES['license_document']) && $_FILES['license_document']['error'] === UPLOAD_ERR_OK) {
        if ($_FILES['license_document']['size'] > 2 * 1024 * 1024) {
            $_SESSION['error'] = "License document must not exceed 2MB.";
            header("Location: users.php");
            exit;
        }
        $ext = strtolower(pathinfo($_FILES['license_document']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'])) {
            $_SESSION['error'] = "License document must be a PDF or image (jpg, jpeg, png).";
            header("Location: users.php");
            exit;
        }
        $license_filename = 'license_' . uniqid() . '.' . $ext;
        $license_document = $upload_dir . $license_filename;
        $license_document_url = $upload_url . $license_filename;
        move_uploaded_file($_FILES['license_document']['tmp_name'], $license_document);
    }

    // Insert customer into database
    $sql = "INSERT INTO customers (first_name, last_name, address, phone, email, username, password, registration_date, birth_date, gender, driver_license_number, license_document, license_expiry_date, status, identity_document) 
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssssssssss", $first_name, $last_name, $address, $phone, $email, $username, $password, $birth_date, $gender, $driver_license_number, $license_document_url, $license_expiry_date, $status, $identity_document_url);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Customer added successfully.";
    } else {
        $_SESSION['error'] = "Error adding customer: " . $stmt->error;
    }
    $stmt->close();
} elseif ($action === 'edit') {
    $customer_id = (int)$_POST['customer_id'];
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $address = trim($_POST['address']) ?: null;
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $birth_date = !empty($_POST['birth_date']) ? $_POST['birth_date'] : null;
    $gender = !empty($_POST['gender']) ? $_POST['gender'] : null;
    $driver_license_number = !empty($_POST['driver_license_number']) ? trim($_POST['driver_license_number']) : null;
    $license_expiry_date = !empty($_POST['license_expiry_date']) ? $_POST['license_expiry_date'] : null;
    $status = $_POST['status'];

    // Validate inputs
    if (!preg_match("/^[A-Za-z\s]{1,50}$/", $first_name) || !preg_match("/^[A-Za-z\s]{1,50}$/", $last_name)) {
        $_SESSION['error'] = "Names must contain letters and spaces only, up to 50 characters.";
        header("Location: users.php");
        exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Invalid email address.";
        header("Location: users.php");
        exit;
    }
    if (!preg_match("/^[0-9]{10,20}$/", $phone)) {
        $_SESSION['error'] = "Phone number must be 10-20 digits.";
        header("Location: users.php");
        exit;
    }
    if (!preg_match("/^[A-Za-z0-9_]{3,50}$/", $username)) {
        $_SESSION['error'] = "Username must be 3-50 characters, letters, numbers, or underscores.";
        header("Location: users.php");
        exit;
    }
    if (!in_array($status, ['Pending', 'Accepted', 'Blocked'])) {
        $_SESSION['error'] = "Invalid status.";
        header("Location: users.php");
        exit;
    }
    if ($driver_license_number && !preg_match("/^[A-Za-z0-9]{1,50}$/", $driver_license_number)) {
        $_SESSION['error'] = "Driver license number must be up to 50 characters, letters, or numbers.";
        header("Location: users.php");
        exit;
    }

    // Check if username or email exists, excluding the current customer
    if (checkUsernameOrEmailExists($conn, $username, $email, 'customers', $customer_id)) {
        $_SESSION['error'] = "Username or email is already taken.";
        header("Location: users.php");
        exit;
    }

    // Handle password update
    $password = null;
    if (!empty(trim($_POST['password']))) {
        if (strlen(trim($_POST['password'])) < 8) {
            $_SESSION['error'] = "Password must be at least 8 characters if provided.";
            header("Location: users.php");
            exit;
        }
        $password = password_hash(trim($_POST['password']), PASSWORD_BCRYPT);
    }

    // Fetch existing documents
    $sql = "SELECT identity_document, license_document FROM customers WHERE customer_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $existing_identity_document = $result['identity_document'];
    $existing_license_document = $result['license_document'];
    $stmt->close();

    // Handle identity document (optional for update)
    $identity_document_url = $existing_identity_document;
    if (isset($_FILES['identity_document']) && $_FILES['identity_document']['error'] === UPLOAD_ERR_OK) {
        if ($_FILES['identity_document']['size'] > 2 * 1024 * 1024) {
            $_SESSION['error'] = "Identity document must not exceed 2MB.";
            header("Location: users.php");
            exit;
        }
        $ext = strtolower(pathinfo($_FILES['identity_document']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'])) {
            $_SESSION['error'] = "Identity document must be a PDF or image (jpg, jpeg, png).";
            header("Location: users.php");
            exit;
        }
        $identity_filename = 'identity_' . uniqid() . '.' . $ext;
        $identity_document = $upload_dir . $identity_filename;
        $identity_document_url = $upload_url . $identity_filename;
        move_uploaded_file($_FILES['identity_document']['tmp_name'], $identity_document);
        // Delete old document
        if ($existing_identity_document) {
            // Handle both new and legacy paths
            $existing_identity_path = $_SERVER['DOCUMENT_ROOT'] . parse_url($existing_identity_document, PHP_URL_PATH);
            if (file_exists($existing_identity_path)) {
                unlink($existing_identity_path);
            } else {
                // Try legacy path relative to admin directory
                $legacy_path = realpath(__DIR__ . '/../' . $existing_identity_document);
                if ($legacy_path && file_exists($legacy_path)) {
                    unlink($legacy_path);
                }
            }
        }
    }

    // Handle license document (optional)
    $license_document_url = $existing_license_document;
    if (isset($_FILES['license_document']) && $_FILES['license_document']['error'] === UPLOAD_ERR_OK) {
        if ($_FILES['license_document']['size'] > 2 * 1024 * 1024) {
            $_SESSION['error'] = "License document must not exceed 2MB.";
            header("Location: users.php");
            exit;
        }
        $ext = strtolower(pathinfo($_FILES['license_document']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'])) {
            $_SESSION['error'] = "License document must be a PDF or image (jpg, jpeg, png).";
            header("Location: users.php");
            exit;
        }
        $license_filename = 'license_' . uniqid() . '.' . $ext;
        $license_document = $upload_dir . $license_filename;
        $license_document_url = $upload_url . $license_filename;
        move_uploaded_file($_FILES['license_document']['tmp_name'], $license_document);
        // Delete old document
        if ($existing_license_document) {
            // Handle both new and legacy paths
            $existing_license_path = $_SERVER['DOCUMENT_ROOT'] . parse_url($existing_license_document, PHP_URL_PATH);
            if (file_exists($existing_license_path)) {
                unlink($existing_license_path);
            } else {
                // Try legacy path relative to admin directory
                $legacy_path = realpath(__DIR__ . '/../' . $existing_license_document);
                if ($legacy_path && file_exists($legacy_path)) {
                    unlink($legacy_path);
                }
            }
        }
    }

    // Prepare update query
    if ($password) {
        $sql = "UPDATE customers SET first_name = ?, last_name = ?, address = ?, phone = ?, email = ?, username = ?, password = ?, birth_date = ?, gender = ?, driver_license_number = ?, license_document = ?, license_expiry_date = ?, status = ?, identity_document = ? WHERE customer_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssssssssssi", $first_name, $last_name, $address, $phone, $email, $username, $password, $birth_date, $gender, $driver_license_number, $license_document_url, $license_expiry_date, $status, $identity_document_url, $customer_id);
    } else {
        $sql = "UPDATE customers SET first_name = ?, last_name = ?, address = ?, phone = ?, email = ?, username = ?, birth_date = ?, gender = ?, driver_license_number = ?, license_document = ?, license_expiry_date = ?, status = ?, identity_document = ? WHERE customer_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssssssssssi", $first_name, $last_name, $address, $phone, $email, $username, $birth_date, $gender, $driver_license_number, $license_document_url, $license_expiry_date, $status, $identity_document_url, $customer_id);
    }

    if ($stmt->execute()) {
        $_SESSION['success'] = "Customer updated successfully.";
    } else {
        $_SESSION['error'] = "Error updating customer: " . $stmt->error;
    }
    $stmt->close();
} elseif ($action === 'delete') {
    $customer_id = (int)$_POST['customer_id'];
    // Fetch documents to delete them
    $sql = "SELECT identity_document, license_document FROM customers WHERE customer_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Delete customer (cascades to related tables due to foreign key constraints)
    $sql = "DELETE FROM customers WHERE customer_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $customer_id);
    if ($stmt->execute()) {
        // Delete associated files
        if ($result['identity_document']) {
            // Handle both new and legacy paths
            $identity_path = $_SERVER['DOCUMENT_ROOT'] . parse_url($result['identity_document'], PHP_URL_PATH);
            if (file_exists($identity_path)) {
                unlink($identity_path);
            } else {
                // Try legacy path relative to admin directory
                $legacy_path = realpath(__DIR__ . '/../' . $result['identity_document']);
                if ($legacy_path && file_exists($legacy_path)) {
                    unlink($legacy_path);
                }
            }
        }
        if ($result['license_document']) {
            // Handle both new and legacy paths
            $license_path = $_SERVER['DOCUMENT_ROOT'] . parse_url($result['license_document'], PHP_URL_PATH);
            if (file_exists($license_path)) {
                unlink($license_path);
            } else {
                // Try legacy path relative to admin directory
                $legacy_path = realpath(__DIR__ . '/../' . $result['license_document']);
                if ($legacy_path && file_exists($legacy_path)) {
                    unlink($legacy_path);
                }
            }
        }
        $_SESSION['success'] = "Customer deleted successfully.";
    } else {
        $_SESSION['error'] = "Error deleting customer: " . $stmt->error;
    }
    $stmt->close();
} elseif ($action === 'accept') {
    $customer_id = (int)$_POST['customer_id'];
    $sql = "UPDATE customers SET status = 'Accepted' WHERE customer_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $customer_id);
    if ($stmt->execute()) {
        $_SESSION['success'] = "Customer accepted successfully.";
    } else {
        $_SESSION['error'] = "Error accepting customer: " . $stmt->error;
    }
    $stmt->close();
} elseif ($action === 'reject') {
    $customer_id = (int)$_POST['customer_id'];
    // Fetch documents to delete them
    $sql = "SELECT identity_document, license_document FROM customers WHERE customer_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Delete customer
    $sql = "DELETE FROM customers WHERE customer_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $customer_id);
    if ($stmt->execute()) {
        // Delete associated files
        if ($result['identity_document']) {
            // Handle both new and legacy paths
            $identity_path = $_SERVER['DOCUMENT_ROOT'] . parse_url($result['identity_document'], PHP_URL_PATH);
            if (file_exists($identity_path)) {
                unlink($identity_path);
            } else {
                // Try legacy path relative to admin directory
                $legacy_path = realpath(__DIR__ . '/../' . $result['identity_document']);
                if ($legacy_path && file_exists($legacy_path)) {
                    unlink($legacy_path);
                }
            }
        }
        if ($result['license_document']) {
            // Handle both new and legacy paths
            $license_path = $_SERVER['DOCUMENT_ROOT'] . parse_url($result['license_document'], PHP_URL_PATH);
            if (file_exists($license_path)) {
                unlink($license_path);
            } else {
                // Try legacy path relative to admin directory
                $legacy_path = realpath(__DIR__ . '/../' . $result['license_document']);
                if ($legacy_path && file_exists($legacy_path)) {
                    unlink($legacy_path);
                }
            }
        }
        $_SESSION['success'] = "Customer rejected and deleted successfully.";
    } else {
        $_SESSION['error'] = "Error rejecting customer: " . $stmt->error;
    }
    $stmt->close();
} elseif ($action === 'notify') {
    $customer_id = (int)$_POST['customer_id'];
    $email = trim($_POST['email']);
    $title = trim($_POST['title']);
    $message = trim($_POST['message']);
    $sent_date = date('Y-m-d H:i:s');
    $status = 'pending';
    $admin_id = 1; // Hardcoded as per notifications.php
    $delivery_type = 'in_app';
    $type = 'info';

    // Validate inputs
    if (!$title || !$message) {
        $_SESSION['error'] = "Title and message are required.";
        header("Location: users.php");
        exit;
    }
    if (strlen($message) < 5) {
        $_SESSION['error'] = "Message must be at least 5 characters long.";
        header("Location: users.php");
        exit;
    }

    // Insert notification
    $sql = "INSERT INTO notifications (title, content, sent_date, status, admin_id, delivery_type, type) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssiss", $title, $message, $sent_date, $status, $admin_id, $delivery_type, $type);
    if ($stmt->execute()) {
        $notification_id = $conn->insert_id;

        // Associate with customer in user_types
        $sql = "INSERT INTO user_types (notification_id, customer_id) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $notification_id, $customer_id);
        if ($stmt->execute()) {
            $_SESSION['success'] = "Notification sent to customer.";
        } else {
            $_SESSION['error'] = "Error associating notification with customer: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = "Error sending notification: " . $stmt->error;
        $stmt->close();
    }
} else {
    $_SESSION['error'] = "Invalid action.";
}

$conn->close();
header("Location: users.php");
exit;
?>
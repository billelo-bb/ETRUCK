<?php
session_start();
if (!isset($_SESSION['driver_id'])) {
    header("Location: login.php");
    exit;
}

try {
    $pdo = new PDO("mysql:host=localhost;dbname=rentaldb;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection error: " . $e->getMessage());
}

// Validate CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['error'] = "Invalid CSRF token.";
    header("Location: " . (isset($_POST['action']) && $_POST['action'] == 'report_issue' ? 'issues.php' : 'index.php'));
    exit;
}

$action = $_POST['action'] ?? '';
$driver_id = (int)$_SESSION['driver_id'];

if ($action == 'edit_profile') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $address = trim($_POST['address'] ?? '') ?: null;
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = !empty(trim($_POST['password'] ?? '')) ? password_hash(trim($_POST['password']), PASSWORD_BCRYPT) : null;
    $license_number = trim($_POST['license_number'] ?? '');
    $birth_date = !empty(trim($_POST['birth_date'] ?? '')) ? trim($_POST['birth_date']) : null;
    $gender = !empty(trim($_POST['gender'] ?? '')) ? trim($_POST['gender']) : null;
    $license_type = trim($_POST['license_type'] ?? '') ?: null;
    $experience_years = !empty(trim($_POST['experience_years'] ?? '')) ? (int)trim($_POST['experience_years']) : null;

    // Handle license document upload
    $license_document = null;
    if (isset($_FILES['license_document']) && $_FILES['license_document']['error'] === UPLOAD_ERR_OK) {
        $license_document = 'Uploads/permis/' . uniqid('license_') . '-' . basename($_FILES['license_document']['name']);
        move_uploaded_file($_FILES['license_document']['tmp_name'], $license_document);
    }

    // Check for duplicate email or username
    $stmt = $pdo->prepare("SELECT driver_id FROM drivers WHERE (email = ? OR username = ?) AND driver_id != ?");
    $stmt->execute([$email, $username, $driver_id]);
    if ($stmt->fetch()) {
        $_SESSION['error'] = "Email or username already exists.";
        header("Location: profile.php");
        exit;
    }

    // Update driver
    $sql = "UPDATE drivers SET first_name = ?, last_name = ?, address = ?, phone = ?, email = ?, username = ?, license_number = ?, birth_date = ?, gender = ?, license_type = ?, experience_years = ?" . ($license_document ? ", license_document = ?" : "") . ($password ? ", password = ?" : "") . " WHERE driver_id = ?";
    $params = array_filter([
        $first_name, $last_name, $address, $phone, $email, $username, $license_number,
        $birth_date, $gender, $license_type, $experience_years, $license_document, $password, $driver_id
    ], function($param) { return $param !== null; });
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $_SESSION['success'] = "Profile updated successfully.";
    header("Location: profile.php");
    exit;

} elseif ($action == 'delete_profile') {
    // Clear driver_id in rentals
    $stmt = $pdo->prepare("UPDATE rentals SET driver_id = NULL WHERE driver_id = ?");
    $stmt->execute([$driver_id]);

    // Delete driver
    $stmt = $pdo->prepare("DELETE FROM drivers WHERE driver_id = ?");
    $stmt->execute([$driver_id]);

    session_destroy();
    $_SESSION['success'] = "Account deleted successfully.";
    header("Location: login.php");
    exit;

} elseif ($action == 'update_availability') {
    $availability = isset($_POST['availability']) ? 'Available' : 'Unavailable';
    $stmt = $pdo->prepare("UPDATE drivers SET availability = ? WHERE driver_id = ?");
    $stmt->execute([$availability, $driver_id]);

    $_SESSION['success'] = "Availability updated to $availability.";
    header("Location: index.php");
    exit;

} elseif ($action == 'accept_trip') {
    $rental_id = (int)($_POST['rental_id'] ?? 0);
    $stmt = $pdo->prepare("UPDATE rentals SET status = 'Confirmed' WHERE rental_id = ? AND driver_id = ? AND status = 'Pending'");
    $stmt->execute([$rental_id, $driver_id]);

    if ($stmt->rowCount() > 0) {
        $_SESSION['success'] = "Trip confirmed successfully.";
    } else {
        $_SESSION['error'] = "Failed to confirm trip or not pending.";
    }
    header("Location: trips.php");
    exit;

} elseif ($action == 'refuse_trip') {
    $rental_id = (int)($_POST['rental_id'] ?? 0);
    $stmt = $pdo->prepare("UPDATE rentals SET driver_id = NULL, status = 'Pending' WHERE rental_id = ? AND driver_id = ? AND status = 'Pending'");
    $stmt->execute([$rental_id, $driver_id]);

    if ($stmt->rowCount() > 0) {
        $_SESSION['success'] = "Trip refused successfully.";
    } else {
        $_SESSION['error'] = "Failed to refuse trip or not pending.";
    }
    header("Location: trips.php");
    exit;

} elseif ($action == 'report_issue') {
    $rental_id = (int)($_POST['rental_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $status = 'Open';
    $reported_date = date('Y-m-d');

    // Verify rental belongs to driver
    $stmt = $pdo->prepare("SELECT rental_id FROM rentals WHERE rental_id = ? AND driver_id = ?");
    $stmt->execute([$rental_id, $driver_id]);
    if (!$stmt->fetch()) {
        $_SESSION['error'] = "Invalid trip ID.";
        header("Location: issues.php");
        exit;
    }

    // Insert issue
    $stmt = $pdo->prepare("INSERT INTO issues (rental_id, description, status, reported_date) VALUES (?, ?, ?, ?)");
    $stmt->execute([$rental_id, $description, $status, $reported_date]);

    $_SESSION['success'] = "Issue reported successfully.";
    header("Location: issues.php");
    exit;

} else {
    $_SESSION['error'] = "Invalid action.";
    header("Location: index.php");
    exit;
}
?>
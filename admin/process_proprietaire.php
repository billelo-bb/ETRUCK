<?php
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    die("Connection error: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// Function to generate a unique filename
function generateUniqueFilename($prefix, $extension) {
    return $prefix . '_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
}

// Function to handle file uploads
function handleFileUpload($file, $type, $owner_id) {
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    if ($file['size'] > 2 * 1024 * 1024) { // 2MB limit
        return false;
    }
    $allowed_types = ['application/pdf', 'image/jpeg', 'image/png'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, $allowed_types)) {
        return false;
    }
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $prefix = ($type === 'identity') ? 'identity' : 'commercial';
    $filename = generateUniqueFilename($prefix, $extension);
    $subdir = ($type === 'identity') ? 'identity' : 'documents';
    $upload_dir = __DIR__ . '/MEMOIRE/owner/Uploads/' . $subdir . '/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    $destination = $upload_dir . $filename;
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return '/MEMOIRE/owner/Uploads/' . $subdir . '/' . $filename;
    }
    return false;
}

// Function to send email (placeholder)
function sendEmail($to, $subject, $message) {
    // Implement email sending logic (e.g., using PHPMailer or mail())
    // For now, assume it returns true on success
    return true;
}

// Initialize response
$response = ['status' => 'error', 'message' => 'Invalid request.'];

// Validate CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['error'] = 'Invalid CSRF token.';
    header('Location: Proprietaires.php');
    exit;
}

// Handle actions
if (isset($_POST['action'])) {
    $action = $_POST['action'];

    // Add Owner
    if ($action === 'add') {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $bank_account = trim($_POST['bank_account'] ?? '');

        // Server-side validation
        if (!preg_match('/^[A-Za-z\s]{1,50}$/', $first_name) || !preg_match('/^[A-Za-z\s]{1,50}$/', $last_name)) {
            $_SESSION['error'] = 'Names must contain letters and spaces only, up to 50 characters.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = 'Invalid email address.';
        } elseif (!preg_match('/^[0-9]{10,20}$/', $phone)) {
            $_SESSION['error'] = 'Phone number must be 10-20 digits.';
        } elseif (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
            $_SESSION['error'] = 'Username must be 3-50 characters, letters, numbers, or underscores.';
        } elseif (strlen($password) < 8) {
            $_SESSION['error'] = 'Password must be at least 8 characters.';
        } elseif ($bank_account && !preg_match('/^[A-Za-z0-9]{1,50}$/', $bank_account)) {
            $_SESSION['error'] = 'Bank account must be up to 50 characters, letters, or numbers.';
        } else {
            // Check for duplicate email or username
            $stmt = $conn->prepare("SELECT owner_id FROM owners WHERE email = ? OR username = ?");
            $stmt->bind_param("ss", $email, $username);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $_SESSION['error'] = 'Email or username already exists.';
            } else {
                // Handle file uploads
                $identity_path = handleFileUpload($_FILES['identity_document'] ?? null, 'identity', null);
                $commercial_path = handleFileUpload($_FILES['commercial_document'] ?? null, 'commercial', null);
                if ($identity_path === false || $commercial_path === false) {
                    $_SESSION['error'] = 'Invalid or oversized document upload.';
                } else {
                    // Insert owner with explicit Pending status
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $verification_status = 'Pending'; // Explicitly set to Pending
                    $stmt = $conn->prepare("
                        INSERT INTO owners (
                            first_name, last_name, address, phone, email, username, password,
                            bank_account, identity_document, commercial_document, verification_status, registration_date
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                    ");
                    $stmt->bind_param(
                        "sssssssssss",
                        $first_name,
                        $last_name,
                        $address,
                        $phone,
                        $email,
                        $username,
                        $hashed_password,
                        $bank_account,
                        $identity_path,
                        $commercial_path,
                        $verification_status
                    );
                    if ($stmt->execute()) {
                        // Verify the inserted status
                        $new_owner_id = $conn->insert_id;
                        $stmt = $conn->prepare("SELECT verification_status FROM owners WHERE owner_id = ?");
                        $stmt->bind_param("i", $new_owner_id);
                        $stmt->execute();
                        $result = $stmt->get_result()->fetch_assoc();
                        if ($result['verification_status'] !== 'Pending') {
                            error_log("Unexpected verification_status for owner_id $new_owner_id: " . $result['verification_status'] . " at " . date('Y-m-d H:i:s'));
                            $_SESSION['error'] = 'Owner added, but verification status is incorrect. Check logs.';
                        } else {
                            $_SESSION['success'] = 'Owner added successfully with Pending status.';
                        }
                    } else {
                        $_SESSION['error'] = 'Failed to add owner: ' . $conn->error;
                    }
                }
            }
            $stmt->close();
        }
    }

    // Edit Owner
    elseif ($action === 'edit') {
        $owner_id = $_POST['owner_id'] ?? '';
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $bank_account = trim($_POST['bank_account'] ?? '');
        $verification_status = $_POST['verification_status'] ?? '';

        // Server-side validation
        if (!preg_match('/^[A-Za-z\s]{1,50}$/', $first_name) || !preg_match('/^[A-Za-z\s]{1,50}$/', $last_name)) {
            $_SESSION['error'] = 'Names must contain letters and spaces only, up to 50 characters.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = 'Invalid email address.';
        } elseif (!preg_match('/^[0-9]{10,20}$/', $phone)) {
            $_SESSION['error'] = 'Phone number must be 10-20 digits.';
        } elseif (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
            $_SESSION['error'] = 'Username must be 3-50 characters, letters, numbers, or underscores.';
        } elseif ($password && strlen($password) < 8) {
            $_SESSION['error'] = 'Password must be at least 8 characters if provided.';
        } elseif ($bank_account && !preg_match('/^[A-Za-z0-9]{1,50}$/', $bank_account)) {
            $_SESSION['error'] = 'Bank account must be up to 50 characters, letters, or numbers.';
        } elseif (!in_array($verification_status, ['Pending', 'Verified', 'Rejected'])) {
            $_SESSION['error'] = 'Invalid verification status.';
        } else {
            // Check for duplicate email or username (excluding current owner)
            $stmt = $conn->prepare("SELECT owner_id FROM owners WHERE (email = ? OR username = ?) AND owner_id != ?");
            $stmt->bind_param("ssi", $email, $username, $owner_id);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $_SESSION['error'] = 'Email or username already exists.';
            } else {
                // Handle file uploads
                $identity_path = handleFileUpload($_FILES['identity_document'] ?? null, 'identity', $owner_id);
                $commercial_path = handleFileUpload($_FILES['commercial_document'] ?? null, 'commercial', $owner_id);
                if ($identity_path === false || $commercial_path === false) {
                    $_SESSION['error'] = 'Invalid or oversized document upload.';
                } else {
                    // Build update query
                    $updates = [];
                    $params = [];
                    $types = '';

                    $updates[] = "first_name = ?";
                    $params[] = $first_name;
                    $types .= 's';

                    $updates[] = "last_name = ?";
                    $params[] = $last_name;
                    $types .= 's';

                    $updates[] = "address = ?";
                    $params[] = $address;
                    $types .= 's';

                    $updates[] = "phone = ?";
                    $params[] = $phone;
                    $types .= 's';

                    $updates[] = "email = ?";
                    $params[] = $email;
                    $types .= 's';

                    $updates[] = "username = ?";
                    $params[] = $username;
                    $types .= 's';

                    if ($password) {
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $updates[] = "password = ?";
                        $params[] = $hashed_password;
                        $types .= 's';
                    }

                    $updates[] = "bank_account = ?";
                    $params[] = $bank_account;
                    $types .= 's';

                    $updates[] = "verification_status = ?";
                    $params[] = $verification_status;
                    $types .= 's';

                    if ($identity_path) {
                        $updates[] = "identity_document = ?";
                        $params[] = $identity_path;
                        $types .= 's';
                    }

                    if ($commercial_path) {
                        $updates[] = "commercial_document = ?";
                        $params[] = $commercial_path;
                        $types .= 's';
                    }

                    $params[] = $owner_id;
                    $types .= 'i';

                    $sql = "UPDATE owners SET " . implode(', ', $updates) . " WHERE owner_id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param($types, ...$params);
                    if ($stmt->execute()) {
                        $_SESSION['success'] = 'Owner updated successfully.';
                    } else {
                        $_SESSION['error'] = 'Failed to update owner: ' . $conn->error;
                    }
                }
            }
            $stmt->close();
        }
    }

    // Delete Owner
    elseif ($action === 'delete') {
        $owner_id = $_POST['owner_id'] ?? '';
        if (!is_numeric($owner_id)) {
            $_SESSION['error'] = 'Invalid owner ID.';
        } else {
            $stmt = $conn->prepare("DELETE FROM owners WHERE owner_id = ?");
            $stmt->bind_param("i", $owner_id);
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $_SESSION['success'] = 'Owner deleted successfully.';
                } else {
                    $_SESSION['error'] = 'Owner not found.';
                }
            } else {
                $_SESSION['error'] = 'Failed to delete owner: ' . $conn->error;
            }
            $stmt->close();
        }
    }

    // Accept Owner
    elseif ($action === 'accept') {
        $owner_id = $_POST['owner_id'] ?? '';
        if (!is_numeric($owner_id)) {
            $_SESSION['error'] = 'Invalid owner ID.';
        } else {
            $stmt = $conn->prepare("UPDATE owners SET verification_status = 'Verified' WHERE owner_id = ?");
            $stmt->bind_param("i", $owner_id);
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $_SESSION['success'] = 'Owner accepted successfully.';
                } else {
                    $_SESSION['error'] = 'Owner not found.';
                }
            } else {
                $_SESSION['error'] = 'Failed to accept owner: ' . $conn->error;
            }
            $stmt->close();
        }
    }

    // Reject Owner (delete)
    elseif ($action === 'reject') {
        $owner_id = $_POST['owner_id'] ?? '';
        if (!is_numeric($owner_id)) {
            $_SESSION['error'] = 'Invalid owner ID.';
        } else {
            $stmt = $conn->prepare("DELETE FROM owners WHERE owner_id = ?");
            $stmt->bind_param("i", $owner_id);
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $_SESSION['success'] = 'Owner rejected and deleted successfully.';
                } else {
                    $_SESSION['error'] = 'Owner not found.';
                }
            } else {
                $_SESSION['error'] = 'Failed to reject owner: ' . $conn->error;
            }
            $stmt->close();
        }
    }

    // Notify Owner
    elseif ($action === 'notify') {
        $owner_id = $_POST['owner_id'] ?? '';
        $email = $_POST['email'] ?? '';
        $title = trim($_POST['title'] ?? '');
        $message = trim($_POST['message'] ?? '');

        // Server-side validation
        if (!is_numeric($owner_id)) {
            $_SESSION['error'] = 'Invalid owner ID.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = 'Invalid email address.';
        } elseif (empty($title)) {
            $_SESSION['error'] = 'Notification title is required.';
        } elseif (strlen($message) < 5) {
            $_SESSION['error'] = 'Message must be at least 5 characters.';
        } else {
            // Log notification attempt
            error_log("Attempting to send notification for owner_id: $owner_id, email: $email, title: $title");
            // Insert into notifications table
            $delivery_type = 'email'; // Assume email delivery; adjust if needed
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
                // Insert into user_types to link to owner
                $stmt = $conn->prepare("
                    INSERT INTO user_types (notification_id, owner_id)
                    VALUES (?, ?)
                ");
                $stmt->bind_param("ii", $notification_id, $owner_id);
                if ($stmt->execute()) {
                    // Optionally send email
                    if (sendEmail($email, $title, $message)) {
                        $_SESSION['success'] = 'Notification sent successfully.';
                    } else {
                        $_SESSION['success'] = 'Notification stored, but email sending failed.';
                    }
                } else {
                    $_SESSION['error'] = 'Failed to link notification to owner: ' . $conn->error;
                }
            } else {
                $_SESSION['error'] = 'Failed to send notification: ' . $conn->error;
            }
            $stmt->close();
        }
    }
}

$conn->close();
header('Location: Proprietaires.php');
exit;
?>
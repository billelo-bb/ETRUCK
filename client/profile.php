<?php
ob_start();
session_start();

// Regenerate session ID to prevent fixation
if (!isset($_SESSION['created'])) {
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}

// Check if user is logged in
$isLoggedIn = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;

if (!$isLoggedIn) {
    header('Location:login.php');
    exit();
}

// Fetch user data
require_once 'db_connection.php';
$customer_id = $_SESSION['customer_id'];
$stmt = $pdo->prepare("
    SELECT first_name, last_name, email, phone, address, birth_date, gender, driver_license_number, license_expiry_date, username, license_document, identity_document
    FROM customers
    WHERE customer_id = :customer_id
");
$stmt->execute(['customer_id' => $customer_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header('Location: login.php');
    exit();
}

// Initialize variables to avoid undefined issues
$first_name = $user['first_name'];
$last_name = $user['last_name'];
$email = $user['email'];
$phone = $user['phone'];
$address = $user['address'];
$birth_date = $user['birth_date'];
$gender = $user['gender'];
$driver_license_number = $user['driver_license_number'];
$license_expiry_date = $user['license_expiry_date'];
$username = $user['username'];
$license_document = $user['license_document'];
$identity_document = $user['identity_document'];

// Handle form submission for profile update
$errors = [];
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $birth_date = trim($_POST['birth_date'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $driver_license_number = trim($_POST['driver_license_number'] ?? '');
    $license_expiry_date = trim($_POST['license_expiry_date'] ?? '');
    $username = trim($_POST['username'] ?? '');

    // Validation
    if (empty($first_name)) {
        $errors['first_name'] = "First name is required.";
    }
    if (empty($last_name)) {
        $errors['last_name'] = "Last name is required.";
    }
    if (empty($email)) {
        $errors['email'] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Invalid email format.";
    } else {
        // Check email uniqueness (exclude current user)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE email = ? AND customer_id != ?");
        $stmt->execute([$email, $customer_id]);
        if ($stmt->fetchColumn() > 0) {
            $errors['email'] = "Email is already taken.";
        }
    }
    if (empty($phone)) {
        $errors['phone'] = "Phone number is required.";
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $errors['phone'] = "Phone number must be exactly 10 digits.";
    }
    if (empty($address)) {
        $errors['address'] = "Address is required.";
    }
    if (empty($username)) {
        $errors['username'] = "Username is required.";
    } elseif (strlen($username) < 3) {
        $errors['username'] = "Username must be at least 3 characters.";
    } else {
        // Check username uniqueness (exclude current user)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE username = ? AND customer_id != ?");
        $stmt->execute([$username, $customer_id]);
        if ($stmt->fetchColumn() > 0) {
            $errors['username'] = "Username is already taken.";
        }
    }
    if (!empty($birth_date)) {
        $birthDate = new DateTime($birth_date);
        $today = new DateTime();
        $age = $today->diff($birthDate)->y;
        if ($age < 20) {
            $errors['birth_date'] = "You must be at least 20 years old.";
        }
    }
    if (!empty($license_expiry_date)) {
        $expiryDate = new DateTime($license_expiry_date);
        $minExpiry = (new DateTime())->modify('+2 years');
        if ($expiryDate < $minExpiry) {
            $errors['license_expiry_date'] = "License expiry must be at least 2 years in the future.";
        }
    }
    // Handle license document file upload
    if (!empty($_FILES['license_document']['name'])) {
        $file = $_FILES['license_document'];
        $allowed = ['pdf'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $errors['license_document'] = "Only PDF files are allowed.";
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $errors['license_document'] = "File size must not exceed 5MB.";
        } else {
            $uploadDir = '../Uploads/permis/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $newFileName = 'license_' . $customer_id . '_' . time() . '.' . $ext;
            $uploadPath = $uploadDir . $newFileName;
            if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
                $errors['license_document'] = "Failed to upload file.";
            } else {
                $license_document = $uploadPath;
            }
        }
    }
    // Handle identity document file upload
    if (!empty($_FILES['identity_document']['name'])) {
        $file = $_FILES['identity_document'];
        $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $errors['identity_document'] = "Only PDF, JPG, or PNG files are allowed.";
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $errors['identity_document'] = "File size must not exceed 5MB.";
        } else {
            $uploadDir = '../Uploads/identity/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $newFileName = 'identity_' . $customer_id . '_' . time() . '.' . $ext;
            $uploadPath = $uploadDir . $newFileName;
            if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
                $errors['identity_document'] = "Failed to upload file.";
            } else {
                $identity_document = $uploadPath;
            }
        }
    }

    if (empty($errors)) {
        try {
            // Simplified update query with explicit parameter binding
            $updateStmt = $pdo->prepare("
                UPDATE customers
                SET first_name = :first_name,
                    last_name = :last_name,
                    email = :email,
                    phone = :phone,
                    address = :address,
                    birth_date = :birth_date,
                    gender = :gender,
                    driver_license_number = :driver_license_number,
                    license_expiry_date = :license_expiry_date,
                    username = :username,
                    license_document = :license_document,
                    identity_document = :identity_document
                WHERE customer_id = :customer_id
            ");
            $params = [
                'first_name' => $first_name,
                'last_name' => $last_name,
                'email' => $email,
                'phone' => $phone,
                'address' => $address,
                'birth_date' => $birth_date ?: null,
                'gender' => $gender ?: null,
                'driver_license_number' => $driver_license_number ?: null,
                'license_expiry_date' => $license_expiry_date ?: null,
                'username' => $username,
                'license_document' => $license_document ?: null,
                'identity_document' => $identity_document ?: null,
                'customer_id' => $customer_id
            ];
            // Log parameters for debugging
            error_log("Update Parameters: " . print_r($params, true));
            $updateStmt->execute($params);

            // Refresh user data
            $stmt = $pdo->prepare("
                SELECT first_name, last_name, email, phone, address, birth_date, gender, driver_license_number, license_expiry_date, username, license_document, identity_document
                FROM customers
                WHERE customer_id = :customer_id
            ");
            $stmt->execute(['customer_id' => $customer_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            $success = "Profile updated successfully!";
        } catch (PDOException $e) {
            $errors['database'] = "Database error: " . $e->getMessage();
            error_log("PDO Error: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - E-TRUCK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style/style.css">
    <style>
        body {
            background: #f1f5f9;
            font-family: 'Poppins', sans-serif;
        }

        .form-control:focus {
            box-shadow: none;
            border-color: #3b82f6;
        }

        .profile-button {
            background: #3b82f6;
            box-shadow: none;
            border: none;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .profile-button:hover {
            background: #2563eb;
        }

        .edit-button {
            background: #10b981;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .edit-button:hover {
            background: #059669;
        }

        .labels {
            font-size: 12px;
            color: #4b5563;
        }

        .help-text {
            font-size: 11px;
            color: #6b7280;
            margin-top: 2px;
        }

        .error-text {
            font-size: 11px;
            color: #dc2626;
            margin-top: 2px;
        }

        .container {
            max-width: 1200px;
        }

        .border-right {
            border-right: 1px solid #e5e7eb;
        }

        @media (max-width: 768px) {
            .border-right {
                border-right: none;
                border-bottom: 1px solid #e5e7eb;
            }
        }

        input[type="date"]::-webkit-calendar-picker-indicator {
            cursor: pointer;
        }
         body {
            font-family: 'Poppins', sans-serif;
            background-color: #f3f4f6;
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }

        /* Navbar */
        #site-navbar {
            background: linear-gradient(135deg, #60A5FA 10%, #1E3A8A 0%, #60A5FA 100%);
            color: white;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transform: translateY(0);
            opacity: 1;
            transition: transform 0.5s ease, opacity 0.5s ease;
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 50;
        }

        #site-navbar.nav-hidden {
            transform: translateY(-100%);
            opacity: 0;
            pointer-events: none;
        }

        nav a {
            color: white;
            transition: color 0.3s ease;
        }

        nav a:hover {
            color: #ffffff;
        }

        /* Logo Styling */
        .logo {
            width: 80px;
            height: 70px;
            background-image: url('../img/logo-removebg-preview (3).png');
            background-size: cover;
            background-position: center;
            flex-shrink: 0;
            transition: transform 0.3s ease;
        }

        .logo:hover {
            transform: scale(1.1);
        }

        /* Menu Toggle Button */
        #menu-toggle {
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: transparent;
            border: 1px solid #080808;
            border-radius: 9999px;
            padding: 0.5rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease-in-out;
        }

        #menu-toggle:hover {
            background-color: #60A5FA;
            transform: scale(1.1);
        }

        /* Dropdown Menu */
        .dropdown-menu {
            transition: all 0.3s ease-in-out;
            transform: translateY(-10px);
            opacity: 0;
            pointer-events: none;
            position: absolute;
            right: 0;
            top: 100%;
            margin-top: 0.5rem;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .dropdown-menu.active {
            transform: translateY(0);
            opacity: 1;
            pointer-events: auto;
        }

        .dropdown-menu a {
            color: #000000;
            transition: all 0.3s ease;
            display: block;
            padding: 0.5rem 1rem;
        }

        .dropdown-menu a:hover {
            color: #000000;
            background-color: #e0f7fa;
        }

        .dropdown-menu hr {
            margin: 0.5rem 0;
            border-color: #040404;
        }

        /* Hero Section */
        #home {
            background: linear-gradient(135deg, #1E3A8A 0%, #60A5FA 100%);
            color: white;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        #particles-js {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: 0;
        }

        #home .container {
            padding: 2rem 1rem;
            position: relative;
            z-index: 2;
        }

        #home h1 {
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
            font-size: 3.5rem;
            color: #ffffff;
            background: linear-gradient(to right, #ffffff, #60A5FA);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
            line-height: 1.4;
            margin-bottom: 1rem;
        }

        #home p {
            font-size: 1.25rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
            margin-bottom: 1.5rem;
        }

        .hero-btn {
            background: linear-gradient(45deg, #2563EB, #10B981);
            color: white;
            padding: 12px 24px;
            border-radius: 9999px;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
        }

        .hero-btn::after {
            content: '\2192';
            margin-left: 8px;
            font-size: 1rem;
        }

        .hero-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.4);
        }

        .heroo-image {
            position: absolute;
            bottom: 0;
            right: 0;
            height: 450px;
            opacity: 0.9;
            z-index: 1;
        }

        /* Scroll Indicator */
        .scroll-indicator {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            transition: opacity 0.5s ease, transform 0.5s ease;
            opacity: 1;
            pointer-events: auto;
            animation: bounce 2s infinite;
            z-index: 2;
        }

        .scroll-indicator.hidden {
            opacity: 0;
            transform: translate(-50%, 20px);
            pointer-events: none;
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-10px); }
            60% { transform: translateY(-5px); }
        }

        /* Vehicles Section */
        .vehicle-card {
            transition: all 0.3s ease;
        }

        .vehicle-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
        }

        /* About Section */
        .transparent-rectangle {
            background-color: transparent;
            border: none;
            padding: 1rem;
            box-shadow: none;
        }

        #typing-text {
            min-height: 2rem;
            white-space: nowrap;
            color: black;
        }

        /* Footer */
        footer {
            background-color: #1e293b;
            color: white;
            padding: 2rem 0;
        }

        footer a {
            color: #94a3b8;
            transition: color 0.3s ease;
        }

        footer a:hover {
            color: #f8fafc;
        }

        /* Animations */
        .animate-fade-in {
            opacity: 0;
            transform: translateY(30px);
            animation: fadeIn 1s ease-out forwards;
        }

        @keyframes fadeIn {
            0% { opacity: 0; transform: translateY(30px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        .animate-slide-in {
            opacity: 0;
            transform: translateX(-10px);
            animation: slideIn 0.8s ease-out forwards;
        }

        @keyframes slideIn {
            0% { opacity: 0; transform: translateX(-10px); }
            100% { opacity: 1; transform: translateX(0); }
        }

        .animate-scale {
            transition: all 0.3s ease;
        }

        .animate-scale:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }

        .animate-on-scroll {
            opacity: 0;
            transform: translateY(50px);
            transition: opacity 0.6s ease-out, transform 0.6s ease-out;
        }

        .animate-on-scroll.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* Notification Circle */
        .notification-circle {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 60px;
            height: 60px;
            background-color: #10b981;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.5);
            cursor: pointer;
            z-index: 1000;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        /* Toast Notification */
        .toast {
            position: fixed;
            bottom: 25px;
            right: 90px;
            background-color: #ffffff;
            color: #10b981;
            padding: 12px 20px;
            border-radius: 8px;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.51);
            display: none;
            z-index: 1001;
            max-width: 500px;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
        }

        .toast.show {
            display: block;
            animation: emergeFromCircle 0.5s ease forwards;
        }

        .toast.hide {
            animation: returnToCircle 0.5s ease forwards;
        }

        @keyframes emergeFromCircle {
            0% {
                transform: translateX(70px) scale(0.2);
                opacity: 0;
            }
            100% {
                transform: translateX(0) scale(1);
                opacity: 1;
            }
        }

        @keyframes returnToCircle {
            0% {
                transform: translateX(0) scale(1);
                opacity: 1;
            }
            100% {
                transform: translateX(70px) scale(0.2);
                opacity: 0;
            }
        }

        /* Notification Button */
        #notification-btn {
            position: relative;
        }

        #notification-btn .notification-dot {
            position: absolute;
            top: -4px;
            right: -4px;
            width: 10px;
            height: 10px;
            background-color: #ef4444; /* Red color */
            border-radius: 50%;
            border: 2px solid #ffffff; /* White border for contrast */
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            #home h1 {
                font-size: 2.5rem;
            }
            #home p {
                font-size: 1rem;
            }
            .heroo-image {
                height: 300px;
            }
            .hero-btn {
                padding: 10px 20px;
            }
            .logo {
                width: 60px;
                height: 50px;
            }
        }

        @media (max-width: 480px) {
            #home h1 {
                font-size: 2rem;
            }
            .heroo-image {
                height: 250px;
            }
        }

        section {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        #notification-btn:hover {
            background-color: rgb(108, 150, 201);
            transform: scale(1.1);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.51);
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav id="site-navbar" class="fixed w-full top-0 z-50 shadow-lg transition-transform duration-500 bg-blue-600">
        <div class="container mx-auto px-4 py-2 flex justify-between items-center">
            <div class="flex items-center">
                <div class="logo" style="width: 60px; height: 50px;"></div>
            </div>
            <div class="hidden md:flex space-x-4 text-base">
        <a href="index.php" class="hover:text-blue-200">Home</a>
                <a href="vehicles.php" class="hover:text-blue-200">Vehicles</a>
                <a href="index.php#about" class="hover:text-blue-200">About</a>
                <a href="reservations.php" class="hover:text-blue-200">My Reservations</a>
                <a href="favorites.php" class="hover:text-blue-200">favorites</a>
            </div>
            <div class="relative animate-slide-in">
                <button id="menu-toggle" class="flex items-center space-x-1 px-2 py-1 bg-white rounded-full shadow-md focus:outline-none">
                    <img src="../img/profile.png" alt="Profile" class="h-7 w-7 rounded-full profile-icon">
                    <svg class="w-5 h-5 text-gray-700" fill="none" stroke="currentColor" viewBox="0 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path>
                    </svg>
                </button>
                <div id="dropdown" class="dropdown-menu absolute right-0 mt-2 w-48 bg-white text-gray-800 rounded-lg shadow-xl">
                    <div class="px-4 py-2">
                        <a href="profile.php" class="block px-2 py-1 hover:bg-blue-100 transition-colors duration-200">Profile</a>
                        <a href="favorites.php" class="block px-2 py-1 hover:bg-blue-100">favorites</a>

                    </div>
                    <hr class="border-t border-gray-200 my-1">
                    <div class="px-4 py-2">
                    <a href="reservations.php" class="block px-2 py-1 hover:bg-blue-100">my Reservations</a>
                                                            <a href="payment.php" class="block px-2 py-1 hover:bg-blue-100">payment</a>

                    <a href="logout.php" class="block px-2 py-1 hover:bg-blue-100 transition-colors duration-200">log out</a>

                       </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Profile Section -->
    <section class="py-16">
        <div class="container rounded bg-white mt-20 mb-5 mx-auto">
            <div class="row flex flex-wrap">
                <!-- Profile Picture and Basic Info -->
                <div class="w-full md:w-1/3 border-right">
                    <div class="d-flex flex-column align-items-center text-center p-3 py-5">
                        <img class="rounded-circle mt-5" width="150px" src="https://st3.depositphotos.com/15648834/17930/v/600/depositphotos_179308454-stock-illustration-unknown-person-silhouette-glasses-profile.jpg" alt="Profile">
                        <span class="font-weight-bold text-lg"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></span>
                        <span class="text-gray-500"><?php echo htmlspecialchars($user['email']); ?></span>
                    </div>
                </div>
                <!-- Profile Details -->
                <div class="w-full md:w-2/3 border-right">
                    <div class="p-3 py-5">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4 class="text-right text-2xl font-semibold text-gray-800">Profile Details</h4>
                        </div>
                        <?php if ($success): ?>
                            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4">
                                <p><?php echo htmlspecialchars($success); ?></p>
                            </div>
                        <?php endif; ?>
                        <?php if (isset($errors['database'])): ?>
                            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4">
                                <p><?php echo htmlspecialchars($errors['database']); ?></p>
                            </div>
                        <?php endif; ?>
                        <div class="row mt-2">
                            <div class="w-full md:w-1/2 px-2">
                                <label class="labels">First Name</label>
                                <p class="form-control bg-gray-100 p-2"><?php echo htmlspecialchars($user['first_name']); ?></p>
                            </div>
                            <div class="w-full md:w-1/2 px-2">
                                <label class="labels">Last Name</label>
                                <p class="form-control bg-gray-100 p-2"><?php echo htmlspecialchars($user['last_name']); ?></p>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="w-full px-2">
                                <label class="labels">Username</label>
                                <p class="form-control bg-gray-100 p-2"><?php echo htmlspecialchars($user['username']); ?></p>
                            </div>
                            <div class="w-full px-2">
                                <label class="labels">Email</label>
                                <p class="form-control bg-gray-100 p-2"><?php echo htmlspecialchars($user['email']); ?></p>
                            </div>
                            <div class="w-full px-2">
                                <label class="labels">Phone Number</label>
                                <p class="form-control bg-gray-100 p-2"><?php echo htmlspecialchars($user['phone']); ?></p>
                            </div>
                            <div class="w-full px-2">
                                <label class="labels">Address</label>
                                <p class="form-control bg-gray-100 p-2"><?php echo htmlspecialchars($user['address']); ?></p>
                            </div>
                            <div class="w-full px-2">
                                <label class="labels">Birth Date</label>
                                <p class="form-control bg-gray-100 p-2"><?php echo htmlspecialchars($user['birth_date'] ?: 'Not set'); ?></p>
                            </div>
                            <div class="w-full px-2">
                                <label class="labels">Gender</label>
                                <p class="form-control bg-gray-100 p-2"><?php echo htmlspecialchars($user['gender'] === 'M' ? 'Male' : ($user['gender'] === 'F' ? 'Female' : 'Not set')); ?></p>
                            </div>
                            <div class="w-full px-2">
                                <label class="labels">Driver License Number</label>
                                <p class="form-control bg-gray-100 p-2"><?php echo htmlspecialchars($user['driver_license_number'] ?: 'Not set'); ?></p>
                            </div>
                            <div class="w-full px-2">
                                <label class="labels">License Expiry Date</label>
                                <p class="form-control bg-gray-100 p-2"><?php echo htmlspecialchars($user['license_expiry_date'] ?: 'Not set'); ?></p>
                            </div>
                            <div class="w-full px-2">
                                <label class="labels">License Document</label>
                                <p class="form-control bg-gray-100 p-2">
                                    <?php if ($user['license_document']): ?>
                                        <a href="<?php echo htmlspecialchars($user['license_document']); ?>" target="_blank" class="text-blue-600 hover:underline">View Document</a>
                                    <?php else: ?>
                                        Not set
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div class="w-full px-2">
                                <label class="labels">Identity Document</label>
                                <p class="form-control bg-gray-100 p-2">
                                    <?php if ($user['identity_document']): ?>
                                        <a href="<?php echo htmlspecialchars($user['identity_document']); ?>" target="_blank" class="text-blue-600 hover:underline">View Document</a>
                                    <?php else: ?>
                                        Not set
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                        <!-- Edit Button -->
                        <div class="mt-5 text-center">
                            <button class="edit-button" type="button" onclick="showEditForm()">Edit Profile</button>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Edit Form (Hidden by Default) -->
            <div class="row flex flex-wrap" id="edit-form" style="display: <?php echo !empty($errors) ? 'block' : 'none'; ?>;">
                <div class="w-full md:w-1/3 border-right"></div>
                <div class="w-full md:w-2/3 border-right">
                    <div class="p-3 py-5">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4 class="text-right text-2xl font-semibold text-gray-800">Edit Profile</h4>
                        </div>
                        <form method="POST" action="profile.php" enctype="multipart/form-data">
                            <div class="row mt-2">
                                <div class="w-full md:w-1/2 px-2">
                                    <label class="labels">First Name</label>
                                    <input type="text" class="form-control w-full p-2 border rounded" name="first_name" value="<?php echo htmlspecialchars($first_name); ?>" required>
                                    <p class="help-text">Enter your first name.</p>
                                    <?php if (isset($errors['first_name'])): ?>
                                        <p class="error-text"><?php echo htmlspecialchars($errors['first_name']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="w-full md:w-1/2 px-2">
                                    <label class="labels">Last Name</label>
                                    <input type="text" class="form-control w-full p-2 border rounded" name="last_name" value="<?php echo htmlspecialchars($last_name); ?>" required>
                                    <p class="help-text">Enter your last name.</p>
                                    <?php if (isset($errors['last_name'])): ?>
                                        <p class="error-text"><?php echo htmlspecialchars($errors['last_name']); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="w-full px-2">
                                    <label class="labels">Username</label>
                                    <input type="text" class="form-control w-full p-2 border rounded" name="username" id="username" value="<?php echo htmlspecialchars($username); ?>" required>
                                    <p class="help-text">Choose a unique username (at least 3 characters).</p>
                                    <p id="username-error" class="error-text hidden"></p>
                                    <?php if (isset($errors['username'])): ?>
                                        <p class="error-text"><?php echo htmlspecialchars($errors['username']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="w-full px-2">
                                    <label class="labels">Email</label>
                                    <input type="email" class="form-control w-full p-2 border rounded" name="email" id="email" value="<?php echo htmlspecialchars($email); ?>" required>
                                    <p class="help-text">Enter a valid email address.</p>
                                    <p id="email-error" class="error-text hidden"></p>
                                    <?php if (isset($errors['email'])): ?>
                                        <p class="error-text"><?php echo htmlspecialchars($errors['email']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="w-full px-2">
                                    <label class="labels">Phone Number</label>
                                    <input type="text" class="form-control w-full p-2 border rounded" name="phone" value="<?php echo htmlspecialchars($phone); ?>" required>
                                    <p class="help-text">Enter a 10-digit phone number (e.g., 0551234567).</p>
                                    <?php if (isset($errors['phone'])): ?>
                                        <p class="error-text"><?php echo htmlspecialchars($errors['phone']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="w-full px-2">
                                    <label class="labels">Address</label>
                                    <input type="text" class="form-control w-full p-2 border rounded" name="address" value="<?php echo htmlspecialchars($address); ?>" required>
                                    <p class="help-text">Enter your full address.</p>
                                    <?php if (isset($errors['address'])): ?>
                                        <p class="error-text"><?php echo htmlspecialchars($errors['address']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="w-full px-2">
                                    <label class="labels">Birth Date</label>
                                    <input type="date" class="form-control w-full p-2 border rounded" name="birth_date" id="birth_date" value="<?php echo htmlspecialchars($birth_date); ?>">
                                    <p class="help-text">Select your birth date (must be at least 20 years ago).</p>
                                    <?php if (isset($errors['birth_date'])): ?>
                                        <p class="error-text"><?php echo htmlspecialchars($errors['birth_date']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="w-full px-2">
                                    <label class="labels">Gender</label>
                                    <select class="form-control w-full p-2 border rounded" name="gender">
                                        <option value="" <?php echo empty($gender) ? 'selected' : ''; ?>>Select Gender</option>
                                        <option value="M" <?php echo $gender === 'M' ? 'selected' : ''; ?>>Male</option>
                                        <option value="F" <?php echo $gender === 'F' ? 'selected' : ''; ?>>Female</option>
                                    </select>
                                    <p class="help-text">Select your gender (optional).</p>
                                </div>
                                <div class="w-full px-2">
                                    <label class="labels">Driver License Number</label>
                                    <input type="text" class="form-control w-full p-2 border rounded" name="driver_license_number" value="<?php echo htmlspecialchars($driver_license_number ?: ''); ?>">
                                    <p class="help-text">Enter your driver license number (optional).</p>
                                </div>
                                <div class="w-full px-2">
                                    <label class="labels">License Expiry Date</label>
                                    <input type="date" class="form-control w-full p-2 border rounded" name="license_expiry_date" id="license_expiry_date" value="<?php echo htmlspecialchars($license_expiry_date ?: ''); ?>">
                                    <p class="help-text">Select the expiry date (must be at least 2 years in the future).</p>
                                    <?php if (isset($errors['license_expiry_date'])): ?>
                                        <p class="error-text"><?php echo htmlspecialchars($errors['license_expiry_date']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="w-full px-2">
                                    <label class="labels">License Document</label>
                                    <input type="file" class="form-control w-full p-2 border rounded" name="license_document" accept=".pdf">
                                    <p class="help-text">Upload a PDF of your driver license (optional, max 5MB).</p>
                                    <?php if ($license_document): ?>
                                        <p class="help-text">Current: <a href="<?php echo htmlspecialchars($license_document); ?>" target="_blank" class="text-blue-600 hover:underline">View Document</a></p>
                                    <?php endif; ?>
                                    <?php if (isset($errors['license_document'])): ?>
                                        <p class="error-text"><?php echo htmlspecialchars($errors['license_document']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="w-full px-2">
                                    <label class="labels">Identity Document</label>
                                    <input type="file" class="form-control w-full p-2 border rounded" name="identity_document" accept=".pdf,.jpg,.jpeg,.png">
                                    <p class="help-text">Upload a PDF, JPG, or PNG of your identity document (optional, max 5MB).</p>
                                    <?php if ($identity_document): ?>
                                        <p class="help-text">Current: <a href="<?php echo htmlspecialchars($identity_document); ?>" target="_blank" class="text-blue-600 hover:underline">View Document</a></p>
                                    <?php endif; ?>
                                    <?php if (isset($errors['identity_document'])): ?>
                                        <p class="error-text"><?php echo htmlspecialchars($errors['identity_document']); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="mt-5 text-center">
                                <button class="profile-button" type="submit">Save Profile</button>
                                <button class="edit-button ml-2" type="button" onclick="hideEditForm()">Cancel</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-6">
        <div class="container mx-auto px-4 text-center">
            <p class="animate-on-scroll">© 2025 E-TRUCK. All rights reserved.</p>
            <div class="mt-4 flex justify-center space-x-4 animate-on-scroll" style="animation-delay: 0.2s;">
                <a href="index.php#about" class="hover:text-blue-300">About</a>
                <a href="terms.php" class="hover:text-blue-300">Terms</a>
                <a href="privacy.php" class="hover:text-blue-300">Privacy</a>
            </div>
        </div>
    </footer>

    <script src="../script/script.js"></script>
    <script>
        function showEditForm() {
            document.getElementById('edit-form').style.display = 'block';
            document.querySelector('.row:first-child').style.display = 'none';
        }

        function hideEditForm() {
            document.getElementById('edit-form').style.display = 'none';
            document.querySelector('.row:first-child').style.display = 'flex';
        }

        // Restrict birth date (at least 20 years ago)
        const birthDateInput = document.getElementById('birth_date');
        const today = new Date();
        const maxBirthDate = new Date(today.getFullYear() - 20, today.getMonth(), today.getDate());
        birthDateInput.max = maxBirthDate.toISOString().split('T')[0];

        // Restrict license expiry date (at least 2 years in the future)
        const licenseExpiryInput = document.getElementById('license_expiry_date');
        const minExpiryDate = new Date(today.getFullYear() + 2, today.getMonth(), today.getDate());
        licenseExpiryInput.min = minExpiryDate.toISOString().split('T')[0];

        // Real-time email and username validation
        const emailInput = document.getElementById('email');
        const usernameInput = document.getElementById('username');
        const emailError = document.getElementById('email-error');
        const usernameError = document.getElementById('username-error');

        async function checkAvailability(field, value) {
            const formData = new FormData();
            formData.append(field, value);
            try {
                const response = await fetch('check_availability.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                return data;
            } catch (error) {
                console.error('Error:', error);
                return { error: 'Network error' };
            }
        }

        emailInput.addEventListener('input', async () => {
            const email = emailInput.value;
            if (email) {
                const data = await checkAvailability('email', email);
                emailError.classList.toggle('hidden', !data.error && data.emailAvailable);
                emailError.textContent = data.error || (data.emailAvailable ? '' : 'Email is already taken.');
            } else {
                emailError.classList.add('hidden');
                emailError.textContent = '';
            }
        });

        usernameInput.addEventListener('input', async () => {
            const username = usernameInput.value;
            if (username) {
                const data = await checkAvailability('username', username);
                usernameError.classList.toggle('hidden', !data.error && data.usernameAvailable);
                usernameError.textContent = data.error || (data.usernameAvailable ? '' : 'Username is already taken.');
            } else {
                usernameError.classList.add('hidden');
                usernameError.textContent = '';
            }
        });
    </script>
</body>
</html>
<?php ob_end_flush(); ?>
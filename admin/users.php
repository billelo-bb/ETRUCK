<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['user_type'] !== 'admin') {
    header('Location: admin_login.php');
    exit;
}
$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    die("Connection error: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle search
$search_query = "";
$search_param = "";
if (isset($_POST['search']) && !empty(trim($_POST['search']))) {
    $search_param = "%" . trim($_POST['search']) . "%";
    $search_query = "WHERE LOWER(first_name) LIKE LOWER(?) OR LOWER(last_name) LIKE LOWER(?)";
}

// Pagination
$per_page = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $per_page;

// Count total records
$count_sql = "SELECT COUNT(*) as total FROM customers $search_query";
$count_stmt = $conn->prepare($count_sql);
if ($search_query) {
    $count_stmt->bind_param("ss", $search_param, $search_param);
}
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();
$total_pages = ceil($total_records / $per_page);

// Fetch customers
$sql = "SELECT * FROM customers $search_query ORDER BY first_name LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
if ($search_query) {
    $stmt->bind_param("ssii", $search_param, $search_param, $per_page, $offset);
} else {
    $stmt->bind_param("ii", $per_page, $offset);
}
$stmt->execute();
$result = $stmt->get_result();

// Check if there are any pending customers
$pending_sql = "SELECT COUNT(*) as pending_count FROM customers WHERE status = 'Pending'";
$pending_result = $conn->query($pending_sql);
$has_pending = $pending_result->fetch_assoc()['pending_count'] > 0;

// Function to adjust document path
function adjustDocumentPath($path) {
    if (!$path) return '';
    // Extract filename from path (handles both old '../Uploads/...' and new '/MEMOIRE/client/Uploads/...')
    $filename = basename($path);
    // Return new path under /MEMOIRE/client/Uploads/
    return "/MEMOIRE/Uploads/identity/{$filename}";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Customers</title>
    <link href='https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css' rel='stylesheet'>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Lato:wght@400;700&family=Poppins:wght@400;500;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; }
        a { text-decoration: none; }
        li { list-style: none; }
        :root {
            --poppins: 'Poppins', sans-serif;
            --lato: 'Lato', sans-serif;
            --light: #F9F9F9;
            --blue: #3C91E6;
            --grey: #eee;
            --dark-grey: #AAAAAA;
            --dark: #342E37;
            --red: #DB504A;
            --yellow: #ffc107;
            --green: #28a745;
        }
        html { overflow-x: hidden; }
        body {
            background: var(--grey);
            overflow-x: hidden;
            font-family: var(--lato);
            display: flex;
            height: 100vh;
        }
        .sidebar {
            width: 250px;
            background-color: #ffffff;
            padding: 30px 20px;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
        }
        .sidebar h2 {
            font-size: 24px;
            margin-bottom: 30px;
            color: #3b60f7;
            text-align: center;
        }
        .sidebar a {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: #333;
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 8px;
            transition: 0.3s;
            font-size: 16px;
        }
        .sidebar a.active, .sidebar a:hover {
            background-color: #e6f2ff;
            color: #3b60f7;
        }
        .sidebar i {
            margin-right: 10px;
        }
        #content {
            flex: 1;
            padding: 40px;
            transition: .3s ease;
        }
        #content main {
            width: 100%;
            padding: 36px 24px;
            font-family: var(--poppins);
            max-height: calc(100vh - 56px);
            overflow-y: auto;
        }
        #content main .head-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            grid-gap: 16px;
            flex-wrap: wrap;
        }
        #content main .head-title .left h1 {
            font-size: 36px;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--dark);
        }
        #content main .btn-add {
            height: 36px;
            padding: 0 16px;
            border-radius: 36px;
            background: var(--blue);
            color: var(--light);
            display: flex;
            align-items: center;
            grid-gap: 10px;
            font-weight: 500;
        }
        #content main .table-data {
            display: flex;
            flex-wrap: wrap;
            grid-gap: 24px;
            margin-top: 24px;
            width: 100%;
            color: var(--dark);
        }
        #content main .table-data > div {
            border-radius: 20px;
            background: var(--light);
            padding: 24px;
            width: 100%;
            overflow-x: hidden;
        }
        #content main .table-data .head {
            justify-content: space-between;
            display: flex;
            align-items: center;
            grid-gap: 16px;
            margin-bottom: 24px;
        }
        #content main .table-data .head h3 {
            font-size: 24px;
            font-weight: 600;
        }
        #content main .table-data .head .form-input {
            position: relative;
            display: flex;
            align-items: center;
        }
        #content main .table-data .head .form-input input {
            padding: 8px 40px 8px 12px;
            border: 1px solid var(--dark-grey);
            border-radius: 20px;
            font-size: 14px;
            width: 250px;
        }
        #content main form .form-input {
            display: flex;
            align-items: center;
            height: 36px;
        }
        #content main form .form-input input {
            flex-grow: 1;
            padding: 0 16px;
            height: 100%;
            border: none;
            background: var(--grey);
            border-radius: 36px 0 0 36px;
            outline: none;
            width: 100%;
            color: var(--dark);
        }
        #content main form .form-input button {
            width: 36px;
            height: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            background: var(--blue);
            color: var(--light);
            font-size: 18px;
            border: none;
            outline: none;
            border-radius: 36px;
            cursor: pointer;
        }
        #content main .table-data .Table table {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }
        #content main .table-data .Table table th {
            padding-bottom: 12px;
            font-size: 13px;
            text-align: left;
            border-bottom: 1px solid var(--grey);
            white-space: nowrap;
        }
        #content main .table-data .Table table td {
            padding: 16px 8px;
            word-wrap: break-word;
            max-width: 200px;
        }
        #content main .table-data .Table table td a {
            display: inline-block;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        #content main .table-data .Table table tbody tr:hover {
            background: var(--grey);
        }
        #content main .table-data .Table table .action-buttons {
            display: flex;
            flex-wrap: nowrap;
            gap: 8px;
        }
        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 999;
        }
        .modal {
            background: var(--light);
            padding: 25px 30px;
            border-radius: 10px;
            max-width: 600px;
            width: 90%;
            box-shadow: 0 0 15px rgba(0,0,0,0.3);
            position: relative;
            overflow-y: auto;
            max-height: 90vh;
        }
        .modal.confirmation-modal {
            max-width: 400px;
        }
        .close-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            cursor: pointer;
            font-size: 20px;
            border: none;
            background: none;
            color: var(--dark);
        }
        .modal h2 {
            margin-top: 0;
            text-align: left;
            color: var(--dark);
        }
        .user-details {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            margin: 20px 0 12px 0;
            gap: 10px; /* Add gap between fields */
        }
        .user-details .input-box {
            margin-bottom: 15px;
            width: calc(100% - 10px);
        }
        .user-details .input-box span.details {
            display: block;
            font-weight: 500;
            margin-bottom: 5px;
            color: var(--dark);
        }
        .user-details .input-box input,
        .user-details .input-box textarea,
        .user-details .input-box select {
            height: 45px;
            width: 100%;
            outline: none;
            font-size: 16px;
            border-radius: 5px;
            padding: 0 15px;
            border: 1px solid var(--dark-grey);
            border-bottom-width: 2px;
            transition: all 0.3s ease;
        }
        .user-details .input-box textarea {
            height: 100px;
            padding: 10px 15px;
            resize: vertical;
        }
        .user-details .input-box input:focus,
        .user-details .input-box input:valid,
        .user-details .input-box textarea:focus,
        .user-details .input-box textarea:valid,
        .user-details .input-box select:focus,
        .user-details .input-box select:valid {
            border-color: var(--blue);
        }
        .user-details .view-box {
            margin-bottom: 15px;
            width: calc(50% - 10px);
            background: var(--grey); /* Light background for each field */
            padding: 12px;
            border-radius: 5px;
            transition: background 0.3s ease;
            position: relative; /* For potential icons */
        }
        .user-details .view-box:hover {
            background: #e6f2ff; /* Light blue hover effect */
        }
        .user-details .view-box span.details {
            display: block;
            font-weight: 600; /* Bolder labels */
            font-size: 14px;
            margin-bottom: 8px;
            color: var(--dark);
            text-transform: uppercase; /* Uppercase for emphasis */
            letter-spacing: 0.5px;
        }
        .user-details .view-box span.value {
            font-size: 16px;
            color: var(--dark);
            word-break: break-word; /* Handle long text */
        }
        .user-details .view-box span.value a {
            color: var(--blue);
            text-decoration: underline;
            transition: color 0.3s ease;
        }
        .user-details .view-box span.value a:hover {
            color: #2a7cc7; /* Darker blue on hover */
        }
        /* Status badge styling */
        .user-details .view-box#view_status_box span.value {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 500;
        }
        .user-details .view-box#view_status_box span.value.Accepted {
            background: var(--green);
            color: var(--light);
        }
        .user-details .view-box#view_status_box span.value.Pending {
            background: var(--yellow);
            color: var(--dark);
        }
        .user-details .view-box#view_status_box span.value.Blocked {
            background: var(--red);
            color: var(--light);
        }
        /* Optional icons for key fields */
        .user-details .view-box#view_email_box::before,
        .user-details .view-box#view_phone_box::before {
            content: '';
            font-family: 'Boxicons';
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 18px;
            color: var(--blue);
        }
        .user-details .view-box#view_email_box::before {
            content: '\eb43'; /* Boxicons envelope icon */
        }
        .user-details .view-box#view_phone_box::before {
            content: '\ed42'; /* Boxicons phone icon */
        }
        .user-details .view-box#view_email_box,
        .user-details .view-box#view_phone_box {
            padding-left: 36px; /* Space for icon */
        }
        form .button {
            height: 45px;
            margin-top: 20px;
        }
        form .button input {
            height: 100%;
            width: 100%;
            border-radius: 5px;
            border: none;
            color: var(--light);
            font-size: 18px;
            font-weight: 500;
            letter-spacing: 1px;
            cursor: pointer;
            transition: all 0.3s ease;
            background: var(--blue);
        }
        form .button input:hover {
            background: #2a7cc7;
        }
        .confirmation-buttons {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
        }
        .confirmation-buttons input[type="submit"] {
            width: 48%;
            height: 45px;
            border-radius: 5px;
            border: none;
            color: var(--light);
            font-size: 18px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            background: var(--blue);
        }
        .confirmation-buttons input[type="submit"]:hover {
            background: #2a7cc7;
        }
        .confirmation-buttons input[type="button"] {
            width: 48%;
            height: 45px;
            border-radius: 5px;
            border: 1px solid var(--dark-grey);
            background: var(--light);
            color: var(--dark);
            font-size: 18px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .confirmation-buttons input[type="button"]:hover {
            background: var(--grey);
        }
        .confirmation-message {
            font-size: 16px;
            color: var(--dark);
            margin-bottom: 20px;
        }
        .pagination {
            margin-top: 20px;
            display: flex;
            justify-content: center;
            grid-gap: 10px;
        }
        .pagination a {
            padding: 8px 16px;
            border-radius: 5px;
            background: var(--light);
            color: var(--dark);
            text-decoration: none;
            border: 1px solid var(--dark-grey);
        }
        .pagination a.active,
        .pagination a:hover {
            background: var(--blue);
            color: var(--light);
        }
        .custom-alert {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            padding: 15px 30px;
            border-radius: 8px;
            color: var(--light);
            font-size: 16px;
            font-weight: 500;
            text-align: center;
            z-index: 10000;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            opacity: 0;
            animation: fadeIn 0.4s ease-out forwards;
        }
        .custom-alert.success {
            background: #28a745;
        }
        .custom-alert.error {
            background: #DB504A;
        }
        @keyframes fadeIn {
            from { opacity: 0; top: 10px; }
            to { opacity: 1; top: 20px; }
        }
        .action-buttons button {
            background: none;
            border: none;
            cursor: pointer;
            margin-right: 10px;
        }
        .action-buttons .view-btn i {
            color: #28a745;
            font-size: 18px;
        }
        .action-buttons .edit-btn i {
            color: var(--blue);
            font-size: 18px;
        }
        .action-buttons .delete-btn i {
            color: var(--red);
            font-size: 18px;
        }
        .action-buttons .notify-btn i {
            color: var(--yellow);
            font-size: 18px;
        }
        @media (max-width: 584px) {
            .user-details .input-box,
            .user-details .view-box {
                width: 100%; /* Stack fields on mobile */
                padding: 10px; /* Slightly less padding */
            }
            .user-details .view-box#view_email_box,
            .user-details .view-box#view_phone_box {
                padding-left: 34px; /* Adjust for icon on mobile */
            }
            .sidebar {
                width: 200px;
            }
            #content {
                padding: 20px;
            }
            .modal.confirmation-modal {
                max-width: 90%;
            }
            #content main .table-data .Table table td {
                max-width: 100px;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>Admin Dashboard</h2>
        <a href="Dashboard.php"><i class='bx bxs-dashboard'></i>Dashboard</a>
        <a href="users.php" class="active"><i class='bx bxs-group'></i>Customers</a>
        <a href="Proprietaires.php"><i class='bx bxs-group'></i>Owners</a>
        <a href="Chauffeur.php"><i class='bx bxs-user'></i>Drivers</a>
        <a href="Vehicles.php"><i class='bx bxs-car'></i>Vehicles</a>
        <a href="reservations.php"><i class='bx bxs-calendar-check'></i>Reservations</a>
        <a href="payment.php"><i class='bx bxs-wallet'></i>Payments</a>
        <a href="notifications.php"><i class='bx bxs-bell'></i>Notifications</a>
     
        <a href="logout.php"><i class='bx bxs-log-out-circle'></i>Logout</a>
    </div>

    <section id="content">
        <main>
            <div class="head-title">
                <div class="left">
                    <h1>Customers</h1>
                </div>
                <a href="#" class="btn-add" onclick="openModal()">
                    <i class='bx bx-plus'></i>
                    <span class="text">Add Customer</span>
                </a>
            </div>

            <div class="alert-container">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="custom-alert success"><?php echo htmlspecialchars($_SESSION['success']); ?></div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="custom-alert error"><?php echo htmlspecialchars($_SESSION['error']); ?></div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
            </div>

            <div class="overlay" id="addModal">
                <div class="modal">
                    <button class="close-btn" onclick="closeModal()">×</button>
                    <h2>Add Customer</h2>
                    <form method="post" action="process_client.php" enctype="multipart/form-data" onsubmit="return validateAddForm()">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="user-details">
                            <div class="input-box">
                                <span class="details">First Name</span>
                                <input type="text" name="first_name" pattern="[A-Za-z\s]{1,50}" title="Letters and spaces only, up to 50 characters" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Last Name</span>
                                <input type="text" name="last_name" pattern="[A-Za-z\s]{1,50}" title="Letters and spaces only, up to 50 characters" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Address</span>
                                <input type="text" name="address">
                            </div>
                            <div class="input-box">
                                <span class="details">Phone</span>
                                <input type="tel" name="phone" pattern="[0-9]{10,20}" title="Enter a 10-20 digit phone number" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Email</span>
                                <input type="email" name="email" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Username</span>
                                <input type="text" name="username" pattern="[A-Za-z0-9_]{3,50}" title="3-50 characters, letters, numbers, or underscores" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Password</span>
                                <input type="password" name="password" pattern=".{8,}" title="At least 8 characters" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Birth Date</span>
                                <input type="date" name="birth_date">
                            </div>
                            <div class="input-box">
                                <span class="details">Gender</span>
                                <select name="gender">
                                    <option value="">Select</option>
                                    <option value="M">Male</option>
                                    <option value="F">Female</option>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Driver License Number</span>
                                <input type="text" name="driver_license_number" pattern="[A-Za-z0-9]{1,50}" title="Up to 50 characters, letters, or numbers">
                            </div>
                            <div class="input-box">
                                <span class="details">License Expiry Date</span>
                                <input type="date" name="license_expiry_date">
                            </div>
                            <div class="input-box">
                                <span class="details">Identity Document (PDF/Image, max 2MB)</span>
                                <input type="file" name="identity_document" accept=".pdf,.jpg,.jpeg,.png" required>
                            </div>
                            <div class="input-box">
                                <span class="details">License Document (PDF/Image, max 2MB)</span>
                                <input type="file" name="license_document" accept=".pdf,.jpg,.jpeg,.png">
                            </div>
                        </div>
                        <div class="button">
                            <input type="submit" value="Add">
                        </div>
                    </form>
                </div>
            </div>

            <div class="overlay" id="editModal">
                <div class="modal">
                    <button class="close-btn" onclick="closeEditModal()">×</button>
                    <h2>Edit Customer</h2>
                    <form method="post" action="process_client.php" enctype="multipart/form-data" onsubmit="return validateEditForm()">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="customer_id" id="edit_customer_id">
                        <div class="user-details">
                            <div class="input-box">
                                <span class="details">First Name</span>
                                <input type="text" name="first_name" id="edit_first_name" pattern="[A-Za-z\s]{1,50}" title="Letters and spaces only, up to 50 characters" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Last Name</span>
                                <input type="text" name="last_name" id="edit_last_name" pattern="[A-Za-z\s]{1,50}" title="Letters and spaces only, up to 50 characters" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Address</span>
                                <input type="text" name="address" id="edit_address">
                            </div>
                            <div class="input-box">
                                <span class="details">Phone</span>
                                <input type="tel" name="phone" id="edit_phone" pattern="[0-9]{10,20}" title="Enter a 10-20 digit phone number" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Email</span>
                                <input type="email" name="email" id="edit_email" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Username</span>
                                <input type="text" name="username" id="edit_username" pattern="[A-Za-z0-9_]{3,50}" title="3-50 characters, letters, numbers, or underscores" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Password (leave blank to keep current)</span>
                                <input type="password" name="password" id="edit_password" pattern=".{8,}" title="At least 8 characters if provided">
                            </div>
                            <div class="input-box">
                                <span class="details">Birth Date</span>
                                <input type="date" name="birth_date" id="edit_birth_date">
                            </div>
                            <div class="input-box">
                                <span class="details">Gender</span>
                                <select name="gender" id="edit_gender">
                                    <option value="">Select</option>
                                    <option value="M">Male</option>
                                    <option value="F">Female</option>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Driver License Number</span>
                                <input type="text" name="driver_license_number" id="edit_driver_license_number" pattern="[A-Za-z0-9]{1,50}" title="Up to 50 characters, letters, or numbers">
                            </div>
                            <div class="input-box">
                                <span class="details">License Expiry Date</span>
                                <input type="date" name="license_expiry_date" id="edit_license_expiry_date">
                            </div>
                            <div class="input-box">
                                <span class="details">Status</span>
                                <select name="status" id="edit_status" required>
                                    <option value="Pending">Pending</option>
                                    <option value="Accepted">Accepted</option>
                                    <option value="Blocked">Blocked</option>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Identity Document (PDF/Image, max 2MB)</span>
                                <input type="file" name="identity_document" accept=".pdf,.jpg,.jpeg,.png">
                            </div>
                            <div class="input-box">
                                <span class="details">License Document (PDF/Image, max 2MB)</span>
                                <input type="file" name="license_document" accept=".pdf,.jpg,.jpeg,.png">
                            </div>
                        </div>
                        <div class="button">
                            <input type="submit" value="Save">
                        </div>
                    </form>
                </div>
            </div>

            <div class="overlay" id="viewModal">
                <div class="modal">
                    <button class="close-btn" onclick="closeViewModal()">×</button>
                    <h2>Customer Details</h2>
                    <div class="user-details">
                        <div class="view-box" id="view_customer_id_box">
                            <span class="details">Customer ID</span>
                            <span class="value" id="view_customer_id"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">First Name</span>
                            <span class="value" id="view_first_name"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Last Name</span>
                            <span class="value" id="view_last_name"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Address</span>
                            <span class="value" id="view_address"></span>
                        </div>
                        <div class="view-box" id="view_phone_box">
                            <span class="details">Phone</span>
                            <span class="value" id="view_phone"></span>
                        </div>
                        <div class="view-box" id="view_email_box">
                            <span class="details">Email</span>
                            <span class="value" id="view_email"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Username</span>
                            <span class="value" id="view_username"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Birth Date</span>
                            <span class="value" id="view_birth_date"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Gender</span>
                            <span class="value" id="view_gender"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Driver License Number</span>
                            <span class="value" id="view_driver_license_number"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">License Expiry Date</span>
                            <span class="value" id="view_license_expiry_date"></span>
                        </div>
                        <div class="view-box" id="view_status_box">
                            <span class="details">Status</span>
                            <span class="value" id="view_status"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Registration Date</span>
                            <span class="value" id="view_registration_date"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Identity Document</span>
                            <span class="value" id="view_identity_document"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">License Document</span>
                            <span class="value" id="view_license_document"></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="overlay" id="notifyModal">
                <div class="modal">
                    <button class="close-btn" onclick="closeNotifyModal()">×</button>
                    <h2>Notify Customer</h2>
                    <form method="post" action="process_client.php" onsubmit="return validateNotifyForm()">
                        <input type="hidden" name="action" value="notify">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="customer_id" id="notify_customer_id">
                        <input type="hidden" name="email" id="notify_email">
                        <div class="user-details">
                            <div class="input-box">
                                <span class="details">Notification Title</span>
                                <input type="text" name="title" id="notify_title" placeholder="e.g., Account Status Update" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Message</span>
                                <textarea name="message" id="notify_message" placeholder="Enter the notification message" required></textarea>
                            </div>
                        </div>
                        <div class="button">
                            <input type="submit" value="Send Notification">
                        </div>
                    </form>
                </div>
            </div>

            <div class="overlay" id="confirmModal">
                <div class="modal confirmation-modal">
                    <button class="close-btn" onclick="closeConfirmModal()">×</button>
                    <h2>Confirm Action</h2>
                    <form method="post" action="process_client.php">
                        <input type="hidden" name="action" id="confirm_action">
                        <input type="hidden" name="customer_id" id="confirm_customer_id">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="confirmation-message" id="confirm_message"></div>
                        <div class="confirmation-buttons">
                            <input type="submit" value="Confirm">
                            <input type="button" value="Cancel" onclick="closeConfirmModal()">
                        </div>
                    </form>
                </div>
            </div>

            <!-- Pending Customers List (displayed only if there are pending customers) -->
            <?php if ($has_pending): ?>
            <div class="table-data">
                <div class="Table">
                    <div class="head">
                        <h3>Pending Customers</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>First Name</th>
                                <th>Last Name</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Documents</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Fetch pending customers
                            $pending_sql = "SELECT * FROM customers WHERE status = 'Pending' ORDER BY registration_date";
                            $pending_result = $conn->query($pending_sql);
                            while ($row = $pending_result->fetch_assoc()):
                                // Adjust document paths for display
                                $identity_document = adjustDocumentPath($row['identity_document']);
                                $license_document = adjustDocumentPath($row['license_document']);
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['first_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                    <td><a href="mailto:<?php echo htmlspecialchars($row['email']); ?>"><?php echo htmlspecialchars($row['email']); ?></a></td>
                                    <td>
                                        <a href="<?php echo htmlspecialchars($identity_document); ?>" target="_blank">Identity</a>
                                        <?php if ($license_document): ?>
                                            | <a href="<?php echo htmlspecialchars($license_document); ?>" target="_blank">License</a>
                                        <?php endif; ?>
                                    </td>
                                    <td class="action-buttons">
                                        <button class="view-btn" onclick="openViewModal(
                                            '<?php echo htmlspecialchars($row['customer_id'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['first_name'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['last_name'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['address'] ?? '', ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['phone'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['email'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['username'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['birth_date'] ?? '', ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['gender'] ?? '', ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['driver_license_number'] ?? '', ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['license_expiry_date'] ?? '', ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['status'] ?? 'Pending', ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['registration_date'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($identity_document, ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($license_document, ENT_QUOTES); ?>'
                                        )" title="View Customer">
                                            <i class='bx bx-show'></i>
                                        </button>
                                        <button class="edit-btn" onclick="openConfirmModal('accept', <?php echo htmlspecialchars($row['customer_id']); ?>, 'Are you sure you want to accept this customer?')" title="Accept Customer">
                                            <i class='bx bx-check'></i>
                                        </button>
                                        <button class="delete-btn" onclick="openConfirmModal('reject', <?php echo htmlspecialchars($row['customer_id']); ?>, 'Are you sure you want to reject this customer? This will delete the customer and associated rentals.')" title="Reject Customer">
                                            <i class='bx bx-x'></i>
                                        </button>
                                        <button class="notify-btn" onclick="openNotifyModal(<?php echo htmlspecialchars($row['customer_id']); ?>, '<?php echo htmlspecialchars($row['email'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($row['status'], ENT_QUOTES); ?>')" title="Notify Customer">
                                            <i class='bx bx-bell'></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Customer List -->
            <div class="table-data">
                <div class="Table">
                    <div class="head">
                        <h3>Customer List</h3>
                        <form method="post" action="">
                            <div class="form-input">
                                <input type="search" name="search" placeholder="Search by name..." value="<?php echo isset($_POST['search']) ? htmlspecialchars($_POST['search']) : ''; ?>">
                                <button type="submit" class="search-btn"><i class='bx bx-search'></i></button>
                            </div>
                        </form>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>First Name</th>
                                <th>Last Name</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()):
                                    // Adjust document paths for display
                                    $identity_document = adjustDocumentPath($row['identity_document']);
                                    $license_document = adjustDocumentPath($row['license_document']);
                                ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['first_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                        <td><a href="mailto:<?php echo htmlspecialchars($row['email']); ?>"><?php echo htmlspecialchars($row['email']); ?></a></td>
                                        <td class="action-buttons">
                                            <button class="view-btn" onclick="openViewModal(
                                                '<?php echo htmlspecialchars($row['customer_id'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['first_name'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['last_name'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['address'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['phone'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['email'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['username'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['birth_date'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['gender'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['driver_license_number'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['license_expiry_date'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['status'] ?? 'Pending', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['registration_date'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($identity_document, ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($license_document, ENT_QUOTES); ?>'
                                            )" title="View Customer">
                                                <i class='bx bx-show'></i>
                                            </button>
                                            <button class="edit-btn" onclick="openEditModal(
                                                '<?php echo htmlspecialchars($row['customer_id'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['first_name'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['last_name'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['address'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['phone'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['email'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['username'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['birth_date'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['gender'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['driver_license_number'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['license_expiry_date'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['status'] ?? 'Pending', ENT_QUOTES); ?>'
                                            )" title="Modify Customer">
                                                <i class='bx bx-edit'></i>
                                            </button>
                                            <button class="delete-btn" onclick="openConfirmModal('delete', <?php echo htmlspecialchars($row['customer_id']); ?>, 'Are you sure you want to delete this customer? This will also delete associated rentals due to database constraints.')" title="Delete Customer">
                                                <i class='bx bx-trash'></i>
                                            </button>
                                            <button class="notify-btn" onclick="openNotifyModal(<?php echo htmlspecialchars($row['customer_id']); ?>, '<?php echo htmlspecialchars($row['email'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($row['status'], ENT_QUOTES); ?>')" title="Notify Customer">
                                                <i class='bx bx-bell'></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5">No customers found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?><?php echo isset($_POST['search']) ? '&search=' . urlencode($_POST['search']) : ''; ?>">Previous</a>
                            <?php endif; ?>
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <a href="?page=<?php echo $i; ?><?php echo isset($_POST['search']) ? '&search=' . urlencode($_POST['search']) : ''; ?>" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                            <?php endfor; ?>
                            <?php if ($page < $total_pages): ?>
                                <a href="?page=<?php echo $page + 1; ?><?php echo isset($_POST['search']) ? '&search=' . urlencode($_POST['search']) : ''; ?>">Next</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </section>

    <script>
        function openModal() {
            document.getElementById('addModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('addModal').style.display = 'none';
            document.querySelector('#addModal form').reset();
        }

        function openEditModal(id, first_name, last_name, address, phone, email, username, birth_date, gender, driver_license_number, license_expiry_date, status) {
            document.getElementById('edit_customer_id').value = id;
            document.getElementById('edit_first_name').value = first_name;
            document.getElementById('edit_last_name').value = last_name;
            document.getElementById('edit_address').value = address;
            document.getElementById('edit_phone').value = phone;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_username').value = username;
            document.getElementById('edit_birth_date').value = birth_date;
            document.getElementById('edit_gender').value = gender;
            document.getElementById('edit_driver_license_number').value = driver_license_number;
            document.getElementById('edit_license_expiry_date').value = license_expiry_date;
            document.getElementById('edit_status').value = status;
            document.getElementById('edit_password').value = '';
            document.getElementById('editModal').style.display = 'flex';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
            document.querySelector('#editModal form').reset();
        }

        function openViewModal(id, first_name, last_name, address, phone, email, username, birth_date, gender, driver_license_number, license_expiry_date, status, registration_date, identity_document, license_document) {
            document.getElementById('view_customer_id').textContent = id;
            document.getElementById('view_first_name').textContent = first_name;
            document.getElementById('view_last_name').textContent = last_name;
            document.getElementById('view_address').textContent = address || 'N/A';
            document.getElementById('view_phone').textContent = phone;
            document.getElementById('view_email').textContent = email;
            document.getElementById('view_username').textContent = username;
            document.getElementById('view_birth_date').textContent = birth_date || 'N/A';
            document.getElementById('view_gender').textContent = gender || 'N/A';
            document.getElementById('view_driver_license_number').textContent = driver_license_number || 'N/A';
            document.getElementById('view_license_expiry_date').textContent = license_expiry_date || 'N/A';
            document.getElementById('view_status').textContent = status;
            document.getElementById('view_status').className = 'value ' + status; // Add status class for styling
            document.getElementById('view_registration_date').textContent = registration_date;
            if (identity_document) {
                document.getElementById('view_identity_document').innerHTML = `<a href="${identity_document}" target="_blank">View Document</a>`;
            } else {
                document.getElementById('view_identity_document').textContent = 'None';
            }
            if (license_document) {
                document.getElementById('view_license_document').innerHTML = `<a href="${license_document}" target="_blank">View Document</a>`;
            } else {
                document.getElementById('view_license_document').textContent = 'None';
            }
            document.getElementById('viewModal').style.display = 'flex';
        }

        function closeViewModal() {
            document.getElementById('viewModal').style.display = 'none';
        }

        function openNotifyModal(id, email, status) {
            document.getElementById('notify_customer_id').value = id;
            document.getElementById('notify_email').value = email;
            document.getElementById('notify_title').value = 'Account Status Update';
            document.getElementById('notify_message').value = `Your account status is ${status}.`;
            document.getElementById('notifyModal').style.display = 'flex';
        }

        function closeNotifyModal() {
            document.getElementById('notifyModal').style.display = 'none';
            document.querySelector('#notifyModal form').reset();
        }

        function openConfirmModal(action, customer_id, message) {
            document.getElementById('confirm_action').value = action;
            document.getElementById('confirm_customer_id').value = customer_id;
            document.getElementById('confirm_message').textContent = message;
            document.getElementById('confirmModal').style.display = 'flex';
        }

        function closeConfirmModal() {
            document.getElementById('confirmModal').style.display = 'none';
        }

        function validateAddForm() {
            const first_name = document.querySelector('#addModal input[name="first_name"]').value;
            const last_name = document.querySelector('#addModal input[name="last_name"]').value;
            const email = document.querySelector('#addModal input[name="email"]').value;
            const phone = document.querySelector('#addModal input[name="phone"]').value;
            const username = document.querySelector('#addModal input[name="username"]').value;
            const password = document.querySelector('#addModal input[name="password"]').value;
            const driver_license_number = document.querySelector('#addModal input[name="driver_license_number"]').value;
            const identity_document = document.querySelector('#addModal input[name="identity_document"]').files[0];
            const license_document = document.querySelector('#addModal input[name="license_document"]').files[0];

            if (!/^[A-Za-z\s]{1,50}$/.test(first_name) || !/^[A-Za-z\s]{1,50}$/.test(last_name)) {
                alert('Names must contain letters and spaces only, up to 50 characters.');
                return false;
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                alert('Please enter a valid email address.');
                return false;
            }
            if (!/^[0-9]{10,20}$/.test(phone)) {
                alert('Please enter a valid 10-20 digit phone number.');
                return false;
            }
            if (!/^[A-Za-z0-9_]{3,50}$/.test(username)) {
                alert('Username must be 3-50 characters, letters, numbers, or underscores.');
                return false;
            }
            if (password.length < 8) {
                alert('Password must be at least 8 characters.');
                return false;
            }
            if (driver_license_number && !/^[A-Za-z0-9]{1,50}$/.test(driver_license_number)) {
                alert('Driver license number must be up to 50 characters, letters, or numbers.');
                return false;
            }
            if (!identity_document) {
                alert('Identity document is required.');
                return false;
            }
            if (identity_document && identity_document.size > 2 * 1024 * 1024) {
                alert('Identity document must not exceed 2MB.');
                return false;
            }
            if (license_document && license_document.size > 2 * 1024 * 1024) {
                alert('License document must not exceed 2MB.');
                return false;
            }
            return true;
        }

        function validateEditForm() {
            const first_name = document.querySelector('#editModal input[name="first_name"]').value;
            const last_name = document.querySelector('#editModal input[name="last_name"]').value;
            const email = document.querySelector('#editModal input[name="email"]').value;
            const phone = document.querySelector('#editModal input[name="phone"]').value;
            const username = document.querySelector('#editModal input[name="username"]').value;
            const password = document.querySelector('#editModal input[name="password"]').value;
            const driver_license_number = document.querySelector('#editModal input[name="driver_license_number"]').value;
            const identity_document = document.querySelector('#editModal input[name="identity_document"]').files[0];
            const license_document = document.querySelector('#editModal input[name="license_document"]').files[0];

            if (!/^[A-Za-z\s]{1,50}$/.test(first_name) || !/^[A-Za-z\s]{1,50}$/.test(last_name)) {
                alert('Names must contain letters and spaces only, up to 50 characters.');
                return false;
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                alert('Please enter a valid email address.');
                return false;
            }
            if (!/^[0-9]{10,20}$/.test(phone)) {
                alert('Please enter a valid 10-20 digit phone number.');
                return false;
            }
            if (!/^[A-Za-z0-9_]{3,50}$/.test(username)) {
                alert('Username must be 3-50 characters, letters, numbers, or underscores.');
                return false;
            }
            if (password && password.length < 8) {
                alert('Password must be at least 8 characters if provided.');
                return false;
            }
            if (driver_license_number && !/^[A-Za-z0-9]{1,50}$/.test(driver_license_number)) {
                alert('Driver license number must be up to 50 characters, letters, or numbers.');
                return false;
            }
            if (identity_document && identity_document.size > 2 * 1024 * 1024) {
                alert('Identity document must not exceed 2MB.');
                return false;
            }
            if (license_document && license_document.size > 2 * 1024 * 1024) {
                alert('License document must not exceed 2MB.');
                return false;
            }
            return true;
        }

        function validateNotifyForm() {
            const title = document.getElementById('notify_title').value.trim();
            const message = document.getElementById('notify_message').value.trim();

            if (!title) {
                alert('Notification title is required.');
                return false;
            }
            if (message.length < 5) {
                alert('Message must be at least 5 characters long.');
                return false;
            }
            return true;
        }

        // Auto-dismiss alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.custom-alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 400);
                }, 5000);
            });
        });
    </script>
</body>
</html>
<?php
$conn->close();
?>
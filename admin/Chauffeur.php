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

// Function to adjust document paths for display
function adjustDocumentPath($path) {
    if (empty($path)) {
        return '';
    }
    if (strpos($path, '/MEMOIRE/Chauffeur/Uploads/licenses/') === 0) {
        return $path;
    }
    if (strpos($path, 'Uploads/documents/') === 0) {
        $filename = basename($path);
        return '/MEMOIRE/Chauffeur/Uploads/licenses/' . $filename;
    }
    $filename = basename($path);
    return '/MEMOIRE/Chauffeur/Uploads/licenses/' . $filename;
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
$count_sql = "SELECT COUNT(*) as total FROM drivers $search_query";
$count_stmt = $conn->prepare($count_sql);
if ($search_query) {
    $count_stmt->bind_param("ss", $search_param, $search_param);
}
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();
$total_pages = ceil($total_records / $per_page);

// Fetch drivers
$sql = "SELECT driver_id, first_name, last_name, address, phone, email, username, license_number, birth_date, gender, license_type, experience_years, verification_status, registration_date, license_document 
        FROM drivers $search_query ORDER BY first_name LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
if ($search_query) {
    $stmt->bind_param("ssii", $search_param, $search_param, $per_page, $offset);
} else {
    $stmt->bind_param("ii", $per_page, $offset);
}
$stmt->execute();
$result = $stmt->get_result();

// Check if there are any pending drivers
$pending_sql = "SELECT COUNT(*) as pending_count FROM drivers WHERE verification_status = 'Pending'";
$pending_result = $conn->query($pending_sql);
$has_pending = $pending_result->fetch_assoc()['pending_count'] > 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Drivers</title>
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
            overflow-x: auto;
            width: 100%;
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
        }
        #content main .table-data .Table table th {
            padding-bottom: 12px;
            font-size: 13px;
            text-align: left;
            border-bottom: 1px solid var(--grey);
        }
        #content main .table-data .Table table td {
            padding: 16px 0;
        }
        #content main .table-data .Table table tbody tr:hover {
            background: var(--grey);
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
            animation: fadeInModal 0.3s ease-out;
        }
        .confirm-modal, .notify-modal {
            max-width: 400px;
            text-align: center;
        }
        .confirm-modal h3, .notify-modal h3 {
            margin-top: 0;
            color: var(--dark);
            font-size: 20px;
        }
        .confirm-modal p, .notify-modal p {
            margin: 15px 0 20px;
            color: var(--dark);
            font-size: 16px;
        }
        .confirm-modal .modal-buttons, .notify-modal .modal-buttons {
            display: flex;
            justify-content: center;
            gap: 20px;
        }
        .confirm-modal .modal-buttons button, .notify-modal .modal-buttons button {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s ease;
            min-width: 100px;
        }
        .confirm-modal .confirm-btn, .notify-modal .confirm-btn {
            background: var(--blue);
            color: var(--light);
        }
        .confirm-modal .confirm-btn:hover:not(:disabled), .notify-modal .confirm-btn:hover:not(:disabled) {
            background: #2a7cc7;
        }
        .confirm-modal .confirm-btn:disabled, .notify-modal .confirm-btn:disabled {
            background: var(--dark-grey);
            cursor: not-allowed;
        }
        .confirm-modal .cancel-btn, .notify-modal .cancel-btn {
            background: var(--red);
            color: var(--light);
        }
        .confirm-modal .cancel-btn:hover, .notify-modal .cancel-btn:hover {
            background: #c13531;
        }
        .notify-modal .input-box {
            margin-bottom: 15px;
            width: 100%;
        }
        .notify-modal .input-box span.details {
            display: block;
            font-weight: 500;
            margin-bottom: 5px;
            color: var(--dark);
            text-align: left;
        }
        .notify-modal .input-box input,
        .notify-modal .input-box textarea {
            width: 100%;
            outline: none;
            font-size: 16px;
            border-radius: 5px;
            padding: 10px 15px;
            border: 1px solid var(--dark-grey);
            border-bottom-width: 2px;
            transition: all 0.3s ease;
            font-family: var(--lato);
        }
        .notify-modal .input-box textarea {
            height: 100px;
            resize: vertical;
        }
        .notify-modal .input-box input:focus,
        .notify-modal .input-box textarea:focus {
            border-color: var(--blue);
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
        }
        .user-details .input-box {
            margin-bottom: 15px;
            width: calc(50% - 10px);
        }
        .user-details .input-box span.details {
            display: block;
            font-weight: 500;
            margin-bottom: 5px;
            color: var(--dark);
        }
        .user-details .input-box input,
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
        .user-details .input-box input[type="file"] {
            padding: 10px 15px;
            height: auto;
        }
        .user-details .input-box input:focus,
        .user-details .input-box input:valid,
        .user-details .input-box select:focus,
        .user-details .input-box select:valid {
            border-color: var(--blue);
        }
        .user-details .view-box {
            margin-bottom: 20px;
            width: calc(50% - 10px);
            padding: 12px;
            background: #fff;
            border: 1px solid var(--dark-grey);
            border-radius: 8px;
            transition: box-shadow 0.3s ease;
        }
        .user-details .view-box:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .user-details .view-box span.details {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--dark);
            font-size: 14px;
            font-family: var(--poppins);
        }
        .user-details .view-box span.value {
            font-size: 16px;
            color: var(--dark);
            font-family: var(--lato);
            word-break: break-word;
        }
        .user-details .view-box a {
            color: var(--blue);
            text-decoration: underline;
            transition: color 0.3s ease;
        }
        .user-details .view-box a:hover {
            color: #2a7cc7;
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
            background: var(--red);
        }
        @keyframes fadeIn {
            from { opacity: 0; top: 10px; }
            to { opacity: 1; top: 20px; }
        }
        @keyframes fadeInModal {
            from { opacity: 0; transform: scale(0.8); }
            to { opacity: 1; transform: scale(1); }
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
        .action-buttons .accept-btn i {
            color: var(--green);
            font-size: 18px;
        }
        @media (max-width: 584px) {
            .user-details .input-box,
            .user-details .view-box {
                width: 100%;
            }
            .sidebar {
                width: 200px;
            }
            #content {
                padding: 20px;
            }
            .confirm-modal .modal-buttons,
            .notify-modal .modal-buttons {
                flex-direction: column;
                gap: 10px;
            }
            .confirm-modal .modal-buttons button,
            .notify-modal .modal-buttons button {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>Admin Dashboard</h2>
        <a href="Dashboard.php"><i class='bx bxs-dashboard'></i>Dashboard</a>
        <a href="users.php"><i class='bx bxs-group'></i>Customers</a>
        <a href="Proprietaires.php"><i class='bx bxs-group'></i>Owners</a>
        <a href="Chauffeur.php" class="active"><i class='bx bxs-user'></i>Drivers</a>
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
                    <h1>Drivers</h1>
                </div>
                <a href="#" class="btn-add" onclick="openModal()">
                    <i class='bx bx-plus'></i>
                    <span class="text">Add Driver</span>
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
                    <h2>Add Driver</h2>
                    <form action="process_chauffeur.php" method="POST" enctype="multipart/form-data" onsubmit="return validateAddForm()">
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
                                <span class="details">License Number</span>
                                <input type="text" name="license_number" pattern="[A-Za-z0-9]{1,50}" title="Letters and numbers only, 1-50 characters" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Birth Date</span>
                                <input type="date" name="birth_date" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Gender</span>
                                <select name="gender" required>
                                    <option value="M">Male</option>
                                    <option value="F">Female</option>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">License Type</span>
                                <input type="text" name="license_type" pattern=".{1,50}" title="1-50 characters" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Experience Years</span>
                                <input type="number" name="experience_years" min="0" required>
                            </div>
                            <div class="input-box">
                                <span class="details">License Document (PDF/Image, max 2MB)</span>
                                <input type="file" name="license_document" accept=".pdf,.jpg,.jpeg,.png" required>
                            </div>
                        </div>
                        <div class="button">
                            <input type="submit" value="Add Driver">
                        </div>
                    </form>
                </div>
            </div>

            <div class="overlay" id="editModal">
                <div class="modal">
                    <button class="close-btn" onclick="closeEditModal()">×</button>
                    <h2>Edit Driver</h2>
                    <form action="process_chauffeur.php" method="POST" enctype="multipart/form-data" id="editForm" onsubmit="return validateEditForm()">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="driver_id" id="edit_driver_id">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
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
                                <span class="details">Password (leave blank to keep unchanged)</span>
                                <input type="password" name="password" id="edit_password" pattern=".{8,}" title="At least 8 characters if provided">
                            </div>
                            <div class="input-box">
                                <span class="details">License Number</span>
                                <input type="text" name="license_number" id="edit_license_number" pattern="[A-Za-z0-9]{1,50}" title="Letters and numbers only, 1-50 characters" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Birth Date</span>
                                <input type="date" name="birth_date" id="edit_birth_date" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Gender</span>
                                <select name="gender" id="edit_gender" required>
                                    <option value="M">Male</option>
                                    <option value="F">Female</option>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">License Type</span>
                                <input type="text" name="license_type" id="edit_license_type" pattern=".{1,50}" title="1-50 characters" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Experience Years</span>
                                <input type="number" name="experience_years" id="edit_experience_years" min="0" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Verification Status</span>
                                <select name="verification_status" id="edit_verification_status" required>
                                    <option value="Pending">Pending</option>
                                    <option value="Verified">Verified</option>
                                    <option value="Rejected">Rejected</option>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">License Document (PDF/Image, max 2MB)</span>
                                <input type="file" name="license_document" accept=".pdf,.jpg,.jpeg,.png">
                            </div>
                        </div>
                        <div class="button">
                            <input type="submit" value="Update Driver">
                        </div>
                    </form>
                </div>
            </div>

            <div class="overlay" id="viewModal">
                <div class="modal">
                    <button class="close-btn" onclick="closeViewModal()">×</button>
                    <h2>Driver Details</h2>
                    <div class="user-details">
                        <div class="view-box">
                            <span class="details">Driver ID</span>
                            <span class="value" id="view_driver_id"></span>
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
                        <div class="view-box">
                            <span class="details">Phone</span>
                            <span class="value" id="view_phone"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Email</span>
                            <span class="value" id="view_email"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Username</span>
                            <span class="value" id="view_username"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">License Number</span>
                            <span class="value" id="view_license_number"></span>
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
                            <span class="details">License Type</span>
                            <span class="value" id="view_license_type"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Experience Years</span>
                            <span class="value" id="view_experience_years"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Verification Status</span>
                            <span class="value" id="view_verification_status"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Registration Date</span>
                            <span class="value" id="view_registration_date"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">License Document</span>
                            <span class="value" id="view_license_document"></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Confirmation Modal -->
            <div class="overlay" id="confirmModal">
                <div class="modal confirm-modal" role="dialog" aria-labelledby="confirmTitle" aria-describedby="confirmMessage">
                    <button class="close-btn" onclick="closeConfirmModal()" aria-label="Close confirmation modal">×</button>
                    <h3 id="confirmTitle"></h3>
                    <p id="confirmMessage"></p>
                    <div class="modal-buttons">
                        <button class="confirm-btn" onclick="executeConfirmAction()" aria-label="Confirm action">Confirm</button>
                        <button class="cancel-btn" onclick="closeConfirmModal()" aria-label="Cancel action">Cancel</button>
                    </div>
                </div>
            </div>

            <!-- Notification Modal -->
            <div class="overlay" id="notifyModal">
                <div class="modal notify-modal" role="dialog" aria-labelledby="notifyTitle">
                    <button class="close-btn" onclick="closeNotifyModal()" aria-label="Close notification modal">×</button>
                    <h3 id="notifyTitle">Send Notification</h3>
                    <form id="notifyForm" action="process_chauffeur.php" method="POST" onsubmit="return validateNotifyForm()">
                        <input type="hidden" name="action" value="notify">
                        <input type="hidden" name="driver_id" id="notify_driver_id">
                        <input type="hidden" name="email" id="notify_email">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="input-box">
                            <span class="details">Notification Title</span>
                            <input type="text" name="title" id="notify_title_input" required>
                        </div>
                        <div class="input-box">
                            <span class="details">Message</span>
                            <textarea name="message" id="notify_message_input" required></textarea>
                        </div>
                        <div class="modal-buttons">
                            <button type="submit" class="confirm-btn" aria-label="Send notification">Send</button>
                            <button type="button" class="cancel-btn" onclick="closeNotifyModal()" aria-label="Cancel notification">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Pending Drivers List -->
            <?php if ($has_pending): ?>
            <div class="table-data">
                <div class="Table">
                    <div class="head">
                        <h3>Pending Drivers</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>First Name</th>
                                <th>Last Name</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>License Number</th>
                                <th>Documents</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $pending_sql = "SELECT driver_id, first_name, last_name, phone, email, license_number, license_document, verification_status, registration_date 
                                            FROM drivers WHERE verification_status = 'Pending' ORDER BY registration_date";
                            $pending_result = $conn->query($pending_sql);
                            if ($pending_result->num_rows > 0):
                                while ($row = $pending_result->fetch_assoc()):
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['first_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                    <td><a href="mailto:<?php echo htmlspecialchars($row['email']); ?>"><?php echo htmlspecialchars($row['email']); ?></a></td>
                                    <td><?php echo htmlspecialchars($row['license_number']); ?></td>
                                    <td>
                                        <?php if ($row['license_document']): ?>
                                            <a href="<?php echo htmlspecialchars(adjustDocumentPath($row['license_document'])); ?>" target="_blank">License</a>
                                        <?php else: ?>
                                            None
                                        <?php endif; ?>
                                    </td>
                                    <td class="action-buttons">
                                        <button class="view-btn" onclick="openViewModal(
                                            '<?php echo htmlspecialchars($row['driver_id'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['first_name'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['last_name'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['address'] ?? '', ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['phone'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['email'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['username'] ?? '', ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['license_number'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['birth_date'] ?? '', ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['gender'] ?? '', ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['license_type'] ?? '', ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['experience_years'] ?? 0, ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['verification_status'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['registration_date'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars(adjustDocumentPath($row['license_document'] ?? ''), ENT_QUOTES); ?>'
                                        )" title="View Driver">
                                            <i class='bx bx-show'></i>
                                        </button>
                                        <button class="accept-btn" onclick="openConfirmModal('accept', <?php echo htmlspecialchars($row['driver_id']); ?>)" title="Accept Driver">
                                            <i class='bx bx-check'></i>
                                        </button>
                                        <button class="delete-btn" onclick="openConfirmModal('reject', <?php echo htmlspecialchars($row['driver_id']); ?>)" title="Reject Driver">
                                            <i class='bx bx-x'></i>
                                        </button>
                                        <button class="notify-btn" onclick="openNotifyModal(<?php echo htmlspecialchars($row['driver_id']); ?>, '<?php echo htmlspecialchars($row['email'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($row['verification_status'], ENT_QUOTES); ?>')" title="Notify Driver">
                                            <i class='bx bx-bell'></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7">No pending drivers found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Driver List -->
            <div class="table-data">
                <div class="Table">
                    <div class="head">
                        <h3>Driver List</h3>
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
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['first_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                        <td><a href="mailto:<?php echo htmlspecialchars($row['email']); ?>"><?php echo htmlspecialchars($row['email']); ?></a></td>
                                        <td class="action-buttons">
                                            <button class="view-btn" onclick="openViewModal(
                                                '<?php echo htmlspecialchars($row['driver_id'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['first_name'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['last_name'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['address'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['phone'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['email'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['username'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['license_number'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['birth_date'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['gender'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['license_type'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['experience_years'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['verification_status'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['registration_date'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars(adjustDocumentPath($row['license_document'] ?? ''), ENT_QUOTES); ?>'
                                            )" title="View Driver">
                                                <i class='bx bx-show'></i>
                                            </button>
                                            <button class="edit-btn" onclick="openEditModal(
                                                '<?php echo htmlspecialchars($row['driver_id'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['first_name'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['last_name'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['address'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['phone'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['email'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['username'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['license_number'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['birth_date'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['gender'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['license_type'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['experience_years'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['verification_status'], ENT_QUOTES); ?>'
                                            )" title="Modify Driver">
                                                <i class='bx bx-edit'></i>
                                            </button>
                                            <button class="delete-btn" onclick="openConfirmModal('delete', <?php echo htmlspecialchars($row['driver_id']); ?>)" title="Delete Driver">
                                                <i class='bx bx-trash'></i>
                                            </button>
                                            <button class="notify-btn" onclick="openNotifyModal(<?php echo htmlspecialchars($row['driver_id']); ?>, '<?php echo htmlspecialchars($row['email'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($row['verification_status'], ENT_QUOTES); ?>')" title="Notify Driver">
                                                <i class='bx bx-bell'></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5">No drivers found.</td>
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

        function openEditModal(id, first_name, last_name, address, phone, email, username, license_number, birth_date, gender, license_type, experience_years, verification_status) {
            document.getElementById('edit_driver_id').value = id;
            document.getElementById('edit_first_name').value = first_name;
            document.getElementById('edit_last_name').value = last_name;
            document.getElementById('edit_address').value = address || '';
            document.getElementById('edit_phone').value = phone;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_username').value = username;
            document.getElementById('edit_license_number').value = license_number;
            document.getElementById('edit_birth_date').value = birth_date;
            document.getElementById('edit_gender').value = gender;
            document.getElementById('edit_license_type').value = license_type;
            document.getElementById('edit_experience_years').value = experience_years;
            document.getElementById('edit_verification_status').value = verification_status;
            document.getElementById('editModal').style.display = 'flex';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
            document.querySelector('#editModal form').reset();
        }

        function openViewModal(id, first_name, last_name, address, phone, email, username, license_number, birth_date, gender, license_type, experience_years, verification_status, registration_date, license_document) {
            document.getElementById('view_driver_id').textContent = id;
            document.getElementById('view_first_name').textContent = first_name;
            document.getElementById('view_last_name').textContent = last_name;
            document.getElementById('view_address').textContent = address || 'N/A';
            document.getElementById('view_phone').textContent = phone;
            document.getElementById('view_email').textContent = email;
            document.getElementById('view_username').textContent = username;
            document.getElementById('view_license_number').textContent = license_number;
            document.getElementById('view_birth_date').textContent = birth_date;
            document.getElementById('view_gender').textContent = gender === 'M' ? 'Male' : 'Female';
            document.getElementById('view_license_type').textContent = license_type;
            document.getElementById('view_experience_years').textContent = experience_years;
            document.getElementById('view_verification_status').textContent = verification_status;
            document.getElementById('view_registration_date').textContent = registration_date;
            document.getElementById('view_license_document').innerHTML = license_document ? 
                `<a href="${license_document}" target="_blank">View Document</a>` : 'None';
            document.getElementById('viewModal').style.display = 'flex';
        }

        function closeViewModal() {
            document.getElementById('viewModal').style.display = 'none';
        }

        let currentAction = null;
        let currentDriverId = null;

        function openConfirmModal(action, driverId) {
            console.log(`Opening confirm modal for action: ${action}, driver_id: ${driverId} at ${new Date().toISOString()}`);
            currentAction = action;
            currentDriverId = driverId;
            const modal = document.getElementById('confirmModal');
            const titleEl = document.getElementById('confirmTitle');
            const messageEl = document.getElementById('confirmMessage');
            const confirmBtn = modal.querySelector('.confirm-btn');
            confirmBtn.disabled = false;

            if (action === 'accept') {
                titleEl.textContent = 'Accept Driver';
                messageEl.textContent = 'Are you sure you want to accept this driver? This will set their status to Verified.';
            } else if (action === 'reject') {
                titleEl.textContent = 'Reject Driver';
                messageEl.textContent = 'Are you sure you want to reject this driver? This will delete the driver and associated trips.';
            } else if (action === 'delete') {
                titleEl.textContent = 'Delete Driver';
                messageEl.textContent = 'Are you sure you want to delete this driver? This will also delete associated trips due to database constraints.';
            }

            modal.style.display = 'flex';
            modal.querySelector('.confirm-btn').focus();
        }

        function closeConfirmModal() {
            document.getElementById('confirmModal').style.display = 'none';
            currentAction = null;
            currentDriverId = null;
        }

        function executeConfirmAction() {
            if (!currentAction || !currentDriverId) return;
            console.log(`Executing action: ${currentAction} for driver_id: ${currentDriverId} at ${new Date().toISOString()}`);
            alert(`DEBUG: Executing ${currentAction} for driver ID: ${currentDriverId}. This should only happen after clicking Confirm.`);

            const confirmBtn = document.querySelector('#confirmModal .confirm-btn');
            confirmBtn.disabled = true;

            const form = document.createElement('form');
            form.method = 'post';
            form.action = 'process_chauffeur.php';
            form.innerHTML = `
                <input type="hidden" name="action" value="${currentAction}">
                <input type="hidden" name="driver_id" value="${currentDriverId}">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            `;
            document.body.appendChild(form);

            if (currentAction === 'accept') {
                setTimeout(() => {
                    form.submit();
                }, 500);
            } else {
                form.submit();
            }

            closeConfirmModal();
        }

        function openNotifyModal(id, email, verification_status) {
            console.log(`Opening notify modal for driver_id: ${id}, email: ${email} at ${new Date().toISOString()}`);
            document.getElementById('notify_driver_id').value = id;
            document.getElementById('notify_email').value = email;
            document.getElementById('notify_title_input').value = 'Driver Notification';
            document.getElementById('notify_message_input').value = `Your verification status is ${verification_status}.`;
            document.getElementById('notifyModal').style.display = 'flex';
            document.getElementById('notify_title_input').focus();
        }

        function closeNotifyModal() {
            document.getElementById('notifyModal').style.display = 'none';
            document.getElementById('notifyForm').reset();
        }

        function validateNotifyForm() {
            const title = document.getElementById('notify_title_input').value.trim();
            const message = document.getElementById('notify_message_input').value.trim();
            if (!title) {
                alert('Notification title is required.');
                return false;
            }
            if (!message) {
                alert('Notification message is required.');
                return false;
            }
            console.log(`Submitting notification for driver_id: ${document.getElementById('notify_driver_id').value} at ${new Date().toISOString()}`);
            return true;
        }

        function validateAddForm() {
            const first_name = document.querySelector('#addModal input[name="first_name"]').value;
            const last_name = document.querySelector('#addModal input[name="last_name"]').value;
            const email = document.querySelector('#addModal input[name="email"]').value;
            const phone = document.querySelector('#addModal input[name="phone"]').value;
            const username = document.querySelector('#addModal input[name="username"]').value;
            const password = document.querySelector('#addModal input[name="password"]').value;
            const license_number = document.querySelector('#addModal input[name="license_number"]').value;
            const license_type = document.querySelector('#addModal input[name="license_type"]').value;
            const experience_years = document.querySelector('#addModal input[name="experience_years"]').value;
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
            if (!/^[A-Za-z0-9]{1,50}$/.test(license_number)) {
                alert('License number must contain only letters and numbers, 1-50 characters.');
                return false;
            }
            if (!/^.+$/.test(license_type)) {
                alert('License type must not be empty.');
                return false;
            }
            if (experience_years < 0) {
                alert('Experience years cannot be negative.');
                return false;
            }
            if (!license_document) {
                alert('License document is required.');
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
            const license_number = document.querySelector('#editModal input[name="license_number"]').value;
            const license_type = document.querySelector('#editModal input[name="license_type"]').value;
            const experience_years = document.querySelector('#editModal input[name="experience_years"]').value;
            const verification_status = document.querySelector('#editModal select[name="verification_status"]').value;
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
            if (!/^[A-Za-z0-9]{1,50}$/.test(license_number)) {
                alert('License number must contain only letters and numbers, 1-50 characters.');
                return false;
            }
            if (!/^.+$/.test(license_type)) {
                alert('License type must not be empty.');
                return false;
            }
            if (experience_years < 0) {
                alert('Experience years cannot be negative.');
                return false;
            }
            if (!['Pending', 'Verified', 'Rejected'].includes(verification_status)) {
                alert('Invalid verification status.');
                return false;
            }
            if (license_document && license_document.size > 2 * 1024 * 1024) {
                alert('License document must not exceed 2MB.');
                return false;
            }
            return true;
        }

        setTimeout(() => {
            const alerts = document.querySelectorAll('.custom-alert');
            alerts.forEach(alert => alert.style.display = 'none');
        }, 5000);

        const allSideMenu = document.querySelectorAll('.sidebar a');
        allSideMenu.forEach(item => {
            item.addEventListener('click', () => {
                allSideMenu.forEach(i => i.classList.remove('active'));
                item.classList.add('active');
            });
        });

        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', e => e.stopPropagation());
        });

        document.querySelectorAll('.overlay').forEach(overlay => {
            overlay.addEventListener('click', e => {
                if (e.target === overlay) {
                    closeModal();
                    closeEditModal();
                    closeViewModal();
                    closeConfirmModal();
                    closeNotifyModal();
                }
            });
        });

        // Keyboard navigation for confirm modal
        document.getElementById('confirmModal').addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                executeConfirmAction();
            } else if (e.key === 'Escape') {
                closeConfirmModal();
            }
        });

        // Keyboard navigation for notify modal
        document.getElementById('notifyModal').addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeNotifyModal();
            }
        });
    </script>
</body>
</html>
<?php
$stmt->close();
$conn->close();
?>
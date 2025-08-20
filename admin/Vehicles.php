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
    $search_query = "AND (LOWER(brand) LIKE LOWER(?) OR LOWER(model) LIKE LOWER(?) OR LOWER(license_plate) LIKE LOWER(?))";
}

// Pagination
$per_page = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $per_page;

// Count total vehicles
$count_sql = "SELECT COUNT(*) as total FROM vehicles WHERE verification_status = 'Verified' $search_query";
$count_stmt = $conn->prepare($count_sql);
if ($search_query) {
    $count_stmt->bind_param("sss", $search_param, $search_param, $search_param);
}
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();
$total_pages = ceil($total_records / $per_page);

// Fetch vehicles with primary image
$sql = "SELECT v.*, o.first_name AS owner_first_name, o.last_name AS owner_last_name, o.email AS owner_email, 
        (SELECT image FROM vehicle_images vi WHERE vi.vehicle_id = v.vehicle_id AND vi.is_primary = 1 LIMIT 1) AS primary_image
        FROM vehicles v 
        JOIN owners o ON v.owner_id = o.owner_id 
        WHERE v.verification_status = 'Verified' $search_query 
        ORDER BY v.brand 
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
if ($search_query) {
    $stmt->bind_param("sssii", $search_param, $search_param, $search_param, $per_page, $offset);
} else {
    $stmt->bind_param("ii", $per_page, $offset);
}
$stmt->execute();
$result = $stmt->get_result();

// Fetch pending vehicles
$pending_sql = "SELECT v.*, o.first_name AS owner_first_name, o.last_name AS owner_last_name, 
                (SELECT image FROM vehicle_images vi WHERE vi.vehicle_id = v.vehicle_id AND vi.is_primary = 1 LIMIT 1) AS primary_image
                FROM vehicles v 
                JOIN owners o ON v.owner_id = o.owner_id 
                WHERE v.verification_status = 'Pending'
                ORDER BY v.vehicle_id DESC";
$pending_stmt = $conn->prepare($pending_sql);
$pending_stmt->execute();
$pending_result = $pending_stmt->get_result();
$pending_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Vehicles</title>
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
            font-family: var(--poppins);
            font-size: 28px;
            font-weight: 600;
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
        .user-details .input-box select,
        .user-details .input-box textarea {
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
        .user-details .input-box input[type="file"] {
            padding: 10px 15px;
            height: auto;
        }
        .user-details .input-box input:focus,
        .user-details .input-box input:valid,
        .user-details .input-box select:focus,
        .user-details .input-box select:valid,
        .user-details .input-box textarea:focus {
            border-color: var(--blue);
        }
        /* Styled view modal */
        #viewModal .user-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            background: var(--light);
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        #viewModal .user-details .view-box {
            background: #ffffff;
            padding: 12px;
            border-radius: 5px;
            border: 1px solid var(--grey);
            transition: all 0.3s ease;
            width: 100%;
            margin-bottom: 0;
        }
        #viewModal .user-details .view-box:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        #viewModal .user-details .view-box span.details {
            font-family: var(--poppins);
            font-size: 14px;
            font-weight: 600;
            color: var(--blue);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            display: block;
        }
        #viewModal .user-details .view-box span.value {
            font-family: var(--lato);
            font-size: 16px;
            color: var(--dark);
            background: var(--grey);
            padding: 8px 12px;
            border-radius: 4px;
            display: block;
            word-break: break-word;
        }
        #viewModal .user-details .view-box a {
            color: var(--blue);
            font-weight: 500;
            transition: color 0.3s ease;
        }
        #viewModal .user-details .view-box a:hover {
            color: #2a7cc7;
            text-decoration: underline;
        }
        #viewModal .user-details .view-box#view_images {
            grid-column: span 2;
        }
        #viewModal .user-details .view-box#view_images .value {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            background: none;
            padding: 0;
        }
        #viewModal .user-details .view-box#view_images img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 5px;
            border: 1px solid var(--dark-grey);
            transition: transform 0.3s ease;
        }
        #viewModal .user-details .view-box#view_images img:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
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
            gap: 10px;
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
            background: var(--red);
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
            color: var(--green);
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
        .confirm-modal {
            max-width: 400px;
            text-align: center;
        }
        .confirm-modal p {
            margin-bottom: 20px;
            font-size: 16px;
            color: var(--dark);
        }
        .confirm-modal .buttons {
            display: flex;
            justify-content: center;
            gap: 10px;
        }
        .confirm-modal .buttons button {
            padding: 10px 20px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
        }
        .confirm-modal .buttons .confirm-btn {
            background: var(--red);
            color: var(--light);
        }
        .confirm-modal .buttons .confirm-btn:hover {
            background: #c0392b;
        }
        .confirm-modal .buttons .cancel-btn {
            background: var(--dark-grey);
            color: var(--light);
        }
        .confirm-modal .buttons .cancel-btn:hover {
            background: #888;
        }
        .notify-modal {
            max-width: 500px;
        }
        .notify-modal .input-box {
            margin-bottom: 15px;
        }
        .notify-modal .input-box span.details {
            display: block;
            font-weight: 500;
            margin-bottom: 5px;
            color: var(--dark);
        }
        .notify-modal .input-box input {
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
        .notify-modal .input-box input:focus,
        .notify-modal .input-box input:valid {
            border-color: var(--blue);
        }
        .notify-modal textarea {
            width: 100%;
            height: 100px;
            margin-top: 10px;
            padding: 10px;
            border: 1px solid var(--dark-grey);
            border-radius: 5px;
            resize: vertical;
        }
        @media (max-width: 584px) {
            .user-details .input-box,
            .user-details .view-box {
                width: 100%;
            }
            #viewModal .user-details {
                grid-template-columns: 1fr;
            }
            #viewModal .user-details .view-box#view_images {
                grid-column: span 1;
            }
            .sidebar {
                width: 200px;
            }
            #content {
                padding: 20px;
            }
        }
        .action-buttons .accept-btn i {
            color: var(--green);
            font-size: 18px;
        }
        .action-buttons .reject-btn i {
            color: var(--red);
            font-size: 18px;
        }
        #pendingViewModal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        #pendingViewModal .modal-content {
            background-color: var(--light);
            margin: 5% auto;
            padding: 20px;
            border-radius: var(--border-radius);
            width: 80%;
            max-width: 700px;
            max-height: 80vh;
            overflow-y: auto;
        }
        #pendingViewModal .modal-body p {
            margin: 10px 0;
        }
        #pendingViewModal .image-gallery {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        #pendingViewModal .image-gallery img {
            max-width: 100px;
            height: auto;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>Admin Dashboard</h2>
        <a href="Dashboard.php"><i class='bx bxs-dashboard'></i>Dashboard</a>
        <a href="users.php"><i class='bx bxs-group'></i>Customers</a>
        <a href="Proprietaires.php"><i class='bx bxs-group'></i>Owners</a>
        <a href="Chauffeur.php"><i class='bx bxs-user'></i>Drivers</a>
        <a href="Vehicles.php" class="active"><i class='bx bxs-car'></i>Vehicles</a>
        <a href="reservations.php"><i class='bx bxs-calendar-check'></i>Reservations</a>
        <a href="payment.php"><i class='bx bxs-wallet'></i>Payments</a>
        <a href="notifications.php"><i class='bx bxs-bell'></i>Notifications</a>
        <a href="logout.php"><i class='bx bxs-log-out-circle'></i>Logout</a>
    </div>

    <section id="content">
        <main>
            <div class="head-title">
                <div class="left">
                    <h1>Vehicles</h1>
                </div>
                <a href="#" class="btn-add" onclick="openModal()">
                    <i class='bx bx-plus'></i>
                    <span class="text">Add Vehicle</span>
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

            <!-- Add Vehicle Modal -->
            <div class="overlay" id="addModal">
                <div class="modal">
                    <button class="close-btn" onclick="closeModal()">×</button>
                    <h2>Add Vehicle</h2>
                    <form method="post" action="process_vehicles.php" enctype="multipart/form-data" onsubmit="return validateAddForm()">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="user-details">
                            <div class="input-box">
                                <span class="details">Brand</span>
                                <input type="text" name="brand" pattern="[A-Za-z\s]{1,50}" title="Letters and spaces only, up to 50 characters" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Model</span>
                                <input type="text" name="model" pattern="[A-Za-z0-9\s]{1,50}" title="Letters, numbers, and spaces only, up to 50 characters" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Year</span>
                                <input type="number" name="year" min="1900" max="<?php echo date('Y'); ?>" required>
                            </div>
                            <div class="input-box">
                                <span class="details">License Plate</span>
                                <input type="text" name="license_plate" pattern="[A-Za-z0-9\-]{1,20}" title="Up to 20 characters, letters, numbers, or hyphens" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Type</span>
                                <select name="type" required>
                                    <option value="">Select</option>
                                    <option value="Utility Vehicle">Utility Vehicle</option>
                                    <option value="Pickup">Pickup</option>
                                    <option value="Medium Truck">Medium Truck</option>
                                    <option value="Bus">Bus</option>
                                    <option value="Refrigerated Vehicle">Refrigerated Vehicle</option>
                                    <option value="Heavy Duty Vehicle">Heavy Duty Vehicle</option>
                                    <option value="Agricultural Vehicle">Agricultural Vehicle</option>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Owner</span>
                                <select name="owner_id" required>
                                    <option value="">Select Owner</option>
                                    <?php
                                    $owner_sql = "SELECT owner_id, first_name, last_name FROM owners";
                                    $owner_result = $conn->query($owner_sql);
                                    while ($owner = $owner_result->fetch_assoc()) {
                                        echo "<option value='{$owner['owner_id']}'>" . htmlspecialchars($owner['first_name'] . " " . $owner['last_name']) . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Color</span>
                                <input type="text" name="color" pattern="[A-Za-z\s]{1,50}" title="Letters and spaces only, up to 50 characters">
                            </div>
                            <div class="input-box">
                                <span class="details">Status</span>
                                <select name="status" required>
                                    <option value="Available">Available</option>
                                    <option value="Unavailable">Unavailable</option>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Daily Rate (DZD)</span>
                                <input type="number" name="daily_rate" step="0.01" min="0" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Weight (kg)</span>
                                <input type="number" name="weight" step="0.01" min="0">
                            </div>
                            <div class="input-box">
                                <span class="details">Location</span>
                                <select name="location" required>
                                    <option value="">Select</option>
                                    <option value="Mascara">Mascara</option>
                                    <option value="Oran">Oran</option>
                                    <option value="Sidi Bel Abbes">Sidi Bel Abbes</option>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Available Without Driver</span>
                                <select name="available_without_driver" required>
                                    <option value="1">Yes</option>
                                    <option value="0">No</option>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Vehicle Images (Exactly 3, JPG/PNG, max 2MB each)</span>
                                <input type="file" name="vehicle_images[]" accept=".jpg,.jpeg,.png" multiple required onchange="validateImages(this)">
                            </div>
                            <div class="input-box">
                                <span class="details">Vehicle Document (PDF, max 5MB)</span>
                                <input type="file" name="vehicle_document" accept=".pdf">
                            </div>
                            <div class="input-box">
                                <span class="details">Insurance Document (PDF, max 5MB)</span>
                                <input type="file" name="insurance_document" accept=".pdf">
                            </div>
                            <div class="input-box">
                                <span class="details">Description</span>
                                <textarea name="description"></textarea>
                            </div>
                        </div>
                        <div class="button">
                            <input type="submit" value="Add">
                        </div>
                    </form>
                </div>
            </div>

            <!-- Edit Vehicle Modal -->
            <div class="overlay" id="editModal">
                <div class="modal">
                    <button class="close-btn" onclick="closeEditModal()">×</button>
                    <h2>Edit Vehicle</h2>
                    <form method="post" action="process_vehicles.php" enctype="multipart/form-data" onsubmit="return validateEditForm()">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="vehicle_id" id="edit_vehicle_id">
                        <div class="user-details">
                            <div class="input-box">
                                <span class="details">Brand</span>
                                <input type="text" name="brand" id="edit_brand" pattern="[A-Za-z\s]{1,50}" title="Letters and spaces only, up to 50 characters" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Model</span>
                                <input type="text" name="model" id="edit_model" pattern="[A-Za-z0-9\s]{1,50}" title="Letters, numbers, and spaces only, up to 50 characters" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Year</span>
                                <input type="number" name="year" id="edit_year" min="1900" max="<?php echo date('Y'); ?>" required>
                            </div>
                            <div class="input-box">
                                <span class="details">License Plate</span>
                                <input type="text" name="license_plate" id="edit_license_plate" pattern="[A-Za-z0-9\-]{1,20}" title="Up to 20 characters, letters, numbers, or hyphens" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Type</span>
                                <select name="type" id="edit_type" required>
                                    <option value="">Select</option>
                                    <option value="Utility Vehicle">Utility Vehicle</option>
                                    <option value="Pickup">Pickup</option>
                                    <option value="Medium Truck">Medium Truck</option>
                                    <option value="Bus">Bus</option>
                                    <option value="Refrigerated Vehicle">Refrigerated Vehicle</option>
                                    <option value="Heavy Duty Vehicle">Heavy Duty Vehicle</option>
                                    <option value="Agricultural Vehicle">Agricultural Vehicle</option>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Owner</span>
                                <select name="owner_id" id="edit_owner_id" required>
                                    <option value="">Select Owner</option>
                                    <?php
                                    $owner_result->data_seek(0);
                                    while ($owner = $owner_result->fetch_assoc()) {
                                        echo "<option value='{$owner['owner_id']}'>" . htmlspecialchars($owner['first_name'] . " " . $owner['last_name']) . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Color</span>
                                <input type="text" name="color" id="edit_color" pattern="[A-Za-z\s]{1,50}" title="Letters and spaces only, up to 50 characters">
                            </div>
                            <div class="input-box">
                                <span class="details">Status</span>
                                <select name="status" id="edit_status" required>
                                    <option value="Available">Available</option>
                                    <option value="Unavailable">Unavailable</option>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Daily Rate (DZD)</span>
                                <input type="number" name="daily_rate" id="edit_daily_rate" step="0.01" min="0" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Weight (kg)</span>
                                <input type="number" name="weight" id="edit_weight" step="0.01" min="0">
                            </div>
                            <div class="input-box">
                                <span class="details">Location</span>
                                <select name="location" id="edit_location" required>
                                    <option value="">Select</option>
                                    <option value="Mascara">Mascara</option>
                                    <option value="Oran">Oran</option>
                                    <option value="Sidi Bel Abbes">Sidi Bel Abbes</option>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Available Without Driver</span>
                                <select name="available_without_driver" id="edit_available_without_driver" required>
                                    <option value="1">Yes</option>
                                    <option value="0">No</option>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Vehicle Images (Replace with exactly 3, JPG/PNG, max 2MB each)</span>
                                <input type="file" name="vehicle_images[]" accept=".jpg,.jpeg,.png" multiple onchange="validateImages(this)">
                            </div>
                            <div class="input-box">
                                <span class="details">Vehicle Document (PDF, max 5MB)</span>
                                <input type="file" name="vehicle_document" accept=".pdf">
                            </div>
                            <div class="input-box">
                                <span class="details">Insurance Document (PDF, max 5MB)</span>
                                <input type="file" name="insurance_document" accept=".pdf">
                            </div>
                            <div class="input-box">
                                <span class="details">Description</span>
                                <textarea name="description" id="edit_description"></textarea>
                            </div>
                        </div>
                        <div class="button">
                            <input type="submit" value="Save">
                        </div>
                    </form>
                </div>
            </div>

            <!-- View Vehicle Modal -->
            <div class="overlay" id="viewModal">
                <div class="modal">
                    <button class="close-btn" onclick="closeViewModal()">×</button>
                    <h2>Vehicle Details</h2>
                    <div class="user-details">
                        <div class="view-box">
                            <span class="details">Vehicle ID</span>
                            <span class="value" id="view_vehicle_id"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Brand</span>
                            <span class="value" id="view_brand"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Model</span>
                            <span class="value" id="view_model"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Year</span>
                            <span class="value" id="view_year"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">License Plate</span>
                            <span class="value" id="view_license_plate"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Type</span>
                            <span class="value" id="view_type"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Owner</span>
                            <span class="value" id="view_owner"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Color</span>
                            <span class="value" id="view_color"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Status</span>
                            <span class="value" id="view_status"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Daily Rate (DZD)</span>
                            <span class="value" id="view_daily_rate"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Weight (kg)</span>
                            <span class="value" id="view_weight"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Location</span>
                            <span class="value" id="view_location"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Available Without Driver</span>
                            <span class="value" id="view_available_without_driver"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Vehicle Document</span>
                            <span class="value" id="view_vehicle_document"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Insurance Document</span>
                            <span class="value" id="view_insurance_document"></span>
                        </div>
                        <div class="view-box">
                            <span class="details">Description</span>
                            <span class="value" id="view_description"></span>
                        </div>
                        <div class="view-box" id="view_images">
                            <span class="details">Images</span>
                            <span class="value" id="view_images_content"></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Confirmation Popup Modal -->
            <div class="overlay" id="confirmModal">
                <div class="modal confirm-modal">
                    <h2 id="confirmTitle">Confirm Action</h2>
                    <p id="confirmMessage"></p>
                    <div class="buttons">
                        <button class="confirm-btn" id="confirmActionBtn">Confirm</button>
                        <button class="cancel-btn" onclick="closeConfirmModal()">Cancel</button>
                    </div>
                </div>
            </div>

            <!-- Pending View Modal -->
            <div id="pendingViewModal" class="modal">
                <div class="modal-content">
                    <span class="close">&times;</span>
                    <h2>Pending Vehicle Details</h2>
                    <div class="modal-body">
                        <p><strong>Brand:</strong> <span id="pendingViewBrand"></span></p>
                        <p><strong>Model:</strong> <span id="pendingViewModel"></span></p>
                        <p><strong>Year:</strong> <span id="pendingViewYear"></span></p>
                        <p><strong>License Plate:</strong> <span id="pendingViewLicensePlate"></span></p>
                        <p><strong>Type:</strong> <span id="pendingViewType"></span></p>
                        <p><strong>Owner:</strong> <span id="pendingViewOwner"></span></p>
                        <p><strong>Color:</strong> <span id="pendingViewColor"></span></p>
                        <p><strong>Status:</strong> <span id="pendingViewStatus"></span></p>
                        <p><strong>Daily Rate:</strong> <span id="pendingViewDailyRate"></span></p>
                        <p><strong>Weight:</strong> <span id="pendingViewWeight"></span></p>
                        <p><strong>Location:</strong> <span id="pendingViewLocation"></span></p>
                        <p><strong>Available Without Driver:</strong> <span id="pendingViewAvailableWithoutDriver"></span></p>
                        <p><strong>Vehicle Document:</strong> <a id="pendingViewVehicleDocument" href="#" target="_blank">View Document</a></p>
                        <p><strong>Insurance Document:</strong> <a id="pendingViewInsuranceDocument" href="#" target="_blank">View Document</a></p>
                        <p><strong>Description:</strong> <span id="pendingViewDescription"></span></p>
                        <div><strong>Images:</strong>
                            <div id="pendingViewImages" class="image-gallery"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Vehicles List -->
            <div class="table-data">
                <!-- Pending Vehicles Table -->
                <?php if ($pending_result->num_rows > 0): ?>
                    <div class="Table">
                        <div class="head">
                            <h3>Pending Vehicles</h3>
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>Image</th>
                                    <th>Brand</th>
                                    <th>Model</th>
                                    <th>License Plate</th>
                                    <th>Owner</th>
                                    <th>Verification Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $pending_result->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <?php if ($row['primary_image']): ?>
                                                <img src="<?php echo htmlspecialchars($row['primary_image']); ?>" alt="Vehicle Image" style="width: 50px; height: 50px; object-fit: cover;">
                                            <?php else: ?>
                                                No Image
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['brand']); ?></td>
                                        <td><?php echo htmlspecialchars($row['model']); ?></td>
                                        <td><?php echo htmlspecialchars($row['license_plate']); ?></td>
                                        <td><?php echo htmlspecialchars($row['owner_first_name'] . ' ' . $row['owner_last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['verification_status']); ?></td>
                                        <td class="action-buttons">
                                            <button class="view-btn" onclick="openPendingViewModal(
                                                '<?php echo htmlspecialchars($row['vehicle_id'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['brand'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['model'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['year'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['license_plate'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['type'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['owner_first_name'] . ' ' . $row['owner_last_name'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['color'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['status'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['daily_rate'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['weight'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['location'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['available_without_driver'] ? 'Yes' : 'No', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['vehicle_document'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['insurance_document'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['description'] ?? '', ENT_QUOTES); ?>'
                                            )" title="View Vehicle">
                                                <i class='bx bx-show'></i>
                                            </button>
                                            <button class="accept-btn" onclick="confirmVehicleAction(<?php echo htmlspecialchars($row['vehicle_id']); ?>, 'accept')" title="Accept Vehicle">
                                                <i class='bx bx-check-circle' style="color: var(--green); font-size: 18px;"></i>
                                            </button>
                                            <button class="reject-btn" onclick="confirmVehicleAction(<?php echo htmlspecialchars($row['vehicle_id']); ?>, 'reject')" title="Reject Vehicle">
                                                <i class='bx bx-x-circle' style="color: var(--red); font-size: 18px;"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <!-- Existing Vehicles Table -->
                <div class="Table">
                    <div class="head">
                        <h3>Vehicles</h3>
                        <form method="post" action="">
                            <div class="form-input">
                                <input type="search" name="search" placeholder="Search by brand, model, or license plate..." value="<?php echo isset($_POST['search']) ? htmlspecialchars($_POST['search']) : ''; ?>">
                                <button type="submit" class="search-btn"><i class='bx bx-search'></i></button>
                            </div>
                        </form>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Brand</th>
                                <th>Model</th>
                                <th>License Plate</th>
                                <th>Owner</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <?php if ($row['primary_image']): ?>
                                                <img src="<?php echo htmlspecialchars($row['primary_image']); ?>" alt="Vehicle Image" style="width: 50px; height: 50px; object-fit: cover;">
                                            <?php else: ?>
                                                No Image
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['brand']); ?></td>
                                        <td><?php echo htmlspecialchars($row['model']); ?></td>
                                        <td><?php echo htmlspecialchars($row['license_plate']); ?></td>
                                        <td><?php echo htmlspecialchars($row['owner_first_name'] . ' ' . $row['owner_last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['status']); ?></td>
                                        <td class="action-buttons">
                                            <button class="view-btn" onclick="openViewModal(
                                                '<?php echo htmlspecialchars($row['vehicle_id'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['brand'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['model'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['year'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['license_plate'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['type'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['owner_first_name'] . ' ' . $row['owner_last_name'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['color'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['status'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['daily_rate'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['weight'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['location'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['available_without_driver'] ? 'Yes' : 'No', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['vehicle_document'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['insurance_document'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['description'] ?? '', ENT_QUOTES); ?>'
                                            )" title="View Vehicle">
                                                <i class='bx bx-show'></i>
                                            </button>
                                            <button class="edit-btn" onclick="openEditModal(
                                                '<?php echo htmlspecialchars($row['vehicle_id'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['brand'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['model'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['year'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['license_plate'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['type'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['owner_id'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['color'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['status'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['daily_rate'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['weight'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['location'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['available_without_driver'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['description'] ?? '', ENT_QUOTES); ?>'
                                            )" title="Edit Vehicle">
                                                <i class='bx bx-edit'></i>
                                            </button>
                                            <button class="delete-btn" onclick="showConfirmModal('Delete Vehicle', 'Are you sure you want to delete this vehicle?', () => confirmDelete(<?php echo htmlspecialchars($row['vehicle_id']); ?>))" title="Delete Vehicle">
                                                <i class='bx bx-trash'></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7">No vehicles found.</td>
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

        function openEditModal(id, brand, model, year, license_plate, type, owner_id, color, status, daily_rate, weight, location, available_without_driver, description) {
            document.getElementById('edit_vehicle_id').value = id;
            document.getElementById('edit_brand').value = brand;
            document.getElementById('edit_model').value = model;
            document.getElementById('edit_year').value = year;
            document.getElementById('edit_license_plate').value = license_plate;
            document.getElementById('edit_type').value = type;
            document.getElementById('edit_owner_id').value = owner_id;
            document.getElementById('edit_color').value = color;
            document.getElementById('edit_status').value = status;
            document.getElementById('edit_daily_rate').value = parseFloat(daily_rate).toFixed(2);
            document.getElementById('edit_weight').value = weight;
            document.getElementById('edit_location').value = location;
            document.getElementById('edit_available_without_driver').value = available_without_driver;
            document.getElementById('edit_description').value = description;
            document.getElementById('editModal').style.display = 'flex';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
            document.querySelector('#editModal form').reset();
        }

        function openViewModal(id, brand, model, year, license_plate, type, owner, color, status, daily_rate, weight, location, available_without_driver, vehicle_document, insurance_document, description) {
            document.getElementById('view_vehicle_id').textContent = id;
            document.getElementById('view_brand').textContent = brand;
            document.getElementById('view_model').textContent = model;
            document.getElementById('view_year').textContent = year;
            document.getElementById('view_license_plate').textContent = license_plate;
            document.getElementById('view_type').textContent = type;
            document.getElementById('view_owner').textContent = owner;
            document.getElementById('view_color').textContent = color || 'N/A';
            document.getElementById('view_status').textContent = status;
            document.getElementById('view_daily_rate').textContent = parseFloat(daily_rate).toFixed(2);
            document.getElementById('view_weight').textContent = weight || 'N/A';
            document.getElementById('view_location').textContent = location || 'N/A';
            document.getElementById('view_available_without_driver').textContent = available_without_driver;
            document.getElementById('view_vehicle_document').innerHTML = vehicle_document ? `<a href="${vehicle_document}" target="_blank">View Document</a>` : 'None';
            document.getElementById('view_insurance_document').innerHTML = insurance_document ? `<a href="${insurance_document}" target="_blank">View Document</a>` : 'None';
            document.getElementById('view_description').textContent = description || 'N/A';
            
            // Fetch images for the vehicle
            fetchImages(id).then(images => {
                const imagesContainer = document.getElementById('view_images_content');
                imagesContainer.innerHTML = images.length ? images.map(img => `<a href="${img}" target="_blank"><img src="${img}" alt="Vehicle Image"></a>`).join('') : 'No Images';
            }).catch(error => {
                console.error('Error fetching images:', error);
                document.getElementById('view_images_content').innerHTML = 'Error loading images';
            });
            
            document.getElementById('viewModal').style.display = 'flex';
        }

        async function fetchImages(vehicleId) {
            try {
                const response = await fetch(`get_vehicle_images.php?vehicle_id=${vehicleId}`);
                if (!response.ok) throw new Error('Network response was not ok');
                const data = await response.json();
                return data.images || [];
            } catch (error) {
                console.error('Fetch error:', error);
                return [];
            }
        }

        function closeViewModal() {
            document.getElementById('viewModal').style.display = 'none';
        }

        function showConfirmModal(title, message, actionCallback) {
            document.getElementById('confirmTitle').textContent = title;
            document.getElementById('confirmMessage').textContent = message;
            const confirmBtn = document.getElementById('confirmActionBtn');
            confirmBtn.onclick = actionCallback;
            document.getElementById('confirmModal').style.display = 'flex';
        }

        function closeConfirmModal() {
            document.getElementById('confirmModal').style.display = 'none';
        }

        function closeNotifyModal() {
            document.getElementById('notifyModal').style.display = 'none';
        }

        function confirmDelete(id) {
            const form = document.createElement('form');
            form.method = 'post';
            form.action = 'process_vehicles.php';
            form.innerHTML = `
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="vehicle_id" value="${id}">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            `;
            document.body.appendChild(form);
            form.submit();
            closeConfirmModal();
        }

        function validateImages(input) {
            const files = input.files;
            if (files.length !== 3) {
                alert('Exactly 3 images are required.');
                input.value = '';
                return false;
            }
            const allowedTypes = ['image/jpeg', 'image/png'];
            const maxSize = 2 * 1024 * 1024; // 2MB
            for (let file of files) {
                if (!allowedTypes.includes(file.type)) {
                    alert('Images must be JPG or PNG.');
                    input.value = '';
                    return false;
                }
                if (file.size > maxSize) {
                    alert('Each image must not exceed 2MB.');
                    input.value = '';
                    return false;
                }
            }
            return true;
        }

        function validateAddForm() {
            const brand = document.querySelector('#addModal input[name="brand"]').value;
            const model = document.querySelector('#addModal input[name="model"]').value;
            const year = document.querySelector('#addModal input[name="year"]').value;
            const license_plate = document.querySelector('#addModal input[name="license_plate"]').value;
            const daily_rate = document.querySelector('#addModal input[name="daily_rate"]').value;
            const weight = document.querySelector('#addModal input[name="weight"]').value;
            const vehicle_document = document.querySelector('#addModal input[name="vehicle_document"]').files[0];
            const insurance_document = document.querySelector('#addModal input[name="insurance_document"]').files[0];

            if (!/^[A-Za-z\s]{1,50}$/.test(brand)) {
                alert('Brand must contain letters and spaces only, up to 50 characters.');
                return false;
            }
            if (!/^[A-Za-z0-9\s]{1,50}$/.test(model)) {
                alert('Model must contain letters, numbers, and spaces only, up to 50 characters.');
                return false;
            }
            if (year < 1900 || year > <?php echo date('Y'); ?>) {
                alert('Year must be between 1900 and the current year.');
                return false;
            }
            if (!/^[A-Za-z0-9\-]{1,20}$/.test(license_plate)) {
                alert('License plate must be up to 20 characters, letters, numbers, or hyphens.');
                return false;
            }
            if (daily_rate < 0) {
                alert('Daily rate cannot be negative.');
                return false;
            }
            if (weight && weight < 0) {
                alert('Weight cannot be negative.');
                return false;
            }
            if (vehicle_document) {
                if (vehicle_document.type !== 'application/pdf') {
                    alert('Vehicle document must be a PDF.');
                    return false;
                }
                if (vehicle_document.size > 5 * 1024 * 1024) {
                    alert('Vehicle document must not exceed 5MB.');
                    return false;
                }
            }
            if (insurance_document) {
                if (insurance_document.type !== 'application/pdf') {
                    alert('Insurance document must be a PDF.');
                    return false;
                }
                if (insurance_document.size > 5 * 1024 * 1024) {
                    alert('Insurance document must not exceed 5MB.');
                    return false;
                }
            }
            return validateImages(document.querySelector('#addModal input[name="vehicle_images[]"]'));
        }

        function validateEditForm() {
            const brand = document.querySelector('#editModal input[name="brand"]').value;
            const model = document.querySelector('#editModal input[name="model"]').value;
            const year = document.querySelector('#editModal input[name="year"]').value;
            const license_plate = document.querySelector('#editModal input[name="license_plate"]').value;
            const daily_rate = document.querySelector('#editModal input[name="daily_rate"]').value;
            const weight = document.querySelector('#editModal input[name="weight"]').value;
            const vehicle_document = document.querySelector('#editModal input[name="vehicle_document"]').files[0];
            const insurance_document = document.querySelector('#editModal input[name="insurance_document"]').files[0];
            const images = document.querySelector('#editModal input[name="vehicle_images[]"]').files;

            if (!/^[A-Za-z\s]{1,50}$/.test(brand)) {
                alert('Brand must contain letters and spaces only, up to 50 characters.');
                return false;
            }
            if (!/^[A-Za-z0-9\s]{1,50}$/.test(model)) {
                alert('Model must contain letters, numbers, and spaces only, up to 50 characters.');
                return false;
            }
            if (year < 1900 || year > <?php echo date('Y'); ?>) {
                alert('Year must be between 1900 and the current year.');
                return false;
            }
            if (!/^[A-Za-z0-9\-]{1,20}$/.test(license_plate)) {
                alert('License plate must be up to 20 characters, letters, numbers, or hyphens.');
                return false;
            }
            if (daily_rate < 0) {
                alert('Daily rate cannot be negative.');
                return false;
            }
            if (weight && weight < 0) {
                alert('Weight cannot be negative.');
                return false;
            }
            if (vehicle_document) {
                if (vehicle_document.type !== 'application/pdf') {
                    alert('Vehicle document must be a PDF.');
                    return false;
                }
                if (vehicle_document.size > 5 * 1024 * 1024) {
                    alert('Vehicle document must not exceed 5MB.');
                    return false;
                }
            }
            if (insurance_document) {
                if (insurance_document.type !== 'application/pdf') {
                    alert('Insurance document must be a PDF.');
                    return false;
                }
                if (insurance_document.size > 5 * 1024 * 1024) {
                    alert('Insurance document must not exceed 5MB.');
                    return false;
                }
            }
            if (images.length > 0) {
                return validateImages(document.querySelector('#editModal input[name="vehicle_images[]"]'));
            }
            return true;
        }

        // Client-side validation for notify form
        document.getElementById('notifyForm').addEventListener('submit', function(e) {
            const title = document.getElementById('notify_title').value.trim();
            const message = document.getElementById('notify_message').value.trim();
            if (title.length === 0) {
                alert('Notification title is required.');
                e.preventDefault();
            } else if (title.length > 255) {
                alert('Notification title must not exceed 255 characters.');
                e.preventDefault();
            } else if (message.length === 0) {
                alert('Notification message is required.');
                e.preventDefault();
            }
        });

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

        function confirmVehicleAction(vehicleId, action) {
            const actionText = action === 'accept' ? 'Accept' : 'Reject';
            showConfirmModal(
                `${actionText} Vehicle`,
                `Are you sure you want to ${actionText.toLowerCase()} this vehicle?`,
                () => {
                    const form = document.createElement('form');
                    form.method = 'post';
                    form.action = 'process_vehicle_pending.php';
                    form.innerHTML = `
                        <input type="hidden" name="action" value="${action}_vehicle">
                        <input type="hidden" name="vehicle_id" value="${vehicleId}">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    `;
                    document.body.appendChild(form);
                    form.submit();
                    closeConfirmModal();
                }
            );
        }

        function openPendingViewModal(vehicleId, brand, model, year, licensePlate, type, owner, color, status, dailyRate, weight, location, availableWithoutDriver, vehicleDocument, insuranceDocument, description) {
            document.getElementById('pendingViewBrand').textContent = brand;
            document.getElementById('pendingViewModel').textContent = model;
            document.getElementById('pendingViewYear').textContent = year;
            document.getElementById('pendingViewLicensePlate').textContent = licensePlate;
            document.getElementById('pendingViewType').textContent = type;
            document.getElementById('pendingViewOwner').textContent = owner;
            document.getElementById('pendingViewColor').textContent = color || 'N/A';
            document.getElementById('pendingViewStatus').textContent = status;
            document.getElementById('pendingViewDailyRate').textContent = dailyRate;
            document.getElementById('pendingViewWeight').textContent = weight || 'N/A';
            document.getElementById('pendingViewLocation').textContent = location || 'N/A';
            document.getElementById('pendingViewAvailableWithoutDriver').textContent = availableWithoutDriver;
            document.getElementById('pendingViewDescription').textContent = description || 'N/A';

            // Handle documents
            const vehicleDocLink = document.getElementById('pendingViewVehicleDocument');
            if (vehicleDocument) {
                vehicleDocLink.href = vehicleDocument;
                vehicleDocLink.textContent = 'View Document';
            } else {
                vehicleDocLink.href = '#';
                vehicleDocLink.textContent = 'No Document';
                vehicleDocLink.style.pointerEvents = 'none';
            }
            const insuranceDocLink = document.getElementById('pendingViewInsuranceDocument');
            if (insuranceDocument) {
                insuranceDocLink.href = insuranceDocument;
                insuranceDocLink.textContent = 'View Document';
            } else {
                insuranceDocLink.href = '#';
                insuranceDocLink.textContent = 'No Document';
                insuranceDocLink.style.pointerEvents = 'none';
            }

            // Fetch and display images
            const imageGallery = document.getElementById('pendingViewImages');
            imageGallery.innerHTML = '';
            fetch(`get_vehicle_images.php?vehicle_id=${vehicleId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.images && data.images.length > 0) {
                        data.images.forEach(image => {
                            const img = document.createElement('img');
                            img.src = image;
                            img.alt = 'Vehicle Image';
                            img.style.maxWidth = '100px';
                            img.style.margin = '5px';
                            imageGallery.appendChild(img);
                        });
                    } else {
                        imageGallery.textContent = 'No images available.';
                    }
                })
                .catch(error => {
                    console.error('Error fetching images:', error);
                    imageGallery.textContent = 'Error loading images.';
                });

            document.getElementById('pendingViewModal').style.display = 'block';
        }

        // Close modals
        document.querySelectorAll('.modal .close').forEach(closeBtn => {
            closeBtn.addEventListener('click', () => {
                closeBtn.closest('.modal').style.display = 'none';
            });
        });

        // Close modal when clicking outside
        window.addEventListener('click', (event) => {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        });
    </script>
</body>
</html>
<?php
$stmt->close();
$conn->close();
?>
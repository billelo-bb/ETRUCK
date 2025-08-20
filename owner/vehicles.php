<?php
session_start();
if (!isset($_SESSION['owner_id'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    error_log("Vehicles DB Connection Error: " . $conn->connect_error);
    die("Connection error: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$owner_id = (int)$_SESSION['owner_id'];

// Handle search
$search_query = "";
$search_param = "";
if (isset($_POST['search']) && !empty(trim($_POST['search']))) {
    $search_param = "%" . trim($_POST['search']) . "%";
    $search_query = "AND (LOWER(brand) LIKE LOWER(?) OR LOWER(model) LIKE LOWER(?) OR LOWER(license_plate) LIKE LOWER(?) OR LOWER(status) LIKE LOWER(?))";
}

// Pagination
$per_page = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $per_page;

// Count total records
$count_sql = "SELECT COUNT(*) as total FROM vehicles WHERE owner_id = ? $search_query";
$count_stmt = $conn->prepare($count_sql);
if ($search_query) {
    $count_stmt->bind_param("issss", $owner_id, $search_param, $search_param, $search_param, $search_param);
} else {
    $count_stmt->bind_param("i", $owner_id);
}
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();
$total_pages = ceil($total_records / $per_page);

// Fetch vehicles
$sql = "SELECT v.vehicle_id, v.brand, v.model, v.year, v.license_plate, v.type, v.color, v.status, v.description, v.available_without_driver, v.vehicle_document, v.insurance_document, v.location, v.daily_rate, v.weight, v.verification_status, vi.image AS primary_image
        FROM vehicles v
        LEFT JOIN vehicle_images vi ON v.vehicle_id = vi.vehicle_id AND vi.is_primary = 1
        WHERE v.owner_id = ? $search_query
        ORDER BY v.vehicle_id DESC
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
if ($search_query) {
    $stmt->bind_param("issssii", $owner_id, $search_param, $search_param, $search_param, $search_param, $per_page, $offset);
} else {
    $stmt->bind_param("iii", $owner_id, $per_page, $offset);
}
$stmt->execute();
$result = $stmt->get_result();

// Fetch unread notifications count
$unread_stmt = $conn->prepare("SELECT COUNT(*) FROM notifications n JOIN user_types ut ON n.notification_id = ut.notification_id WHERE ut.owner_id = ? AND n.status IN ('pending', 'sent')");
$unread_stmt->bind_param("i", $owner_id);
$unread_stmt->execute();
$unread_count = $unread_stmt->get_result()->fetch_row()[0];
$unread_stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicles</title>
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
        .notification-dot {
            position: absolute;
            right: 10px;
            width: 10px;
            height: 10px;
            background: var(--red);
            border-radius: 50%;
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
            overflow-x: auto;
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
            table-layout: fixed;
        }
        #content main .table-data .Table table th {
            padding: 12px 8px;
            font-size: 13px;
            text-align: left;
            border-bottom: 1px solid var(--grey);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        #content main .table-data .Table table td {
            padding: 12px 8px;
            word-wrap: break-word;
            max-width: 150px;
            overflow: hidden;
            text-overflow: ellipsis;
            vertical-align: middle;
        }
        #content main .table-data .Table table td a {
            display: inline-block;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        #content main .table-data .Table table .vehicle-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 4px;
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
            gap: 10px;
        }
        .user-details .input-box {
            margin-bottom: 15px;
            width: calc(50% - 10px);
        }
        .user-details .input-box.full-width {
            width: 100%;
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
        .action-buttons .edit-btn i {
            color: #28a745;
            font-size: 18px;
        }
        .action-buttons .delete-btn i {
            color: var(--red);
            font-size: 18px;
        }
        @media (max-width: 584px) {
            .user-details .input-box {
                width: 100%;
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
        <h2>Owner Portal</h2>
        <a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
            <i class='bx bxs-dashboard'></i>Dashboard
        </a>
        <a href="profile.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>">
            <i class='bx bxs-user'></i>Profile
        </a>
        <a href="vehicles.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'vehicles.php' ? 'active' : ''; ?>">
            <i class='bx bxs-car'></i>Vehicles
        </a>
        <a href="rentals.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'rentals.php' ? 'active' : ''; ?>">
            <i class='bx bxs-calendar-check'></i>Rentals
        </a>
        <a href="payments.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'payments.php' ? 'active' : ''; ?>">
            <i class='bx bxs-wallet'></i>Payments
        </a>
        <a href="issues.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'issues.php' ? 'active' : ''; ?>">
            <i class='bx bxs-error'></i>Issues
        </a>
        <a href="notifications.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'notifications.php' ? 'active' : ''; ?>">
            <i class='bx bxs-bell'></i>Notifications
            <?php if ($unread_count > 0): ?>
                <span class="notification-dot"></span>
            <?php endif; ?>
        </a>
        <a href="logout.php">
            <i class='bx bxs-log-out-circle'></i>Logout
        </a>
    </div>

    <section id="content">
        <main>
            <div class="head-title">
                <div class="left">
                    <h1>Vehicles</h1>
                </div>
                <a href="#" class="btn-add" onclick="openAddModal()">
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

            <div class="table-data">
                <div class="Table">
                    <div class="head">
                        <h3>Vehicle List</h3>
                        <div>
                            <form method="post" action="" style="display: inline;">
                                <div class="form-input">
                                    <input type="search" name="search" placeholder="Search by brand, model, or status..." value="<?php echo isset($_POST['search']) ? htmlspecialchars($_POST['search']) : ''; ?>">
                                    <button type="submit" class="search-btn"><i class='bx bx-search'></i></button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 5%;">ID</th>
                                <th style="width: 10%;">Image</th>
                                <th style="width: 10%;">Brand</th>
                                <th style="width: 10%;">Model</th>
                                <th style="width: 7%;">Year</th>
                                <th style="width: 10%;">License Plate</th>
                                <th style="width: 10%;">Type</th>
                                <th style="width: 10%;">Status</th>
                                <th style="width: 10%;">Daily Rate</th>
                                <th style="width: 10%;">Verification</th>
                                <th style="width: 10%;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['vehicle_id']); ?></td>
                                        <td>
                                            <?php if ($row['primary_image']): ?>
                                                <img src="<?php echo htmlspecialchars($row['primary_image']); ?>" class="vehicle-image" alt="Vehicle Image">
                                            <?php else: ?>
                                                No Image
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['brand']); ?></td>
                                        <td><?php echo htmlspecialchars($row['model']); ?></td>
                                        <td><?php echo htmlspecialchars($row['year']); ?></td>
                                        <td><?php echo htmlspecialchars($row['license_plate']); ?></td>
                                        <td><?php echo htmlspecialchars($row['type']); ?></td>
                                        <td><?php echo htmlspecialchars($row['status']); ?></td>
                                        <td><?php echo number_format($row['daily_rate'], 2); ?> DZD</td>
                                        <td><?php echo htmlspecialchars($row['verification_status']); ?></td>
                                        <td class="action-buttons">
                                            <button class="edit-btn" onclick="openEditModal(<?php echo htmlspecialchars($row['vehicle_id']); ?>)" title="Edit Vehicle">
                                                <i class='bx bxs-edit'></i>
                                            </button>
                                            <button class="delete-btn" onclick="confirmDelete(<?php echo htmlspecialchars($row['vehicle_id']); ?>)" title="Delete Vehicle">
                                                <i class='bx bxs-trash'></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="11">No vehicles found.</td>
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

            <div class="overlay" id="addModal">
                <div class="modal">
                    <button class="close-btn" onclick="closeAddModal()">×</button>
                    <h2>Add Vehicle</h2>
                    <form method="post" action="process.php" enctype="multipart/form-data" onsubmit="return validateVehicleForm('add')">
                        <input type="hidden" name="action" value="add_vehicle">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="user-details" style="display: flex; flex-wrap: wrap; gap: 20px;">
                            <div class="input-box">
                                <span class="details">Brand</span>
                                <input type="text" name="brand" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Model</span>
                                <input type="text" name="model" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Year</span>
                                <input type="number" name="year" min="1900" max="2025" required>
                            </div>
                            <div class="input-box">
                                <span class=" particulars">License Plate</span>
                                <input type="text" name="license_plate" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Type</span>
                                <select name="type" required>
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
                                <span class="details">Color</span>
                                <input type="text" name="color" required>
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
                                    <option value="Mascara">Mascara</option>
                                    <option value="Oran">Oran</option>
                                    <option value="Sidi Bel Abbes">Sidi Bel Abbes</option>
                                </select>
                            </div>
                            <div class="input-box full-width">
                                <span class="details">Description</span>
                                <textarea name="description"></textarea>
                            </div>
                            <div class="input-box">
                                <span class="details">Available Without Driver</span>
                                <input type="checkbox" name="available_without_driver" value="1" checked>
                            </div>
                            <div class="input-box">
                                <span class="details">Vehicle Document</span>
                                <input type="file" name="vehicle_document" accept=".pdf,.jpg,.jpeg,.png">
                            </div>
                            <div class="input-box">
                                <span class="details">Insurance Document</span>
                                <input type="file" name="insurance_document" accept=".pdf,.jpg,.jpeg,.png">
                            </div>
                            <div class="input-box full-width">
                                <span class="details">Primary Image (Required)</span>
                                <input type="file" name="primary_image" accept=".jpg,.jpeg,.png" required>
                            </div>
                            <div class="input-box full-width">
                                <span class="details">Secondary Image (Optional)</span>
                                <input type="file" name="secondary_image" accept=".jpg,.jpeg,.png">
                            </div>
                            <div class="input-box full-width">
                                <span class="details">Tertiary Image (Optional)</span>
                                <input type="file" name="tertiary_image" accept=".jpg,.jpeg,.png">
                            </div>
                        </div>
                        <div class="button">
                            <input type="submit" value="Add Vehicle" class="confirm">
                        </div>
                    </form>
                </div>
            </div>

            <div class="overlay" id="editModal">
                <div class="modal">
                    <button class="close-btn" onclick="closeEditModal()">×</button>
                    <h2>Edit Vehicle</h2>
                    <form method="post" action="process.php" enctype="multipart/form-data" onsubmit="return validateVehicleForm('edit')">
                        <input type="hidden" name="action" value="edit_vehicle">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="vehicle_id" id="edit_vehicle_id">
                        <div class="user-details" style="display: flex; flex-wrap: wrap; gap: 20px;" id="edit_vehicle_form">
                            <!-- Populated via JavaScript -->
                        </div>
                        <div class="button">
                            <input type="button" value="Cancel" class="cancel" onclick="closeEditModal()">
                            <input type="submit" value="Update Vehicle" class="confirm">
                        </div>
                    </form>
                </div>
            </div>

            <div class="overlay" id="deleteModal">
                <div class="modal confirmation-modal">
                    <button class="close-btn" onclick="closeDeleteModal()">×</button>
                    <h2>Confirm Deletion</h2>
                    <p>Are you sure you want to delete this vehicle? This action cannot be undone.</p>
                    <div class="confirmation-buttons">
                        <input type="button" value="Cancel" onclick="closeDeleteModal()">
                        <input type="button" value="Delete" onclick="submitDelete()">
                    </div>
                </div>
            </div>
        </main>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        let deleteVehicleId = null;

        function openAddModal() {
            document.getElementById('addModal').style.display = 'flex';
        }

        function closeAddModal() {
            document.getElementById('addModal').style.display = 'none';
            document.querySelector('#addModal form').reset();
        }

        function openEditModal(vehicleId) {
            fetch('process.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=get_vehicle&vehicle_id=${vehicleId}&csrf_token=<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>`
            })
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    Swal.fire('Error', data.error, 'error');
                    return;
                }
                const formContent = `
                    <div class="input-box">
                        <span class="details">Brand</span>
                        <input type="text" name="brand" value="${data.brand}" required>
                    </div>
                    <div class="input-box">
                        <span class="details">Model</span>
                        <input type="text" name="model" value="${data.model}" required>
                    </div>
                    <div class="input-box">
                        <span class="details">Year</span>
                        <input type="number" name="year" min="1900" max="2025" value="${data.year}" required>
                    </div>
                    <div class="input-box">
                        <span class="details">License Plate</span>
                        <input type="text" name="license_plate" value="${data.license_plate}" required>
                    </div>
                    <div class="input-box">
                        <span class="details">Type</span>
                        <select name="type" required>
                            <option value="Utility Vehicle" ${data.type === 'Utility Vehicle' ? 'selected' : ''}>Utility Vehicle</option>
                            <option value="Pickup" ${data.type === 'Pickup' ? 'selected' : ''}>Pickup</option>
                            <option value="Medium Truck" ${data.type === 'Medium Truck' ? 'selected' : ''}>Medium Truck</option>
                            <option value="Bus" ${data.type === 'Bus' ? 'selected' : ''}>Bus</option>
                            <option value="Refrigerated Vehicle" ${data.type === 'Refrigerated Vehicle' ? 'selected' : ''}>Refrigerated Vehicle</option>
                            <option value="Heavy Duty Vehicle" ${data.type === 'Heavy Duty Vehicle' ? 'selected' : ''}>Heavy Duty Vehicle</option>
                            <option value="Agricultural Vehicle" ${data.type === 'Agricultural Vehicle' ? 'selected' : ''}>Agricultural Vehicle</option>
                        </select>
                    </div>
                    <div class="input-box">
                        <span class="details">Color</span>
                        <input type="text" name="color" value="${data.color}" required>
                    </div>
                    <div class="input-box">
                        <span class="details">Status</span>
                        <select name="status" required>
                            <option value="Available" ${data.status === 'Available' ? 'selected' : ''}>Available</option>
                            <option value="Unavailable" ${data.status === 'Unavailable' ? 'selected' : ''}>Unavailable</option>
                        </select>
                    </div>
                    <div class="input-box">
                        <span class="details">Daily Rate (DZD)</span>
                        <input type="number" name="daily_rate" step="0.01" min="0" value="${data.daily_rate}" required>
                    </div>
                    <div class="input-box">
                        <span class="details">Weight (kg)</span>
                        <input type="number" name="weight" step="0.01" min="0" value="${data.weight || ''}">
                    </div>
                    <div class="input-box">
                        <span class="details">Location</span>
                        <select name="location" required>
                            <option value="Mascara" ${data.location === 'Mascara' ? 'selected' : ''}>Mascara</option>
                            <option value="Oran" ${data.location === 'Oran' ? 'selected' : ''}>Oran</option>
                            <option value="Sidi Bel Abbes" ${data.location === 'Sidi Bel Abbes' ? 'selected' : ''}>Sidi Bel Abbes</option>
                        </select>
                    </div>
                    <div class="input-box full-width">
                        <span class="details">Description</span>
                        <textarea name="description">${data.description || ''}</textarea>
                    </div>
                    <div class="input-box">
                        <span class="details">Available Without Driver</span>
                        <input type="checkbox" name="available_without_driver" value="1" ${data.available_without_driver ? 'checked' : ''}>
                    </div>
                    <div class="input-box">
                        <span class="details">Vehicle Document</span>
                        ${data.vehicle_document ? `<div class="document-links"><a href="${data.vehicle_document}" target="_blank">View Current</a></div>` : ''}
                        <input type="file" name="vehicle_document" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                    <div class="input-box">
                        <span class="details">Insurance Document</span>
                        ${data.insurance_document ? `<div class="document-links"><a href="${data.insurance_document}" target="_blank">View Current</a></div>` : ''}
                        <input type="file" name="insurance_document" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                    <div class="input-box full-width">
                        <span class="details">Vehicle Images</span>
                        <input type="file" name="vehicle_images[]" multiple accept=".jpg,.jpeg,.png">
                    </div>
                `;
                document.getElementById('edit_vehicle_id').value = vehicleId;
                document.getElementById('edit_vehicle_form').innerHTML = formContent;
                document.getElementById('editModal').style.display = 'flex';
            })
            .catch(error => {
                Swal.fire('Error', 'Failed to load vehicle data.', 'error');
                console.error('Error:', error);
            });
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
            document.getElementById('edit_vehicle_form').innerHTML = '';
        }

        function confirmDelete(vehicleId) {
            deleteVehicleId = vehicleId;
            document.getElementById('deleteModal').style.display = 'flex';
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
            deleteVehicleId = null;
        }

        function submitDelete() {
            if (deleteVehicleId) {
                const form = document.createElement('form');
                form.method = 'post';
                form.action = 'process.php';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_vehicle">
                    <input type="hidden" name="vehicle_id" value="${deleteVehicleId}">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function validateVehicleForm(type) {
            const year = document.querySelector(`#${type}Modal input[name="year"]`).value;
            const dailyRate = document.querySelector(`#${type}Modal input[name="daily_rate"]`).value;
            const weight = document.querySelector(`#${type}Modal input[name="weight"]`).value;
            const primaryImage = document.querySelector(`#${type}Modal input[name="primary_image"]`);

            if (year < 1900 || year > 2025) {
                Swal.fire('Error', 'Year must be between 1900 and 2025.', 'error');
                return false;
            }
            if (dailyRate < 0) {
                Swal.fire('Error', 'Daily rate cannot be negative.', 'error');
                return false;
            }
            if (weight && weight < 0) {
                Swal.fire('Error', 'Weight cannot be negative.', 'error');
                return false;
            }
            if (type === 'add' && !primaryImage.value) {
                Swal.fire('Error', 'Primary image is required.', 'error');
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
                    closeAddModal();
                    closeEditModal();
                    closeDeleteModal();
                }
            });
        });
    </script>
</body>
</html>
<?php
$stmt->close();
$conn->close();
?>
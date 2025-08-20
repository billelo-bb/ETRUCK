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

// Fetch vehicles for dropdown
$vehicles_sql = "SELECT vehicle_id, CONCAT(brand, ' ', model) AS vehicle_name FROM vehicles ORDER BY brand";
$vehicles_result = $conn->query($vehicles_sql);
$vehicles = [];
if ($vehicles_result->num_rows > 0) {
    while ($row = $vehicles_result->fetch_assoc()) {
        $vehicles[] = $row;
    }
}

// Fetch customers for dropdown
$customers_sql = "SELECT customer_id, CONCAT(first_name, ' ', last_name) AS customer_name, email, phone FROM customers ORDER BY first_name";
$customers_result = $conn->query($customers_sql);
$customers = [];
if ($customers_result->num_rows > 0) {
    while ($row = $customers_result->fetch_assoc()) {
        $customers[] = $row;
    }
}

// Fetch drivers for dropdown
$drivers_sql = "SELECT driver_id, CONCAT(first_name, ' ', last_name) AS driver_name FROM drivers ORDER BY first_name";
$drivers_result = $conn->query($drivers_sql);
$drivers = [];
if ($drivers_result->num_rows > 0) {
    while ($row = $drivers_result->fetch_assoc()) {
        $drivers[] = $row;
    }
}

// Handle search
$search_query = "";
$search_param = "";
if (isset($_POST['search']) && !empty(trim($_POST['search']))) {
    $search_param = "%" . trim($_POST['search']) . "%";
    $search_query = "WHERE LOWER(v.brand) LIKE LOWER(?) OR LOWER(v.model) LIKE LOWER(?) OR LOWER(CONCAT(c.first_name, ' ', c.last_name)) LIKE LOWER(?) OR LOWER(r.status) LIKE LOWER(?)";
}

// Pagination
$per_page = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $per_page;

// Count total records
$count_sql = "SELECT COUNT(*) as total 
              FROM rentals r
              LEFT JOIN vehicles v ON r.vehicle_id = v.vehicle_id
              LEFT JOIN customers c ON r.customer_id = c.customer_id
              $search_query";
$count_stmt = $conn->prepare($count_sql);
if ($search_query) {
    $count_stmt->bind_param("ssss", $search_param, $search_param, $search_param, $search_param);
}
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();
$total_pages = ceil($total_records / $per_page);

// Fetch rentals
$sql = "SELECT r.*, 
               CONCAT(v.brand, ' ', v.model) AS vehicle_name,
               CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
               c.email AS customer_email,
               c.phone AS customer_phone,
               CONCAT(d.first_name, ' ', d.last_name) AS driver_name
        FROM rentals r
        LEFT JOIN vehicles v ON r.vehicle_id = v.vehicle_id
        LEFT JOIN customers c ON r.customer_id = c.customer_id
        LEFT JOIN drivers d ON r.driver_id = d.driver_id
        $search_query
        ORDER BY r.start_date DESC
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
if ($search_query) {
    $stmt->bind_param("ssssii", $search_param, $search_param, $search_param, $search_param, $per_page, $offset);
} else {
    $stmt->bind_param("ii", $per_page, $offset);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rentals</title>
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
            text-decoration: none;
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
        .user-details .input-box input:focus,
        .user-details .input-box input:valid,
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
        .action-buttons .edit-btn i {
            color: var(--blue);
            font-size: 18px;
        }
        .action-buttons .delete-btn i {
            color: var(--red);
            font-size: 18px;
        }
        .action-buttons .invoice-btn i {
            color: #28a745;
            font-size: 18px;
        }
        .action-buttons .block-btn i {
            color: #ff9800;
            font-size: 18px;
        }
        #confirmModal .modal {
            max-width: 400px;
            text-align: center;
        }
        #confirmModal .modal p {
            margin: 20px 0;
            font-size: 16px;
            color: var(--dark);
        }
        #confirmModal .button input {
            width: 100%;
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
        }
        /* Invoice Modal Styles */
        .invoice-modal {
            max-width: 800px;
            width: 95%;
            padding: 0;
            background: #fff;
            border-radius: 0;
        }
        .invoice-container {
            padding: 30px;
            font-family: var(--lato);
            color: #000;
        }
        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid var(--blue);
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .invoice-header h1 {
            font-family: var(--poppins);
            font-size: 28px;
            color: var(--blue);
            margin: 0;
        }
        .invoice-details {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        .invoice-details div {
            width: 45%;
        }
        .invoice-details h3 {
            font-family: var(--poppins);
            font-size: 16px;
            margin-bottom: 10px;
            color: var(--dark);
        }
        .invoice-details p {
            margin: 5px 0;
            font-size: 14px;
        }
        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .invoice-table th, .invoice-table td {
            border: 1px solid var(--dark-grey);
            padding: 10px;
            text-align: left;
            font-size: 14px;
        }
        .invoice-table th {
            background: var(--blue);
            color: var(--light);
            font-family: var(--poppins);
        }
        .invoice-table td {
            background: var(--light);
        }
        .invoice-total {
            text-align: right;
            margin-bottom: 20px;
        }
        .invoice-total p {
            font-size: 16px;
            margin: 5px 0;
        }
        .invoice-total .total {
            font-weight: 700;
            font-size: 18px;
            color: var(--blue);
        }
        .invoice-signature {
            margin-top: 30px;
            text-align: right;
        }
        .invoice-signature img {
            width: 150px;
            height: auto;
        }
        .print-btn {
            display: block;
            margin: 20px auto;
            padding: 10px 20px;
            background: var(--blue);
            color: var(--light);
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .print-btn:hover {
            background: #2a7cc7;
        }
        @media print {
            @page { margin: 1cm; }
            body * {
                visibility: hidden;
            }
            .invoice-modal, .invoice-modal * {
                visibility: visible;
            }
            .invoice-modal {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                max-width: 100%;
                margin: 0;
                padding: 0;
                box-shadow: none;
                border: none;
                background: #fff;
                overflow: visible;
            }
            .invoice-container {
                padding: 20px;
                width: 100%;
                background: #fff;
                color: #000;
            }
            .close-btn, .print-btn {
                display: none;
            }
            .invoice-table th {
                background: #000;
                color: #fff;
            }
            .invoice-table td {
                background: #fff;
            }
            .invoice-header, .invoice-details, .invoice-total, .invoice-signature {
                color: #000;
            }
        }
    </style>
</head>
<body>
    <?php
    // Display alerts from process_locations.php
    if (isset($_GET['alert_message']) && isset($_GET['alert_class'])) {
        $alert_message = htmlspecialchars($_GET['alert_message']);
        $alert_class = htmlspecialchars($_GET['alert_class']);
        echo "<div class='custom-alert $alert_class'>$alert_message</div>";
    }
    ?>
    <div class="sidebar">
        <h2>Admin Dashboard</h2>
        <a href="Dashboard.php"><i class='bx bxs-dashboard'></i>Dashboard</a>
        <a href="users.php"><i class='bx bxs-group'></i>Customers</a>
        <a href="Proprietaires.php"><i class='bx bxs-group'></i>Owners</a>
        <a href="Chauffeur.php"><i class='bx bxs-user'></i>Drivers</a>
        <a href="Vehicles.php"><i class='bx bxs-car'></i>Vehicles</a>
        <a href="reservations.php" class="active"><i class='bx bxs-calendar-check'></i>Reservations</a>
        <a href="payment.php"><i class='bx bxs-wallet'></i>Payments</a>
        <a href="notifications.php"><i class='bx bxs-bell'></i>Notifications</a>
    </div>

    <section id="content">
        <main>
            <div class="head-title">
                <div class="left">
                    <h1>Rentals</h1>
                </div>
                <a href="#" class="btn-add" onclick="openModal()">
                    <i class='bx bx-plus'></i>
                    <span class="text">Add Rental</span>
                </a>
            </div>

            <div class="table-data">
                <div class="Table">
                    <div class="head">
                        <h3>Rental List</h3>
                        <form method="post" action="">
                            <div class="form-input">
                                <input type="search" name="search" placeholder="Search by vehicle, customer, or status..." value="<?php echo isset($_POST['search']) ? htmlspecialchars($_POST['search']) : ''; ?>">
                                <button type="submit" class="search-btn"><i class='bx bx-search'></i></button>
                            </div>
                        </form>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Vehicle</th>
                                <th>Customer</th>
                                <th>Driver</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Status</th>
                                <th>Total Price (DZD)</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['rental_id']); ?></td>
                                        <td><?php echo htmlspecialchars($row['vehicle_name'] ?? 'N/A'); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($row['customer_name'] ?? 'N/A'); ?>
                                            <?php if ($row['status'] === 'Completed'): ?>
                                                <button class="block-btn" onclick="confirmDelete(<?php echo htmlspecialchars($row['customer_id']); ?>, 'block')" title="Block Customer">
                                                    <i class='bx bx-block'></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['driver_name'] ?? 'No Driver'); ?></td>
                                        <td><?php echo htmlspecialchars($row['start_date']); ?></td>
                                        <td><?php echo htmlspecialchars($row['end_date']); ?></td>
                                        <td><?php echo htmlspecialchars($row['status']); ?></td>
                                        <td><?php echo htmlspecialchars($row['total_price']); ?></td>
                                        <td class="action-buttons">
                                            <button class="edit-btn" onclick="openEditModal(
                                                '<?php echo htmlspecialchars($row['rental_id'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['vehicle_id'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['customer_id'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['driver_id'] ?? '', ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['start_date'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['end_date'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['status'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['total_price'], ENT_QUOTES); ?>'
                                            )" title="Edit Rental">
                                                <i class='bx bx-edit'></i>
                                            </button>
                                            <button class="delete-btn" onclick="confirmDelete(<?php echo htmlspecialchars($row['rental_id']); ?>, 'rental')" title="Delete Rental">
                                                <i class='bx bx-trash'></i>
                                            </button>
                                            <?php if ($row['status'] === 'Completed'): ?>
                                                <button class="invoice-btn" onclick="openInvoiceModal(
                                                    '<?php echo htmlspecialchars($row['rental_id'], ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($row['vehicle_name'] ?? 'N/A', ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($row['customer_name'] ?? 'N/A', ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($row['customer_email'] ?? 'N/A', ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($row['customer_phone'] ?? 'N/A', ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($row['driver_name'] ?? 'No Driver', ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($row['start_date'], ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($row['end_date'], ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($row['status'], ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($row['total_price'], ENT_QUOTES); ?>'
                                                )" title="View Invoice">
                                                    <i class='bx bx-receipt'></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9">No rentals found.</td>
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
                    <button class="close-btn" onclick="closeModal()">×</button>
                    <h2>Add Rental</h2>
                    <form method="post" action="process_locations.php" onsubmit="return validateAddForm()">
                        <input type="hidden" name="action" value="add">
                        <div class="user-details">
                            <div class="input-box">
                                <span class="details">Vehicle</span>
                                <select name="vehicle_id" required>
                                    <option value="">Select Vehicle</option>
                                    <?php foreach ($vehicles as $vehicle): ?>
                                        <option value="<?php echo htmlspecialchars($vehicle['vehicle_id']); ?>">
                                            <?php echo htmlspecialchars($vehicle['vehicle_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Customer</span>
                                <select name="customer_id" required>
                                    <option value="">Select Customer</option>
                                    <?php foreach ($customers as $customer): ?>
                                        <option value="<?php echo htmlspecialchars($customer['customer_id']); ?>">
                                            <?php echo htmlspecialchars($customer['customer_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Driver (Optional)</span>
                                <select name="driver_id">
                                    <option value="">No Driver</option>
                                    <?php foreach ($drivers as $driver): ?>
                                        <option value="<?php echo htmlspecialchars($driver['driver_id']); ?>">
                                            <?php echo htmlspecialchars($driver['driver_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Start Date</span>
                                <input type="date" name="start_date" required>
                            </div>
                            <div class="input-box">
                                <span class="details">End Date</span>
                                <input type="date" name="end_date" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Status</span>
                                <select name="status" required>
                                    <option value="Pending">Pending</option>
                                    <option value="Confirmed">Confirmed</option>
                                    <option value="Active">Active</option>
                                    <option value="Completed">Completed</option>
                                    <option value="Cancelled">Cancelled</option>
                                    <option value="Declined">Declined</option>
                                    <option value="On Hold">On Hold</option>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Total Price (DZD)</span>
                                <input type="number" name="total_price" step="0.01" min="0" required>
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
                    <h2>Edit Rental</h2>
                    <form method="post" action="process_locations.php" onsubmit="return validateEditForm()">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="rental_id" id="edit_rental_id">
                        <div class="user-details">
                            <div class="input-box">
                                <span class="details">Vehicle</span>
                                <select name="vehicle_id" id="edit_vehicle_id" required>
                                    <option value="">Select Vehicle</option>
                                    <?php foreach ($vehicles as $vehicle): ?>
                                        <option value="<?php echo htmlspecialchars($vehicle['vehicle_id']); ?>">
                                            <?php echo htmlspecialchars($vehicle['vehicle_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Customer</span>
                                <select name="customer_id" id="edit_customer_id" required>
                                    <option value="">Select Customer</option>
                                    <?php foreach ($customers as $customer): ?>
                                        <option value="<?php echo htmlspecialchars($customer['customer_id']); ?>">
                                            <?php echo htmlspecialchars($customer['customer_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Driver (Optional)</span>
                                <select name="driver_id" id="edit_driver_id">
                                    <option value="">No Driver</option>
                                    <?php foreach ($drivers as $driver): ?>
                                        <option value="<?php echo htmlspecialchars($driver['driver_id']); ?>">
                                            <?php echo htmlspecialchars($driver['driver_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Start Date</span>
                                <input type="date" name="start_date" id="edit_start_date" required>
                            </div>
                            <div class="input-box">
                                <span class="details">End Date</span>
                                <input type="date" name="end_date" id="edit_end_date" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Status</span>
                                <select name="status" id="edit_status" required>
                                    <option value="Pending">Pending</option>
                                    <option value="Confirmed">Confirmed</option>
                                    <option value="Active">Active</option>
                                    <option value="Completed">Completed</option>
                                    <option value="Cancelled">Cancelled</option>
                                    <option value="Declined">Declined</option>
                                    <option value="On Hold">On Hold</option>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Total Price (DZD)</span>
                                <input type="number" name="total_price" id="edit_total_price" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="button">
                            <input type="submit" value="Save">
                        </div>
                    </form>
                </div>
            </div>

            <div class="overlay" id="invoiceModal">
                <div class="modal invoice-modal">
                    <button class="close-btn" onclick="closeInvoiceModal()">×</button>
                    <div class="invoice-container">
                        <div class="invoice-header">
                            <h1>Invoice</h1>
                            <div>
                                <p><strong>Memoire Rentals</strong></p>
                                <p>123 Business Street, Algiers, Algeria</p>
                                <p>Email: contact@memoire-rentals.com</p>
                                <p>Phone: +213 123 456 789</p>
                            </div>
                        </div>
                        <div class="invoice-details">
                            <div>
                                <h3>Billed To</h3>
                                <p id="invoice_customer_name"></p>
                                <p id="invoice_customer_email"></p>
                                <p id="invoice_customer_phone"></p>
                            </div>
                            <div>
                                <h3>Invoice Details</h3>
                                <p>Invoice #: <span id="invoice_id"></span></p>
                                <p>Date: <?php echo date('Y-m-d'); ?></p>
                                <p>Status: <span id="invoice_status"></span></p>
                            </div>
                        </div>
                        <table class="invoice-table">
                            <thead>
                                <tr>
                                    <th>Description</th>
                                    <th>Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Vehicle</td>
                                    <td id="invoice_vehicle"></td>
                                </tr>
                                <tr>
                                    <td>Driver</td>
                                    <td id="invoice_driver"></td>
                                </tr>
                                <tr>
                                    <td>Rental Period</td>
                                    <td><span id="invoice_start_date"></span> to <span id="invoice_end_date"></span></td>
                                </tr>
                                <tr>
                                    <td>Base Price (DZD)</td>
                                    <td id="invoice_base_price"></td>
                                </tr>
                                <tr>
                                    <td>Tax (0%)</td>
                                    <td>0.00 DZD</td>
                                </tr>
                            </tbody>
                        </table>
                        <div class="invoice-total">
                            <p>Subtotal: <span id="invoice_subtotal"></span> DZD</p>
                            <p>Tax: 0.00 DZD</p>
                            <p class="total">Total: <span id="invoice_total"></span> DZD</p>
                        </div>
                        <div class="invoice-signature">
                            <p>Authorized Signature:</p>
                            <img src="assets/signature.png" alt="Company Signature" onerror="this.src='https://via.placeholder.com/150x50?text=Signature'">
                        </div>
                    </div>
                    <button class="print-btn" onclick="(Number.prototype.toLocaleString) ? printInvoice() : console.error('toLocaleString not supported')">Print Invoice</button>
                </div>
            </div>

            <div class="overlay" id="confirmModal">
                <div class="modal">
                    <button class="close-btn" onclick="closeConfirmModal()">×</button>
                    <h2>Confirm Action</h2>
                    <p id="confirmMessage"></p>
                    <div class="button" style="display: flex; gap: 10px;">
                        <input type="button" value="Cancel" onclick="closeConfirmModal()" style="background: var(--red);">
                        <input type="button" value="Confirm" id="confirmDeleteBtn" style="background: var(--blue);">
                    </div>
                </div>
            </div>
        </main>
    </section>

    <script>
        let deleteActionUrl = '';
        let deleteFormData = '';

        function openConfirmModal(message, actionUrl, formData) {
            document.getElementById('confirmMessage').textContent = message;
            deleteActionUrl = actionUrl;
            deleteFormData = formData;
            document.getElementById('confirmModal').style.display = 'flex';
        }

        function closeConfirmModal() {
            document.getElementById('confirmModal').style.display = 'none';
            document.getElementById('confirmMessage').textContent = '';
            deleteActionUrl = '';
            deleteFormData = '';
        }

        function confirmDelete(id, type) {
            let message = '';
            let actionUrl = 'process_locations.php';
            let formData = '';

            if (type === 'rental') {
                message = 'Are you sure you want to delete this rental? This will also delete associated payments.';
                formData = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="rental_id" value="${id}">
                `;
            } else if (type === 'block') {
                message = 'Are you sure you want to block this customer?';
                formData = `
                    <input type="hidden" name="action" value="block">
                    <input type="hidden" name="customer_id" value="${id}">
                `;
            }

            openConfirmModal(message, actionUrl, formData);
        }

        document.getElementById('confirmDeleteBtn').addEventListener('click', () => {
            const form = document.createElement('form');
            form.method = 'post';
            form.action = deleteActionUrl;
            form.innerHTML = deleteFormData;
            document.body.appendChild(form);
            form.submit();
        });

        function openModal() {
            document.getElementById('addModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('addModal').style.display = 'none';
            document.querySelector('#addModal form').reset();
        }

        function openEditModal(id, vehicle_id, customer_id, driver_id, start_date, end_date, status, total_price) {
            document.getElementById('edit_rental_id').value = id;
            document.getElementById('edit_vehicle_id').value = vehicle_id;
            document.getElementById('edit_customer_id').value = customer_id;
            document.getElementById('edit_driver_id').value = driver_id || '';
            document.getElementById('edit_start_date').value = start_date;
            document.getElementById('edit_end_date').value = end_date;
            document.getElementById('edit_status').value = status;
            document.getElementById('edit_total_price').value = total_price;
            document.getElementById('editModal').style.display = 'flex';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
            document.querySelector('#editModal form').reset();
        }

        function openInvoiceModal(id, vehicle, customer_name, customer_email, customer_phone, driver, start_date, end_date, status, total_price) {
            document.getElementById('invoice_id').textContent = id;
            document.getElementById('invoice_vehicle').textContent = vehicle;
            document.getElementById('invoice_customer_name').textContent = customer_name;
            document.getElementById('invoice_customer_email').textContent = customer_email;
            document.getElementById('invoice_customer_phone').textContent = customer_phone;
            document.getElementById('invoice_driver').textContent = driver;
            document.getElementById('invoice_start_date').textContent = start_date;
            document.getElementById('invoice_end_date').textContent = end_date;
            document.getElementById('invoice_status').textContent = status;
            document.getElementById('invoice_base_price').textContent = parseFloat(total_price).toFixed(2);
            document.getElementById('invoice_subtotal').textContent = parseFloat(total_price).toFixed(2);
            document.getElementById('invoice_total').textContent = parseFloat(total_price).toFixed(2);
            document.getElementById('invoiceModal').style.display = 'flex';
            console.log('Invoice modal opened with ID:', id);
        }

        function closeInvoiceModal() {
            document.getElementById('invoiceModal').style.display = 'none';
        }

        function printInvoice() {
            console.log('Printing invoice...');
            window.print();
        }

        function validateAddForm() {
            const start_date = new Date(document.querySelector('#addModal input[name="start_date"]').value);
            const end_date = new Date(document.querySelector('#addModal input[name="end_date"]').value);
            const total_price = document.querySelector('#addModal input[name="total_price"]').value;

            if (start_date >= end_date) {
                alert('End date must be after the start date.');
                return false;
            }
            if (total_price < 0) {
                alert('Total price must be a positive number.');
                return false;
            }
            return true;
        }

        function validateEditForm() {
            const start_date = new Date(document.querySelector('#editModal input[name="start_date"]').value);
            const end_date = new Date(document.querySelector('#editModal input[name="end_date"]').value);
            const total_price = document.querySelector('#editModal input[name="total_price"]').value;

            if (start_date >= end_date) {
                alert('End date must be after the start date.');
                return false;
            }
            if (total_price < 0) {
                alert('Total price must be a positive number.');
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
                    closeInvoiceModal();
                    closeConfirmModal();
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
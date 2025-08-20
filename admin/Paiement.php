<?php
// Database connection
$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    die("Connection error: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// Fetch rentals for dropdown (to link payments to rentals)
$rentals_sql = "SELECT r.rental_id, CONCAT(v.brand, ' ', v.model, ' - ', c.first_name, ' ', c.last_name) AS rental_info 
                FROM rentals r
                LEFT JOIN vehicles v ON r.vehicle_id = v.vehicle_id
                LEFT JOIN customers c ON r.customer_id = c.customer_id
                ORDER BY r.rental_id";
$rentals_result = $conn->query($rentals_sql);
$rentals = [];
if ($rentals_result->num_rows > 0) {
    while ($row = $rentals_result->fetch_assoc()) {
        $rentals[] = $row;
    }
}

// Handle search
$search_query = "";
$search_param = "";
if (isset($_POST['search']) && !empty(trim($_POST['search']))) {
    $search_param = "%" . trim($_POST['search']) . "%";
    $search_query = "WHERE LOWER(v.brand) LIKE LOWER(?) OR LOWER(v.model) LIKE LOWER(?) OR LOWER(CONCAT(c.first_name, ' ', c.last_name)) LIKE LOWER(?) OR LOWER(p.status) LIKE LOWER(?) OR LOWER(p.method) LIKE LOWER(?)";
}

// Pagination
$per_page = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $per_page;

// Count total records
$count_sql = "SELECT COUNT(*) as total 
              FROM payments p
              LEFT JOIN rentals r ON p.rental_id = r.rental_id
              LEFT JOIN vehicles v ON r.vehicle_id = v.vehicle_id
              LEFT JOIN customers c ON r.customer_id = c.customer_id
              $search_query";
$count_stmt = $conn->prepare($count_sql);
if ($search_query) {
    $count_stmt->bind_param("sssss", $search_param, $search_param, $search_param, $search_param, $search_param);
}
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();
$total_pages = ceil($total_records / $per_page);

// Fetch payments
$sql = "SELECT p.*, 
               r.vehicle_id, r.customer_id, r.driver_id, r.start_date, r.end_date,
               CONCAT(v.brand, ' ', v.model) AS vehicle_name,
               CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
               c.email AS customer_email,
               c.phone AS customer_phone,
               CONCAT(d.first_name, ' ', d.last_name) AS driver_name
        FROM payments p
        LEFT JOIN rentals r ON p.rental_id = r.rental_id
        LEFT JOIN vehicles v ON r.vehicle_id = v.vehicle_id
        LEFT JOIN customers c ON r.customer_id = c.customer_id
        LEFT JOIN drivers d ON r.driver_id = d.driver_id
        $search_query
        ORDER BY p.payment_date DESC
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
if ($search_query) {
    $stmt->bind_param("sssssii", $search_param, $search_param, $search_param, $search_param, $search_param, $per_page, $offset);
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
    <title>Manage Payments</title>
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
    <div class="sidebar">
        <h2>Admin Dashboard</h2>
        <a href="Dashboard.php"><i class='bx bxs-dashboard'></i>Dashboard</a>
        <a href="users.php"><i class='bx bxs-group'></i>Customers</a>
        <a href="Proprietaires.php"><i class='bx bxs-group'></i>Owners</a>
        <a href="Chauffeur.php"><i class='bx bxs-user'></i>Drivers</a>
        <a href="Vehicles.php"><i class='bx bxs-car'></i>Vehicles</a>
        <a href="reservations.php"><i class='bx bxs-calendar-check'></i>Reservations</a>
        <a href="payment.php" class="active"><i class='bx bxs-wallet'></i>Payments</a>
        <a href="notifications.php"><i class='bx bxs-bell'></i>Notifications</a>
       
    </div>

    <section id="content">
        <main>
            <div class="head-title">
                <div class="left">
                    <h1>Payments</h1>
                </div>
                <a href="#" class="btn-add" onclick="openModal()">
                    <i class='bx bx-plus'></i>
                    <span class="text">Add Payment</span>
                </a>
            </div>

            <div class="table-data">
                <div class="Table">
                    <div class="head">
                        <h3>Payment List</h3>
                        <form method="post" action="">
                            <div class="form-input">
                                <input type="search" name="search" placeholder="Search by vehicle, customer, status, or method..." value="<?php echo isset($_POST['search']) ? htmlspecialchars($_POST['search']) : ''; ?>">
                                <button type="submit" class="search-btn"><i class='bx bx-search'></i></button>
                            </div>
                        </form>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Rental ID</th>
                                <th>Vehicle</th>
                                <th>Customer</th>
                                <th>Driver</th>
                                <th>Payment Date</th>
                                <th>Method</th>
                                <th>Amount (DZD)</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['payment_id']); ?></td>
                                        <td><?php echo htmlspecialchars($row['rental_id']); ?></td>
                                        <td><?php echo htmlspecialchars($row['vehicle_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['customer_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['driver_name'] ?? 'No Driver'); ?></td>
                                        <td><?php echo htmlspecialchars($row['payment_date']); ?></td>
                                        <td><?php echo htmlspecialchars($row['method']); ?></td>
                                        <td><?php echo htmlspecialchars(number_format($row['amount'], 2)); ?></td>
                                        <td><?php echo htmlspecialchars($row['status']); ?></td>
                                        <td class="action-buttons">
                                            <button class="edit-btn" onclick="openEditModal(
                                                '<?php echo htmlspecialchars($row['payment_id'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['rental_id'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['amount'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['method'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['payment_date'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['status'], ENT_QUOTES); ?>'
                                            )" title="Edit Payment">
                                                <i class='bx bx-edit'></i>
                                            </button>
                                            <button class="delete-btn" onclick="confirmDelete(<?php echo htmlspecialchars($row['payment_id']); ?>)" title="Delete Payment">
                                                <i class='bx bx-trash'></i>
                                            </button>
                                            <?php if ($row['status'] === 'Completed'): ?>
                                                <button class="invoice-btn" onclick="openInvoiceModal(
                                                    '<?php echo htmlspecialchars($row['payment_id'], ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($row['rental_id'], ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($row['vehicle_name'] ?? 'N/A', ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($row['customer_name'] ?? 'N/A', ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($row['customer_email'] ?? 'N/A', ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($row['customer_phone'] ?? 'N/A', ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($row['driver_name'] ?? 'No Driver', ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($row['payment_date'], ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($row['method'], ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($row['amount'], ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($row['status'], ENT_QUOTES); ?>'
                                                )" title="View Invoice">
                                                    <i class='bx bx-receipt'></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10">No payments found.</td>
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
                    <h2>Add Payment</h2>
                    <form method="post" action="process_payments.php" onsubmit="return validateAddForm()">
                        <input type="hidden" name="action" value="add">
                        <div class="user-details">
                            <div class="input-box">
                                <span class="details">Rental</span>
                                <select name="rental_id" required>
                                    <option value="">Select Rental</option>
                                    <?php foreach ($rentals as $rental): ?>
                                        <option value="<?php echo htmlspecialchars($rental['rental_id']); ?>">
                                            <?php echo htmlspecialchars($rental['rental_info']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Amount (DZD)</span>
                                <input type="number" name="amount" step="0.01" min="0" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Method</span>
                                <select name="method" required>
                                    <option value="Credit Card">Credit Card</option>
                                    <option value="Cash">Cash</option>
                                    <option value="Bank Transfer">Bank Transfer</option>
                                    <option value="Mobile Payment">Mobile Payment</option>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Payment Date</span>
                                <input type="datetime-local" name="payment_date" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Status</span>
                                <select name="status" required>
                                    <option value="Pending">Pending</option>
                                    <option value="Completed">Completed</option>
                                    <option value="Failed">Failed</option>
                                </select>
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
                    <h2>Edit Payment</h2>
                    <form method="post" action="process_payments.php" onsubmit="return validateEditForm()">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="payment_id" id="edit_payment_id">
                        <div class="user-details">
                            <div class="input-box">
                                <span class="details">Rental</span>
                                <select name="rental_id" id="edit_rental_id" required>
                                    <option value="">Select Rental</option>
                                    <?php foreach ($rentals as $rental): ?>
                                        <option value="<?php echo htmlspecialchars($rental['rental_id']); ?>">
                                            <?php echo htmlspecialchars($rental['rental_info']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Amount (DZD)</span>
                                <input type="number" name="amount" id="edit_amount" step="0.01" min="0" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Method</span>
                                <select name="method" id="edit_method" required>
                                    <option value="Credit Card">Credit Card</option>
                                    <option value="Cash">Cash</option>
                                    <option value="Bank Transfer">Bank Transfer</option>
                                    <option value="Mobile Payment">Mobile Payment</option>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Payment Date</span>
                                <input type="datetime-local" name="payment_date" id="edit_payment_date" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Status</span>
                                <select name="status" id="edit_status" required>
                                    <option value="Pending">Pending</option>
                                    <option value="Completed">Completed</option>
                                    <option value="Failed">Failed</option>
                                </select>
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
                                <p>Rental ID: <span id="invoice_rental_id"></span></p>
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
                                    <td>Payment Date</td>
                                    <td id="invoice_payment_date"></td>
                                </tr>
                                <tr>
                                    <td>Payment Method</td>
                                    <td id="invoice_method"></td>
                                </tr>
                                <tr>
                                    <td>Amount (DZD)</td>
                                    <td id="invoice_amount"></td>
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
                    <button class="print-btn" onclick="printInvoice()">Print Invoice</button>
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

        function openEditModal(id, rental_id, amount, method, payment_date, status) {
            document.getElementById('edit_payment_id').value = id;
            document.getElementById('edit_rental_id').value = rental_id;
            document.getElementById('edit_amount').value = amount;
            document.getElementById('edit_method').value = method;
            document.getElementById('edit_payment_date').value = payment_date.replace(' ', 'T');
            document.getElementById('edit_status').value = status;
            document.getElementById('editModal').style.display = 'flex';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
            document.querySelector('#editModal form').reset();
        }

        function openInvoiceModal(id, rental_id, vehicle, customer_name, customer_email, customer_phone, driver, payment_date, method, amount, status) {
            document.getElementById('invoice_id').textContent = id;
            document.getElementById('invoice_rental_id').textContent = rental_id;
            document.getElementById('invoice_vehicle').textContent = vehicle;
            document.getElementById('invoice_customer_name').textContent = customer_name;
            document.getElementById('invoice_customer_email').textContent = customer_email;
            document.getElementById('invoice_customer_phone').textContent = customer_phone;
            document.getElementById('invoice_driver').textContent = driver;
            document.getElementById('invoice_payment_date').textContent = payment_date;
            document.getElementById('invoice_method').textContent = method;
            document.getElementById('invoice_amount').textContent = parseFloat(amount).toFixed(2);
            document.getElementById('invoice_status').textContent = status;
            document.getElementById('invoice_subtotal').textContent = parseFloat(amount).toFixed(2);
            document.getElementById('invoice_total').textContent = parseFloat(amount).toFixed(2);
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

        function confirmDelete(id) {
            if (confirm('Are you sure you want to delete this payment?')) {
                const form = document.createElement('form');
                form.method = 'post';
                form.action = 'process_payments.php';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="payment_id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function validateAddForm() {
            const amount = document.querySelector('#addModal input[name="amount"]').value;
            const payment_date = document.querySelector('#addModal input[name="payment_date"]').value;

            if (amount < 0) {
                alert('Amount must be a positive number.');
                return false;
            }
            if (!payment_date) {
                alert('Payment date is required.');
                return false;
            }
            return true;
        }

        function validateEditForm() {
            const amount = document.querySelector('#editModal input[name="amount"]').value;
            const payment_date = document.querySelector('#editModal input[name="payment_date"]').value;

            if (amount < 0) {
                alert('Amount must be a positive number.');
                return false;
            }
            if (!payment_date) {
                alert('Payment date is required.');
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
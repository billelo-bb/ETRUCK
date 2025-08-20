<?php
session_start();
if (!isset($_SESSION['owner_id'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    error_log("Rentals DB Connection Error: " . $conn->connect_error);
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
    $search_query = "AND (LOWER(v.brand) LIKE LOWER(?) OR LOWER(v.model) LIKE LOWER(?) OR LOWER(CONCAT(c.first_name, ' ', c.last_name)) LIKE LOWER(?) OR LOWER(r.status) LIKE LOWER(?))";
}

// Pagination
$per_page = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $per_page;

// Count total records (excluding pending rentals)
$count_sql = "SELECT COUNT(*) as total 
              FROM rentals r
              JOIN vehicles v ON r.vehicle_id = v.vehicle_id
              LEFT JOIN customers c ON r.customer_id = c.customer_id
              WHERE v.owner_id = ? AND r.status != 'Pending' $search_query";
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

// Fetch pending rentals
$pending_sql = "SELECT r.rental_id, CONCAT(v.brand, ' ', v.model) AS vehicle_name, 
                       CONCAT(c.first_name, ' ', c.last_name) AS customer_name, 
                       c.email AS customer_email, c.phone AS customer_phone,
                       CONCAT(d.first_name, ' ', d.last_name) AS driver_name,
                       r.start_date, r.end_date, r.status, r.total_price
                FROM rentals r
                JOIN vehicles v ON r.vehicle_id = v.vehicle_id
                LEFT JOIN customers c ON r.customer_id = c.customer_id
                LEFT JOIN drivers d ON r.driver_id = d.driver_id
                WHERE v.owner_id = ? AND r.status = 'Pending' $search_query
                ORDER BY r.start_date DESC";
$pending_stmt = $conn->prepare($pending_sql);
if ($search_query) {
    $pending_stmt->bind_param("issss", $owner_id, $search_param, $search_param, $search_param, $search_param);
} else {
    $pending_stmt->bind_param("i", $owner_id);
}
$pending_stmt->execute();
$pending_result = $pending_stmt->get_result();
$pending_count = $pending_result->num_rows;
$pending_stmt->close();

// Fetch general rentals (excluding pending)
$sql = "SELECT r.rental_id, CONCAT(v.brand, ' ', v.model) AS vehicle_name, 
               CONCAT(c.first_name, ' ', c.last_name) AS customer_name, 
               c.email AS customer_email, c.phone AS customer_phone,
               CONCAT(d.first_name, ' ', d.last_name) AS driver_name,
               r.start_date, r.end_date, r.status, r.total_price
        FROM rentals r
        JOIN vehicles v ON r.vehicle_id = v.vehicle_id
        LEFT JOIN customers c ON r.customer_id = c.customer_id
        LEFT JOIN drivers d ON r.driver_id = d.driver_id
        WHERE v.owner_id = ? AND r.status != 'Pending' $search_query
        ORDER BY r.start_date DESC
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
    <title>Rentals</title>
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
            position: fixed;
            height: 100%;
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
            position: relative;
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
            margin-left: 250px;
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
        .pagination a.active, .pagination a:hover {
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
        .custom-alert.success { background: #28a745; }
        .custom-alert.error { background: var(--red); }
        @keyframes fadeIn { from { opacity: 0; top: 10px; } to { opacity: 1; top: 20px; } }
        .action-buttons button {
            background: none;
            border: none;
            cursor: pointer;
            margin-right: 10px;
        }
        .action-buttons .accept-btn i { color: #28a745; font-size: 18px; }
        .action-buttons .decline-btn i { color: var(--red); font-size: 18px; }
        .action-buttons .invoice-btn i { color: var(--blue); font-size: 18px; }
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
            color: var(--dark);
        }
        .modal p {
            margin: 20px 0;
            font-size: 16px;
            color: var(--dark);
        }
        .modal .button {
            display: flex;
            gap: 10px;
        }
        .modal .button input {
            height: 45px;
            width: 100%;
            border-radius: 5px;
            border: none;
            color: var(--light);
            font-size: 18px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .modal .button input.cancel { background: var(--red); }
        .modal .button input.confirm { background: var(--blue); }
        .invoice-modal {
            max-width: 800px;
            padding: 40px;
        }
        .invoice-modal .invoice-content {
            background: #fff;
            padding: 20px;
            border: 1px solid var(--dark-grey);
            border-radius: 10px;
        }
        .invoice-modal .invoice-content h3 {
            font-size: 24px;
            margin-bottom: 20px;
            text-align: center;
        }
        .invoice-modal .invoice-content table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .invoice-modal .invoice-content table th,
        .invoice-modal .invoice-content table td {
            padding: 10px;
            border: 1px solid var(--dark-grey);
            text-align: left;
        }
        .invoice-modal .invoice-content .signature {
            text-align: right;
            margin-top: 20px;
        }
        .invoice-modal .invoice-content .signature img {
            max-width: 150px;
        }
        .Table.pending {
            border: 2px solid var(--blue);
            margin-bottom: 24px;
        }
        @media (max-width: 584px) {
            .sidebar { width: 200px; }
            #content { padding: 20px; margin-left: 200px; }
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
                    <h1>Rentals</h1>
                </div>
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
                <?php if ($pending_count > 0): ?>
                    <div class="Table pending">
                        <div class="head">
                            <h3>Pending Rentals</h3>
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
                                    <th>Total Price</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($pending_row = $pending_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($pending_row['rental_id']); ?></td>
                                        <td><?php echo htmlspecialchars($pending_row['vehicle_name']); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($pending_row['customer_name']); ?><br>
                                            <small><?php echo htmlspecialchars($pending_row['customer_email']); ?></small><br>
                                            <small><?php echo htmlspecialchars($pending_row['customer_phone']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($pending_row['driver_name'] ?: 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($pending_row['start_date']); ?></td>
                                        <td><?php echo htmlspecialchars($pending_row['end_date']); ?></td>
                                        <td><?php echo number_format($pending_row['total_price'], 2); ?> DZD</td>
                                        <td><?php echo htmlspecialchars($pending_row['status']); ?></td>
                                        <td class="action-buttons">
                                            <button class="accept-btn" onclick="confirmAction(<?php echo htmlspecialchars($pending_row['rental_id']); ?>, 'accept_rental')" title="Accept Rental">
                                                <i class='bx bxs-check-circle'></i>
                                            </button>
                                            <button class="decline-btn" onclick="confirmAction(<?php echo htmlspecialchars($pending_row['rental_id']); ?>, 'decline_rental')" title="Decline Rental">
                                                <i class='bx bxs-x-circle'></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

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
                                <th>Total Price</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['rental_id']); ?></td>
                                        <td><?php echo htmlspecialchars($row['vehicle_name']); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($row['customer_name']); ?><br>
                                            <small><?php echo htmlspecialchars($row['customer_email']); ?></small><br>
                                            <small><?php echo htmlspecialchars($row['customer_phone']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['driver_name'] ?: 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['start_date']); ?></td>
                                        <td><?php echo htmlspecialchars($row['end_date']); ?></td>
                                        <td><?php echo number_format($row['total_price'], 2); ?> DZD</td>
                                        <td><?php echo htmlspecialchars($row['status']); ?></td>
                                        <td class="action-buttons">
                                            <?php if ($row['status'] == 'Completed'): ?>
                                                <button class="invoice-btn" onclick="viewInvoice(<?php echo htmlspecialchars($row['rental_id']); ?>)" title="View Invoice">
                                                    <i class='bx bxs-file'></i>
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

            <div class="overlay" id="confirmModal">
                <div class="modal">
                    <button class="close-btn" onclick="closeConfirmModal()">×</button>
                    <h2>Confirm Action</h2>
                    <p id="confirmMessage"></p>
                    <div class="button">
                        <input type="button" value="Cancel" class="cancel" onclick="closeConfirmModal()">
                        <input type="button" value="Confirm" class="confirm" id="confirmActionBtn">
                    </div>
                </div>
            </div>

            <div class="overlay" id="invoiceModal">
                <div class="modal invoice-modal">
                    <button class="close-btn" onclick="closeInvoiceModal()">×</button>
                    <div class="invoice-content" id="invoiceContent">
                        <!-- Invoice content will be populated dynamically -->
                    </div>
                    <div class="button">
                        <input type="button" value="Print Invoice" class="confirm" onclick="printInvoice()">
                    </div>
                </div>
            </div>
        </main>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        let actionUrl = '';
        let formData = '';

        function openConfirmModal(message, url, data) {
            document.getElementById('confirmMessage').textContent = message;
            actionUrl = url;
            formData = data;
            document.getElementById('confirmModal').style.display = 'flex';
        }

        function closeConfirmModal() {
            document.getElementById('confirmModal').style.display = 'none';
            document.getElementById('confirmMessage').textContent = '';
            actionUrl = '';
            formData = '';
        }

        function confirmAction(id, type) {
            let message = '';
            let action = '';
            if (type === 'accept_rental') {
                message = 'Are you sure you want to accept this rental?';
                action = 'accept_rental';
            } else if (type === 'decline_rental') {
                message = 'Are you sure you want to decline this rental?';
                action = 'decline_rental';
            }
            const formData = `
                <input type="hidden" name="action" value="${action}">
                <input type="hidden" name="rental_id" value="${id}">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            `;
            openConfirmModal(message, 'process.php', formData);
        }

        document.getElementById('confirmActionBtn').addEventListener('click', () => {
            const form = document.createElement('form');
            form.method = 'post';
            form.action = actionUrl;
            form.innerHTML = formData;
            document.body.appendChild(form);
            form.submit();
        });

        function viewInvoice(rentalId) {
            fetch('process.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=get_invoice&rental_id=${rentalId}&csrf_token=<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>`
            })
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    Swal.fire('Error', data.error, 'error');
                    return;
                }
                const invoiceContent = `
                    <h3>Invoice #${data.invoice_id}</h3>
                    <table>
                        <tr><th>Rental ID</th><td>${data.rental_id}</td></tr>
                        <tr><th>Vehicle</th><td>${data.vehicle_name}</td></tr>
                        <tr><th>Customer</th><td>${data.customer_name}</td></tr>
                        <tr><th>Start Date</th><td>${data.start_date}</td></tr>
                        <tr><th>End Date</th><td>${data.end_date}</td></tr>
                        <tr><th>Total Amount</th><td>${data.total_amount} DZD</td></tr>
                        <tr><th>Taxes</th><td>${data.taxes} DZD</td></tr>
                        <tr><th>Due Date</th><td>${data.due_date}</td></tr>
                    </table>
                    <div class="signature">
                        <img src="assets/signature.png" alt="Signature" onerror="this.src='https://via.placeholder.com/150x50?text=Signature';">
                    </div>
                `;
                document.getElementById('invoiceContent').innerHTML = invoiceContent;
                document.getElementById('invoiceModal').style.display = 'flex';
            })
            .catch(error => {
                Swal.fire('Error', 'Failed to load invoice.', 'error');
                console.error('Error:', error);
            });
        }

        function closeInvoiceModal() {
            document.getElementById('invoiceModal').style.display = 'none';
            document.getElementById('invoiceContent').innerHTML = '';
        }

        function printInvoice() {
            const invoiceContent = document.getElementById('invoiceContent').innerHTML;
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                    <head>
                        <title>Invoice</title>
                        <style>
                            body { font-family: 'Poppins', sans-serif; padding: 20px; }
                            table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                            th, td { border: 1px solid #aaa; padding: 10px; text-align: left; }
                            h3 { text-align: center; }
                            .signature { text-align: right; }
                            .signature img { max-width: 150px; }
                        </style>
                    </head>
                    <body>
                        ${invoiceContent}
                    </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.print();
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
                    closeConfirmModal();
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
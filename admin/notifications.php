<?php

session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['user_type'] !== 'admin') {
    header('Location: admin_login.php');
    exit;
}
// Database connection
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
    $search_query = "WHERE LOWER(title) LIKE LOWER(?) OR LOWER(content) LIKE LOWER(?) OR LOWER(status) LIKE LOWER(?)";
}

// Pagination
$per_page = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $per_page;

// Count total records
$count_sql = "SELECT COUNT(*) as total FROM notifications $search_query";
$count_stmt = $conn->prepare($count_sql);
if ($count_stmt === false) {
    die("Database error: Unable to prepare statement for counting notifications: " . $conn->error);
}
if ($search_query) {
    $count_stmt->bind_param("sss", $search_param, $search_param, $search_param);
}
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();
$total_pages = ceil($total_records / $per_page);

// Fetch notifications with recipient info
$sql = "SELECT n.*, 
               c.first_name AS customer_first_name, c.last_name AS customer_last_name, ut.customer_id,
               o.first_name AS owner_first_name, o.last_name AS owner_last_name, ut.owner_id,
               d.first_name AS driver_first_name, d.last_name AS driver_last_name, ut.driver_id
        FROM notifications n
        LEFT JOIN user_types ut ON n.notification_id = ut.notification_id
        LEFT JOIN customers c ON ut.customer_id = c.customer_id
        LEFT JOIN owners o ON ut.owner_id = o.owner_id
        LEFT JOIN drivers d ON ut.driver_id = d.driver_id
        $search_query
        ORDER BY n.sent_date DESC
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("Database error: Unable to prepare statement for fetching notifications: " . $conn->error);
}
if ($search_query) {
    $stmt->bind_param("sssii", $search_param, $search_param, $search_param, $per_page, $offset);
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
    <title>Manage Notifications</title>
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
        #content main form {
            max-width: 400px;
            width: 100%;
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
        .modal p.warning {
            color: var(--red);
            font-size: 14px;
            margin: 10px 0;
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
        .user-details .input-box select,
        .user-details .input-box textarea,
        .user-details .input-box p {
            height: 45px;
            width: 100%;
            outline: none;
            font-size: 16px;
            border-radius: 5px;
            padding: 0 15px;
            border: 1px solid var(--dark-grey);
            border-bottom-width: 2px;
            transition: all 0.3s ease;
            line-height: 45px;
        }
        .user-details .input-box textarea,
        .user-details .input-box p.content {
            height: 100px;
            padding: 10px 15px;
            resize: none;
        }
        .user-details .input-box input:focus,
        .user-details .input-box input:valid,
        .user-details .input-box select:focus,
        .user-details .input-box select:valid,
        .user-details .input-box textarea:focus,
        .user-details .input-box textarea:valid {
            border-color: var(--blue);
        }
        form .button {
            height: 45px;
            margin-top: 20px;
            display: flex;
            gap: 10px;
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
        }
        form .button input[type="submit"] {
            background: var(--blue);
        }
        form .button input[type="button"] {
            background: var(--dark-grey);
        }
        form .button input:hover {
            filter: brightness(85%);
        }
        form .button input:disabled {
            background: var(--dark-grey);
            cursor: not-allowed;
            opacity: 0.6;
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
        .action-buttons button:disabled i {
            color: var(--dark-grey);
            cursor: not-allowed;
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
        <a href="payment.php"><i class='bx bxs-wallet'></i>Payments</a>
        <a href="notifications.php" class="active"><i class='bx bxs-bell'></i>Notifications</a>
    
        <a href="logout.php"><i class='bx bxs-log-out-circle'></i>Logout</a>
    </div>

    <section id="content">
        <main>
            <div class="head-title">
                <div class="left">
                    <h1>Notifications</h1>
                </div>
                <a href="#" class="btn-add" onclick="openModal()">
                    <i class='bx bx-plus'></i>
                    <span class="text">Add Notification</span>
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
                        <h3>Notification List</h3>
                        <form method="post" action="">
                            <div class="form-input">
                                <input type="search" name="search" placeholder="Search by title, content, or status..." value="<?php echo isset($_POST['search']) ? htmlspecialchars($_POST['search']) : ''; ?>">
                                <button type="submit" class="search-btn"><i class='bx bx-search'></i></button>
                            </div>
                        </form>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Date Sent</th>
                                <th>Status</th>
                                <th>Recipient</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <?php
                                    $recipient = 'None';
                                    $recipient_type = 'none';
                                    $recipient_id = '';
                                    if (isset($row['customer_id']) && $row['customer_id'] && !empty($row['customer_first_name'])) {
                                        $recipient = htmlspecialchars($row['customer_first_name'] . ' ' . $row['customer_last_name']);
                                        $recipient_type = 'customer';
                                        $recipient_id = $row['customer_id'];
                                    } elseif (isset($row['owner_id']) && $row['owner_id'] && !empty($row['owner_first_name'])) {
                                        $recipient = htmlspecialchars($row['owner_first_name'] . ' ' . $row['owner_last_name']);
                                        $recipient_type = 'owner';
                                        $recipient_id = $row['owner_id'];
                                    } elseif (isset($row['driver_id']) && $row['driver_id'] && !empty($row['driver_first_name'])) {
                                        $recipient = htmlspecialchars($row['driver_first_name'] . ' ' . $row['driver_last_name']);
                                        $recipient_type = 'driver';
                                        $recipient_id = $row['driver_id'];
                                    }
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['notification_id']); ?></td>
                                        <td><?php echo htmlspecialchars($row['sent_date']); ?></td>
                                        <td><?php echo htmlspecialchars($row['status']); ?></td>
                                        <td><?php echo $recipient; ?></td>
                                        <td class="action-buttons">
                                            <button class="view-btn" onclick="openViewModal(
                                                '<?php echo htmlspecialchars($row['title'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['content'], ENT_QUOTES); ?>'
                                            )" title="View Notification">
                                                <i class='bx bx-show'></i>
                                            </button>
                                            <button class="edit-btn" onclick="openEditModal(
                                                '<?php echo htmlspecialchars($row['notification_id'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['title'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['content'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['sent_date'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['status'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($recipient_type, ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($recipient_id, ENT_QUOTES); ?>'
                                            )" title="Edit Notification">
                                                <i class='bx bx-edit'></i>
                                            </button>
                                            <button class="delete-btn" onclick="openDeleteModal(<?php echo htmlspecialchars($row['notification_id']); ?>)" title="Delete Notification">
                                                <i class='bx bx-trash'></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5">No notifications found.</td>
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
                    <h2>Add Notification</h2>
                    <form method="post" action="process_notifications.php" onsubmit="return validateAddForm()">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="user-details">
                            <div class="input-box">
                                <span class="details">Title</span>
                                <input type="text" name="title" required placeholder="Enter notification title">
                            </div>
                            <div class="input-box">
                                <span class="details">Date Sent</span>
                                <input type="datetime-local" name="sent_date" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Status</span>
                                <select name="status" required>
                                    <option value="pending">Pending</option>
                                    <option value="sent">Sent</option>
                                    <option value="delivered">Delivered</option>
                                    <option value="failed">Failed</option>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Recipient Type</span>
                                <select name="recipient_type" onchange="toggleRecipientSelect(this)">
                                    <option value="none">None</option>
                                    <option value="customer">Customer</option>
                                    <option value="owner">Owner</option>
                                    <option value="driver">Driver</option>
                                </select>
                            </div>
                            <div class="input-box" id="recipient_select" style="display: none;">
                                <span class="details">Select Recipient</span>
                                <select name="recipient_id" id="recipient_id">
                                    <option value="">Select Recipient</option>
                                </select>
                            </div>
                            <div class="input-box full-width">
                                <span class="details">Content</span>
                                <textarea name="content" required placeholder="Enter notification message..."></textarea>
                            </div>
                        </div>
                        <div class="button">
                            <input type="button" value="Cancel" onclick="closeModal()">
                            <input type="submit" value="Add">
                        </div>
                    </form>
                </div>
            </div>

            <div class="overlay" id="editModal">
                <div class="modal">
                    <button class="close-btn" onclick="closeEditModal()">×</button>
                    <h2>Edit Notification</h2>
                    <form method="post" action="process_notifications.php" onsubmit="return validateEditForm()">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="idNotification" id="edit_idNotification">
                        <div class="user-details">
                            <div class="input-box">
                                <span class="details">Title</span>
                                <input type="text" name="title" id="edit_title" required placeholder="Enter notification title">
                            </div>
                            <div class="input-box">
                                <span class="details">Date Sent</span>
                                <input type="datetime-local" name="sent_date" id="edit_sent_date" required>
                            </div>
                            <div class="input-box">
                                <span class="details">Status</span>
                                <select name="status" id="edit_status" required>
                                    <option value="pending">Pending</option>
                                    <option value="sent">Sent</option>
                                    <option value="delivered">Delivered</option>
                                    <option value="failed">Failed</option>
                                </select>
                            </div>
                            <div class="input-box">
                                <span class="details">Recipient Type</span>
                                <select name="recipient_type" id="edit_recipient_type" onchange="toggleRecipientSelect(this, true)">
                                    <option value="none">None</option>
                                    <option value="customer">Customer</option>
                                    <option value="owner">Owner</option>
                                    <option value="driver">Driver</option>
                                </select>
                            </div>
                            <div class="input-box" id="edit_recipient_select" style="display: none;">
                                <span class="details">Select Recipient</span>
                                <select name="recipient_id" id="edit_recipient_id">
                                    <option value="">Select Recipient</option>
                                </select>
                            </div>
                            <div class="input-box full-width">
                                <span class="details">Content</span>
                                <textarea name="content" id="edit_content" required placeholder="Enter notification message..."></textarea>
                            </div>
                        </div>
                        <div class="button">
                            <input type="button" value="Cancel" onclick="closeEditModal()">
                            <input type="submit" value="Save">
                        </div>
                    </form>
                </div>
            </div>

            <div class="overlay" id="viewModal">
                <div class="modal">
                    <button class="close-btn" onclick="closeViewModal()">×</button>
                    <h2>View Notification</h2>
                    <div class="user-details">
                        <div class="input-box">
                            <span class="details">Title</span>
                            <p id="view_title"></p>
                        </div>
                        <div class="input-box full-width">
                            <span class="details">Content</span>
                            <p class="content" id="view_content"></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="overlay" id="deleteModal">
                <div class="modal">
                    <button class="close-btn" onclick="closeDeleteModal()">×</button>
                    <h2>Confirm Deletion</h2>
                    <p>Are you sure you want to delete this notification?</p>
                    <p class="warning">This will also affect associated records due to database constraints.</p>
                    <form id="deleteForm" method="post" action="process_notifications.php">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="idNotification" id="delete_idNotification">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="button">
                            <input type="button" value="Cancel" onclick="closeDeleteModal()">
                            <input type="submit" value="Delete" id="deleteSubmitBtn">
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </section>

    <script>
        let deleteId = null;

        function openModal() {
            document.getElementById('addModal').style.display = 'flex';
            document.getElementById('recipient_select').style.display = 'none';
            document.querySelector('#addModal form').reset();
        }

        function closeModal() {
            document.getElementById('addModal').style.display = 'none';
            document.querySelector('#addModal form').reset();
        }

        function openEditModal(id, title, content, sent_date, status, recipient_type, recipient_id) {
            document.getElementById('edit_idNotification').value = id;
            document.getElementById('edit_title').value = title;
            document.getElementById('edit_content').value = content;
            document.getElementById('edit_sent_date').value = sent_date.replace(' ', 'T');
            document.getElementById('edit_status').value = status;
            document.getElementById('edit_recipient_type').value = recipient_type;
            
            const recipientSelect = document.getElementById('edit_recipient_select');
            const recipientIdSelect = document.getElementById('edit_recipient_id');
            recipientSelect.style.display = recipient_type === 'none' ? 'none' : 'block';
            
            if (recipient_type !== 'none' && recipient_id) {
                fetch(`get_recipients.php?type=${recipient_type}`)
                    .then(response => response.json())
                    .then(data => {
                        recipientIdSelect.innerHTML = '<option value="">Select Recipient</option>';
                        data.forEach(item => {
                            const option = document.createElement('option');
                            option.value = item.id;
                            option.text = item.name;
                            if (item.id == recipient_id) option.selected = true;
                            recipientIdSelect.appendChild(option);
                        });
                    });
            } else {
                recipientIdSelect.innerHTML = '<option value="">Select Recipient</option>';
            }
            
            document.getElementById('editModal').style.display = 'flex';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
            document.querySelector('#editModal form').reset();
        }

        function openViewModal(title, content) {
            document.getElementById('view_title').textContent = title;
            document.getElementById('view_content').textContent = content;
            document.getElementById('viewModal').style.display = 'flex';
        }

        function closeViewModal() {
            document.getElementById('viewModal').style.display = 'none';
        }

        function openDeleteModal(id) {
            deleteId = id;
            document.getElementById('delete_idNotification').value = id;
            document.getElementById('deleteModal').style.display = 'flex';
            document.getElementById('deleteSubmitBtn').disabled = false;
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
            document.getElementById('delete_idNotification').value = '';
            deleteId = null;
            document.getElementById('deleteSubmitBtn').disabled = false;
        }

        function toggleRecipientSelect(select, isEdit = false) {
            const prefix = isEdit ? 'edit_' : '';
            const recipientSelect = document.getElementById(`${prefix}recipient_select`);
            const recipientIdSelect = document.getElementById(`${prefix}recipient_id`);
            recipientSelect.style.display = select.value === 'none' ? 'none' : 'block';

            recipientIdSelect.innerHTML = '<option value="">Select Recipient</option>';
            if (select.value !== 'none') {
                fetch(`get_recipients.php?type=${select.value}`)
                    .then(response => response.json())
                    .then(data => {
                        data.forEach(item => {
                            const option = document.createElement('option');
                            option.value = item.id;
                            option.text = item.name;
                            recipientIdSelect.appendChild(option);
                        });
                    });
            }
        }

        function validateAddForm() {
            const sent_date = new Date(document.querySelector('#addModal input[name="sent_date"]').value);
            const today = new Date();
            const content = document.querySelector('#addModal textarea[name="content"]').value.trim();
            const recipientType = document.querySelector('#addModal select[name="recipient_type"]').value;
            const recipientId = document.querySelector('#addModal select[name="recipient_id"]').value;

            if (sent_date > today) {
                alert('Date sent cannot be in the future.');
                return false;
            }
            if (content.length < 5) {
                alert('Content must be at least 5 characters long.');
                return false;
            }
            if (recipientType !== 'none' && !recipientId) {
                alert('Please select a recipient.');
                return false;
            }
            return true;
        }

        function validateEditForm() {
            const sent_date = new Date(document.querySelector('#editModal input[name="sent_date"]').value);
            const today = new Date();
            const content = document.querySelector('#editModal textarea[name="content"]').value.trim();
            const recipientType = document.querySelector('#editModal select[name="recipient_type"]').value;
            const recipientId = document.querySelector('#editModal select[name="recipient_id"]').value;

            if (sent_date > today) {
                alert('Date sent cannot be in the future.');
                return false;
            }
            if (content.length < 5) {
                alert('Content must be at least 5 characters long.');
                return false;
            }
            if (recipientType !== 'none' && !recipientId) {
                alert('Please select a recipient.');
                return false;
            }
            return true;
        }

        document.getElementById('deleteForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('deleteSubmitBtn');
            submitBtn.disabled = true;
            submitBtn.value = 'Deleting...';
            const deleteBtn = document.querySelector(`button[onclick="openDeleteModal(${deleteId})"]`);
            if (deleteBtn) {
                deleteBtn.disabled = true;
                deleteBtn.innerHTML = '<i class="bx bx-loader bx-spin"></i>';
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
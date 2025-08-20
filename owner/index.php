<?php
session_start();
if (!isset($_SESSION['owner_id'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    error_log("Dashboard DB Connection Error: " . $conn->connect_error);
    die("Connection error. Please try again later.");
}
$conn->set_charset("utf8mb4");

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$owner_id = (int)$_SESSION['owner_id'];

// Fetch statistics with error handling
// Total Vehicles
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM vehicles WHERE owner_id = ?");
if (!$stmt) {
    error_log("Total Vehicles Query Error: " . $conn->error);
    die("Error preparing query for total vehicles.");
}
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$total_vehicles = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Active Rentals
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM rentals r JOIN vehicles v ON r.vehicle_id = v.vehicle_id WHERE v.owner_id = ? AND r.status = 'Confirmed'");
if (!$stmt) {
    error_log("Active Rentals Query Error: " . $conn->error);
    die("Error preparing query for active rentals.");
}
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$active_rentals = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Total Earnings
$stmt = $conn->prepare("SELECT SUM(p.amount) as total FROM payments p JOIN rentals r ON p.rental_id = r.rental_id JOIN vehicles v ON r.vehicle_id = v.vehicle_id WHERE v.owner_id = ? AND p.status = 'Completed'");
if (!$stmt) {
    error_log("Total Earnings Query Error: " . $conn->error);
    die("Error preparing query for total earnings: " . $conn->error);
}
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$total_earnings = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
$stmt->close();

// Pending Issues
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM issues i JOIN rentals r ON i.rental_id = r.rental_id JOIN vehicles v ON r.vehicle_id = v.vehicle_id WHERE v.owner_id = ? AND i.status = 'Pending'");
if (!$stmt) {
    error_log("Pending Issues Query Error: " . $conn->error);
    die("Error preparing query for pending issues.");
}
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$pending_issues = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Fetch unread notifications count
$unread_stmt = $conn->prepare("SELECT COUNT(*) FROM notifications n JOIN user_types ut ON n.notification_id = ut.notification_id WHERE ut.owner_id = ? AND n.status IN ('pending', 'sent')");
if (!$unread_stmt) {
    error_log("Unread Notifications Query Error: " . $conn->error);
    die("Error preparing query for unread notifications.");
}
$unread_stmt->bind_param("i", $owner_id);
$unread_stmt->execute();
$unread_count = $unread_stmt->get_result()->fetch_row()[0];
$unread_stmt->close();

// Handle search for notifications
$search_query = "";
$search_param = "";
if (isset($_POST['search']) && !empty(trim($_POST['search']))) {
    $search_param = "%" . trim($_POST['search']) . "%";
    $search_query = "AND LOWER(n.content) LIKE LOWER(?)";
}

// Pagination for notifications
$per_page = 5;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $per_page;

// Count total notifications
$count_sql = "SELECT COUNT(*) as total FROM notifications n JOIN user_types ut ON n.notification_id = ut.notification_id WHERE ut.owner_id = ? $search_query";
$count_stmt = $conn->prepare($count_sql);
if (!$count_stmt) {
    error_log("Total Notifications Query Error: " . $conn->error);
    die("Error preparing query for total notifications.");
}
if ($search_query) {
    $count_stmt->bind_param("is", $owner_id, $search_param);
} else {
    $count_stmt->bind_param("i", $owner_id);
}
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();
$total_pages = ceil($total_records / $per_page);

// Fetch recent notifications
$sql = "SELECT n.notification_id, n.content, n.status, n.sent_date FROM notifications n JOIN user_types ut ON n.notification_id = ut.notification_id WHERE ut.owner_id = ? $search_query ORDER BY n.sent_date DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    error_log("Recent Notifications Query Error: " . $conn->error);
    die("Error preparing query for recent notifications.");
}
if ($search_query) {
    $stmt->bind_param("isii", $owner_id, $search_param, $per_page, $offset);
} else {
    $stmt->bind_param("iii", $owner_id, $per_page, $offset);
}
$stmt->execute();
$notifications = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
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
        #content main .box-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            grid-gap: 24px;
            margin-top: 36px;
        }
        #content main .box-info li {
            padding: 24px;
            background: var(--light);
            border-radius: 20px;
            display: flex;
            align-items: center;
            grid-gap: 24px;
        }
        #content main .box-info li .bx {
            width: 80px;
            height: 80px;
            border-radius: 10px;
            font-size: 36px;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        #content main .box-info li:nth-child(1) .bx { background: #CFE8FF; color: var(--blue); }
        #content main .box-info li:nth-child(2) .bx { background: #E8FFE8; color: var(--green); }
        #content main .box-info li:nth-child(3) .bx { background: #FFF5D9; color: #FFBB00; }
        #content main .box-info li:nth-child(4) .bx { background: #FFE8E8; color: var(--red); }
        #content main .box-info li .text h3 {
            font-size: 24px;
            font-weight: 600;
            color: var(--dark);
        }
        #content main .box-info li .text p {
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
            border-radius: 0 36px 36px 0;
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
        .custom-alert.success { background: var(--green); }
        .custom-alert.error { background: var(--red); }
        @keyframes fadeIn { from { opacity: 0; top: 10px; } to { opacity: 1; top: 20px; } }
        .status-pending { color: #FFBB00; }
        .status-sent { color: var(--blue); }
        .status-delivered { color: var(--green); }
        .status-failed { color: var(--red); }
        @media (max-width: 584px) {
            .sidebar { width: 200px; }
            #content { padding: 20px; margin-left: 200px; }
            #content main .box-info { grid-template-columns: 1fr; }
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
                    <h1>Dashboard</h1>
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

            <ul class="box-info">
                <li>
                    <i class='bx bxs-car'></i>
                    <span class="text">
                        <h3><?php echo htmlspecialchars($total_vehicles); ?></h3>
                        <p>Total Vehicles</p>
                    </span>
                </li>
                <li>
                    <i class='bx bxs-calendar-check'></i>
                    <span class="text">
                        <h3><?php echo htmlspecialchars($active_rentals); ?></h3>
                        <p>Active Rentals</p>
                    </span>
                </li>
                <li>
                    <i class='bx bxs-wallet'></i>
                    <span class="text">
                        <h3><?php echo number_format($total_earnings, 2); ?> DZD</h3>
                        <p>Total Earnings</p>
                    </span>
                </li>
                <li>
                    <i class='bx bxs-error'></i>
                    <span class="text">
                        <h3><?php echo htmlspecialchars($pending_issues); ?></h3>
                        <p>Pending Issues</p>
                    </span>
                </li>
            </ul>

            <div class="table-data">
                <div class="Table">
                    <div class="head">
                        <h3>Recent Notifications</h3>
                        <form method="post" action="">
                            <div class="form-input">
                                <input type="search" name="search" placeholder="Search notifications..." value="<?php echo isset($_POST['search']) ? htmlspecialchars($_POST['search']) : ''; ?>">
                                <button type="submit" class="search-btn"><i class='bx bx-search'></i></button>
                            </div>
                        </form>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Content</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($notifications->num_rows > 0): ?>
                                <?php while ($row = $notifications->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['notification_id']); ?></td>
                                        <td><?php echo htmlspecialchars($row['content']); ?></td>
                                        <td><span class="status-<?php echo strtolower($row['status']); ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
                                        <td><?php echo date('Y-m-d H:i', strtotime($row['sent_date'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4">No notifications found.</td>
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

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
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
    </script>
</body>
</html>
<?php
$stmt->close();
$conn->close();
?>
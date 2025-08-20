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

// Fetch summary statistics
$total_vehicles = $conn->query("SELECT COUNT(*) as total FROM vehicles")->fetch_assoc()['total'];
$total_owners = $conn->query("SELECT COUNT(*) as total FROM owners")->fetch_assoc()['total'];
$total_drivers = $conn->query("SELECT COUNT(*) as total FROM drivers")->fetch_assoc()['total'];
$total_rentals = $conn->query("SELECT COUNT(*) as total FROM rentals")->fetch_assoc()['total'];

// Calculate total earnings: $200 per rental, $400 if includes driver
$total_earnings = 0;
$earnings_query = $conn->query("SELECT driver_id FROM rentals");
while ($row = $earnings_query->fetch_assoc()) {
    $total_earnings += ($row['driver_id'] !== null && $row['driver_id'] !== 0) ? 400 : 200;
}

// Fetch recent rentals
$sql = "SELECT r.rental_id, r.start_date, r.end_date, r.status, 
               v.brand, v.model, 
               CONCAT(c.first_name, ' ', c.last_name) AS customer_name
        FROM rentals r
        LEFT JOIN vehicles v ON r.vehicle_id = v.vehicle_id
        LEFT JOIN customers c ON r.customer_id = c.customer_id
        ORDER BY r.start_date DESC
        LIMIT 5";
$recent_rentals = $conn->query($sql);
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
        #content main .box-info li:nth-child(2) .bx { background: #D0F5D3; color: #28a745; }
        #content main .box-info li:nth-child(3) .bx { background: #FFE8C2; color: #FFA500; }
        #content main .box-info li:nth-child(4) .bx { background: #FFD6D6; color: var(--red); }
        #content main .box-info li:nth-child(5) .bx { background: #E8D0F5; color: #8B008B; }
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
            display: flex;
            align-items: center;
            grid-gap: 16px;
            margin-bottom: 24px;
        }
        #content main .table-data .head h3 {
            font-size: 24px;
            font-weight: 600;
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
        @media (max-width: 584px) {
            .sidebar { width: 200px; }
            #content { padding: 20px; }
        }
    </style>
</head>
<body>
<div class="sidebar">
    <h2>Admin Dashboard</h2>
    <a href="Dashboard.php" class="active"><i class='bx bxs-dashboard'></i>Dashboard</a>
    <a href="users.php"><i class='bx bxs-group'></i>Customers</a>
    <a href="Proprietaires.php"><i class='bx bxs-group'></i>Owners</a>
    <a href="Chauffeur.php"><i class='bx bxs-user'></i>Drivers</a>
    <a href="Vehicles.php"><i class='bx bxs-car'></i>Vehicles</a>
    <a href="reservations.php"><i class='bx bxs-calendar-check'></i>Rentals</a>
    <a href="Paiement.php"><i class='bx bxs-wallet'></i>Payments</a>
    <a href="notifications.php"><i class='bx bxs-bell'></i>Notifications</a>
    <a href="logout.php"><i class='bx bxs-log-out-circle'></i>Logout</a>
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
                <i class='bx bxs-group'></i>
                <span class="text">
                    <h3><?php echo htmlspecialchars($total_owners); ?></h3>
                    <p>Total Owners</p> <h3><?php echo htmlspecialchars($total_drivers); ?></h3>
                    <p>Total Drivers</p>
                </span>
            </li>
          
            <li>
                <i class='bx bxs-calendar-check'></i>
                <span class="text">
                    <h3><?php echo htmlspecialchars($total_rentals); ?></h3>
                    <p>Total Rentals</p>
                </span>
            </li>
            <li>
                <i class='bx bxs-dollar-circle'></i>
                <span class="text">
                    <h3><?php echo number_format($total_earnings, 2); ?>DZ</h3>
                    <p>Total Earnings</p>
                </span>
            </li>
        </ul>

        <div class="table-data">
            <div class="Table">
                <div class="head">
                    <h3>Recent Rentals</h3>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Vehicle</th>
                            <th>Customer</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_rentals->num_rows > 0): ?>
                            <?php while ($row = $recent_rentals->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['rental_id']); ?></td>
                                    <td><?php echo htmlspecialchars(($row['brand'] ?? 'N/A') . ' ' . ($row['model'] ?? '')); ?></td>
                                    <td><?php echo htmlspecialchars($row['customer_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($row['start_date']); ?></td>
                                    <td><?php echo htmlspecialchars($row['end_date']); ?></td>
                                    <td><?php echo htmlspecialchars($row['status']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6">No recent rentals found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</section>

<script>
    setTimeout(() => {
        const alerts = document.querySelectorAll('.custom-alert');
        alerts.forEach(alert => alert.style.display = 'none');
    }, 5000);

    const allSideMenu = document.querySelectorAll('.sidebar a');
    allSideMenu.forEach(item => {
        const parent = item.parentElement;
        item.addEventListener('click', () => {
            allSideMenu.forEach(i => i.classList.remove('active'));
            item.classList.add('active');
        });
    });
</script>
</body>
</html>

<?php
$conn->close();
?>
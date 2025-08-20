<?php
session_start();
if (!isset($_SESSION['driver_id'])) {
    header("Location: login.php");
    exit;
}

try {
    $pdo = new PDO("mysql:host=localhost;dbname=rentaldb;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection error: " . $e->getMessage());
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$driver_id = (int)$_SESSION['driver_id'];

// Fetch trips with customer information
$stmt = $pdo->prepare("
    SELECT r.rental_id, r.start_date, r.end_date, r.status, r.total_price, 
           v.brand, v.model, c.first_name AS customer_first_name, c.last_name AS customer_last_name
    FROM rentals r 
    JOIN vehicles v ON r.vehicle_id = v.vehicle_id 
    LEFT JOIN customers c ON r.customer_id = c.customer_id
    WHERE r.driver_id = ?
");
$stmt->execute([$driver_id]);
$trips = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Trips</title>
    <link href='https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css' rel='stylesheet'>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        a {
            text-decoration: none;
        }
        li {
            list-style: none;
        }
        :root {
            --poppins: Arial, sans-serif;
            --lato: Arial, sans-serif;
            --light: #F9F9F9;
            --blue: #3C91E6;
            --grey: #eee;
            --dark-grey: #AAAAAA;
            --dark: #342E37;
            --red: #DB504A;
        }
        html {
            overflow-x: hidden;
        }
        body {
            background: var(--grey);
            overflow-x: hidden;
            font-family: var(--lato);
            display: flex;
            min-height: 100vh;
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
            color: var(--blue);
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
            color: var(--blue);
        }
        .sidebar i {
            margin-right: 10px;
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
        .table-data .Table input[type="submit"] {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }
        .table-data .Table input.accept-btn {
            background: #28a745;
            color: var(--light);
        }
        .table-data .Table input.accept-btn:hover {
            background: #218838;
        }
        .table-data .Table input.refuse-btn {
            background: var(--red);
            color: var(--light);
        }
        .table-data .Table input.refuse-btn:hover {
            background: #c82333;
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
        @media (max-width: 584px) {
            .sidebar {
                width: 200px;
            }
            #content {
                padding: 20px;
                margin-left: 200px;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>Driver Portal</h2>
        <a href="index.php"><i class='bx bxs-dashboard'></i>Dashboard</a>
        <a href="profile.php"><i class='bx bxs-user'></i>Profile</a>
        <a href="trips.php" class="active"><i class='bx bxs-calendar-check'></i>Trips</a>
        <a href="payments.php"><i class='bx bxs-wallet'></i>Payments</a>
        <a href="issues.php"><i class='bx bxs-error'></i>Issues</a>
        <a href="logout.php"><i class='bx bxs-log-out-circle'></i>Logout</a>
    </div>

    <section id="content">
        <main>
            <div class="head-title">
                <div class="left">
                    <h1>Trips</h1>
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
                <div class="Table">
                    <table>
                        <thead>
                            <tr>
                                <th>Rental ID</th>
                                <th>Customer</th>
                                <th>Vehicle</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Total Price</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($trips)): ?>
                                <tr><td colspan="8">No trips assigned.</td></tr>
                            <?php else: ?>
                                <?php foreach ($trips as $trip): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($trip['rental_id']); ?></td>
                                        <td><?php echo htmlspecialchars($trip['customer_first_name'] . ' ' . $trip['customer_last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($trip['brand'] . ' ' . $trip['model']); ?></td>
                                        <td><?php echo htmlspecialchars($trip['start_date']); ?></td>
                                        <td><?php echo htmlspecialchars($trip['end_date']); ?></td>
                                        <td><?php echo htmlspecialchars(number_format($trip['total_price'], 2)); ?></td>
                                        <td><?php echo htmlspecialchars($trip['status']); ?></td>
                                        <td>
                                            <?php if ($trip['status'] == 'Pending'): ?>
                                                <form method="post" action="process.php" style="display: inline;">
                                                    <input type="hidden" name="action" value="accept_trip">
                                                    <input type="hidden" name="rental_id" value="<?php echo $trip['rental_id']; ?>">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                    <input type="submit" class="accept-btn" value="Accept">
                                                </form>
                                                <form method="post" action="process.php" style="display: inline;">
                                                    <input type="hidden" name="action" value="refuse_trip">
                                                    <input type="hidden" name="rental_id" value="<?php echo $trip['rental_id']; ?>">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                    <input type="submit" class="refuse-btn" value="Refuse">
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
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
            item.addEventListener('click', () => {
                allSideMenu.forEach(i => i.classList.remove('active'));
                item.classList.add('active');
            });
        });
    </script>
</body>
</html>
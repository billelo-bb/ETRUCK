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

// Fetch existing issues
$stmt = $pdo->prepare("
    SELECT i.issue_id, i.rental_id, i.description, i.status, i.reported_date 
    FROM issues i 
    JOIN rentals r ON i.rental_id = r.rental_id 
    WHERE r.driver_id = ?
");
$stmt->execute([$driver_id]);
$issues = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch available rentals for issue reporting
$stmt = $pdo->prepare("SELECT rental_id FROM rentals WHERE driver_id = ? AND status = 'Active'");
$stmt->execute([$driver_id]);
$rentals = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Issues</title>
    <link href='https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css' rel='stylesheet'>
    <style>
        /* Original CSS retained */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        a { text-decoration: none; }
        li { list-style: none; }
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
        html { overflow-x: hidden; }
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
        .sidebar i { margin-right: 10px; }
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
            cursor: pointer;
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
        .form-container {
            max-width: 600px;
            margin: 20px auto;
            padding: 25px 30px;
            background: var(--light);
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0,0,0,0.3);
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
        .user-details .input-box.full-width { width: 100%; }
        .user-details .input-box span.details {
            display: block;
            font-weight: 500;
            margin-bottom: 5px;
            color: var(--dark);
        }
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
            resize: vertical;
            padding: 15px;
        }
        .user-details .input-box select:focus,
        .user-details .input-box select:valid,
        .user-details .input-box textarea:focus,
        .user-details .input-box textarea:valid {
            border-color: var(--blue);
        }
        .form-container .button {
            height: 45px;
            margin-top: 20px;
        }
        .form-container .button input {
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
        .form-container .button input:hover { background: #2a7cc7; }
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
        @keyframes fadeIn {
            from { opacity: 0; top: 10px; }
            to { opacity: 1; top: 20px; }
        }
        @media (max-width: 584px) {
            .sidebar { width: 200px; }
            #content { padding: 20px; margin-left: 200px; }
            .user-details .input-box { width: 100%; }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>Driver Portal</h2>
        <a href="index.php"><i class='bx bxs-dashboard'></i>Dashboard</a>
        <a href="profile.php"><i class='bx bxs-user'></i>Profile</a>
        <a href="trips.php"><i class='bx bxs-calendar-check'></i>Trips</a>
        <a href="payments.php"><i class='bx bxs-wallet'></i>Payments</a>
        <a href="issues.php" class="active"><i class='bx bxs-error'></i>Issues</a>
        <a href="logout.php"><i class='bx bxs-log-out-circle'></i>Logout</a>
    </div>

    <section id="content">
        <main>
            <div class="head-title">
                <div class="left">
                    <h1>Issues</h1>
                </div>
                <a href="#" class="btn-add" onclick="openForm()">
                    <i class='bx bx-plus'></i>
                    <span class="text">Report Issue</span>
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

            <div class="form-container" id="issueForm" style="display: none;">
                <form method="post" action="process.php">
                    <input type="hidden" name="action" value="report_issue">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <div class="user-details">
                        <div class="input-box">
                            <span class="details">Rental ID</span>
                            <select name="rental_id" required>
                                <option value="">Select Rental</option>
                                <?php foreach ($rentals as $rental): ?>
                                    <option value="<?php echo htmlspecialchars($rental['rental_id']); ?>">
                                        <?php echo htmlspecialchars($rental['rental_id']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="input-box full-width">
                            <span class="details">Issue Description</span>
                            <textarea name="description" required></textarea>
                        </div>
                    </div>
                    <div class="button">
                        <input type="submit" value="Report Issue">
                    </div>
                </form>
            </div>

            <div class="table-data">
                <div class="Table">
                    <table>
                        <thead>
                            <tr>
                                <th>Issue ID</th>
                                <th>Rental ID</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th>Reported Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($issues)): ?>
                                <tr><td colspan="5">No issues reported.</td></tr>
                            <?php else: ?>
                                <?php foreach ($issues as $issue): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($issue['issue_id']); ?></td>
                                        <td><?php echo htmlspecialchars($issue['rental_id']); ?></td>
                                        <td><?php echo htmlspecialchars($issue['description']); ?></td>
                                        <td><?php echo htmlspecialchars($issue['status']); ?></td>
                                        <td><?php echo htmlspecialchars($issue['reported_date']); ?></td>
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
        function openForm() {
            document.getElementById('issueForm').style.display = 'block';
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
    </script>
</body>
</html>
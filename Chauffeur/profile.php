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
$stmt = $pdo->prepare("
    SELECT first_name, last_name, address, phone, email, username, license_number, 
           birth_date, gender, license_type, experience_years, license_document 
    FROM drivers WHERE driver_id = ?
");
$stmt->execute([$driver_id]);
$driver = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Profile</title>
    <link href='https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css' rel='stylesheet'>
    <style>
        /* Original CSS retained */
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
        .sidebar i { margin-right: 10px; }
        #content { flex: 1; padding: 40px; }
        #content main {
            width: 100%;
            padding: 36px 24px;
            font-family: var(--poppins);
            max-height: calc(100vh - 56px);
            overflow-y: auto;
        }
        .head-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            grid-gap: 16px;
            flex-wrap: wrap;
        }
        .head-title .left h1 {
            font-size: 36px;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--dark);
        }
        .btn-add, .btn-delete {
            height: 36px;
            padding: 0 16px;
            border-radius: 36px;
            color: var(--light);
            display: flex;
            align-items: center;
            grid-gap: 10px;
            font-weight: 500;
            cursor: pointer;
        }
        .btn-add { background: var(--blue); }
        .btn-delete { background: var(--red); }
        .table-data {
            display: flex;
            flex-wrap: wrap;
            grid-gap: 24px;
            margin-top: 24px;
            width: 100%;
            color: var(--dark);
        }
        .table-data > div {
            border-radius: 20px;
            background: var(--light);
            padding: 24px;
            overflow-x: auto;
            width: 100%;
        }
        .table-data h3 {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 24px;
        }
        .Table table {
            width: 100%;
            border-collapse: collapse;
        }
        .Table table th {
            padding-bottom: 12px;
            font-size: 13px;
            text-align: left;
            border-bottom: 1px solid var(--grey);
        }
        .Table table td { padding: 16px 0; }
        .Table table tbody tr:hover { background: var(--grey); }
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
        .modal h2 { margin-top: 0; color: var(--dark); }
        .user-details {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            margin: 20px 0 12px 0;
        }
        .user-details .input-box, .user-details .view-box {
            margin-bottom: 15px;
            width: calc(50% - 10px);
        }
        .user-details .input-box span.details, .user-details .view-box span.details {
            display: block;
            font-weight: 500;
            margin-bottom: 5px;
            color: var(--dark);
        }
        .user-details .input-box input, .user-details .input-box select {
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
        .user-details .input-box input[type="file"] {
            padding: 10px 15px;
            height: auto;
        }
        .user-details .input-box input:focus, .user-details .input-box input:valid,
        .user-details .input-box select:focus, .user-details .input-box select:valid {
            border-color: var(--blue);
        }
        .user-details .view-box span.value {
            font-size: 16px;
            color: var(--dark);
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
            cursor: pointer;
            background: var(--blue);
        }
        form .button input:hover { background: #2a7cc7; }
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
        .action-buttons .edit-btn i { color: var(--blue); font-size: 18px; }
        .action-buttons .delete-btn i { color: var(--red); font-size: 18px; }
        .cards {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }
        .card {
            background: var(--light);
            padding: 20px;
            border-radius: 10px;
            flex: 1;
            min-width: 200px;
            text-align: center;
        }
        .card h4 { font-size: 18px; margin-bottom: 10px; }
        .card p { font-size: 24px; font-weight: 600; }
        @media (max-width: 584px) {
            .user-details .input-box, .user-details .view-box { width: 100%; }
            .sidebar { width: 200px; }
            #content { padding: 20px; }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>Driver Portal</h2>
        <a href="index.php"><i class='bx bxs-dashboard'></i>Dashboard</a>
        <a href="profile.php" class="active"><i class='bx bxs-user'></i>Profile</a>
        <a href="trips.php"><i class='bx bxs-calendar-check'></i>Trips</a>
        <a href="payments.php"><i class='bx bxs-wallet'></i>Payments</a>
        <a href="issues.php"><i class='bx bxs-error'></i>Issues</a>
        <a href="logout.php"><i class='bx bxs-log-out-circle'></i>Logout</a>
    </div>

    <section id="content">
        <main>
            <div class="head-title">
                <div class="left">
                    <h1>Profile</h1>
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

            <div class="form-container">
                <form method="post" action="process.php" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="edit_profile">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <div class="user-details">
                        <div class="input-box">
                            <span class="details">First Name</span>
                            <input type="text" name="first_name" value="<?php echo htmlspecialchars($driver['first_name']); ?>" required>
                        </div>
                        <div class="input-box">
                            <span class="details">Last Name</span>
                            <input type="text" name="last_name" value="<?php echo htmlspecialchars($driver['last_name']); ?>" required>
                        </div>
                        <div class="input-box">
                            <span class="details">Address</span>
                            <input type="text" name="address" value="<?php echo htmlspecialchars($driver['address'] ?? ''); ?>">
                        </div>
                        <div class="input-box">
                            <span class="details">Phone</span>
                            <input type="text" name="phone" value="<?php echo htmlspecialchars($driver['phone']); ?>" required>
                        </div>
                        <div class="input-box">
                            <span class="details">Email</span>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($driver['email']); ?>" required>
                        </div>
                        <div class="input-box">
                            <span class="details">Username</span>
                            <input type="text" name="username" value="<?php echo htmlspecialchars($driver['username']); ?>" required>
                        </div>
                        <div class="input-box">
                            <span class="details">Password (leave blank to keep current)</span>
                            <input type="password" name="password">
                        </div>
                        <div class="input-box">
                            <span class="details">License Number</span>
                            <input type="text" name="license_number" value="<?php echo htmlspecialchars($driver['license_number'] ?? ''); ?>" required>
                        </div>
                        <div class="input-box">
                            <span class="details">Birth Date</span>
                            <input type="date" name="birth_date" value="<?php echo htmlspecialchars($driver['birth_date'] ?? ''); ?>">
                        </div>
                        <div class="input-box">
                            <span class="details">Gender</span>
                            <select name="gender">
                                <option value="">Select Gender</option>
                                <option value="M" <?php echo $driver['gender'] == 'M' ? 'selected' : ''; ?>>Male</option>
                                <option value="F" <?php echo $driver['gender'] == 'F' ? 'selected' : ''; ?>>Female</option>
                            </select>
                        </div>
                        <div class="input-box">
                            <span class="details">License Type</span>
                            <input type="text" name="license_type" value="<?php echo htmlspecialchars($driver['license_type'] ?? ''); ?>">
                        </div>
                        <div class="input-box">
                            <span class="details">Experience Years</span>
                            <input type="number" name="experience_years" value="<?php echo htmlspecialchars($driver['experience_years'] ?? ''); ?>" min="0">
                        </div>
                        <div class="input-box">
                            <span class="details">License Document</span>
                            <input type="file" name="license_document">
                            <?php if ($driver['license_document']): ?>
                                <small>Current: <?php echo htmlspecialchars(basename($driver['license_document'])); ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="button">
                        <input type="submit" value="Update Profile">
                        <input type="button" class="delete-btn" value="Delete Account" onclick="if(confirm('Are you sure you want to delete your account?')) { document.getElementById('delete-form').submit(); }">
                    </div>
                </form>
                <form id="delete-form" method="post" action="process.php">
                    <input type="hidden" name="action" value="delete_profile">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                </form>
            </div>
        </main>
    </section>
</body>
</html>
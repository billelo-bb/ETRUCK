<?php
session_start();
if (!isset($_SESSION['driver_id'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    die("Connection error: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$driver_id = $_SESSION['driver_id'];
$stmt = $conn->prepare("SELECT availability FROM drivers WHERE driver_id = ?");
$stmt->bind_param("i", $driver_id);
$stmt->execute();
$driver = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Availability</title>
    <link href='https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css' rel='stylesheet'>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }
        body {
            display: flex;
            min-height: 100vh;
            background: #f4f4f4;
        }
        .sidebar {
            width: 250px;
            background: #2c3e50;
            padding: 20px;
            color: white;
            position: fixed;
            height: 100%;
        }
        .sidebar h2 {
            margin-bottom: 20px;
            font-size: 24px;
            text-align: center;
        }
        .sidebar a {
            display: block;
            color: white;
            padding: 10px;
            margin-bottom: 10px;
            text-decoration: none;
            border-radius: 5px;
            font-size: 16px;
        }
        .sidebar a:hover, .sidebar a.active {
            background: #3498db;
        }
        #content {
            margin-left: 270px;
            padding: 20px;
            width: calc(100% - 270px);
        }
        .head-title {
            margin-bottom: 20px;
        }
        .head-title h1 {
            font-size: 28px;
            color: #333;
        }
        .form-container {
            max-width: 400px;
            margin: 20px auto;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .input-box {
            margin-bottom: 20px;
        }
        .input-box span.details {
            display: block;
            margin-bottom: 10px;
            font-weight: 500;
            color: #333;
        }
        .input-box select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 14px;
        }
        .button input {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
        }
        .button input:hover {
            background: #0056b3;
        }
        .alert-container {
            margin-bottom: 20px;
        }
        .custom-alert {
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 10px;
            text-align: center;
        }
        .custom-alert.success {
            background: #d4edda;
            color: #155724;
        }
        .custom-alert.error {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>Driver Portal</h2>
        <a href="index.php"><i class='bx bxs-dashboard'></i>Dashboard</a>
        <a href="profile.php"><i class='bx bxs-user'></i>Profile</a>
        <a href="availability.php" class="active"><i class='bx bxs-calendar'></i>Availability</a>
        <a href="trips.php"><i class='bx bxs-calendar-check'></i>Trips</a>
        <a href="payments.php"><i class='bx bxs-wallet'></i>Payments</a>
        <a href="issues.php"><i class='bx bxs-error'></i>Issues</a>
        <a href="logout.php"><i class='bx bxs-log-out-circle'></i>Logout</a>
    </div>

    <section id="content">
        <main>
            <div class="head-title">
                <div class="left">
                    <h1>Availability</h1>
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
                <form method="post" action="process.php">
                    <input type="hidden" name="action" value="update_availability">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <div class="input-box">
                        <span class="details">Availability Status</span>
                        <select name="availability" required>
                            <option value="Available" <?php echo $driver['availability'] == 'Available' ? 'selected' : ''; ?>>Available</option>
                            <option value="Unavailable" <?php echo $driver['availability'] == 'Unavailable' ? 'selected' : ''; ?>>Unavailable</option>
                        </select>
                    </div>
                    <div class="button">
                        <input type="submit" value="Update Availability">
                    </div>
                </form>
            </div>
        </main>
    </section>
</body>
</html>
<?php
$conn->close();
?>
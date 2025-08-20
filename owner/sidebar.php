<?php
// Start session if not already started
if (session_id() === '') {
    session_start();
}

// Use existing connection or create new one
if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_error) {
    $conn = new mysqli("localhost", "root", "", "rentaldb");
    if ($conn->connect_error) {
        error_log("Sidebar DB Connection Error: " . $conn->connect_error);
        die("Connection error: " . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");
}

// Get unread notification count for the logged-in owner
$unread_count = 0;
if (isset($_SESSION['owner_id'])) {
    $owner_id = (int)$_SESSION['owner_id'];
    $stmt = $conn->prepare("
        SELECT COUNT(*) 
        FROM notifications n 
        JOIN user_types ut ON n.notification_id = ut.notification_id 
        WHERE ut.owner_id = ? AND n.status IN ('pending', 'sent')
    ");
    if (!$stmt) {
        error_log("Sidebar Prepare Error: " . $conn->error);
        $unread_count = 0;
    } else {
        $stmt->bind_param("i", $owner_id);
        if ($stmt->execute()) {
            $unread_count = $stmt->get_result()->fetch_row()[0];
        } else {
            error_log("Sidebar Execute Error: " . $stmt->error);
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href='https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css' rel='stylesheet'>
    <style>
        .sidebar {
            width: 250px;
            background: #f9f9f9;
            padding: 20px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
        }
        .sidebar h2 {
            font-size: 24px;
            margin-bottom: 20px;
        }
        .sidebar a {
            display: flex;
            align-items: center;
            padding: 10px;
            color: #342E37;
            text-decoration: none;
            margin-bottom: 10px;
            border-radius: 5px;
            position: relative;
        }
        .sidebar a:hover, .sidebar a.active {
            background: #3C91E6;
            color: white;
        }
        .sidebar a i {
            margin-right: 10px;
        }
        .notification-dot {
            position: absolute;
            right: 10px;
            width: 10px;
            height: 10px;
            background: #DB504A;
            border-radius: 50%;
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
</body>
</html>
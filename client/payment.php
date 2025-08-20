<?php
ob_start();
session_start();

// Regenerate session ID to prevent fixation
if (!isset($_SESSION['created'])) {
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}

// Check if user is logged in
$isLoggedIn = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;

// Connect to database
require_once 'db_connection.php';

// Redirect to login if not logged in
if (!$isLoggedIn || !isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit();
}

// If user is logged in, check their status
$customer_id = $_SESSION['customer_id'];
$stmt = $pdo->prepare("SELECT status, driver_license_number, license_document, license_expiry_date FROM customers WHERE customer_id = ?");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();

// Check customer status
if (!$customer) {
    session_destroy();
    header("Location: client/login.php");
    exit();
}
if ($customer['status'] === 'Blocked') {
    header("Location: blocked.php");
    exit();
}

// Fetch payment history
$stmt = $pdo->prepare("
    SELECT p.payment_id, p.rental_id, p.amount, p.payment_date, p.status, p.method,
           v.brand, v.model, r.start_date, r.end_date
    FROM payments p
    JOIN rentals r ON p.rental_id = r.rental_id
    JOIN vehicles v ON r.vehicle_id = v.vehicle_id
    WHERE r.customer_id = ?
    ORDER BY p.payment_date DESC
");
$stmt->execute([$customer_id]);
$payments = $stmt->fetchAll();
$userStatus = 'Guest';
$hasLicenseDetails = false;
$newNotifications = 0; // Initialize new notification count
if ($isLoggedIn) {
    require_once 'db_connection.php';
    $customer_id = $_SESSION['customer_id'] ?? null;
    
    if ($customer_id) {
        // Check user status
        $stmt = $pdo->prepare("SELECT status, driver_license_number, license_document, license_expiry_date FROM customers WHERE customer_id = :customer_id");
        $stmt->execute([':customer_id' => $customer_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            $userStatus = $user['status'] ?? 'Pending';
            $hasLicenseDetails = !empty($user['driver_license_number']) && !empty($user['license_document']) && !empty($user['license_expiry_date']);
        }

        // Count new notifications (status = 'pending')
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count
            FROM notifications n
            JOIN user_types ut ON n.notification_id = ut.notification_id
            WHERE ut.customer_id = :customer_id AND n.status = 'pending'
        ");
        $stmt->execute([':customer_id' => $customer_id]);
        $newNotifications = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }

    // Redirect to blocked page if user is blocked
    if ($userStatus === 'Blocked') {
        header('Location: blocked.php');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-TRUCK | Payment History</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f3f4f6;
        }
        .container {
            padding-top: 80px;
        }
        /* Navbar */
        #site-navbar {
            background: linear-gradient(135deg, #60A5FA 10%, #1E3A8A 0%, #60A5FA 100%);
            color: white;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transform: translateY(0);
            opacity: 1;
            transition: transform 0.5s ease, opacity 0.5s ease;
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 50;
        }
        #site-navbar.nav-hidden {
            transform: translateY(-100%);
            opacity: 0;
            pointer-events: none;
        }
        nav a {
            color: white;
            transition: color 0.3s ease;
        }
        nav a:hover {
            color: #ffffff;
        }
        /* Logo Styling */
        .logo {
            width: 80px;
            height: 70px;
            background-image: url('../img/logo-removebg-preview (3).png');
            background-size: cover;
            background-position: center;
            flex-shrink: 0;
            transition: transform 0.3s ease;
        }
        .logo:hover {
            transform: scale(1.1);
        }
        /* Menu Toggle Button */
        #menu-toggle {
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: transparent;
            border: 1px solid #080808;
            border-radius: 9999px;
            padding: 0.5rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease-in-out;
        }
        #menu-toggle:hover {
            background-color: #60A5FA;
            transform: scale(1.1);
        }
        /* Dropdown Menu */
        .dropdown-menu {
            transition: all 0.3s ease-in-out;
            transform: translateY(-10px);
            opacity: 0;
            pointer-events: none;
            position: absolute;
            right: 0;
            top: 100%;
            margin-top: 0.5rem;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        .dropdown-menu.active {
            transform: translateY(0);
            opacity: 1;
            pointer-events: auto;
        }
        .dropdown-menu a {
            color: #000000;
            transition: all 0.3s ease;
            display: block;
            padding: 0.5rem 1rem;
        }
        .dropdown-menu a:hover {
            color: #000000;
            background-color: #e0f7fa;
        }
        .dropdown-menu hr {
            margin: 0.5rem 0;
            border-color: #040404;
        }
        /* Notification Button */
        #notification-btn {
            position: relative;
        }
        #notification-btn .notification-dot {
            position: absolute;
            top: -4px;
            right: -4px;
            width: 10px;
            height: 10px;
            background-color: #ef4444;
            border-radius: 50%;
            border: 2px solid #ffffff;
        }
        #notification-btn:hover {
            background-color: rgb(108, 150, 201);
            transform: scale(1.1);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.51);
        }
        .payments-section {
            padding-top: 80px;
            min-height: calc(100vh - 80px);
        }
        .payment-table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 0.5rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .payment-table th, .payment-table td {
            padding: 1rem;
            text-align: left;
            font-size: 0.875rem;
        }
        .payment-table th {
            background: #1e40af;
            color: white;
            font-weight: 600;
        }
        .payment-table tr:nth-child(even) {
            background: #f9fafb;
        }
        .payment-table tr:hover {
            background: #e5e7eb;
        }
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.2rem 0.6rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 500;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .status-badge.Completed {
            background: #10b981;
            color: white;
        }
        .status-badge.Pending {
            background: #f59e0b;
            color: white;
        }
        .status-badge.Failed {
            background: #ef4444;
            color: white;
        }
        .no-payments {
            text-align: center;
            padding: 2rem;
            background: #fff;
            border-radius: 0.5rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        /* Toast Notification */
        .toast {
            position: fixed;
            top: -100px;
            left: 50%;
            transform: translateX(-50%);
            background-color: #10b981;
            color: white;
            padding: 1rem 2rem;
            border-radius: 0.5rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.2);
            z-index: 1000;
            opacity: 0;
            transition: all 0.5s ease-in-out;
            font-size: 0.875rem;
            max-width: 90%;
            text-align: center;
        }
        .toast.show {
            top: 20px;
            opacity: 1;
        }
        .notification-circle {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 40px;
            height: 40px;
            background: #ef4444;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.2);
            z-index: 1000;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Toast Notification -->
    <div id="toast" class="toast"></div>

    <!-- Navigation Bar -->
    <nav id="site-navbar" class="fixed w-full top-0 z-50 shadow-lg transition-transform duration-500">
        <div class="container mx-auto px-4 py-2 flex justify-between items-center">
            <!-- Logo -->
            <div class="flex items-center">
                <div class="logo" style="width: 60px; height: 50px;"></div>
            </div>
            <!-- Menu Items -->
            <div class="hidden md:flex space-x-4 text-base">
                <a href="index.php" class="hover:text-blue-200 transition-colors duration-300">Home</a>
                <a href="vehicles.php" class="hover:text-blue-200 transition-colors duration-300">Vehicles</a>
                <a href="index.php#about" class="hover:text-blue-200 transition-colors duration-300">About</a>
                <a href="reservations.php" class="hover:text-blue-200 transition-colors duration-300">My Reservations</a>
                <a href="favorites.php" class="hover:text-blue-200 transition-colors duration-300">Favorites</a>
            </div>
            <!-- Dual Icon (Profile + Hamburger) and Notification -->
            <div class="relative animate-slide-in flex items-center space-x-2">
                <!-- Notification Button -->
                <a href="notification.php" id="notification-btn" class="flex items-center justify-center bg-white rounded-full p-2 shadow-md focus:outline-none transition-all duration-300" title="Notifications">
                    <svg class="w-5 h-5 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                    </svg>
                    <?php if ($newNotifications > 0): ?>
                        <span class="notification-dot"></span>
                    <?php endif; ?>
                </a>
                <!-- Profile/Menu Toggle Button -->
                <button id="menu-toggle" class="flex items-center space-x-1 px-2 py-1 bg-white rounded-full shadow-md focus:outline-none">
                    <img src="../img/profile.png" alt="Profile" class="h-7 w-7 rounded-full profile-icon">
                    <svg class="w-5 h-5 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path>
                    </svg>
                </button>
                <div id="dropdown" class="dropdown-menu absolute right-0 mt-2 w-48 bg-white text-gray-800 rounded-lg shadow-xl">
                    <div class="px-4 py-2">
                        <a href="profile.php" class="block px-2 py-1 hover:bg-blue-100 transition-colors duration-200">Profile</a>
                        <a href="favorites.php" class="block px-2 py-1 hover:bg-blue-100 transition-colors duration-200">Favorites</a>
                    </div>
                    <hr class="border-t border-gray-200 my-1">
                    <div class="px-4 py-2">
                        <a href="reservations.php" class="block px-2 py-1 hover:bg-blue-100 transition-colors duration-200">My Reservations</a>
                        <a href="payment.php" class="block px-2 py-1 hover:bg-blue-100 transition-colors duration-200">Payment</a>
                        <a href="logout.php" class="block px-2 py-1 hover:bg-blue-100 transition-colors duration-200">Log Out</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Payments Section -->
    <section id="payments" class="payments-section py-8 bg-gray-50">
        <div class="container mx-auto px-4">
            <h1>Your payment history</h1><br>
            <?php if (empty($payments)): ?>
                <div class="no-payments">
                    <p class="text-gray-600">You have no payment history yet. Browse <a href="vehicles.php" class="text-blue-600 hover:underline">vehicles</a> to make a reservation!</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="payment-table">
                        <thead>
                            <tr>
                                <th>Payment ID</th>
                                <th>Reservation</th>
                                <th>Vehicle</th>
                                <th>Amount</th>
                                <th>Payment Date</th>
                                <th>Status</th>
                                <th>Method</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($payment['payment_id']); ?></td>
                                    <td>
                                        Reservation #<?php echo htmlspecialchars($payment['rental_id']); ?><br>
                                        <span class="text-sm text-gray-500">
                                            <?php echo date('M d, Y', strtotime($payment['start_date'])); ?> - 
                                            <?php echo date('M d, Y', strtotime($payment['end_date'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($payment['brand'] . ' ' . $payment['model']); ?></td>
                                    <td><?php echo number_format($payment['amount'], 2); ?> DA</td>
                                    <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo htmlspecialchars($payment['status']); ?>">
                                            <?php echo htmlspecialchars($payment['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($payment['method']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Notification Circle for Pending Users -->
    <?php if ($customer['status'] === 'Pending'): ?>
        <div class="notification-circle" onclick="showToast()">
            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
        </div>
        <div id="toast" class="toast">
            <?php if (!empty($customer['driver_license_number']) && !empty($customer['license_document']) && !empty($customer['license_expiry_date'])): ?>
                Browse now and pay once your account is activated!
            <?php else: ?>
                Complete your <a href="profile.php" style="text-decoration: underline; color: #60a5fa;">profile</a> to activate your account and start making payments!
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <script>
        const isLoggedIn = <?php echo json_encode($isLoggedIn); ?>;
        const customerStatus = <?php echo json_encode($customer['status']); ?>;
        const isProfileComplete = <?php echo json_encode(
            !empty($customer['driver_license_number']) && 
            !empty($customer['license_document']) && 
            !empty($customer['license_expiry_date'])
        ); ?>;

        // Toggle dropdown menu
        document.getElementById('menu-toggle').addEventListener('click', () => {
            document.getElementById('dropdown').classList.toggle('active');
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            const dropdown = document.getElementById('dropdown');
            const menuToggle = document.getElementById('menu-toggle');
            if (!dropdown.contains(e.target) && !menuToggle.contains(e.target)) {
                dropdown.classList.remove('active');
            }
        });

        // Toast Notification Handling
        function showToast() {
            const toast = document.getElementById('toast');
            if (toast) {
                toast.classList.add('show');
                setTimeout(() => {
                    toast.classList.remove('show');
                    toast.classList.add('hide');
                    setTimeout(() => {
                        toast.classList.remove('hide');
                    }, 500);
                }, 5000);
            }
        }

        // Show toast for Pending users
        if (isLoggedIn && customerStatus === 'Pending') {
            showToast();
            setInterval(showToast, 10000);
        }
    </script>
</body>
</html>
<?php ob_end_flush(); ?>
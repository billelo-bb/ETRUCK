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

// Redirect to login if not logged in
if (!$isLoggedIn) {
    header('Location: login.php');
    exit();
}

// Check user status and license details
$userStatus = 'Guest';
$hasLicenseDetails = false;
$userType = null;
$userId = null;
require_once 'db_connection.php';

if (isset($_SESSION['customer_id'])) {
    $userType = 'customer';
    $userId = $_SESSION['customer_id'];
    $stmt = $pdo->prepare("SELECT status, driver_license_number, license_document, license_expiry_date FROM customers WHERE customer_id = :customer_id");
    $stmt->execute([':customer_id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $userStatus = $user['status'] ?? 'Pending';
        $hasLicenseDetails = !empty($user['driver_license_number']) && !empty($user['license_document']) && !empty($user['license_expiry_date']);
    }
} elseif (isset($_SESSION['owner_id'])) {
    $userType = 'owner';
    $userId = $_SESSION['owner_id'];
    $userStatus = 'Accepted'; // Owners typically don't have a status field, assuming verified
} elseif (isset($_SESSION['driver_id'])) {
    $userType = 'driver';
    $userId = $_SESSION['driver_id'];
    $stmt = $pdo->prepare("SELECT verification_status FROM drivers WHERE driver_id = :driver_id");
    $stmt->execute([':driver_id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    $userStatus = $user['verification_status'] ?? 'Pending';
}

// Redirect to blocked page if user is blocked
if ($userStatus === 'Blocked') {
    header('Location: blocked.php');
    exit();
}

// Fetch notifications for the user
$notifications = [];
if ($userType && $userId) {
    $stmt = $pdo->prepare("
        SELECT n.notification_id, n.title, n.content, n.delivery_type, n.sent_date, n.status, n.type
        FROM notifications n
        JOIN user_types ut ON n.notification_id = ut.notification_id
        WHERE ut.{$userType}_id = :userId
        ORDER BY n.sent_date DESC
    ");
    $stmt->execute([':userId' => $userId]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Group notifications by type for Section 1
$notificationsByType = [];
foreach ($notifications as $notification) {
    $type = $notification['type'] ?: 'General';
    if (!isset($notificationsByType[$type])) {
        $notificationsByType[$type] = [];
    }
    $notificationsByType[$type][] = $notification;
}

// Fetch notification summary for Section 2 (e.g., count by status)
$stmt = $pdo->prepare("
    SELECT n.status, COUNT(*) as count
    FROM notifications n
    JOIN user_types ut ON n.notification_id = ut.notification_id
    WHERE ut.{$userType}_id = :userId
    GROUP BY n.status
");
$stmt->execute([':userId' => $userId]);
$notificationSummary = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-TRUCK | Notifications</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&family=Montserrat:wght@700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/particles.js@2.0.0/particles.min.js"></script>
    <style>
        body {
            font-family: 'Poppins', sans-serif            background-color: #f3f4f6;
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }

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

        .dropdown-menu {
            transition: all 0.3s ease-in-out;
            transform: translateY(-10px);
            opacity: 0;
            pointer-events: none;
            position: absolute;
            right: 0;
            top: 100%; /* Positions the dropdown below the button */
    margin-top: 0.5rem; /* Adds a small gap below the button */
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

        #hero {
            background: linear-gradient(135deg, #1E3A8A 0%, #60A5FA 100%);
            color: white;
            min-height: 60vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        #particles-js {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: 0;
        }

        #hero .container {
            padding: 2rem 1rem;
            position: relative;
            z-index: 2;
        }

        #hero h1 {
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
            font-size: 3.5rem;
            color: #ffffff;
            background: linear-gradient(to right, #ffffff, #60A5FA);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
            line-height: 1.4;
            margin-bottom: 1rem;
        }

        #notifications {
            background-color: #ffffff;
            padding: 2rem 0;
        }

        .notification-card {
            background-color: #f9fafb;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .notification-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }

        #summary {
            background-color: #f3f4f6;
            padding: 2rem 0;
        }

        .summary-card {
            background-color: #ffffff;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .summary-card:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15);
        }

        .animate-on-scroll {
            opacity: 0;
            transform: translateY(50px);
            transition: opacity 0.6s ease-out, transform 0.6s ease-out;
        }

        .animate-on-scroll.visible {
            opacity: 1;
            transform: translateY(0);
        }

        footer {
            background-color: #1e293b;
            color: white;
            padding: 2rem 0;
        }

        footer a {
            color: #94a3b8;
            transition: color 0.3s ease;
        }

        footer a:hover {
            color: #f8fafc;
        }

        @media (max-width: 768px) {
            #hero h1 {
                font-size: 2.5rem;
            }
            .logo {
                width: 60px;
                height: 50px;
            }
        }

        @media (max-width: 480px) {
            #hero h1 {
                font-size: 2rem;
            }
        }
        #notification-btn:hover {
            background-color: rgb(108, 150, 201);
            transform: scale(1.1);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.51);
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav id="site-navbar" class="fixed w-full top-0 z-50 shadow-lg transition-transform duration-500">
        <div class="container mx-auto px-4 py-2 flex justify-between items-center">
            <div class="flex items-center">
                <div class="logo" style="width: 60px; height: 50px;"></div>
            </div>
            <div class="hidden md:flex space-x-4 text-base">
                <a href="index.php#home" class="hover:text-blue-200 transition-colors duration-300">Home</a>
                <a href="index.php#vehicles" class="hover:text-blue-200 transition-colors duration-300">Vehicles</a>
                <a href="index.php#about" class="hover:text-blue-200 transition-colors duration-300">About</a>
                <a href="reservations.php" class="hover:text-blue-200">My Reservations</a>
                <a href="favorites.php" class="hover:text-blue-200">Favorites</a>
            </div>
            <div class="relative animate-slide-in flex items-center space-x-2">
                <a href="notification.php" id="notification-btn" class="flex items-center justify-center bg-white rounded-full p-2 shadow-md focus:outline-none transition-all duration-300" title="Notifications">
                    <svg class="w-5 h-5 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                    </svg>
                </a>
                <button id="menu-toggle" class="flex items-center space-x-1 px-2 py-1 bg-white rounded-full shadow-md focus:outline-none">
                    <img src="../img/profile.png" alt="Profile" class="h-7 w-7 rounded-full profile-icon">
                    <svg class="w-5 h-5 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path>
                    </svg>
                </button>
                <div id="dropdown" class="dropdown-menu absolute right-0 mt-2 w-48 bg-white text-gray-800 rounded-lg shadow-xl">
                    <div class="px-4 py-2">
                        <a href="profile.php" class="block px-2 py-1 hover:bg-blue-100 transition-colors duration-200">Profile</a>
                        <a href="favorites.php" class="block px-2 py-1 hover:bg-blue-100">Favorites</a>
                    </div>
                    <hr class="border-t border-gray-200 my-1">
                    <div class="px-4 py-2">
                        <a href="reservations.php" class="block px-2 py-1 hover:bg-blue-100 transition-colors duration-200">My Reservations</a>
                        <a href="payment.php" class="block px-2 py-1 hover:bg-blue-100">Payment</a>
                        <a href="logout.php" class="block px-2 py-1 hover:bg-blue-100 transition-colors duration-200">Log Out</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="hero" class="text-white flex items-center relative">
        <div id="particles-js"></div>
        <div class="container mx-auto px-4 text-center">
            <h1 class="text-4xl md:text-6xl font-bold mb-4 animate-fade-in">Your Notifications</h1>
            <p class="text-lg md:text-xl mb-6 animate-fade-in">Stay updated with the latest messages and alerts.</p>
        </div>
    </section>

    <!-- Notifications Section -->
    <section id="notifications" class="bg-white">
        <div class="container mx-auto px-4">
            <h2 class="text-3xl font-bold text-center mb-8 animate-on-scroll">All Notifications</h2>
            <?php if (empty($notificationsByType)): ?>
                <p class="text-center text-gray-600 animate-on-scroll">No notifications found.</p>
            <?php else: ?>
                <?php foreach ($notificationsByType as $type => $notifs): ?>
                    <div class="mb-8 animate-on-scroll">
                        <h3 class="text-2xl font-semibold mb-4"><?php echo htmlspecialchars($type); ?></h3>
                        <div class="space-y-4">
                            <?php foreach ($notifs as $notification): ?>
                                <div class="notification-card">
                                    <h4 class="text-lg font-semibold"><?php echo htmlspecialchars($notification['title'] ?: 'Notification'); ?></h4>
                                    <p class="text-gray-600"><?php echo htmlspecialchars($notification['content']); ?></p>
                                    <p class="text-sm text-gray-500 mt-2">
                                        Sent: <?php echo date('d M Y, H:i', strtotime($notification['sent_date'])); ?> | 
                                        Type: <?php echo htmlspecialchars($notification['delivery_type']); ?> | 
                                        Status: <?php echo htmlspecialchars($notification['status']); ?>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Summary Section -->
    <section id="summary" class="bg-gray-100">
        <div class="container mx-auto px-4">
            <h2 class="text-3xl font-bold text-center mb-8 animate-on-scroll">Notification Summary</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <?php foreach ($notificationSummary as $summary): ?>
                    <div class="summary-card animate-on-scroll">
                        <h3 class="text-xl font-semibold mb-2"><?php echo htmlspecialchars($summary['status']); ?> Notifications</h3>
                        <p class="text-3xl font-bold text-blue-600"><?php echo $summary['count']; ?></p>
                        <p class="text-gray-600 mt-2">Total notifications with <?php echo strtolower($summary['status']); ?> status.</p>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($notificationSummary)): ?>
                    <p class="text-center text-gray-600 col-span-3 animate-on-scroll">No summary data available.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-6">
        <div class="container mx-auto px-4 text-center">
            <p class="animate-on-scroll">© 2025 E-TRUCK. All rights reserved.</p>
            <div class="mt-4 flex justify-center space-x-4 animate-on-scroll" style="animation-delay: 0.2s;">
                <a href="index.php#about" class="hover:text-blue-300">About</a>
                <a href="terms.php" class="hover:text-blue-300">Terms</a>
                <a href="privacy.php" class="hover:text-blue-300">Privacy</a>
            </div>
        </div>
    </footer>

    <!-- Notification Circle for Pending Users -->
    <?php if ($isLoggedIn && $userStatus === 'Pending'): ?>
        <div class="notification-circle" onclick="showToast()">
            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
        </div>
        <div id="toast" class="toast">
            <?php if ($hasLicenseDetails): ?>
                Browse now and rent once your account is activated!
            <?php else: ?>
                Complete your <a href="profile.php" style="text-decoration: underline; color: #10b981;">profile</a> to activate your account and start renting!
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <script src="../script/script.js"></script>
    <script>
        // Initialize particles.js
        particlesJS('particles-js', {
            particles: {
                number: { value: 50, density: { enable: true, value_area: 800 } },
                color: { value: '#60A5FA' },
                shape: { type: 'circle', stroke: { width: 0, color: '#000000' } },
                opacity: { value: 0.5, random: true },
                size: { value: 3, random: true },
                line_linked: { enable: true, distance: 150, color: '#ffffff', opacity: 0.4, width: 1 },
                move: { enable: true, speed: 2, direction: 'none', random: false, straight: false, out_mode: 'out', bounce: false }
            },
            interactivity: {
                detect_on: 'canvas',
                events: { onhover: { enable: true, mode: 'repulse' }, onclick: { enable: true, mode: 'push' }, resize: true }
            },
            retina_detect: true
        });

        // Toast Notification Logic
        function showToast() {
            const toast = document.getElementById('toast');
            if (toast) {
                toast.classList.add('show');
                setTimeout(() => {
                    toast.classList.remove('show');
                }, 3000);
            }
        }

        // Show toast for Pending users
        const isLoggedIn = <?php echo json_encode($isLoggedIn); ?>;
        const userStatus = '<?php echo $userStatus; ?>';
        if (isLoggedIn && userStatus === 'Pending') {
            showToast();
            setInterval(showToast, 30000);
        }

        // Scroll Animation
        const elements = document.querySelectorAll('.animate-on-scroll');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                }
            });
        }, { threshold: 0.1 });

        elements.forEach(element => observer.observe(element));
    </script>
</body>
</html>
<?php ob_end_flush(); ?>
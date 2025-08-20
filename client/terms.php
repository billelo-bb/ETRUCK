<?php
session_start();
session_regenerate_id(true);
require_once 'db_connection.php';

// Check if user is logged in
$isLoggedIn = isset($_SESSION['customer_id']);
if (!$isLoggedIn) {
    header("Location: login.php");
    exit();
}

  if ($isLoggedIn) {
    $customer_id = $_SESSION['customer_id'] ?? null;

    if ($customer_id) {
      
    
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

   
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms and Conditions - E-TRUCK</title>
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
    body {
        font-family: 'Poppins', sans-serif;
        background-color: #f3f4f6;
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


    .section-title {
        position: relative;
        display: inline-block;
        margin-bottom: 1rem;
    }

    .section-title::after {
        content: '';
        position: absolute;
        bottom: -4px;
        left: 0;
        width: 50%;
        height: 3px;
        background-color: #2563eb;
    }
    </style>
</head>
<body class="bg-gray-100 font-sans">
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


    <!-- Main Content -->
    <div class="container mx-auto px-4 py-16 mt-16">
        <!-- Hero Section -->
        <section class="text-center mb-12">
            <h1 class="text-4xl font-bold text-gray-800 mb-4">Terms and Conditions</h1>
            <p class="text-lg text-gray-600 max-w-2xl mx-auto">
                Welcome to E-TRUCK. By using our services, you agree to comply with and be bound by the following terms and conditions.
            </p>
        </section>

        <!-- Terms Sections -->
        <section class="mb-12">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-semibold text-gray-800 section-title">1. Introduction</h2>
                <p class="text-gray-600 mb-4">
                    These Terms and Conditions govern your use of the E-TRUCK platform and services. By accessing or using our website, you agree to these terms in full. If you do not agree, please do not use our services.
                </p>
            </div>
        </section>

        <section class="mb-12">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-semibold text-gray-800 section-title">2. Booking and Payment</h2>
                <p class="text-gray-600 mb-4">
                    All bookings must be made through the E-TRUCK platform. Full payment is required upon completion of the rental period, as outlined in your reservation details. Accepted payment methods include Credit Card, Bank Transfer, and Cash (where applicable).
                </p>
                <ul class="list-disc list-inside text-gray-600">
                    <li>Payments are non-refundable unless otherwise stated in our cancellation policy.</li>
                    <li>You are responsible for ensuring the accuracy of your booking details.</li>
                    <li>E-TRUCK reserves the right to decline or cancel bookings at its discretion.</li>
                </ul>
            </div>
        </section>

        <section class="mb-12">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-semibold text-gray-800 section-title">3. Renter Responsibilities</h2>
                <p class="text-gray-600 mb-4">
                    As a renter, you agree to:
                </p>
                <ul class="list-disc list-inside text-gray-600">
                    <li>Use the rented vehicle in accordance with all applicable laws and regulations.</li>
                    <li>Return the vehicle in the same condition as received, subject to normal wear and tear.</li>
                    <li>Report any issues or damages to the vehicle immediately via the platform.</li>
                    <li>Be liable for any damages caused by misuse or negligence.</li>
                </ul>
            </div>
        </section>

        <section class="mb-12">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-semibold text-gray-800 section-title">4. Cancellation Policy</h2>
                <p class="text-gray-600 mb-4">
                    Cancellations are permitted for reservations in 'Pending' or 'On Hold' status. To cancel a reservation:
                </p>
                <ul class="list-disc list-inside text-gray-600">
                    <li>Access the "My Reservations" page and select the cancellation option.</li>
                    <li>Cancellations are final and cannot be undone.</li>
                    <li>No cancellations are allowed for 'Confirmed', 'Active', or 'Completed' reservations.</li>
                </ul>
            </div>
        </section>

        <section class="mb-12">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-semibold text-gray-800 section-title">5. Governing Law</h2>
                <p class="text-gray-600 mb-4">
                    These terms are governed by the laws of [Your Country/Region]. Any disputes arising from the use of E-TRUCK services will be resolved in the courts of [Your Jurisdiction].
                </p>
            </div>
        </section>
    </div>

    <!-- JavaScript for Dropdown -->
    <script>
       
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
    </script>
</body>
</html>
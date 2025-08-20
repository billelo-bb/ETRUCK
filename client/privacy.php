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
    <title>Privacy Policy - E-TRUCK</title>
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
            <h1 class="text-4xl font-bold text-gray-800 mb-4">Privacy Policy</h1>
            <p class="text-lg text-gray-600 max-w-2xl mx-auto">
                At E-TRUCK, we are committed to protecting your privacy. This Privacy Policy explains how we collect, use, and safeguard your personal information.
            </p>
        </section>

        <!-- Privacy Policy Sections -->
        <section class="mb-12">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-semibold text-gray-800 section-title">1. Introduction</h2>
                <p class="text-gray-600 mb-4">
                    This Privacy Policy outlines how E-TRUCK collects, uses, stores, and protects your personal information when you use our platform and services. By using our services, you consent to the practices described in this policy.
                </p>
            </div>
        </section>

        <section class="mb-12">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-semibold text-gray-800 section-title">2. Information We Collect</h2>
                <p class="text-gray-600 mb-4">
                    We collect the following types of information:
                </p>
                <ul class="list-disc list-inside text-gray-600">
                    <li><strong>Personal Information:</strong> Name, email address, phone number, and payment details provided during registration or booking.</li>
                    <li><strong>Usage Data:</strong> Information about how you interact with our platform, such as browsing history, reservations, and reviews.</li>
                    <li><strong>Device Information:</strong> IP address, browser type, and device identifiers to enhance security and functionality.</li>
                </ul>
            </div>
        </section>

        <section class="mb-12">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-semibold text-gray-800 section-title">3. How We Use Your Information</h2>
                <p class="text-gray-600 mb-4">
                    We use your information to:
                </p>
                <ul class="list-disc list-inside text-gray-600">
                    <li>Process and manage your vehicle rental bookings.</li>
                    <li>Communicate with you regarding reservations, payments, and support requests.</li>
                    <li>Improve our platform by analyzing usage patterns and feedback.</li>
                    <li>Ensure the security of our services and prevent fraud.</li>
                </ul>
            </div>
        </section>

        <section class="mb-12">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-semibold text-gray-800 section-title">4. Sharing Your Information</h2>
                <p class="text-gray-600 mb-4">
                    We do not sell or rent your personal information. We may share your information with:
                </p>
                <ul class="list-disc list-inside text-gray-600">
                    <li><strong>Service Providers:</strong> Third-party vendors who assist with payment processing, hosting, or customer support.</li>
                    <li><strong>Legal Authorities:</strong> When required by law or to protect our rights and safety.</li>
                </ul>
            </div>
        </section>

        <section class="mb-12">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-semibold text-gray-800 section-title">5. Data Protection</h2>
                <p class="text-gray-600 mb-4">
                    We implement industry-standard security measures to protect your data, including:
                </p>
                <ul class="list-disc list-inside text-gray-600">
                    <li>Encryption of sensitive information during transmission.</li>
                    <li>Regular security audits and updates to our systems.</li>
                    <li>Access controls to limit data access to authorized personnel only.</li>
                </ul>
            </div>
        </section>

        <section class="mb-12">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-semibold text-gray-800 section-title">6. Your Rights</h2>
                <p class="text-gray-600 mb-4">
                    You have the right to:
                </p>
                <ul class="list-disc list-inside text-gray-600">
                    <li>Access and review the personal information we hold about you.</li>
                    <li>Request corrections to inaccurate or incomplete data.</li>
                    <li>Request deletion of your data, subject to legal obligations.</li>
                    <li>Contact us at [support email] to exercise these rights.</li>
                </ul>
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
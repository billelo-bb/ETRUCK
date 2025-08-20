<?php
ob_start();
session_start();

if (!isset($_SESSION['created'])) {
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}

$isLoggedIn = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;

if (!$isLoggedIn) {
    header('Location:login.php');
    exit();
}

require_once 'db_connection.php';

if ($isLoggedIn) {
    $customer_id = $_SESSION['customer_id'];
    $stmt = $pdo->prepare("SELECT status, driver_license_number, license_document, license_expiry_date FROM customers WHERE customer_id = ?");
    $stmt->execute([$customer_id]);
    $customer = $stmt->fetch();

    if ($customer['status'] === 'Blocked') {
        header("Location: blocked.php");
        exit();
    }
}
$newNotifications = 0;
if ($isLoggedIn && isset($customer_id)) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count
        FROM notifications n
        JOIN user_types ut ON n.notification_id = ut.notification_id
        WHERE ut.customer_id = :customer_id AND n.status = 'pending'
    ");
    $stmt->execute([':customer_id' => $customer_id]);
    $newNotifications = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-TRUCK | Vehicles</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <style>
    body {
        font-family: 'Poppins', sans-serif;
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

    .vehicle-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #f9fafb;
        border-radius: 0.5rem;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.24);
        overflow: hidden;
        transition: transform 0.3s ease, box-shadow 0.3s ease, opacity 0.3s ease;
    }
    .vehicle-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
    }
    .vehicle-card.hidden {
        opacity: 0;
        transform: translateY(10px);
    }
    .vehicle-image {
        width: 180px;
        height: 140px;
object-fit: contain; /* يضمن عرض الصورة بالكامل دون قص */
        border-radius: 1rem;
        margin-left: 10px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.63);
    }
    .vehicle-info {
        flex: 1;
        padding: 1rem;
        font-size: 0.875rem;
    }
    .vehicle-info h3 {
        font-size: 1.125rem;
        margin-bottom: 0.5rem;
    }
    .vehicle-info p {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 0.5rem;
    }
    .vehicle-price {
        padding: 1rem;
        text-align: right;
        font-weight: 600;
        font-size: 1rem;
        color: #1e40af;
    }
    .status-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.2rem 0.6rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 500;
        background: #10b981;
        color: white;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }
    .status-badge.unavailable {
        background: #ef4444;
    }
    .book-now-btn {
        font-size: 0.75rem;
        padding: 0.6rem 1.2rem;
    }
    .vehicles-section {
        padding-top: 140px !important;
        min-height: calc(100vh - 144px);
    }
    .filter-bar {
        position: fixed;
        top: 64px;
        left: 0;
        right: 0;
        background: #ffffff;
        border-top: 1px solid #e5e7eb;
        border-bottom: 1px solid #e5e7eb;
        z-index: 40;
        padding: 0.5rem 0;
    }
    .vehicle-type-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        width: 100px;
        height: 60px;
        border-radius: 0.5rem;
        font-size: 0.70rem;
        font-weight: 500;
        background: transparent;
        color: #4B5563;
        font-weight: bold;
        transition: transform 0.2s ease, color 0.2s ease;
    }
    .vehicle-type-btn:hover,
    .vehicle-type-btn.active {
        color: #000000;
        transform: scale(1.05);
    }
    .vehicle-type-btn img {
        width: 24px;
        height: 24px;
        margin-bottom: 0.25rem;
        filter: grayscale(50%);
        transition: filter 0.2s ease;
    }
    .vehicle-type-btn:hover img,
    .vehicle-type-btn.active img {
        filter: grayscale(0%);
    }
    .vehicle-grid.loading .vehicle-card {
        opacity: 0;
        transform: translateY(10px);
    }
    .floating-filter-btn {
        position: fixed;
        top: 77px;
        right: 7px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        width: 120px;
        height: 50px;
        border-radius: 25px;
        background: rgba(30, 64, 175, 0);
        color: rgb(32, 30, 30);
        font-size: 0.875rem;
        font-weight: 500;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.39);
        z-index: 40;
        transition: background 0.2s ease, transform 0.2s ease;
    }
    .floating-filter-btn:hover {
        background: rgba(30, 59, 138, 0.16);
        transform: scale(1.05);
    }
    .floating-filter-btn img {
        width: 20px;
        height: 20px;
    }
    .filter-modal-backdrop {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.3);
        backdrop-filter: blur(2px);
        z-index: 40;
    }
    .filter-modal {
        position: absolute;
        top: 100px;
        left: 50%;
        transform: translateX(-50%);
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 1.5rem !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.45);
        z-index: 50;
        max-width: 450px;
        width: 40% !important;
        max-height: calc(100vh - 164px);
        display: flex;
        flex-direction: column;
    }
    .filter-modal-header {
        position: sticky;
        top: 0;
        background: #ffffff;
        padding: 1rem;
        border-bottom: 1px solid #e5e7eb;
        text-align: center;
        z-index: 51;
        border-radius: 1.5rem !important;
    }
    .filter-modal-header h2 {
        font-size: 1.125rem;
        font-weight: 600;
        margin: 0;
        border-radius: 1.5rem !important;
    }
    .filter-modal-content {
        padding: 1.5rem;
        overflow-y: auto;
        flex: 1;
    }
    .filter-section {
        margin-bottom: 1.5rem;
    }
    .filter-section h3 {
        font-size: 0.75rem;
        font-weight: 500;
        margin-bottom: 0.75rem;
    }
    .wilaya-btn {
        display: inline-block;
        padding: 0.5rem 1rem;
        margin: 0.25rem;
        border: 1px solid #e5e7eb;
        border-radius: 0.25rem;
        font-size: 0.6875rem;
        background: #f9fafb;
        color: #4B5563;
        transition: background 0.2s ease, color 0.2s ease;
    }
    .wilaya-btn.active {
        background: #1e40af;
        color: #ffffff;
        border-color: #1e40af;
    }
    .filter-modal-content input[type="number"] {
        font-size: 0.75rem;
        width: 100%;
        padding: 0.5rem;
        border: 1px solid #e5e7eb;
        border-radius: 0.25rem;
    }
    .filter-actions {
        position: sticky;
        bottom: 0;
        background: #ffffff;
        padding: 1rem 1.5rem;
        border-top: 1px solid #e5e7eb;
        display: flex;
        border-radius: 1.5rem !important;
        justify-content: space-between;
        gap: 1rem;
    }
    .filter-actions button {
        flex: 1;
        padding: 0.75rem;
        border-radius: 0.5rem;
        font-size: 0.75rem;
        font-weight: 500;
        transition: background 0.2s ease, color 0.2s ease;
    }
    .clear-btn {
        border-radius: 1.5rem !important;
        background: #f3f4f6;
        color: #4B5563;
    }
    .clear-btn:hover {
        background: #e5e7eb;
    }
    .apply-btn {
        border-radius: 1.5rem !important;
        background: #1e40af;
        color: #ffffff;
    }
    .apply-btn:hover {
        background: #1e3a8a;
    }
    .vehicle-image-container {
        position: relative;
    }
    .favorite-btn {
        position: absolute;
        top: 10px;
        right: 10px;
        background: rgba(255, 255, 255, 0.8);
        border-radius: 50%;
        padding: 5px;
        cursor: pointer;
        z-index: 10;
        transition: transform 0.2s ease, background 0.2s ease;
    }
    .favorite-btn:hover {
        background: rgba(255, 255, 255, 1);
        transform: scale(1.1);
    }
    .favorite-btn svg {
        width: 20px;
        height: 20px;
        fill: none;
        stroke: #f59e0b;
        stroke-width: 2;
        transition: fill 0.3s ease;
    }
    .favorite-btn.favorited svg {
        fill: #f59e0b;
        animation: starPulse 0.3s ease-in-out;
    }
    @keyframes starPulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.2); }
        100% { transform: scale(1); }
    }
    #dropdown, #dropdown a {
        color: #1f2937 !important;
        z-index: 2000;
    }
    .notification-circle {
        position: fixed;
        bottom: 20px;
        right: 20px;
        width: 60px;
        height: 60px;
        background-color: #10b981;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 6px 12px rgba(0, 0, 0, 0.5);
        cursor: pointer;
        z-index: 1000;
        animation: pulse 2s infinite;
    }
    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.1); }
        100% { transform: scale(1); }
    }
    .heroo-image {
        position: absolute;
        bottom: 0;
        right: 0;
        height: 200px;
        opacity: 0.85;
        filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.3));
    }
    .toast {
        position: fixed;
        bottom: 25px;
        right: 90px;
        background-color: #ffffff;
        color: #10b981;
        padding: 12px 20px;
        border-radius: 8px;
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.51);
        display: none;
        z-index: 1001;
        max-width: 500px;
        font-size: 14px;
        font-family: 'Poppins', sans-serif;
        font-weight: 500;
    }
    .toast.show {
        display: block;
        animation: emergeFromCircle 0.5s ease forwards;
    }
    .toast.hide {
        animation: returnToCircle 0.5s ease forwards;
    }
    @keyframes emergeFromCircle {
        0% {
            transform: translateX(70px) scale(0.2);
            opacity: 0;
        }
        100% {
            transform: translateX(0) scale(1);
            opacity: 1;
        }
    }
    @keyframes returnToCircle {
        0% {
            transform: translateX(0) scale(1);
            opacity: 1;
        }
        100% {
            transform: translateX(70px) scale(0.2);
            opacity: 0;
        }
    }
    .floating-speed-rent-btn {
        position: fixed;
        top: 77px;
        left: 7px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        width: 140px;
        height: 50px;
        border-radius: 25px;
        background: linear-gradient(45deg, #ff6b6b, #4ecdc4);
        color: white;
        font-size: 0.875rem;
        font-weight: 500;
        box-shadow: 0 4px 12px rgba(255, 107, 107, 0.5);
        z-index: 40;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        animation: pulse 2s infinite;
    }
    .floating-speed-rent-btn:hover {
        transform: scale(1.05);
        box-shadow: 0 6px 16px rgba(255, 107, 107, 0.7);
        background: linear-gradient(45deg, #ff8787, #6be7df);
    }
    .floating-speed-rent-btn img {
        width: 40px;
        height: 40px;
    }
    .speed-rent-modal-backdrop {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.3);
        backdrop-filter: blur(2px);
        z-index: 40;
        display: none;
    }
    .speed-rent-modal-backdrop.show {
        display: block;
    }
    .speed-rent-modal {
        position: absolute;
        top: 100px;
        left: 50%;
        transform: translateX(-50%);
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 1.5rem;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.45);
        z-index: 50;
        width: 700px;
        max-height: calc(100vh - 164px);
        display: flex;
        flex-direction: column;
    }
    .speed-rent-modal-header {
        position: sticky;
        top: 0;
        background: #ffffff;
        padding: 1rem;
        border-bottom: 1px solid #e5e7eb;
        text-align: center;
        z-index: 51;
        border-radius: 1.5rem 1.5rem 0 0;
    }
    .speed-rent-modal-header h2 {
        font-size: 1.125rem;
        font-weight: 600;
        margin: 0;
    }
    .speed-rent-modal-content {
        padding: 1.5rem;
        overflow-y: auto;
        flex: 1;
        min-height: 300px;
    }
    .speed-rent-date-display {
        text-align: center;
        margin-bottom: 1rem;
        font-size: 1rem;
        font-weight: 500;
        color: #1e40af;
    }
    .speed-rent-calendar {
        display: flex;
        justify-content: space-between;
        margin-bottom: 1rem;
    }
    .speed-rent-calendar-month {
        width: 45%;
    }
    .flatpickr-calendar {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 0.5rem;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        width: 100% !important;
    }
    .flatpickr-day.selected,
    .flatpickr-day.startRange,
    .flatpickr-day.endRange,
    .flatpickr-day.selected:hover,
    .flatpickr-day.startRange:hover,
    .flatpickr-day.endRange:hover {
        background: #1e40af !important;
        border-color: #1e40af !important;
        color: #ffffff !important;
    }
    .flatpickr-day.inRange {
        background: #bfdbfe !important;
        border-color: #bfdbfe !important;
        color: #1e40af !important;
    }
    .flatpickr-day:hover {
        background: #e5e7eb;
    }
    .flatpickr-day.disabled {
        color: #d1d5db !important;
        cursor: not-allowed;
    }
    .speed-rent-actions {
        position: sticky;
        bottom: 0;
        background: #ffffff;
        padding: 1rem 1.5rem;
        border-top: 1px solid #e5e7eb;
        display: flex;
        border-radius: 0 0 1.5rem 1.5rem;
        justify-content: space-between;
        gap: 1rem;
    }
    .speed-rent-cancel-btn,
    .speed-rent-submit-btn {
        flex: 1;
        padding: 0.75rem;
        border-radius: 0.5rem;
        font-size: 0.75rem;
        font-weight: 500;
        transition: background 0.2s ease, color 0.2s ease;
    }
    .speed-rent-cancel-btn {
        background: #f3f4f6;
        color: #4B5563;
    }
    .speed-rent-cancel-btn:hover {
        background: #e5e7eb;
    }
    .speed-rent-submit-btn {
        background: #1e40af;
        color: #ffffff;
    }
    .speed-rent-submit-btn:hover {
        background: #1e3a8a;
    }
    .toast.error {
        background-color: #fef2f2;
        color: #dc2626;
    }
    .toast.success {
        background-color: #ecfdf5;
        color: #10b981;
    }
    .toast.info {
        background-color: #eff6ff;
        color: #1e40af;
    }
    </style>
</head>
<body class="bg-gray-50">
  <nav id="site-navbar" class="fixed w-full top-0 z-50 shadow-lg transition-transform duration-500">
        <div class="container mx-auto px-4 py-2 flex justify-between items-center">
            <!-- Logo -->
            <div class="flex items-center">
                <div class="logo" style="width: 60px; height: 50px;"></div>
            </div>
            <!-- Menu Items -->
            <div class="hidden md:flex space-x-4 text-base">
                <a href="index.php" class="hover:text-blue-200 transition-colors duration-300">Home</a>
                <a href="index.php#vehicles" class="hover:text-blue-200 transition-colors duration-300">Vehicles</a>
                <a href="index.php#about" class="hover:text-blue-200 transition-colors duration-300">About</a>
                <a href="reservations.php" class="hover:text-blue-200 active-nav">My Reservations</a>
                <a href="favorites.php" class="hover:text-blue-200">Favorites</a>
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
    <div class="filter-bar">
        <div class="container mx-auto px-4">
            <div class="flex justify-center flex-wrap gap-4">
                <button class="vehicle-type-btn active" data-type="">All</button>
                <button class="vehicle-type-btn" data-type="Utility Vehicle">
                    <img src="../img/icons/van.png" alt="Utility Vehicle">Utility Vehicles
                </button>
                <button class="vehicle-type-btn" data-type="Pickup">
                    <img src="../img/icons/pickup.png" alt="Pickup">Pickups
                </button>
                <button class="vehicle-type-btn" data-type="Medium Truck">
                    <img src="../img/icons/medium-truck.png" alt="Medium Truck">Medium Trucks
                </button>
                <button class="vehicle-type-btn" data-type="Bus">
                    <img src="../img/icons/bus.png" alt="Bus">Buses
                </button>
                <button class="vehicle-type-btn" data-type="Refrigerated Vehicle">
                    <img src="../img/icons/refrigerated.png" alt="Refrigerated Vehicle">Refrigerated Vehicles
                </button>
                <button class="vehicle-type-btn" data-type="Heavy Duty Vehicle">
                    <img src="../img/icons/construction.png" alt="Heavy Duty Vehicle">Heavy Duty Vehicles
                </button>
                <button class="vehicle-type-btn" data-type="Agricultural Vehicle">
                    <img src="../img/icons/agricultural.png" alt="Agricultural Vehicle">Agricultural Vehicles
                </button>
            </div>
        </div>
    </div>

    <button class="floating-speed-rent-btn" id="floating-speed-rent-btn">
        <img src="../img/icons/lightning.png" alt="Speed Rent">Speed Rent
    </button>

    <button class="floating-filter-btn" id="floating-filter-btn">
        <img src="../img/icons/filter.png" alt="Filter">Filter
    </button>

    <div id="speed-rent-modal-backdrop" class="speed-rent-modal-backdrop">
        <div id="speed-rent-modal" class="speed-rent-modal">
            <div class="speed-rent-modal-header">
                <h2>Speed Rent</h2>
            </div>
            <div class="speed-rent-modal-content">
                <div class="speed-rent-date-display" id="date-display">
                    Select a date range
                </div>
                <div class="speed-rent-calendar">
                    <div class="speed-rent-calendar-month">
                        <input type="text" id="flatpickr-current" class="hidden">
                    </div>
                    <div class="speed-rent-calendar-month">
                        <input type="text" id="flatpickr-next" class="hidden">
                    </div>
                </div>
            </div>
            <div class="speed-rent-actions">
                <button class="speed-rent-cancel-btn" id="speed-rent-cancel-btn">Cancel</button>
                <button class="speed-rent-submit-btn" id="speed-rent-submit-btn">Show Vehicles</button>
            </div>
        </div>
    </div>

    <div id="filter-modal-backdrop" class="filter-modal-backdrop hidden">
        <div id="filter-modal" class="filter-modal">
            <div class="filter-modal-header">
                <h2>Filters</h2>
            </div>
            <div class="filter-modal-content">
                <div class="filter-section">
                    <h3>Max Price (DA/day)</h3>
                    <input type="number" id="max-price" class="w-full p-2 border border-gray-300 rounded" placeholder="Enter max price">
                </div>
                <div class="filter-section">
                    <h3>Location</h3>
                    <div id="wilaya-buttons">
                        <button class="wilaya-btn" data-wilaya="All">All</button>
                        <button class="wilaya-btn" data-wilaya="Mascara">Mascara</button>
                        <button class="wilaya-btn" data-wilaya="Oran">Oran</button>
                        <button class="wilaya-btn" data-wilaya="Sidi Bel Abbes">Sidi Bel Abbes</button>
                    </div>
                </div>
                <div class="filter-section">
                    <h3>Weight (kg)</h3>
                    <input type="number" id="max-weight" class="w-full p-2 border border-gray-300 rounded" placeholder="Enter max weight">
                </div>
            </div>
            <div class="filter-actions">
                <button class="clear-btn" id="clear-filters">Clear</button>
                <button class="apply-btn" id="apply-filters">Show <span id="vehicle-count">0</span> vehicles</button>
            </div>
        </div>
    </div>

    <section id="vehicles" class="vehicles-section py-8 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="vehicle-grid grid grid-cols-1 md:grid-cols-2 gap-4 mt-6">
            </div>
        </div>
    </section>

    <div id="login-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white arouded-lg p-6 max-w-sm w-full text-center">
            <h3 class="text-xl font-semibold mb-4">You must log in</h3>
            <p class="text-gray-600 mb-6">Please log in to book a vehicle.</p>
            <a href="client/login.php" class="bg-blue-600 text-white px-6 py-3 rounded-full font-semibold hover:bg-blue-700">Log In Now</a>
            <button id="close-modal-btn" class="mt-4 text-gray-600 hover:text-gray-800">Close</button>
        </div>
    </div>

    <div id="pending-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg p-6 max-w-sm w-full text-center relative">
            <h3 class="text-xl font-semibold mb-4" id="pending-modal-title"></h3>
            <p class="text-gray-600 mb-6" id="pending-modal-message"></p>
            <a href="profile.php" id="complete-profile-btn" class="bg-blue-600 text-white px-6 py-3 rounded-full font-semibold hover:bg-blue-700 hidden">Complete Your Profile</a>
            <button id="close-pending-modal-btn" class="mt-4 text-gray-600 hover:text-gray-800">Close</button>
        </div>
    </div>

    <div id="favorite-not-allowed-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg p-6 max-w-sm w-full text-center">
            <h3 class="text-xl font-semibold mb-4">Activated Account Required</h3>
            <p class="text-gray-600 mb-6">You must have an activated account to add vehicles to favorites.</p>
            <button id="close-favorite-modal-btn" class="mt-4 text-gray-600 hover:text-gray-800">Close</button>
        </div>
    </div>

    <?php if ($isLoggedIn && $customer['status'] === 'Pending'): ?>
        <div class="notification-circle" onclick="showToast()">
            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
        </div>
        <div id="toast" class="toast">
            <?php if (!empty($customer['driver_license_number']) && !empty($customer['license_document']) && !empty($customer['license_expiry_date'])): ?>
                Browse now and rent once your account is activated!
            <?php else: ?>
                Complete your <a href="profile.php" style="text-decoration: underline; color: #10b981;">profile</a> to activate your account and start renting!
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <script>
        const isLoggedIn = <?php echo json_encode($isLoggedIn); ?>;
        const customerStatus = <?php echo $isLoggedIn ? json_encode($customer['status']) : json_encode(null); ?>;
        const isProfileComplete = <?php 
            echo $isLoggedIn ? json_encode(
                !empty($customer['driver_license_number']) && 
                !empty($customer['license_document']) && 
                !empty($customer['license_expiry_date'])
            ) : json_encode(false); 
        ?>;

      document.getElementById('menu-toggle').addEventListener('click', () => {
    document.getElementById('dropdown').classList.toggle('active');
});

document.addEventListener('click', (e) => {
    const dropdown = document.getElementById('dropdown');
    const menuToggle = document.getElementById('menu-toggle');
    if (!dropdown.contains(e.target) && !menuToggle.contains(e.target)) {
        dropdown.classList.remove('active');
    }
});

        document.getElementById('close-modal-btn').addEventListener('click', () => {
            document.getElementById('login-modal').classList.add('hidden');
        });

        document.getElementById('close-pending-modal-btn').addEventListener('click', () => {
            document.getElementById('pending-modal').classList.add('hidden');
        });

        document.getElementById('pending-modal').addEventListener('click', (e) => {
            if (e.target === document.getElementById('pending-modal')) {
                document.getElementById('pending-modal').classList.add('hidden');
            }
        });

        document.getElementById('close-favorite-modal-btn').addEventListener('click', () => {
            document.getElementById('favorite-not-allowed-modal').classList.add('hidden');
        });

        const filterBtn = document.getElementById('floating-filter-btn');
        const filterModalBackdrop = document.getElementById('filter-modal-backdrop');
        const filterModal = document.getElementById('filter-modal');
        const clearFiltersBtn = document.getElementById('clear-filters');
        const applyFiltersBtn = document.getElementById('apply-filters');
        const vehicleCountSpan = document.getElementById('vehicle-count');

        filterBtn.addEventListener('click', () => {
            filterModalBackdrop.classList.toggle('hidden');
        });

        filterModalBackdrop.addEventListener('click', (e) => {
            if (e.target === filterModalBackdrop) {
                filterModalBackdrop.classList.add('hidden');
            }
        });

        const speedRentBtn = document.getElementById('floating-speed-rent-btn');
        const speedRentModalBackdrop = document.getElementById('speed-rent-modal-backdrop');
        const speedRentModal = document.getElementById('speed-rent-modal');
        const speedRentCancelBtn = document.getElementById('speed-rent-cancel-btn');
        const speedRentSubmitBtn = document.getElementById('speed-rent-submit-btn');
        const dateDisplay = document.getElementById('date-display');
        let selectedStartDate = null;
        let selectedEndDate = null;

        const currentMonth = new Date();
        const flatpickrCurrent = flatpickr("#flatpickr-current", {
            mode: "range",
            dateFormat: "d/m/Y",
            minDate: "today",
            inline: true,
            defaultDate: [
                new Date(currentMonth.getFullYear(), currentMonth.getMonth(), currentMonth.getDate() + 1),
                new Date(currentMonth.getFullYear(), currentMonth.getMonth(), currentMonth.getDate() + 5)
            ],
            monthSelectorType: "static",
            defaultMonth: currentMonth,
            locale: {
                firstDayOfWeek: 1,
                weekdays: {
                    shorthand: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
                    longhand: ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']
                },
                months: {
                    shorthand: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                    longhand: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']
                }
            },
            onChange: function(selectedDates) {
                handleDateSelection(selectedDates);
            },
            onMonthChange: function(selectedDates, dateStr, instance) {
                instance.setDate(selectedDates, false);
            }
        });

        const nextMonth = new Date(currentMonth.getFullYear(), currentMonth.getMonth() + 1, 1);
        const flatpickrNext = flatpickr("#flatpickr-next", {
            mode: "range",
            dateFormat: "d/m/Y",
            minDate: nextMonth,
            inline: true,
            defaultDate: [
                new Date(nextMonth.getFullYear(), nextMonth.getMonth(), 1),
                new Date(nextMonth.getFullYear(), nextMonth.getMonth(), 5)
            ],
            monthSelectorType: "static",
            defaultMonth: nextMonth,
            locale: {
                firstDayOfWeek: 1,
                weekdays: {
                    shorthand: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
                    longhand: ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']
                },
                months: {
                    shorthand: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                    longhand: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']
                }
            },
            onChange: function(selectedDates) {
                handleDateSelection(selectedDates);
            },
            onMonthChange: function(selectedDates, dateStr, instance) {
                instance.setDate(selectedDates, false);
            }
        });

        function handleDateSelection(selectedDates) {
            if (selectedDates.length === 2) {
                selectedStartDate = selectedDates[0];
                selectedEndDate = selectedDates[1];
                if (selectedStartDate > selectedEndDate) {
                    [selectedStartDate, selectedEndDate] = [selectedEndDate, selectedStartDate];
                }
                flatpickrCurrent.setDate([selectedStartDate, selectedEndDate], false);
                flatpickrNext.setDate([selectedStartDate, selectedEndDate], false);
                updateDateDisplay();
            } else if (selectedDates.length === 1) {
                selectedStartDate = selectedDates[0];
                selectedEndDate = null;
                flatpickrCurrent.setDate([selectedStartDate], false);
                flatpickrNext.setDate([selectedStartDate], false);
                updateDateDisplay();
            }
        }

        function updateDateDisplay() {
            if (selectedStartDate && selectedEndDate) {
                const daysDiff = Math.round((selectedEndDate - selectedStartDate) / (1000 * 60 * 60 * 24)) + 1;
                const startStr = selectedStartDate.toLocaleDateString('en-GB').split('/').reverse().join('/');
                const endStr = selectedEndDate.toLocaleDateString('en-GB').split('/').reverse().join('/');
                dateDisplay.innerHTML = `${daysDiff} days<br>${startStr} to ${endStr}`;
            } else if (selectedStartDate) {
                const startStr = selectedStartDate.toLocaleDateString('en-GB').split('/').reverse().join('/');
                dateDisplay.innerHTML = `1 day<br>${startStr} to ${startStr}`;
            } else {
                dateDisplay.innerHTML = `Select a date range`;
            }
        }

        function setDefaultDates() {
            const today = new Date();
            selectedStartDate = new Date(today.setDate(today.getDate() + 1));
            selectedEndDate = new Date(selectedStartDate);
            selectedEndDate.setDate(selectedStartDate.getDate() + 4);
            flatpickrCurrent.setDate([selectedStartDate, selectedEndDate], false);
            flatpickrNext.setDate([selectedStartDate, selectedEndDate], false);
            updateDateDisplay();
        }

        speedRentBtn.addEventListener('click', () => {
            speedRentModalBackdrop.classList.add('show');
            setDefaultDates();
        });

        speedRentCancelBtn.addEventListener('click', () => {
            speedRentModalBackdrop.classList.remove('show');
            selectedStartDate = null;
            selectedEndDate = null;
            flatpickrCurrent.clear();
            flatpickrNext.clear();
            dateDisplay.innerHTML = `Select a date range`;
        });

        speedRentModalBackdrop.addEventListener('click', (e) => {
            if (e.target === speedRentModalBackdrop) {
                speedRentModalBackdrop.classList.remove('show');
                selectedStartDate = null;
                selectedEndDate = null;
                flatpickrCurrent.clear();
                flatpickrNext.clear();
                dateDisplay.innerHTML = `Select a date range`;
            }
        });

        speedRentSubmitBtn.addEventListener('click', () => {
            if (selectedStartDate && selectedEndDate) {
                const startDateStr = selectedStartDate.toISOString().split('T')[0];
                const endDateStr = selectedEndDate.toISOString().split('T')[0];
                fetchAvailableVehicles(startDateStr, endDateStr);
                speedRentModalBackdrop.classList.remove('show');
                selectedStartDate = null;
                selectedEndDate = null;
                flatpickrCurrent.clear();
                flatpickrNext.clear();
                dateDisplay.innerHTML = `Select a date range`;
            } else {
                showToast('Please select a valid date range.', 'error');
            }
        });

        function showToast(message, type = 'info') {
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.innerHTML = message;
            document.body.appendChild(toast);
            setTimeout(() => {
                toast.classList.add('show');
                setTimeout(() => {
                    toast.classList.remove('show');
                    toast.classList.add('hide');
                    setTimeout(() => {
                        toast.remove();
                    }, 500);
                }, 3000);
            }, 100);
        }

        function fetchAvailableVehicles(startDate, endDate) {
            const vehicleGrid = document.querySelector('.vehicle-grid');
            vehicleGrid.classList.add('loading');
            
            const maxPrice = document.getElementById('max-price').value;
            const maxWeight = document.getElementById('max-weight').value;
            const selectedWilayas = Array.from(document.querySelectorAll('.wilaya-btn.active'))
                .map(btn => btn.dataset.wilaya)
                .filter(wilaya => wilaya !== 'All');
            const type = document.querySelector('.vehicle-type-btn.active')?.dataset.type || '';

            const params = new URLSearchParams({
                start_date: startDate,
                end_date: endDate
            });
            if (type) params.append('type', type);
            if (maxPrice) params.append('max_price', maxPrice);
            if (maxWeight) params.append('max_weight', maxWeight);
            if (selectedWilayas.length > 0) params.append('wilayas', selectedWilayas.join(','));

            fetch(`fetch_vehicles_by_date.php?${params.toString()}`)
                .then(response => response.json())
                .then(data => {
                    vehicleGrid.innerHTML = '';
                    if (data.error) {
                        showToast(data.error, 'error');
                        vehicleGrid.innerHTML = '<p class="text-center text-red-600 col-span-2">Error loading vehicles.</p>';
                    } else if (!Array.isArray(data.vehicles) || data.vehicles.length === 0) {
                        let message = data.message || 'No vehicles available for the selected dates.';
                        if (data.suggestion) {
                            message += `<br>${data.suggestion}`;
                        }
                        vehicleGrid.innerHTML = `<p class="text-center text-gray-600 col-span-2">${message}</p>`;
                        showToast(message, 'info');
                    } else {
                        data.vehicles.forEach(vehicle => {
                            if (!vehicle.daily_rate || isNaN(parseFloat(vehicle.daily_rate))) {
                                return;
                            }
                            let bookButton = '';
                            if (!isLoggedIn) {
                                bookButton = `<button onclick="document.getElementById('login-modal').classList.remove('hidden')" class="mt-1 inline-block bg-blue-600 text-white rounded-full hover:bg-blue-700 book-now-btn">Book Now</button>`;
                            } else if (customerStatus === 'Pending') {
                                bookButton = `<button onclick="showPendingModal(${vehicle.vehicle_id})" class="mt-1 inline-block bg-blue-600 text-white rounded-full hover:bg-blue-700 book-now-btn">Book Now</button>`;
                            } else {
                                bookButton = `<a href="booknow.php?vehicle_id=${vehicle.vehicle_id}&start_date=${startDate}&end_date=${endDate}" class="mt-1 inline-block bg-blue-600 text-white rounded-full hover:bg-blue-700 book-now-btn">Book Now</a>`;
                            }

                            vehicleGrid.innerHTML += `
                                <div class="vehicle-card animate-on-scroll">
                                    <div class="vehicle-image-container">
<img src="${vehicle.image}" alt="${vehicle.brand} ${vehicle.model}" class="vehicle-image">                                        <button class="favorite-btn ${vehicle.is_favorited ? 'favorited' : ''}" data-vehicle-id="${vehicle.vehicle_id}" onclick="toggleFavorite(${vehicle.vehicle_id}, this)">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.563.563 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"/>
                                            </svg>
                                        </button>
                                    </div>
                                    <div class="vehicle-info">
                                        <h3 class="text-gray-800">${vehicle.brand} ${vehicle.model}</h3>
                                        <p>
                                            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                            </svg>
                                            <span>Type: ${vehicle.type}</span>
                                        </p>
                                        <p>
                                            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                                            </svg>
                                            <span>${vehicle.description}</span>
                                        </p>
                                        <p>
                                            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                            </svg>
                                            <span>Weight: ${vehicle.weight ? parseFloat(vehicle.weight).toFixed(2) + ' kg' : 'N/A'}</span>
                                        </p>
                                        <p>
                                            <span class="status-badge ${vehicle.status.toLowerCase() === 'unavailable' ? 'unavailable' : ''}">
                                                Status: ${vehicle.status}
                                            </span>
                                        </p>
                                        ${bookButton}
                                    </div>
                                    <div class="vehicle-price">
                                        ${parseFloat(vehicle.daily_rate).toFixed(2)} DA/day
                                    </div>
                                </div>`;
                        });
                        showToast('Vehicles loaded successfully!', 'success');
                    }
                    vehicleGrid.classList.remove('loading');
                    observeCards();
                })
                .catch(error => {
                    console.error('Error:', error);
                    vehicleGrid.innerHTML = '<p class="text-center text-red-600 col-span-2">Error loading vehicles.</p>';
                    vehicleGrid.classList.remove('loading');
                    showToast('Failed to load vehicles. Please try again.', 'error');
                });
        }

        const wilayaButtons = document.querySelectorAll('.wilaya-btn');
        wilayaButtons.forEach(button => {
            button.addEventListener('click', () => {
                if (button.dataset.wilaya === 'All') {
                    wilayaButtons.forEach(btn => btn.classList.toggle('active', btn.dataset.wilaya === 'All'));
                } else {
                    button.classList.toggle('active');
                    if (document.querySelector('.wilaya-btn[data-wilaya="All"]').classList.contains('active')) {
                        document.querySelector('.wilaya-btn[data-wilaya="All"]').classList.remove('active');
                    }
                }
                updateVehicleCount();
            });
        });

        const maxPriceInput = document.getElementById('max-price');
        const maxWeightInput = document.getElementById('max-weight');
        maxPriceInput.addEventListener('input', updateVehicleCount);
        maxWeightInput.addEventListener('input', updateVehicleCount);

        clearFiltersBtn.addEventListener('click', () => {
            maxPriceInput.value = '';
            maxWeightInput.value = '';
            wilayaButtons.forEach(btn => btn.classList.remove('active'));
            vehicleCountSpan.textContent = '0';
            updateVehicleCount();
        });

        applyFiltersBtn.addEventListener('click', () => {
            const maxPrice = maxPriceInput.value;
            const maxWeight = maxWeightInput.value;
            const selectedWilayas = Array.from(wilayaButtons)
                .filter(btn => btn.classList.contains('active'))
                .map(btn => btn.dataset.wilaya);
            const type = document.querySelector('.vehicle-type-btn.active')?.dataset.type || '';

            const params = new URLSearchParams();
            if (type) params.append('type', type);
            if (maxPrice) params.append('max_price', maxPrice);
            if (maxWeight) params.append('max_weight', maxWeight);
            if (selectedWilayas.length > 0 && !selectedWilayas.includes('All')) {
                params.append('wilayas', selectedWilayas.join(','));
            }

            const vehicleGrid = document.querySelector('.vehicle-grid');
            vehicleGrid.classList.add('loading');

            fetch(`fetch_vehicles.php?${params.toString()}`)
                .then(response => response.json())
                .then(data => {
                    vehicleGrid.innerHTML = '';
                    if (!Array.isArray(data) || data.length === 0) {
                        vehicleGrid.innerHTML = '<p class="text-center text-gray-600 col-span-2">No vehicles available at the moment.</p>';
                    } else {
                        data.forEach(vehicle => {
                            if (!vehicle.daily_rate || isNaN(parseFloat(vehicle.daily_rate))) {
                                return;
                            }
                            let bookButton = '';
                            if (!isLoggedIn) {
                                bookButton = `<button onclick="document.getElementById('login-modal').classList.remove('hidden')" class="mt-1 inline-block bg-blue-600 text-white rounded-full hover:bg-blue-700 book-now-btn">Book Now</button>`;
                            } else if (customerStatus === 'Pending') {
                                bookButton = `<button onclick="showPendingModal(${vehicle.vehicle_id})" class="mt-1 inline-block bg-blue-600 text-white rounded-full hover:bg-blue-700 book-now-btn">Book Now</button>`;
                            } else {
                                bookButton = `<a href="booknow.php?vehicle_id=${vehicle.vehicle_id}" class="mt-1 inline-block bg-blue-600 text-white rounded-full hover:bg-blue-700 book-now-btn">Book Now</a>`;
                            }

                            vehicleGrid.innerHTML += `
                                <div class="vehicle-card animate-on-scroll">
                                    <div class="vehicle-image-container">
                                      <img src="${vehicle.image}" alt="${vehicle.brand} ${vehicle.model}" class="vehicle-image">
                                        <button class="favorite-btn ${vehicle.is_favorited ? 'favorited' : ''}" data-vehicle-id="${vehicle.vehicle_id}" onclick="toggleFavorite(${vehicle.vehicle_id}, this)">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.563.563 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"/>
                                            </svg>
                                        </button>
                                    </div>
                                    <div class="vehicle-info">
                                        <h3 class="text-gray-800">${vehicle.brand} ${vehicle.model}</h3>
                                        <p>
                                            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                            </svg>
                                            <span>Type: ${vehicle.type}</span>
                                        </p>
                                        <p>
                                            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                                            </svg>
                                            <span>${vehicle.description}</span>
                                        </p>
                                        <p>
                                            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                            </svg>
                                            <span>Weight: ${vehicle.weight ? vehicle.weight.toFixed(2) + ' kg' : 'N/A'}</span>
                                        </p>
                                        <p>
                                            <span class="status-badge ${vehicle.status.toLowerCase() === 'unavailable' ? 'unavailable' : ''}">
                                                Status: ${vehicle.status}
                                            </span>
                                        </p>
                                        ${bookButton}
                                    </div>
                                    <div class="vehicle-price">
                                        ${parseFloat(vehicle.daily_rate).toFixed(2)} DA/day
                                    </div>
                                </div>`;
                        });
                    }
                    vehicleGrid.classList.remove('loading');
                    observeCards();
                    filterModalBackdrop.classList.add('hidden');
                })
                .catch(error => {
                    console.error('Error:', error);
                    vehicleGrid.innerHTML = '<p class="text-center text-red-600 col-span-2">Error loading vehicles.</p>';
                    vehicleGrid.classList.remove('loading');
                });
        });

        function updateVehicleCount() {
            const maxPrice = maxPriceInput.value;
            const maxWeight = maxWeightInput.value;
            const selectedWilayas = Array.from(wilayaButtons)
                .filter(btn => btn.classList.contains('active'))
                .map(btn => btn.dataset.wilaya);
            const type = document.querySelector('.vehicle-type-btn.active')?.dataset.type || '';

            const params = new URLSearchParams();
            if (type) params.append('type', type);
            if (maxPrice) params.append('max_price', maxPrice);
            if (maxWeight) params.append('max_weight', maxWeight);
            if (selectedWilayas.length > 0 && !selectedWilayas.includes('All')) {
                params.append('wilayas', selectedWilayas.join(','));
            }

            fetch(`fetch_vehicles.php?${params.toString()}`)
                .then(response => response.json())
                .then(data => {
                    vehicleCountSpan.textContent = Array.isArray(data) ? data.length : 0;
                })
                .catch(error => {
                    console.error('Error:', error);
                    vehicleCountSpan.textContent = '0';
                });
        }

        document.addEventListener('DOMContentLoaded', () => {
            const typeButtons = document.querySelectorAll('.vehicle-type-btn');
            const vehicleGrid = document.querySelector('.vehicle-grid');

            typeButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const type = button.dataset.type;

                    typeButtons.forEach(btn => btn.classList.remove('active'));
                    button.classList.add('active');

                    vehicleGrid.classList.add('loading');

                    fetch(`fetch_vehicles.php?type=${encodeURIComponent(type)}`)
                        .then(response => response.json())
                        .then(data => {
                            vehicleGrid.innerHTML = '';
                            if (!Array.isArray(data) || data.length === 0) {
                                vehicleGrid.innerHTML = '<p class="text-center text-gray-600 col-span-2">No vehicles available at the moment.</p>';
                            } else {
                                data.forEach(vehicle => {
                                    if (!vehicle.daily_rate || isNaN(parseFloat(vehicle.daily_rate))) {
                                        return;
                                    }
                                    let bookButton = '';
                                    if (!isLoggedIn) {
                                        bookButton = `<button onclick="document.getElementById('login-modal').classList.remove('hidden')" class="mt-1 inline-block bg-blue-600 text-white rounded-full hover:bg-blue-700 book-now-btn">Book Now</button>`;
                                    } else if (customerStatus === 'Pending') {
                                        bookButton = `<button onclick="showPendingModal(${vehicle.vehicle_id})" class="mt-1 inline-block bg-blue-600 text-white rounded-full hover:bg-blue-700 book-now-btn">Book Now</button>`;
                                    } else {
                                        bookButton = `<a href="booknow.php?vehicle_id=${vehicle.vehicle_id}" class="mt-1 inline-block bg-blue-600 text-white rounded-full hover:bg-blue-700 book-now-btn">Book Now</a>`;
                                    }

                                    vehicleGrid.innerHTML += `
                                        <div class="vehicle-card animate-on-scroll">
                                            <div class="vehicle-image-container">
<img src="${vehicle.image}" alt="${vehicle.brand} ${vehicle.model}" class="vehicle-image">
                                                <button class="favorite-btn ${vehicle.is_favorited ? 'favorited' : ''}" data-vehicle-id="${vehicle.vehicle_id}" onclick="toggleFavorite(${vehicle.vehicle_id}, this)">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.563.563 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"/>
                                                    </svg>
                                                </button>
                                            </div>
                                            <div class="vehicle-info">
                                                <h3 class="text-gray-800">${vehicle.brand} ${vehicle.model}</h3>
                                                <p>
                                                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                    </svg>
                                                    <span>Type: ${vehicle.type}</span>
                                                </p>
                                                <p>
                                                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                                                    </svg>
                                                    <span>${vehicle.description}</span>
                                                </p>
                                                <p>
                                                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                                    </svg>
                                                    <span>Weight: ${vehicle.weight ? vehicle.weight.toFixed(2) + ' kg' : 'N/A'}</span>
                                                </p>
                                                <p>
                                                    <span class="status-badge ${vehicle.status.toLowerCase() === 'unavailable' ? 'unavailable' : ''}">
                                                        Status: ${vehicle.status}
                                                    </span>
                                                </p>
                                                ${bookButton}
                                            </div>
                                            <div class="vehicle-price">
                                                ${parseFloat(vehicle.daily_rate).toFixed(2)} DA/day
                                            </div>
                                        </div>`;
                                });
                            }
                            vehicleGrid.classList.remove('loading');
                            observeCards();
                            updateVehicleCount();
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            vehicleGrid.innerHTML = '<p class="text-center text-red-600 col-span-2">Error loading vehicles.</p>';
                            vehicleGrid.classList.remove('loading');
                        });
                });
            });

            document.querySelector('.vehicle-type-btn.active').click();
        });

        function observeCards() {
            const cards = document.querySelectorAll('.animate-on-scroll');
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('visible');
                    }
                });
            }, { threshold: 0.1 });
            cards.forEach(card => observer.observe(card));
        }

        function showPendingModal(vehicleId) {
            const modal = document.getElementById('pending-modal');
            const title = document.getElementById('pending-modal-title');
            const message = document.getElementById('pending-modal-message');
            const completeProfileBtn = document.getElementById('complete-profile-btn');

            if (isProfileComplete) {
                title.textContent = 'Account Pending Activation';
                message.textContent = 'Your account is pending activation. Please wait until it is activated to book a vehicle.';
                completeProfileBtn.classList.add('hidden');
            } else {
                title.textContent = 'Complete Your Profile';
                message.textContent = 'Please complete your profile by adding your driver’s license details and wait for account activation to book a vehicle.';
                completeProfileBtn.classList.remove('hidden');
            }

            modal.classList.remove('hidden');
        }

        function toggleFavorite(vehicleId, button) {
            if (!isLoggedIn || customerStatus !== 'Accepted') {
                document.getElementById('favorite-not-allowed-modal').classList.remove('hidden');
                return;
            }

            fetch('toggle_favorite.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `vehicle_id=${vehicleId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    button.classList.toggle('favorited');
                } else {
                    console.error('Error:', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }
    </script>
</body>
</html>
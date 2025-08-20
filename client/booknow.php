<?php

session_start();
require_once 'db_connection.php';

// Check if user is logged in
$isLoggedIn = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;

if (!$isLoggedIn) {
    header('Location:login.php');
    exit();
}

// Fetch customer status
$customer_id = $_SESSION['customer_id'];
$stmt = $pdo->prepare("SELECT status FROM customers WHERE customer_id = ?");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();
if ($customer['status'] !== 'Accepted') {
    header("Location: vehicles.php");
    exit();
}

// Fetch vehicle details
$vehicle_id = isset($_GET['vehicle_id']) ? (int)$_GET['vehicle_id'] : 0;
$stmt = $pdo->prepare("
    SELECT v.*, 
           EXISTS (SELECT 1 FROM favorites f WHERE f.vehicle_id = v.vehicle_id AND f.customer_id = ?) AS is_favorited
    FROM vehicles v 
    WHERE v.vehicle_id = ?
");
$stmt->execute([$customer_id, $vehicle_id]);
$vehicle = $stmt->fetch();
if (!$vehicle) {
    header("Location: vehicles.php");
    exit();
}

// Fetch vehicle images
$stmt = $pdo->prepare("
    SELECT image, is_primary 
    FROM vehicle_images 
    WHERE vehicle_id = ?
    ORDER BY is_primary DESC, image_id ASC
");
$stmt->execute([$vehicle_id]);
$images = $stmt->fetchAll();
$primary_image = null;
$additional_images = [];

foreach ($images as $image) {
    if ($image['is_primary']) {
        $primary_image = $image['image'];
    } else {
        $additional_images[] = $image['image'];
    }
}

// Fallback to vehicle table's image if no primary image found
if (!$primary_image && !empty($vehicle['image'])) {
    $primary_image = $vehicle['image'];
}

// Redirect if no primary image exists



// Fetch reviews
$stmt = $pdo->prepare("
    SELECT r.rating, r.comment, r.review_date, c.first_name, c.last_name
    FROM reviews r
    JOIN customers c ON r.customer_id = c.customer_id
    JOIN rentals rt ON r.rental_id = rt.rental_id
    WHERE rt.vehicle_id = ?
    ORDER BY r.review_date DESC
");
$stmt->execute([$vehicle_id]);
$reviews = $stmt->fetchAll();
$average_rating = count($reviews) > 0 ? array_sum(array_column($reviews, 'rating')) / count($reviews) : 0;

// Fetch booked dates for the vehicle
$booked_dates = [];
try {
    $stmt = $pdo->prepare("
        SELECT start_date, end_date 
        FROM rentals 
        WHERE vehicle_id = ? 
        AND status NOT IN ('Cancelled', 'Completed')
    ");
    $stmt->execute([$vehicle_id]);
    $bookings = $stmt->fetchAll();

    foreach ($bookings as $booking) {
        if (empty($booking['start_date']) || empty($booking['end_date'])) {
            continue;
        }
        try {
            $start = new DateTime($booking['start_date']);
            $end = new DateTime($booking['end_date']);
            $interval = new DateInterval('P1D');
            $period = new DatePeriod($start, $interval, $end->modify('+1 day'));
            foreach ($period as $date) {
                $booked_dates[] = $date->format('Y-m-d');
            }
        } catch (Exception $e) {
            error_log("Invalid date in booking: " . $e->getMessage());
        }
    }
    $booked_dates = array_unique(array_filter($booked_dates, function($date) {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date);
    }));
    $booked_dates_json = json_encode(array_values($booked_dates), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    $booked_dates_json = json_encode([]);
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
    <title>E-TRUCK | Book Vehicle</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }
        /* Navbar */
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

/* ... (rest of the nav-related styles remain unchanged) ... */

/* Toast Notification (updated) */
.toast {
    position: fixed;
    top: -100px;
    left: 50%;
    transform: translateX(-50%);
    background-color: #ef4444;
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
    top: 80px;
    opacity: 1;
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
    color: #000000 !important;
    transition: all 0.3s ease;
    display: block;
    padding: 0.5rem 1rem;
}

.dropdown-menu a:hover {
    color: #000000 !important;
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
    background-color: #ef4444; /* Red color */
    border-radius: 50%;
    border: 2px solid #ffffff; /* White border for contrast */
}

#notification-btn:hover {
    background-color: rgb(108, 150, 201);
    transform: scale(1.1);
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.51);
}
        .image-container {
            display: flex;
            width: 100%;
            gap: 1rem;
            margin-bottom: 1rem;
            margin-top: 60px;
        }
        .primary-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 1rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.51);
        }
        .additional-images-container {
            width: 45%;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            margin-top: 49px;
        }
        .additional-image {
            width: 60%;
            height: 192px;
            border-radius: 1rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.51);
            transition: transform 0.2s ease;
        }
        .favorite-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(39, 37, 37, 0.59);
            border-radius: 50%;
            padding: 5px;
            cursor: pointer;
            z-index: 10;
            transition: transform 0.2s ease, background 0.2s ease;
            margin-top: 50px;
        }
        .favorite-btn:hover {
            background: rgba(39, 37, 37, 0.59);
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
            50% { transform: scale(1.4); }
            100% { transform: scale(1); }
        }
        .characteristics {
            margin-top: 2rem;
        }
        .characteristic-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
        }
        .reviews-section {
            margin-top: 2rem;
            background: #f9fafb;
            padding: 1.5rem;
            border-radius: 0.5rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .rating-stars {
            display: flex;
            gap: 0.25rem;
        }
        .rating-stars svg {
            width: 20px;
            height: 20px;
        }
        .comment-card {
            background: #ffffff;
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        #dropdown, #dropdown a {
            color: #1f2937 !important;
        }
        .booking-section {
            padding: 1.5rem;
            background: #fff;
            border-radius: 0.5rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-top: 2rem;
            width: 100%;
            max-width: 1000px;
            margin-left: auto;
            margin-right: auto;
        }
        .booking-price {
            font-size: 1.25rem;
            font-weight: 600;
            color: #374151;
        }
        .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        .booking-header button {
            padding: 0.5rem 1rem;
            background: #e5e7eb;
            border-radius: 0.375rem;
            color: #374151;
            font-size: 0.875rem;
        }
        .booking-header .price {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1f2937;
        }
        .booking-dates-container {
            margin-bottom: 1rem;
        }
        .booking-dates {
            display: flex;
            justify-content: space-between;
            margin-top: 0.5rem;
        }
        .booking-dates input[type="text"] {
            padding: 0.5rem;
            border: 1px solid #d1d5db;
            border-radius: 0.375rem;
            width: 120px;
            background: #fff;
            font-size: 0.875rem;
        }
        .booking-select-container {
            margin-top: 0.5rem;
        }
        .booking-select {
            padding: 0.5rem;
            border: 1px solid #d1d5db;
            border-radius: 0.375rem;
            width: 120px;
            font-size: 0.875rem;
        }
        .booking-btn {
            background-color: rgb(86, 57, 230);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 0.375rem;
            font-weight: 500;
            width: 20%;
            margin-top: 1rem;
            transition: background-color 0.3s;
        }
        .booking-btn:hover {
            background-color: #d00000;
        }
        .booking-note {
            font-size: 0.75rem;
            color: #6b7280;
            margin-top: 0.5rem;
            text-align: center;
        }
        .booking-breakdown {
            margin-top: 1rem;
            padding: 1rem 0;
        }
        .booking-breakdown div {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
        }
        .booking-breakdown .total {
            font-weight: 600;
            font-size: 1rem;
            color: #1f2937;
        }
        .booking-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1rem;
        }
        .booking-actions button {
            padding: 0.5rem 1rem;
            background: transparent;
            border: 1px solid #d1d5db;
            border-radius: 0.375rem;
            color: #374151;
            font-size: 0.875rem;
        }
        .booking-actions a {
            color: #6b7280;
            font-size: 0.875rem;
            text-decoration: underline;
        }
        .flatpickr-calendar {
            width: 100%;
            background: #fff;
            display: block;
            visibility: visible;
            opacity: 1;
        }
        .flatpickr-month {
            font-weight: 600;
            color: #1f2937;
        }
        .flatpickr-day {
            border-radius: 50%;
        }
        .flatpickr-day.selected {
            background: #000;
            border-color: #000;
            color: #fff;
        }
        .flatpickr-day:hover {
            background: #e5e7eb;
        }
        .flatpickr-day.inRange {
            background: #e5e7eb;
            border-color: transparent;
        }
        .flatpickr-day.startRange, .flatpickr-day.endRange {
            background: #000;
            border-color: #000;
            color: #fff;
        }
        .flatpickr-day.booked {
            text-decoration: line-through;
            color: #6b7280;
            pointer-events: none;
        }
        /* Toast Notification */
        .toast {
            position: fixed;
            top: -100px;
            left: 50%;
            transform: translateX(-50%);
            background-color: #ef4444; /* Red for error */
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
        .toast a {
            color: #60a5fa; /* Light blue for link */
            text-decoration: underline;
            font-weight: 600;
        }
        .toast a:hover {
            color: #93c5fd;
        }
        @media (max-width: 768px) {
            .booking-section {
                width: 100%;
            }
            .flatpickr-calendar {
                display: block;
            }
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
    <!-- Vehicle Section -->
    <section class="vehicle-section py-8 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="image-container">
                <div class="relative">
                    <div class="flex-1">
                        <h2 class="text-2xl font-bold text-gray-800 mt-4"><?php echo htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model']); ?></h2>
                    </div>
                    <img src="<?php echo htmlspecialchars($primary_image); ?>" alt="<?php echo htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model']); ?>" class="primary-image" loading="lazy">
                    <button class="favorite-btn <?php echo $vehicle['is_favorited'] ? 'favorited' : ''; ?>" data-vehicle-id="<?php echo $vehicle['vehicle_id']; ?>" onclick="toggleFavorite(<?php echo $vehicle['vehicle_id']; ?>, this)">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.563.563 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"/>
                        </svg>
                    </button>
                </div>
                <?php if (!empty($additional_images)): ?>
                    <div class="additional-images-container">
                        <?php foreach (array_slice($additional_images, 0, 2) as $index => $image): ?>
                            <img src="<?php echo htmlspecialchars($image); ?>" alt="Additional Image <?php echo $index + 1; ?>" class="additional-image" loading="lazy">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="flex flex-col md:flex-row gap-6">
                <!-- Vehicle Info -->
                <div class="characteristics">
                    <div class="characteristic-item">
                        <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>Type: <?php echo htmlspecialchars($vehicle['type']); ?></span>
                    </div>
                    <div class="characteristic-item">
                        <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                        </svg>
                        <span>Description: <?php echo htmlspecialchars($vehicle['description']); ?></span>
                    </div>
                    <div class="characteristic-item">
                        <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span>Weight: <?php echo $vehicle['weight'] ? number_format($vehicle['weight'], 2) . ' kg' : 'N/A'; ?></span>
                    </div>
                    <div class="characteristic-item">
                        <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>Price: <?php echo number_format($vehicle['daily_rate'], 2); ?> DA/day</span>
                    </div>
                    <div class="characteristic-item">
                        <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>Status: <?php echo htmlspecialchars($vehicle['status']); ?></span>
                    </div>
                </div>
                <div class="reviews-section">
                    <h3 class="text-lg font-semibold mb-4">Customer Reviews</h3>
                    <div class="flex items-center mb-4">
                        <span class="text-gray-800 font-medium mr-2">Average Rating: <?php echo number_format($average_rating, 1); ?>/5</span>
                        <div class="rating-stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <svg class="w-5 h-5 <?php echo $i <= round($average_rating) ? 'text-yellow-400' : 'text-gray-300'; ?>" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.97a1 1 0 00.95.69h4.173c.969 0 1.371 1.24.588 1.81l-3.396 2.465a1 1 0 00-.364 1.118l1.286 3.97c.3 .921-.755 1.688-1.54 1.118l-3.396-2.465a1 1 0 00-1.176 0l-3.396 2.465c-.784 .57-1.838-.197-1.54-1.118l1.286-3.97a1 1 0 00-.364-1.118L2.69 9.397c-.784-.57-.38-1.81.588-1.81h4.173a1 1 0 00.95-.69l1.286-3.97z"/></svg>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <?php if (empty($reviews)): ?>
                        <p class="text-gray-600">No reviews yet.</p>
                    <?php else: ?>
                        <?php foreach ($reviews as $review): ?>
                            <div class="comment-card">
                                <div class="flex items-center justify-between">
                                    <span class="font-medium"><?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?></span>
                                    <div class="rating-stars">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <svg class="w-4 h-4 <?php echo $i <= $review['rating'] ? 'text-yellow-400' : 'text-gray-300'; ?>" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.97a1 1 0 00.95.69h4.173c.969 0 1.371 1.24.588 1.81l-3.396 2.465a1 1 0 00-.364 1.118l1.286 3.97c.3 .921-.755 1.688-1.54 1.118l-3.396-2.465a1 1 0 00-1.176 0l-3.396 2.465c-.784 .57-1.838-.197-1.54-1.118l1.286-3.97a1 1 0 00-.364-1.118L2.69 9.397c-.784-.57-.38-1.81.588-1.81h4.173a1 1 0 00.95-.69l1.286-3.97z"/>
                                            </svg>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <p class="text-gray-600 mt-2"><?php echo htmlspecialchars($review['comment']); ?></p>
                                <span class="text-sm text-gray-500"><?php echo date('F j, Y', strtotime($review['review_date'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Booking Section -->
    <section class="booking-section py-6 bg-white shadow-lg rounded-lg mx-auto mt-8">
        <div class="container mx-auto px-4">
            <div class="booking-header">
                <div class="price"><?php echo number_format($vehicle['daily_rate'], 2); ?> DA/day</div>
            </div>
            <div>
                <h3 class="text-lg font-medium mb-2" id="booking-days">Select dates to calculate days</h3>
                <p class="text-sm text-gray-600 mb-4" id="booking-dates">Please select dates</p>
                <div class="booking-dates-container">
                    <div id="bookingCalendar"></div>
                    <input type="hidden" name="arrival_date" class="arrival-date">
                    <input type="hidden" name="departure_date" class="departure-date">
                    <div class="booking-dates">
                        <div>
                            <label class="block text-sm text-gray-600">Arrival</label>
                            <input type="text" readonly class="arrival-display">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-600">Departure</label>
                            <input type="text" readonly class="departure-display">
                        </div>
                    </div>
                    <div class="booking-select-container">
                        <label class="block text-sm text-gray-600">Driver</label>
                        <select class="booking-select" name="driver_id">
                            <option value="">No Driver</option>
                            <!-- Drivers will be populated dynamically via JavaScript -->
                        </select>
                    </div>
                </div>
                <button class="booking-btn">Book Now</button>
                <p class="booking-note">You won't be charged yet</p>
                <div class="booking-breakdown">
                    <div id="vehicle-cost"><span>Vehicle Cost</span><span>0.00 DA</span></div>
                    <div id="driver-cost"><span>Driver Fee</span><span>0.00 DA</span></div>
                    <div class="total" id="total-cost"><span>Total</span><span>0.00 DA</span></div>
                </div>
                <div class="booking-actions">
                    <button id="clear-dates">Clear Dates</button>
                </div>
            </div>
        </div>
    </section>

    <script>
        // Verify Flatpickr is loaded
        if (typeof flatpickr === 'undefined') {
            console.error('Flatpickr not loaded');
        }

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

        // Toggle Favorite
        function toggleFavorite(vehicleId, button) {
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

        // Function to show toast notification
        function showToast(message) {
            const toast = document.getElementById('toast');
            toast.innerHTML = message;
            toast.classList.add('show');
            setTimeout(() => {
                toast.classList.remove('show');
                toast.innerHTML = '';
            }, 3000); // Disappears after 3 seconds
        }

        // Initialize Flatpickr and Booking Logic
        document.addEventListener('DOMContentLoaded', () => {
            const bookingCalendar = document.getElementById('bookingCalendar');
            if (!bookingCalendar) {
                console.error('Element #bookingCalendar not found');
                return;
            }

            const arrivalInput = document.querySelector('.arrival-date');
            const departureInput = document.querySelector('.departure-date');
            const arrivalDisplay = document.querySelector('.arrival-display');
            const departureDisplay = document.querySelector('.departure-display');
            const bookingDays = document.getElementById('booking-days');
            const bookingDates = document.getElementById('booking-dates');
            const vehicleCost = document.getElementById('vehicle-cost').children[1];
            const driverCost = document.getElementById('driver-cost').children[1];
            const totalCost = document.getElementById('total-cost').children[1];
            const driverSelect = document.querySelector('select[name="driver_id"]');
            const bookingBtn = document.querySelector('.booking-btn');
            const dailyRate = <?php echo $vehicle['daily_rate']; ?>;
            const driverFee = 1000;
            let bookedDates = <?php echo $booked_dates_json; ?> || [];

            // Validate bookedDates
            if (!Array.isArray(bookedDates)) {
                console.error('bookedDates is not an array:', bookedDates);
                bookedDates = [];
            } else {
                bookedDates = bookedDates.filter(date => {
                    const isValid = /^\d{4}-\d{2}-\d{2}$/.test(date);
                    if (!isValid) console.warn('Invalid date format in bookedDates:', date);
                    return isValid;
                });
            }
            console.log('Validated bookedDates:', bookedDates);

            const updateBookingDetails = () => {
                if (arrivalInput.value && departureInput.value) {
                    const start = new Date(arrivalInput.value);
                    const end = new Date(departureInput.value);
                    const days = Math.ceil((end - start) / (1000 * 60 * 60 * 24));
                    if (days >= 1) {
                        bookingDays.textContent = `${days} day${days > 1 ? 's' : ''}`;
                        bookingDates.textContent = `${arrivalDisplay.value} – ${departureDisplay.value}`;
                        const vehicleTotal = dailyRate * days;
                        const driverTotal = driverSelect.value ? driverFee * days : 0;
                        vehicleCost.textContent = `${vehicleTotal.toFixed(2)} DA`;
                        driverCost.textContent = `${driverTotal.toFixed(2)} DA`;
                        totalCost.textContent = `${(vehicleTotal + driverTotal).toFixed(2)} DA`;
                    } else {
                        bookingDays.textContent = 'Select valid dates';
                        bookingDates.textContent = 'Please select dates';
                        vehicleCost.textContent = '0.00 DA';
                        driverCost.textContent = '0.00 DA';
                        totalCost.textContent = '0.00 DA';
                    }
                }
            };

            // Function to fetch available drivers for selected dates
            function fetchAvailableDrivers(startDate, endDate) {
                if (!startDate || !endDate) {
                    driverSelect.innerHTML = '<option value="">No Driver</option>';
                    return;
                }

                fetch('get_available_drivers.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `start_date=${encodeURIComponent(startDate)}&end_date=${encodeURIComponent(endDate)}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        driverSelect.innerHTML = '<option value="">No Driver</option>';
                        data.drivers.forEach(driver => {
                            const option = document.createElement('option');
                            option.value = driver.driver_id;
                            option.textContent = `${driver.first_name} ${driver.last_name}`;
                            driverSelect.appendChild(option);
                        });
                    } else {
                        console.error('Error fetching drivers:', data.message);
                        driverSelect.innerHTML = '<option value="">No Driver</option>';
                    }
                })
                .catch(error => {
                    console.error('Error fetching drivers:', error);
                    driverSelect.innerHTML = '<option value="">No Driver</option>';
                });
            }

            try {
                // Find the next available dates for default selection
                let defaultStartDate = null;
                let defaultEndDate = null;
                const today = new Date();
                let checkDate = new Date(today);
                checkDate.setDate(today.getDate() + 1); // Start checking from tomorrow
                let maxAttempts = 30; // Limit search to 30 days to avoid infinite loops

                while (maxAttempts > 0 && (!defaultStartDate || !defaultEndDate)) {
                    const checkDateStr = checkDate.toISOString().split('T')[0];
                    if (!bookedDates.includes(checkDateStr)) {
                        if (!defaultStartDate) {
                            defaultStartDate = new Date(checkDate);
                        } else if (!defaultEndDate && checkDate > defaultStartDate) {
                            defaultEndDate = new Date(checkDate);
                        }
                    }
                    checkDate.setDate(checkDate.getDate() + 1);
                    maxAttempts--;
                }

                // If no available dates found, leave defaultDate empty
                const defaultDates = defaultStartDate && defaultEndDate ? [defaultStartDate, defaultEndDate] : [];

                const picker = flatpickr(bookingCalendar, {
                    inline: true,
                    mode: 'range',
                    dateFormat: 'd/m/Y',
                    defaultDate: defaultDates,
                    minDate: new Date().fp_incr(1), // Minimum is the next day
                    showMonths: 2,
                    disable: bookedDates,
                    onDayCreate: function(dObj, dStr, fp, dayElem) {
                        const dateStr = dayElem.dateObj.toISOString().split('T')[0];
                        if (bookedDates.includes(dateStr)) {
                            dayElem.classList.add('booked');
                        }
                    },
                    onChange: function(selectedDates, dateStr) {
                        if (selectedDates.length === 2) {
                            const [start, end] = selectedDates;
                            arrivalInput.value = flatpickr.formatDate(start, 'Y-m-d');
                            departureInput.value = flatpickr.formatDate(end, 'Y-m-d');
                            arrivalDisplay.value = flatpickr.formatDate(start, 'd/m/Y');
                            departureDisplay.value = flatpickr.formatDate(end, 'd/m/Y');
                            updateBookingDetails();
                            // Fetch available drivers for the selected dates
                            fetchAvailableDrivers(arrivalInput.value, departureInput.value);
                        } else {
                            // Clear driver list if no valid date range is selected
                            driverSelect.innerHTML = '<option value="">No Driver</option>';
                        }
                    }
                });

                const flatpickrInstance = Array.isArray(picker) ? picker[0] : picker;

                driverSelect.addEventListener('change', updateBookingDetails);

                document.getElementById('clear-dates').addEventListener('click', () => {
                    if (flatpickrInstance && typeof flatpickrInstance.clear === 'function') {
                        flatpickrInstance.clear();
                        arrivalInput.value = '';
                        departureInput.value = '';
                        arrivalDisplay.value = '';
                        departureDisplay.value = '';
                        bookingDays.textContent = 'Select dates to calculate days';
                        bookingDates.textContent = 'Please select dates';
                        vehicleCost.textContent = '0.00 DA';
                        driverCost.textContent = '0.00 DA';
                        totalCost.textContent = '0.00 DA';
                        driverSelect.innerHTML = '<option value="">No Driver</option>';
                    } else {
                        console.error('Flatpickr clear method not available');
                    }
                });

                // Handle Book Now button
                bookingBtn.addEventListener('click', () => {
                    if (!arrivalInput.value || !departureInput.value) {
                        showToast('Please select valid booking dates.');
                        return;
                    }

                    // Check if selected dates are booked for the vehicle
                    const startDate = arrivalInput.value;
                    const endDate = departureInput.value;
                    let currentDate = new Date(startDate);
                    const end = new Date(endDate);
                    let hasBookedDate = false;

                    while (currentDate <= end) {
                        const dateStr = currentDate.toISOString().split('T')[0];
                        if (bookedDates.includes(dateStr)) {
                            hasBookedDate = true;
                            break;
                        }
                        currentDate.setDate(currentDate.getDate() + 1);
                    }

                    if (hasBookedDate) {
                        showToast('Selected dates include booked days. Please choose different dates.');
                        return;
                    }

                    // Check customer's existing bookings for the selected dates
                    fetch('check_customer_bookings.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: `customer_id=<?php echo $customer_id; ?>&start_date=${encodeURIComponent(startDate)}&end_date=${encodeURIComponent(endDate)}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (!data.success) {
                            showToast('Error checking existing bookings. Please try again.');
                            console.error('Error:', data.message);
                            return;
                        }

                        const hasExistingBookings = data.has_bookings;
                        const hasBookingWithoutDriver = data.has_booking_without_driver;

                        if (hasExistingBookings && hasBookingWithoutDriver && !driverSelect.value) {
                            showToast('You have a booking without a driver for these dates. Please select a driver.');
                            return;
                        }

                        if (!driverSelect.value) {
                            // If no driver is selected, check for driver's license data
                            fetch('check_license.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded'
                                }
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success && !data.has_license) {
                                    showToast('You must upload your driver\'s license documents in your <a href="profile.php">profile</a>.');
                                } else if (data.success) {
                                    // If license data exists, proceed with booking
                                    submitBooking();
                                } else {
                                    showToast('An error occurred. Please try again later.');
                                    console.error('Error:', data.message);
                                }
                            })
                            .catch(error => {
                                showToast('Connection error. Please try again.');
                                console.error('Error:', error);
                            });
                        } else {
                            // If a driver is selected, proceed with booking directly
                            submitBooking();
                        }
                    })
                    .catch(error => {
                        showToast('Connection error checking bookings. Please try again.');
                        console.error('Error:', error);
                    });
                });

                // Function to submit booking data
                function submitBooking() {
                    const bookingData = {
                        vehicle_id: <?php echo $vehicle['vehicle_id']; ?>,
                        customer_id: <?php echo $customer_id; ?>,
                        start_date: arrivalInput.value,
                        end_date: departureInput.value,
                        driver_id: driverSelect.value || null,
                        total_cost: parseFloat(totalCost.textContent.replace(' DA', ''))
                    };

                    fetch('process_booking.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(bookingData)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showToast('Booking successful!');
                            setTimeout(() => {
                                window.location.href = 'vehicles.php';
                            }, 2000);
                        } else {
                            showToast('Booking failed: ' + data.message);
                        }
                    })
                    .catch(error => {
                        showToast('Error submitting booking.');
                        console.error('Booking submission error:', {
                            message: error.message,
                            stack: error.stack
                        });
                    });
                }

                updateBookingDetails();
            } catch (error) {
                console.error('Flatpickr initialization failed:', error);
            }
        });
    </script>
</body>
</html>
<?php ob_end_flush(); ?>
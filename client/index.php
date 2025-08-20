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

if (!$isLoggedIn) {
    header('Location:login.php');
    exit();
}


// Check user status and license details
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
    <title>E-TRUCK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&family=Montserrat:wght@700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/particles.js@2.0.0/particles.min.js"></script>

    <style>
        /* General Styles */
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f3f4f6;
            margin: 0;
            padding: 0;
            line-height: 1.6;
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

        /* Hero Section */
        #home {
            background: linear-gradient(135deg, #1E3A8A 0%, #60A5FA 100%);
            color: white;
            min-height: 100vh;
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

        #home .container {
            padding: 2rem 1rem;
            position: relative;
            z-index: 2;
        }

        #home h1 {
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

        #home p {
            font-size: 1.25rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
            margin-bottom: 1.5rem;
        }

        .hero-btn {
            background: linear-gradient(45deg, #2563EB, #10B981);
            color: white;
            padding: 12px 24px;
            border-radius: 9999px;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
        }

        .hero-btn::after {
            content: '\2192';
            margin-left: 8px;
            font-size: 1rem;
        }

        .hero-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.4);
        }

        .heroo-image {
            position: absolute;
            bottom: 0;
            right: 0;
            height: 450px;
            opacity: 0.9;
            z-index: 1;
        }

        /* Scroll Indicator */
        .scroll-indicator {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            transition: opacity 0.5s ease, transform 0.5s ease;
            opacity: 1;
            pointer-events: auto;
            animation: bounce 2s infinite;
            z-index: 2;
        }

        .scroll-indicator.hidden {
            opacity: 0;
            transform: translate(-50%, 20px);
            pointer-events: none;
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-10px); }
            60% { transform: translateY(-5px); }
        }

        /* Vehicles Section */
        .vehicle-card {
            transition: all 0.3s ease;
        }

        .vehicle-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
        }

        /* About Section */
        .transparent-rectangle {
            background-color: transparent;
            border: none;
            padding: 1rem;
            box-shadow: none;
        }

        #typing-text {
            min-height: 2rem;
            white-space: nowrap;
            color: black;
        }

        /* Footer */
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

        /* Animations */
        .animate-fade-in {
            opacity: 0;
            transform: translateY(30px);
            animation: fadeIn 1s ease-out forwards;
        }

        @keyframes fadeIn {
            0% { opacity: 0; transform: translateY(30px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        .animate-slide-in {
            opacity: 0;
            transform: translateX(-10px);
            animation: slideIn 0.8s ease-out forwards;
        }

        @keyframes slideIn {
            0% { opacity: 0; transform: translateX(-10px); }
            100% { opacity: 1; transform: translateX(0); }
        }

        .animate-scale {
            transition: all 0.3s ease;
        }

        .animate-scale:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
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

        /* Notification Circle */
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

        /* Toast Notification */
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

        /* Responsive Design */
        @media (max-width: 768px) {
            #home h1 {
                font-size: 2.5rem;
            }
            #home p {
                font-size: 1rem;
            }
            .heroo-image {
                height: 300px;
            }
            .hero-btn {
                padding: 10px 20px;
            }
            .logo {
                width: 60px;
                height: 50px;
            }
        }

        @media (max-width: 480px) {
            #home h1 {
                font-size: 2rem;
            }
            .heroo-image {
                height: 250px;
            }
        }

        section {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        #notification-btn:hover {
            background-color: rgb(108, 150, 201);
            transform: scale(1.1);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.51);
        }
    </style>
</head>
<body>
    <nav id="site-navbar" class="fixed w-full top-0 z-50 shadow-lg transition-transform duration-500">
        <div class="container mx-auto px-4 py-2 flex justify-between items-center">
            <!-- Logo -->
            <div class="flex items-center">
                <div class="logo" style="width: 60px; height: 50px;"></div>
            </div>
            <!-- Menu Items -->
            <div class="hidden md:flex space-x-4 text-base">
                <a href="#home" class="hover:text-blue-200 transition-colors duration-300">Home</a>
                <a href="#vehicles" class="hover:text-blue-200 transition-colors duration-300">Vehicles</a>
                <a href="#about" class="hover:text-blue-200 transition-colors duration-300">About</a>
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

    <!-- Hero Section -->
    <section id="home" class="text-white flex items-center relative min-h-screen">
        <!-- Particles.js Canvas -->
        <div id="particles-js"></div>
        <div class="container mx-auto px-4 text-left">
            <h1 class="text-4xl md:text-6xl font-bold mb-4 animate-fade-in">Rent Your Perfect</h1>
            <h1 class="text-4xl md:text-6xl font-bold mb-4 animate-fade-in">Vehicle Today</h1>
            <p class="text-lg md:text-xl mb-6 animate-fade-in">Choose from a wide range of vehicles with or without drivers,</p>
            <p class="text-lg md:text-xl mb-6 animate-fade-in">tailored to your needs.</p>
            <br>
            <a href="#vehicles" class="hero-btn text-white px-6 py-3 rounded-full font-semibold transition-colors duration-300 animate-fade-in">Explore Vehicles</a>
        </div>
        <!-- Scroll Indicator -->
        <div class="scroll-indicator">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
            </svg>
        </div>
        <!-- Image in Bottom Right -->
        <img src="../img/image-removebg-preview (4).png" alt="Vehicle Hero" class="heroo-image">
    </section>

    <!-- Vehicles Section -->
    <section id="vehicles" class="bg-white">
        <div class="container mx-auto px-4">
            <h2 class="text-3xl font-bold text-center mb-8 animate-on-scroll">Our Vehicles</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <?php
                require_once 'db_connection.php';
                $stmt = $pdo->prepare("
                    SELECT v.vehicle_id, v.brand, v.model, v.daily_rate, v.description, vi.image
                    FROM vehicles v
                    LEFT JOIN vehicle_images vi ON v.vehicle_id = vi.vehicle_id AND vi.is_primary = 1
                    WHERE v.status = 'Available'
                    LIMIT 3
                ");
                $stmt->execute();
                $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($vehicles as $vehicle):
                ?>
                    <div class="bg-gray-100 rounded-lg shadow-lg overflow-hidden vehicle-card animate-on-scroll">
                        <img src="<?php echo htmlspecialchars($vehicle['image'] ?? 'img/default_vehicle.jpg'); ?>" alt="<?php echo htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model']); ?>" class="w-full h-48 object-cover">
                        <div class="p-4">
                            <h3 class="text-xl font-semibold"><?php echo htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model']); ?></h3>
                            <p class="text-gray-600"><?php echo number_format($vehicle['daily_rate'], 2); ?> DA/day</p>
                            <p class="text-gray-600"><?php echo htmlspecialchars($vehicle['description']); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <!-- More Button -->
            <div class="text-center mt-8">
                <button id="more-vehicles-btn" class="more-btn bg-blue-600 text-white px-6 py-3 rounded-full font-semibold flex items-center justify-center mx-auto hover:bg-blue-700 transition-all duration-300 animate-scale">
                    More
                    <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </button>
            </div>
        </div>
    </section>

    <!-- Login Modal -->
    <div id="login-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg p-6 max-w-sm w-full text-center animate-fade-in">
            <h3 class="text-xl font-semibold mb-4">You must log in</h3>
            <p class="text-gray-600 mb-6">Please log in to view more vehicles.</p>
            <a href="client/login.php" class="bg-blue-600 text-white px-6 py-3 rounded-full font-semibold hover:bg-blue-700 transition-colors duration-300">Log In Now</a>
            <button id="close-modal-btn" class="mt-4 text-gray-600 hover:text-gray-800">Close</button>
        </div>
    </div>

    <!-- About Section -->
    <section id="about" class="bg-gray-100">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-3xl font-bold mb-8 animate-on-scroll">Why Choose E-TRUCK?</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="p-6 bg-white rounded-lg shadow-lg animate-on-scroll animate-scale">
                    <h3 class="text-xl font-semibold mb-2">Wide Selection</h3>
                    <p class="text-gray-600">From vans to pickups, find the perfect vehicle for your needs.</p>
                </div>
                <div class="p-6 bg-white rounded-lg shadow-lg animate-on-scroll animate-scale">
                    <h3 class="text-xl font-semibold mb-2">Flexible Options</h3>
                    <p class="text-gray-600">Rent with or without a driver, tailored to your preference.</p>
                </div>
                <div class="p-6 bg-white rounded-lg shadow-lg animate-on-scroll animate-scale">
                    <h3 class="text-xl font-semibold mb-2">Trusted Service</h3>
                    <p class="text-gray-600">Verified vehicles and secure payments for peace of mind.</p>
                </div>
            </div>
            <!-- Transparent Rectangle -->
            <div class="mt-8 p-6 transparent-rectangle animate-on-scroll">
                <div id="typing-text" class="text-lg font-semibold text-blue-500"></div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="bg-white">
        <div class="container mx-auto px-4 text-center">  
            <h2 class="text-3xl font-bold mb-8 animate-on-scroll">Get in Touch</h2>  
            <p class="text-gray-600 mb-6 animate-on-scroll">Have questions? Contact us today!</p>  
            <a href="" class="bg-blue-600 text-white px-6 py-3 rounded-full font-semibold hover:bg-blue-700 transition-colors duration-300 animate-on-scroll">Contact Us</a>  
        </div>
    </section>

    <!-- Mobile App Section -->
    <section class="py-16 bg-blue-600 text-white">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-3xl font-bold mb-8 animate-on-scroll">Mobile App Coming Soon!</h2>
            <p class="text-lg mb-6 animate-on-scroll" style="animation-delay: 0.2s;">Stay tuned for our mobile app to rent vehicles on the go.</p>
            <img src="../img/app-mobile.png" alt="App Mockup" class="mx-auto h-64 animate-on-scroll" style="animation-delay: 0.4s;">
            <a href="" class="mt-6 inline-block bg-white text-blue-600 px-6 py-3 rounded-full font-semibold hover:bg-blue-100 transition-colors duration-300 animate-on-scroll" style="animation-delay: 0.6s;">Notify Me</a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-6">
        <div class="container mx-auto px-4 text-center">
            <p class="animate-on-scroll">© 2025 E-TRUCK. All rights reserved.</p>
            <div class="mt-4 flex justify-center space-x-4 animate-on-scroll" style="animation-delay: 0.2s;">
                <a href="/about" class="hover:text-blue-300">About</a>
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
        // Pass PHP variables to JavaScript
        const isLoggedIn = <?php echo json_encode($isLoggedIn); ?>;
        const userStatus = '<?php echo $userStatus; ?>';

        // Initialize particles.js
        particlesJS('particles-js', {
            particles: {
                number: {
                    value: 50,
                    density: {
                        enable: true,
                        value_area: 800
                    }
                },
                color: {
                    value: '#60A5FA'
                },
                shape: {
                    type: 'circle',
                    stroke: {
                        width: 0,
                        color: '#000000'
                    }
                },
                opacity: {
                    value: 0.5,
                    random: true
                },
                size: {
                    value: 3,
                    random: true
                },
                line_linked: {
                    enable: true,
                    distance: 150,
                    color: '#ffffff',
                    opacity: 0.4,
                    width: 1
                },
                move: {
                    enable: true,
                    speed: 2,
                    direction: 'none',
                    random: false,
                    straight: false,
                    out_mode: 'out',
                    bounce: false
                }
            },
            interactivity: {
                detect_on: 'canvas',
                events: {
                    onhover: {
                        enable: true,
                        mode: 'repulse'
                    },
                    onclick: {
                        enable: true,
                        mode: 'push'
                    },
                    resize: true
                }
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

        // Show toast every 30 seconds for Pending users
        if (isLoggedIn && userStatus === 'Pending') {
            showToast();
            setInterval(showToast, 30000);
        }

        // Redirect to vehicles.php when the More button is clicked
        document.getElementById('more-vehicles-btn').addEventListener('click', function() {
            window.location.href = 'vehicles.php';
        });
    </script>
</body>
</html>
<?php ob_end_flush(); ?>
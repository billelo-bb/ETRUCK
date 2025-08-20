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
// Connect to database
require_once 'db_connection.php';


// If user is logged in, check their status
$customer_id = $_SESSION['customer_id'];
$stmt = $pdo->prepare("SELECT status, driver_license_number, license_document, license_expiry_date FROM customers WHERE customer_id = ?");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();

// Check customer status
if ($customer['status'] === 'Blocked') {
    header("Location: blocked.php");
    exit();
}

// Fetch favorite vehicles
$stmt = $pdo->prepare("
    SELECT v.vehicle_id, v.brand, v.model, v.type, v.description, v.weight, v.status, v.daily_rate, vi.image
    FROM favorites f
    JOIN vehicles v ON f.vehicle_id = v.vehicle_id
    JOIN vehicle_images vi ON v.vehicle_id = vi.vehicle_id AND vi.is_primary = 1
    WHERE f.customer_id = ?
");
$stmt->execute([$customer_id]);
$favorite_vehicles = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-TRUCK | Favorites</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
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

        /* Container Padding */
        .container {
            padding-top: 70px;
        }

        /* Vehicle Card */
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

        .vehicle-image {
            width: 180px;
            height: 140px;
            object-fit: cover;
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

        .favorites-section {
            padding-top: 80px;
            min-height: calc(100vh - 80px);
        }

        .remove-favorite-btn {
            background: #ef4444;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            font-size: 0.75rem;
            transition: background 0.2s ease;
        }

        .remove-favorite-btn:hover {
            background: #dc2626;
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

        /* Responsive Design */
        @media (max-width: 768px) {
            .logo {
                width: 60px;
                height: 50px;
            }
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navigation Bar -->
    <nav id="site-navbar" class="fixed w-full top-0 z-50 shadow-lg">
        <div class="container mx-auto px-4 py-2 flex justify-between items-center">
            <div class="flex items-center">
                <div class="logo" style="width: 60px; height: 50px;"></div>
            </div>
            <div class="hidden md:flex space-x-4 text-base text-white">
                <a href="index.php" class="hover:text-blue-200">Home</a>
                <a href="vehicles.php" class="hover:text-blue-200">Vehicles</a>
                <a href="index.php#about" class="hover:text-blue-200">About</a>
                <a href="reservations.php" class="hover:text-blue-200">My Reservations</a>
                <a href="favorites.php" class="hover:text-blue-200">Favorites</a>
            </div>
            <div class="relative">
                <button id="menu-toggle" class="flex items-center space-x-1 px-2 py-1 bg-white rounded-full shadow-md">
                    <img src="../img/profile.png" alt="Profile" class="h-7 w-7 rounded-full">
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
                        <a href="reservations.php" class="block px-2 py-1 hover:bg-blue-100">My Reservations</a>
                        <a href="payment.php" class="block px-2 py-1 hover:bg-blue-100">Payment</a>
                        <a href="logout.php" class="block px-2 py-1 hover:bg-blue-100 transition-colors duration-200">Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Favorites Section -->
    <section id="favorites" class="favorites-section py-8 bg-gray-50">
        <div class="container mx-auto px-4">
            <h2 class="text-2xl font-semibold text-gray-800 mb-6">Your Favorite Vehicles</h2>
            <?php if (empty($favorite_vehicles)): ?>
                <p class="text-center text-gray-600">You have no favorite vehicles yet. Browse <a href="vehicles.php" class="text-blue-600 hover:underline">vehicles</a> to add some!</p>
            <?php else: ?>
                <div class="vehicle-grid grid grid-cols-1 md:grid-cols-2 gap-4 mt-6">
                    <?php foreach ($favorite_vehicles as $vehicle): ?>
                        <div class="vehicle-card">
                            <img src="<?php echo htmlspecialchars($vehicle['image']); ?>" alt="<?php echo htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model']); ?>" class="vehicle-image">
                            <div class="vehicle-info">
                                <h3 class="text-gray-800"><?php echo htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model']); ?></h3>
                                <p>
                                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <span>Type: <?php echo htmlspecialchars($vehicle['type']); ?></span>
                                </p>
                                <p>
                                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                                    </svg>
                                    <span><?php echo htmlspecialchars($vehicle['description']); ?></span>
                                </p>
                                <p>
                                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                    </svg>
                                    <span>Weight: <?php echo $vehicle['weight'] ? number_format($vehicle['weight'], 2) . ' kg' : 'N/A'; ?></span>
                                </p>
                                <p>
                                    <span class="status-badge <?php echo strtolower($vehicle['status']) === 'unavailable' ? 'unavailable' : ''; ?>">
                                        Status: <?php echo htmlspecialchars($vehicle['status']); ?>
                                    </span>
                                </p>
                                <?php if ($customer['status'] === 'Pending'): ?>
                                    <button onclick="showPendingModal(<?php echo $vehicle['vehicle_id']; ?>)" class="mt-1 inline-block bg-blue-600 text-white rounded-full hover:bg-blue-700 book-now-btn">Book Now</button>
                                <?php else: ?>
                                    <a href="booknow.php?vehicle_id=<?php echo $vehicle['vehicle_id']; ?>" class="mt-1 inline-block bg-blue-600 text-white rounded-full hover:bg-blue-700 book-now-btn">Book Now</a>
                                <?php endif; ?>
                                <button class="remove-favorite-btn mt-2" onclick="removeFavorite(<?php echo $vehicle['vehicle_id']; ?>, this)">Remove from Favorites</button>
                            </div>
                            <div class="vehicle-price">
                                <?php echo number_format($vehicle['daily_rate'], 2); ?> DA/day
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Pending Account Modal -->
    <div id="pending-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg p-6 max-w-sm w-full text-center relative">
            <h3 class="text-xl font-semibold mb-4" id="pending-modal-title"></h3>
            <p class="text-gray-600 mb-6" id="pending-modal-message"></p>
            <a href="profile.php" id="complete-profile-btn" class="bg-blue-600 text-white px-6 py-3 rounded-full font-semibold hover:bg-blue-700 hidden">Complete Your Profile</a>
            <button id="close-pending-modal-btn" class="mt-4 text-gray-600 hover:text-gray-800">Close</button>
        </div>
    </div>

    <!-- Notification Circle for Pending Users -->
    <?php if ($customer['status'] === 'Pending'): ?>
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

        // Close pending modal
        document.getElementById('close-pending-modal-btn').addEventListener('click', () => {
            document.getElementById('pending-modal').classList.add('hidden');
        });

        // Remove favorite vehicle
        function removeFavorite(vehicleId, button) {
            fetch('toggle_favorite.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `vehicle_id=${vehicleId}&remove=true`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    button.closest('.vehicle-card').remove();
                    const vehicleGrid = document.querySelector('.vehicle-grid');
                    if (vehicleGrid.children.length === 0) {
                        vehicleGrid.outerHTML = '<p class="text-center text-gray-600">You have no favorite vehicles yet. Browse <a href="vehicles.php" class="text-blue-600 hover:underline">vehicles</a> to add some!</p>';
                    }
                } else {
                    alert('Error removing favorite: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error removing favorite.');
            });
        }

        // Show pending modal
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
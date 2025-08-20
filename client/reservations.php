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
$customer_id = $_SESSION['customer_id'];
// Get filter status from GET parameter
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'All';
// Count reservations by status
$status_counts = [];
$count_query = "SELECT status, COUNT(*) as count FROM rentals WHERE customer_id = ? GROUP BY status";
$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute([$customer_id]);
foreach ($count_stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $status_counts[$row['status']] = $row['count'];
}
$status_counts['All'] = array_sum($status_counts);
// Check for unpaid Completed reservations
$unpaid_completed_query = "
    SELECT COUNT(*) as unpaid_count
    FROM rentals r
    LEFT JOIN payments p ON r.rental_id = p.rental_id AND p.status = 'Completed'
    WHERE r.customer_id = ? AND r.status = 'Completed' AND p.payment_id IS NULL
";
$unpaid_stmt = $pdo->prepare($unpaid_completed_query);
$unpaid_stmt->execute([$customer_id]);
$unpaid_completed_count = $unpaid_stmt->fetchColumn();
// Prepare query to fetch reservations
$query = "
    SELECT r.rental_id, r.start_date, r.end_date, r.status, r.total_price, 
           v.brand, v.model, v.vehicle_id,
           (SELECT SUM(p.amount) FROM payments p WHERE p.rental_id = r.rental_id AND p.status = 'Completed') as total_paid
    FROM rentals r
    JOIN vehicles v ON r.vehicle_id = v.vehicle_id
    WHERE r.customer_id = ?
";
$params = [$customer_id];
if ($status_filter !== 'All') {
    $query .= " AND r.status = ?";
    $params[] = $status_filter;
}
// Sort Completed reservations: unpaid first, then paid
if ($status_filter === 'Completed') {
    $query .= " ORDER BY total_paid IS NULL DESC, r.rental_id";
} else {
    $query .= " ORDER BY r.rental_id";
}
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
// List of possible statuses
$statuses = [
    'All', 'Pending', 'Confirmed', 'Active', 
    'Completed', 'Cancelled', 'Declined', 'On Hold'
];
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
    <title>Your Reservations - E-TRUCK</title>
    <script src="https://cdn.tailwindcss.com "></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins :wght@300;400;600&display=swap" rel="stylesheet">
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
        .modal {
            display: none;
            position: fixed;
            z-index: 100;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .star-rating {
            direction: rtl;
            display: inline-flex;
        }
        .star-rating input[type="radio"] {
            display: none;
        }
        .star-rating label {
            font-size: 2rem;
            color: #d1d5db;
            cursor: pointer;
            transition: color 0.2s;
        }
        .star-rating input[type="radio"]:checked ~ label,
        .star-rating label:hover,
        .star-rating label:hover ~ label {
            color: #f59e0b;
        }
        .relative .red-dot {
            position: absolute;
            top: -4px;
            right: -4px;
            width: 10px;
            height: 10px;
            background-color: red;
            border-radius: 50%;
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
    <div class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold text-gray-800 mb-6">Your Reservations</h1>
        <!-- Status Filter Buttons -->
        <div class="flex flex-wrap gap-2 mb-6">
            <?php foreach ($statuses as $status): ?>
                <div class="relative">
                    <a href="?status=<?php echo urlencode($status); ?>"
                       class="px-4 py-2 rounded-full text-white font-medium <?php echo $status_filter === $status ? 'bg-blue-800' : 'bg-blue-600 hover:bg-blue-700'; ?> transition-colors duration-200">
                        <?php echo htmlspecialchars($status); ?>
                        <?php if (isset($status_counts[$status])): ?>
                            (<?php echo $status_counts[$status]; ?>)
                        <?php endif; ?>
                    </a>
                    <?php if ($status === 'Completed' && $unpaid_completed_count > 0): ?>
                        <span class="red-dot"></span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <!-- Reservations List -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php if (count($reservations) > 0): ?>
                <?php foreach ($reservations as $reservation): ?>
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-semibold text-gray-800 mb-2">
                            <?php echo htmlspecialchars($reservation['brand'] . ' ' . $reservation['model']); ?>
                        </h2>
                        <p class="text-gray-600 mb-1"><strong>Rental ID:</strong> <?php echo htmlspecialchars($reservation['rental_id']); ?></p>
                        <p class="text-gray-600 mb-1"><strong>Start Date:</strong> <?php echo date('d M Y', strtotime($reservation['start_date'])); ?></p>
                        <p class="text-gray-600 mb-1"><strong>End Date:</strong> <?php echo date('d M Y', strtotime($reservation['end_date'])); ?></p>
                        <p class="text-gray-600 mb-1"><strong>Total Price:</strong> <?php echo number_format($reservation['total_price'], 2); ?> DZD</p>
                        <p class="text-gray-600 mb-1"><strong>Status:</strong> 
                            <span class="inline-block px-2 py-1 rounded-full text-sm <?php
                                $status_colors = [
                                    'Requested' => 'bg-yellow-100 text-yellow-800',
                                    'Pending' => 'bg-yellow-100 text-yellow-800',
                                    'Confirmed' => 'bg-green-100 text-green-800',
                                    'Active' => 'bg-blue-100 text-blue-800',
                                    'Completed' => 'bg-green-100 text-green-800',
                                    'Cancelled' => 'bg-red-100 text-red-800',
                                    'Declined' => 'bg-red-100 text-red-800',
                                    'On Hold' => 'bg-gray-100 text-gray-800'
                                ];
                                echo $status_colors[$reservation['status']] ?? 'bg-gray-100 text-gray-800';
                            ?>">
                                <?php echo htmlspecialchars($reservation['status']); ?>
                            </span>
                        </p>
                        <div class="mt-4 flex space-x-2 flex-wrap gap-2">
                            <a href="booknow.php?vehicle_id=<?php echo $reservation['vehicle_id']; ?>" 
                               class="px-4 py-2 bg-blue-600 text-white rounded-full hover:bg-blue-700 transition-colors duration-200">
                                Book Again
                            </a>
                            <?php if (in_array($reservation['status'], ['Pending', 'On Hold'])): ?>
                                <button onclick="showCancelModal(<?php echo $reservation['rental_id']; ?>)" 
                                        class="px-4 py-2 bg-red-600 text-white rounded-full hover:bg-red-700 transition-colors duration-200">
                                    Cancel Reservation
                                </button>
                            <?php endif; ?>
                            <?php if ($reservation['status'] === 'Completed'): ?>
                                <button onclick="showReviewModal(<?php echo $reservation['rental_id']; ?>)" 
                                        class="px-4 py-2 bg-green-600 text-white rounded-full hover:bg-green-700 transition-colors duration-200">
                                    Add Review
                                </button>
                                <button onclick="showInvoiceModal(<?php echo $reservation['rental_id']; ?>)" 
                                        class="px-4 py-2 bg-purple-600 text-white rounded-full hover:bg-purple-700 transition-colors duration-200">
                                    View Invoice
                                </button>
                            <?php endif; ?>
                            <?php if ($reservation['status'] === 'Active'): ?>
                                <a href="report_issue.php?rental_id=<?php echo $reservation['rental_id']; ?>" 
                                   class="px-4 py-2 bg-yellow-600 text-white rounded-full hover:bg-yellow-700 transition-colors duration-200">
                                    Report Issue
                                </a>
                            <?php endif; ?>
                            <?php if ($reservation['status'] === 'Completed' && !$reservation['total_paid']): ?>
                                <button onclick="showPaymentModal(<?php echo $reservation['rental_id']; ?>, <?php echo $reservation['total_price']; ?>)"
                                        class="px-4 py-2 bg-indigo-600 text-white rounded-full hover:bg-indigo-700 transition-colors duration-200">
                                    Pay Now
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-span-full text-center py-8">
                    <p class="text-gray-600 text-lg">No reservations found for this status.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- جميع النماذج المنبثقة -->

    <!-- Cancel Modal -->
    <div id="cancelModal" class="modal">
        <div class="modal-content">
            <h2 class="text-xl font-bold mb-4">Confirm Cancellation</h2>
            <p class="mb-4">Are you sure you want to cancel this reservation? This action cannot be undone.</p>
            <div class="flex justify-end space-x-2">
                <button onclick="closeCancelModal()" class="px-4 py-2 bg-gray-300 text-gray-800 rounded-full hover:bg-gray-400">Close</button>
                <button onclick="confirmCancel()" class="px-4 py-2 bg-red-600 text-white rounded-full hover:bg-red-700">Confirm</button>
            </div>
        </div>
    </div>

    <!-- Review Modal -->
    <div id="reviewModal" class="modal">
        <div class="modal-content">
            <h2 class="text-xl font-bold mb-4">Add Review</h2>
            <form id="reviewForm">
                <input type="hidden" id="review_rental_id" name="rental_id">
                <div class="mb-4">
                    <label class="block text-gray-700 mb-2">Rating:</label>
                    <div class="star-rating">
                        <input type="radio" id="star5" name="rating" value="5" required>
                        <label for="star5">★</label>
                        <input type="radio" id="star4" name="rating" value="4">
                        <label for="star4">★</label>
                        <input type="radio" id="star3" name="rating" value="3">
                        <label for="star3">★</label>
                        <input type="radio" id="star2" name="rating" value="2">
                        <label for="star2">★</label>
                        <input type="radio" id="star1" name="rating" value="1">
                        <label for="star1">★</label>
                    </div>
                </div>
                <div class="mb-4">
                    <label for="comment" class="block text-gray-700 mb-2">Comment:</label>
                    <textarea id="comment" name="comment" required class="w-full border rounded-md p-2"></textarea>
                </div>
                <div class="flex justify-end space-x-2">
                    <button type="button" onclick="closeReviewModal()" class="px-4 py-2 bg-gray-300 text-gray-800 rounded-full hover:bg-gray-400">Close</button>
                    <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-full hover:bg-green-700">Submit Review</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Payment Modal -->
    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <h2 class="text-xl font-bold mb-4">Make Payment</h2>
            <form id="paymentForm">
                <input type="hidden" id="payment_rental_id" name="rental_id">
                <div class="mb-4">
                    <label for="amount" class="block text-gray-700 mb-2">Amount (DZD):</label>
                    <input type="number" id="amount" name="amount" step="0.01" required class="w-full border rounded-md p-2" readonly>
                </div>
                <div class="mb-4">
                    <label for="method" class="block text-gray-700 mb-2">Payment Method:</label>
                    <select id="method" name="method" required class="w-full border rounded-md p-2">
                        <option value="Credit Card">Credit Card</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="Cash">Cash</option>
                    </select>
                </div>
                <div class="mb-4" id="card_details_container">
                    <label for="card_details" class="block text-gray-700 mb-2">Card Details (if applicable):</label>
                    <input type="text" id="card_details" name="card_details" placeholder="e.g., Card ending in 1234" class="w-full border rounded-md p-2">
                </div>
                <div class="flex justify-end space-x-2">
                    <button type="button" onclick="closePaymentModal()" class="px-4 py-2 bg-gray-300 text-gray-800 rounded-full hover:bg-gray-400">Close</button>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-full hover:bg-indigo-700">Submit Payment</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Invoice Modal -->
    <div id="invoiceModal" class="modal">
        <div class="modal-content">
            <button class="close-btn" onclick="closeInvoiceModal()">×</button>
            <div id="invoiceContent" class="p-4">
                <p>Loading invoice data...</p>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script>
        // Dropdown Toggle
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

        // Cancel Modal
        let cancelRentalId = null;
        function showCancelModal(rentalId) {
            cancelRentalId = rentalId;
            document.getElementById('cancelModal').style.display = 'flex';
        }
        function closeCancelModal() {
            document.getElementById('cancelModal').style.display = 'none';
            cancelRentalId = null;
        }
        function confirmCancel() {
            if (cancelRentalId) {
                fetch('cancel_reservation.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'rental_id=' + encodeURIComponent(cancelRentalId)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Reservation cancelled successfully.');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('An error occurred. Please try again.');
                });
                closeCancelModal();
            }
        }

        // Review Modal
        function showReviewModal(rentalId) {
            document.getElementById('review_rental_id').value = rentalId;
            document.getElementById('reviewModal').style.display = 'flex';
        }
        function closeReviewModal() {
            document.getElementById('reviewModal').style.display = 'none';
            document.getElementById('reviewForm').reset();
        }
        document.getElementById('reviewForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            fetch('submit_review.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Review submitted successfully.');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('An error occurred. Please try again.');
            });
            closeReviewModal();
        });

        // Payment Modal
        function showPaymentModal(rentalId, amount) {
            document.getElementById('payment_rental_id').value = rentalId;
            document.getElementById('amount').value = amount.toFixed(2);
            document.getElementById('method').value = 'Credit Card';
            document.getElementById('card_details_container').style.display = 'block';
            document.getElementById('paymentModal').style.display = 'flex';
        }
        function closePaymentModal() {
            document.getElementById('paymentModal').style.display = 'none';
            document.getElementById('paymentForm').reset();
            document.getElementById('card_details_container').style.display = 'block';
        }
        document.getElementById('method').addEventListener('change', function() {
            const cardDetailsContainer = document.getElementById('card_details_container');
            cardDetailsContainer.style.display = this.value === 'Cash' ? 'none' : 'block';
        });
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            fetch('process_payment.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Payment submitted successfully.');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('An error occurred. Please try again.');
            });
            closePaymentModal();
        });

        // Invoice Modal
        function showInvoiceModal(rentalId) {
            const modal = document.getElementById('invoiceModal');
            const contentDiv = document.getElementById('invoiceContent');
            contentDiv.innerHTML = '<p>Loading invoice data...</p>';

            fetch(`get_invoice_data.php?rental_id=${rentalId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        contentDiv.innerHTML = `<p class="text-red-500">${data.error}</p>`;
                        return;
                    }

                    let html = `
                        <h2 class="text-2xl font-bold mb-4">Invoice #${data.rental_id}</h2>
                        <p><strong>Date:</strong> ${new Date().toLocaleDateString()}</p>
                        <p><strong>Status:</strong> ${data.status}</p>
                        <hr class="my-4">
                        <p><strong>Vehicle:</strong> ${data.brand} ${data.model}</p>
                        <p><strong>Rental Period:</strong> ${data.start_date} to ${data.end_date}</p>
                        <p><strong>Total Price:</strong> ${parseFloat(data.total_price).toFixed(2)} DZD</p>
                        <p><strong>Payment Status:</strong> ${data.paid ? 'Paid' : 'Unpaid'}</p>
                        <hr class="my-4">
                        <p class="font-bold">Thank you for your business!</p>
                    `;
                    contentDiv.innerHTML = html;
                    modal.style.display = 'flex';
                })
                .catch(() => {
                    contentDiv.innerHTML = `<p class="text-red-500">Failed to load invoice.</p>`;
                });
        }

        function closeInvoiceModal() {
            document.getElementById('invoiceModal').style.display = 'none';
        }
    </script>
</body>
</html>
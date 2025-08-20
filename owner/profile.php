<?php
session_start();
if (!isset($_SESSION['owner_id'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    error_log("Profile DB Connection Error: " . $conn->connect_error);
    die("Connection error. Please try again later.");
}
$conn->set_charset("utf8mb4");

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$owner_id = (int)$_SESSION['owner_id'];

// Fetch owner profile
$stmt = $conn->prepare("SELECT first_name, last_name, address, phone, email, username, bank_account, identity_document, commercial_document, verification_status FROM owners WHERE owner_id = ?");
if (!$stmt) {
    error_log("Owner Profile Query Error: " . $conn->error);
    die("Error preparing query for owner profile.");
}
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$owner = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch unread notifications count
$unread_stmt = $conn->prepare("SELECT COUNT(*) FROM notifications n JOIN user_types ut ON n.notification_id = ut.notification_id WHERE ut.owner_id = ? AND n.status IN ('pending', 'sent')");
if (!$unread_stmt) {
    error_log("Unread Notifications Query Error: " . $conn->error);
    die("Error preparing query for unread notifications.");
}
$unread_stmt->bind_param("i", $owner_id);
$unread_stmt->execute();
$unread_count = $unread_stmt->get_result()->fetch_row()[0];
$unread_stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <link href='https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css' rel='stylesheet'>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Lato:wght@400;700&family=Poppins:wght@400;500;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; }
        a { text-decoration: none; }
        li { list-style: none; }
        :root {
            --poppins: 'Poppins', sans-serif;
            --lato: 'Lato', sans-serif;
            --light: #F9F9F9;
            --blue: #3C91E6;
            --grey: #eee [COLOR=#0000FF]--light-blue: #E6F0FA;[/COLOR]
            --dark-grey: #AAAAAA;
            --dark: #342E37;
            --red: #DB504A;
            --green: #28a745;
        }
        html { overflow-x: hidden; }
        body {
            background: var(--grey);
            overflow-x: hidden;
            font-family: var(--lato);
            display: flex;
            height: 100vh;
        }
        .sidebar {
            width: 250px;
            background-color: #ffffff;
            padding: 30px 20px;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
            position: fixed;
            height: 100%;
        }
        .sidebar h2 {
            font-size: 24px;
            margin-bottom: 30px;
            color: var(--blue);
            text-align: center;
        }
        .sidebar a {
            display: flex;
            align-items: center;
            color: var(--dark);
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 8px;
            transition: 0.3s;
            font-size: 16px;
            position: relative;
        }
        .sidebar a.active, .sidebar a:hover {
            background-color: var(--light-blue);
            color: var(--blue);
        }
        .sidebar i {
            margin-right: 10px;
            font-size: 20px;
        }
        .notification-dot {
            position: absolute;
            right: 10px;
            width: 10px;
            height: 10px;
            background: var(--red);
            border-radius: 50%;
        }
        #content {
            flex: 1;
            padding: 40px;
            margin-left: 250px;
            transition: .3s ease;
        }
        #content main {
            width: 100%;
            padding: 36px 24px;
            font-family: var(--poppins);
            max-height: calc(100vh - 56px);
            overflow-y: auto;
        }
        #content main .head-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            grid-gap: 16px;
            flex-wrap: wrap;
        }
        #content main .head-title .left h1 {
            font-size: 36px;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--dark);
        }
        #content main .table-data {
            margin-top: 24px;
            width: 100%;
            color: var(--dark);
        }
        #content main .table-data .profile-card {
            border-radius: 20px;
            background: var(--light);
            padding: 24px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .profile-card h3 {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .custom-alert {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            padding: 15px 30px;
            border-radius: 8px;
            color: #fff;
            font-size: 16px;
            font-weight: 500;
            text-align: center;
            z-index: 10000;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            opacity: 0;
            animation: fadeIn 0.4s ease-out forwards;
        }
        .custom-alert.success { background: var(--green); }
        .custom-alert.error { background: var(--red); }
        @keyframes fadeIn { from { opacity: 0; top: 10px; } to { opacity: 1; top: 20px; } }
        .user-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        .user-details .input-box {
            margin-bottom: 15px;
        }
        .user-details .input-box .details {
            display: block;
            font-weight: 500;
            margin-bottom: 8px;
            color: var(--dark);
            font-size: 14px;
        }
        .user-details .input-box input,
        .user-details .input-box textarea {
            width: 100%;
            padding: 12px 15px;
            font-size: 16px;
            border-radius: 8px;
            border: 1px solid var(--dark-grey);
            background: #fff;
            transition: all 0.3s ease;
            font-family: var(--lato);
        }
        .user-details .input-box textarea {
            height: 100px;
            resize: vertical;
        }
        .user-details .input-box input:focus,
        .user-details .input-box textarea:focus {
            border-color: var(--blue);
            box-shadow: 0 0 5px rgba(60,145,230,0.3);
            outline: none;
        }
        .user-details .input-box input:disabled,
        .user-details .input-box textarea:disabled {
            background: var(--grey);
            cursor: not-allowed;
        }
        .user-details .input-box input[type="file"] {
            padding: 10px 0;
            height: auto;
            border: none;
        }
        .user-details .input-box .document-links {
            margin-top: 8px;
        }
        .user-details .input-box .document-links a {
            color: var(--blue);
            font-size: 14px;
            text-decoration: none;
            transition: 0.3s;
        }
        .user-details .input-box .document-links a:hover {
            text-decoration: underline;
            color: #2a6db0;
        }
        .user-details .input-box .verification-status {
            padding: 12px 15px;
            border-radius: 8px;
            font-weight: 500;
        }
        .user-details .input-box .verification-status.pending { color: #FFBB00; }
        .user-details .input-box .verification-status.verified { color: var(--green); }
        .user-details .input-box .verification-status.rejected { color: var(--red); }
        .button-container {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        .button-container .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: var(--poppins);
        }
        .button-container .btn-save {
            background: var(--blue);
            color: #fff;
        }
        .button-container .btn-save:hover {
            background: #2a6db0;
        }
        .button-container .btn-edit {
            background: var(--green);
            color: #fff;
        }
        .button-container .btn-edit:hover {
            background: #218838;
        }
        .button-container .btn-delete {
            background: var(--red);
            color: #fff;
        }
        .button-container .btn-delete:hover {
            background: #c82333;
        }
        .button-container .btn:disabled {
            background: var(--dark-grey);
            cursor: not-allowed;
        }
        @media (max-width: 768px) {
            .sidebar { width: 200px; }
            #content { padding: 20px; margin-left: 200px; }
            .user-details { grid-template-columns: 1fr; }
        }
        @media (max-width: 584px) {
            .button-container { flex-direction: column; }
            .button-container .btn { width: 100%; }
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

    <section id="content">
        <main>
            <div class="head-title">
                <div class="left">
                    <h1>Profile</h1>
                </div>
            </div>

            <div class="alert-container">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="custom-alert success"><?php echo htmlspecialchars($_SESSION['success']); ?></div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="custom-alert error"><?php echo htmlspecialchars($_SESSION['error']); ?></div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
            </div>

            <div class="table-data">
                <div class="profile-card">
                    <h3>Owner Profile</h3>
                    <form id="profileForm" method="post" action="process.php" enctype="multipart/form-data" onsubmit="return validateProfileForm()">
                        <input type="hidden" name="action" value="update_profile">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="user-details">
                            <div class="input-box">
                                <span class="details">First Name</span>
                                <input type="text" name="first_name" value="<?php echo htmlspecialchars($owner['first_name']); ?>" disabled required>
                            </div>
                            <div class="input-box">
                                <span class="details">Last Name</span>
                                <input type="text" name="last_name" value="<?php echo htmlspecialchars($owner['last_name']); ?>" disabled required>
                            </div>
                            <div class="input-box">
                                <span class="details">Address</span>
                                <textarea name="address" disabled required><?php echo htmlspecialchars($owner['address']); ?></textarea>
                            </div>
                            <div class="input-box">
                                <span class="details">Phone</span>
                                <input type="tel" name="phone" value="<?php echo htmlspecialchars($owner['phone']); ?>" pattern="[0-9]{10}" disabled required>
                            </div>
                            <div class="input-box">
                                <span class="details">Email</span>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($owner['email']); ?>" disabled required>
                            </div>
                            <div class="input-box">
                                <span class="details">Username</span>
                                <input type="text" value="<?php echo htmlspecialchars($owner['username']); ?>" disabled>
                            </div>
                            <div class="input-box">
                                <span class="details">Bank Account</span>
                                <input type="text" name="bank_account" value="<?php echo htmlspecialchars($owner['bank_account']); ?>" disabled required>
                            </div>
                            <div class="input-box">
                                <span class="details">Verification Status</span>
                                <div class="verification-status <?php echo strtolower($owner['verification_status']); ?>">
                                    <?php echo htmlspecialchars($owner['verification_status']); ?>
                                </div>
                            </div>
                            <div class="input-box">
                                <span class="details">Identity Document</span>
                                <?php if ($owner['identity_document']): ?>
                                    <div class="document-links">
                                        <a href="<?php echo htmlspecialchars($owner['identity_document']); ?>" target="_blank">View Current</a>
                                    </div>
                                <?php endif; ?>
                                <input type="file" name="identity_document" accept=".pdf,.jpg,.jpeg,.png">
                            </div>
                            <div class="input-box">
                                <span class="details">Commercial Document</span>
                                <?php if ($owner['commercial_document']): ?>
                                    <div class="document-links">
                                        <a href="<?php echo htmlspecialchars($owner['commercial_document']); ?>" target="_blank">View Current</a>
                                    </div>
                                <?php endif; ?>
                                <input type="file" name="commercial_document" accept=".pdf,.jpg,.jpeg,.png">
                            </div>
                        </div>
                        <div class="button-container">
                            <button type="button" class="btn btn-edit" onclick="toggleEditMode()">Edit Profile</button>
                            <button type="submit" class="btn btn-save" id="saveBtn" disabled>Save Changes</button>
                            <button type="button" class="btn btn-delete" onclick="confirmDelete()">Delete Account</button>
                        </div>
                    </form>
                    <form id="deleteForm" method="post" action="process.php" style="display: none;">
                        <input type="hidden" name="action" value="delete_profile">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    </form>
                </div>
            </div>
        </main>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function toggleEditMode() {
            const inputs = document.querySelectorAll('#profileForm input:not([type="file"]), #profileForm textarea');
            const saveBtn = document.getElementById('saveBtn');
            const isDisabled = inputs[0].disabled;

            inputs.forEach(input => {
                input.disabled = !isDisabled;
            });
            saveBtn.disabled = isDisabled;
        }

        function validateProfileForm() {
            const phone = document.querySelector('input[name="phone"]').value;
            const email = document.querySelector('input[name="email"]').value;
            const phoneRegex = /^[0-9]{10}$/;
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            if (!phoneRegex.test(phone)) {
                Swal.fire('Error', 'Please enter a valid 10-digit phone number.', 'error');
                return false;
            }
            if (!emailRegex.test(email)) {
                Swal.fire('Error', 'Please enter a valid email address.', 'error');
                return false;
            }
            return true;
        }

        function confirmDelete() {
            Swal.fire({
                title: 'Are you sure?',
                text: 'This will permanently delete your account and associated vehicles. This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#DB504A',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('deleteForm').submit();
                }
            });
        }

        setTimeout(() => {
            const alerts = document.querySelectorAll('.custom-alert');
            alerts.forEach(alert => alert.style.display = 'none');
        }, 5000);

        const allSideMenu = document.querySelectorAll('.sidebar a');
        allSideMenu.forEach(item => {
            item.addEventListener('click', () => {
                allSideMenu.forEach(i => i.classList.remove('active'));
                item.classList.add('active');
            });
        });
    </script>
</body>
</html>
<?php
$conn->close();
?>
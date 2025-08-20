<?php
session_start();
if (!isset($_SESSION['owner_id'])) {
    header("Location: login.php");
    exit;
}

// Initialize database connection
$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    error_log("Notifications DB Connection Error: " . $conn->connect_error);
    die("Connection error: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$owner_id = (int)$_SESSION['owner_id'];

// Handle search
$search_query = "";
$search_param = "";
if (isset($_POST['search']) && !empty(trim($_POST['search']))) {
    $search_param = "%" . trim($_POST['search']) . "%";
    $search_query = "AND (LOWER(n.title) LIKE LOWER(?) OR LOWER(n.content) LIKE LOWER(?) OR LOWER(n.type) LIKE LOWER(?) OR LOWER(n.status) LIKE LOWER(?))";
}

// Pagination
$per_page = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $per_page;

// Count total records
$count_sql = "
    SELECT COUNT(*) as total 
    FROM notifications n 
    JOIN user_types ut ON n.notification_id = ut.notification_id 
    WHERE ut.owner_id = ? $search_query
";
$count_stmt = $conn->prepare($count_sql);
if ($search_query) {
    $count_stmt->bind_param("issss", $owner_id, $search_param, $search_param, $search_param, $search_param);
} else {
    $count_stmt->bind_param("i", $owner_id);
}
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();
$total_pages = ceil($total_records / $per_page);

// Fetch notifications
$sql = "
    SELECT n.notification_id, n.title, n.content, n.sent_date, n.status, n.type 
    FROM notifications n 
    JOIN user_types ut ON n.notification_id = ut.notification_id 
    WHERE ut.owner_id = ? $search_query
    ORDER BY n.sent_date DESC
    LIMIT ? OFFSET ?
";
$stmt = $conn->prepare($sql);
if ($search_query) {
    $stmt->bind_param("issssii", $owner_id, $search_param, $search_param, $search_param, $search_param, $per_page, $offset);
} else {
    $stmt->bind_param("iii", $owner_id, $per_page, $offset);
}
$stmt->execute();
$result = $stmt->get_result();

// Fetch unread notifications count
$unread_count = 0;
$unread_stmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM notifications n 
    JOIN user_types ut ON n.notification_id = ut.notification_id 
    WHERE ut.owner_id = ? AND n.status IN ('pending', 'sent')
");
if ($unread_stmt) {
    $unread_stmt->bind_param("i", $owner_id);
    if ($unread_stmt->execute()) {
        $unread_count = $unread_stmt->get_result()->fetch_row()[0];
    } else {
        error_log("Sidebar Unread Count Execute Error: " . $unread_stmt->error);
    }
    $unread_stmt->close();
} else {
    error_log("Sidebar Unread Count Prepare Error: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications</title>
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
            --grey: #eee;
            --dark-grey: #AAAAAA;
            --dark: #342E37;
            --red: #DB504A;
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
            color: #3b60f7;
            text-align: center;
        }
        .sidebar a {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: #333;
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 8px;
            transition: 0.3s;
            font-size: 16px;
            position: relative;
        }
        .sidebar a.active, .sidebar a:hover {
            background-color: #e6f2ff;
            color: #3b60f7;
        }
        .sidebar i {
            margin-right: 10px;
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
            display: flex;
            flex-wrap: wrap;
            grid-gap: 24px;
            margin-top: 24px;
            width: 100%;
            color: var(--dark);
        }
        #content main .table-data > div {
            border-radius: 20px;
            background: var(--light);
            padding: 24px;
            overflow-x: auto;
            width: 100%;
        }
        #content main .table-data .head {
            justify-content: space-between;
            display: flex;
            align-items: center;
            grid-gap: 16px;
            margin-bottom: 24px;
        }
        #content main .table-data .head h3 {
            font-size: 24px;
            font-weight: 600;
        }
        #content main .table-data .head .form-input {
            position: relative;
            display: flex;
            align-items: center;
        }
        #content main form .form-input {
            display: flex;
            align-items: center;
            height: 36px;
        }
        #content main form .form-input input {
            flex-grow: 1;
            padding: 0 16px;
            height: 100%;
            border: none;
            background: var(--grey);
            border-radius: 36px 0 0 36px;
            outline: none;
            width: 100%;
            color: var(--dark);
        }
        #content main form .form-input button {
            width: 36px;
            height: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            background: var(--blue);
            color: var(--light);
            font-size: 18px;
            border: none;
            outline: none;
            border-radius: 36px;
            cursor: pointer;
        }
        #content main .table-data .Table table {
            width: 100%;
            border-collapse: collapse;
        }
        #content main .table-data .Table table th {
            padding-bottom: 12px;
            font-size: 13px;
            text-align: left;
            border-bottom: 1px solid var(--grey);
        }
        #content main .table-data .Table table td {
            padding: 16px 0;
        }
        #content main .table-data .Table table tbody tr:hover {
            background: var(--grey);
        }
        .pagination {
            margin-top: 20px;
            display: flex;
            justify-content: center;
            grid-gap: 10px;
        }
        .pagination a {
            padding: 8px 16px;
            border-radius: 5px;
            background: var(--light);
            color: var(--dark);
            text-decoration: none;
            border: 1px solid var(--dark-grey);
        }
        .pagination a.active,
        .pagination a:hover {
            background: var(--blue);
            color: var(--light);
        }
        .custom-alert {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            padding: 15px 30px;
            border-radius: 8px;
            color: var(--light);
            font-size: 16px;
            font-weight: 500;
            text-align: center;
            z-index: 10000;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            opacity: 0;
            animation: fadeIn 0.4s ease-out forwards;
        }
        .custom-alert.success {
            background: #28a745;
        }
        .custom-alert.error {
            background: var(--red);
        }
        @keyframes fadeIn {
            from { opacity: 0; top: 10px; }
            to { opacity: 1; top: 20px; }
        }
        .action-buttons button {
            background: none;
            border: none;
            cursor: pointer;
            margin-right: 10px;
        }
        .action-buttons .read-btn i {
            color: #28a745;
            font-size: 18px;
        }
        .action-buttons .delete-btn i {
            color: var(--red);
            font-size: 18px;
        }
        .action-buttons .view-btn i {
            color: var(--blue);
            font-size: 18px;
        }
        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 999;
        }
        .modal {
            background: var(--light);
            padding: 25px 30px;
            border-radius: 10px;
            max-width: 600px;
            width: 90%;
            box-shadow: 0 0 15px rgba(0,0,0,0.3);
            position: relative;
            text-align: left;
            max-height: 80vh;
            overflow-y: auto;
        }
        .close-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            cursor: pointer;
            font-size: 20px;
            border: none;
            background: none;
            color: var(--dark);
        }
        .modal h2 {
            margin-top: 0;
            color: var(--dark);
        }
        .modal p {
            margin: 20px 0;
            font-size: 16px;
            color: var(--dark);
        }
        .modal .button {
            display: flex;
            gap: 10px;
        }
        .modal .button input {
            height: 45px;
            width: 100%;
            border-radius: 5px;
            border: none;
            color: var(--light);
            font-size: 18px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .modal .button input.cancel {
            background: var(--red);
        }
        .modal .button input.confirm {
            background: var(--blue);
        }
        @media (max-width: 584px) {
            .sidebar {
                width: 200px;
            }
            #content {
                padding: 20px;
                margin-left: 200px;
            }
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
                    <h1>Notifications</h1>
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
                <div class="Table">
                    <div class="head">
                        <h3>Notification List</h3>
                        <form method="post" action="">
                            <div class="form-input">
                                <input type="search" name="search" placeholder="Search by title, content, type, or status..." value="<?php echo isset($_POST['search']) ? htmlspecialchars($_POST['search']) : ''; ?>">
                                <button type="submit" class="search-btn"><i class='bx bx-search'></i></button>
                            </div>
                        </form>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Sent Date</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['notification_id']); ?></td>
                                        <td><?php echo htmlspecialchars($row['title']); ?></td>
                                        <td><?php echo htmlspecialchars($row['sent_date']); ?></td>
                                        <td><?php echo htmlspecialchars($row['type']); ?></td>
                                        <td><?php echo htmlspecialchars($row['status']); ?></td>
                                        <td class="action-buttons">
                                            <button class="view-btn" onclick="viewNotification(<?php echo htmlspecialchars($row['notification_id']); ?>, '<?php echo htmlspecialchars(addslashes($row['title'])); ?>', '<?php echo htmlspecialchars(addslashes($row['content'])); ?>')" title="View Notification">
                                                <i class='bx bxs-message'></i>
                                            </button>
                                            <?php if ($row['status'] != 'read'): ?>
                                                <button class="read-btn" onclick="confirmAction(<?php echo htmlspecialchars($row['notification_id']); ?>, 'mark_read')" title="Mark as Read">
                                                    <i class='bx bxs-check-circle'></i>
                                                </button>
                                            <?php endif; ?>
                                            <button class="delete-btn" onclick="confirmAction(<?php echo htmlspecialchars($row['notification_id']); ?>, 'delete')" title="Delete Notification">
                                                <i class='bx bx-trash'></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6">No notifications found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?><?php echo isset($_POST['search']) ? '&search=' . urlencode($_POST['search']) : ''; ?>">Previous</a>
                            <?php endif; ?>
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <a href="?page=<?php echo $i; ?><?php echo isset($_POST['search']) ? '&search=' . urlencode($_POST['search']) : ''; ?>" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                            <?php endfor; ?>
                            <?php if ($page < $total_pages): ?>
                                <a href="?page=<?php echo $page + 1; ?><?php echo isset($_POST['search']) ? '&search=' . urlencode($_POST['search']) : ''; ?>">Next</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="overlay" id="confirmModal">
                <div class="modal">
                    <button class="close-btn" onclick="closeConfirmModal()">×</button>
                    <h2>Confirm Action</h2>
                    <p id="confirmMessage"></p>
                    <div class="button">
                        <input type="button" value="Cancel" class="cancel" onclick="closeConfirmModal()">
                        <input type="button" value="Confirm" class="confirm" id="confirmActionBtn">
                    </div>
                </div>
            </div>

            <div class="overlay" id="viewModal">
                <div class="modal">
                    <button class="close-btn" onclick="closeViewModal()">×</button>
                    <h2 id="viewTitle"></h2>
                    <p id="viewContent"></p>
                </div>
            </div>
        </main>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        let actionUrl = '';
        let formData = '';

        function openConfirmModal(message, url, data) {
            console.log('Opening confirm modal with message:', message, 'url:', url);
            document.getElementById('confirmMessage').textContent = message;
            actionUrl = url;
            formData = data;
            document.getElementById('confirmModal').style.display = 'flex';
        }

        function closeConfirmModal() {
            document.getElementById('confirmModal').style.display = 'none';
            document.getElementById('confirmMessage').textContent = '';
            actionUrl = '';
            formData = '';
        }

        function confirmAction(id, type) {
            console.log('confirmAction called with id:', id, 'type:', type);
            let message = '';
            let action = '';
            if (type === 'mark_read') {
                message = 'Are you sure you want to mark this notification as read?';
                action = 'mark_notification_read';
            } else if (type === 'delete') {
                message = 'Are you sure you want to delete this notification?';
                action = 'delete_notification';
            }
            const formData = `
                <input type="hidden" name="action" value="${action}">
                <input type="hidden" name="notification_id" value="${id}">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            `;
            openConfirmModal(message, 'process.php', formData);
        }

        document.getElementById('confirmActionBtn').addEventListener('click', () => {
            console.log('Confirm button clicked, submitting to:', actionUrl, 'with data:', formData);
            const form = document.createElement('form');
            form.method = 'post';
            form.action = actionUrl;
            form.innerHTML = formData;
            document.body.appendChild(form);
            form.submit();
        });

        function viewNotification(id, title, content) {
            console.log('viewNotification called with id:', id, 'title:', title);
            document.getElementById('viewTitle').textContent = title;
            document.getElementById('viewContent').textContent = content;
            document.getElementById('viewModal').style.display = 'flex';

            // Send request to update status to delivered
            fetch('process.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=mark_notification_delivered&notification_id=${id}&csrf_token=<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>`
            })
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    Swal.fire('Error', data.error, 'error');
                } else {
                    console.log('Notification status updated to delivered');
                    // Optionally refresh the page to show updated status
                    // window.location.reload();
                }
            })
            .catch(error => {
                Swal.fire('Error', 'Failed to update notification status.', 'error');
                console.error('Error:', error);
            });
        }

        function closeViewModal() {
            document.getElementById('viewModal').style.display = 'none';
            document.getElementById('viewTitle').textContent = '';
            document.getElementById('viewContent').textContent = '';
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

        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', e => e.stopPropagation());
        });

        document.querySelectorAll('.overlay').forEach(overlay => {
            overlay.addEventListener('click', e => {
                if (e.target === overlay) {
                    closeConfirmModal();
                    closeViewModal();
                }
            });
        });
    </script>
</body>
</html>
<?php
$stmt->close();
$conn->close();
?>
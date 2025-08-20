<?php
session_start();
if (!isset($_SESSION['driver_id'])) {
    header("Location: login.php");
    exit;
}

try {
    $pdo = new PDO("mysql:host=localhost;dbname=rentaldb;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log("Payments DB Connection Error: " . $e->getMessage());
    die("Connection error: " . $e->getMessage());
}

$driver_id = (int)$_SESSION['driver_id'];
$stmt = $pdo->prepare("
    SELECT 
        p.payment_id, 
        p.rental_id, 
        p.amount, 
        p.method, 
        p.payment_date, 
        p.status,
        CONCAT(v.brand, ' ', v.model) AS vehicle_name,
        CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
        c.email AS customer_email,
        c.phone AS customer_phone,
        CONCAT(d.first_name, ' ', d.last_name) AS driver_name
    FROM payments p 
    JOIN rentals r ON p.rental_id = r.rental_id 
    LEFT JOIN vehicles v ON r.vehicle_id = v.vehicle_id
    LEFT JOIN customers c ON r.customer_id = c.customer_id
    LEFT JOIN drivers d ON r.driver_id = d.driver_id
    WHERE r.driver_id = ?
");
$stmt->execute([$driver_id]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Payments</title>
    <link href='https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css' rel='stylesheet'>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        a { text-decoration: none; }
        li { list-style: none; }
        :root {
            --poppins: Arial, sans-serif;
            --lato: Arial, sans-serif;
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
            min-height: 100vh;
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
            text-decoration: none;
            color: #333;
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 8px;
            transition: 0.3s;
            font-size: 16px;
        }
        .sidebar a.active, .sidebar a:hover {
            background-color: #e6f2ff;
            color: var(--blue);
        }
        .sidebar i { margin-right: 10px; }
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
        .custom-alert.success { background: #28a745; }
        .custom-alert.error { background: var(--red); }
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
        .action-buttons .invoice-btn i {
            color: #28a745;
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
        .invoice-modal {
            max-width: 800px;
            width: 95%;
            padding: 0;
            background: #fff;
            border-radius: 0;
        }
        .invoice-container {
            padding: 30px;
            font-family: var(--lato);
            color: #000;
        }
        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid var(--blue);
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .invoice-header h1 {
            font-family: var(--poppins);
            font-size: 28px;
            color: var(--blue);
            margin: 0;
        }
        .invoice-details {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        .invoice-details div {
            width: 45%;
        }
        .invoice-details h3 {
            font-family: var(--poppins);
            font-size: 16px;
            margin-bottom: 10px;
            color: var(--dark);
        }
        .invoice-details p {
            margin: 5px 0;
            font-size: 14px;
        }
        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .invoice-table th, .invoice-table td {
            border: 1px solid var(--dark-grey);
            padding: 10px;
            text-align: left;
            font-size: 14px;
        }
        .invoice-table th {
            background: var(--blue);
            color: var(--light);
            font-family: var(--poppins);
        }
        .invoice-table td {
            background: var(--light);
        }
        .invoice-total {
            text-align: right;
            margin-bottom: 20px;
        }
        .invoice-total p {
            font-size: 16px;
            margin: 5px 0;
        }
        .invoice-total .total {
            font-weight: 700;
            font-size: 18px;
            color: var(--blue);
        }
        .invoice-signature {
            margin-top: 30px;
            text-align: right;
        }
        .invoice-signature img {
            width: 150px;
            height: auto;
        }
        .print-btn {
            display: block;
            margin: 20px auto;
            padding: 10px 20px;
            background: var(--blue);
            color: var(--light);
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .print-btn:hover {
            background: #2a7cc7;
        }
        @media print {
            @page { margin: 1cm; }
            body * {
                visibility: hidden;
            }
            .invoice-modal, .invoice-modal * {
                visibility: visible;
            }
            .invoice-modal {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                max-width: 100%;
                margin: 0;
                padding: 0;
                box-shadow: none;
                border: none;
                background: #fff;
                overflow: visible;
            }
            .invoice-container {
                padding: 20px;
                width: 100%;
                background: #fff;
                color: #000;
            }
            .close-btn, .print-btn {
                display: none;
            }
            .invoice-table th {
                background: #000;
                color: #fff;
            }
            .invoice-table td {
                background: #fff;
            }
            .invoice-header, .invoice-details, .invoice-total, .invoice-signature {
                color: #000;
            }
        }
        @media (max-width: 584px) {
            .sidebar { width: 200px; }
            #content { padding: 20px; margin-left: 200px; }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>Driver Portal</h2>
        <a href="index.php"><i class='bx bxs-dashboard'></i>Dashboard</a>
        <a href="profile.php"><i class='bx bxs-user'></i>Profile</a>
        <a href="trips.php"><i class='bx bxs-calendar-check'></i>Trips</a>
        <a href="payments.php" class="active"><i class='bx bxs-wallet'></i>Payments</a>
        <a href="issues.php"><i class='bx bxs-error'></i>Issues</a>
        <a href="logout.php"><i class='bx bxs-log-out-circle'></i>Logout</a>
    </div>

    <section id="content">
        <main>
            <div class="head-title">
                <div class="left">
                    <h1>Payments</h1>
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
                    <table>
                        <thead>
                            <tr>
                                <th>Payment ID</th>
                                <th>Rental ID</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Payment Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($payments)): ?>
                                <tr><td colspan="7">No payments recorded.</td></tr>
                            <?php else: ?>
                                <?php foreach ($payments as $payment): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($payment['payment_id']); ?></td>
                                        <td><?php echo htmlspecialchars($payment['rental_id']); ?></td>
                                        <td><?php echo htmlspecialchars(number_format($payment['amount'], 2)); ?></td>
                                        <td><?php echo htmlspecialchars($payment['method']); ?></td>
                                        <td><?php echo htmlspecialchars($payment['payment_date']); ?></td>
                                        <td><?php echo htmlspecialchars($payment['status']); ?></td>
                                        <td class="action-buttons">
                                            <?php if ($payment['status'] === 'Completed'): ?>
                                                <button class="invoice-btn" onclick="openInvoiceModal(
                                                    '<?php echo htmlspecialchars($payment['payment_id'], ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($payment['rental_id'], ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($payment['vehicle_name'] ?? 'N/A', ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($payment['customer_name'] ?? 'N/A', ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($payment['customer_email'] ?? 'N/A', ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($payment['customer_phone'] ?? 'N/A', ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($payment['driver_name'] ?? 'No Driver', ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($payment['payment_date'], ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($payment['method'], ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($payment['amount'], ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($payment['status'], ENT_QUOTES); ?>'
                                                )" title="View Invoice">
                                                    <i class='bx bx-receipt'></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="overlay" id="invoiceModal">
                <div class="modal invoice-modal">
                    <button class="close-btn" onclick="closeInvoiceModal()">×</button>
                    <div class="invoice-container">
                        <div class="invoice-header">
                            <h1>Invoice</h1>
                            <div>
                                <p><strong>Memoire Rentals</strong></p>
                                <p>123 Business Street, Algiers, Algeria</p>
                                <p>Email: contact@memoire-rentals.com</p>
                                <p>Phone: +213 123 456 789</p>
                            </div>
                        </div>
                        <div class="invoice-details">
                            <div>
                                <h3>Billed To</h3>
                                <p id="invoice_customer_name"></p>
                                <p id="invoice_customer_email"></p>
                                <p id="invoice_customer_phone"></p>
                            </div>
                            <div>
                                <h3>Invoice Details</h3>
                                <p>Invoice #: <span id="invoice_id"></span></p>
                                <p>Rental ID: <span id="invoice_rental_id"></span></p>
                                <p>Date: <?php echo date('Y-m-d'); ?></p>
                                <p>Status: <span id="invoice_status"></span></p>
                            </div>
                        </div>
                        <table class="invoice-table">
                            <thead>
                                <tr>
                                    <th>Description</th>
                                    <th>Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Vehicle</td>
                                    <td id="invoice_vehicle"></td>
                                </tr>
                                <tr>
                                    <td>Driver</td>
                                    <td id="invoice_driver"></td>
                                </tr>
                                <tr>
                                    <td>Payment Date</td>
                                    <td id="invoice_payment_date"></td>
                                </tr>
                                <tr>
                                    <td>Payment Method</td>
                                    <td id="invoice_method"></td>
                                </tr>
                                <tr>
                                    <td>Amount (DZD)</td>
                                    <td id="invoice_amount"></td>
                                </tr>
                                <tr>
                                    <td>Tax (0%)</td>
                                    <td>0.00 DZD</td>
                                </tr>
                            </tbody>
                        </table>
                        <div class="invoice-total">
                            <p>Subtotal: <span id="invoice_subtotal"></span> DZD</p>
                            <p>Tax: 0.00 DZD</p>
                            <p class="total">Total: <span id="invoice_total"></span> DZD</p>
                        </div>
                        <div class="invoice-signature">
                            <p>Authorized Signature:</p>
                            <img src="assets/signature.png" alt="Company Signature" onerror="this.src='https://via.placeholder.com/150x50?text=Signature'">
                        </div>
                    </div>
                    <button class="print-btn" onclick="printInvoice()">Print Invoice</button>
                </div>
            </div>
        </main>
    </section>

    <script>
        function openInvoiceModal(id, rental_id, vehicle, customer_name, customer_email, customer_phone, driver, payment_date, method, amount, status) {
            console.log('Opening invoice modal with ID:', id);
            document.getElementById('invoice_id').textContent = id;
            document.getElementById('invoice_rental_id').textContent = rental_id;
            document.getElementById('invoice_vehicle').textContent = vehicle;
            document.getElementById('invoice_customer_name').textContent = customer_name;
            document.getElementById('invoice_customer_email').textContent = customer_email;
            document.getElementById('invoice_customer_phone').textContent = customer_phone;
            document.getElementById('invoice_driver').textContent = driver;
            document.getElementById('invoice_payment_date').textContent = payment_date;
            document.getElementById('invoice_method').textContent = method;
            document.getElementById('invoice_amount').textContent = parseFloat(amount).toFixed(2);
            document.getElementById('invoice_status').textContent = status;
            document.getElementById('invoice_subtotal').textContent = parseFloat(amount).toFixed(2);
            document.getElementById('invoice_total').textContent = parseFloat(amount).toFixed(2);
            document.getElementById('invoiceModal').style.display = 'flex';
        }

        function closeInvoiceModal() {
            document.getElementById('invoiceModal').style.display = 'none';
        }

        function printInvoice() {
            console.log('Printing invoice...');
            window.print();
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
                    closeInvoiceModal();
                }
            });
        });
    </script>
</body>
</html>
<?php
$pdo = null;
?>
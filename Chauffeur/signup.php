<?php
session_start();
if (isset($_SESSION['driver_id'])) {
    header("Location: index.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    die("Connection error: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $address = trim($_POST['address']) ?: null;
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = password_hash(trim($_POST['password']), PASSWORD_BCRYPT);
    $license_number = trim($_POST['license_number']);
    $birth_date = !empty(trim($_POST['birth_date'])) ? trim($_POST['birth_date']) : null;
    $gender = !empty(trim($_POST['gender'])) ? trim($_POST['gender']) : null;
    $license_type = trim($_POST['license_type']) ?: null;
    $experience_years = !empty(trim($_POST['experience_years'])) ? (int)trim($_POST['experience_years']) : null;
    $license_document = null; // Handle file upload later if needed
    $registration_date = date('Y-m-d');

    // Check for duplicate email or username
    $check_sql = "SELECT driver_id FROM drivers WHERE email = ? OR username = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ss", $email, $username);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows > 0) {
        $error = "Email or username already exists.";
        $check_stmt->close();
    } else {
        $check_stmt->close();
        $sql = "INSERT INTO drivers (first_name, last_name, address, phone, email, username, password, license_number, registration_date, birth_date, gender, license_type, availability, experience_years, verification_status, license_document) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Available', ?, 'Pending', ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssssssssis", $first_name, $last_name, $address, $phone, $email, $username, $password, $license_number, $registration_date, $birth_date, $gender, $license_type, $experience_years, $license_document);
        if ($stmt->execute()) {
            $_SESSION['success'] = "Account created successfully. Please log in.";
            header("Location: login.php");
            exit;
        } else {
            $error = "Failed to create account.";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Sign Up</title>
    <link href='https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="../style.css">
    <style>
        .signup-container {
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 5px;
        }
        .user-details {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }
        .input-box {
            flex: 1 1 45%;
        }
        .input-box span.details {
            display: block;
            margin-bottom: 10px;
            font-weight: 500;
        }
        .input-box input, .input-box select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        .button input {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
        }
        .error {
            color: #721c24;
            background: #f8d7da;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .login-link {
            text-align: center;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="signup-container">
        <h2>Driver Sign Up</h2>
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="post">
            <div class="user-details">
                <div class="input-box">
                    <span class="details">First Name</span>
                    <input type="text" name="first_name" required>
                </div>
                <div class="input-box">
                    <span class="details">Last Name</span>
                    <input type="text" name="last_name" required>
                </div>
                <div class="input-box">
                    <span class="details">Address</span>
                    <input type="text" name="address">
                </div>
                <div class="input-box">
                    <span class="details">Phone</span>
                    <input type="text" name="phone" required>
                </div>
                <div class="input-box">
                    <span class="details">Email</span>
                    <input type="email" name="email" required>
                </div>
                <div class="input-box">
                    <span class="details">Username</span>
                    <input type="text" name="username" required>
                </div>
                <div class="input-box">
                    <span class="details">Password</span>
                    <input type="password" name="password" required>
                </div>
                <div class="input-box">
                    <span class="details">License Number</span>
                    <input type="text" name="license_number" required>
                </div>
                <div class="input-box">
                    <span class="details">Birth Date</span>
                    <input type="date" name="birth_date">
                </div>
                <div class="input-box">
                    <span class="details">Gender</span>
                    <select name="gender">
                        <option value="">Select Gender</option>
                        <option value="M">Male</option>
                        <option value="F">Female</option>
                    </select>
                </div>
                <div class="input-box">
                    <span class="details">License Type</span>
                    <input type="text" name="license_type">
                </div>
                <div class="input-box">
                    <span class="details">Experience Years</span>
                    <input type="number" name="experience_years" min="0">
                </div>
            </div>
            <div class="button">
                <input type="submit" value="Sign Up">
            </div>
        </form>
        <div class="login-link">
            <p>Already have an account? <a href="login.php">Log In</a></p>
        </div>
    </div>
</body>
</html>
<?php
$conn->close();
?>
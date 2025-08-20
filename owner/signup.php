<?php
session_start();
if (isset($_SESSION['owner_id'])) {
    header("Location: index.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    die("Connection error: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid CSRF token.";
    } else {
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $address = trim($_POST['address']) ?: null;
        $phone = trim($_POST['phone']);
        $email = trim($_POST['email']);
        $username = trim($_POST['username']);
        $password = password_hash(trim($_POST['password']), PASSWORD_BCRYPT);
        $bank_account = trim($_POST['bank_account']) ?: null;
        $verification_status = 'Pending';
        $registration_date = date('Y-m-d');

        // File uploads
        function uploadFile($file, $field_name, $target_dir = "Uploads/documents/") {
            if (!$file || $file['size'] == 0) {
                return null;
            }
            $allowed_types = ['application/pdf', 'image/jpeg', 'image/png'];
            $max_size = 2 * 1024 * 1024;
            if (!in_array($file['type'], $allowed_types) || $file['size'] > $max_size) {
                return false;
            }
            $filename = uniqid() . "_" . basename($file['name']);
            $target_path = $target_dir . $filename;
            if (move_uploaded_file($file['tmp_name'], $target_path)) {
                return $target_path;
            }
            return false;
        }

        $identity_document = uploadFile($_FILES['identity_document'], 'identity_document');
        $commercial_document = uploadFile($_FILES['commercial_document'], 'commercial_document');
        if ($identity_document === false || $commercial_document === false) {
            $error = "Invalid document format or size exceeded.";
        } else {
            $stmt = $conn->prepare("SELECT owner_id FROM owners WHERE email = ? OR username = ?");
            $stmt->bind_param("ss", $email, $username);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $error = "Email or username already exists.";
            } else {
                $stmt->close();
                $stmt = $conn->prepare("INSERT INTO owners (first_name, last_name, address, phone, email, username, password, registration_date, identity_document, commercial_document, bank_account, verification_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssssssssss", $first_name, $last_name, $address, $phone, $email, $username, $password, $registration_date, $identity_document, $commercial_document, $bank_account, $verification_status);
                if ($stmt->execute()) {
                    $_SESSION['success'] = "Registration successful. Please log in.";
                    header("Location: login.php");
                    exit;
                } else {
                    $error = "Failed to register.";
                }
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Sign Up</title>
    <link href='https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="style.css">
    <style>
        body { display: flex; justify-content: center; align-items: center; height: 100vh; background: var(--grey); }
        .signup-container { background: var(--light); padding: 40px; border-radius: 10px; box-shadow: 0 0 15px rgba(0,0,0,0.2); width: 100%; max-width: 600px; }
        .signup-container h2 { text-align: center; margin-bottom: 20px; color: var(--dark); }
        .signup-container .user-details { display: flex; flex-wrap: wrap; justify-content: space-between; }
        .signup-container .input-box { margin-bottom: 15px; width: calc(50% - 10px); }
        .signup-container .input-box span { display: block; font-weight: 500; margin-bottom: 5px; }
        .signup-container .input-box input, .signup-container .input-box select { width: 100%; padding: 10px; border: 1px solid var(--dark-grey); border-radius: 5px; font-size: 16px; }
        .signup-container .input-box input[type="file"] { padding: 10px 0; }
        .signup-container .button input { width: 100%; padding: 10px; background: var(--blue); color: var(--light); border: none; border-radius: 5px; font-size: 18px; cursor: pointer; }
        .signup-container .button input:hover { background: #2a7cc7; }
        .signup-container .error { color: var(--red); text-align: center; margin-bottom: 20px; }
        .signup-container .login-link { text-align: center; margin-top: 20px; }
        .signup-container .login-link a { color: var(--blue); }
        @media (max-width: 584px) { .signup-container .input-box { width: 100%; } }
    </style>
</head>
<body>
    <div class="signup-container">
        <h2>Owner Sign Up</h2>
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="post" action="signup.php" enctype="multipart/form-data" onsubmit="return validateSignupForm()">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <div class="user-details">
                <div class="input-box">
                    <span>First Name</span>
                    <input type="text" name="first_name" pattern="[A-Za-z\s]{1,50}" required>
                </div>
                <div class="input-box">
                    <span>Last Name</span>
                    <input type="text" name="last_name" pattern="[A-Za-z\s]{1,50}" required>
                </div>
                <div class="input-box">
                    <span>Address</span>
                    <input type="text" name="address">
                </div>
                <div class="input-box">
                    <span>Phone</span>
                    <input type="tel" name="phone" pattern="[0-9]{10,20}" required>
                </div>
                <div class="input-box">
                    <span>Email</span>
                    <input type="email" name="email" required>
                </div>
                <div class="input-box">
                    <span>Username</span>
                    <input type="text" name="username" pattern="[A-Za-z0-9_]{3,50}" required>
                </div>
                <div class="input-box">
                    <span>Password</span>
                    <input type="password" name="password" pattern=".{8,}" required>
                </div>
                <div class="input-box">
                    <span>Bank Account</span>
                    <input type="text" name="bank_account" pattern="[A-Za-z0-9]{1,100}">
                </div>
                <div class="input-box">
                    <span>Identity Document (PDF/Image, max 2MB)</span>
                    <input type="file" name="identity_document" accept=".pdf,.jpg,.jpeg,.png">
                </div>
                <div class="input-box">
                    <span>Commercial Document (PDF/Image, max 2MB)</span>
                    <input type="file" name="commercial_document" accept=".pdf,.jpg,.jpeg,.png">
                </div>
            </div>
            <div class="button">
                <input type="submit" value="Sign Up">
            </div>
        </form>
        <div class="login-link">
            Already have an account? <a href="login.php">Log In</a>
        </div>
    </div>

    <script>
        function validateSignupForm() {
            const first_name = document.querySelector('input[name="first_name"]').value;
            const last_name = document.querySelector('input[name="last_name"]').value;
            const email = document.querySelector('input[name="email"]').value;
            const phone = document.querySelector('input[name="phone"]').value;
            const username = document.querySelector('input[name="username"]').value;
            const password = document.querySelector('input[name="password"]').value;
            const bank_account = document.querySelector('input[name="bank_account"]').value;
            const identity_document = document.querySelector('input[name="identity_document"]').files[0];
            const commercial_document = document.querySelector('input[name="commercial_document"]').files[0];

            if (!/^[A-Za-z\s]{1,50}$/.test(first_name) || !/^[A-Za-z\s]{1,50}$/.test(last_name)) {
                alert('Names must contain letters and spaces only, up to 50 characters.');
                return false;
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                alert('Please enter a valid email address.');
                return false;
            }
            if (!/^[0-9]{10,20}$/.test(phone)) {
                alert('Please enter a valid 10-20 digit phone number.');
                return false;
            }
            if (!/^[A-Za-z0-9_]{3,50}$/.test(username)) {
                alert('Username must be 3-50 characters, letters, numbers, or underscores.');
                return false;
            }
            if (password.length < 8) {
                alert('Password must be at least 8 characters.');
                return false;
            }
            if (bank_account && !/^[A-Za-z0-9]{1,100}$/.test(bank_account)) {
                alert('Bank account must be up to 100 alphanumeric characters.');
                return false;
            }
            if (identity_document && identity_document.size > 2 * 1024 * 1024) {
                alert('Identity document must not exceed 2MB.');
                return false;
            }
            if (commercial_document && commercial_document.size > 2 * 1024 * 1024) {
                alert('Commercial document must not exceed 2MB.');
                return false;
            }
            return true;
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>
<?php
ob_start();
session_start();

if (!isset($_SESSION['created'])) {
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}

require_once 'db_connection.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $identifier = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_STRING); // Changed to allow username
        $password = trim($_POST['password'] ?? '');

        if (empty($identifier) || empty($password)) {
            $errors[] = 'Please enter both email/username and password';
        } else {
            try {
                // Determine if the identifier is an email
                $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL);
                $queryField = $isEmail ? 'email' : 'username';
                $stmt = $pdo->prepare("SELECT customer_id, first_name, last_name, password FROM customers WHERE $queryField = ?");
                $stmt->execute([$identifier]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user && password_verify($password, $user['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['customer_id'] = $user['customer_id'];
                    $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                    $_SESSION['loggedin'] = true;
                    $_SESSION['first_name'] = $user['first_name'];
                    header('Location: index.php'); // Redirect to index.php
                    exit;
                } else {
                    $errors[] = 'Incorrect email/username or password';
                }
            } catch (PDOException $e) {
                $errors[] = 'Database error. Please try again later.';
            }
        }
    } elseif ($action === 'signup') {
        $first_name = filter_var(trim($_POST['first_name'] ?? ''), FILTER_SANITIZE_STRING);
        $last_name = filter_var(trim($_POST['last_name'] ?? ''), FILTER_SANITIZE_STRING);
        $address = filter_var(trim($_POST['address'] ?? ''), FILTER_SANITIZE_STRING);
        $phone = preg_replace('/\s+/', '', trim($_POST['phone'] ?? ''));
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $username = filter_var(trim($_POST['username'] ?? ''), FILTER_SANITIZE_STRING);
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $birth_date = $_POST['birth_date'] ?? '';
        $gender = $_POST['gender'] ?? '';
        $driver_license_number = filter_var(trim($_POST['driver_license_number'] ?? ''), FILTER_SANITIZE_STRING);
        $license_expiry_date = $_POST['license_expiry_date'] ?? '';
        $license_document = null;
        $identity_document = null;

        // Validate required fields (Step 1, Step 2, and identity document)
        if (empty($first_name) || empty($last_name) || empty($address) || empty($phone) || empty($email) || empty($username) || empty($password) || empty($birth_date) || empty($gender) || empty($_FILES['identity_document']['name'])) {
            $errors[] = 'Please fill in all required fields';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format';
        } elseif ($password !== $confirm_password) {
            $errors[] = 'Passwords do not match';
        } elseif (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters';
        } elseif (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must include numbers';
        } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password)) {
            $errors[] = 'Password must include uppercase and lowercase letters';
        } elseif (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
            $errors[] = 'Password must include at least one special character';
        } elseif (!preg_match('/^\d{10}$/', $phone)) {            $errors[] = 'Phone number must be exactly 10 digits';
        } elseif (strlen($username) < 3) {
            $errors[] = 'Username must be at least 3 characters';
        } else {
            // Validate age (must be >= 20 years)
            $dob = new DateTime($birth_date);
            $today = new DateTime();
            $age = $today->diff($dob)->y;

            if ($age < 20) {
                $errors[] = 'You must be at least 20 years old';
            }

            // Check if email or username exists
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE email = ? OR username = ?');
            $stmt->execute([$email, $username]);
            if ($stmt->fetchColumn() > 0) {
                $errors[] = 'Email or username already exists';
            }

            // Validate Step 3 fields only if provided
            if (!empty($driver_license_number) || !empty($_FILES['license_document']['name']) || !empty($license_expiry_date)) {
                // If any Step 3 field is provided, all must be valid
                if (empty($driver_license_number)) {
                    $errors[] = 'Driver\'s license number is required if other license fields are provided';
                }
                if (empty($_FILES['license_document']['name'])) {
                    $errors[] = 'Driver\'s license document is required if other license fields are provided';
                }
                if (empty($license_expiry_date)) {
                    $errors[] = 'License expiry date is required if other license fields are provided';
                } else {
                    // Validate license expiry date (must have more than 2 years remaining)
                    $expiry_date = new DateTime($license_expiry_date);
                    $min_date = (new DateTime())->modify('+2 years');
                    if ($expiry_date <= $min_date) {
                        $errors[] = 'License expiry date must have more than 2 years remaining';
                    }
                    if ($expiry_date < $today) {
                        $errors[] = 'License expiry date cannot be in the past';
                    }
                }
            }

            // Handle identity document file
            if (!empty($_FILES['identity_document']['name'])) {
                $file = $_FILES['identity_document'];
                $allowed = ['application/pdf', 'image/jpeg', 'image/png'];
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);
                if (!in_array($mime, $allowed)) {
                    $errors[] = 'Invalid identity document type. Only PDF, JPG, or PNG allowed.';
                } elseif ($file['size'] > 5 * 1024 * 1024) {
                    $errors[] = 'Identity document too large. Maximum size is 5MB.';
                } elseif ($file['error'] !== UPLOAD_ERR_OK) {
                    $errors[] = 'Identity document upload failed. Please try again.';
                } else {
                    $upload_dir = '../Uploads/identity/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    $file_name = uniqid('identity_') . '-' . basename($file['name']);
                    $file_path = $upload_dir . $file_name;
                    if (move_uploaded_file($file['tmp_name'], $file_path)) {
                        $identity_document = $file_path;
                    } else {
                        $errors[] = 'Failed to save identity document.';
                    }
                }
            }

            // Handle driver's license file (if provided)
            if (!empty($_FILES['license_document']['name'])) {
                $file = $_FILES['license_document'];
                $allowed = ['application/pdf', 'image/jpeg', 'image/png'];
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);
                if (!in_array($mime, $allowed)) {
                    $allowed[] = 'application/pdf';
                    $allowed[] = 'image/png';
                    $allowed[] = 'image/jpeg';
                    $allowed[] = 'image/gif';
                }
                if (!in_array($mime, $allowed)) {
                    $errors[] = 'Invalid file type. Only PDF, JPG, or PNG allowed.';
                } elseif ($file['size'] > 5 * 1024 * 1024) {
                    $errors[] = 'File too large. Maximum size is 5MB.';
                } elseif ($file['error'] !== UPLOAD_ERR_OK) {
                    $errors[] = 'File upload failed. Please try again.';
                } else {
                    $upload_dir = 'Uploads/licenses/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    $file_name = uniqid() . '-' . basename($file['name']);
                    $file_path = $upload_dir . $file_name;
                    if (move_uploaded_file($file['tmp_name'], $file_path)) {
                        $license_document = $file_path;
                    } else {
                        $errors[] = 'Failed to save the file.';
                    }
                }
            }

            // Insert user if no errors
            if (empty($errors)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT); // this is for hashed password
                $stmt = $pdo->prepare('
                    INSERT INTO customers (first_name, last_name, address, identity_document, phone, email, username, password, registration_date, birth_date, gender, driver_license_number, license_document, license_expiry_date)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), ?, ?, ?, ?, ?)
                ');
                try {
                    $stmt->execute([
                        $first_name, $last_name, $address, $identity_document, $phone, $email, $username, $hashed_password,
                        $birth_date, $gender, $driver_license_number ?: null, $license_document, $license_expiry_date ?: null
                    ]);

                    $new_user_id = $pdo->lastInsertId();
                    session_regenerate_id(true);
                    $_SESSION['customer_id'] = $new_user_id;
                    $_SESSION['user_name'] = $first_name . ' ' . $last_name;
                    $_SESSION['loggedin'] = true;
                    $_SESSION['first_name'] = $first_name;
                    header('Location: index.php'); // Redirect to index.php
                    exit;
                } catch (PDOException $e) {
                    $errors[] = 'Error during registration. Please try again later.';
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <title>Sign in & Sign up Form</title>
    <style>
        @import url("https://fonts.googleapis.com/css2?family=Poppins:wght@200;300;400;500;600;700;800&display=swap");

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body,
        input,
        select {
            font-family: "Poppins", sans-serif;
        }

        .container {
            position: relative;
            width: 100%;
            background-color: #fff;
            min-height: 100vh;
            overflow: hidden;
        }

        .forms-container {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
        }

        .signin-signup {
            position: absolute;
            top: 50%;
            transform: translate(-50%, -50%);
            left: 75%;
            width: 50%;
            transition: left 1s 0.7s ease-in-out, top 1s 0.7s ease-in-out;
            display: grid;
            grid-template-columns: 1fr;
            z-index: 5;
        }

        form {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            padding: 0rem 5rem;
            transition: all 0.2s 0.7s;
            grid-column: 1 / 2;
            grid-row: 1 / 2;
            position: relative;
        }

        form.sign-in-form {
            z-index: 2;
        }

        form.sign-up-form {
            opacity: 0;
            z-index: 1;
            max-height: 70vh;
            overflow-y: auto;
            padding: 1rem 5rem 2rem;
        }

        form.sign-up-form::-webkit-scrollbar {
            width: 0;
        }

        form.sign-up-form {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        .container.sign-up-mode .signin-signup {
            left: 25%;
            top: 48%;
        }

        .title {
            font-size: 2.2rem;
            color: #444;
            margin-bottom: 10px;
        }

        .input-field {
            max-width: 250px;
            width: 100%;
            background-color: #f0f0f0;
            margin: 10px 0;
            height: 40px;
            border-radius: 45px;
            display: grid;
            grid-template-columns: 15% 70% 15%;
            padding: 0 0.4rem;
            position: relative;
        }

        .input-field i {
            text-align: center;
            line-height: 40px;
            color: #acacac;
            transition: 0.5s;
            font-size: 0.9rem;
        }

        .input-field input,
        .input-field select {
            background: none;
            outline: none;
            border: none;
            line-height: 1;
            font-weight: 500;
            font-size: 0.9rem;
            color: #333;
        }

        .input-field input::placeholder,
        .input-field select::placeholder {
            color: #aaa;
            font-weight: 400;
            font-size: 0.9rem;
        }

        .input-field input[type="file"] {
            padding-top: 10px;
        }

        .input-field .toggle-password {
            cursor: pointer;
            text-align: center;
            line-height: 40px;
            color: #acacac;
            font-size: 0.9rem;
        }

        .input-pair {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            max-width: 520px;
            width: 100%;
        }

        .input-pair .input-field {
            max-width: 250px;
        }

        .field-note {
            font-size: 0.8rem;
            color: #dc2626;
            margin-top: -5px;
            margin-bottom: 10px;
            max-width: 250px;
            width: 100%;
            text-align: left;
        }

        .field-note.valid {
            color: #047857;
        }

        .field-error {
            font-size: 0.8rem;
            color: #dc2626;
            margin-top: -5px;
            margin-bottom: 10px;
            max-width: 250px;
            width: 100%;
            text-align: left;
            display: none;
            transition: opacity 0.5s;
        }

        .field-error.active {
            display: block;
            opacity: 1;
        }

        .field-error.fading {
            opacity: 0;
        }

        .forgot-password-btn {
            color: #666;
            font-size: 0.75rem;
            text-decoration: underline;
            font-weight: 400;
            margin: 10px 0;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .forgot-password-btn:hover {
            color: #333;
        }

        .notification-container {
            position: absolute;
            top: 10px;
            left: 50%;
            transform: translateX(-50%);
            width: 100%;
            max-width: 300px;
            z-index: 1000;
            pointer-events: none;
        }

        .notification {
            background: #fff;
            color: #dc2626;
            padding: 10px 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            font-size: 0.9rem;
            text-align: center;
            opacity: 1;
            transition: opacity 0.5s ease-in-out;
            position: relative;
        }

        .notification.fading {
            opacity: 0;
        }

        .password-requirements {
            max-width: 250px;
            width: 100%;
            margin-top: -5px;
            margin-bottom: 10px;
        }

        .password-requirements li {
            font-size: 0.8rem;
            color: #000;
            list-style: none;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 5px;
        }

        .password-requirements li .icon-circle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background-color: #f0f0f0;
            transition: background-color 0.3s ease;
        }

        .password-requirements li i {
            font-size: 0.8rem;
            transition: color 0.3s ease;
        }

        .password-requirements li.valid .icon-circle {
            background-color: #d1fae5;
        }

        .password-requirements li.valid i {
            color: #047857;
        }

        .password-requirements li.invalid .icon-circle {
            background-color: #fee2e2;
        }

        .password-requirements li.invalid i {
            color: #dc2626;
        }

        .social-text {
            padding: 0.7rem 0;
            font-size: 0.9rem;
            max-width: 250px;
            width: 100%;
            text-align: center;
        }

        .social-media {
            display: flex;
            justify-content: center;
            max-width: 250px;
            width: 100%;
            margin-bottom: 10px;
        }

        .social-icon {
            height: 40px;
            width: 40px;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 0.45rem;
            color: #333;
            border-radius: 50%;
            border: 1px solid #333;
            text-decoration: none;
            font-size: 0.9rem;
            transition: 0.3s;
        }

        .social-icon:hover {
            color: #4481eb;
            border-color: #4481eb;
        }

        .btn {
            width: 130px;
            background-color: #5995fd;
            border: none;
            outline: none;
            height: 40px;
            border-radius: 40px;
            color: #fff;
            text-transform: uppercase;
            font-weight: 500;
            font-size: 0.9rem;
            margin: 10px 0;
            cursor: pointer;
            transition: 0.5s;
        }

        .btn:hover {
            background-color: #4d84e2;
        }

        .btn.back {
            background-color: #ccc;
        }

        .btn.back:hover {
            background-color: #bbb;
        }

        .btn:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }

        .button-group {
            display: flex;
            gap: 20px;
        }

        .step {
            display: none;
        }

        .step.active {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 100%;
        }

        .panels-container {
            position: absolute;
            height: 100%;
            width: 100%;
            top: 0;
            left: 0;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
        }

        .container:before {
            content: "";
            position: absolute;
            height: 2000px;
            width: 2000px;
            top: -10%;
            right: 48%;
            transform: translateY(-50%);
            background-image: linear-gradient(-45deg, #4481eb 0%, #04befe 100%);
            transition: 1.8s ease-in-out;
            border-radius: 50%;
            z-index: 6;
        }

        .image {
            width: 100%;
            transition: transform 1.1s ease-in-out;
            transition-delay: 0.4s;
        }

        .panel {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            justify-content: space-around;
            text-align: center;
            z-index: 6;
        }

        .left-panel {
            pointer-events: all;
            padding: 3rem 17% 2rem 12%;
        }

        .right-panel {
            pointer-events: none;
            padding: 3rem 12% 2rem 17%;
        }

        .panel .content {
            color: #fff;
            transition: transform 0.9s ease-in-out;
            transition-delay: 0.6s;
        }

        .panel h3 {
            font-weight: 600;
            line-height: 1;
            font-size: 1.5rem;
        }

        .panel p {
            font-size: 0.9rem;
            padding: 0.7rem 0;
        }

        .btn.transparent {
            margin: 0;
            background: none;
            border: 2px solid #fff;
            width: 110px;
            height: 35px;
            font-weight: 500;
            font-size: 0.8rem;
        }

        .right-panel .image,
        .right-panel .content {
            transform: translateX(800px);
        }

        .container.sign-up-mode:before {
            transform: translate(100%, -50%);
            right: 52%;
        }

        .container.sign-up-mode .left-panel .image,
        .container.sign-up-mode .left-panel .content {
            transform: translateX(-800px);
        }

        .container.sign-up-mode form.sign-up-form {
            opacity: 1;
            z-index: 2;
        }

        .container.sign-up-mode form.sign-in-form {
            opacity: 0;
            z-index: 1;
        }

        .container.sign-up-mode .right-panel .image,
        .container.sign-up-mode .right-panel .content {
            transform: translateX(0%);
        }

        .container.sign-up-mode .left-panel {
            pointer-events: none;
        }

        .container.sign-up-mode .right-panel {
            pointer-events: all;
        }

        .error, .success {
            display: block;
            margin: 10px 0;
            padding: 8px;
            border-radius: 5px;
            text-align: center;
            width: 100%;
            max-width: 250px;
            font-size: 0.9rem;
        }

        .error {
            background: #fee2e2;
            color: #dc2626;
        }

        .success {
            background: #d1fae5;
            color: #047857;
        }

        .container.no-animation,
        .container.no-animation .signin-signup,
        .container.no-animation .panel .content,
        .container.no-animation .panel .image,
        .container.no-animation form,
        .container.no-animation:before {
            transition: none !important;
        }

        @media (max-width: 870px) {
            .container {
                min-height: 800px;
                height: 100vh;
            }
            .signin-signup {
                width: 100%;
                top: 95%;
                transform: translate(-50%, -100%);
                transition: 1s 0.8s ease-in-out;
            }

            .signin-signup,
            .container.sign-up-mode .signin-signup {
                left: 50%;
                top: 5%;
                transform: translate(-50%, 0);
            }

            form.sign-up-form {
                max-height: 80vh;
                padding: 1rem 3rem 1.5rem;
            }

            .panels-container {
                grid-template-columns: 1fr;
                grid-template-rows: 1fr 2fr 1fr;
            }

            .panel {
                flex-direction: row;
                justify-content: space-around;
                align-items: center;
                padding: 2.5rem 8%;
                grid-column: 1 / 2;
            }

            .right-panel {
                grid-row: 3 / 4;
            }

            .left-panel {
                grid-row: 1 / 2;
            }

            .image {
                width: 200px;
                transition: transform 0.9s ease-in-out;
                transition-delay: 0.6s;
            }

            .panel .content {
                padding-right: 15%;
                transition: transform 0.9s ease-in-out;
                transition-delay: 0.8s;
            }

            .panel h3 {
                font-size: 1.2rem;
            }

            .panel p {
                font-size: 0.7rem;
                padding: 0.5rem 0;
            }

            .btn.transparent {
                width: 100px;
                height: 30px;
                font-size: 0.7rem;
            }

            .container:before {
                width: 1500px;
                height: 1500px;
                transform: translateX(-50%);
                left: 30%;
                bottom: 68%;
                right: initial;
                top: initial;
                transition: 2s ease-in-out;
            }

            .container.sign-up-mode:before {
                transform: translate(-50%, 100%);
                bottom: 32%;
                right: initial;
            }

            .container.sign-up-mode .left-panel .image,
            .container.sign-up-mode .left-panel .content {
                transform: translateY(-300px);
            }

            .container.sign-up-mode .right-panel .image,
            .container.sign-up-mode .right-panel .content {
                transform: translateY(0px);
            }

            .right-panel .image,
            .right-panel .content {
                transform: translateY(300px);
            }

            .input-pair {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .input-pair .input-field {
                max-width: 250px;
            }
        }

        @media (max-width: 570px) {
            form {
                padding: 0 1.5rem;
            }

            form.sign-up-form {
                max-height: 85vh;
                padding: 0.5rem 1.5rem 1rem;
            }

            .image {
                display: none;
            }

            .panel .content {
                padding: 0.5rem 1rem;
            }

            .container {
                padding: 1.5rem;
            }

            .container:before {
                bottom: 72%;
                left: 50%;
            }

            .container.sign-up-mode:before {
                bottom: 28%;
                left: 50%;
            }

            .notification-container {
                max-width: 90%;
            }
        }
    </style>
</head>
<body>
    <div class="container<?php echo isset($_GET['form']) && $_GET['form'] === 'signup' ? ' no-animation' : ''; ?>">
        <div class="forms-container">
            <div class="signin-signup">
                <form action="login.php" method="POST" class="sign-in-form">
                    <h2 class="title">Sign in</h2>
                    <?php if (!empty($errors) && ($_POST['action'] ?? '') === 'login'): ?>
                        <?php foreach ($errors as $error): ?>
                            <span class="error"><?php echo htmlspecialchars($error); ?></span>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <input type="hidden" name="action" value="login">
                    <div class="input-field">
                        <i class="fas fa-user"></i>
                        <input type="text" name="email" placeholder="Email or Username" required />
                    </div>
                    <div class="input-field">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" placeholder="Password" required />
                    </div>
                    <input type="submit" value="Login" class="btn solid" />
                    <a href="forgot_password.php" class="forgot-password-btn">Forgot Password?</a>
                    <p class="social-text">Or Sign in with social platforms</p>
                    <div class="social-media">
                        <a href="#" class="social-icon">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="social-icon">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="social-icon">
                            <i class="fab fa-google"></i>
                        </a>
                        <a href="#" class="social-icon">
                            <i class="fab fa-linkedin-in"></i>
                        </a>
                    </div>
                </form>
                <form action="login.php" method="POST" class="sign-up-form" enctype="multipart/form-data">
                    <div class="notification-container" id="notification-container"></div>
                    <h2 class="title">Sign up</h2>
                    <?php if (!empty($success)): ?>
                        <span class="success"><?php echo htmlspecialchars($success); ?></span>
                    <?php endif; ?>
                    <input type="hidden" name="action" value="signup">
                    <!-- Step 1 -->
                    <div class="step step-1 active">
                        <div class="input-pair">
                            <div class="input-field">
                                <i class="fas fa-user"></i>
                                <input type="text" name="first_name" placeholder="First Name" required />
                            </div>
                            <div class="input-field">
                                <i class="fas fa-user"></i>
                                <input type="text" name="last_name" placeholder="Last Name" required />
                            </div>
                        </div>
                        <div class="input-pair">
                            <div class="input-field">
                                <i class="fas fa-envelope"></i>
                                <input type="email" name="email" id="email" placeholder="Email" required />
                            </div>
                            <span class="field-error" id="email-error"></span>
                            <div class="input-field">
                                <i class="fas fa-user"></i>
                                <input type="text" name="username" id="username" placeholder="Username" required />
                            </div>
                            <span class="field-error" id="username-error"></span>
                        </div>
                        <div class="input-pair">
                            <div class="input-field">
                                <i class="fas fa-lock"></i>
                                <input type="password" name="password" id="password" placeholder="Password" required />
                                <i class="fas fa-eye toggle-password" id="togglePassword"></i>
                            </div>
                            <div class="input-field">
                                <i class="fas fa-lock"></i>
                                <input type="password" name="confirm_password" id="confirmPassword" placeholder="Confirm Password" required />
                                <i class="fas fa-eye toggle-password" id="toggleConfirmPassword"></i>
                            </div>
                        </div>
                        <ul class="password-requirements">
                            <li id="length"><span class="icon-circle"><i class="fas fa-times invalid"></i></span> At least 8 characters</li>
                            <li id="numbers"><span class="icon-circle"><i class="fas fa-times invalid"></i></span> Include numbers</li>
                            <li id="letters"><span class="icon-circle"><i class="fas fa-times invalid"></i></span> Include uppercase and lowercase letters</li>
                            <li id="symbols"><span class="icon-circle"><i class="fas fa-times invalid"></i></span> Include special characters</li>
                        </ul>
                        <button type="button" class="btn next-btn" data-step="1" id="nextStep1" disabled>Next</button>
                    </div>
                    <!-- Step 2 -->
                    <div class="step step-2">
                        <div class="input-pair">
                            <div class="input-field">
                                <i class="fas fa-venus-mars"></i>
                                <select name="gender" id="gender" required>
                                    <option value="" disabled selected>Select Gender</option>
                                    <option value="M">Male</option>
                                    <option value="F">Female</option>
                                </select>
                            </div>
                            <div class="input-field">
                                <i class="fas fa-calendar"></i>
                                <input type="date" name="birth_date" id="birth_date" placeholder="Birth Date" max="2005-05-21" required />
                            </div>
                        </div>
                        <span class="field-note" id="age-note">You must be 20 years or older</span>
                        <div class="input-pair">
                            <div class="input-field">
                                <i class="fas fa-home"></i>
                                <input type="text" name="address" id="address" placeholder="Address" required />
                            </div>
                            <div class="input-field">
                                <i class="fas fa-phone"></i>
                                <input type="tel" name="phone" id="phone" placeholder="Phone Number (10 digits)" required />
                            </div>
                        </div>
                        <span class="field-note" id="phone-note">Must be exactly 10 digits</span>
                        <div class="input-field">
                            <i class="fas fa-id-card"></i>
                            <input type="file" name="identity_document" id="identity_document" accept=".pdf,.jpg,.jpeg,.png" required />
                        </div>
                        <span class="field-note" id="identity-note">Identity Document: PDF, JPG, or PNG, max 5MB</span>
                        <div class="button-group">
                            <button type="button" class="btn back back-btn" data-step="2">Back</button>
                            <button type="button" class="btn next-btn" data-step="2" id="nextStep2" disabled>Next</button>
                        </div>
                    </div>
                    <!-- Step 3 (Optional) -->
                    <div class="step step-3">
                        <div class="input-field">
                            <i class="fas fa-id-card"></i>
                            <input type="text" name="driver_license_number" placeholder="Driver's License Number" maxlength="50" />
                        </div>
                        <small class="field-note">Driver's License Number (optional, max 50 characters)</small>
                        <div class="input-field">
                            <i class="fas fa-file"></i>
                            <input type="file" name="license_document" accept=".pdf,.jpg,.jpeg,.png" />
                        </div>
                        <small class="field-note">Driver's License Document (optional, PDF/JPG/PNG, max 5MB)</small>
                        <div class="input-field">
                            <i class="fas fa-calendar"></i>
                            <input type="date" name="license_expiry_date" placeholder="License Expiry Date" min="2027-04-25" />
                        </div>
                        <small class="field-note">License Expiry Date: Must have more than 2 years remaining (optional)</small>
                        <div class="button-group">
                            <button type="button" class="btn back back-btn" data-step="3">Back</button>
                            <input type="submit" class="btn" value="Sign up" />
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="panels-container">
            <div class="panel left-panel">
                <div class="content">
                    <h3>New here?</h3>
                    <p>Join our vehicle rental platform and start your journey today!</p>
                    <button class="btn transparent" id="sign-up-btn">Sign up</button>
                </div>
                <img src="img/log.svg" class="image" alt="Login Illustration" />
            </div>
            <div class="panel right-panel">
                <div class="content">
                    <h3>One of us?</h3>
                    <p>Sign in to access your dashboard and manage your rentals.</p>
                    <button class="btn transparent" id="sign-in-btn">Sign in</button>
                </div>
                <img src="img/register.svg" class="image" alt="Register Illustration" />
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sign_in_btn = document.querySelector("#sign-in-btn");
            const sign_up_btn = document.querySelector("#sign-up-btn");
            const container = document.querySelector(".container");
            const next_btns = document.querySelectorAll(".next-btn");
            const back_btns = document.querySelectorAll(".back-btn");
            const steps = document.querySelectorAll(".step");

            // Step 1 fields
            const first_name = document.querySelector('input[name="first_name"]');
            const last_name = document.querySelector('input[name="last_name"]');
            const email = document.querySelector('#email');
            const username = document.querySelector('#username');
            const password = document.querySelector('#password');
            const confirmPassword = document.querySelector('#confirmPassword');
            const nextStep1 = document.querySelector('#nextStep1');
            const emailError = document.querySelector('#email-error');
            const usernameError = document.querySelector('#username-error');

            // Step 2 fields
            const gender = document.querySelector('#gender');
            const birth_date = document.querySelector('#birth_date');
            const address = document.querySelector('#address');
            const phone = document.querySelector('#phone');
            const identity_document = document.querySelector('#identity_document');
            const nextStep2 = document.querySelector('#nextStep2');
            const ageNote = document.querySelector('#age-note');
            const phoneNote = document.querySelector('#phone-note');
            const identityNote = document.querySelector('#identity-note');

            // Step 3 fields
            const driver_license_number = document.querySelector('input[name="driver_license_number"]');
            const license_document = document.querySelector('input[name="license_document"]');
            const license_expiry_date = document.querySelector('input[name="license_expiry_date"]');

            // Notification container
            const notificationContainer = document.querySelector('#notification-container');

            // Password visibility toggle
            const togglePassword = document.querySelector('#togglePassword');
            const toggleConfirmPassword = document.querySelector('#toggleConfirmPassword');

            togglePassword.addEventListener('click', () => {
                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                password.setAttribute('type', type);
                togglePassword.classList.toggle('fa-eye');
                togglePassword.classList.toggle('fa-eye-slash');
            });

            toggleConfirmPassword.addEventListener('click', () => {
                const type = confirmPassword.getAttribute('type') === 'password' ? 'text' : 'password';
                confirmPassword.setAttribute('type', type);
                toggleConfirmPassword.classList.toggle('fa-eye');
                toggleConfirmPassword.classList.toggle('fa-eye-slash');
            });

            // Password strength validation
            const lengthReq = document.querySelector('#length');
            const numbersReq = document.querySelector('#numbers');
            const lettersReq = document.querySelector('#letters');
            const symbolsReq = document.querySelector('#symbols');

            // Email and username availability
            let isEmailAvailable = true;
            let isUsernameAvailable = true;

            // Function to create a floating notification
            function createNotification(message) {
                const notification = document.createElement('div');
                notification.classList.add('notification');
                notification.textContent = message;

                const existingNotifications = notificationContainer.querySelectorAll('.notification');
                const offset = existingNotifications.length * 60;
                notification.style.top = `${offset}px`;

                notificationContainer.appendChild(notification);

                setTimeout(() => {
                    notification.classList.add('fading');
                    setTimeout(() => {
                        notification.remove();
                    }, 500);
                }, 3000);
            }

            // Display server-side errors as notifications
            const serverErrors = <?php echo json_encode($errors); ?>;
            if (serverErrors.length > 0 && '<?php echo $_POST['action'] ?? ''; ?>' === 'signup') {
                serverErrors.forEach(error => {
                    createNotification(error);
                });
            }

            // Email validation function
            function isValidEmail(emailStr) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return { valid: emailRegex.test(emailStr), error: 'Invalid email format' };
            }

            // Username validation function
            function isValidUsername(usernameStr) {
                if (usernameStr.length < 3) {
                    return { valid: false, error: 'Username must be at least 3 characters' };
                }
                return { valid: true, error: '' };
            }

            function validateStep1() {
                const isLengthValid = password.value.length >= 8;
                const isNumbersValid = /[0-9]/.test(password.value);
                const isLettersValid = /[A-Z]/.test(password.value) && /[a-z]/.test(password.value);
                const isSymbolsValid = /[!@#$%^&*(),.?":{}|<>]/.test(password.value);
                const isPasswordMatch = password.value === confirmPassword.value && password.value !== '';
                const isFormFilled = first_name.value.trim() !== '' && 
                                    last_name.value.trim() !== '' && 
                                    email.value.trim() !== '' && 
                                    username.value.trim() !== '' && 
                                    password.value.trim() !== '' && 
                                    confirmPassword.value.trim() !== '';

                // Update icons for password requirements
                lengthReq.querySelector('i').classList.toggle('fa-check', isLengthValid);
                lengthReq.querySelector('i').classList.toggle('fa-times', !isLengthValid);
                lengthReq.classList.toggle('valid', isLengthValid);
                lengthReq.classList.toggle('invalid', !isLengthValid);

                numbersReq.querySelector('i').classList.toggle('fa-check', isNumbersValid);
                numbersReq.querySelector('i').classList.toggle('fa-times', !isNumbersValid);
                numbersReq.classList.toggle('valid', isNumbersValid);
                numbersReq.classList.toggle('invalid', !isNumbersValid);

                lettersReq.querySelector('i').classList.toggle('fa-check', isLettersValid);
                lettersReq.querySelector('i').classList.toggle('fa-times', !isLettersValid);
                lettersReq.classList.toggle('valid', isLettersValid);
                lettersReq.classList.toggle('invalid', !isLettersValid);

                symbolsReq.querySelector('i').classList.toggle('fa-check', isSymbolsValid);
                symbolsReq.querySelector('i').classList.toggle('fa-times', !isSymbolsValid);
                symbolsReq.classList.toggle('valid', isSymbolsValid);
                symbolsReq.classList.toggle('invalid', !isSymbolsValid);

                // Enable "Next" button if all fields are filled and password is valid, regardless of email/username validity
                nextStep1.disabled = !(isLengthValid && isNumbersValid && isLettersValid && isSymbolsValid && isPasswordMatch && isFormFilled);
            }

            first_name.addEventListener('input', validateStep1);
            last_name.addEventListener('input', validateStep1);
            email.addEventListener('input', validateStep1);
            username.addEventListener('input', validateStep1);
            password.addEventListener('input', validateStep1);
            confirmPassword.addEventListener('input', validateStep1);

            confirmPassword.addEventListener('input', () => {
                if (password.value !== confirmPassword.value) {
                    confirmPassword.setCustomValidity('Passwords do not match');
                } else {
                    confirmPassword.setCustomValidity('');
                }
                validateStep1();
            });

            function validateStep2() {
                const isFormFilled = gender.value !== '' && 
                                     birth_date.value !== '' && 
                                     address.value.trim() !== '' && 
                                     phone.value.trim() !== '' && 
                                     identity_document.files.length > 0;
                let isAgeValid = false;
                let isPhoneValid = false;

                if (birth_date.value) {
                    const dob = new Date(birth_date.value);
                    const today = new Date();
                    const age = today.getFullYear() - dob.getFullYear();
                    const monthDiff = today.getMonth() - dob.getMonth();
                    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
                        age--;
                    }
                    isAgeValid = age >= 20;
                    ageNote.classList.toggle('valid', isAgeValid);
                } else {
                    ageNote.classList.remove('valid');
                }

                const phoneClean = phone.value.replace(/\s+/g, '');
                isPhoneValid = /^\d{10}$/.test(phoneClean);
                phoneNote.classList.toggle('valid', isPhoneValid);

                const isIdentityValid = identity_document.files.length > 0;
                identityNote.classList.toggle('valid', isIdentityValid);

                nextStep2.disabled = !(isFormFilled && isAgeValid && isPhoneValid && isIdentityValid);
            }

            gender.addEventListener('change', validateStep2);
            birth_date.addEventListener('input', validateStep2);
            address.addEventListener('input', validateStep2);
            phone.addEventListener('input', validateStep2);
            identity_document.addEventListener('change', validateStep2);

            // Function to validate driver's license fields
            function validateLicenseFields() {
                const isLicenseFilled = driver_license_number.value.trim() !== '' && 
                                       license_document.files.length > 0 && 
                                       license_expiry_date.value !== '';
                return isLicenseFilled;
            }

            // Function to validate all required fields (Step 1 and Step 2)
            function validateAllRequiredFields() {
                const isStep1Filled = first_name.value.trim() !== '' && 
                                      last_name.value.trim() !== '' && 
                                      email.value.trim() !== '' && 
                                      username.value.trim() !== '' && 
                                      password.value.trim() !== '' && 
                                      confirmPassword.value.trim() !== '';
                const isStep2Filled = gender.value !== '' && 
                                      birth_date.value !== '' && 
                                      address.value.trim() !== '' && 
                                      phone.value.trim() !== '' && 
                                      identity_document.files.length > 0;
                const isStep1Valid = password.value.length >= 8 && 
                                     /[0-9]/.test(password.value) && 
                                     /[A-Z]/.test(password.value) && 
                                     /[a-z]/.test(password.value) && 
                                     /[!@#$%^&*(),.?":{}|<>]/.test(password.value) && 
                                     password.value === confirmPassword.value;
                const isStep2Valid = (() => {
                    if (birth_date.value) {
                        const dob = new Date(birth_date.value);
                        const today = new Date();
                        const age = today.getFullYear() - dob.getFullYear();
                        const monthDiff = today.getMonth() - dob.getMonth();
                        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
                            age--;
                        }
                        return age >= 20;
                    }
                    return false;
                })();
                const isPhoneValid = /^\d{10}$/.test(phone.value.replace(/\s+/g, ''));
                return isStep1Filled && isStep2Filled && isStep1Valid && isStep2Valid && isPhoneValid;
            }

            // Add event listeners to license fields
            driver_license_number.addEventListener('input', validateLicenseFields);
            license_document.addEventListener('change', validateLicenseFields);
            license_expiry_date.addEventListener('input', validateLicenseFields);

            // Initialize license fields validation
            validateLicenseFields();

            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('form') === 'signup') {
                container.classList.add("sign-up-mode");
                steps.forEach(step => step.classList.remove("active"));
                document.querySelector(".step-1").classList.add("active");
                setTimeout(() => {
                    container.classList.remove("no-animation");
                }, 0);
            }

            sign_up_btn.addEventListener("click", () => {
                container.classList.add("sign-up-mode");
                steps.forEach(step => step.classList.remove("active"));
                document.querySelector(".step-1").classList.add("active");
            });

            sign_in_btn.addEventListener("click", () => {
                container.classList.remove("sign-up-mode");
            });

            next_btns.forEach(btn => {
                btn.addEventListener("click", async () => {
                    const currentStep = parseInt(btn.getAttribute("data-step"));
                    if (currentStep === 1) {
                        // Validate email and username client-side
                        const emailValue = email.value.trim();
                        const usernameValue = username.value.trim();

                        // Check email
                        const emailValidation = isValidEmail(emailValue);
                        if (!emailValidation.valid) {
                            createNotification(emailValidation.error);
                            return;
                        }

                        // Check username
                        const usernameValidation = isValidUsername(usernameValue);
                        if (!usernameValidation.valid) {
                            createNotification(usernameValidation.error);
                            return;
                        }

                        // If both are valid, check availability
                        console.log('Checking availability for:', { email: emailValue, username: usernameValue });
                        try {
                            const response = await fetch('check_availability.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: `email=${encodeURIComponent(emailValue)}&username=${encodeURIComponent(usernameValue)}`
                            });
                            if (!response.ok) {
                                throw new Error(`HTTP error! Status: ${response.status}`);
                            }
                            const data = await response.json();
                            console.log('Availability response:', data);
                            if (data.error) {
                                createNotification(data.error === 'Invalid email format' ? 'Invalid email format' : 
                                                  data.error === 'Username must be at least 3 characters' ? 'Username must be at least 3 characters' : 
                                                  data.error);
                                return;
                            }
                            isEmailAvailable = data.emailAvailable !== false;
                            isUsernameAvailable = data.usernameAvailable !== false;
                            if (!isEmailAvailable || !isUsernameAvailable) {
                                createNotification('Email or username already in use');
                                return;
                            }
                        } catch (error) {
                            console.error('Fetch error:', error);
                            createNotification('Error checking availability');
                            return;
                        }
                    }
                    // Proceed to next step if checks pass
                    steps[currentStep - 1].classList.remove("active");
                    steps[currentStep].classList.add("active");
                });
            });

            back_btns.forEach(btn => {
                btn.addEventListener("click", () => {
                    const currentStep = parseInt(btn.getAttribute("data-step"));
                    steps[currentStep - 1].classList.remove("active");
                    steps[currentStep - 2].classList.add("active");
                });
            });
        });
    </script>
</body>
</html>
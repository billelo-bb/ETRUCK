<?php
ob_start();
session_start();

if (!isset($_SESSION['created'])) {
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}

try {
    $pdo = new PDO("mysql:host=localhost;dbname=rentaldb;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log('Database connection error: ' . $e->getMessage());
    die("Connection error: " . $e->getMessage());
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = filter_var(trim($_POST['first_name'] ?? ''), FILTER_SANITIZE_STRING);
    $last_name = filter_var(trim($_POST['last_name'] ?? ''), FILTER_SANITIZE_STRING);
    $birth_date = $_POST['birth_date'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validate required fields
    if (empty($first_name) || empty($last_name) || empty($birth_date)) {
        $errors[] = 'Please fill in all required fields';
    } elseif (empty($password) || empty($confirm_password)) {
        $errors[] = 'Please enter and confirm your new password';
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
    } else {
        try {
            // Check if owner exists with exact first name, last name, and birth date
            $stmt = $pdo->prepare('SELECT owner_id, COUNT(*) as count FROM owners WHERE first_name = ? AND last_name = ? AND birth_date = ? GROUP BY owner_id');
            $stmt->execute([$first_name, $last_name, $birth_date]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$result || $result['count'] == 0) {
                $errors[] = 'No owner account found with the provided details';
            } elseif ($result['count'] > 1) {
                $errors[] = 'Multiple accounts found. Please contact support';
            } else {
                // Update password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('UPDATE owners SET password = ? WHERE owner_id = ?');
                $stmt->execute([$hashed_password, $result['owner_id']]);
                $success = 'Password reset successfully! You can now log in.';
                // Redirect to owner login after 3 seconds
                header('Refresh: 3; URL=login.php');
            }
        } catch (PDOException $e) {
            error_log('Password reset error: ' . $e->getMessage());
            $errors[] = 'Database error. Please try again later.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <!-- Same Font Awesome CDN as forgot_password_driver.php for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <title>Forgot Password - Owner</title>
    <!-- Identical CSS to forgot_password_driver.php for consistent design -->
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

        form.forgot-password-form {
            z-index: 2;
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

        .btn:disabled {
            background-color: #ccc;
            cursor: not-allowed;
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

            .signin-signup {
                left: 50%;
                top: 5%;
                transform: translate(-50%, 0);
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

            .notification-container {
                max-width: 90%;
            }
        }
    </style>
</head>
<body>
    <!-- Same container structure as forgot_password_driver.php -->
    <div class="container">
        <div class="forms-container">
            <div class="signin-signup">
                <!-- Identical form class and structure -->
                <form action="forgot_password.php" method="POST" class="forgot-password-form">
                    <!-- Same notification container for error/success messages -->
                    <div class="notification-container" id="notification-container"></div>
                    <h2 class="title">New Password</h2>
                    <?php if (!empty($success)): ?>
                        <span class="success"><?php echo htmlspecialchars($success); ?></span>
                    <?php endif; ?>
                    <!-- Same input-pair layout for first_name and last_name -->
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
                    <!-- Same birth_date input with identical styling -->
                    <div class="input-field">
                        <i class="fas fa-calendar"></i>
                        <input type="date" name="birth_date" id="birth_date" placeholder="Birth Date" max="2005-05-10" required />
                    </div>
                    <!-- Same password input with toggle -->
                    <div class="input-field">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" id="password" placeholder="New Password" required />
                        <i class="fas fa-eye toggle-password" id="togglePassword"></i>
                    </div>
                    <!-- Same confirm_password input with toggle -->
                    <div class="input-field">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="confirm_password" id="confirmPassword" placeholder="Confirm Password" required />
                        <i class="fas fa-eye toggle-password" id="toggleConfirmPassword"></i>
                    </div>
                    <!-- Identical password requirements list -->
                    <ul class="password-requirements">
                        <li id="length"><span class="icon-circle"><i class="fas fa-times invalid"></i></span> At least 8 characters</li>
                        <li id="numbers"><span class="icon-circle"><i class="fas fa-times invalid"></i></span> Include numbers</li>
                        <li id="letters"><span class="icon-circle"><i class="fas fa-times invalid"></i></span> Include uppercase and lowercase letters</li>
                        <li id="symbols"><span class="icon-circle"><i class="fas fa-times invalid"></i></span> Include special characters</li>
                    </ul>
                    <!-- Same submit button styling -->
                    <input type="submit" value="Confirm" class="btn solid" id="submitBtn" disabled />
                    <!-- Link to login.php instead of login_driver.php -->
                    <a href="login.php" class="forgot-password-btn">Back to Login</a>
                </form>
            </div>
        </div>

        <!-- Same panel structure with adjusted text for owners -->
        <div class="panels-container">
            <div class="panel left-panel">
                <div class="content">
                    <h3>Reset Your Password</h3>
                    <p>Enter your details to set a new password and regain access to your owner account.</p>
                </div>
                <!-- Same image as forgot_password_driver.php -->
                <img src="img/log.svg" class="image" alt="Reset Password Illustration" />
            </div>
        </div>
    </div>

    <!-- Identical JavaScript for client-side validation -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const first_name = document.querySelector('input[name="first_name"]');
            const last_name = document.querySelector('input[name="last_name"]');
            const birth_date = document.querySelector('#birth_date');
            const password = document.querySelector('#password');
            const confirmPassword = document.querySelector('#confirmPassword');
            const submitBtn = document.querySelector('#submitBtn');
            const togglePassword = document.querySelector('#togglePassword');
            const toggleConfirmPassword = document.querySelector('#toggleConfirmPassword');
            const notificationContainer = document.querySelector('#notification-container');

            // Password requirements
            const lengthReq = document.querySelector('#length');
            const numbersReq = document.querySelector('#numbers');
            const lettersReq = document.querySelector('#letters');
            const symbolsReq = document.querySelector('#symbols');

            // Toggle password visibility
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

            // Create notification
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
            if (serverErrors.length > 0) {
                serverErrors.forEach(error => {
                    createNotification(error);
                });
            }

            // Validate form
            function validateForm() {
                const isLengthValid = password.value.length >= 8;
                const isNumbersValid = /[0-9]/.test(password.value);
                const isLettersValid = /[A-Z]/.test(password.value) && /[a-z]/.test(password.value);
                const isSymbolsValid = /[!@#$%^&*(),.?":{}|<>]/.test(password.value);
                const isPasswordMatch = password.value === confirmPassword.value && password.value !== '';
                const isFormFilled = first_name.value.trim() !== '' && 
                                    last_name.value.trim() !== '' && 
                                    birth_date.value !== '' && 
                                    password.value.trim() !== '' && 
                                    confirmPassword.value.trim() !== '';

                // Update password requirement icons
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

                // Enable submit button
                submitBtn.disabled = !(isLengthValid && isNumbersValid && isLettersValid && isSymbolsValid && isPasswordMatch && isFormFilled);
            }

            // Event listeners for real-time validation
            first_name.addEventListener('input', validateForm);
            last_name.addEventListener('input', validateForm);
            birth_date.addEventListener('input', validateForm);
            password.addEventListener('input', validateForm);
            confirmPassword.addEventListener('input', () => {
                if (password.value !== confirmPassword.value) {
                    confirmPassword.setCustomValidity('Passwords do not match');
                    createNotification('Passwords do not match');
                } else {
                    confirmPassword.setCustomValidity('');
                }
                validateForm();
            });
        });
    </script>
</body>
</html>
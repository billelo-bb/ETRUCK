<?php
ob_start();
session_start();

if (!isset($_SESSION['created'])) {
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}

require_once 'db_connection.php';

$errors = [];
error_log("Page loaded: admin_login.php, method=" . $_SERVER['REQUEST_METHOD']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    error_log("POST received: action=$action");

    if ($action === 'login') {
        $identifier = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_STRING);
        $password = trim($_POST['password'] ?? '');

        if (empty($identifier) || empty($password)) {
            $errors[] = 'Please enter both username and password';
        } else {
            try {
                $stmt = $pdo->prepare("SELECT admin_id, first_name, last_name, password, role FROM administrators WHERE username = ?");
                $stmt->execute([$identifier]);
                $admin = $stmt->fetch(PDO::FETCH_ASSOC);
                error_log("Login attempt: username=$identifier, found=" . ($admin ? 'yes' : 'no') . ", password_match=" . ($admin ? password_verify($password, $admin['password']) : 'no'));

                if ($admin && password_verify($password, $admin['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = $admin['admin_id'];
                    $_SESSION['user_name'] = $admin['first_name'] . ' ' . $admin['last_name'];
                    $_SESSION['loggedin'] = true;
                    $_SESSION['user_type'] = 'admin';
                    $_SESSION['admin_role'] = $admin['role'];
                    header('Location: dashboard.php');
                    exit;
                } else {
                    $errors[] = 'Incorrect username or password';
                }
            } catch (PDOException $e) {
                $errors[] = 'Database error: ' . htmlspecialchars($e->getMessage());
            }
        }
    } elseif ($action === 'signup') {
        $first_name = filter_var(trim($_POST['first_name'] ?? ''), FILTER_SANITIZE_STRING);
        $last_name = filter_var(trim($_POST['last_name'] ?? ''), FILTER_SANITIZE_STRING);
        $address = filter_var(trim($_POST['address'] ?? ''), FILTER_SANITIZE_STRING);
        $phone = filter_var(trim($_POST['phone'] ?? ''), FILTER_SANITIZE_STRING);
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $username = filter_var(trim($_POST['username'] ?? ''), FILTER_SANITIZE_STRING);
        $password = trim($_POST['password'] ?? '');
        $confirm_password = trim($_POST['confirm_password'] ?? '');

        // Validation
        if (empty($first_name) || empty($last_name) || empty($address) || empty($phone) || empty($email) || empty($username) || empty($password)) {
            $errors[] = 'All fields are required';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format';
        } elseif ($password !== $confirm_password) {
            $errors[] = 'Passwords do not match';
        } elseif (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long';
        } else {
            try {
                // Check if username or email already exists
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM administrators WHERE username = ? OR email = ?");
                $stmt->execute([$username, $email]);
                if ($stmt->fetchColumn() > 0) {
                    $errors[] = 'Username or email already exists';
                } else {
                    // Insert new admin
                    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("INSERT INTO administrators (first_name, last_name, address, phone, email, username, password, role) VALUES (?, ?, ?, ?, ?, ?, ?, 'Admin')");
                    $stmt->execute([$first_name, $last_name, $address, $phone, $email, $username, $hashed_password]);
                    error_log("Sign-up successful: username=$username, email=$email");
                    $errors[] = 'Sign-up successful! Please log in.';
                    // Redirect to login form or clear form
                    header('Location: admin_login.php');
                    exit;
                }
            } catch (PDOException $e) {
                $errors[] = 'Database error: ' . htmlspecialchars($e->getMessage());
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
    <title>Admin Login & Sign Up</title>
    <style>
        @import url("https://fonts.googleapis.com/css2?family=Poppins:wght@200;300;400;500;600;700;800&display=swap");

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body,
        input {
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
            transition: 1s 0.7s ease-in-out;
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
            overflow: hidden;
            grid-column: 1 / 2;
            grid-row: 1 / 2;
        }

        form.sign-up-form {
            opacity: 0;
            z-index: 1;
        }

        form.sign-in-form {
            z-index: 2;
        }

        .title {
            font-size: 2.2rem;
            color: #444;
            margin-bottom: 10px;
        }

        .input-field {
            max-width: 380px;
            width: 100%;
            background-color: #f0f0f0;
            margin: 10px 0;
            height: 55px;
            border-radius: 55px;
            display: grid;
            grid-template-columns: 15% 70% 15%;
            padding: 0 0.4rem;
            position: relative;
        }

        .input-field i {
            text-align: center;
            line-height: 55px;
            color: #acacac;
            transition: 0.5s;
            font-size: 1.1rem;
        }

        .input-field input {
            background: none;
            outline: none;
            border: none;
            line-height: 1;
            font-weight: 600;
            font-size: 1.1rem;
            color: #333;
        }

        .input-field input::placeholder {
            color: #aaa;
            font-weight: 500;
        }

        .input-field .toggle-password {
            cursor: pointer;
            text-align: center;
            line-height: 55px;
            color: #acacac;
            font-size: 1.1rem;
        }

        .btn {
            width: 150px;
            background-color: #5995fd;
            border: none;
            outline: none;
            height: 49px;
            border-radius: 49px;
            color: #fff;
            text-transform: uppercase;
            font-weight: 600;
            margin: 10px 0;
            cursor: pointer;
            transition: 0.5s;
        }

        .btn:hover {
            background-color: #4d84e2;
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
            font-size: 0.95rem;
            padding: 0.7rem 0;
        }

        .btn.transparent {
            margin: 0;
            background: none;
            border: 2px solid #fff;
            width: 130px;
            height: 41px;
            font-weight: 600;
            font-size: 0.8rem;
        }

        .right-panel .content {
            transform: translateX(800px);
        }

        .container.sign-up-mode:before {
            transform: translate(100%, -50%);
            right: 52%;
        }

        .container.sign-up-mode .left-panel .content {
            transform: translateX(-800px);
        }

        .container.sign-up-mode .signin-signup {
            left: 25%;
        }

        .container.sign-up-mode form.sign-up-form {
            opacity: 1;
            z-index: 2;
        }

        .container.sign-up-mode form.sign-in-form {
            opacity: 0;
            z-index: 1;
        }

        .container.sign-up-mode .right-panel .content {
            transform: translateX(0%);
        }

        .container.sign-up-mode .left-panel {
            pointer-events: none;
        }

        .container.sign-up-mode .right-panel {
            pointer-events: all;
        }

        .error {
            display: block;
            margin: 10px 0;
            padding: 10px;
            border-radius: 5px;
            text-align: center;
            width: 100%;
            max-width: 300px;
            font-size: 0.9rem;
            background: #fee2e2;
            color: #dc2626;
        }

        .notification-container {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            width: 100%;
            max-width: 400px;
            z-index: 1000;
            pointer-events: none;
        }

        .notification {
            background: #fff;
            color: #dc2626;
            padding: 10px 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            font-size: 0.9rem;
            text-align: center;
            opacity: 1;
            transition: opacity 0.5s ease-in-out;
        }

        .notification.fading {
            opacity: 0;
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
                width: 110px;
                height: 35px;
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

            .container.sign-up-mode .left-panel .content {
                transform: translateY(200px);
            }

            .container.sign-up-mode .signin-signup {
                top: 5%;
                transform: translate(-50%, 0);
            }
        }

        @media (max-width: 570px) {
            form {
                padding: 0 1.5rem;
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
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="forms-container">
            <div class="signin-signup">
                <!-- Sign In Form -->
                <form action="admin_login.php" method="POST" class="sign-in-form" autocomplete="off">
                    <h2 class="title">Sign in</h2>
                    <?php if (!empty($errors) && ($_POST['action'] ?? '') === 'login'): ?>
                        <?php foreach ($errors as $error): ?>
                            <span class="error"><?php echo htmlspecialchars($error); ?></span>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <input type="hidden" name="action" value="login">
                    <div class="input-field">
                        <i class="fas fa-user"></i>
                        <input type="text" name="email" placeholder="Username" required autocomplete="off" />
                    </div>
                    <div class="input-field">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" id="login-password" placeholder="Password" required autocomplete="off" />
                        <i class="fas fa-eye toggle-password" id="toggleLoginPassword"></i>
                    </div>
                    <input type="submit" value="Login" class="btn solid" />
                </form>
                <!-- Sign Up Form -->
                <form action="admin_login.php" method="POST" class="sign-up-form" autocomplete="off">
                    <h2 class="title">Sign up</h2>
                    <?php if (!empty($errors) && ($_POST['action'] ?? '') === 'signup'): ?>
                        <?php foreach ($errors as $error): ?>
                            <span class="error"><?php echo htmlspecialchars($error); ?></span>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <input type="hidden" name="action" value="signup">
                    <div class="input-field">
                        <i class="fas fa-user"></i>
                        <input type="text" name="first_name" placeholder="First Name" required autocomplete="off" />
                    </div>
                    <div class="input-field">
                        <i class="fas fa-user"></i>
                        <input type="text" name="last_name" placeholder="Last Name" required autocomplete="off" />
                    </div>
                    <div class="input-field">
                        <i class="fas fa-map-marker-alt"></i>
                        <input type="text" name="address" placeholder="Address" required autocomplete="off" />
                    </div>
                    <div class="input-field">
                        <i class="fas fa-phone"></i>
                        <input type="text" name="phone" placeholder="Phone" required autocomplete="off" />
                    </div>
                    <div class="input-field">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email" placeholder="Email" required autocomplete="off" />
                    </div>
                    <div class="input-field">
                        <i class="fas fa-user"></i>
                        <input type="text" name="username" placeholder="Username" required autocomplete="off" />
                    </div>
                    <div class="input-field">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" id="signup-password" placeholder="Password" required autocomplete="off" />
                        <i class="fas fa-eye toggle-password" id="toggleSignupPassword"></i>
                    </div>
                    <div class="input-field">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="confirm_password" id="confirm-password" placeholder="Confirm Password" required autocomplete="off" />
                        <i class="fas fa-eye toggle-password" id="toggleConfirmPassword"></i>
                    </div>
                    <input type="submit" value="Sign Up" class="btn solid" />
                </form>
            </div>
        </div>

        <div class="panels-container">
            <div class="panel left-panel">
                <div class="content">
                    <h3>New Admin?</h3>
                    <p>Create an account to join the admin team.</p>
                    <button class="btn transparent" id="sign-up-btn">Sign up</button>
                </div>
            </div>
            <div class="panel right-panel">
                <div class="content">
                    <h3>Already an Admin?</h3>
                    <p>Sign in to access the admin dashboard.</p>
                    <button class="btn transparent" id="sign-in-btn">Sign in</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sign_in_btn = document.querySelector("#sign-in-btn");
            const sign_up_btn = document.querySelector("#sign-up-btn");
            const container = document.querySelector(".container");
            const loginPassword = document.querySelector("#login-password");
            const toggleLoginPassword = document.querySelector("#toggleLoginPassword");
            const signupPassword = document.querySelector("#signup-password");
            const toggleSignupPassword = document.querySelector("#toggleSignupPassword");
            const confirmPassword = document.querySelector("#confirm-password");
            const toggleConfirmPassword = document.querySelector("#toggleConfirmPassword");
            const notificationContainer = document.querySelector(".notification-container") || document.createElement("div");

            if (!notificationContainer.classList.contains("notification-container")) {
                notificationContainer.classList.add("notification-container");
                document.body.appendChild(notificationContainer);
            }

            sign_up_btn.addEventListener('click', () => {
                container.classList.add("sign-up-mode");
            });

            sign_in_btn.addEventListener('click', () => {
                container.classList.remove("sign-up-mode");
            });

            toggleLoginPassword.addEventListener("click", () => {
                const type = loginPassword.getAttribute("type") === "password" ? "text" : "password";
                loginPassword.setAttribute("type", type);
                toggleLoginPassword.classList.toggle("fa-eye");
                toggleLoginPassword.classList.toggle("fa-eye-slash");
            });

            toggleSignupPassword.addEventListener("click", () => {
                const type = signupPassword.getAttribute("type") === "password" ? "text" : "password";
                signupPassword.setAttribute("type", type);
                toggleSignupPassword.classList.toggle("fa-eye");
                toggleSignupPassword.classList.toggle("fa-eye-slash");
            });

            toggleConfirmPassword.addEventListener("click", () => {
                const type = confirmPassword.getAttribute("type") === "password" ? "text" : "password";
                confirmPassword.setAttribute("type", type);
                toggleConfirmPassword.classList.toggle("fa-eye");
                toggleConfirmPassword.classList.toggle("fa-eye-slash");
            });

            function createNotification(message) {
                const notification = document.createElement("div");
                notification.classList.add("notification");
                notification.textContent = message;

                const existingNotifications = notificationContainer.querySelectorAll(".notification");
                const offset = existingNotifications.length * 60;
                notification.style.top = `${offset}px`;

                notificationContainer.appendChild(notification);

                setTimeout(() => {
                    notification.classList.add("fading");
                    setTimeout(() => {
                        notification.remove();
                    }, 500);
                }, 3000);
            }

            const serverErrors = <?php echo json_encode($errors); ?>;
            if (serverErrors.length > 0) {
                serverErrors.forEach(error => {
                    createNotification(error);
                });
            }
        });
    </script>
</body>
</html>
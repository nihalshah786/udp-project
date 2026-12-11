<?php
session_start();
require_once __DIR__ . '/config/database.php';

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {

        $error = "Please enter a valid email and password.";

    } else {

        try {

            /*
             * STEP 1: Check Admin Account
             */
            $stmt = $conn->prepare(
                "SELECT id, name, email, password
                 FROM admins
                 WHERE email = ?
                 LIMIT 1"
            );

            if (!$stmt) {
                throw new RuntimeException("Admin query could not be prepared.");
            }

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $result = $stmt->get_result();
            $admin = $result->fetch_assoc();

            $stmt->close();

            if ($admin && password_verify($password, $admin['password'])) {

                // Clear previous User session
                unset(
                    $_SESSION['user_id'],
                    $_SESSION['user_name'],
                    $_SESSION['user_email']
                );

                session_regenerate_id(true);

                // Set Admin session
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['admin_email'] = $admin['email'];

                header("Location: admin/dashboard.php");
                exit;
            }

            /*
             * STEP 2: Check User Account
             */
            $stmt = $conn->prepare(
                "SELECT id, name, email, password
                 FROM users
                 WHERE email = ?
                 LIMIT 1"
            );

            if (!$stmt) {
                throw new RuntimeException("User query could not be prepared.");
            }

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $result = $stmt->get_result();
            $user = $result->fetch_assoc();

            $stmt->close();

            if ($user && password_verify($password, $user['password'])) {

                // Clear previous Admin session
                unset(
                    $_SESSION['admin_id'],
                    $_SESSION['admin_name'],
                    $_SESSION['admin_email']
                );

                session_regenerate_id(true);

                // Set User session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];

                header("Location: index.php");
                exit;
            }

            $error = "Invalid email or password.";

        } catch (Throwable $e) {

            error_log("Login error: " . $e->getMessage());
            $error = "Something went wrong. Please try again.";
        }
    }
}

// Registration success message
$registered = isset($_GET['registered']) && $_GET['registered'] === '1';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login | TechNova</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 25px 15px;

    background: linear-gradient(
        120deg,
        #eaf1ff,
        #f1eaff,
        #e5faff
    );

    background-size: 300% 300%;
    animation: backgroundMove 12s ease infinite;
    overflow-x: hidden;
    position: relative;
}

@keyframes backgroundMove {
    0% {
        background-position: 0% 50%;
    }

    50% {
        background-position: 100% 50%;
    }

    100% {
        background-position: 0% 50%;
    }
}

/* Floating circles */
.circle {
    position: fixed;
    border-radius: 50%;
    filter: blur(2px);
    opacity: 0.5;
    pointer-events: none;
    animation: float 9s ease-in-out infinite;
}

.circle.one {
    width: 180px;
    height: 180px;
    background: #9bb8ff;
    top: 5%;
    left: 8%;
}

.circle.two {
    width: 230px;
    height: 230px;
    background: #c6a5ff;
    bottom: 5%;
    right: 8%;
    animation-delay: -4s;
}

@keyframes float {
    0%, 100% {
        transform: translateY(0);
    }

    50% {
        transform: translateY(-30px);
    }
}

/* Login card */
.container {
    width: 100%;
    max-width: 430px;
    position: relative;
    z-index: 1;
    padding: 35px;

    background: rgba(255, 255, 255, 0.94);
    border-radius: 22px;

    box-shadow: 0 18px 55px rgba(45, 65, 120, 0.15);

    animation: appear 0.7s ease;
}

@keyframes appear {
    from {
        opacity: 0;
        transform: translateY(20px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Logo */
.logo {
    text-align: center;
    margin-bottom: 27px;
}

.logo h1 {
    font-size: 30px;
    color: #2860f5;
    margin-bottom: 8px;
}

.logo p {
    font-size: 13px;
    color: #7b8498;
}

/* Heading */
h2 {
    text-align: center;
    color: #202a40;
    font-size: 23px;
    margin-bottom: 24px;
}

/* Input fields */
.field {
    margin-bottom: 20px;
}

label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    color: #252f43;
    margin-bottom: 8px;
}

input {
    width: 100%;
    padding: 13px;

    border: 1px solid #d8dfec;
    border-radius: 9px;

    font-size: 14px;
    outline: none;
    background: #fbfcff;

    transition: 0.25s;
}

input:focus {
    border-color: #3263f5;
    box-shadow: 0 0 0 3px rgba(50, 99, 245, 0.1);
    background: white;
}

/* Password show/hide */
.password-box {
    position: relative;
}

.password-box input {
    padding-right: 65px;
}

.toggle {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);

    border: none;
    background: transparent;
    color: #315efb;

    font-weight: bold;
    cursor: pointer;
    font-size: 12px;
}

/* Login button */
.submit-btn {
    width: 100%;
    padding: 14px;

    border: none;
    border-radius: 9px;

    background: linear-gradient(
        100deg,
        #2860f5,
        #7746ef
    );

    color: white;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;

    margin-top: 7px;
    transition: 0.25s;
}

.submit-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(65, 80, 220, 0.25);
}

/* Error message */
.errors {
    background: #fff0f0;
    color: #b42332;
    border: 1px solid #ffd0d0;

    padding: 12px 15px;
    border-radius: 9px;
    margin-bottom: 18px;

    font-size: 13px;
    line-height: 1.7;
}

/* Registration success */
.success {
    background: #eafaf0;
    color: #187443;
    border: 1px solid #bce8cb;

    padding: 12px 15px;
    border-radius: 9px;
    margin-bottom: 18px;

    font-size: 13px;
    text-align: center;
}

/* Register link */
.register {
    text-align: center;
    margin-top: 22px;

    font-size: 14px;
    color: #6f7890;
}

.register a {
    color: #2860f5;
    text-decoration: none;
    font-weight: bold;
}

.register a:hover {
    text-decoration: underline;
}

/* Mobile responsive */
@media (max-width: 480px) {
    .container {
        padding: 27px 21px;
    }

    .logo h1 {
        font-size: 27px;
    }

    .circle.one {
        width: 120px;
        height: 120px;
    }

    .circle.two {
        width: 150px;
        height: 150px;
    }
}
</style>
</head>

<body>

<div class="circle one"></div>
<div class="circle two"></div>

<div class="container">

    <div class="logo">
        <h1>TechNova</h1>
        <p>Your technology, your future.</p>
    </div>

    <h2>Welcome Back!</h2>

    <?php if ($registered): ?>
        <div class="success">
            Account created successfully! Please login.
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="errors">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <div class="field">
            <label for="email">Email Address</label>

            <input
                type="email"
                id="email"
                name="email"
                placeholder="Enter your email"
                value="<?= e($email) ?>"
                maxlength="150"
                autocomplete="username"
                required
            >
        </div>

        <div class="field">
            <label for="password">Password</label>

            <div class="password-box">

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                >

                <button
                    type="button"
                    class="toggle"
                    id="togglePassword"
                >
                    Show
                </button>

            </div>
        </div>

        <button type="submit" class="submit-btn">
            Login →
        </button>

    </form>

    <p class="register">
        Don't have an account?
        <a href="register.php">Create Account</a>
    </p>

</div>

<script>
document.getElementById('togglePassword').addEventListener('click', function () {

    const password = document.getElementById('password');

    if (password.type === 'password') {
        password.type = 'text';
        this.textContent = 'Hide';
    } else {
        password.type = 'password';
        this.textContent = 'Show';
    }
});
</script>

</body>
</html>
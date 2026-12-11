<?php
session_start();
require_once __DIR__ . '/config/database.php';

$errors = [];
$name = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($name === '') {
        $errors[] = "Please enter your full name.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    if (!preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = "Enter a valid 10-digit mobile number.";
    }

    if (strlen($password) < 6) {
        $errors[] = "Password must contain at least 6 characters.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    if (empty($errors)) {
        try {
            $check = $conn->prepare(
                "SELECT id FROM users WHERE email = ? LIMIT 1"
            );

            $check->bind_param("s", $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $errors[] = "Email already registered. Please login.";
            } else {
                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $conn->prepare(
                    "INSERT INTO users (name, email, password, phone)
                     VALUES (?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "ssss",
                    $name,
                    $email,
                    $hashed_password,
                    $phone
                );

                if ($stmt->execute()) {
                    header("Location: login.php?registered=1");
                    exit();
                } else {
                    $errors[] = "Registration failed. Please try again.";
                }

                $stmt->close();
            }

            $check->close();

        } catch (Throwable $e) {
            error_log("Registration error: " . $e->getMessage());
            $errors[] = "Something went wrong. Please try again.";
        }
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Create Account | TechNova</title>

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
    background: linear-gradient(120deg, #eaf1ff, #f1eaff, #e5faff);
    background-size: 300% 300%;
    animation: backgroundMove 12s ease infinite;
    overflow-x: hidden;
    position: relative;
}

@keyframes backgroundMove {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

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
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-30px); }
}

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

h2 {
    text-align: center;
    color: #202a40;
    font-size: 23px;
    margin-bottom: 24px;
}

.field {
    margin-bottom: 17px;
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

.password-box {
    position: relative;
}

.password-box input {
    padding-right: 60px;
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

.submit-btn {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 9px;
    background: linear-gradient(100deg, #2860f5, #7746ef);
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

.login {
    text-align: center;
    margin-top: 22px;
    font-size: 14px;
    color: #6f7890;
}

.login a {
    color: #2860f5;
    text-decoration: none;
    font-weight: bold;
}

.login a:hover {
    text-decoration: underline;
}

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

.errors ul {
    padding-left: 18px;
}

@media (max-width: 480px) {
    .container {
        padding: 27px 21px;
    }

    .logo h1 {
        font-size: 27px;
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

    <h2>Create Account</h2>

    <?php if (!empty($errors)): ?>
        <div class="errors">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="" id="registerForm">

        <div class="field">
            <label for="name">Full Name</label>
            <input
                type="text"
                id="name"
                name="name"
                placeholder="Enter your full name"
                value="<?= e($name) ?>"
                maxlength="100"
                autocomplete="name"
                required>
        </div>

        <div class="field">
            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                placeholder="Enter your email"
                value="<?= e($email) ?>"
                maxlength="150"
                autocomplete="email"
                required>
        </div>

        <div class="field">
            <label for="phone">Mobile Number</label>
            <input
                type="tel"
                id="phone"
                name="phone"
                placeholder="Enter 10-digit mobile number"
                value="<?= e($phone) ?>"
                pattern="[0-9]{10}"
                maxlength="10"
                inputmode="numeric"
                autocomplete="tel"
                required>
        </div>

        <div class="field">
            <label for="password">Password</label>

            <div class="password-box">
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Minimum 6 characters"
                    minlength="6"
                    autocomplete="new-password"
                    required>

                <button type="button"
                        class="toggle"
                        data-target="password">Show</button>
            </div>
        </div>

        <div class="field">
            <label for="confirm_password">Confirm Password</label>

            <div class="password-box">
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Re-enter your password"
                    minlength="6"
                    autocomplete="new-password"
                    required>

                <button type="button"
                        class="toggle"
                        data-target="confirm_password">Show</button>
            </div>
        </div>

        <button type="submit" class="submit-btn">
            Create Account →
        </button>

    </form>

    <p class="login">
        Already have an account?
        <a href="login.php">Login</a>
    </p>

</div>

<script>
document.querySelectorAll('.toggle').forEach(button => {
    button.addEventListener('click', function () {
        const input = document.getElementById(this.dataset.target);

        if (input.type === 'password') {
            input.type = 'text';
            this.textContent = 'Hide';
        } else {
            input.type = 'password';
            this.textContent = 'Show';
        }
    });
});

const form = document.getElementById('registerForm');
const password = document.getElementById('password');
const confirmPassword = document.getElementById('confirm_password');

function checkPasswords() {
    if (
        confirmPassword.value !== '' &&
        password.value !== confirmPassword.value
    ) {
        confirmPassword.setCustomValidity('Passwords do not match.');
    } else {
        confirmPassword.setCustomValidity('');
    }
}

password.addEventListener('input', checkPasswords);
confirmPassword.addEventListener('input', checkPasswords);

form.addEventListener('submit', function(event) {
    checkPasswords();

    if (!form.checkValidity()) {
        event.preventDefault();
        form.reportValidity();
    }
});

document.getElementById('phone').addEventListener('input', function() {
    this.value = this.value.replace(/\D/g, '').slice(0, 10);
});
</script>

</body>
</html>
<?php

session_start();

require_once "config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

$message = "";
$error = "";


/*
|--------------------------------------------------------------------------
| Update Profile
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $address = trim($_POST["address"] ?? "");

    if (empty($name)) {

        $error = "Name cannot be empty.";

    } else {

        $stmt = $conn->prepare(
            "UPDATE users
             SET name = ?, phone = ?, address = ?
             WHERE id = ?"
        );

        $stmt->bind_param(
            "sssi",
            $name,
            $phone,
            $address,
            $user_id
        );

        if ($stmt->execute()) {

            $_SESSION["user_name"] = $name;

            $message = "Profile updated successfully.";

        } else {

            $error = "Unable to update profile.";
        }
    }
}


/*
|--------------------------------------------------------------------------
| Get User Profile
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare(
    "SELECT
        id,
        name,
        email,
        phone,
        address,
        created_at
     FROM users
     WHERE id = ?
     LIMIT 1"
);

$stmt->bind_param("i", $user_id);

$stmt->execute();

$result = $stmt->get_result();

$user = $result->fetch_assoc();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>My Profile | TechNova</title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <style>

        .profile-page {
            max-width: 850px;
            margin: 0 auto;
            padding: 50px 20px;
        }

        .profile-card {
            background: #fff;
            padding: 35px;
            border-radius: 18px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.08);
        }

        .profile-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .profile-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 15px;
            border-radius: 50%;
            background: #111;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 35px;
        }

        .profile-header h2 {
            margin: 0 0 5px;
        }

        .profile-header p {
            color: #777;
            margin: 0;
        }

        .profile-message {
            background: #d1e7dd;
            color: #0f5132;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .profile-error {
            background: #f8d7da;
            color: #842029;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .profile-form {
            display: grid;
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 7px;
            font-weight: 600;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 13px;
            border: 1px solid #ddd;
            border-radius: 9px;
            font-size: 15px;
            box-sizing: border-box;
            font-family: inherit;
        }

        .form-group textarea {
            min-height: 110px;
            resize: vertical;
        }

        .form-group input:disabled {
            background: #f5f5f5;
            color: #777;
        }

        .profile-btn {
            border: none;
            padding: 13px 20px;
            border-radius: 9px;
            background: #111;
            color: white;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }

        .profile-btn:hover {
            background: #333;
        }

        .profile-info {
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid #eee;
            color: #666;
            font-size: 14px;
        }

        @media (max-width: 600px) {

            .profile-page {
                padding: 30px 15px;
            }

            .profile-card {
                padding: 22px;
            }

        }

    </style>

</head>

<body>

<header class="navbar">

    <div class="logo">
        <span>Tech</span>Nova
    </div>

    <nav>

        <a href="index.php">
            Home
        </a>

        <a href="products.php">
            Products
        </a>

        <a href="cart.php">
            Cart
        </a>

        <a href="my_orders.php">
            My Orders
        </a>

        <a href="my_profile.php" class="active">
            My Profile
        </a>

    </nav>

    <div class="nav-actions">

        <span class="welcome-user">
            Hi,
            <?php
            echo htmlspecialchars(
                $_SESSION["user_name"]
            );
            ?>
        </span>

        <a
            href="logout.php"
            class="login-btn"
        >
            Logout
        </a>

    </div>

</header>


<main class="profile-page">

    <div class="products-header">

        <p class="small-title">
            ACCOUNT SETTINGS
        </p>

        <h1>My Profile</h1>

    </div>


    <div class="profile-card">

        <div class="profile-header">

            <div class="profile-icon">
                👤
            </div>

            <h2>
                <?php
                echo htmlspecialchars(
                    $user["name"]
                );
                ?>
            </h2>

            <p>
                <?php
                echo htmlspecialchars(
                    $user["email"]
                );
                ?>
            </p>

        </div>


        <?php if (!empty($message)): ?>

            <div class="profile-message">

                <?php
                echo htmlspecialchars($message);
                ?>

            </div>

        <?php endif; ?>


        <?php if (!empty($error)): ?>

            <div class="profile-error">

                <?php
                echo htmlspecialchars($error);
                ?>

            </div>

        <?php endif; ?>


        <form
            method="POST"
            action="my_profile.php"
            class="profile-form"
        >

            <div class="form-group">

                <label>
                    Full Name
                </label>

                <input
                    type="text"
                    name="name"
                    value="<?php
                    echo htmlspecialchars(
                        $user["name"]
                    );
                    ?>"
                    required
                >

            </div>


            <div class="form-group">

                <label>
                    Email Address
                </label>

                <input
                    type="email"
                    value="<?php
                    echo htmlspecialchars(
                        $user["email"]
                    );
                    ?>"
                    disabled
                >

            </div>


            <div class="form-group">

                <label>
                    Phone Number
                </label>

                <input
                    type="text"
                    name="phone"
                    value="<?php
                    echo htmlspecialchars(
                        $user["phone"] ?? ""
                    );
                    ?>"
                    placeholder="Enter phone number"
                >

            </div>


            <div class="form-group">

                <label>
                    Delivery Address
                </label>

                <textarea
                    name="address"
                    placeholder="Enter your complete address"
                ><?php
                echo htmlspecialchars(
                    $user["address"] ?? ""
                );
                ?></textarea>

            </div>


            <button
                type="submit"
                class="profile-btn"
            >
                Save Changes
            </button>

        </form>


        <div class="profile-info">

            <strong>Account Created:</strong>

            <?php

            if (!empty($user["created_at"])) {

                echo date(
                    "d M Y",
                    strtotime($user["created_at"])
                );

            } else {

                echo "Not available";

            }

            ?>

        </div>

    </div>

</main>


<footer>

    <div class="logo">
        <span>Tech</span>Nova
    </div>

    <p>
        © 2026 TechNova. All Rights Reserved.
    </p>

</footer>

</body>

</html>
<?php

session_start();

require_once "config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];


/*
|--------------------------------------------------------------------------
| Get user's orders
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare(
    "SELECT
        id,
        total_amount,
        status,
        address,
        payment_method,
        created_at
     FROM orders
     WHERE user_id = ?
     ORDER BY id DESC"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$orders = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>My Orders | TechNova</title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <style>

        .orders-page {
            max-width: 1100px;
            margin: 0 auto;
            padding: 50px 20px;
        }

        .order-card {
            background: #fff;
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            padding-bottom: 18px;
            border-bottom: 1px solid #eee;
        }

        .order-header h3 {
            margin: 0;
        }

        .order-date {
            color: #777;
            font-size: 14px;
        }

        .order-status {
            padding: 7px 13px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            background: #eee;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-processing {
            background: #cfe2ff;
            color: #084298;
        }

        .status-shipped {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-delivered {
            background: #d1e7dd;
            color: #0f5132;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #842029;
        }

        .order-items {
            margin-top: 20px;
        }

        .order-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .order-item-image {
            width: 75px;
            height: 75px;
            border-radius: 10px;
            background: #f5f5f5;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }

        .order-item-image img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .order-item-info {
            flex: 1;
        }

        .order-item-info h4 {
            margin: 0 0 5px;
        }

        .order-item-info p {
            margin: 3px 0;
            color: #777;
            font-size: 14px;
        }

        .order-item-price {
            font-weight: 600;
        }

        .order-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 18px;
            padding-top: 18px;
            border-top: 1px solid #eee;
            gap: 15px;
            flex-wrap: wrap;
        }

        .order-total {
            font-size: 18px;
            font-weight: 700;
        }

        .order-details {
            color: #666;
            font-size: 14px;
        }

        .empty-orders {
            text-align: center;
            padding: 70px 20px;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.06);
        }

        .empty-orders-icon {
            font-size: 55px;
            margin-bottom: 15px;
        }

        .empty-orders h2 {
            margin-bottom: 8px;
        }

        .empty-orders p {
            color: #777;
            margin-bottom: 25px;
        }

        @media (max-width: 600px) {

            .orders-page {
                padding: 30px 15px;
            }

            .order-card {
                padding: 18px;
            }

            .order-item-image {
                width: 60px;
                height: 60px;
            }

            .order-item-price {
                font-size: 14px;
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

        <a href="my_orders.php" class="active">
            My Orders
        </a>

        <a href="my_profile.php">
            My Profile
        </a>

    </nav>

    <div class="nav-actions">

        <span class="welcome-user">
            Hi,
            <?php
            echo htmlspecialchars($_SESSION["user_name"]);
            ?>
        </span>

        <a href="logout.php" class="login-btn">
            Logout
        </a>

    </div>

</header>


<main class="orders-page">

    <div class="products-header">

        <p class="small-title">
            YOUR PURCHASE HISTORY
        </p>

        <h1>My Orders</h1>

    </div>


    <?php if ($orders->num_rows > 0): ?>

        <?php while ($order = $orders->fetch_assoc()): ?>

            <?php

            $order_id = $order["id"];

            $item_stmt = $conn->prepare(
                "SELECT
                    oi.quantity,
                    oi.price,
                    p.name,
                    p.brand,
                    p.image
                 FROM order_items oi
                 INNER JOIN products p
                 ON oi.product_id = p.id
                 WHERE oi.order_id = ?
                 ORDER BY oi.id ASC"
            );

            $item_stmt->bind_param("i", $order_id);
            $item_stmt->execute();

            $order_items = $item_stmt->get_result();

            $status = strtolower($order["status"]);

            ?>

            <div class="order-card">

                <div class="order-header">

                    <div>

                        <h3>
                            Order #<?php echo $order_id; ?>
                        </h3>

                        <div class="order-date">

                            <?php
                            echo date(
                                "d M Y, h:i A",
                                strtotime($order["created_at"])
                            );
                            ?>

                        </div>

                    </div>


                    <span
                        class="order-status status-<?php echo htmlspecialchars($status); ?>"
                    >
                        <?php
                        echo htmlspecialchars(
                            $order["status"]
                        );
                        ?>
                    </span>

                </div>


                <div class="order-items">

                    <?php while ($item = $order_items->fetch_assoc()): ?>

                        <?php

                        $image = $item["image"];

                        if (!empty($image)) {

                            if (strpos($image, "images/") !== 0) {
                                $image = "images/" . $image;
                            }

                        }

                        $item_total =
                            $item["price"] *
                            $item["quantity"];

                        ?>

                        <div class="order-item">

                            <div class="order-item-image">

                                <?php if (
                                    !empty($image) &&
                                    file_exists($image)
                                ): ?>

                                    <img
                                        src="<?php
                                        echo htmlspecialchars($image);
                                        ?>"
                                        alt="<?php
                                        echo htmlspecialchars(
                                            $item["name"]
                                        );
                                        ?>"
                                    >

                                <?php else: ?>

                                    📦

                                <?php endif; ?>

                            </div>


                            <div class="order-item-info">

                                <h4>
                                    <?php
                                    echo htmlspecialchars(
                                        $item["name"]
                                    );
                                    ?>
                                </h4>

                                <p>
                                    <?php
                                    echo htmlspecialchars(
                                        $item["brand"]
                                    );
                                    ?>
                                </p>

                                <p>
                                    Quantity:
                                    <?php
                                    echo $item["quantity"];
                                    ?>
                                </p>

                            </div>


                            <div class="order-item-price">

                                ₹<?php
                                echo number_format(
                                    $item_total,
                                    2
                                );
                                ?>

                            </div>

                        </div>

                    <?php endwhile; ?>

                </div>


                <div class="order-footer">

                    <div class="order-details">

                        Payment:
                        <?php
                        echo htmlspecialchars(
                            $order["payment_method"]
                        );
                        ?>

                        <?php if (!empty($order["address"])): ?>

                            <br>

                            Delivery Address:
                            <?php
                            echo htmlspecialchars(
                                $order["address"]
                            );
                            ?>

                        <?php endif; ?>

                    </div>


                    <div class="order-total">

                        Total:
                        ₹<?php
                        echo number_format(
                            $order["total_amount"],
                            2
                        );
                        ?>

                    </div>

                </div>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty-orders">

            <div class="empty-orders-icon">
                📦
            </div>

            <h2>No Orders Yet</h2>

            <p>
                You haven't placed any orders yet.
            </p>

            <a
                href="products.php"
                class="primary-btn"
            >
                Start Shopping
            </a>

        </div>

    <?php endif; ?>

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
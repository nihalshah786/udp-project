<?php

session_start();

require_once "config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

$stmt = $conn->prepare(
    "SELECT
        cart.id AS cart_id,
        cart.quantity,
        products.id AS product_id,
        products.name,
        products.brand,
        products.price,
        COALESCE(products.discount_percent,0) AS discount_percent,
        COALESCE(products.description,'') AS description,
        products.image,
        products.stock
     FROM cart
     INNER JOIN products
     ON cart.product_id = products.id
     WHERE cart.user_id = ?
     ORDER BY cart.id DESC"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$cart_items = $stmt->get_result();

$total = 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Shopping Cart | TechNova</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        .cart-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 12px;
            flex-wrap: wrap;
        }

        .quantity-form {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .quantity-btn {
            width: 34px;
            height: 34px;
            border: none;
            border-radius: 8px;
            background: #eeeeee;
            font-size: 20px;
            font-weight: bold;
            cursor: pointer;
        }

        .quantity-btn:hover {
            background: #dddddd;
        }

        .quantity-input {
            width: 55px;
            height: 34px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 15px;
        }

        .update-btn {
            height: 34px;
            padding: 0 14px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            background: #111;
            color: white;
        }

        .remove-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 34px;
            padding: 0 12px;
            border-radius: 8px;
            background: #ffecec;
            color: #d60000;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .remove-btn:hover {
            background: #ffd6d6;
        }

        .continue-shopping {
            display: inline-block;
            margin-top: 15px;
            padding: 12px 18px;
            border-radius: 10px;
            text-decoration: none;
            background: #f2f2f2;
            color: #111;
            font-weight: 600;
        }

        .continue-shopping:hover {
            background: #e5e5e5;
        }

        .cart-product-image img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        @media (max-width: 700px) {

            .cart-item {
                flex-direction: column;
                align-items: flex-start;
            }

            .cart-actions {
                width: 100%;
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

        <a href="cart.php" class="active">
            Cart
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


<main class="cart-page">

    <div class="products-header">

        <p class="small-title">
            YOUR SHOPPING BAG
        </p>

        <h1>Shopping Cart</h1>

    </div>


    <?php if ($cart_items->num_rows > 0): ?>

        <div class="cart-layout">

            <div class="cart-items">

                <?php while ($item = $cart_items->fetch_assoc()): ?>

                    <?php

                    /*
                     * Image path fix:
                     * If database already contains
                     * images/products/abc.jpg
                     * don't add images/ again.
                     */

                    $image = $item["image"];

                    if (!empty($image)) {

                        if (strpos($image, "images/") !== 0) {
                            $image = "images/" . $image;
                        }

                    }

                    $original_price = (float)$item["price"];
                    $discount_percent = min(100, max(0, (float)($item["discount_percent"] ?? 0)));
                    $unit_price = $original_price * (1 - $discount_percent / 100);
                    $subtotal = $unit_price * (int)$item["quantity"];
                    $total += $subtotal;

                    ?>

                    <div class="cart-item">

                        <div class="cart-product-image">

                            <?php if (
                                !empty($image) &&
                                file_exists($image)
                            ): ?>

                                <img
                                    src="<?php echo htmlspecialchars($image); ?>"
                                    alt="<?php echo htmlspecialchars($item["name"]); ?>"
                                >

                            <?php else: ?>

                                📦

                            <?php endif; ?>

                        </div>


                        <div class="cart-product-info">

                            <h3>
                                <?php
                                echo htmlspecialchars(
                                    $item["name"]
                                );
                                ?>
                            </h3>

                            <p>
                                <?php
                                echo htmlspecialchars(
                                    $item["brand"]
                                );
                                ?>
                            </p>

                            <div class="cart-unit-price">
                                <?php if ($discount_percent > 0): ?>
                                    <del style="color:#888;font-size:13px;">₹<?=number_format($original_price,2)?></del>
                                    <strong style="color:#c62828;">₹<?=number_format($unit_price,2)?></strong>
                                    <span style="background:#dcfce7;color:#166534;padding:3px 7px;border-radius:12px;font-size:12px;font-weight:700;">
                                        <?=rtrim(rtrim(number_format($discount_percent,2), '0'), '.') ?>% OFF
                                    </span>
                                <?php else: ?>
                                    <strong>₹<?=number_format($unit_price,2)?></strong>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($item["description"])): ?>
                                <p style="color:#667085;font-size:13px;line-height:1.5;margin-top:7px;">
                                    <?=htmlspecialchars(mb_strimwidth($item["description"],0,180,"…"))?>
                                </p>
                            <?php endif; ?>


                            <!-- CART ACTIONS -->

                            <div class="cart-actions">

                                <!-- DECREASE -->

                                <form
                                    action="update_cart.php"
                                    method="POST"
                                    class="quantity-form"
                                >

                                    <input
                                        type="hidden"
                                        name="cart_id"
                                        value="<?php echo $item["cart_id"]; ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="quantity"
                                        value="<?php echo max(1, $item["quantity"] - 1); ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="quantity-btn"
                                        title="Decrease quantity"
                                    >
                                        −
                                    </button>

                                </form>


                                <!-- CURRENT QUANTITY -->

                                <form
                                    action="update_cart.php"
                                    method="POST"
                                    class="quantity-form"
                                >

                                    <input
                                        type="hidden"
                                        name="cart_id"
                                        value="<?php echo $item["cart_id"]; ?>"
                                    >

                                    <input
                                        type="number"
                                        name="quantity"
                                        class="quantity-input"
                                        value="<?php echo $item["quantity"]; ?>"
                                        min="1"
                                        max="<?php echo $item["stock"]; ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="update-btn"
                                    >
                                        Update
                                    </button>

                                </form>


                                <!-- INCREASE -->

                                <form
                                    action="update_cart.php"
                                    method="POST"
                                    class="quantity-form"
                                >

                                    <input
                                        type="hidden"
                                        name="cart_id"
                                        value="<?php echo $item["cart_id"]; ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="quantity"
                                        value="<?php echo min(
                                            $item["stock"],
                                            $item["quantity"] + 1
                                        ); ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="quantity-btn"
                                        title="Increase quantity"
                                        <?php
                                        echo (
                                            $item["quantity"] >= $item["stock"]
                                            ? "disabled"
                                            : ""
                                        );
                                        ?>
                                    >
                                        +
                                    </button>

                                </form>


                                <!-- REMOVE -->

                                <a
                                    href="remove_from_cart.php?id=<?php echo $item["cart_id"]; ?>"
                                    class="remove-btn"
                                    onclick="return confirm('Remove this item from your cart?');"
                                >
                                    🗑 Remove
                                </a>

                            </div>

                            <small>
                                Stock available:
                                <?php echo $item["stock"]; ?>
                            </small>

                        </div>


                        <div class="cart-subtotal">

                            <strong>
                                ₹<?php
                                echo number_format(
                                    $subtotal,
                                    2
                                );
                                ?>
                            </strong>

                        </div>

                    </div>

                <?php endwhile; ?>

            </div>


            <!-- ORDER SUMMARY -->

            <aside class="cart-summary">

                <h2>Order Summary</h2>

                <div class="summary-row">

                    <span>Subtotal</span>

                    <strong>
                        ₹<?php
                        echo number_format(
                            $total,
                            2
                        );
                        ?>
                    </strong>

                </div>


                <div class="summary-row">

                    <span>Delivery</span>

                    <strong>
                        FREE
                    </strong>

                </div>


                <hr>


                <div class="summary-total">

                    <span>Total</span>

                    <strong>
                        ₹<?php
                        echo number_format(
                            $total,
                            2
                        );
                        ?>
                    </strong>

                </div>


                <a
                    href="checkout.php"
                    class="checkout-btn"
                >
                    Proceed to Checkout →
                </a>


                <a
                    href="products.php"
                    class="continue-shopping"
                >
                    ← Continue Shopping
                </a>

            </aside>

        </div>

    <?php else: ?>

        <div class="empty-cart">

            <div class="empty-cart-icon">
                🛒
            </div>

            <h2>Your cart is empty</h2>

            <p>
                Looks like you haven't added
                anything yet.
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
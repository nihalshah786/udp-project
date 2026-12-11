<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];
$name = trim($_POST["name"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$address = trim($_POST["address"] ?? "");
$payment_method = $_POST["payment_method"] ?? "Cash on Delivery";
$checkout_mode = (($_POST["checkout_mode"] ?? "cart") === "buy_now") ? "buy_now" : "cart";

$allowed_payment_methods = ["Cash on Delivery", "QR Code (Demo)"];
if (!in_array($payment_method, $allowed_payment_methods, true)) {
    $payment_method = "Cash on Delivery";
}

if ($name === "" || $phone === "" || $address === "") {
    die("Please fill all required fields.");
}

$items = [];

if ($checkout_mode === "buy_now") {
    // Use the server-side Buy Now session, not a client-supplied price or product ID.
    $buy_now = $_SESSION["buy_now_item"] ?? null;
    $product_id = (int)($buy_now["product_id"] ?? 0);
    $quantity = max(1, (int)($buy_now["quantity"] ?? 1));

    if ($product_id < 1) {
        header("Location: products.php");
        exit;
    }

    $stmt = $conn->prepare(
        "SELECT id AS product_id, price * (1 - COALESCE(discount_percent,0) / 100) AS price, stock FROM products WHERE id = ?"
    );
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$product || (int)$product["stock"] < $quantity) {
        unset($_SESSION["buy_now_item"]);
        die("This product is no longer available in the requested quantity. Please select it again.");
    }

    $product["quantity"] = $quantity;
    $items[] = $product;
} else {
    $stmt = $conn->prepare(
        "SELECT cart.product_id, cart.quantity, products.price * (1 - COALESCE(products.discount_percent,0) / 100) AS price, products.stock
         FROM cart
         INNER JOIN products ON cart.product_id = products.id
         WHERE cart.user_id = ?"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
    $stmt->close();

    if (count($items) === 0) {
        header("Location: products.php");
        exit;
    }
}

$total = 0.0;
foreach ($items as $item) {
    if ((int)$item["quantity"] < 1 || (int)$item["quantity"] > (int)$item["stock"]) {
        die("One or more products are out of stock or have an invalid quantity.");
    }
    $total += (float)$item["price"] * (int)$item["quantity"];
}

$conn->begin_transaction();

try {
    $full_address = $name . " | Phone: " . $phone . " | " . $address;

    $order_stmt = $conn->prepare(
        "INSERT INTO orders (user_id, total_amount, status, address, payment_method)
         VALUES (?, ?, 'Pending', ?, ?)"
    );
    $order_stmt->bind_param("idss", $user_id, $total, $full_address, $payment_method);
    $order_stmt->execute();
    $order_id = (int)$conn->insert_id;
    $order_stmt->close();

    $item_stmt = $conn->prepare(
        "INSERT INTO order_items (order_id, product_id, quantity, price)
         VALUES (?, ?, ?, ?)"
    );
    $stock_stmt = $conn->prepare(
        "UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?"
    );

    foreach ($items as $item) {
        $product_id = (int)$item["product_id"];
        $quantity = (int)$item["quantity"];
        $price = (float)$item["price"];

        $item_stmt->bind_param("iiid", $order_id, $product_id, $quantity, $price);
        $item_stmt->execute();

        $stock_stmt->bind_param("iii", $quantity, $product_id, $quantity);
        $stock_stmt->execute();

        if ($stock_stmt->affected_rows !== 1) {
            throw new RuntimeException("Stock changed while placing the order. Please try again.");
        }
    }

    if ($checkout_mode === "cart") {
        // Only cart checkout clears the cart. Buy Now leaves it unchanged.
        $delete_cart = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
        $delete_cart->bind_param("i", $user_id);
        $delete_cart->execute();
        $delete_cart->close();
    }

    $conn->commit();
    $item_stmt->close();
    $stock_stmt->close();

    if ($checkout_mode === "buy_now") {
        unset($_SESSION["buy_now_item"]);
    }

    header("Location: order_success.php?id=" . $order_id);
    exit;
} catch (Throwable $e) {
    $conn->rollback();

    if (isset($item_stmt) && $item_stmt instanceof mysqli_stmt) {
        $item_stmt->close();
    }
    if (isset($stock_stmt) && $stock_stmt instanceof mysqli_stmt) {
        $stock_stmt->close();
    }

    error_log("TechNova order failed: " . $e->getMessage());
    http_response_code(500);
    die("Order could not be placed. Please go back and try again.");
}
?>

<?php

session_start();

require_once "config/database.php";

if (!isset($_SESSION["user_id"])) {

    header("Location: login.php");

    exit;
}

$user_id = $_SESSION["user_id"];

$product_id = isset($_POST["product_id"])
    ? intval($_POST["product_id"])
    : 0;

if ($product_id <= 0) {

    header("Location: products.php");

    exit;
}


// Check product

$stmt = $conn->prepare(
    "SELECT id, stock
     FROM products
     WHERE id = ?"
);

$stmt->bind_param("i", $product_id);

$stmt->execute();

$product = $stmt->get_result()->fetch_assoc();

$stmt->close();


if (!$product || $product["stock"] <= 0) {

    header("Location: products.php");

    exit;
}


// Check existing cart item

$stmt = $conn->prepare(
    "SELECT id, quantity
     FROM cart
     WHERE user_id = ?
     AND product_id = ?"
);

$stmt->bind_param(
    "ii",
    $user_id,
    $product_id
);

$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows > 0) {

    $cart_item = $result->fetch_assoc();

    $new_quantity =
        $cart_item["quantity"] + 1;

    if ($new_quantity <= $product["stock"]) {

        $update = $conn->prepare(
            "UPDATE cart
             SET quantity = ?
             WHERE id = ?"
        );

        $update->bind_param(
            "ii",
            $new_quantity,
            $cart_item["id"]
        );

        $update->execute();

        $update->close();
    }

} else {

    $insert = $conn->prepare(
        "INSERT INTO cart
        (user_id, product_id, quantity)
        VALUES (?, ?, 1)"
    );

    $insert->bind_param(
        "ii",
        $user_id,
        $product_id
    );

    $insert->execute();

    $insert->close();
}

$stmt->close();


header("Location: cart.php");

exit;

?>
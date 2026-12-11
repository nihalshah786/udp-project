<?php

session_start();

require_once "config/database.php";

if (!isset($_SESSION["user_id"])) {

    header("Location: login.php");

    exit;
}

$user_id = $_SESSION["user_id"];

$cart_id = intval($_POST["cart_id"] ?? 0);

$quantity = intval($_POST["quantity"] ?? 1);

if ($cart_id <= 0 || $quantity <= 0) {

    header("Location: cart.php");

    exit;
}


$stmt = $conn->prepare(
    "UPDATE cart
     SET quantity = ?
     WHERE id = ?
     AND user_id = ?"
);

$stmt->bind_param(
    "iii",
    $quantity,
    $cart_id,
    $user_id
);

$stmt->execute();

$stmt->close();


header("Location: cart.php");

exit;

?>
<?php

session_start();

require_once "config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

$cart_id = intval($_GET["id"] ?? 0);

if ($cart_id > 0) {

    $stmt = $conn->prepare(
        "DELETE FROM cart
         WHERE id = ?
         AND user_id = ?"
    );

    $stmt->bind_param(
        "ii",
        $cart_id,
        $user_id
    );

    $stmt->execute();
}

header("Location: cart.php");
exit;

?>
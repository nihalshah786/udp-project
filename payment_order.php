<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

function payment_error(string $message, int $status = 400): void {
    http_response_code($status);
    echo json_encode(['error' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    payment_error('Invalid request method.', 405);
}
if (!isset($_SESSION['user_id'])) {
    payment_error('Please log in before checkout.', 401);
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/payment_config.php';

if (
    !defined('RAZORPAY_KEY_ID') ||
    !defined('RAZORPAY_KEY_SECRET') ||
    RAZORPAY_KEY_ID === 'YOUR_RAZORPAY_TEST_KEY_ID' ||
    RAZORPAY_KEY_SECRET === 'YOUR_RAZORPAY_TEST_KEY_SECRET'
) {
    payment_error('Please configure Razorpay TEST API keys in config/payment_config.php.', 500);
}
if (!function_exists('curl_init')) {
    payment_error('PHP cURL extension is not enabled. Enable extension=curl in php.ini and restart Apache.', 500);
}

$user_id = (int) $_SESSION['user_id'];
$stmt = $conn->prepare(
    'SELECT cart.quantity, products.price, products.stock
     FROM cart
     INNER JOIN products ON cart.product_id = products.id
     WHERE cart.user_id = ?'
);
if (!$stmt) payment_error('Could not prepare cart query.', 500);

$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();

$total = 0.0;
$has_items = false;
while ($row = $result->fetch_assoc()) {
    $qty = (int) $row['quantity'];
    $stock = (int) $row['stock'];
    $price = (float) $row['price'];
    if ($qty <= 0 || $qty > $stock || $price < 0) {
        $stmt->close();
        payment_error('One or more cart items are invalid or out of stock.');
    }
    $total += $price * $qty;
    $has_items = true;
}
$stmt->close();

if (!$has_items || $total <= 0) {
    payment_error('Your cart is empty.');
}

$amount_paise = (int) round($total * 100);
if ($amount_paise < 100) {
    payment_error('Razorpay orders must be at least ₹1.00.');
}

$receipt = 'TN-' . $user_id . '-' . bin2hex(random_bytes(5));
$payload = json_encode([
    'amount' => $amount_paise,
    'currency' => 'INR',
    'receipt' => $receipt,
    'notes' => ['customer_user_id' => (string) $user_id, 'store' => 'TechNova']
]);

$ch = curl_init('https://api.razorpay.com/v1/orders');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
    CURLOPT_USERPWD => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_CONNECTTIMEOUT => 15,
    CURLOPT_TIMEOUT => 30
]);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_error = curl_error($ch);
curl_close($ch);

if ($response === false || $http_code < 200 || $http_code >= 300) {
    error_log('TechNova Razorpay order creation failed. HTTP=' . $http_code . ' cURL=' . $curl_error . ' response=' . (string)$response);
    payment_error('Razorpay could not create the payment order. Check TEST API keys and PHP cURL, then try again.', 502);
}

$data = json_decode($response, true);
if (!is_array($data) || empty($data['id']) || (int)($data['amount'] ?? 0) !== $amount_paise) {
    error_log('TechNova received an invalid Razorpay order response: ' . (string)$response);
    payment_error('Invalid response from payment gateway.', 502);
}

$_SESSION['razorpay_order_id'] = (string) $data['id'];
$_SESSION['razorpay_amount_paise'] = $amount_paise;
$_SESSION['razorpay_user_id'] = $user_id;

echo json_encode([
    'key_id' => RAZORPAY_KEY_ID,
    'order_id' => $data['id'],
    'amount' => $amount_paise,
    'currency' => 'INR'
]);

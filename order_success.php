<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$order_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$order_id || $order_id < 1) {
    http_response_code(400);
    $error_message = 'Order number is missing or invalid.';
    $order = null;
} else {
    $stmt = $conn->prepare('SELECT id, user_id, total_amount, status, address, payment_method FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
    if (!$stmt) {
        http_response_code(500);
        $error_message = 'We could not load your order right now. Please check your My Orders page.';
        $order = null;
    } else {
        $stmt->bind_param('ii', $order_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $order = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        if (!$order) {
            http_response_code(404);
            $error_message = 'We could not find this order in your account.';
        }
    }
}
function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Order Status | TechNova</title>
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;font-family:Inter,Segoe UI,Arial,sans-serif;background:linear-gradient(135deg,#f5f4ff,#f7f9fc 55%,#edf8f5);color:#20243a;display:grid;place-items:center;padding:24px}.card{width:min(100%,600px);background:#fff;border:1px solid #e9eaf2;border-radius:26px;padding:38px;box-shadow:0 22px 70px rgba(35,37,80,.12);text-align:center}.brand{font-weight:900;letter-spacing:.2px;font-size:20px;color:#5545cf}.icon{width:78px;height:78px;border-radius:50%;background:#e7f8ef;color:#16945c;display:grid;place-items:center;font-size:42px;margin:24px auto 18px}.eyebrow{color:#16945c;font-size:12px;font-weight:800;letter-spacing:1.6px;text-transform:uppercase}.card h1{font-size:clamp(26px,5vw,36px);margin:10px 0}.muted{color:#697086;line-height:1.65}.details{margin:26px 0;background:#f8f8fc;border:1px solid #ececf4;border-radius:16px;text-align:left;padding:8px 18px}.row{display:flex;justify-content:space-between;gap:16px;padding:13px 0;border-bottom:1px solid #e9eaf2;font-size:14px}.row:last-child{border-bottom:0}.row span{color:#697086}.row strong{text-align:right;overflow-wrap:anywhere}.amount{font-size:23px;color:#5545cf}.notice{background:#fff7e6;color:#805b14;border-radius:12px;padding:12px 14px;font-size:12px;line-height:1.5;text-align:left;margin:16px 0 22px}.actions{display:flex;gap:12px}.btn{flex:1;display:inline-block;text-decoration:none;border-radius:12px;padding:14px 16px;font-weight:800;font-size:14px}.primary{background:linear-gradient(120deg,#5545cf,#8274f5);color:#fff}.secondary{border:1px solid #dfe2ed;color:#3b4055;background:#fff}.error{background:#fff4f4;color:#b42318;border-radius:12px;padding:14px;margin:22px 0}@media(max-width:480px){.card{padding:25px 18px}.actions{flex-direction:column}.row{font-size:13px}}
</style>
</head>
<body>
<main class="card">
  <div class="brand">◈ TechNova</div>
  <?php if ($order): ?>
    <div class="icon">✓</div>
    <div class="eyebrow">Order placed successfully</div>
    <h1>Thank you for your order!</h1>
    <p class="muted">Your order has been saved. You can check its latest status in your account.</p>
    <section class="details">
      <div class="row"><span>Order number</span><strong>#<?php echo (int)$order['id']; ?></strong></div>
      <div class="row"><span>Order status</span><strong><?php echo h($order['status']); ?></strong></div>
      <div class="row"><span>Payment method</span><strong><?php echo h($order['payment_method']); ?></strong></div>
      <div class="row"><span>Total amount</span><strong class="amount">₹<?php echo number_format((float)$order['total_amount'], 2); ?></strong></div>
      <div class="row"><span>Delivery details</span><strong><?php echo nl2br(h($order['address'])); ?></strong></div>
    </section>
    <?php if (stripos((string)$order['payment_method'], 'demo') !== false || stripos((string)$order['payment_method'], 'qr') !== false): ?>
      <div class="notice">Demo QR selected: this project does not process or verify a real payment. The order has been recorded as a demo order.</div>
    <?php endif; ?>
    <div class="actions"><a class="btn secondary" href="products.php">Continue shopping</a><a class="btn primary" href="index.php">Back to home&nbsp; →</a></div>
  <?php else: ?>
    <div class="icon" style="background:#fff0f0;color:#c62828">!</div>
    <h1>Order page unavailable</h1>
    <p class="muted"><?php echo h($error_message ?? 'Please try again.'); ?></p>
    <div class="error">If the order was already submitted, check your account's order history before trying again to avoid creating a duplicate order.</div>
    <div class="actions"><a class="btn secondary" href="products.php">Continue shopping</a><a class="btn primary" href="index.php">Back to home</a></div>
  <?php endif; ?>
</main>
</body>
</html>

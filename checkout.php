<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];
$checkout_mode = (($_GET["mode"] ?? $_POST["checkout_mode"] ?? "") === "buy_now");
$checkout_items = [];
$total = 0.0;

if ($checkout_mode) {
    // Buy Now is separate from the user's existing cart.
    $buy_now = $_SESSION["buy_now_item"] ?? null;
    $product_id = (int)($buy_now["product_id"] ?? 0);
    $quantity = max(1, (int)($buy_now["quantity"] ?? 1));

    if ($product_id < 1) {
        header("Location: products.php");
        exit;
    }

    $stmt = $conn->prepare(
        "SELECT id AS product_id, name, price * (1 - COALESCE(discount_percent,0) / 100) AS price, stock FROM products WHERE id = ?"
    );
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$product || (int)$product["stock"] < $quantity) {
        unset($_SESSION["buy_now_item"]);
        header("Location: products.php?error=out_of_stock");
        exit;
    }

    $product["quantity"] = $quantity;
    $checkout_items[] = $product;
} else {
    // Normal checkout uses the saved cart.
    $stmt = $conn->prepare(
        "SELECT cart.product_id, cart.quantity, products.name, products.price * (1 - COALESCE(products.discount_percent,0) / 100) AS price, products.stock
         FROM cart
         INNER JOIN products ON cart.product_id = products.id
         WHERE cart.user_id = ?"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($item = $result->fetch_assoc()) {
        $checkout_items[] = $item;
    }
    $stmt->close();

    if (count($checkout_items) === 0) {
        header("Location: products.php");
        exit;
    }
}

foreach ($checkout_items as $item) {
    if ((int)$item["quantity"] < 1 || (int)$item["quantity"] > (int)$item["stock"]) {
        header("Location: products.php?error=out_of_stock");
        exit;
    }
    $total += (float)$item["price"] * (int)$item["quantity"];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Checkout | TechNova</title>
<link rel="stylesheet" href="css/style.css">
<style>
:root{--tn-ink:#172033;--tn-muted:#667085;--tn-primary:#5b4bdb;--tn-primary2:#7868f0;--tn-line:#e7eaf2;--tn-bg:#f5f7fc;--tn-green:#12805c}
*{box-sizing:border-box}body{background:var(--tn-bg);color:var(--tn-ink)}
.checkout-page{max-width:1120px;margin:42px auto 70px;padding:0 22px}
.checkout-hero{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:26px}
.checkout-hero .eyebrow{font-size:12px;font-weight:800;letter-spacing:2px;color:var(--tn-primary);margin:0 0 8px}
.checkout-hero h1{font-size:clamp(30px,4vw,42px);margin:0;letter-spacing:-1.4px}
.checkout-hero p.sub{color:var(--tn-muted);margin:9px 0 0;font-size:14px}
.secure-pill{background:#e9f8f1;color:var(--tn-green);padding:11px 15px;border-radius:30px;font-weight:700;font-size:13px;white-space:nowrap}
.checkout-layout{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(280px,.85fr);gap:24px;align-items:start}
.checkout-form,.cart-summary{background:#fff;border:1px solid var(--tn-line);border-radius:22px;padding:28px;box-shadow:0 12px 36px rgba(30,42,80,.055)}
.card-heading{display:flex;align-items:center;gap:13px;margin-bottom:24px}.heading-icon{width:45px;height:45px;border-radius:14px;background:#efedff;color:var(--tn-primary);display:grid;place-items:center;font-size:22px}.card-heading h2,.cart-summary h2{font-size:20px;margin:0}.card-heading p{font-size:13px;color:var(--tn-muted);margin:5px 0 0}
.form-group{margin-bottom:18px}.form-group>label{display:block;font-size:13px;font-weight:750;margin-bottom:8px;color:#343d52}.form-group input[type=text],.form-group input[type=tel],.form-group textarea{width:100%;border:1px solid #dfe3ed;border-radius:12px;padding:13px 14px;font:inherit;color:var(--tn-ink);background:#fcfcff;outline:none;transition:.2s}.form-group input:focus,.form-group textarea:focus{border-color:var(--tn-primary2);box-shadow:0 0 0 4px rgba(91,75,219,.10);background:#fff}.form-group textarea{min-height:105px;resize:vertical}
.payment-title{display:flex;justify-content:space-between;align-items:center;margin:25px 0 12px}.payment-title label{font-weight:800;font-size:15px}.payment-title small{color:var(--tn-muted)}
.payment-options{display:grid;gap:12px}.payment-option{display:flex;align-items:center;gap:13px;border:1.5px solid #e2e5ef;padding:15px 16px;border-radius:15px;cursor:pointer;transition:.18s;background:#fff}.payment-option:has(input:checked){border-color:var(--tn-primary);background:#f7f6ff;box-shadow:0 0 0 3px rgba(91,75,219,.07)}.payment-option input{accent-color:var(--tn-primary);width:17px;height:17px;flex-shrink:0}.payment-icon{width:43px;height:43px;border-radius:12px;background:#f0f2f8;display:grid;place-items:center;font-size:21px;flex-shrink:0}.payment-option:has(input:checked) .payment-icon{background:#e9e6ff}.payment-copy{flex:1}.payment-copy strong{display:block;font-size:14px}.payment-copy small{display:block;color:var(--tn-muted);font-size:12px;line-height:1.5;margin-top:4px}.option-arrow{font-size:20px;color:#9aa2b4}
.checkout-btn{width:100%;border:0;border-radius:13px;background:linear-gradient(120deg,var(--tn-primary),var(--tn-primary2));color:#fff;padding:15px 18px;font-size:15px;font-weight:800;cursor:pointer;box-shadow:0 9px 20px rgba(91,75,219,.22);transition:transform .15s;margin-top:20px}.checkout-btn:hover{transform:translateY(-1px)}.checkout-note{text-align:center;color:var(--tn-muted);font-size:12px;margin:12px 0 0}
.cart-summary{position:sticky;top:22px}.summary-top{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px}.item-count{font-size:12px;font-weight:750;background:#f0efff;color:var(--tn-primary);padding:7px 10px;border-radius:20px}.summary-row{display:flex;justify-content:space-between;gap:14px;padding:15px 0;border-bottom:1px solid #eef0f5;font-size:13px}.summary-row span{color:#596176;line-height:1.5}.summary-row strong{white-space:nowrap;font-size:13px}.summary-total{display:flex;justify-content:space-between;align-items:center;padding:20px 0 4px;font-weight:800}.summary-total strong{font-size:24px;color:var(--tn-primary)}.summary-foot{display:flex;gap:10px;background:#f7f8fc;border-radius:12px;padding:13px;margin-top:20px;color:var(--tn-muted);font-size:12px;line-height:1.5}.summary-foot span{font-size:18px}
/* QR checkout overlay */
.qr-overlay{position:fixed;inset:0;z-index:9999;display:none;align-items:center;justify-content:center;padding:18px;background:rgba(14,20,39,.68);backdrop-filter:blur(7px)}.qr-overlay.show{display:flex;animation:fadeIn .18s ease}.qr-modal{position:relative;width:min(100%,440px);background:#fff;border-radius:25px;overflow:hidden;box-shadow:0 28px 90px rgba(0,0,0,.28);animation:popIn .2s ease}.qr-modal-top{padding:22px 25px 20px;background:linear-gradient(130deg,#5142c8,#8172f4);color:#fff;text-align:center}.qr-brand{display:flex;align-items:center;justify-content:center;gap:9px;font-weight:850;font-size:17px}.qr-brand-mark{display:grid;place-items:center;width:32px;height:32px;border-radius:10px;background:rgba(255,255,255,.18)}.qr-modal-top h2{margin:17px 0 6px;font-size:23px}.qr-modal-top p{margin:0;font-size:13px;color:#eeecff}.qr-modal-body{text-align:center;padding:24px 25px 25px}.qr-amount-label{font-size:12px;text-transform:uppercase;letter-spacing:1.2px;color:var(--tn-muted);font-weight:800}.qr-amount{font-size:32px;font-weight:850;letter-spacing:-1px;margin:5px 0 18px}.qr-frame{display:inline-flex;justify-content:center;align-items:center;min-width:218px;min-height:218px;padding:13px;border:1px solid #e5e7ef;border-radius:17px;background:#fff;box-shadow:0 8px 24px rgba(31,41,75,.07)}#demoQrCode{display:flex;justify-content:center;align-items:center;min-height:190px;min-width:190px}#demoQrCode canvas,#demoQrCode img{display:block;max-width:190px;height:auto}.qr-instruction{font-size:13px;color:#596176;line-height:1.55;margin:16px 0 10px}.demo-warning{display:flex;gap:8px;text-align:left;align-items:flex-start;background:#fff7e6;color:#855a12;padding:11px 12px;border-radius:11px;font-size:11px;line-height:1.5;margin:14px 0 18px}.qr-modal-actions{display:grid;grid-template-columns:1fr 1.35fr;gap:10px}.qr-close-btn,.qr-confirm-btn{padding:13px 10px;border-radius:12px;font-weight:800;font-size:13px;cursor:pointer}.qr-close-btn{background:#fff;border:1px solid #dfe3ed;color:#344054}.qr-confirm-btn{background:linear-gradient(120deg,var(--tn-primary),var(--tn-primary2));border:0;color:#fff}.qr-x{position:absolute;right:14px;top:14px;border:0;background:rgba(255,255,255,.18);color:white;width:32px;height:32px;border-radius:50%;font-size:20px;cursor:pointer;line-height:1}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}@keyframes popIn{from{opacity:0;transform:translateY(10px) scale(.98)}to{opacity:1;transform:translateY(0) scale(1)}}
@media(max-width:800px){.checkout-layout{grid-template-columns:1fr}.cart-summary{position:static}.checkout-page{margin-top:25px}.checkout-form,.cart-summary{padding:21px}.checkout-hero{align-items:flex-start;flex-direction:column}.secure-pill{align-self:flex-start}}
@media(max-width:420px){.qr-modal-body{padding:20px 16px}.qr-modal-top{padding:20px 18px}.qr-modal-actions{grid-template-columns:1fr}.qr-amount{font-size:28px}}
</style>
</head>
<body>
<header class="navbar">
    <div class="logo"><span>Tech</span>Nova</div>
    <nav><a href="index.php">Home</a><a href="products.php">Products</a><a href="cart.php">Cart</a></nav>
    <div class="nav-actions"><span class="welcome-user">Hi, <?php echo htmlspecialchars($_SESSION["user_name"]); ?></span><a href="logout.php" class="login-btn">Logout</a></div>
</header>
<main class="checkout-page">
    <div class="checkout-hero">
        <div><p class="eyebrow">FINAL STEP · SECURE CHECKOUT</p><h1>Complete your order<span style="color:#5b4bdb">.</span></h1><p class="sub"><?php echo $checkout_mode ? "Buy Now checkout — only your selected product." : "A few details and your favourite tech is on its way."; ?></p></div>
        <div class="secure-pill">✓ &nbsp; Safe &amp; simple checkout</div>
    </div>
    <div class="checkout-layout">
        <section class="checkout-form">
            <div class="card-heading"><div class="heading-icon">⌖</div><div><h2>Delivery information</h2><p>Where should we deliver your order?</p></div></div>
            <form id="checkoutForm" action="place_order.php" method="POST">
                <input type="hidden" name="checkout_mode" value="<?php echo $checkout_mode ? 'buy_now' : 'cart'; ?>">
                <div class="form-group"><label for="customerName">Full name</label><input id="customerName" type="text" name="name" value="<?php echo htmlspecialchars($_SESSION["user_name"]); ?>" placeholder="Enter your full name" autocomplete="name" required></div>
                <div class="form-group"><label for="customerPhone">Phone number</label><input id="customerPhone" type="tel" name="phone" placeholder="Enter 10-digit phone number" autocomplete="tel" pattern="[0-9+() -]{10,15}" required></div>
                <div class="form-group"><label for="customerAddress">Delivery address</label><textarea id="customerAddress" name="address" placeholder="House / flat, street, area, city and PIN code" autocomplete="street-address" required></textarea></div>
                <div class="payment-title"><label>Choose payment method</label><small>Pick one option</small></div>
                <div class="payment-options">
                    <label class="payment-option"><input type="radio" name="payment_method" value="Cash on Delivery" checked><span class="payment-icon">💵</span><span class="payment-copy"><strong>Cash on Delivery</strong><small>Pay in cash when your order arrives.</small></span><span class="option-arrow">›</span></label>
                    <label class="payment-option" id="qrPaymentOption"><input type="radio" name="payment_method" value="QR Code (Demo)" id="demoQrChoice"><span class="payment-icon">▦</span><span class="payment-copy"><strong>QR Code Payment</strong><small>Open a QR checkout screen · Demo mode</small></span><span class="option-arrow">›</span></label>
                </div>
                <button type="submit" class="checkout-btn" id="placeOrderBtn">Place order &nbsp; →</button>
                <p class="checkout-note">🔒 Your order details are used only to process this order.</p>
            </form>
        </section>
        <aside class="cart-summary">
            <div class="summary-top"><h2>Order summary</h2><span class="item-count"><?php echo count($checkout_items); ?> item(s)</span></div>
            <?php foreach ($checkout_items as $item): ?>
                <div class="summary-row"><span><?php echo htmlspecialchars($item["name"]); ?><br>Qty: <?php echo (int)$item["quantity"]; ?></span><strong>₹<?php echo number_format($item["price"] * $item["quantity"], 2); ?></strong></div>
            <?php endforeach; ?>
            <div class="summary-total"><span>Total to pay</span><strong>₹<?php echo number_format($total, 2); ?></strong></div>
            <div class="summary-foot"><span>📦</span><div><strong>Almost yours!</strong><br>Review your delivery details before placing the order.</div></div>
        </aside>
    </div>
</main>
<!-- QR opens in a separate checkout-style overlay when selected -->
<div class="qr-overlay" id="qrOverlay" role="dialog" aria-modal="true" aria-labelledby="qrTitle">
    <section class="qr-modal">
        <button class="qr-x" type="button" id="qrX" aria-label="Close QR screen">×</button>
        <div class="qr-modal-top"><div class="qr-brand"><span class="qr-brand-mark">▦</span> TechNova Checkout</div><h2 id="qrTitle">Scan QR Code</h2><p>Quick and simple demo checkout</p></div>
        <div class="qr-modal-body">
            <div class="qr-amount-label">Order amount</div><div class="qr-amount">₹<?php echo number_format($total, 2); ?></div>
            <div class="qr-frame"><div id="demoQrCode" aria-label="Demo QR code"></div></div>
            <p class="qr-instruction">Scan this code to view the demo order details.<br><strong>No payment app or payment gateway is connected.</strong></p>
            <div class="demo-warning"><span>ⓘ</span><span><strong>Demo QR only:</strong> this QR does not transfer money and does not confirm payment. It is for college project demonstration only.</span></div>
            <div class="qr-modal-actions"><button type="button" class="qr-close-btn" id="qrCloseBtn">Back to checkout</button><button type="button" class="qr-confirm-btn" id="qrPlaceOrderBtn">Place demo order →</button></div>
        </div>
    </section>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
(function(){
 const qrChoice=document.getElementById('demoQrChoice');
 const overlay=document.getElementById('qrOverlay');
 const qrBox=document.getElementById('demoQrCode');
 const form=document.getElementById('checkoutForm');
 const amount=<?php echo json_encode(number_format($total,2,'.','')); ?>;
 const qrPayload='TECHNOVA DEMO ORDER | Amount: INR '+amount+' | This is not a payment QR and no money can be transferred.';
 let qrCreated=false;
 function makeQr(){
   if(qrCreated)return;
   if(window.QRCode){new QRCode(qrBox,{text:qrPayload,width:190,height:190,colorDark:'#172033',colorLight:'#ffffff',correctLevel:QRCode.CorrectLevel.M});qrCreated=true;}
   else {qrBox.innerHTML='<div style="max-width:190px;padding:12px;color:#8b2c2c;font-size:12px">QR library could not load. Please check your internet connection and reopen this option.</div>';}
 }
 function openQr(){makeQr();overlay.classList.add('show');document.body.style.overflow='hidden';}
 function closeQr(){overlay.classList.remove('show');document.body.style.overflow='';}
 qrChoice.addEventListener('change',function(){if(qrChoice.checked)openQr();});
 document.getElementById('qrX').addEventListener('click',closeQr);
 document.getElementById('qrCloseBtn').addEventListener('click',closeQr);
 overlay.addEventListener('click',function(e){if(e.target===overlay)closeQr();});
 document.getElementById('qrPlaceOrderBtn').addEventListener('click',function(){if(!form.reportValidity())return;form.requestSubmit();});
 document.addEventListener('keydown',function(e){if(e.key==='Escape'&&overlay.classList.contains('show'))closeQr();});
 form.addEventListener('submit',function(e){if(qrChoice.checked){/* The modal button intentionally submits the demo order. */}});
})();
</script>
</body>
</html>

<?php
session_start();

require_once "config/database.php";

/* Home page product actions: Add to Cart and Buy Now */
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    (isset($_POST["add_to_cart"]) || isset($_POST["buy_now"]))
) {
    if (!isset($_SESSION["user_id"])) {
        header("Location: login.php");
        exit;
    }

    $user_id = (int)$_SESSION["user_id"];
    $product_id = filter_input(INPUT_POST, "product_id", FILTER_VALIDATE_INT);
    $is_buy_now = isset($_POST["buy_now"]);

    if (!$product_id || $product_id < 1) {
        header("Location: index.php");
        exit;
    }

    $stmt = $conn->prepare("SELECT id, stock FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$product || (int)$product["stock"] < 1) {
        header("Location: index.php?error=out_of_stock#products");
        exit;
    }

    if ($is_buy_now) {
        // Buy Now is kept separate from the customer's saved cart.
        $_SESSION["buy_now_item"] = [
            "product_id" => (int)$product_id,
            "quantity" => 1
        ];
        header("Location: checkout.php?mode=buy_now");
        exit;
    }

    $stmt = $conn->prepare(
        "SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?"
    );
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $cart_item = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($cart_item) {
        $quantity = min((int)$product["stock"], (int)$cart_item["quantity"] + 1);
        $cart_id = (int)$cart_item["id"];
        $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("iii", $quantity, $cart_id, $user_id);
    } else {
        $quantity = 1;
        $stmt = $conn->prepare(
            "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)"
        );
        $stmt->bind_param("iii", $user_id, $product_id, $quantity);
    }

    $stmt->execute();
    $stmt->close();
    header("Location: index.php?added=1#products");
    exit;
}

/* Categories - Smartphone removed */
$cat = mysqli_query($conn,"
    SELECT MIN(id) id,name FROM categories
    WHERE LOWER(name) NOT LIKE '%smartphone%'
    GROUP BY name ORDER BY name
");

/* Products */
$products = mysqli_query($conn,"
    SELECT p.*,c.name category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id=c.id
    ORDER BY p.id DESC
");

/* Cart Count */
$cart_count=0;
if(isset($_SESSION["user_id"])){
    $uid=(int)$_SESSION["user_id"];
    $q=mysqli_query($conn,"SELECT COALESCE(SUM(quantity),0) total FROM cart WHERE user_id=$uid");
    if($q) $cart_count=(int)mysqli_fetch_assoc($q)["total"];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Online Tech Store</title>

<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Arial,sans-serif;background:#f5f7fb;color:#172033}
a{text-decoration:none}

/* Header */
header{background:#0f172a;color:white;padding:15px 6%;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;z-index:10;box-shadow:0 4px 20px #0002}
.logo{font-size:24px;font-weight:bold;color:#38bdf8}.logo span{color:white}
nav{display:flex;gap:20px;align-items:center}nav a{color:#e2e8f0;font-size:14px;font-weight:bold}nav a:hover{color:#38bdf8}
.login{background:#38bdf8;color:#082f49!important;padding:9px 16px;border-radius:7px}
.cart{position:relative;font-size:18px}.count{position:absolute;background:#ef4444;color:white;border-radius:50%;font-size:10px;padding:3px 6px;top:-10px;right:-12px}

/* Hero */
.hero{min-height:460px;padding:70px 8%;display:flex;align-items:center;justify-content:space-between;background:linear-gradient(135deg,#020617,#1e293b);color:white}
.hero-text{max-width:620px}.tag{color:#38bdf8;font-size:12px;font-weight:bold;letter-spacing:2px}
.hero h1{font-size:52px;margin:15px 0}.hero h1 span{color:#38bdf8}
.hero p{color:#cbd5e1;line-height:1.7;font-size:17px;margin-bottom:25px}
.btn{display:inline-block;background:#38bdf8;color:#082f49;padding:13px 22px;border-radius:8px;font-weight:bold}
.hero-icon{font-size:140px;background:#ffffff10;border:1px solid #38bdf833;border-radius:50%;padding:60px}

/* Search bar: clean, centered and comfortably spaced under the banner */
.search-wrap{width:min(1000px,90%);margin:28px auto 12px;position:relative;z-index:4}
.search{display:flex;align-items:center;gap:12px;background:#fff;padding:10px 12px 10px 20px;border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 12px 32px #0f172a12;transition:border-color .2s,box-shadow .2s}
.search:focus-within{border-color:#38bdf8;box-shadow:0 12px 32px #0284c722}
.search-icon{font-size:21px;flex-shrink:0}
.search input{flex:1;min-width:0;border:0;outline:0;padding:12px 0;font-size:15px;color:#172033;background:transparent}
.search button{border:0;cursor:pointer;border-radius:10px;font-size:13px;font-weight:bold;padding:12px 18px;white-space:nowrap}
.search-submit{background:#0284c7;color:white}.search-submit:hover{background:#0369a1}
.search-clear{background:#f1f5f9;color:#475569}.search-clear:hover{background:#e2e8f0}
.search-status{min-height:20px;text-align:center;color:#64748b;font-size:13px;margin:9px 0 0}
.no-search-results{display:none;grid-column:1/-1;text-align:center;padding:42px 20px;background:#fff;border:1px dashed #cbd5e1;border-radius:14px;color:#475569}
@media(max-width:500px){.search-wrap{width:92%;margin:20px auto 8px}.search{gap:7px;padding:8px 9px 8px 12px;border-radius:12px}.search input{font-size:13px}.search button{padding:11px 10px;font-size:12px}.search-icon{font-size:18px}}



/* Main hero-sized promotional banner slider */
.hero-banner{width:100%;min-height:460px;background:#0f172a;color:#fff;position:relative;overflow:hidden}
.hero-banner-slides{position:relative;min-height:460px;overflow:hidden}
.hero-banner-slide{display:none;min-height:460px;padding:65px 8%;align-items:center;justify-content:space-between;gap:28px;position:relative;isolation:isolate}
.hero-banner-slide.active{display:flex;animation:bannerFade .55s ease}
.hero-banner-slide:before{content:"";position:absolute;width:440px;height:440px;border-radius:50%;right:10%;top:10px;background:#ffffff10;border:1px solid #ffffff18;z-index:-1}
.hero-banner-slide.sale{background:linear-gradient(100deg,rgba(49,10,4,.96),rgba(124,45,18,.86) 48%,rgba(234,88,12,.50)),url(https://images.unsplash.com/photo-1498049794561-7780e7231661?auto=format&fit=crop&w=1800&q=85) center/cover}
.hero-banner-slide.laptop{background:linear-gradient(100deg,rgba(15,23,42,.97),rgba(30,41,59,.82) 50%,rgba(15,23,42,.28)),url(https://images.unsplash.com/photo-1496181133206-80ce9b88a853?auto=format&fit=crop&w=1800&q=85) center/cover}
.hero-banner-slide.audio{background:linear-gradient(100deg,rgba(30,10,25,.97),rgba(88,28,135,.82) 50%,rgba(88,28,135,.25)),url(https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=1800&q=85) center/cover}
.hero-banner-slide.gadget{background:linear-gradient(100deg,rgba(20,15,5,.96),rgba(120,53,15,.82) 50%,rgba(180,83,9,.25)),url(https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=1800&q=85) center/cover}
.hero-banner-copy{max-width:660px;position:relative;z-index:1}
.banner-kicker{font-size:12px;letter-spacing:2px;text-transform:uppercase;font-weight:bold;color:#7dd3fc}
.hero-banner-copy h1{font-size:clamp(36px,4vw,54px);line-height:1.12;margin:17px 0}
.hero-banner-copy h1 span{color:#fde68a}
.hero-banner-copy p{font-size:17px;line-height:1.7;color:#e2e8f0;max-width:590px;margin-bottom:26px}
.banner-cta{display:inline-flex;gap:12px;align-items:center;background:#fbbf24;color:#431407;padding:14px 23px;border-radius:8px;font-weight:bold;transition:.2s}
.banner-cta:hover{background:#fde68a;transform:translateY(-2px)}
.hero-banner-art{width:min(34%,390px);height:285px;flex-shrink:0;display:block;object-fit:cover;border:1px solid #ffffff55;border-radius:22px;box-shadow:0 22px 55px #0006;position:relative;z-index:1;background:#ffffff12}
.banner-arrow{position:absolute;top:50%;transform:translateY(-50%);width:42px;height:42px;border:1px solid #ffffff70;border-radius:50%;background:#0f172a55;color:#fff;font-size:27px;cursor:pointer;z-index:3;display:grid;place-items:center;transition:.2s}
.banner-arrow:hover{background:#fff;color:#0f172a}.banner-prev{left:18px}.banner-next{right:18px}
.banner-dots{position:absolute;bottom:22px;left:8%;display:flex;gap:9px;z-index:3}
.banner-dot{width:9px;height:9px;border:0;border-radius:20px;background:#cbd5e1;cursor:pointer;transition:.25s;padding:0}
.banner-dot.active{width:28px;background:#38bdf8}
@keyframes bannerFade{from{opacity:.5;transform:translateY(4px)}to{opacity:1;transform:translateY(0)}}
@media(max-width:800px){.hero-banner,.hero-banner-slides,.hero-banner-slide{min-height:430px}.hero-banner-slide{padding:55px 7%;text-align:center;flex-direction:column;justify-content:center;gap:18px}.hero-banner-copy h1{font-size:38px}.hero-banner-copy p{font-size:15px}.hero-banner-art{width:min(75%,320px);height:145px}.hero-banner-slide:before{width:260px;height:260px;right:calc(50% - 130px);top:20px}.banner-dots{left:0;right:0;justify-content:center;bottom:15px}}
@media(max-width:500px){.hero-banner,.hero-banner-slides,.hero-banner-slide{min-height:420px}.hero-banner-slide{padding:45px 45px 55px}.hero-banner-copy h1{font-size:30px}.hero-banner-copy p{font-size:14px}.hero-banner-art{width:100%;max-width:260px;height:115px}.banner-prev{left:8px}.banner-next{right:8px}.banner-arrow{width:32px;height:32px;font-size:21px}}

/* Simple floating customer-help chatbot */
.chatbot-launcher{position:fixed;right:22px;bottom:22px;z-index:1000;border:0;border-radius:50px;padding:14px 19px;background:#0284c7;color:#fff;font-weight:bold;font-size:14px;box-shadow:0 8px 25px #0003;cursor:pointer}
.chatbot-launcher:hover{background:#0369a1}
.chatbot-panel{position:fixed;right:22px;bottom:82px;width:min(350px,calc(100vw - 28px));height:440px;max-height:calc(100vh - 115px);display:none;flex-direction:column;background:#fff;border:1px solid #dbeafe;border-radius:16px;overflow:hidden;box-shadow:0 18px 50px #0003;z-index:1000}
.chatbot-panel.open{display:flex}
.chatbot-head{background:#0f172a;color:#fff;padding:15px;display:flex;justify-content:space-between;align-items:center}
.chatbot-head strong{font-size:15px}.chatbot-head small{display:block;color:#bae6fd;font-size:11px;margin-top:4px}
.chatbot-close{border:0;background:transparent;color:#fff;font-size:24px;cursor:pointer}
.chatbot-messages{padding:14px;flex:1;overflow-y:auto;background:#f8fafc;display:flex;flex-direction:column;gap:10px}
.chat-msg{max-width:88%;padding:10px 12px;border-radius:12px;font-size:13px;line-height:1.5;white-space:pre-wrap;overflow-wrap:anywhere}
.chat-msg.bot{align-self:flex-start;background:#e2e8f0;color:#172033;border-bottom-left-radius:4px}
.chat-msg.user{align-self:flex-end;background:#0284c7;color:#fff;border-bottom-right-radius:4px}
.chatbot-quick{display:flex;gap:6px;flex-wrap:wrap;padding:9px 12px;border-top:1px solid #e2e8f0;background:#fff}
.chatbot-quick button{border:1px solid #bae6fd;background:#f0f9ff;color:#075985;border-radius:16px;padding:6px 9px;font-size:11px;cursor:pointer}
.chatbot-form{display:flex;gap:7px;padding:11px;border-top:1px solid #e2e8f0;background:#fff}
.chatbot-form input{min-width:0;flex:1;border:1px solid #cbd5e1;border-radius:9px;padding:10px;font-size:13px;outline-color:#38bdf8}
.chatbot-form button{border:0;border-radius:9px;padding:0 13px;background:#0284c7;color:#fff;font-weight:bold;cursor:pointer}

/* Common */
.section{padding:60px 6%}.title{text-align:center;margin-bottom:32px}
.title small{color:#0284c7;font-weight:bold;letter-spacing:2px}
.title h2{font-size:30px;margin:7px}.title p{color:#64748b;font-size:14px}

/* Categories */
.categories{background:white}
.cat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px}
.cat{background:#f8fafc;border:1px solid #e5e7eb;padding:23px 10px;text-align:center;border-radius:14px;color:#172033;transition:.3s}
.cat:hover{transform:translateY(-5px);box-shadow:0 10px 25px #0001;border-color:#7dd3fc}
.cat-icon{font-size:32px;margin-bottom:10px}.cat h3{font-size:15px}.cat p{font-size:11px;color:#64748b;margin-top:5px}

/* Products */
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:22px}
.card{background:white;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;transition:.3s}
.card:hover{transform:translateY(-6px);box-shadow:0 12px 30px #0002}
.pic{height:210px;background:#f8fafc;display:flex;align-items:center;justify-content:center;position:relative}
.pic img{width:100%;height:100%;object-fit:contain;padding:15px}.noimg{font-size:50px;color:#94a3b8}
.badge{position:absolute;top:10px;left:10px;background:#e0f2fe;color:#0369a1;padding:5px 9px;border-radius:15px;font-size:11px;font-weight:bold}
.info{padding:17px}.info h3{font-size:17px;margin-bottom:7px}.brand{font-size:13px;color:#64748b}
.rating{color:#f59e0b;margin:9px 0;font-size:13px}.rating span{color:#94a3b8}
.price{font-size:21px;font-weight:bold;margin-bottom:13px}
.product-actions{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:12px}
.action-btn{width:100%;border:0;border-radius:7px;padding:11px 8px;font-size:12px;font-weight:bold;cursor:pointer;text-align:center}
.add-cart-btn{background:#e0f2fe;color:#075985;border:1px solid #7dd3fc}
.add-cart-btn:hover{background:#bae6fd}
.buy-now-btn{background:#0284c7;color:white}
.buy-now-btn:hover{background:#0369a1}
.action-btn:disabled{background:#cbd5e1;color:#64748b;border-color:#cbd5e1;cursor:not-allowed}
.notice{width:88%;max-width:1100px;margin:14px auto 0;padding:11px 15px;border-radius:9px;font-size:13px}
.notice.success{background:#dcfce7;color:#166534}
.notice.error{background:#fee2e2;color:#991b1b}
.view{display:block;text-align:center;background:#111827;color:white;padding:10px;border-radius:7px;font-size:13px}
.view:hover{background:#38bdf8;color:#082f49}
.all{text-align:center;margin-top:30px}.all a{border:1px solid #cbd5e1;padding:11px 20px;border-radius:7px;color:#172033;font-size:13px;font-weight:bold}

/* Features */
.features{background:white}.features-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px}
.feature{text-align:center;background:#f8fafc;padding:25px;border:1px solid #e5e7eb;border-radius:12px}
.feature-icon{font-size:32px;margin-bottom:10px}.feature h3{font-size:16px;margin-bottom:7px}
.feature p{font-size:13px;color:#64748b;line-height:1.5}

/* Footer */
footer{background:#020617;color:white;padding:55px 6% 20px}
.footer{max-width:1250px;margin:auto;display:grid;grid-template-columns:1.5fr 1fr 1fr 1fr;gap:35px;padding-bottom:35px}
.footer h3{color:#38bdf8;margin-bottom:14px;font-size:16px}
.footer p,.footer a{color:#94a3b8;font-size:13px;line-height:1.8}.footer a{display:block}.footer a:hover{color:#38bdf8}
.footer-logo{font-size:22px;font-weight:bold;color:#38bdf8;margin-bottom:12px}.footer-logo span{color:white}
.bottom{border-top:1px solid #1e293b;padding-top:18px;display:flex;justify-content:space-between;color:#64748b;font-size:12px;max-width:1250px;margin:auto}
.bottom strong{color:#cbd5e1}

/* Responsive */
@media(max-width:800px){
header{flex-direction:column;gap:12px}nav{flex-wrap:wrap;justify-content:center;gap:12px}
.hero{flex-direction:column;text-align:center;padding:55px 6%}.hero h1{font-size:38px}
.hero-icon{font-size:80px;padding:35px;margin-top:20px}
.cat-grid{grid-template-columns:repeat(2,1fr)}
.footer{grid-template-columns:1fr 1fr}.bottom{flex-direction:column;text-align:center;gap:8px}
}
@media(max-width:500px){
.footer{grid-template-columns:1fr;text-align:center}.hero p{font-size:15px}.section{padding:45px 5%}
}
</style>
</head>
<body>

<!-- Header -->
<header>
    <div class="logo">Online <span>Tech Store</span></div>
    <nav>
        <a href="index.php">Home</a>
        <a href="products.php">Products</a>
        <a href="#categories">Categories</a>
        <a href="#features">Features</a>
        <a href="cart.php" class="cart">🛒
            <?php if($cart_count>0): ?><span class="count"><?= $cart_count ?></span><?php endif; ?>
        </a>

        <?php if(isset($_SESSION["user_id"])): ?>
            <a href="my_orders.php">My Orders</a>
            <a href="my_profile.php">My Profile</a>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php" class="login">Login</a>
            <a href="register.php">Register</a>
        <?php endif; ?>
    </nav>
</header>

<!-- Main Hero Banner Slider: replaces the old "Your One-Stop Tech Store" hero -->
<section class="hero-banner" aria-label="TechNova featured banners">
    <div class="hero-banner-slides" id="promoSlider">
        <article class="hero-banner-slide sale active" aria-hidden="false">
            <div class="hero-banner-copy">
                <div class="banner-kicker">🪔 FESTIVE SEASON • TECHNOVA</div>
                <h1>Diwali Tech <span>Dhamaka!</span></h1>
                <p>Celebrate the festival of lights with exciting deals on electronics, laptops, headphones and smart gadgets.</p>
                <a href="products.php" class="banner-cta">Explore Diwali Deals <span>→</span></a>
            </div><img class="hero-banner-art" src="https://images.unsplash.com/photo-1498049794561-7780e7231661?auto=format&fit=crop&w=900&q=85" alt="Electronics and technology products">
        </article>
        <article class="hero-banner-slide laptop" aria-hidden="true">
            <div class="hero-banner-copy">
                <div class="banner-kicker">🪔 DIWALI UPGRADE OFFERS</div>
                <h1>Upgrade Your <span>Workspace</span></h1>
                <p>Bring home a better setup with laptops and essential tech for study, work and creativity.</p>
                <a href="products.php" class="banner-cta">Shop Laptops <span>→</span></a>
            </div><img class="hero-banner-art" src="https://images.unsplash.com/photo-1496181133206-80ce9b88a853?auto=format&fit=crop&w=900&q=85" alt="Laptop for work and study">
        </article>
        <article class="hero-banner-slide audio" aria-hidden="true">
            <div class="hero-banner-copy">
                <div class="banner-kicker">✨ FESTIVE SOUND SALE</div>
                <h1>Feel Every <span>Beat</span></h1>
                <p>Make every celebration louder with headphones and audio accessories for your favourite music.</p>
                <a href="products.php" class="banner-cta">Shop Audio <span>→</span></a>
            </div><img class="hero-banner-art" src="https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=900&q=85" alt="Wireless headphones">
        </article>
        <article class="hero-banner-slide gadget" aria-hidden="true">
            <div class="hero-banner-copy">
                <div class="banner-kicker">🪔 GIFT SMART THIS DIWALI</div>
                <h1>Smart Gadgets, <span>Bright Celebrations</span></h1>
                <p>Find thoughtful tech gifts, including smartwatches and everyday gadgets for everyone.</p>
                <a href="products.php" class="banner-cta">Browse Gadgets <span>→</span></a>
            </div><img class="hero-banner-art" src="https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=85" alt="Smartwatch gadget">
        </article>
        <button type="button" class="banner-arrow banner-prev" id="promoPrev" aria-label="Previous banner">‹</button>
        <button type="button" class="banner-arrow banner-next" id="promoNext" aria-label="Next banner">›</button>
        <div class="banner-dots" id="promoDots" aria-label="Choose banner">
            <button type="button" class="banner-dot active" aria-label="Banner 1" aria-current="true"></button>
            <button type="button" class="banner-dot" aria-label="Banner 2"></button>
            <button type="button" class="banner-dot" aria-label="Banner 3"></button>
            <button type="button" class="banner-dot" aria-label="Banner 4"></button>
        </div>
    </div>
</section>

<!-- Product Search -->
<div class="search-wrap">
    <form class="search" id="productSearchForm" role="search">
        <span class="search-icon" aria-hidden="true">🔍</span>
        <input type="search" id="search" placeholder="Search laptops, headphones, watches..." aria-label="Search products" autocomplete="off">
        <button type="button" class="search-clear" id="clearSearch">Clear</button>
        <button type="submit" class="search-submit">Search</button>
    </form>
    <div class="search-status" id="searchStatus" aria-live="polite">Search by product name, brand, category or price.</div>
</div>



<!-- Categories -->
<section class="section categories" id="categories">
    <div class="title">
        <small>EXPLORE STORE</small>
        <h2>Shop by Category</h2>
        <p>Find the technology products you need</p>
    </div>

    <div class="cat-grid">

        <?php if($cat && mysqli_num_rows($cat)>0): ?>

            <?php while($c=mysqli_fetch_assoc($cat)): ?>

                <?php
                $n=strtolower($c["name"]);
                $icon="🛍️";

                if(strpos($n,"laptop")!==false) $icon="💻";
                elseif(strpos($n,"headphone")!==false) $icon="🎧";
                elseif(strpos($n,"watch")!==false) $icon="⌚";
                elseif(strpos($n,"camera")!==false) $icon="📷";
                elseif(strpos($n,"gaming")!==false) $icon="🎮";
                elseif(strpos($n,"tablet")!==false) $icon="📱";
                elseif(strpos($n,"accessor")!==false) $icon="🖱️";
                ?>

                <a class="cat" href="products.php?category_id=<?= (int)$c["id"] ?>">
                    <div class="cat-icon"><?= $icon ?></div>
                    <h3><?= htmlspecialchars($c["name"]) ?></h3>
                    <p>Explore Products →</p>
                </a>

            <?php endwhile; ?>

        <?php else: ?>

            <div style="text-align:center;grid-column:1/-1">
                <h3>No Categories Available</h3>
                <p>Please add categories from Admin Panel.</p>
            </div>

        <?php endif; ?>

    </div>
</section>

<!-- Products -->
<section class="section" id="products">

    <?php if (isset($_GET["added"])): ?>
        <div class="notice success">✓ Product added to your cart successfully.</div>
    <?php elseif (($_GET["error"] ?? "") === "out_of_stock"): ?>
        <div class="notice error">This product is currently out of stock.</div>
    <?php endif; ?>

    <div class="title">
        <small>OUR COLLECTION</small>
        <h2>Latest Products</h2>
        <p>Explore our newest technology products</p>
    </div>

    <div class="grid" id="productGrid">
        <div class="no-search-results" id="noSearchResults">
            <div style="font-size:36px;margin-bottom:8px">🔎</div>
            <h3>No matching products found</h3>
            <p style="margin-top:7px">Try another product name, brand or category.</p>
        </div>

        <?php if($products && mysqli_num_rows($products)>0): ?>

            <?php while($p=mysqli_fetch_assoc($products)): ?>

                <?php
                $image=trim($p["image"] ?? "");

                if($image && !file_exists($image)){
                    $test="images/products/".basename($image);
                    if(file_exists($test)) $image=$test;
                }

                $rating=(float)($p["rating"] ?? 0);
                ?>

                <div class="card" data-name="<?= htmlspecialchars(strtolower($p["name"])) ?>">

                    <div class="pic">

                        <?php if($p["category_name"]): ?>
                            <span class="badge"><?= htmlspecialchars($p["category_name"]) ?></span>
                        <?php endif; ?>

                        <?php if($image && file_exists($image)): ?>
                            <img src="<?= htmlspecialchars($image) ?>" alt="<?= htmlspecialchars($p["name"]) ?>">
                        <?php else: ?>
                            <div class="noimg">📦</div>
                        <?php endif; ?>

                    </div>

                    <div class="info">
                        <h3><?= htmlspecialchars($p["name"]) ?></h3>

                        <?php if($p["brand"]): ?>
                            <div class="brand">Brand: <?= htmlspecialchars($p["brand"]) ?></div>
                        <?php endif; ?>

                        <div class="rating">
                            <?= str_repeat("★",round($rating)) ?>
                            <?= str_repeat("☆",5-round($rating)) ?>
                            <span>(<?= number_format($rating,1) ?>)</span>
                        </div>

                        <?php
                            $originalPrice = (float)$p["price"];
                            $discountPercent = min(100, max(0, (float)($p["discount_percent"] ?? 0)));
                            $finalPrice = $originalPrice * (1 - $discountPercent / 100);
                        ?>
                        <div class="price">
                            <?php if ($discountPercent > 0): ?>
                                <span style="color:#c62828;">₹<?=number_format($finalPrice,2)?></span>
                                <del style="color:#888;font-size:13px;font-weight:400;margin-left:6px;">₹<?=number_format($originalPrice,2)?></del>
                                <span style="display:inline-block;background:#dcfce7;color:#166534;padding:4px 7px;border-radius:12px;font-size:11px;margin-left:5px;">
                                    <?=rtrim(rtrim(number_format($discountPercent,2), '0'), '.') ?>% OFF
                                </span>
                            <?php else: ?>
                                ₹<?=number_format($originalPrice,2)?>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($p["description"])): ?>
                            <p class="product-description" style="font-size:13px;color:#64748b;line-height:1.5;margin:8px 0;">
                                <?=htmlspecialchars(mb_strimwidth((string)$p["description"],0,150,"…"))?>
                            </p>
                        <?php endif; ?>

                        <form method="POST" action="index.php#products" class="product-actions">
                            <input type="hidden" name="product_id" value="<?= (int)$p["id"] ?>">
                            <?php if ((int)($p["stock"] ?? 0) > 0): ?>
                                <button type="submit" name="add_to_cart" class="action-btn add-cart-btn">🛒 Add to Cart</button>
                                <button type="submit" name="buy_now" class="action-btn buy-now-btn">⚡ Buy Now</button>
                            <?php else: ?>
                                <button type="button" class="action-btn" disabled>Out of Stock</button>
                                <button type="button" class="action-btn" disabled>Unavailable</button>
                            <?php endif; ?>
                        </form>
                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div style="grid-column:1/-1;text-align:center;padding:50px">
                <div style="font-size:45px">📦</div>
                <h3>No Products Available</h3>
                <p style="color:#64748b;margin-top:8px">Products will appear after admin adds them.</p>
            </div>

        <?php endif; ?>

    </div>

    <div class="all">
        <a href="products.php">View All Products →</a>
    </div>

</section>


<!-- Customer Care -->
<section class="section" id="customer-care">
    <div class="title">
        <small>HERE FOR YOU</small>
        <h2>Shopping Support & Services</h2>
        <p>Helpful information for a smoother shopping experience</p>
    </div>

    <div class="features-grid">
        <div class="feature">
            <div class="feature-icon">📦</div>
            <h3>Order Help</h3>
            <p>Get help with order status, delivery and order-related questions.</p>
        </div>

        <div class="feature">
            <div class="feature-icon">🔄</div>
            <h3>Returns & Refunds</h3>
            <p>Need help with a return or refund? Contact our support team.</p>
        </div>

        <div class="feature">
            <div class="feature-icon">💳</div>
            <h3>Payment Help</h3>
            <p>Get assistance with payment, checkout or cart-related problems.</p>
        </div>

        <div class="feature">
            <div class="feature-icon">🎧</div>
            <h3>Contact Support</h3>
            <p>Submit a support request and track your support status.</p>
        </div>
    </div>

</section>

<!-- Features -->
<section class="section features" id="features">

    <div class="title">
        <small>WHY CHOOSE US</small>
        <h2>Shopping Made Simple</h2>
        <p>A better way to shop for technology</p>
    </div>

    <div class="features-grid">

        <div class="feature">
            <div class="feature-icon">🚚</div>
            <h3>Fast Delivery</h3>
            <p>Quick and safe delivery for your orders.</p>
        </div>

        <div class="feature">
            <div class="feature-icon">🔒</div>
            <h3>Secure Shopping</h3>
            <p>A simple and secure shopping experience.</p>
        </div>

        <div class="feature">
            <div class="feature-icon">💰</div>
            <h3>Great Prices</h3>
            <p>Technology products at competitive prices.</p>
        </div>

        <div class="feature">
            <div class="feature-icon">🛠️</div>
            <h3>Quality Products</h3>
            <p>Explore electronics and useful accessories.</p>
        </div>

    </div>
</section>

<!-- Simple floating chatbot -->
<button type="button" class="chatbot-launcher" id="chatbotLauncher" aria-label="Open shopping assistant">💬 Chat with us</button>
<section class="chatbot-panel" id="chatbotPanel" aria-label="Shopping assistant" aria-live="polite">
    <div class="chatbot-head">
        <div><strong>TechNova Assistant</strong><small>Shopping help · Usually replies instantly</small></div>
        <button type="button" class="chatbot-close" id="chatbotClose" aria-label="Close chat">×</button>
    </div>
    <div class="chatbot-messages" id="chatbotMessages">
        <div class="chat-msg bot">Hi! 👋 Welcome to Online Tech Store. Ask me about products, orders, cart or checkout.</div>
    </div>
    <div class="chatbot-quick">
        <button type="button" data-chat-question="Show me products">Products</button>
        <button type="button" data-chat-question="How do I track my order?">My order</button>
        <button type="button" data-chat-question="I need help with checkout">Checkout help</button>
    </div>
    <form class="chatbot-form" id="chatbotForm">
        <input type="text" id="chatbotInput" placeholder="Type your question..." maxlength="300" autocomplete="off" aria-label="Type your question">
        <button type="submit">Send</button>
    </form>
</section>

<!-- Footer -->
<footer>

    <div class="footer">

        <div>
            <div class="footer-logo">Online <span>Tech Store</span></div>
            <p>A modern online shopping platform for electronics, gadgets and technology accessories.</p>
            <p>Our goal is to make technology shopping simple, convenient and reliable.</p>
        </div>

        <div>
            <h3>About TechNova</h3>
            <p>TechNova is the technology brand behind Online Tech Store, focused on providing a simple and modern digital shopping experience.</p>
        </div>

        <div>
            <h3>Quick Links</h3>
            <a href="index.php">Home</a>
            <a href="products.php">Products</a>
            <a href="#categories">Categories</a>
            <a href="cart.php">Shopping Cart</a>
            <a href="customer_care.php">Customer Care</a>
            <?php if(isset($_SESSION["user_id"])): ?>
                <a href="my_orders.php">My Orders</a>
                <a href="my_profile.php">My Profile</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
            <?php endif; ?>
        </div>

        <div>
            <h3>Contact Us</h3>
            <p>📧 support@onlinetechstore.com</p>
            <p>📞 +91 98765 43210</p>
            <p>📍 Ahmedabad, Gujarat, India</p>
            <a href="#">Instagram</a>
            <a href="#">Facebook</a>
        </div>

    </div>

    <div class="bottom">
        <div>© <?= date("Y") ?> <strong>Online Tech Store</strong>. All Rights Reserved.</div>
        <div>Powered by <strong>TechNova</strong> • Technology • Innovation • Convenience</div>
    </div>

</footer>

<script>


// Main hero banner slider: auto-advance, arrows and dots.
(function(){
    const slider = document.getElementById("promoSlider");
    const slides = slider ? Array.from(slider.querySelectorAll(".hero-banner-slide")) : [];
    const dots = Array.from(document.querySelectorAll("#promoDots .banner-dot"));
    if (!slides.length) return;
    let current = 0;
    let timer;
    function showSlide(index){
        current = (index + slides.length) % slides.length;
        slides.forEach((slide, i) => {
            slide.classList.toggle("active", i === current);
            slide.setAttribute("aria-hidden", i === current ? "false" : "true");
        });
        dots.forEach((dot, i) => {
            dot.classList.toggle("active", i === current);
            if (i === current) dot.setAttribute("aria-current", "true");
            else dot.removeAttribute("aria-current");
        });
    }
    function startTimer(){ clearInterval(timer); timer = setInterval(() => showSlide(current + 1), 4000); }
    document.getElementById("promoPrev").addEventListener("click", () => { showSlide(current - 1); startTimer(); });
    document.getElementById("promoNext").addEventListener("click", () => { showSlide(current + 1); startTimer(); });
    dots.forEach((dot, i) => dot.addEventListener("click", () => { showSlide(i); startTimer(); }));
    slider.addEventListener("mouseenter", () => clearInterval(timer));
    slider.addEventListener("mouseleave", startTimer);
    showSlide(0);
    startTimer();
})();

// Simple rule-based chatbot (no external API or API key required).
(function(){
    const launcher = document.getElementById("chatbotLauncher");
    const panel = document.getElementById("chatbotPanel");
    const close = document.getElementById("chatbotClose");
    const form = document.getElementById("chatbotForm");
    const input = document.getElementById("chatbotInput");
    const messages = document.getElementById("chatbotMessages");
    if (!launcher || !panel || !form) return;
    function addMessage(text, who){
        const el = document.createElement("div");
        el.className = "chat-msg " + who;
        el.textContent = text;
        messages.appendChild(el);
        messages.scrollTop = messages.scrollHeight;
    }
    function reply(text){
        const q = text.toLowerCase();
        if (/hello|hi|hey|namaste/.test(q)) return "Hello! Welcome to Online Tech Store. What can I help you with?";
        if (/product|laptop|headphone|watch|camera|gaming|gadget|accessor/.test(q)) return "You can browse our available electronics in the Products section. Tap 'Explore Products' below to view the current listings.";
        if (/order|track|delivery|shipping/.test(q)) return "For order details, please log in and open My Orders. If you need more help, visit the Customer Care page.";
        if (/cart|buy|checkout|payment/.test(q)) return "Open a product and choose Add to Cart or Buy Now. Then follow the checkout instructions shown on the website.";
        if (/return|refund|cancel|problem|support|help/.test(q)) return "Please visit our Customer Care page to submit a support request: customer_care.php";
        if (/price|discount|offer|sale/.test(q)) return "Please check the Products page for current prices and any discounts shown on product cards.";
        if (/thank/.test(q)) return "You're welcome! Let me know if you need help with anything else.";
        return "I can help with products, shopping cart, checkout, orders and customer care. Try one of the quick questions below, or open Customer Care for further assistance.";
    }
    function send(text){
        text = (text || "").trim();
        if (!text) return;
        addMessage(text, "user");
        input.value = "";
        window.setTimeout(() => addMessage(reply(text), "bot"), 250);
    }
    launcher.addEventListener("click", () => { panel.classList.toggle("open"); if(panel.classList.contains("open")) input.focus(); });
    close.addEventListener("click", () => panel.classList.remove("open"));
    form.addEventListener("submit", e => { e.preventDefault(); send(input.value); });
    document.querySelectorAll("[data-chat-question]").forEach(btn => btn.addEventListener("click", () => send(btn.dataset.chatQuestion)));
})();

// Working product search: filters names, brand, category, descriptions and prices.
(function(){
    const form = document.getElementById("productSearchForm");
    const input = document.getElementById("search");
    const clearBtn = document.getElementById("clearSearch");
    const status = document.getElementById("searchStatus");
    const grid = document.getElementById("productGrid");
    const resultsMessage = document.getElementById("noSearchResults");
    const productSection = document.querySelector("section.section#products");
    if (!form || !input || !grid || !status) return;
    const cards = Array.from(grid.querySelectorAll(".card"));

    function runSearch(scrollToResults){
        const query = input.value.toLocaleLowerCase().trim();
        let visible = 0;
        cards.forEach(card => {
            const searchableText = (card.innerText || card.textContent || "").toLocaleLowerCase();
            const matches = !query || searchableText.includes(query);
            card.style.display = matches ? "" : "none";
            if (matches) visible++;
        });
        if (resultsMessage) resultsMessage.style.display = query && visible === 0 ? "block" : "none";
        if (!query) {
            status.textContent = "Search by product name, brand, category or price.";
        } else {
            status.textContent = visible + (visible === 1 ? " product found" : " products found") + " for ‘" + input.value.trim() + "’.";
        }
        if (scrollToResults && query && productSection) {
            productSection.scrollIntoView({behavior:"smooth", block:"start"});
        }
    }
    input.addEventListener("input", () => runSearch(false));
    form.addEventListener("submit", event => { event.preventDefault(); runSearch(true); });
    clearBtn.addEventListener("click", () => {
        input.value = "";
        runSearch(false);
        input.focus();
    });
})();
</script>


</body>
</html>
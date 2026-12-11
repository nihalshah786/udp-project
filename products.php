<?php
session_start();
require_once "config/database.php";

/* ================= CART COUNT ================= */

$cart_count = 0;

if(isset($_SESSION["user_id"])){

    $user_id = (int)$_SESSION["user_id"];

    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(quantity),0) total
        FROM cart
        WHERE user_id=?
    ");

    $stmt->bind_param("i",$user_id);
    $stmt->execute();

    $cart_count = (int)$stmt->get_result()
                              ->fetch_assoc()["total"];

    $stmt->close();
}


/* ================= ADD TO CART ================= */

if($_SERVER["REQUEST_METHOD"]=="POST" &&
   isset($_POST["add_to_cart"])){

    if(!isset($_SESSION["user_id"])){
        header("Location: login.php");
        exit;
    }

    $user_id = (int)$_SESSION["user_id"];
    $product_id = (int)$_POST["product_id"];

    /* Product */
    $stmt=$conn->prepare("
        SELECT id,stock
        FROM products
        WHERE id=?
    ");

    $stmt->bind_param("i",$product_id);
    $stmt->execute();

    $product=$stmt->get_result()->fetch_assoc();
    $stmt->close();

    if(!$product || (int)$product["stock"]<=0){
        header("Location: products.php");
        exit;
    }

    /* Existing cart item */
    $stmt=$conn->prepare("
        SELECT id,quantity
        FROM cart
        WHERE user_id=? AND product_id=?
    ");

    $stmt->bind_param("ii",$user_id,$product_id);
    $stmt->execute();

    $item=$stmt->get_result()->fetch_assoc();
    $stmt->close();

    if($item){

        $qty=(int)$item["quantity"]+1;
        $stock=(int)$product["stock"];

        if($qty>$stock)
            $qty=$stock;

        $stmt=$conn->prepare("
            UPDATE cart
            SET quantity=?
            WHERE id=?
        ");

        $stmt->bind_param("ii",$qty,$item["id"]);
        $stmt->execute();
        $stmt->close();

    }else{

        $qty=1;

        $stmt=$conn->prepare("
            INSERT INTO cart(user_id,product_id,quantity)
            VALUES(?,?,?)
        ");

        $stmt->bind_param("iii",$user_id,$product_id,$qty);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: cart.php");
    exit;
}


/* ================= CATEGORY ================= */

$selected_category = isset($_GET["category_id"])
    ? (int)$_GET["category_id"]
    : 0;


/* ================= CATEGORIES ================= */

$categories=$conn->query("
    SELECT id,name
    FROM categories
    WHERE LOWER(name) NOT LIKE '%smartphone%'
    ORDER BY name ASC
");


/* ================= PRODUCTS ================= */

if($selected_category>0){

    $stmt=$conn->prepare("
        SELECT p.*,c.name category_name
        FROM products p
        LEFT JOIN categories c
        ON p.category_id=c.id
        WHERE p.category_id=?
        ORDER BY p.id DESC
    ");

    $stmt->bind_param("i",$selected_category);
    $stmt->execute();

    $products=$stmt->get_result();

    $stmt->close();

}else{

    $products=$conn->query("
        SELECT p.*,c.name category_name
        FROM products p
        LEFT JOIN categories c
        ON p.category_id=c.id
        ORDER BY p.id DESC
    ");
}


/* ================= SELECTED CATEGORY NAME ================= */

$selected_name="All Products";

if($selected_category>0){

    $stmt=$conn->prepare("
        SELECT name
        FROM categories
        WHERE id=?
    ");

    $stmt->bind_param("i",$selected_category);
    $stmt->execute();

    $data=$stmt->get_result()->fetch_assoc();

    if($data)
        $selected_name=$data["name"];

    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width,initial-scale=1">

<title>Products | TechNova</title>

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    font-family:Arial,Helvetica,sans-serif;
    background:#f5f7fb;
    color:#1e293b;
}


/* NAVBAR */

.navbar{
    background:#111827;
    color:white;
    padding:17px 6%;
    display:flex;
    justify-content:space-between;
    align-items:center;
    position:sticky;
    top:0;
    z-index:1000;
}

.logo{
    font-size:25px;
    font-weight:bold;
}

.logo span{
    color:#3b82f6;
}

.nav-links{
    display:flex;
    align-items:center;
    gap:24px;
}

.nav-links a{
    color:white;
    text-decoration:none;
    font-size:15px;
}

.nav-links a:hover{
    color:#60a5fa;
}

.cart-link{
    position:relative;
}

.cart-count{
    position:absolute;
    top:-12px;
    right:-15px;
    background:#ef4444;
    color:white;
    width:20px;
    height:20px;
    border-radius:50%;
    display:flex;
    justify-content:center;
    align-items:center;
    font-size:11px;
    font-weight:bold;
}


/* HERO */

.hero{
    background:linear-gradient(135deg,#111827,#1e40af);
    color:white;
    padding:55px 20px;
    text-align:center;
}

.hero h1{
    font-size:38px;
    margin-bottom:12px;
}

.hero p{
    font-size:17px;
    color:#dbeafe;
}


/* CONTAINER */

.container{
    width:90%;
    max-width:1250px;
    margin:40px auto;
}


/* CATEGORY */

.category-section{
    background:white;
    padding:22px;
    border-radius:15px;
    margin-bottom:35px;
    box-shadow:0 5px 20px rgba(0,0,0,.06);
}

.category-section h3{
    margin-bottom:15px;
}

.categories{
    display:flex;
    flex-wrap:wrap;
    gap:10px;
}

.category-btn{
    display:inline-block;
    padding:10px 17px;
    border-radius:25px;
    border:1px solid #dbeafe;
    background:#f8fafc;
    color:#334155;
    text-decoration:none;
    font-size:14px;
}

.category-btn:hover,
.category-btn.active{
    background:#2563eb;
    color:white;
    border-color:#2563eb;
}


/* TITLE */

.section-title{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:20px;
}

.section-title h2{
    font-size:28px;
}

.section-title span{
    color:#64748b;
    font-size:14px;
}


/* PRODUCTS */

.product-grid{
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(250px,1fr));
    gap:25px;
}

.product-card{
    background:white;
    border-radius:15px;
    overflow:hidden;
    border:1px solid #e5e7eb;
    box-shadow:0 5px 20px rgba(0,0,0,.07);
    transition:.3s;
}

.product-card:hover{
    transform:translateY(-5px);
    box-shadow:0 12px 30px rgba(0,0,0,.12);
}


/* IMAGE */

.product-image{
    width:100%;
    height:220px;
    background:#f8fafc;
    display:flex;
    justify-content:center;
    align-items:center;
    overflow:hidden;
}

.product-image img{
    width:100%;
    height:100%;
    object-fit:contain;
    padding:15px;
}

.no-image{
    color:#94a3b8;
}


/* INFO */

.product-info{
    padding:20px;
}

.category-name{
    display:inline-block;
    padding:5px 10px;
    background:#eff6ff;
    color:#2563eb;
    border-radius:20px;
    font-size:12px;
    margin-bottom:10px;
}

.product-name{
    font-size:19px;
    font-weight:bold;
    margin-bottom:7px;
}

.brand{
    color:#64748b;
    font-size:14px;
    margin-bottom:10px;
}

.rating{
    font-size:14px;
    margin-bottom:10px;
}

.price{
    font-size:23px;
    font-weight:bold;
    margin-bottom:8px;
}

.stock{
    font-size:13px;
    margin-bottom:15px;
}

.in-stock{
    color:#16a34a;
}

.out-stock{
    color:#dc2626;
}


/* BUTTON */

.add-cart{
    width:100%;
    padding:12px;
    border:0;
    border-radius:8px;
    background:#2563eb;
    color:white;
    font-size:15px;
    font-weight:bold;
    cursor:pointer;
}

.add-cart:hover{
    background:#1d4ed8;
}

.add-cart:disabled{
    background:#94a3b8;
    cursor:not-allowed;
}


/* EMPTY */

.empty-products{
    background:white;
    padding:60px 20px;
    border-radius:15px;
    text-align:center;
    color:#64748b;
}

.empty-products h2{
    color:#334155;
    margin-bottom:10px;
}


/* FOOTER */

footer{
    background:#111827;
    color:#cbd5e1;
    text-align:center;
    padding:25px;
    margin-top:60px;
}


/* MOBILE */

@media(max-width:750px){

    .navbar{
        flex-direction:column;
        gap:15px;
    }

    .nav-links{
        gap:14px;
        flex-wrap:wrap;
        justify-content:center;
    }

    .hero h1{
        font-size:30px;
    }

    .container{
        width:94%;
    }

    .section-title{
        flex-direction:column;
        align-items:flex-start;
        gap:7px;
    }
}

</style>

</head>


<body>


<!-- NAVBAR -->

<header class="navbar">

<div class="logo">
<span>Tech</span>Nova
</div>

<nav class="nav-links">

<a href="index.php">Home</a>

<a href="products.php">Products</a>

<a href="cart.php" class="cart-link">

🛒 Cart

<?php if($cart_count>0): ?>

<span class="cart-count">
<?=$cart_count?>
</span>

<?php endif; ?>

</a>


<?php if(isset($_SESSION["user_id"])): ?>

<a href="my_orders.php">My Orders</a>

<a href="my_profile.php">My Profile</a>

<a href="checkout.php">Checkout</a>

<a href="logout.php">Logout</a>

<?php else: ?>

<a href="login.php">Login</a>

<a href="register.php">Register</a>

<?php endif; ?>

</nav>

</header>


<!-- HERO -->

<section class="hero">

<h1>
Explore Our Products
</h1>

<p>
Latest electronics at great prices
</p>

</section>


<div class="container">


<!-- CATEGORIES -->

<div class="category-section">

<h3>
Shop by Category
</h3>

<div class="categories">

<a
href="products.php"
class="category-btn <?=$selected_category==0?"active":""?>">
All Products
</a>


<?php while($category=$categories->fetch_assoc()): ?>

<a
href="products.php?category_id=<?=$category["id"]?>"
class="category-btn
<?=$selected_category==$category["id"]?"active":""?>">

<?=htmlspecialchars($category["name"])?>

</a>

<?php endwhile; ?>

</div>

</div>


<!-- TITLE -->

<div class="section-title">

<h2>
<?=htmlspecialchars($selected_name)?>
</h2>

<span>
<?=$products->num_rows?> product(s) found
</span>

</div>


<!-- PRODUCTS -->

<?php if($products && $products->num_rows>0): ?>

<div class="product-grid">

<?php while($product=$products->fetch_assoc()): ?>

<div class="product-card">


<!-- IMAGE -->

<div class="product-image">

<?php if(!empty($product["image"])): ?>

<img
src="<?=htmlspecialchars($product["image"])?>"
alt="<?=htmlspecialchars($product["name"])?>"
onerror="this.style.display='none';
this.parentElement.innerHTML=
'<div class=\'no-image\'>No Image Available</div>';"
>

<?php else: ?>

<div class="no-image">
No Image Available
</div>

<?php endif; ?>

</div>


<!-- INFO -->

<div class="product-info">


<?php if(!empty($product["category_name"])): ?>

<span class="category-name">

<?=htmlspecialchars($product["category_name"])?>

</span>

<?php endif; ?>


<div class="product-name">

<?=htmlspecialchars($product["name"])?>

</div>


<div class="brand">

Brand:
<?=htmlspecialchars($product["brand"])?>

</div>


<div class="rating">

⭐ <?=number_format((float)$product["rating"],1)?> / 5

</div>


<?php
$originalPrice = (float)$product["price"];
$discountPercent = min(100, max(0, (float)($product["discount_percent"] ?? 0)));
$finalPrice = $originalPrice * (1 - $discountPercent / 100);
?>
<div class="price">
<?php if ($discountPercent > 0): ?>
    <strong style="color:#c62828;">₹<?=number_format($finalPrice,2)?></strong>
    <del style="color:#888;font-size:13px;margin-left:6px;">₹<?=number_format($originalPrice,2)?></del>
    <span style="display:inline-block;background:#dcfce7;color:#166534;padding:4px 7px;border-radius:12px;font-size:11px;margin-left:5px;">
        <?=rtrim(rtrim(number_format($discountPercent,2), '0'), '.') ?>% OFF
    </span>
<?php else: ?>
    ₹<?=number_format($originalPrice,2)?>
<?php endif; ?>
</div>

<?php if (!empty($product["description"])): ?>
<p class="product-description" style="color:#64748b;font-size:13px;line-height:1.5;margin:9px 0 13px;">
    <?=htmlspecialchars(mb_strimwidth((string)$product["description"],0,180,"…"))?>
</p>
<?php endif; ?>


<?php if((int)$product["stock"]>0): ?>

<div class="stock in-stock">

✓ <?=$product["stock"]?> items available

</div>

<?php else: ?>

<div class="stock out-stock">

✕ Out of Stock

</div>

<?php endif; ?>


<!-- ADD TO CART -->

<form method="POST">

<input
type="hidden"
name="product_id"
value="<?=$product["id"]?>"
>


<?php if((int)$product["stock"]>0): ?>

<button
type="submit"
name="add_to_cart"
class="add-cart">

🛒 Add to Cart

</button>

<?php else: ?>

<button
type="button"
class="add-cart"
disabled>

Out of Stock

</button>

<?php endif; ?>

</form>


</div>

</div>

<?php endwhile; ?>

</div>

<?php else: ?>

<div class="empty-products">

<h2>
No Products Found
</h2>

<p>
There are currently no products in this category.
</p>

</div>

<?php endif; ?>


</div>


<footer>

<p>
© <?=date("Y")?> TechNova. All Rights Reserved.
</p>

</footer>


</body>

</html>
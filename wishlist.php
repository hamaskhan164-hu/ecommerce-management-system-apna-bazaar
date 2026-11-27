<?php
// wishlist.php - the customer's saved products (review fix: the wishlist page).
// A customer must be logged in: the wishlist is saved against his account.
session_start();
require "db.php";
if (!isset($_SESSION["customer_id"])) { header("Location: login.php"); exit; }
$cid = (int)$_SESSION["customer_id"];

// Remove one product from the wishlist.
if (isset($_GET["remove"])) {
  mysqli_query($conn, "DELETE FROM wishlist WHERE customer_id = " . $cid . " AND product_id = " . (int)$_GET["remove"]);
  header("Location: wishlist.php"); exit;
}

$items = mysqli_query($conn, "SELECT p.* FROM wishlist w JOIN products p ON p.id = w.product_id WHERE w.customer_id = " . $cid . " ORDER BY w.id DESC");
$cartCount = isset($_SESSION["cart"]) ? array_sum($_SESSION["cart"]) : 0;
?>
<!DOCTYPE html>
<html>
<head><title>My Wishlist - Apna Bazaar</title><link rel="stylesheet" href="style.css"></head>
<body>
<header class="topbar">
  <div class="logo">🛒 Apna Bazaar</div>
  <button class="menu-btn" onclick="this.parentElement.classList.toggle('open')">☰</button>
  <a class="cart-link" href="cart.php">Cart (<?php echo $cartCount; ?>)</a>
  <span class="hello">Hello, <?php echo htmlspecialchars($_SESSION["customer_name"]); ?></span>
  <a class="auth-link" href="index.php">← Back to Shop</a>
  <a class="auth-link" href="myorders.php">My Orders</a>
  <a class="auth-link" href="logout.php">Logout</a>
</header>
<main class="wrap">
  <h1>My Wishlist</h1>
  <?php if (mysqli_num_rows($items) == 0) { ?>
    <p>Your wishlist is empty. Tap the ♡ heart on any product to save it here.</p>
  <?php } ?>
  <?php while ($p = mysqli_fetch_assoc($items)) { ?>
    <div class="order-card">
      <div class="order-head">
        <span><?php if ($p["image"] != "") { ?><img class="thumb" src="images/<?php echo htmlspecialchars($p["image"]); ?>" alt=""> <?php } else { echo $p["emoji"] . " "; } ?><b><?php echo htmlspecialchars($p["name"]); ?></b></span>
        <span>Rs <?php echo number_format($p["price"]); ?></span>
        <?php if ($p["stock"] > 0) { ?>
          <a class="mini" href="cart.php?add=<?php echo $p["id"]; ?>">Add to Cart</a>
        <?php } else { ?>
          <span class="out">Out of Stock</span>
        <?php } ?>
        <a class="mini danger" href="wishlist.php?remove=<?php echo $p["id"]; ?>">Remove</a>
        <a class="mini" href="product.php?id=<?php echo $p["id"]; ?>">View</a>
      </div>
    </div>
  <?php } ?>
</main>
<?php include "footer.php"; ?>
</body>
</html>

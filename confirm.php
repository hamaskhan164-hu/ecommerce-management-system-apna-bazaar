<?php
// confirm.php - the order confirmation page (review fix). After checkout the
// customer lands here and sees his order number, items, total and payment.
session_start();
require "db.php";
$oid = isset($_GET["oid"]) ? (int)$_GET["oid"] : 0;
$stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $oid);
mysqli_stmt_execute($stmt);
$o = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$items = null;
if ($o) {
  $items = mysqli_query($conn, "SELECT oi.*, p.name, p.emoji, p.image FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id = " . $oid);
}
?>
<!DOCTYPE html>
<html>
<head><title>Order Confirmed - Apna Bazaar</title><link rel="stylesheet" href="style.css"></head>
<body>
<header class="topbar">
  <div class="logo">🛒 Apna Bazaar</div>
  <button class="menu-btn" onclick="this.parentElement.classList.toggle('open')">☰</button>
  <a class="cart-link" href="index.php">← Back to Shop</a>
  <?php if (isset($_SESSION["customer_name"])) { ?>
    <span class="hello">Hello, <?php echo htmlspecialchars($_SESSION["customer_name"]); ?></span>
    <a class="auth-link" href="myorders.php">My Orders</a>
    <a class="auth-link" href="logout.php">Logout</a>
  <?php } else { ?>
    <a class="auth-link" href="login.php">Login</a>
    <a class="auth-link" href="register.php">Register</a>
  <?php } ?>
</header>
<main class="wrap">
  <?php if (!$o) { ?>
    <p>Order not found. <a href="index.php">Go back to the shop →</a></p>
  <?php } else { ?>
    <div class="ok-box">✅ <strong>Thank you! Your order is placed.</strong> Your Order ID is <strong>#<?php echo $o["id"]; ?></strong>. We will inform you by notification and email when the status changes.</div>
    <div class="order-card">
      <div class="order-head">
        <b>Order #<?php echo $o["id"]; ?></b>
        <span class="pill pending"><?php echo htmlspecialchars($o["status"]); ?></span>
        <span><?php echo $o["created_at"]; ?></span>
      </div>
      <?php while ($it = mysqli_fetch_assoc($items)) { ?>
        <p class="items-line"><?php if ($it["image"] != "") { ?><img class="thumb" src="images/<?php echo htmlspecialchars($it["image"]); ?>" alt=""> <?php } else { echo $it["emoji"] . " "; } ?><?php echo htmlspecialchars($it["name"]) . " × " . $it["qty"] . " — Rs " . number_format($it["price"] * $it["qty"]); ?></p>
      <?php } ?>
      <p><b>Total: Rs <?php echo number_format($o["total"]); ?></b> — Payment: <?php echo htmlspecialchars($o["payment"]); ?></p>
      <p class="items-line">Deliver to: <?php echo htmlspecialchars($o["customer_name"]); ?>, <?php echo htmlspecialchars($o["phone"]); ?>, <?php echo htmlspecialchars($o["address"]); ?></p>
    </div>
    <a class="btn" href="index.php">Continue Shopping</a>
    <?php if (isset($_SESSION["customer_id"])) { ?><a class="btn" href="myorders.php">See My Orders</a><?php } ?>
  <?php } ?>
</main>
<?php include "footer.php"; ?>
</body>
</html>

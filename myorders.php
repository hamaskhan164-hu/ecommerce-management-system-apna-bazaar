<?php
// myorders.php - the logged-in customer's own order history, with live status.
session_start();
require "db.php";
if (!isset($_SESSION["customer_id"])) { header("Location: login.php"); exit; }
$cid = (int)$_SESSION["customer_id"];
$orders = mysqli_query($conn, "SELECT * FROM orders WHERE customer_id = $cid ORDER BY id DESC");
$nr = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM notifications WHERE customer_id = $cid AND is_read = 0"));
$ncount = $nr["c"];
?>
<!DOCTYPE html>
<html>
<head><title>My Orders - Apna Bazaar</title><link rel="stylesheet" href="style.css"></head>
<body>
<header class="topbar">
  <div class="logo">🛒 Apna Bazaar</div>
  <button class="menu-btn" onclick="this.parentElement.classList.toggle('open')">☰</button>
  <a class="cart-link" href="index.php">← Back to Shop</a>
  <span class="hello">Hello, <?php echo htmlspecialchars($_SESSION["customer_name"]); ?></span>
  <a class="auth-link" href="notifications.php">Notifications<?php if ($ncount > 0) { ?> (<?php echo $ncount; ?>)<?php } ?></a>
  <a class="auth-link" href="logout.php">Logout</a>
</header>
<main class="wrap">
  <h1>My Orders</h1>
  <?php if (mysqli_num_rows($orders) == 0) { ?>
    <p>You have not placed any order yet. <a href="index.php">Go shopping →</a></p>
  <?php } ?>
  <?php while ($o = mysqli_fetch_assoc($orders)) { ?>
    <div class="order-card">
      <div class="order-head">
        <b>Order #<?php echo $o["id"]; ?></b>
        <span><?php echo $o["created_at"]; ?></span>
        <span class="pill <?php echo strtolower($o["status"]); ?>"><?php echo $o["status"]; ?></span>
      </div>
      <?php
      $items = mysqli_query($conn, "SELECT oi.qty, oi.price, p.name, p.emoji FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = " . (int)$o["id"]);
      while ($it = mysqli_fetch_assoc($items)) {
        $nm = $it["name"] ? $it["emoji"] . " " . htmlspecialchars($it["name"]) : "Product (deleted)";
        echo "<p class='items-line'>" . $nm . " × " . $it["qty"] . " — Rs " . number_format($it["price"] * $it["qty"]) . "</p>";
      }
      ?>
      <p><b>Total: Rs <?php echo number_format($o["total"]); ?></b> — Payment: <?php echo htmlspecialchars($o["payment"]); ?></p>
    </div>
  <?php } ?>
</main>
<?php include "footer.php"; ?>
</body>
</html>

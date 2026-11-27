<?php
// notifications.php - the logged-in customer's notifications.
// The admin changing an order's status (Shipped / Delivered) creates one here.
// Opening this page marks them all as read; the messages stay as a record.
session_start();
require "db.php";
if (!isset($_SESSION["customer_id"])) { header("Location: login.php"); exit; }
$cid = (int)$_SESSION["customer_id"];
$notes = mysqli_query($conn, "SELECT * FROM notifications WHERE customer_id = $cid ORDER BY id DESC");
// Mark all as read AFTER reading them, so this visit still shows which were new.
mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE customer_id = $cid");
?>
<!DOCTYPE html>
<html>
<head><title>Notifications - Apna Bazaar</title><link rel="stylesheet" href="style.css"></head>
<body>
<header class="topbar">
  <div class="logo">🛒 Apna Bazaar</div>
  <button class="menu-btn" onclick="this.parentElement.classList.toggle('open')">☰</button>
  <a class="cart-link" href="index.php">← Back to Shop</a>
  <span class="hello">Hello, <?php echo htmlspecialchars($_SESSION["customer_name"]); ?></span>
  <a class="auth-link" href="myorders.php">My Orders</a>
  <a class="auth-link" href="logout.php">Logout</a>
</header>
<main class="wrap">
  <h1>Notifications</h1>
  <?php if (mysqli_num_rows($notes) == 0) { ?>
    <p>No notifications yet. When your order is shipped or delivered, you will see it here.</p>
  <?php } ?>
  <?php while ($n = mysqli_fetch_assoc($notes)) { ?>
    <div class="notif<?php echo $n["is_read"] == 0 ? " unread" : ""; ?>">
      <p class="items-line">🔔 <?php echo htmlspecialchars($n["message"]); ?></p>
      <p class="cat-name"><?php echo $n["created_at"]; ?></p>
    </div>
  <?php } ?>
</main>
<?php include "footer.php"; ?>
</body>
</html>

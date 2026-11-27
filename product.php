<?php
// product.php - the product details page: one product, shown big, with its info.
session_start();
require "db.php";
$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
$stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Save a customer review (stars + comment) for this product, then reload the page.
if (isset($_POST["add_review"]) && $p) {
  $rn = trim($_POST["rname"]); $rt = (int)$_POST["rrating"]; $rc = trim($_POST["rcomment"]);
  if ($rt < 1) { $rt = 1; }
  if ($rt > 5) { $rt = 5; }
  $stmtR = mysqli_prepare($conn, "INSERT INTO reviews (product_id, customer_name, rating, comment) VALUES (?, ?, ?, ?)");
  mysqli_stmt_bind_param($stmtR, "isis", $id, $rn, $rt, $rc);
  mysqli_stmt_execute($stmtR);
  $_SESSION["rmsg"] = "Thank you! Your review is saved.";
  header("Location: product.php?id=" . $id); exit;
}

// Wishlist + Notify Me buttons on this page (review fixes) - same rules as the
// home page: both need a logged-in customer. They come back to this product.
if (isset($_GET["wish"]) && $p) {
  if (!isset($_SESSION["customer_id"])) {
    $_SESSION["rmsg"] = "Please login first, then save this product in your wishlist.";
  } else {
    $chk = mysqli_query($conn, "SELECT id FROM wishlist WHERE customer_id = " . (int)$_SESSION["customer_id"] . " AND product_id = " . $id);
    if (mysqli_num_rows($chk) > 0) {
      mysqli_query($conn, "DELETE FROM wishlist WHERE customer_id = " . (int)$_SESSION["customer_id"] . " AND product_id = " . $id);
      $_SESSION["rmsg"] = "Removed from your wishlist.";
    } else {
      mysqli_query($conn, "INSERT IGNORE INTO wishlist (customer_id, product_id) VALUES (" . (int)$_SESSION["customer_id"] . ", " . $id . ")");
      $_SESSION["rmsg"] = "Saved in your wishlist.";
    }
  }
  header("Location: product.php?id=" . $id); exit;
}
if (isset($_GET["notify"]) && $p) {
  if (!isset($_SESSION["customer_id"])) {
    $_SESSION["rmsg"] = "Please login first, then press Notify Me — we will email you when it is back in stock.";
  } else {
    $crow3 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT email FROM customers WHERE id = " . (int)$_SESSION["customer_id"]));
    $stmtN3 = mysqli_prepare($conn, "INSERT INTO notify_me (product_id, email) VALUES (?, ?)");
    mysqli_stmt_bind_param($stmtN3, "is", $id, $crow3["email"]);
    mysqli_stmt_execute($stmtN3);
    $_SESSION["rmsg"] = "Done! We will email you when this product is back in stock.";
  }
  header("Location: product.php?id=" . $id); exit;
}

// This product's reviews and its average stars.
$reviews = null; $avg = 0; $rcount = 0;
if ($p) {
  $reviews = mysqli_query($conn, "SELECT * FROM reviews WHERE product_id = " . $id . " ORDER BY id DESC");
  $agg = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(rating) AS a, COUNT(*) AS c FROM reviews WHERE product_id = " . $id));
  $avg = $agg["a"] ? round($agg["a"]) : 0;
  $rcount = $agg["c"];
}
$onSale = $p && $p["old_price"] > $p["price"] && $p["old_price"] > 0;
$off = $onSale ? round((1 - $p["price"] / $p["old_price"]) * 100) : 0;
?>
<!DOCTYPE html>
<html>
<head><title><?php echo $p ? htmlspecialchars($p["name"]) : "Product"; ?> - Apna Bazaar</title><link rel="stylesheet" href="style.css"></head>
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
  <?php if (!$p) { ?>
    <p>Product not found. <a href="index.php">Go back to the shop →</a></p>
  <?php } else { ?>
    <div class="details-card">
      <?php if ($p["image"] != "") { ?>
        <img class="details-img" src="images/<?php echo htmlspecialchars($p["image"]); ?>" alt="<?php echo htmlspecialchars($p["name"]); ?>">
      <?php } else { ?>
        <div class="details-emoji"><?php echo $p["emoji"]; ?></div>
      <?php } ?>
      <div>
        <h1><?php echo htmlspecialchars($p["name"]); ?></h1>
        <p class="cat-name">Category: <?php echo htmlspecialchars($p["category"]); ?></p>
        <p class="price">Rs <?php echo number_format($p["price"]); ?>
          <?php if ($onSale) { ?><span class="old-price">Rs <?php echo number_format($p["old_price"]); ?></span> <span class="badge-sale-inline">-<?php echo $off; ?>%</span><?php } ?>
        </p>
        <?php if ($rcount > 0) { ?>
          <p class="stars"><?php echo str_repeat("★", $avg) . str_repeat("☆", 5 - $avg); ?> <span class="rcount"><?php echo $rcount; ?> ratings</span></p>
        <?php } ?>
        <p><?php echo htmlspecialchars($p["info"] != "" ? $p["info"] : "Quality product from Apna Bazaar."); ?></p>
        <?php if ($p["stock"] > 5) { ?>
          <p class="stock">Stock: <?php echo $p["stock"]; ?> pieces available</p>
        <?php } else if ($p["stock"] > 0) { ?>
          <p class="low-stock">Only <?php echo $p["stock"]; ?> left — order soon!</p>
        <?php } ?>
        <?php if ($p["stock"] > 0) { ?>
          <a class="btn" href="cart.php?add=<?php echo $p["id"]; ?>">Add to Cart</a>
        <?php } else { ?>
          <span class="out">Out of Stock</span>
          <a class="btn notify-btn" href="product.php?id=<?php echo $p["id"]; ?>&notify=1">🔔 Notify Me</a>
        <?php } ?>
        <a class="btn wish-page-btn" href="product.php?id=<?php echo $p["id"]; ?>&wish=1">♡ Save to Wishlist</a>
      </div>
    </div>

    <h2>Ratings &amp; Reviews</h2>
    <?php if (isset($_SESSION["rmsg"])) { ?><div class="ok-box"><?php echo $_SESSION["rmsg"]; ?></div><?php unset($_SESSION["rmsg"]); } ?>
    <?php if ($rcount == 0) { ?>
      <p class="cat-name">No reviews yet — be the first to review this product.</p>
    <?php } ?>
    <?php while ($rev = mysqli_fetch_assoc($reviews)) { ?>
      <div class="review">
        <strong><?php echo htmlspecialchars($rev["customer_name"]); ?></strong>
        <span class="stars"><?php echo str_repeat("★", $rev["rating"]) . str_repeat("☆", 5 - $rev["rating"]); ?></span>
        <p class="items-line"><?php echo htmlspecialchars($rev["comment"]); ?></p>
        <p class="cat-name"><?php echo $rev["created_at"]; ?></p>
      </div>
    <?php } ?>
    <h3>Write a Review</h3>
    <form method="post" class="review-form">
      <input type="text" name="rname" placeholder="Your name" value="<?php echo htmlspecialchars(isset($_SESSION["customer_name"]) ? $_SESSION["customer_name"] : ""); ?>" required>
      <select name="rrating">
        <option value="5">★★★★★ (5)</option>
        <option value="4">★★★★☆ (4)</option>
        <option value="3">★★★☆☆ (3)</option>
        <option value="2">★★☆☆☆ (2)</option>
        <option value="1">★☆☆☆☆ (1)</option>
      </select>
      <textarea name="rcomment" placeholder="Your comment" rows="3" required></textarea>
      <button class="btn" name="add_review">Save Review</button>
    </form>
  <?php } ?>
</main>
<?php include "footer.php"; ?>
</body>
</html>

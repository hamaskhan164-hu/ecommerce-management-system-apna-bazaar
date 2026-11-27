<?php
// index.php - the shop home page: Flash Sale row, product cards, category filter,
// search, add to cart. Cards show the sale badge, the old price and star ratings,
// the same way Daraz shows them.
session_start();
require "db.php";
$cat = isset($_GET["cat"]) ? $_GET["cat"] : "";
$search = isset($_GET["search"]) ? trim($_GET["search"]) : "";
$sort = isset($_GET["sort"]) ? $_GET["sort"] : "";
// Security fix: the product list runs as a prepared statement - the category
// and the search word are bound as values, never pasted into the SQL.
$where = ""; $types = ""; $params = array();
if ($cat != "") { $where .= " AND category = ?"; $types .= "s"; $params[] = $cat; }
if ($search != "") { $where .= " AND name LIKE ?"; $types .= "s"; $params[] = "%" . $search . "%"; }
// Sort by (review fix): a fixed list of choices, so the choice is always safe.
$orderBy = " ORDER BY id ASC";
if ($sort == "price_low") { $orderBy = " ORDER BY price ASC"; }
else if ($sort == "price_high") { $orderBy = " ORDER BY price DESC"; }
else if ($sort == "rating") { $orderBy = " ORDER BY (SELECT AVG(rating) FROM reviews WHERE reviews.product_id = products.id) DESC"; }
else if ($sort == "newest") { $orderBy = " ORDER BY id DESC"; }
$stmtP = mysqli_prepare($conn, "SELECT * FROM products WHERE 1" . $where . $orderBy);
if ($types != "") { mysqli_stmt_bind_param($stmtP, $types, ...$params); }
mysqli_stmt_execute($stmtP);
$products = mysqli_stmt_get_result($stmtP);

// Flash Sale end time (review fix): saved in the settings table. If it has
// passed, the sale rolls to the next midnight and the new end is saved.
$fsr = mysqli_fetch_assoc(mysqli_query($conn, "SELECT v FROM settings WHERE k = 'flash_end'"));
$flashEnd = $fsr ? (int)$fsr["v"] : 0;
if ($flashEnd < time()) {
  $flashEnd = strtotime("tomorrow 00:00:00");
  mysqli_query($conn, "INSERT INTO settings (k, v) VALUES ('flash_end', '" . $flashEnd . "') ON DUPLICATE KEY UPDATE v = '" . $flashEnd . "'");
}
$cats = mysqli_query($conn, "SELECT DISTINCT category FROM products");
$cartCount = isset($_SESSION["cart"]) ? array_sum($_SESSION["cart"]) : 0;

// Unread notifications count for the header (logged-in customers only).
$ncount = 0;
if (isset($_SESSION["customer_id"])) {
  $nr = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM notifications WHERE customer_id = " . (int)$_SESSION["customer_id"] . " AND is_read = 0"));
  $ncount = $nr["c"];
}

// Wishlist heart + Notify Me buttons (review fixes). Both need a logged-in
// customer, because the wishlist is his own list and Notify Me needs his email.
$wishSet = array();
if (isset($_SESSION["customer_id"])) {
  $wr = mysqli_query($conn, "SELECT product_id FROM wishlist WHERE customer_id = " . (int)$_SESSION["customer_id"]);
  while ($w = mysqli_fetch_assoc($wr)) { $wishSet[$w["product_id"]] = true; }
}
if (isset($_GET["wish"])) {
  $wid = (int)$_GET["wish"];
  if (!isset($_SESSION["customer_id"])) {
    $_SESSION["notice"] = "Please login first, then tap the heart to save a product in your wishlist.";
  } else if (isset($wishSet[$wid])) {
    mysqli_query($conn, "DELETE FROM wishlist WHERE customer_id = " . (int)$_SESSION["customer_id"] . " AND product_id = " . $wid);
    $_SESSION["notice"] = "Removed from your wishlist.";
  } else {
    mysqli_query($conn, "INSERT IGNORE INTO wishlist (customer_id, product_id) VALUES (" . (int)$_SESSION["customer_id"] . ", " . $wid . ")");
    $_SESSION["notice"] = "Saved in your wishlist. See it from the Wishlist link above.";
  }
  header("Location: index.php"); exit;
}
if (isset($_GET["notify"])) {
  $nid = (int)$_GET["notify"];
  if (!isset($_SESSION["customer_id"])) {
    $_SESSION["notice"] = "Please login first, then press Notify Me — we will email you when the product is back in stock.";
  } else {
    $crow2 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT email FROM customers WHERE id = " . (int)$_SESSION["customer_id"]));
    $stmtN2 = mysqli_prepare($conn, "INSERT INTO notify_me (product_id, email) VALUES (?, ?)");
    mysqli_stmt_bind_param($stmtN2, "is", $nid, $crow2["email"]);
    mysqli_stmt_execute($stmtN2);
    $_SESSION["notice"] = "Done! We will email you when this product is back in stock.";
  }
  header("Location: index.php"); exit;
}

// Star ratings for all products in one query: product_id -> average + count.
$rateMap = array();
$rr = mysqli_query($conn, "SELECT product_id, AVG(rating) AS a, COUNT(*) AS c FROM reviews GROUP BY product_id");
while ($x = mysqli_fetch_assoc($rr)) { $rateMap[$x["product_id"]] = $x; }

// Flash Sale: every product whose old price is higher than its price is on sale.
$saleProducts = mysqli_query($conn, "SELECT * FROM products WHERE old_price > price AND old_price > 0 ORDER BY id");

// showCard($p, $rateMap) - prints one product card (used by Flash Sale and the main grid).
function showCard($p, $rateMap) {
  global $wishSet;
  $onSale = $p["old_price"] > $p["price"] && $p["old_price"] > 0;
  $off = $onSale ? round((1 - $p["price"] / $p["old_price"]) * 100) : 0;
  $inWish = isset($wishSet[$p["id"]]);
  ?>
  <div class="card">
    <a class="wish-btn<?php if ($inWish) { ?> on<?php } ?>" href="index.php?wish=<?php echo $p["id"]; ?>" title="Save in wishlist"><?php echo $inWish ? "♥" : "♡"; ?></a>
    <?php if ($onSale) { ?><span class="badge-sale">-<?php echo $off; ?>%</span><?php } ?>
    <?php if ($p["image"] != "") { ?>
      <img class="pimg" src="images/<?php echo htmlspecialchars($p["image"]); ?>" alt="<?php echo htmlspecialchars($p["name"]); ?>">
    <?php } else { ?>
      <div class="emoji"><?php echo $p["emoji"]; ?></div>
    <?php } ?>
    <h3><?php echo htmlspecialchars($p["name"]); ?></h3>
    <p class="cat-name"><?php echo htmlspecialchars($p["category"]); ?></p>
    <p class="price">Rs <?php echo number_format($p["price"]); ?></p>
    <?php if ($onSale) { ?><p class="old-price">Rs <?php echo number_format($p["old_price"]); ?></p><?php } ?>
    <?php if (isset($rateMap[$p["id"]])) { $avg = round($rateMap[$p["id"]]["a"]); ?>
      <p class="stars"><?php echo str_repeat("★", $avg) . str_repeat("☆", 5 - $avg); ?> <span class="rcount">(<?php echo $rateMap[$p["id"]]["c"]; ?>)</span></p>
    <?php } else { ?>
      <p class="stars none">No reviews yet</p>
    <?php } ?>
    <div class="card-actions">
    <?php if ($p["stock"] > 5) { ?>
      <p class="stock">Stock: <?php echo $p["stock"]; ?></p>
    <?php } else if ($p["stock"] > 0) { ?>
      <p class="low-stock">Only <?php echo $p["stock"]; ?> left!</p>
    <?php } ?>
    <?php if ($p["stock"] > 0) { ?>
      <a class="btn" href="cart.php?add=<?php echo $p["id"]; ?>">Add to Cart</a>
    <?php } else { ?>
      <span class="out">Out of Stock</span><br>
      <a class="btn notify-btn" href="index.php?notify=<?php echo $p["id"]; ?>">🔔 Notify Me</a>
    <?php } ?>
    <a class="detail-link" href="product.php?id=<?php echo $p["id"]; ?>">View Details</a>
    </div>
  </div>
  <?php
}
?>
<!DOCTYPE html>
<html>
<head><title>Apna Bazaar — E-Commerce Management System</title><link rel="stylesheet" href="style.css"></head>
<body>
<header class="topbar">
  <div class="logo">🛒 Apna Bazaar</div>
  <button class="menu-btn" onclick="this.parentElement.classList.toggle('open')">☰</button>
  <form class="search" method="get">
    <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
    <button>Search</button>
  </form>
  <a class="cart-link" href="cart.php">Cart (<?php echo $cartCount; ?>)</a>
  <?php if (isset($_SESSION["customer_name"])) { ?>
    <span class="hello">Hello, <?php echo htmlspecialchars($_SESSION["customer_name"]); ?></span>
    <a class="auth-link" href="myorders.php">My Orders</a>
    <a class="auth-link" href="wishlist.php">Wishlist</a>
    <a class="auth-link" href="notifications.php">Notifications<?php if ($ncount > 0) { ?> (<?php echo $ncount; ?>)<?php } ?></a>
    <a class="auth-link" href="logout.php">Logout</a>
  <?php } else { ?>
    <a class="auth-link" href="login.php">Login</a>
    <a class="auth-link" href="register.php">Register</a>
  <?php } ?>
</header>
<nav class="cats">
  <a href="index.php">All</a>
  <?php while ($c = mysqli_fetch_assoc($cats)) { ?>
    <a href="index.php?cat=<?php echo urlencode($c["category"]); ?>"><?php echo htmlspecialchars($c["category"]); ?></a>
  <?php } ?>
</nav>
<form class="sort-form" method="get">
  <?php if ($cat != "") { ?><input type="hidden" name="cat" value="<?php echo htmlspecialchars($cat); ?>"><?php } ?>
  <?php if ($search != "") { ?><input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>"><?php } ?>
  <label>Sort by:</label>
  <select name="sort" onchange="this.form.submit()">
    <option value=""<?php if ($sort == "") { ?> selected<?php } ?>>Default</option>
    <option value="price_low"<?php if ($sort == "price_low") { ?> selected<?php } ?>>Price: Low to High</option>
    <option value="price_high"<?php if ($sort == "price_high") { ?> selected<?php } ?>>Price: High to Low</option>
    <option value="rating"<?php if ($sort == "rating") { ?> selected<?php } ?>>Top Rated</option>
    <option value="newest"<?php if ($sort == "newest") { ?> selected<?php } ?>>Newest First</option>
  </select>
</form>
<?php if (isset($_SESSION["notice"])) { ?><div class="notice"><?php echo $_SESSION["notice"]; ?></div><?php unset($_SESSION["notice"]); } ?>
<?php if (mysqli_num_rows($saleProducts) > 0) { ?>
  <h2 class="sale-head">⚡ Flash Sale — On Sale Now <span id="flashTimer" class="flash-timer"></span></h2>
  <main class="grid grid-flash">
    <?php while ($p = mysqli_fetch_assoc($saleProducts)) { showCard($p, $rateMap); } ?>
  </main>
  <h2 class="sale-head">All Products</h2>
<?php } ?>
<main class="grid">
  <?php while ($p = mysqli_fetch_assoc($products)) { showCard($p, $rateMap); } ?>
</main>
<script>
// Flash Sale countdown: the end time comes from the database (PHP puts it
// below), so a refresh can never reset the sale - the timer counts to it.
function flashTick() {
  var el = document.getElementById("flashTimer");
  if (!el) { return; }
  var now = new Date();
  var end = new Date(<?php echo $flashEnd * 1000; ?>);
  var s = Math.max(0, Math.floor((end - now) / 1000));
  function two(n) { return (n < 10 ? "0" : "") + n; }
  el.textContent = "⏳ Ends in " + two(Math.floor(s / 3600)) + ":" + two(Math.floor(s % 3600 / 60)) + ":" + two(s % 60);
}
flashTick();
setInterval(flashTick, 1000);
</script>
<?php include "footer.php"; ?>
</body>
</html>

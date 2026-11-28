<?php
// admin.php - the Admin Panel: products, categories, orders, customers, sales report.
// Demo admin login: username "admin", password "admin123" (same style as the bank project).
session_start();
require "db.php";
$err = "";
if (isset($_GET["logout"])) { unset($_SESSION["admin"]); header("Location: admin.php"); exit; }
if (isset($_POST["admin_login"])) {
  if ($_POST["username"] == "admin" && $_POST["password"] == "admin123") {
    $_SESSION["admin"] = 1; header("Location: admin.php"); exit;
  }
  $err = "Wrong admin username or password.";
}

if (isset($_SESSION["admin"])) {
  // Save product: the same form adds a new product or updates an existing one (hidden pid).
  if (isset($_POST["save_product"])) {
    $nm = trim($_POST["pname"]); $ct = $_POST["pcat"]; $pr = (float)$_POST["pprice"];
    $op = isset($_POST["pold"]) ? (float)$_POST["pold"] : 0;
    $st = (int)$_POST["pstock"]; $em = trim($_POST["pemoji"]); $in = trim($_POST["pinfo"]);
    $im = isset($_POST["pimage"]) ? trim($_POST["pimage"]) : "";
    if ($_POST["pid"] != "") {
      $stmt = mysqli_prepare($conn, "UPDATE products SET name=?, category=?, price=?, old_price=?, stock=?, emoji=?, info=?, image=? WHERE id=?");
      mysqli_stmt_bind_param($stmt, "ssddisssi", $nm, $ct, $pr, $op, $st, $em, $in, $im, $_POST["pid"]);
    } else {
      $stmt = mysqli_prepare($conn, "INSERT INTO products (name, category, price, old_price, stock, emoji, info, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
      mysqli_stmt_bind_param($stmt, "ssddisss", $nm, $ct, $pr, $op, $st, $em, $in, $im);
    }
    mysqli_stmt_execute($stmt);
    $_SESSION["amsg"] = "Product saved.";
    header("Location: admin.php"); exit;
  }
  if (isset($_GET["del_product"])) {
    mysqli_query($conn, "DELETE FROM products WHERE id = " . (int)$_GET["del_product"]);
    $_SESSION["amsg"] = "Product deleted.";
    header("Location: admin.php"); exit;
  }
  if (isset($_POST["add_category"])) {
    $stmt = mysqli_prepare($conn, "INSERT IGNORE INTO categories (name) VALUES (?)");
    mysqli_stmt_bind_param($stmt, "s", trim($_POST["cname"]));
    mysqli_stmt_execute($stmt);
    $_SESSION["amsg"] = "Category saved.";
    header("Location: admin.php"); exit;
  }
  if (isset($_GET["del_category"])) {
    mysqli_query($conn, "DELETE FROM categories WHERE id = " . (int)$_GET["del_category"]);
    $_SESSION["amsg"] = "Category deleted. (Products in it keep their category name.)";
    header("Location: admin.php"); exit;
  }
  if (isset($_POST["set_status"])) {
    $oid = (int)$_POST["oid"];
    $stmt = mysqli_prepare($conn, "UPDATE orders SET status = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $_POST["status"], $oid);
    mysqli_stmt_execute($stmt);
    // Tell the customer: save a notification for this order's customer.
    $orow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT customer_id FROM orders WHERE id = " . $oid));
    if ($orow && $orow["customer_id"] > 0) {
      if ($_POST["status"] == "Delivered") {
        $nmsg = "Your Order #" . $oid . " has been delivered. Thank you for shopping at Apna Bazaar!";
      } else {
        $nmsg = "Your Order #" . $oid . " is now " . $_POST["status"] . ".";
      }
      $stmtN = mysqli_prepare($conn, "INSERT INTO notifications (customer_id, message) VALUES (?, ?)");
      mysqli_stmt_bind_param($stmtN, "is", $orow["customer_id"], $nmsg);
      mysqli_stmt_execute($stmtN);
      // Also send the same message to the customer's own email address.
      $crow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT email FROM customers WHERE id = " . (int)$orow["customer_id"]));
      if ($crow && $crow["email"] != "") {
        $subject = "Apna Bazaar - Your Order #" . $oid . " is " . $_POST["status"];
        $eheaders = "From: Apna Bazaar <shop@apnabazaar.local>";
        @mail($crow["email"], $subject, $nmsg, $eheaders);
      }
    }
    $_SESSION["amsg"] = "Order status updated.";
    header("Location: admin.php"); exit;
  }
}

// Data for the page below.
$edit = null;
if (isset($_SESSION["admin"]) && isset($_GET["edit"])) {
  $r = mysqli_query($conn, "SELECT * FROM products WHERE id = " . (int)$_GET["edit"]);
  $edit = mysqli_fetch_assoc($r);
}
$allCats = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");
$catList = array();
while ($c = mysqli_fetch_assoc($allCats)) { $catList[] = $c; }
?>
<!DOCTYPE html>
<html>
<head><title>Admin Panel - Apna Bazaar</title><link rel="stylesheet" href="style.css"></head>
<body>
<header class="topbar">
  <div class="logo">🛒 Apna Bazaar — Admin</div>
  <a class="cart-link" href="index.php">← View Shop</a>
  <?php if (isset($_SESSION["admin"])) { ?><a class="auth-link" href="admin.php?logout=1">Logout</a><?php } ?>
</header>
<main class="wrap wrap-wide">
<?php if (!isset($_SESSION["admin"])) { ?>
  <div class="auth-box">
    <h1>Admin Login</h1>
    <?php if ($err != "") { ?><div class="err-box"><?php echo $err; ?></div><?php } ?>
    <form method="post" class="auth-form">
      <input type="text" name="username" placeholder="Admin username" required>
      <input type="password" name="password" placeholder="Admin password" required>
      <button class="btn" name="admin_login">Login</button>
    </form>
    <p class="cat-name">Demo: admin / admin123</p>
  </div>
<?php } else { ?>
  <h1>Admin Panel</h1>
  <?php if (isset($_SESSION["amsg"])) { ?><div class="ok-box"><?php echo $_SESSION["amsg"]; ?></div><?php unset($_SESSION["amsg"]); } ?>

  <?php
  $sales = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total),0) AS s, COUNT(*) AS c FROM orders WHERE status != 'Cancelled'"));
  $pcount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM products"));
  $ccount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM customers"));
  ?>
  <h2>Sales Report</h2>
  <div class="stats">
    <div class="card"><div class="emoji">💰</div><h3>Rs <?php echo number_format($sales["s"]); ?></h3><p class="cat-name">Total Sales</p></div>
    <div class="card"><div class="emoji">🧾</div><h3><?php echo $sales["c"]; ?></h3><p class="cat-name">Orders</p></div>
    <div class="card"><div class="emoji">📦</div><h3><?php echo $pcount["c"]; ?></h3><p class="cat-name">Products</p></div>
    <div class="card"><div class="emoji">👥</div><h3><?php echo $ccount["c"]; ?></h3><p class="cat-name">Customers</p></div>
  </div>
  <table>
    <tr><th>Top Products</th><th>Pieces Sold</th></tr>
    <?php
    $top = mysqli_query($conn, "SELECT p.name, SUM(oi.qty) AS q FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id GROUP BY oi.product_id ORDER BY q DESC LIMIT 5");
    while ($t = mysqli_fetch_assoc($top)) { ?>
      <tr><td><?php echo $t["name"] ? htmlspecialchars($t["name"]) : "Product (deleted)"; ?></td><td><?php echo $t["q"]; ?></td></tr>
    <?php } ?>
  </table>

  <?php
  $dr = mysqli_query($conn, "SELECT v FROM settings WHERE k = 'daily_report'");
  $drow = mysqli_fetch_assoc($dr);
  if ($drow && $drow["v"] != "") { ?>
  <div class="ok-box">📊 <b>Daily report (automatic):</b> <?php echo htmlspecialchars($drow["v"]); ?></div>
  <?php } ?>

  <h2><?php echo $edit ? "Edit Product" : "Add Product"; ?></h2>
  <form method="post" class="form-grid">
    <input type="hidden" name="pid" value="<?php echo $edit ? $edit["id"] : ""; ?>">
    <input type="text" name="pname" placeholder="Product name" value="<?php echo $edit ? htmlspecialchars($edit["name"]) : ""; ?>" required>
    <select name="pcat">
      <?php foreach ($catList as $c) { ?>
        <option <?php echo ($edit && $edit["category"] == $c["name"]) ? "selected" : ""; ?>><?php echo htmlspecialchars($c["name"]); ?></option>
      <?php } ?>
    </select>
    <input type="number" name="pprice" placeholder="Price (Rs)" step="0.01" min="0" value="<?php echo $edit ? $edit["price"] : ""; ?>" required>
    <input type="number" name="pold" placeholder="Old price (Rs) — 0 = no sale" step="0.01" min="0" value="<?php echo $edit ? $edit["old_price"] : ""; ?>">
    <input type="number" name="pstock" placeholder="Stock" min="0" value="<?php echo $edit ? $edit["stock"] : ""; ?>" required>
    <input type="text" name="pemoji" placeholder="Emoji (📱)" value="<?php echo $edit ? $edit["emoji"] : ""; ?>">
    <input type="text" name="pimage" placeholder="Photo file name (e.g. phone.jpg) — the photo goes in the images folder" value="<?php echo $edit ? htmlspecialchars($edit["image"]) : ""; ?>">
    <input type="text" name="pinfo" placeholder="Short info line" value="<?php echo $edit ? htmlspecialchars($edit["info"]) : ""; ?>">
    <button class="btn" name="save_product"><?php echo $edit ? "Update Product" : "Add Product"; ?></button>
    <?php if ($edit) { ?><a class="mini" href="admin.php">Cancel edit</a><?php } ?>
  </form>

  <h2>Products (Inventory)</h2>
  <table>
    <tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th></th></tr>
    <?php
    $prods = mysqli_query($conn, "SELECT * FROM products ORDER BY id");
    while ($p = mysqli_fetch_assoc($prods)) { ?>
      <tr>
        <td><?php echo $p["emoji"] . " " . htmlspecialchars($p["name"]); ?></td>
        <td><?php echo htmlspecialchars($p["category"]); ?></td>
        <td>Rs <?php echo number_format($p["price"]); ?><?php if ($p["old_price"] > $p["price"]) { ?><br><span class="old-price">Rs <?php echo number_format($p["old_price"]); ?></span><?php } ?></td>
        <td><?php echo $p["stock"]; ?></td>
        <td>
          <a class="mini" href="admin.php?edit=<?php echo $p["id"]; ?>">Edit</a>
          <a class="mini danger" href="admin.php?del_product=<?php echo $p["id"]; ?>" onclick="return confirm('Delete this product?');">Delete</a>
        </td>
      </tr>
    <?php } ?>
  </table>

  <h2>Categories</h2>
  <form method="post" class="form-grid">
    <input type="text" name="cname" placeholder="New category name" required>
    <button class="btn" name="add_category">Add Category</button>
  </form>
  <table>
    <tr><th>Category</th><th></th></tr>
    <?php foreach ($catList as $c) { ?>
      <tr>
        <td><?php echo htmlspecialchars($c["name"]); ?></td>
        <td><a class="mini danger" href="admin.php?del_category=<?php echo $c["id"]; ?>" onclick="return confirm('Delete this category?');">Delete</a></td>
      </tr>
    <?php } ?>
  </table>

  <h2>Customer Orders</h2>
  <table>
    <tr><th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th></tr>
    <?php
    $ords = mysqli_query($conn, "SELECT * FROM orders ORDER BY id DESC");
    while ($o = mysqli_fetch_assoc($ords)) {
      $items = mysqli_query($conn, "SELECT oi.qty, p.name FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = " . (int)$o["id"]);
      $lines = array();
      while ($it = mysqli_fetch_assoc($items)) { $lines[] = ($it["name"] ? htmlspecialchars($it["name"]) : "Product (deleted)") . " × " . $it["qty"]; }
    ?>
      <tr>
        <td>#<?php echo $o["id"]; ?><br><span class="cat-name"><?php echo $o["created_at"]; ?></span></td>
        <td><?php echo htmlspecialchars($o["customer_name"]); ?><br><span class="cat-name"><?php echo htmlspecialchars($o["phone"]); ?></span></td>
        <td><?php echo implode("<br>", $lines); ?></td>
        <td>Rs <?php echo number_format($o["total"]); ?></td>
        <td><?php echo htmlspecialchars($o["payment"]); ?></td>
        <td>
          <form method="post" class="status-form">
            <input type="hidden" name="oid" value="<?php echo $o["id"]; ?>">
            <select name="status">
              <?php foreach (array("Pending", "Shipped", "Delivered", "Cancelled") as $s) { ?>
                <option <?php echo $o["status"] == $s ? "selected" : ""; ?>><?php echo $s; ?></option>
              <?php } ?>
            </select>
            <button class="mini" name="set_status">Update</button>
          </form>
        </td>
      </tr>
    <?php } ?>
  </table>

  <h2>Customers</h2>
  <table>
    <tr><th>Name</th><th>Email</th><th>Joined</th></tr>
    <?php
    $custs = mysqli_query($conn, "SELECT * FROM customers ORDER BY id");
    while ($cu = mysqli_fetch_assoc($custs)) { ?>
      <tr><td><?php echo htmlspecialchars($cu["name"]); ?></td><td><?php echo htmlspecialchars($cu["email"]); ?></td><td><?php echo $cu["created_at"]; ?></td></tr>
    <?php } ?>
  </table>
<?php } ?>
</main>
</body>
</html>

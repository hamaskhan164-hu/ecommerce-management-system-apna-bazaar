<?php
// cart.php - the shopping cart (kept in the session) + place order.
session_start();
require "db.php";
if (!isset($_SESSION["cart"])) { $_SESSION["cart"] = array(); }

// stockOf($id) - how many of this product the shop still has in stock.
function stockOf($conn, $id) {
  $r = mysqli_query($conn, "SELECT stock FROM products WHERE id = " . (int)$id);
  $p = mysqli_fetch_assoc($r);
  return $p ? (int)$p["stock"] : 0;
}

// Add / plus / minus / remove - all come from simple links on the pages.
// Add and plus STOP at the stock limit: the cart can never hold more than the shop has.
if (isset($_GET["add"])) {
  $id = (int)$_GET["add"];
  $now = isset($_SESSION["cart"][$id]) ? $_SESSION["cart"][$id] : 0;
  if ($now >= stockOf($conn, $id)) {
    $_SESSION["notice"] = "No more stock for that product — your cart already has all of it.";
  } else {
    $_SESSION["cart"][$id] = $now + 1;
  }
  header("Location: index.php"); exit;
}
if (isset($_GET["plus"])) {
  $id = (int)$_GET["plus"];
  if ($_SESSION["cart"][$id] >= stockOf($conn, $id)) {
    $_SESSION["notice"] = "Stock limit reached — no more of that product in stock.";
  } else {
    $_SESSION["cart"][$id]++;
  }
  header("Location: cart.php"); exit;
}
if (isset($_GET["minus"])) {
  $id = (int)$_GET["minus"];
  $_SESSION["cart"][$id]--;
  if ($_SESSION["cart"][$id] <= 0) { unset($_SESSION["cart"][$id]); }
  header("Location: cart.php"); exit;
}
if (isset($_GET["remove"])) { unset($_SESSION["cart"][(int)$_GET["remove"]]); header("Location: cart.php"); exit; }

$msg = "";
// Place order: save the order + its items, take the stock down, clear the cart.
// Rule (boss): a guest can SEE the shop and read reviews freely, but to place
// an order, register + login is necessary. This check is on the server, so a
// guest order can never be saved.
if (isset($_POST["order"]) && !isset($_SESSION["customer_id"])) {
  $msg = "Please login first - to place an order, register and login is necessary.";
}
if (isset($_POST["order"]) && isset($_SESSION["customer_id"])) {
  $total = 0; $items = array();
  foreach ($_SESSION["cart"] as $id => $qty) {
    $r = mysqli_query($conn, "SELECT * FROM products WHERE id = " . (int)$id);
    $p = mysqli_fetch_assoc($r);
    if ($p) {
      // Security fix: check the stock AGAIN at checkout - it may have dropped
      // since the product was added to the cart. Never sell more than we have.
      $can = min($qty, (int)$p["stock"]);
      if ($can > 0) { $items[] = array($p, $can); $total += $p["price"] * $can; }
    }
  }
  // Delivery details validation - checked on the SERVER, never trusted from
  // the browser (boss's rule): the NAME takes only letters, the PHONE takes
  // only digits, the address must be a full address. A wrong detail means
  // NO order is placed and the cart stays exactly as it is.
  $cname = trim($_POST["cname"]); $phone = trim($_POST["phone"]); $addr = trim($_POST["address"]);
  $phoneDigits = str_replace(array(" ", "-"), "", $phone);
  $verr = "";
  if (!preg_match("/^[A-Za-z ]+$/", $cname)) { $verr = "Please write a correct name - only letters."; }
  elseif (!preg_match("/^[0-9]{10,13}$/", $phoneDigits)) { $verr = "Please write a correct phone number - only digits."; }
  elseif (strlen($addr) < 10) { $verr = "Please write your full delivery address."; }
  if ($verr != "") {
    $msg = $verr;
  } elseif ($items) {
    $cid = isset($_SESSION["customer_id"]) ? (int)$_SESSION["customer_id"] : 0;
    $pay = isset($_POST["payment"]) ? $_POST["payment"] : "Cash on Delivery";
    // Bank types: for Bank Transfer the customer also picks his bank (HBL, UBL
    // and so on), and the choice is saved inside the payment text, e.g.
    // "Bank Transfer (HBL)". Security: the bank name is checked on the SERVER
    // against this fixed list - a name sent by the browser is never trusted
    // on its own, so a fake bank name can never reach an order.
    if ($pay == "Bank Transfer") {
      $banks = array("HBL", "UBL", "MCB", "Meezan Bank", "Allied Bank (ABL)", "Bank Alfalah", "National Bank (NBP)", "Askari Bank", "Faysal Bank", "Standard Chartered");
      $bank = isset($_POST["bank"]) ? trim($_POST["bank"]) : "";
      if (in_array($bank, $banks)) { $pay = "Bank Transfer (" . $bank . ")"; }
    }
    $stmt = mysqli_prepare($conn, "INSERT INTO orders (customer_id, customer_name, phone, address, total, payment, status) VALUES (?, ?, ?, ?, ?, ?, 'Pending')");
    mysqli_stmt_bind_param($stmt, "isssds", $cid, $cname, $phoneDigits, $addr, $total, $pay);
    mysqli_stmt_execute($stmt);
    $oid = mysqli_insert_id($conn);
    $stmt2 = mysqli_prepare($conn, "INSERT INTO order_items (order_id, product_id, qty, price) VALUES (?, ?, ?, ?)");
    $stmt3 = mysqli_prepare($conn, "UPDATE products SET stock = stock - ? WHERE id = ?");
    foreach ($items as $it) {
      mysqli_stmt_bind_param($stmt2, "iiid", $oid, $it[0]["id"], $it[1], $it[0]["price"]);
      mysqli_stmt_execute($stmt2);
      mysqli_stmt_bind_param($stmt3, "ii", $it[1], $it[0]["id"]);
      mysqli_stmt_execute($stmt3);
    }
    $_SESSION["cart"] = array();
    // Review fix: a proper order confirmation page, instead of only a message here.
    header("Location: confirm.php?oid=" . $oid); exit;
  } else {
    $msg = "Sorry — the products in your cart just went out of stock. Please remove them and shop again.";
  }
}

// Read the cart items for the table below.
$rows = array(); $grand = 0;
foreach ($_SESSION["cart"] as $id => $qty) {
  $r = mysqli_query($conn, "SELECT * FROM products WHERE id = " . (int)$id);
  $p = mysqli_fetch_assoc($r);
  if ($p) { $rows[] = array($p, $qty); $grand += $p["price"] * $qty; }
}
?>
<!DOCTYPE html>
<html>
<head><title>Cart - Apna Bazaar</title><link rel="stylesheet" href="style.css"></head>
<body>
<header class="topbar">
  <div class="logo">🛒 Apna Bazaar</div>
  <button class="menu-btn" onclick="this.parentElement.classList.toggle('open')">☰</button>
  <a class="cart-link" href="index.php">← Back to Shop</a>
  <?php if (isset($_SESSION["customer_name"])) { ?>
    <span class="hello">Hello, <?php echo htmlspecialchars($_SESSION["customer_name"]); ?></span>
    <a class="auth-link" href="logout.php">Logout</a>
  <?php } else { ?>
    <a class="auth-link" href="login.php">Login</a>
    <a class="auth-link" href="register.php">Register</a>
  <?php } ?>
</header>
<main class="wrap">
  <h1>Your Cart</h1>
  <?php if ($msg != "") { ?><div class="ok-box"><?php echo $msg; ?></div><?php } ?>
  <?php if (isset($_SESSION["notice"])) { ?><div class="notice"><?php echo $_SESSION["notice"]; ?></div><?php unset($_SESSION["notice"]); } ?>
  <?php if (!$rows) { ?>
    <p>Your cart is empty. <a href="index.php">Go shopping →</a></p>
  <?php } else { ?>
    <table>
      <tr><th>Product</th><th>Price</th><th>Qty</th><th>Total</th><th></th></tr>
      <?php foreach ($rows as $row) { $p = $row[0]; $qty = $row[1]; ?>
        <tr>
          <td><?php if ($p["image"] != "") { ?><img class="thumb" src="images/<?php echo htmlspecialchars($p["image"]); ?>" alt=""> <?php } else { echo $p["emoji"] . " "; } ?><?php echo htmlspecialchars($p["name"]); ?></td>
          <td>Rs <?php echo number_format($p["price"]); ?></td>
          <td>
            <a class="mini" href="cart.php?minus=<?php echo $p["id"]; ?>">−</a>
            <?php echo $qty; ?>
            <a class="mini" href="cart.php?plus=<?php echo $p["id"]; ?>">+</a>
          </td>
          <td>Rs <?php echo number_format($p["price"] * $qty); ?></td>
          <td><a class="mini danger" href="cart.php?remove=<?php echo $p["id"]; ?>">Remove</a></td>
        </tr>
      <?php } ?>
    </table>
    <h2>Grand Total: Rs <?php echo number_format($grand); ?></h2>
    <?php if (!isset($_SESSION["customer_id"])) { ?>
      <div class="ok-box">To place an order, register and login is necessary.</div>
      <p><a class="btn" href="login.php">Login</a> <a class="btn" href="register.php">Register</a></p>
    <?php } else { ?>
    <form method="post" class="order-form">
      <h3>Delivery Details</h3>
      <input type="text" name="cname" placeholder="Your name" value="<?php echo htmlspecialchars(isset($_SESSION["customer_name"]) ? $_SESSION["customer_name"] : ""); ?>" required pattern="[A-Za-z ]+" title="Only letters" oninput="this.value = this.value.replace(/[^A-Za-z ]/g, '')">
      <input type="text" name="phone" placeholder="Phone number" required inputmode="numeric" title="Only digits" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
      <input type="text" name="address" placeholder="Delivery address" required minlength="10" title="Please write your full address">
      <h3>Payment Method</h3>
      <label class="pay-row"><input type="radio" name="payment" value="Cash on Delivery" checked onchange="payChanged()"> Cash on Delivery — pay when the order arrives</label>
      <label class="pay-row"><input type="radio" name="payment" value="JazzCash" onchange="payChanged()"> JazzCash</label>
      <label class="pay-row"><input type="radio" name="payment" value="EasyPaisa" onchange="payChanged()"> EasyPaisa</label>
      <label class="pay-row"><input type="radio" name="payment" value="Bank Transfer" onchange="payChanged()"> Bank Transfer</label>
      <div class="bank-row" id="bankRow" style="display:none;">
        <label>Choose your bank:
          <select name="bank">
            <option value="">— Select bank —</option>
            <option>HBL</option>
            <option>UBL</option>
            <option>MCB</option>
            <option>Meezan Bank</option>
            <option>Allied Bank (ABL)</option>
            <option>Bank Alfalah</option>
            <option>National Bank (NBP)</option>
            <option>Askari Bank</option>
            <option>Faysal Bank</option>
            <option>Standard Chartered</option>
          </select>
        </label>
      </div>
      <label class="pay-row"><input type="radio" name="payment" value="Debit/Credit Card" onchange="payChanged()"> Debit / Credit Card</label>
      <script>
      function payChanged() {
        var v = document.querySelector('input[name="payment"]:checked').value;
        document.getElementById('bankRow').style.display = (v === 'Bank Transfer') ? 'block' : 'none';
      }
      </script>
      <button class="btn" name="order">Place Order</button>
    </form>
    <?php } ?>
  <?php } ?>
</main>
<?php include "footer.php"; ?>
</body>
</html>

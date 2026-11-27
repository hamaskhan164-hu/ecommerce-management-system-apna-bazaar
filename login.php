<?php
// login.php - customer login. Short and simple:
// 1. find the customer by email - 2. check the password - 3. remember who is logged in (session).
// Security: after 5 wrong passwords the login locks for 15 minutes
// (same idea as the bank's PIN lock). A correct login clears the count.
session_start();
require "db.php";
$err = "";
if (isset($_POST["login"])) {
  $email = trim($_POST["email"]);
  $pass = $_POST["password"];
  $stmt = mysqli_prepare($conn, "SELECT id, name, password, failed_attempts, locked_until FROM customers WHERE email = ?");
  mysqli_stmt_bind_param($stmt, "s", $email);
  mysqli_stmt_execute($stmt);
  $r = mysqli_stmt_get_result($stmt);
  $c = mysqli_fetch_assoc($r);
  if ($c && $c["locked_until"] != "" && strtotime($c["locked_until"]) > time()) {
    $mins = ceil((strtotime($c["locked_until"]) - time()) / 60);
    $err = "Too many wrong tries. Try again in " . $mins . " minutes.";
  } elseif ($c && password_verify($pass, $c["password"])) {
    // Correct login: clear the wrong-try count and any lock.
    $stmt2 = mysqli_prepare($conn, "UPDATE customers SET failed_attempts = 0, locked_until = NULL WHERE id = ?");
    mysqli_stmt_bind_param($stmt2, "i", $c["id"]);
    mysqli_stmt_execute($stmt2);
    $_SESSION["customer_id"] = $c["id"];
    $_SESSION["customer_name"] = $c["name"];
    header("Location: index.php"); exit;
  } else {
    if ($c) {
      // If an old lock has already ended, the count starts again from 1.
      $tries = ($c["locked_until"] != "") ? 1 : $c["failed_attempts"] + 1;
      if ($tries >= 5) {
        // 5th wrong try: lock for 15 minutes.
        $lock = date("Y-m-d H:i:s", time() + 15 * 60);
        $stmt3 = mysqli_prepare($conn, "UPDATE customers SET failed_attempts = ?, locked_until = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt3, "isi", $tries, $lock, $c["id"]);
        mysqli_stmt_execute($stmt3);
        $err = "Wrong password 5 times. Login is locked for 15 minutes.";
      } else {
        $stmt3 = mysqli_prepare($conn, "UPDATE customers SET failed_attempts = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt3, "ii", $tries, $c["id"]);
        mysqli_stmt_execute($stmt3);
        $err = "Wrong email or password.";
      }
    } else {
      $err = "Wrong email or password.";
    }
  }
}
?>
<!DOCTYPE html>
<html>
<head><title>Login - Apna Bazaar</title><link rel="stylesheet" href="style.css"></head>
<body>
<header class="topbar">
  <div class="logo">🛒 Apna Bazaar</div>
  <button class="menu-btn" onclick="this.parentElement.classList.toggle('open')">☰</button>
  <a class="cart-link" href="index.php">← Back to Shop</a>
</header>
<main class="wrap">
  <div class="auth-box">
    <h1>Login</h1>
    <?php if ($err != "") { ?><div class="err-box"><?php echo $err; ?></div><?php } ?>
    <form method="post" class="auth-form">
      <input type="email" name="email" placeholder="Email" required>
      <input type="password" name="password" placeholder="Password" required>
      <button class="btn" name="login">Login</button>
    </form>
    <p><a href="forgot.php">Forgot password?</a></p>
    <p>No account yet? <a href="register.php">Register here</a></p>
  </div>
</main>
<?php include "footer.php"; ?>
</body>
</html>

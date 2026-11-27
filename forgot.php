<?php
// forgot.php - "Forgot password?" for customers. Short and simple:
// 1. take the email - 2. if it is registered, make a one-time link (good for 1 hour)
//    and email it - 3. always show the same message, so nobody can learn
//    from this page whether an email is registered or not.
session_start();
require "db.php";
$msg = "";
if (isset($_POST["forgot"])) {
  $email = trim($_POST["email"]);
  $stmt = mysqli_prepare($conn, "SELECT id FROM customers WHERE email = ?");
  mysqli_stmt_bind_param($stmt, "s", $email);
  mysqli_stmt_execute($stmt);
  $r = mysqli_stmt_get_result($stmt);
  if (mysqli_fetch_assoc($r)) {
    $token = bin2hex(random_bytes(16));
    $exp = date("Y-m-d H:i:s", time() + 60 * 60);
    $stmt2 = mysqli_prepare($conn, "INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt2, "sss", $email, $token, $exp);
    mysqli_stmt_execute($stmt2);
    $link = "http://localhost/EcommerceShop/reset.php?token=" . $token;
    $subject = "Apna Bazaar - Reset your password";
    $body = "Click this link to set a new password (it works for 1 hour):\n" . $link;
    $eheaders = "From: Apna Bazaar <shop@apnabazaar.local>";
    @mail($email, $subject, $body, $eheaders);
  }
  $msg = "If that email is registered, a reset link was sent. Check your Inbox and Spam.";
}
?>
<!DOCTYPE html>
<html>
<head><title>Forgot password - Apna Bazaar</title><link rel="stylesheet" href="style.css"></head>
<body>
<header class="topbar">
  <div class="logo">🛒 Apna Bazaar</div>
  <button class="menu-btn" onclick="this.parentElement.classList.toggle('open')">☰</button>
  <a class="cart-link" href="index.php">← Back to Shop</a>
</header>
<main class="wrap">
  <div class="auth-box">
    <h1>Forgot password</h1>
    <?php if ($msg != "") { ?><div class="err-box" style="background:#e8f5e9;border-color:#81c784;color:#1b5e20;"><?php echo $msg; ?></div><?php } ?>
    <form method="post" class="auth-form">
      <input type="email" name="email" placeholder="Your registered email" required>
      <button class="btn" name="forgot">Send reset link</button>
    </form>
    <p><a href="login.php">Back to Login</a></p>
  </div>
</main>
<?php include "footer.php"; ?>
</body>
</html>

<?php
// reset.php - set a new password from the emailed link. Short and simple:
// 1. check the link is real, unused and not expired - 2. take the new
//    password (8 letters or more) - 3. save it hashed, mark the link used,
//    and clear any login lock on that account.
session_start();
require "db.php";
$err = "";
$done = "";
$token = isset($_GET["token"]) ? $_GET["token"] : "";
$ok = false;
if ($token != "") {
  $stmt = mysqli_prepare($conn, "SELECT email FROM password_resets WHERE token = ? AND used = 0 AND expires_at > NOW()");
  mysqli_stmt_bind_param($stmt, "s", $token);
  mysqli_stmt_execute($stmt);
  $r = mysqli_stmt_get_result($stmt);
  $row = mysqli_fetch_assoc($r);
  if ($row) { $ok = true; $email = $row["email"]; }
}
if (!$ok) {
  $err = "This link is expired or already used. Ask for a new one from Forgot password.";
} elseif (isset($_POST["reset"])) {
  $pass = $_POST["password"];
  if (strlen($pass) < 8) {
    $err = "New password must be 8 letters or more.";
  } else {
    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $stmt2 = mysqli_prepare($conn, "UPDATE customers SET password = ?, failed_attempts = 0, locked_until = NULL WHERE email = ?");
    mysqli_stmt_bind_param($stmt2, "ss", $hash, $email);
    mysqli_stmt_execute($stmt2);
    $stmt3 = mysqli_prepare($conn, "UPDATE password_resets SET used = 1 WHERE token = ?");
    mysqli_stmt_bind_param($stmt3, "s", $token);
    mysqli_stmt_execute($stmt3);
    $done = "Password changed. Now login with your new password.";
    $ok = false;
  }
}
?>
<!DOCTYPE html>
<html>
<head><title>Reset password - Apna Bazaar</title><link rel="stylesheet" href="style.css"></head>
<body>
<header class="topbar">
  <div class="logo">🛒 Apna Bazaar</div>
  <button class="menu-btn" onclick="this.parentElement.classList.toggle('open')">☰</button>
  <a class="cart-link" href="index.php">← Back to Shop</a>
</header>
<main class="wrap">
  <div class="auth-box">
    <h1>Set a new password</h1>
    <?php if ($err != "") { ?><div class="err-box"><?php echo $err; ?></div><?php } ?>
    <?php if ($done != "") { ?><div class="err-box" style="background:#e8f5e9;border-color:#81c784;color:#1b5e20;"><?php echo $done; ?></div><p><a href="login.php">Go to Login</a></p><?php } ?>
    <?php if ($ok) { ?>
    <form method="post" class="auth-form">
      <input type="password" name="password" placeholder="New password (8 or more)" required>
      <button class="btn" name="reset">Change password</button>
    </form>
    <?php } ?>
  </div>
</main>
<?php include "footer.php"; ?>
</body>
</html>

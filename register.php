<?php
// register.php - new customer account. Short and simple:
// 1. take name, email, password - 2. check the email is new - 3. save it (password is hashed, never saved as plain text).
session_start();
require "db.php";
$err = "";
if (isset($_POST["register"])) {
  $name = trim($_POST["name"]);
  $email = trim($_POST["email"]);
  $pass = $_POST["password"];
  if ($name == "" || $email == "" || $pass == "") {
    $err = "Please fill all three boxes.";
  } else {
    // Is this email already registered?
    $stmt = mysqli_prepare($conn, "SELECT id FROM customers WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    if (mysqli_stmt_num_rows($stmt) > 0) {
      $err = "This email is already registered — please Login instead.";
    } else {
      $hash = password_hash($pass, PASSWORD_DEFAULT);
      $stmt2 = mysqli_prepare($conn, "INSERT INTO customers (name, email, password) VALUES (?, ?, ?)");
      mysqli_stmt_bind_param($stmt2, "sss", $name, $email, $hash);
      mysqli_stmt_execute($stmt2);
      // Log the new customer straight in, then go to the shop.
      $_SESSION["customer_id"] = mysqli_insert_id($conn);
      $_SESSION["customer_name"] = $name;
      header("Location: index.php"); exit;
    }
  }
}
?>
<!DOCTYPE html>
<html>
<head><title>Register - Apna Bazaar</title><link rel="stylesheet" href="style.css"></head>
<body>
<header class="topbar">
  <div class="logo">🛒 Apna Bazaar</div>
  <button class="menu-btn" onclick="this.parentElement.classList.toggle('open')">☰</button>
  <a class="cart-link" href="index.php">← Back to Shop</a>
</header>
<main class="wrap">
  <div class="auth-box">
    <h1>Create your account</h1>
    <?php if ($err != "") { ?><div class="err-box"><?php echo $err; ?></div><?php } ?>
    <form method="post" class="auth-form">
      <input type="text" name="name" placeholder="Your name" required>
      <input type="email" name="email" placeholder="Email" required>
      <input type="password" name="password" placeholder="Password" required>
      <button class="btn" name="register">Register</button>
    </form>
    <p>Already have an account? <a href="login.php">Login here</a></p>
  </div>
</main>
<?php include "footer.php"; ?>
</body>
</html>

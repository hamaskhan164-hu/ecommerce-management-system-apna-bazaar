<?php
// logout.php - log the customer out: forget who was logged in, back to the shop.
session_start();
unset($_SESSION["customer_id"]);
unset($_SESSION["customer_name"]);
header("Location: index.php"); exit;
?>

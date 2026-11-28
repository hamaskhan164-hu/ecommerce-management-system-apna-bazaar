<?php
// footer.php - the shop footer, included at the bottom of the customer pages
// (review fix): About Us, Contact and the Return Policy, so the store looks
// real and trusted. One file - change it here and every page changes.
?>
<footer class="footer">
  <div class="footer-cols">
    <div>
      <h4>🛒 Apna Bazaar</h4>
      <p><strong>About Us:</strong> Apna Bazaar is an online shop for mobiles, electronics, clothes, shoes and sports items — quality products at honest prices, delivered to your home all over Pakistan.</p>
    </div>
    <div>
      <h4>Contact</h4>
      <p>Email: hamaskhan164@gmail.com<br>
      Phone / WhatsApp: 0346-2656588<br>
      Timing: 9 AM to 9 PM, Monday to Saturday</p>
    </div>
    <div>
      <h4>Return Policy</h4>
      <p>7-day easy return: if a product is damaged or wrong, tell us within 7 days of delivery. The product must be unused and in its original packing, and we will replace it or refund your money.</p>
    </div>
  </div>
  <p class="footer-line">© 2026 Apna Bazaar — E-Commerce Management System. Cash on Delivery available all over Pakistan.</p>
</footer>
<script>
// Review fix: the yellow notice is a popup at the top-right - it hides
// itself after 3 seconds instead of pushing the page down.
setTimeout(function() {
  var ns = document.querySelectorAll(".notice");
  for (var i = 0; i < ns.length; i++) { ns[i].style.display = "none"; }
}, 3000);
</script>

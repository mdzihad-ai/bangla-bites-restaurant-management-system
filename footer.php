
</main>

<footer class="site-footer mt-5">

    <div class="container py-5">

        <div class="row g-4">

            <!-- Brand & Description -->
            <div class="col-lg-5">

                <a
                    class="navbar-brand brand text-white"
                    href="index.php"
                >
                    <span class="brand-mark">BB</span>
                     BANGLA
                    <span>BITES</span>
                </a>

                <p class="footer-muted mt-3">
                    Where the Authentic Taste of Bangladesh Meets the Warmth of Exceptional Hospitality.</br>
                    Authentic Bangladeshi Cuisine · Traditional Flavors · Heartfelt Hospitality </br>
                    BANGLA BITES — AUTHENTIC BANGLADESHI RESTAURENT IN INDONESIA 
                </p>

            </div>


            <!-- Explore Links -->
            <div class="col-6 col-lg-3">

                <h6>Explore</h6>

                <a href="about.php">OUR STORY</a>
                <a href="menu.php">OUR MENU</a>
                <a href="reviews.php">CUSTOMER REVIEWS</a>
                <a href="location.php">FIND US</a>

            </div>


            <!-- Contact Information -->
            <div class="col-6 col-lg-4">

                <h6>Contact</h6>

                <p class="footer-muted mb-1">
                    <?= e(setting('address', 'J86W+Q34, Desa_karangsentul, Karangsentul, Kec. Padamara, Kabupaten Purbalingga, Jawa Tengah 53372')) ?>
                </p>

                <p class="footer-muted mb-1">
                    <?= e(setting('phone', '+62813-1789-216')) ?>
                </p>

                <p class="footer-muted">
                    <?= e(setting('email', 'banglabites.bd@gmail.com')) ?>
                </p>

            </div>

        </div>


        <!-- Footer Bottom -->
        <hr class="footer-line">

        <div class="d-flex flex-wrap justify-content-between gap-2 footer-muted small">

            <span>
                © <?= date('Y') ?> BANGLA BITES. All rights reserved.
            </span>

            <a href="admin/login.php">
                ADMIN
            </a>

        </div>

    </div>

</footer>


<!-- Bootstrap JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Custom JavaScript -->
<script src="assets/js/app.js"></script>

</body>
</html>

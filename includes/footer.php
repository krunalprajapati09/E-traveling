<style>
.tc-footer {
    background: rgba(4, 8, 15, 0.96);
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    color: #94a3b8;
    font-family: 'Poppins', sans-serif;
    padding: 56px 0 28px;
    margin-top: 60px;
    position: relative;
    z-index: 2;
}
.tc-footer-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 24px;
}
.tc-footer-grid {
    display: grid;
    grid-template-columns: 1.3fr 1fr 1.2fr 1.1fr;
    gap: 32px;
    margin-bottom: 40px;
}
.tc-footer h6 {
    color: #ffffff;
    font-size: 14px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 16px;
}
.tc-footer p {
    font-size: 13.5px;
    line-height: 1.7;
    color: #94a3b8;
    margin: 0;
}
.tc-footer-links {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px 16px;
    list-style: none;
    padding: 0;
    margin: 0;
}
.tc-footer-links a {
    color: #94a3b8;
    text-decoration: none;
    font-size: 13.5px;
    transition: color 0.2s;
}
.tc-footer-links a:hover {
    color: #00eaff;
}
.tc-newsletter {
    display: flex;
    margin-top: 14px;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.14);
    border-radius: 10px;
    overflow: hidden;
}
.tc-newsletter input {
    flex: 1;
    min-width: 0;
    background: transparent;
    border: none;
    padding: 10px 14px;
    color: #fff;
    font-size: 13px;
    outline: none;
}
.tc-newsletter button {
    background: linear-gradient(135deg, #00eaff, #00ff88);
    color: #060b14;
    border: none;
    padding: 0 16px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 700;
}
.tc-instafeed {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 8px;
    list-style: none;
    padding: 0;
    margin: 0;
}
.tc-instafeed li img {
    width: 100%;
    aspect-ratio: 1 / 1;
    object-fit: cover;
    border-radius: 8px;
    display: block;
}
.tc-footer-bottom {
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    padding-top: 22px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    font-size: 13px;
}
.tc-footer-social {
    display: flex;
    gap: 10px;
}
.tc-footer-social a {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.12);
    color: #cbd5e1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    transition: all 0.2s;
}
.tc-footer-social a:hover {
    background: rgba(0, 234, 255, 0.15);
    color: #00eaff;
    border-color: #00eaff;
}
@media (max-width: 992px) {
    .tc-footer-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 576px) {
    .tc-footer-grid { grid-template-columns: 1fr; }
    .tc-footer-bottom { flex-direction: column; text-align: center; }
}
</style>

<footer class="tc-footer footer-area">
    <div class="tc-footer-container">
        <div class="tc-footer-grid">
            <div>
                <h6>About TravelCore</h6>
                <p>Discover handpicked travel packages across India and beyond. Seamless booking, transparent pricing, and unforgettable experiences.</p>
            </div>
            <div>
                <h6>Quick Links</h6>
                <ul class="tc-footer-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="packages.php">Packages</a></li>
                    <li><a href="blog.php">Blog</a></li>
                    <li><a href="contact.php">Contact</a></li>
                    <li><a href="my-bookings.php">My Bookings</a></li>
                    <li><a href="wishlist.php">Wishlist</a></li>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="login.php">Login</a></li>
                </ul>
            </div>
            <div>
                <h6>Newsletter</h6>
                <p>Get the latest travel deals and destination guides straight to your inbox.</p>
                <form action="packages.php" method="get" class="tc-newsletter">
                    <input name="search" placeholder="Search destinations..." type="text">
                    <button type="submit" aria-label="Search"><i class="fa-solid fa-paper-plane"></i></button>
                </form>
            </div>
            <div>
                <h6>InstaFeed</h6>
                <ul class="tc-instafeed">
                    <?php for ($i = 1; $i <= 8; $i++): ?>
                        <li><img src="img/i<?= $i ?>.jpg" alt="Travel gallery <?= $i ?>" loading="lazy"></li>
                    <?php endfor; ?>
                </ul>
            </div>
        </div>

        <div class="tc-footer-bottom">
            <p>Copyright &copy; <?= date('Y') ?> TravelCore. All rights reserved | Made with <i class="fa-solid fa-heart" style="color:#ff4b6e;"></i> for Travelers</p>
            <div class="tc-footer-social">
                <a href="index.php" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                <a href="index.php" aria-label="Twitter"><i class="fa-brands fa-twitter"></i></a>
                <a href="index.php" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                <a href="index.php" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a>
            </div>
        </div>
    </div>
</footer>

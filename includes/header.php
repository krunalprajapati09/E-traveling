<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$tc_current = basename($_SERVER['PHP_SELF']);
?>
<style>
.tc-header {
    position: sticky;
    top: 0;
    left: 0;
    width: 100%;
    z-index: 999;
    background: rgba(6, 11, 20, 0.88);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    font-family: 'Poppins', sans-serif;
}
.tc-header-inner {
    max-width: 1250px;
    margin: 0 auto;
    padding: 12px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
}
.tc-logo {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    flex-shrink: 0;
}
.tc-logo img {
    height: 36px;
    width: auto;
    display: block;
}
.tc-nav {
    display: flex;
    align-items: center;
    gap: 6px;
    list-style: none;
    margin: 0;
    padding: 0;
}
.tc-nav a {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 14px;
    border-radius: 10px;
    color: #e2e8f0;
    text-decoration: none;
    font-size: 13.5px;
    font-weight: 500;
    transition: background 0.2s, color 0.2s;
    white-space: nowrap;
}
.tc-nav a:hover,
.tc-nav a.active {
    color: #00eaff;
    background: rgba(0, 234, 255, 0.1);
}
.tc-nav a.tc-cta {
    background: linear-gradient(135deg, #00eaff, #00ff88);
    color: #060b14;
    font-weight: 700;
}
.tc-nav a.tc-cta:hover {
    opacity: 0.92;
    color: #060b14;
}
.tc-burger {
    display: none;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.18);
    color: #fff;
    width: 40px;
    height: 40px;
    border-radius: 10px;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 18px;
}
@media (max-width: 920px) {
    .tc-burger { display: inline-flex; }
    .tc-nav {
        position: fixed;
        top: 65px;
        left: 0;
        right: 0;
        background: rgba(6, 11, 20, 0.97);
        border-bottom: 1px solid rgba(255, 255, 255, 0.12);
        flex-direction: column;
        align-items: stretch;
        padding: 16px 24px 22px;
        gap: 6px;
        display: none;
        max-height: calc(100vh - 65px);
        overflow-y: auto;
    }
    .tc-nav.open { display: flex; }
    .tc-nav a { padding: 11px 14px; font-size: 14px; }
}
</style>

<header class="tc-header" id="header">
    <div class="tc-header-inner">
        <a href="index.php" class="tc-logo">
            <img src="img/logo.png" alt="TravelCore">
        </a>

        <button type="button" class="tc-burger" id="tcBurger" aria-label="Toggle navigation" aria-expanded="false">
            <i class="fa-solid fa-bars"></i>
        </button>

        <ul class="tc-nav" id="tcNav">
            <li><a href="index.php" class="<?= $tc_current === 'index.php' ? 'active' : '' ?>"><i class="fa-solid fa-house"></i> Home</a></li>
            <li><a href="packages.php" class="<?= ($tc_current === 'packages.php' || $tc_current === 'package-details.php') ? 'active' : '' ?>"><i class="fa-solid fa-suitcase-rolling"></i> Packages</a></li>
            <li><a href="blog.php" class="<?= ($tc_current === 'blog.php' || $tc_current === 'blog-details.php') ? 'active' : '' ?>"><i class="fa-solid fa-newspaper"></i> Blog</a></li>
            <li><a href="contact.php" class="<?= $tc_current === 'contact.php' ? 'active' : '' ?>"><i class="fa-solid fa-envelope"></i> Contact</a></li>
            <?php if (isset($_SESSION['user_id'])): ?>
                <li><a href="my-bookings.php" class="<?= $tc_current === 'my-bookings.php' ? 'active' : '' ?>"><i class="fa-solid fa-ticket"></i> My Bookings</a></li>
                <li><a href="wishlist.php" class="<?= $tc_current === 'wishlist.php' ? 'active' : '' ?>"><i class="fa-solid fa-heart"></i> Wishlist</a></li>
                <li><a href="profile.php" class="tc-cta"><i class="fa-solid fa-user"></i> <?= htmlspecialchars($_SESSION['user_name'] ?? 'Profile') ?></a></li>
            <?php else: ?>
                <li><a href="login.php" class="tc-cta"><i class="fa-solid fa-right-to-bracket"></i> Login</a></li>
            <?php endif; ?>
        </ul>
    </div>
</header>

<script>
(function() {
    var btn = document.getElementById('tcBurger');
    var nav = document.getElementById('tcNav');
    if (btn && nav) {
        btn.addEventListener('click', function() {
            var isOpen = nav.classList.toggle('open');
            btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            btn.innerHTML = isOpen ? '<i class="fa-solid fa-xmark"></i>' : '<i class="fa-solid fa-bars"></i>';
        });
    }
})();
</script>

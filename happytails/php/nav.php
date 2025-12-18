<?php
// nav.php — shared navigation bar (Tailwind Style matching index.html)

/**
 * Auto-detect correct base path:
 * - If this nav.php lives in /php and is included by /php pages => $BASE = '' and assets are ../assets
 * - If included by a page outside /php => $BASE = 'php/' and assets are assets/
 */
$currentFile = str_replace('\\', '/', __FILE__);
$isInPhpFolder = (basename(dirname($currentFile)) === 'php');

$BASE = $isInPhpFolder ? '' : 'php/';
$ASSETS = $isInPhpFolder ? '../assets/' : 'assets/';

// Determine home link
if (isset($_SESSION['user_id'])) {
    $HOME = $isInPhpFolder ?
        ($_SESSION['role'] === 'admin' ? 'admin.php' : 'mybookings.php') :
        'php/mybookings.php';
} else {
    $HOME = $isInPhpFolder ? '../index.html' : 'index.html';
}

$isLoggedIn = isset($_SESSION['user_id']);
$role = $_SESSION['role'] ?? '';
?>

<!-- FontAwesome + Google Fonts + Tailwind -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdn.tailwindcss.com"></script>
<link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;800&family=Montserrat:wght@300;400;500;600;700&display=swap"
    rel="stylesheet">

<style>
    /* Navbar styles from index.html */
    .navbar-luxury {
        backdrop-filter: blur(20px);
        background: rgba(255, 255, 255, 0.98);
        box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
        border-bottom: 1px solid rgba(236, 72, 153, 0.15);
    }

    /* Link hover animation (simple transition as per index.html desktop menu) */
    .nav-link-luxury {
        color: #374151;
        /* gray-700 */
        font-weight: 500;
        transition: color 0.3s ease;
        text-decoration: none !important;
    }

    .nav-link-luxury:hover {
        color: #DB2777;
        /* pink-600 */
        text-decoration: none !important;
    }

    /* Button styles */
    .luxury-button-nav {
        background: linear-gradient(135deg, #ec4899 0%, #bd0f75 100%);
        color: white;
        transition: all 0.3s ease;
        text-decoration: none !important;
    }

    .luxury-button-nav:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(236, 72, 153, 0.3);
        color: white !important;
    }

    /* Overlay Menu (Mobile) */
    .overlay-menu {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, rgba(236, 72, 153, 0.98) 0%, rgba(219, 39, 119, 0.98) 100%);
        z-index: 2000;
        /* High z-index */
        transform: translateX(-100%);
        transition: transform 0.5s cubic-bezier(0.77, 0, 0.175, 1);
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
    }

    .overlay-menu.active {
        transform: translateX(0);
    }

    .menu-link-mobile {
        font-size: 2rem;
        font-family: 'Playfair Display', serif;
        color: white;
        transition: all 0.3s ease;
        display: inline-block;
        margin-bottom: 1.5rem;
        text-decoration: none !important;
    }

    .menu-link-mobile:hover {
        transform: translateX(10px);
        color: #ffe4e6;
        /* pink-100 */
    }
</style>

<!-- Navbar HTML matching index.html structure -->
<nav class="navbar-luxury fixed w-full top-0 z-[1000]">
    <div class="max-w-7xl mx-auto px-6 py-4">
        <div class="flex justify-between items-center">

            <!-- Brand -->
            <a href="<?= htmlspecialchars($HOME) ?>" class="flex items-center space-x-3 text-decoration-none group">
                <img src="<?= htmlspecialchars($ASSETS) ?>htlogo.png" alt="HappyTails"
                    class="h-12 w-auto group-hover:scale-105 transition-transform" />
                <div>
                    <span class="text-2xl font-bold text-gray-800 block"
                        style="font-family: 'Playfair Display', serif;">HappyTails</span>
                    <span class="text-xs text-gray-500 uppercase tracking-wider">Luxury Pet Spa</span>
                </div>
            </a>

            <!-- Desktop Menu -->
            <div class="hidden md:flex items-center space-x-8">
                <?php if ($role === 'admin'): ?>
                    <a href="manage_services.php" class="nav-link-luxury">Admin</a>
                    <a href="admin_bookings.php" class="nav-link-luxury">Bookings</a>
                <?php endif; ?>

                <?php if ($isLoggedIn): ?>
                    <a href="daily_dashboard.php" class="nav-link-luxury">Daily</a>
                    <a href="weekly_availability.php" class="nav-link-luxury">Weekly</a>
                    <a href="monthly_dashboard.php" class="nav-link-luxury">Monthly</a>
                    <a href="mybookings.php" class="nav-link-luxury">My Bookings</a>
                    <a href="pet_profile.php" class="nav-link-luxury">Pets</a>
                    <a href="booking.php" class="luxury-button-nav px-6 py-2 rounded-full font-bold">Book</a>
                    <a href="logout.php" class="text-gray-500 hover:text-pink-600 font-medium ml-4"><i
                            class="fas fa-sign-out-alt"></i></a>
                <?php else: ?>
                    <a href="login.php"
                        class="text-pink-600 font-semibold hover:bg-pink-50 px-4 py-2 rounded-lg transition-all">Login</a>
                    <a href="register.php" class="luxury-button-nav px-6 py-2 rounded-full font-bold">Sign Up</a>
                <?php endif; ?>
            </div>

            <!-- Hamburger Button (Mobile) -->
            <button id="open-menu-btn" class="text-gray-700 text-3xl md:hidden hover:text-pink-600 transition-colors">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </div>
</nav>

<!-- Push content down so it's not hidden behind fixed nav -->
<div class="h-24"></div>

<!-- Mobile Overlay Menu -->
<div id="overlay-menu" class="overlay-menu">
    <button id="close-menu-btn"
        class="absolute top-8 right-8 text-white text-4xl hover:rotate-90 transition-transform">&times;</button>

    <?php if ($isLoggedIn): ?>
        <a href="daily_dashboard.php" class="menu-link-mobile">Daily</a>
        <a href="weekly_availability.php" class="menu-link-mobile">Weekly</a>
        <a href="monthly_dashboard.php" class="menu-link-mobile">Monthly</a>
        <a href="mybookings.php" class="menu-link-mobile">My Bookings</a>
        <a href="pet_profile.php" class="menu-link-mobile">Pets</a>
        <a href="booking.php" class="menu-link-mobile">Book</a>
        <a href="logout.php" class="menu-link-mobile">Logout</a>
    <?php else: ?>
        <a href="<?= htmlspecialchars($isInPhpFolder ? '../index.html' : 'index.html') ?>" class="menu-link-mobile">Home</a>
        <a href="login.php" class="menu-link-mobile">Login</a>
        <a href="register.php" class="menu-link-mobile">Sign Up</a>
    <?php endif; ?>
</div>

<script>
    // Toggle Mobile Menu
    const openBtn = document.getElementById('open-menu-btn');
    const closeBtn = document.getElementById('close-menu-btn');
    const menu = document.getElementById('overlay-menu');

    if (openBtn && menu) {
        openBtn.addEventListener('click', () => menu.classList.add('active'));
    }
    if (closeBtn && menu) {
        closeBtn.addEventListener('click', () => menu.classList.remove('active'));
    }
</script>
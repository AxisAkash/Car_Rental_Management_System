<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <meta name="theme-color" content="#0b0d10">
    <title><?= e($title ?? APP_NAME) ?> | <?= APP_NAME ?></title>
    <script>
        (function () {
            const saved = localStorage.getItem('nordvale-theme') || 'dark';
            document.documentElement.setAttribute('data-theme', saved);
        })();
    </script>
    <link rel="icon" href="<?= asset('images/nordvale-favicon.svg') ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body data-base-url="<?= url('/') ?>">
<nav class="nv-navbar" data-navbar>
    <div class="nv-container nv-nav-inner">
        <a class="nv-brand" href="<?= url('/') ?>" aria-label="<?= APP_NAME ?> home">
            <img src="<?= asset('images/nordvale-logo.svg') ?>" alt="<?= APP_NAME ?> logo" class="nv-brand-mark">
            <span class="nv-brand-text"><?= APP_NAME ?></span>
        </a>

        <button class="nv-menu-toggle" type="button" data-menu-toggle aria-label="Open menu">
            <span></span><span></span>
        </button>

        <div class="nv-nav-links" data-nav-menu>
            <a class="nv-link" href="<?= url('/') ?>">Home</a>
            <a class="nv-link" href="<?= url('/cars') ?>">Fleet</a>
            <a class="nv-link" href="<?= url('/blog') ?>">Stories</a>
            <?php if (Auth::check()): ?>
                <?php if (Auth::isAdmin()): ?>
                    <a class="nv-link" href="<?= url('/admin/dashboard') ?>">Dashboard</a>
                <?php endif; ?>
                <a class="nv-link" href="<?= url('/profile') ?>">Profile</a>
                <form method="POST" action="<?= url('/logout') ?>" class="inline-form"><?= Csrf::field() ?><button class="nv-btn nv-btn-ghost nv-btn-small" type="submit">Log out</button></form>
            <?php else: ?>
                <a class="nv-link" href="<?= url('/login') ?>">Login</a>
                <a class="nv-btn nv-btn-primary nv-btn-small" href="<?= url('/register') ?>">Join Now</a>
            <?php endif; ?>
            <button class="theme-toggle" type="button" data-theme-toggle aria-label="Toggle dark and light mode">
                <span class="theme-toggle-dot"></span>
                <span class="theme-toggle-text">Theme</span>
            </button>
        </div>
    </div>
</nav>

<main class="nv-page">
    <div class="nv-container flash-shell">
        <?php require app_path('views/partials/flash.php'); ?>
    </div>
    <?= $content ?>
</main>

<footer class="nv-footer">
    <div class="nv-container footer-grid">
        <div class="footer-brand">
            <a class="nv-brand footer-logo" href="<?= url('/') ?>">
                <img src="<?= asset('images/nordvale-logo.svg') ?>" alt="<?= APP_NAME ?> logo" class="nv-brand-mark">
                <span class="nv-brand-text"><?= APP_NAME ?></span>
            </a>
            <p><?= BRAND_TAGLINE ?></p>
        </div>
        <div>
            <h4>Platform</h4>
            <a href="<?= url('/cars') ?>">Fleet</a>
            <a href="<?= url('/blog') ?>">Stories</a>
            <a href="<?= url('/login') ?>">Member Access</a>
        </div>
        <div>
            <h4>Services</h4>
            <a href="<?= url('/cars?type=Private+car') ?>">Private car</a>
            <a href="<?= url('/cars?type=SUV') ?>">Executive SUV</a>
            <a href="<?= url('/cars?type=Microbus') ?>">Group mobility</a>
        </div>
        <div>
            <h4>Concierge</h4>
            <p><?= e(BRAND_EMAIL) ?><br><?= e(BRAND_PHONE) ?><br><?= e(BRAND_ADDRESS) ?></p>
            <div class="social-row"><span>in</span><span>ig</span><span>x</span></div>
        </div>
    </div>
    <div class="nv-container footer-bottom">
        <span>© <?= date('Y') ?> <?= APP_NAME ?>. Premium rental management system.</span>
        <span>Designed for clean automotive experiences.</span>
    </div>
</footer>

<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>

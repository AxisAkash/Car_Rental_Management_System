<?php
/** Site layout for public, member and auth pages. $pageType: 'marketing' (editorial) or 'app' (compact). */
$pageType = $pageType ?? 'app';
$user = Auth::user();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<?php require app_path('views/partials/head.php'); ?>
</head>
<body class="page-<?= e($pageType) ?>">
<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header">
    <div class="container site-header__inner">
        <a class="brand" href="<?= e(url('/')) ?>">
            <img class="brand__mark" src="<?= e(asset('images/nordvale-logo.svg')) ?>" alt="" width="32" height="32">
            <span><?= e(APP_NAME) ?></span>
        </a>

        <nav class="site-nav" id="site-nav" aria-label="Main" data-nav>
            <a class="site-nav__link" href="<?= e(url('/cars')) ?>" <?= is_current('/cars') ? 'aria-current="page"' : '' ?>>Fleet</a>
            <a class="site-nav__link" href="<?= e(url('/#how-it-works')) ?>">How it works</a>
            <a class="site-nav__link" href="<?= e(url('/blog')) ?>" <?= is_current('/blog') ? 'aria-current="page"' : '' ?>>Stories</a>
            <?php if (Auth::isAdmin()): ?>
                <a class="site-nav__link" href="<?= e(url('/admin/dashboard')) ?>">Admin</a>
            <?php endif; ?>
            <div class="site-nav__extra">
                <?php if (!Auth::check()): ?>
                    <a class="btn btn--secondary" href="<?= e(url('/login')) ?>">Log in</a>
                    <a class="btn btn--primary" href="<?= e(url('/register')) ?>">Create account</a>
                <?php endif; ?>
            </div>
        </nav>

        <div class="site-header__actions">
            <button class="btn btn--ghost btn--sm theme-toggle" type="button" data-theme-toggle aria-label="Switch colour theme">
                <?= icon('sun', 'theme-toggle__icon--light') ?><?= icon('moon', 'theme-toggle__icon--dark') ?>
                <span class="theme-toggle__label" data-theme-label>Theme</span>
            </button>

            <?php if ($user): ?>
                <div class="user-menu" data-menu>
                    <button class="user-menu__button" type="button" aria-expanded="false" aria-controls="user-menu" aria-haspopup="true" data-menu-button>
                        <span class="avatar" aria-hidden="true">
                            <?php if (!empty($user['profile_picture'])): ?><img src="<?= e(image_url($user['profile_picture'])) ?>" alt=""><?php else: ?><?= e(initials($user['name'])) ?><?php endif; ?>
                        </span>
                        <span class="user-menu__name"><?= e($user['name']) ?></span>
                        <?= icon('chevron-down', 'icon--sm') ?>
                    </button>
                    <div class="menu" id="user-menu" hidden data-menu-panel>
                        <div class="menu__header"><strong><?= e($user['name']) ?></strong><span><?= e($user['email']) ?></span></div>
                        <?php if (Auth::isAdmin()): ?>
                            <a class="menu__item" href="<?= e(url('/admin/dashboard')) ?>"><?= icon('grid') ?>Admin dashboard</a>
                        <?php endif; ?>
                        <a class="menu__item" href="<?= e(url('/profile')) ?>"><?= icon('user') ?>My account</a>
                        <?php if (Auth::isMember()): ?>
                            <a class="menu__item" href="<?= e(url('/profile?tab=bookings')) ?>"><?= icon('calendar') ?>My bookings</a>
                        <?php endif; ?>
                        <form method="POST" action="<?= e(url('/logout')) ?>">
                            <?= Csrf::field() ?>
                            <button class="menu__item" type="submit"><?= icon('log-out') ?>Log out</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="cluster site-header__guest">
                    <a class="btn btn--ghost btn--sm" href="<?= e(url('/login')) ?>">Log in</a>
                    <a class="btn btn--primary btn--sm" href="<?= e(url('/register')) ?>">Create account</a>
                </div>
            <?php endif; ?>

            <button class="btn btn--ghost btn--icon nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" data-nav-toggle>
                <?= icon('menu') ?><span class="visually-hidden">Menu</span>
            </button>
        </div>
    </div>
</header>

<main id="main" tabindex="-1">
<?= $content ?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="site-footer__grid">
            <div>
                <a class="brand" href="<?= e(url('/')) ?>"><img class="brand__mark" src="<?= e(asset('images/nordvale-logo.svg')) ?>" alt="" width="32" height="32"><span><?= e(APP_NAME) ?></span></a>
                <p class="muted site-footer__tagline"><?= e(BRAND_TAGLINE) ?></p>
            </div>
            <div>
                <h2>Rent</h2>
                <ul>
                    <li><a href="<?= e(url('/cars')) ?>">All cars</a></li>
                    <?php foreach (['Private car' => 'Sedans', 'SUV' => 'SUVs', 'Microbus' => 'Microbuses', 'Pick-up' => 'Pick-ups'] as $type => $label): ?>
                        <li><a href="<?= e(url('/cars?type=' . urlencode($type))) ?>"><?= e($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div>
                <h2>Company</h2>
                <ul>
                    <li><a href="<?= e(url('/#how-it-works')) ?>">How it works</a></li>
                    <li><a href="<?= e(url('/blog')) ?>">Customer stories</a></li>
                    <li><a href="<?= e(url(Auth::check() ? '/profile' : '/login')) ?>"><?= Auth::check() ? 'My account' : 'Log in' ?></a></li>
                </ul>
            </div>
            <div>
                <h2>Contact</h2>
                <ul class="site-footer__contact">
                    <?php if (BRAND_PHONE !== ''): ?><li><?= icon('phone', 'icon--sm') ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', BRAND_PHONE)) ?>"><?= e(BRAND_PHONE) ?></a></li><?php endif; ?>
                    <?php if (BRAND_EMAIL !== ''): ?><li><?= icon('mail', 'icon--sm') ?><a href="mailto:<?= e(BRAND_EMAIL) ?>"><?= e(BRAND_EMAIL) ?></a></li><?php endif; ?>
                    <li><?= icon('map-pin', 'icon--sm') ?><span><?= e(BRAND_ADDRESS) ?></span></li>
                </ul>
            </div>
        </div>
        <div class="site-footer__bottom">
            <span>© <?= date('Y') ?> <?= e(APP_NAME) ?></span>
            <span>Portfolio project: bookings are real, payments are simulated.</span>
        </div>
    </div>
</footer>

<?php require app_path('views/partials/toasts.php'); ?>
<?php require app_path('views/partials/confirm-dialog.php'); ?>
</body>
</html>

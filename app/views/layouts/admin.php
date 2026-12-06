<?php
/** Admin app shell: sidebar on desktop, top bar with a drawer below 1024px. */
$pageType = 'app';
$adminStyles = true;
$noindex = true;
$user = Auth::user();
$nav = [
    ['/admin/dashboard', 'grid', 'Dashboard', true],
    ['/admin/orders', 'receipt', 'Orders', false],
    ['/admin/cars', 'car', 'Cars', false],
    ['/admin/members', 'users', 'Members', false],
];
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<?php require app_path('views/partials/head.php'); ?>
</head>
<body class="page-app page-admin">
<a class="skip-link" href="#main">Skip to content</a>
<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar" data-admin-sidebar aria-label="Admin">
        <a class="brand" href="<?= e(url('/admin/dashboard')) ?>">
            <img class="brand__mark" src="<?= e(asset('images/nordvale-logo.svg')) ?>" alt="" width="32" height="32">
            <span><?= e(APP_NAME) ?></span>
        </a>
        <nav class="admin-nav" aria-label="Admin sections">
            <?php foreach ($nav as [$path, $iconName, $label, $exact]): ?>
                <a href="<?= e(url($path)) ?>" <?= is_current($path, $exact) || ($exact && Request::path() === '/admin') ? 'aria-current="page"' : '' ?>><?= icon($iconName) ?><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <p class="admin-sidebar__label">Website</p>
        <nav class="admin-nav" aria-label="Website">
            <a href="<?= e(url('/blog')) ?>"><?= icon('book') ?>Stories (moderate)</a>
            <a href="<?= e(url('/')) ?>"><?= icon('external') ?>View site</a>
        </nav>
        <div class="admin-sidebar__footer">
            <div class="admin-user">
                <span class="avatar" aria-hidden="true"><?= e(initials($user['name'] ?? '')) ?></span>
                <div><strong><?= e($user['name'] ?? '') ?></strong><span>Administrator</span></div>
            </div>
            <button class="btn btn--ghost btn--sm theme-toggle" type="button" data-theme-toggle aria-label="Switch colour theme">
                <?= icon('sun', 'theme-toggle__icon--light') ?><?= icon('moon', 'theme-toggle__icon--dark') ?>
                <span data-theme-label>Theme</span>
            </button>
            <form method="POST" action="<?= e(url('/logout')) ?>">
                <?= Csrf::field() ?>
                <button class="btn btn--ghost btn--sm btn--block" type="submit"><?= icon('log-out') ?>Log out</button>
            </form>
        </div>
    </aside>
    <div class="admin-scrim" hidden data-admin-scrim></div>

    <div class="admin-body">
        <header class="admin-topbar">
            <button class="btn btn--ghost btn--icon" type="button" aria-expanded="false" aria-controls="admin-sidebar" data-admin-menu>
                <?= icon('menu') ?><span class="visually-hidden">Open admin menu</span>
            </button>
            <a class="brand" href="<?= e(url('/admin/dashboard')) ?>"><img class="brand__mark" src="<?= e(asset('images/nordvale-logo.svg')) ?>" alt="" width="32" height="32"><span>Admin</span></a>
        </header>
        <?php if (Auth::isDemo()): ?>
            <p class="demo-banner"><?= icon('info', 'icon--sm') ?> You are in the admin demo. Browsing and editing work; deleting and status changes are disabled.</p>
        <?php endif; ?>
        <main class="admin-main" id="main" tabindex="-1">
            <?= $content ?>
        </main>
    </div>
</div>
<?php require app_path('views/partials/toasts.php'); ?>
<?php require app_path('views/partials/confirm-dialog.php'); ?>
</body>
</html>

<?php
/**
 * Shared <head>. Variables: $title, $metaDescription, $pageType ('marketing' | 'app'),
 * $scripts (extra JS files in assets/js), $noindex.
 */
$pageTitle = isset($title) ? $title . ' · ' . APP_NAME : APP_NAME . ' · Car rental in Dhaka';
$description = $metaDescription ?? 'Rent a car in Dhaka with Nordvale Drive: clear daily prices, real availability and instant invoices.';
$canonical = absolute_url(Request::path());
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($description) ?>">
<?php if (!empty($noindex)): ?><meta name="robots" content="noindex"><?php endif; ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e(APP_NAME) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e(absolute_url('assets/images/og-image.png')) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#f7f5f0" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#131210" media="(prefers-color-scheme: dark)">
<meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
<link rel="icon" href="<?= e(asset('images/nordvale-favicon.svg')) ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= e(asset('images/apple-touch-icon.png')) ?>">
<script src="<?= e(asset('js/theme-init.js')) ?>"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700<?= ($pageType ?? 'app') === 'marketing' ? '&family=Playfair+Display:wght@600' : '' ?>&display=swap">
<?php foreach (['tokens', 'base', 'components', 'pages'] as $sheet): ?>
<link rel="stylesheet" href="<?= e(asset('css/' . $sheet . '.css')) ?>">
<?php endforeach; ?>
<?php if (!empty($adminStyles)): ?><link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>"><?php endif; ?>
<link rel="stylesheet" href="<?= e(asset('css/print.css')) ?>" media="print">
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?php foreach ($scripts ?? [] as $script): ?>
<?php if ($script === 'chart'): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" integrity="sha384-9nhczxUqK87bcKHh20fSQcTGD4qq5GhayNYSYWqwBkINBhOfQLg/P5HG5lF1urn4" crossorigin="anonymous" defer></script>
<?php else: ?>
<script src="<?= e(asset('js/' . $script . '.js')) ?>" defer></script>
<?php endif; ?>
<?php endforeach; ?>

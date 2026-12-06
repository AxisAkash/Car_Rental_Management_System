<?php
/**
 * Small global helpers used by controllers and views.
 */

function app_path(string $path = ''): string
{
    return APP_PATH . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

function public_path(string $path = ''): string
{
    return PUBLIC_PATH . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

function storage_path(string $path = ''): string
{
    return STORAGE_PATH . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return BASE_URL . '/' . $path;
}

/** Absolute URL (scheme + host), used for Open Graph tags and canonical links. */
function absolute_url(string $path = ''): string
{
    $relative = url($path);
    if (preg_match('#^https?://#', $relative)) {
        return $relative;
    }
    $scheme = Request::isHttps() ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . $relative;
}

/** URL of a file in public/assets, with ?v=<modified time> so browsers re-download it after a change. */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = public_path('assets/' . $path);
    $version = is_file($file) ? '?v=' . filemtime($file) : '';
    return url('assets/' . $path) . $version;
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** Redirect to the previous page when it is on this site, otherwise to $fallback. */
function redirect_back(string $fallback = '/'): never
{
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($referer !== '' && $host !== '' && parse_url($referer, PHP_URL_HOST) === $host) {
        header('Location: ' . $referer);
        exit;
    }
    redirect($fallback);
}

/** Escape a value for HTML output. Use it for every variable printed in a view. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money(float|int|string|null $amount): string
{
    return CURRENCY_SYMBOL . number_format((float) $amount, 2);
}

function image_url(?string $path, string $fallback = 'assets/images/car-placeholder.svg'): string
{
    return url($path ?: $fallback);
}

/** Uploaded car photo, or an illustration that matches the car type. */
function car_image(array $car): string
{
    if (!empty($car['image_path'])) {
        return image_url($car['image_path']);
    }

    $type = strtolower((string) ($car['type'] ?? ''));
    $name = strtolower((string) ($car['name'] ?? ''));

    if (str_contains($type, 'microbus')) {
        return asset('images/fleet-microbus.svg');
    }
    if (str_contains($type, 'pick')) {
        return asset('images/fleet-pickup.svg');
    }
    if (str_contains($type, 'suv') || str_contains($name, 'prado')) {
        return asset('images/fleet-suv.svg');
    }
    if (str_contains($type, 'luxury') || str_contains($name, 'bmw')) {
        return asset('images/fleet-executive.svg');
    }
    return asset('images/fleet-sedan.svg');
}

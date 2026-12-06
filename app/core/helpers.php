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

/** URL of an uploaded file (profile photo, car photo) or of a fallback asset. */
function image_url(?string $path, string $fallback = 'assets/images/avatar.svg'): string
{
    return url($path ?: $fallback);
}

/**
 * Uploaded photo of a car, or null when it has none. Old rows that point at the
 * shared placeholder drawings in assets/images count as "no photo".
 */
function car_photo_url(array $car): ?string
{
    $path = (string) ($car['image_path'] ?? '');
    if ($path === '' || str_starts_with($path, 'assets/')) {
        return null;
    }
    return url($path);
}

/** Which line illustration to show for a car without a photo. */
function car_art(array $car): string
{
    $type = strtolower((string) ($car['type'] ?? $car['car_type'] ?? ''));
    return match (true) {
        str_contains($type, 'microbus') => 'microbus',
        str_contains($type, 'pick') => 'pickup',
        str_contains($type, 'suv') => 'suv',
        str_contains($type, 'luxury') => 'luxury',
        default => 'sedan',
    };
}

/** Inline SVG icon from the sprite. Decorative unless a $label is given. */
function icon(string $name, string $class = '', ?string $label = null): string
{
    $a11y = $label !== null ? 'role="img" aria-label="' . e($label) . '"' : 'aria-hidden="true" focusable="false"';
    return '<svg class="icon ' . e($class) . '" ' . $a11y . '><use href="' . e(asset('icons.svg')) . '#' . e($name) . '"></use></svg>';
}

/** Render app/views/partials/<name>.php with the given variables. */
function partial(string $name, array $data = []): void
{
    echo View::capture('partials/' . $name, $data);
}

/** Current URL with some query parameters replaced (null removes one). Used by filters and pagination. */
function query_url(array $changes, ?string $path = null): string
{
    $query = array_merge($_GET, $changes);
    $query = array_filter($query, fn ($v) => $v !== null && $v !== '');
    $path ??= Request::path();
    return url($path) . ($query ? '?' . http_build_query($query) : '');
}

/** Is the current page $path (or below it)? Used for the active state in navigation. */
function is_current(string $path, bool $exact = false): bool
{
    $current = Request::path();
    return $exact ? $current === $path : ($current === $path || str_starts_with($current, rtrim($path, '/') . '/'));
}

function format_date(?string $date, string $format = 'j M Y'): string
{
    return $date ? date($format, strtotime($date)) : '—';
}

/** Initials for an avatar placeholder: "Rahim Uddin" -> "RU". */
function initials(?string $name): string
{
    $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
    $letters = array_map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)), array_slice(array_filter($parts), 0, 2));
    return implode('', $letters) ?: '?';
}

function plural(int $count, string $singular, ?string $pluralForm = null): string
{
    return $count . ' ' . ($count === 1 ? $singular : ($pluralForm ?? $singular . 's'));
}

/** Human-friendly invoice number, e.g. NV-2026-00042. */
function invoice_number(array $order): string
{
    return 'NV-' . date('Y', strtotime($order['order_date'])) . '-' . str_pad((string) $order['id'], 5, '0', STR_PAD_LEFT);
}

<?php
/**
 * HTTP security headers sent with every response from public/index.php.
 *
 * The Content-Security-Policy only allows scripts and styles from this site, plus
 * Chart.js from jsDelivr (pinned and checked with an SRI hash) and Google Fonts.
 * There are no inline scripts, inline event handlers or style="" attributes in
 * the views, which is what makes this strict policy possible.
 */
class SecurityHeaders
{
    public static function send(): void
    {
        if (headers_sent()) {
            return;
        }
        header_remove('X-Powered-By');

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' https://cdn.jsdelivr.net",
            "style-src 'self' https://fonts.googleapis.com",
            "font-src 'self' https://fonts.gstatic.com",
            "img-src 'self' data:",
            "connect-src 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "object-src 'none'",
        ]);
        header('Content-Security-Policy: ' . $csp);
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY'); // older browsers; frame-ancestors covers modern ones
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        if (Request::isHttps()) {
            header('Strict-Transport-Security: max-age=15552000');
        }
    }
}

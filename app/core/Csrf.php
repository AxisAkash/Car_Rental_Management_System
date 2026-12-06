<?php
/**
 * Synchronizer-token CSRF protection for every POST request.
 */
class Csrf
{
    public static function token(): string
    {
        if (!Session::has('_csrf_token')) {
            Session::set('_csrf_token', bin2hex(random_bytes(32)));
        }
        return Session::get('_csrf_token');
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::token()) . '">';
    }

    public static function verify(?string $token): bool
    {
        return is_string($token) && hash_equals((string) Session::get('_csrf_token', ''), $token);
    }

    public static function requireValid(): void
    {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (self::verify(is_string($token) ? $token : null)) {
            return;
        }
        if (Request::wantsJson()) {
            throw new HttpException(419, 'Your session expired. Refresh the page and try again.');
        }
        Session::flash('error', 'Your session expired. Please try again.');
        redirect_back();
    }
}

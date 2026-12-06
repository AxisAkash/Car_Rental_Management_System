<?php
/**
 * Session-based authentication, role checks and "remember me" cookies.
 */
class Auth
{
    private const REMEMBER_COOKIE = 'remember_token';
    private const REMEMBER_DAYS = 30;

    private static ?array $user = null;

    public static function check(): bool
    {
        return Session::has('user_id');
    }

    /**
     * Re-read the signed-in user once per request. Logs out accounts that were
     * deactivated (or deleted) since they logged in, and keeps name and role fresh.
     */
    public static function refresh(): void
    {
        if (!self::check()) {
            return;
        }
        $user = (new User())->find(self::id());
        if (!$user || !(int) $user['is_active']) {
            self::logout();
            Session::start();
            session_regenerate_id(true);
            Session::flash('error', 'Your account is no longer active. Please contact us if you think this is a mistake.');
            return;
        }
        Session::set('name', $user['name']);
        Session::set('role', $user['role']);
        self::$user = $user;
    }

    /** The signed-in user's row (after refresh()), or null for guests. */
    public static function user(): ?array
    {
        return self::$user;
    }

    public static function id(): ?int
    {
        return Session::get('user_id');
    }

    public static function name(): ?string
    {
        return Session::get('name');
    }

    public static function role(): ?string
    {
        return Session::get('role');
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    public static function isMember(): bool
    {
        return self::role() === 'member';
    }

    /** True when signed in to one of the shared demo accounts while DEMO_MODE is on. */
    public static function isDemo(): bool
    {
        return DEMO_MODE && Session::get('is_demo') === true;
    }

    public static function isDemoAccount(string $email): bool
    {
        return DEMO_MODE && in_array(strtolower($email), [DEMO_ADMIN_EMAIL, DEMO_MEMBER_EMAIL], true);
    }

    public static function login(array $user, bool $remember = false): void
    {
        session_regenerate_id(true); // new session id on login prevents session fixation
        Session::set('user_id', (int) $user['id']);
        Session::set('name', $user['name']);
        Session::set('role', $user['role']);
        Session::set('is_demo', self::isDemoAccount($user['email']));
        self::$user = $user;

        if ($remember) {
            self::issueRememberToken((int) $user['id']);
        }
    }

    /** Log in from the remember-me cookie when there is no session yet. */
    public static function attemptRememberLogin(): void
    {
        $plain = $_COOKIE[self::REMEMBER_COOKIE] ?? '';
        if (self::check() || !is_string($plain) || $plain === '') {
            return;
        }
        $userModel = new User();
        $hash = hash('sha256', $plain);
        $user = $userModel->findByRememberHash($hash);
        if (!$user) {
            self::forgetRememberCookie();
            return;
        }
        // Rotate: the used token is deleted and a fresh one issued, so a stolen
        // cookie stops working as soon as the real owner comes back.
        $userModel->deleteRememberToken($hash);
        self::login($user, true);
    }

    public static function logout(): void
    {
        $plain = $_COOKIE[self::REMEMBER_COOKIE] ?? '';
        if (is_string($plain) && $plain !== '') {
            (new User())->deleteRememberToken(hash('sha256', $plain));
        }
        self::forgetRememberCookie();
        Session::destroy();
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !Request::wantsJson()) {
                // Remember where they were going, so login can send them back there.
                Session::set('intended', Request::path() . (empty($_GET) ? '' : '?' . http_build_query($_GET)));
            }
            if (Request::wantsJson()) {
                throw new HttpException(401, 'Your session has expired. Please log in again.');
            }
            if (!Session::hasFlash('error')) {
                Session::flash('error', 'Please log in first.');
            }
            redirect('/login');
        }
    }

    public static function requireRole(string $role): void
    {
        self::requireLogin();
        if (self::role() !== $role) {
            throw new HttpException(403);
        }
    }

    /**
     * Block an action for the shared demo accounts.
     * Sends a JSON error for fetch() calls, otherwise flashes a message and goes back.
     */
    public static function denyInDemo(string $fallback = '/'): void
    {
        if (!self::isDemo()) {
            return;
        }
        $message = 'Disabled in demo mode. Everything else works, so feel free to look around.';
        if (Request::wantsJson()) {
            throw new HttpException(403, $message);
        }
        Session::flash('error', $message);
        redirect_back($fallback);
    }

    private static function issueRememberToken(int $userId): void
    {
        $plain = bin2hex(random_bytes(32));
        (new User())->storeRememberToken($userId, hash('sha256', $plain), self::REMEMBER_DAYS);
        setcookie(self::REMEMBER_COOKIE, $plain, [
            'expires' => time() + 86400 * self::REMEMBER_DAYS,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => Request::isHttps(),
        ]);
    }

    private static function forgetRememberCookie(): void
    {
        if (!isset($_COOKIE[self::REMEMBER_COOKIE])) {
            return;
        }
        setcookie(self::REMEMBER_COOKIE, '', [
            'expires' => time() - 3600,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => Request::isHttps(),
        ]);
        unset($_COOKIE[self::REMEMBER_COOKIE]);
    }
}

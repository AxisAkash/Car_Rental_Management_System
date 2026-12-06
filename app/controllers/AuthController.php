<?php
class AuthController extends Controller
{
    public function registerForm(): void
    {
        $this->view('auth/register', ['title' => 'Create account', 'errors' => [], 'old' => []]);
    }

    public function register(): void
    {
        Csrf::requireValid();

        // Role is never read from the request: public sign-up only creates members.
        $data = [
            'name' => trim(Request::input('name')),
            'email' => strtolower(trim(Request::input('email'))),
            'password' => Request::input('password'),
            'password_confirmation' => Request::input('password_confirmation'),
            'address' => trim(Request::input('address')),
            'phone' => trim(Request::input('phone')),
        ];
        $old = array_diff_key($data, ['password' => 1, 'password_confirmation' => 1]);

        $validator = (new Validator())
            ->userDetails($data)
            ->password('password', $data['password'])
            ->matches('password_confirmation', $data['password_confirmation'], $data['password'], 'The two passwords do not match.');

        $userModel = new User();
        if ($data['email'] !== '' && $userModel->findByEmail($data['email'])) {
            $validator->errors['email'] = 'This email is already registered. Please log in instead.';
        }

        if (!$validator->passes()) {
            $this->view('auth/register', ['title' => 'Create account', 'errors' => $validator->errors, 'old' => $old]);
            return;
        }

        try {
            $newUserId = $userModel->createMember($data);
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e; // logged by the ErrorHandler; the visitor sees a friendly 500 page
            }
            // Duplicate email inserted between our check and the insert.
            $this->view('auth/register', [
                'title' => 'Create account',
                'errors' => ['email' => 'This email is already registered. Please log in instead.'],
                'old' => $old,
            ]);
            return;
        }

        Auth::login($userModel->find($newUserId));
        Session::flash('success', 'Welcome to ' . APP_NAME . '! Your account is ready.');
        redirect('/');
    }

    public function loginForm(): void
    {
        $this->view('auth/login', ['title' => 'Log in', 'errors' => [], 'old' => []]);
    }

    public function login(): void
    {
        Csrf::requireValid();

        $email = strtolower(trim(Request::input('email')));
        $password = Request::input('password');
        $remember = Request::input('remember') !== '';
        $ip = Request::ip();
        $errors = [];

        if ($email === '') {
            $errors['email'] = 'Email is required.';
        }
        if ($password === '') {
            $errors['password'] = 'Password is required.';
        }
        if ($errors) {
            $this->view('auth/login', ['title' => 'Log in', 'errors' => $errors, 'old' => ['email' => $email]]);
            return;
        }

        $attempts = new LoginAttempt();
        if ($attempts->tooMany($email, $ip)) {
            http_response_code(429);
            $minutes = $attempts->minutesUntilUnlocked($email, $ip);
            $errors['email'] = "Too many failed attempts. Please try again in {$minutes} minute" . ($minutes === 1 ? '' : 's') . '.';
            $this->view('auth/login', ['title' => 'Log in', 'errors' => $errors, 'old' => ['email' => $email]]);
            return;
        }

        $user = (new User())->findByEmail($email);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $attempts->record($email, $ip);
            $errors['email'] = 'Invalid email or password.';
            $this->view('auth/login', ['title' => 'Log in', 'errors' => $errors, 'old' => ['email' => $email]]);
            return;
        }

        if (!(int) $user['is_active']) {
            $errors['email'] = 'This account has been deactivated. Please contact us if you think this is a mistake.';
            $this->view('auth/login', ['title' => 'Log in', 'errors' => $errors, 'old' => ['email' => $email]]);
            return;
        }

        $attempts->clear($email, $ip);
        Auth::login($user, $remember);
        Session::flash('success', 'Welcome back, ' . $user['name'] . '.');
        $this->redirectAfterLogin($user);
    }

    /** Back to the page that asked for a login, or to the home page / dashboard. */
    private function redirectAfterLogin(array $user): never
    {
        $intended = (string) Session::get('intended', '');
        Session::forget('intended');
        // Only follow local paths ("/cars/3/order"), never "//evil.example".
        $isLocal = str_starts_with($intended, '/') && !str_starts_with($intended, '//');
        $isAdminPage = str_starts_with($intended, '/admin');
        if ($isLocal && ($user['role'] === 'admin' || !$isAdminPage)) {
            redirect($intended);
        }
        redirect($user['role'] === 'admin' ? '/admin/dashboard' : '/');
    }

    /** One-click login to a shared demo account. Only available when DEMO_MODE is on. */
    public function demoLogin(): void
    {
        if (!DEMO_MODE) {
            $this->abort(404);
        }
        Csrf::requireValid();

        $email = Request::input('account') === 'admin' ? DEMO_ADMIN_EMAIL : DEMO_MEMBER_EMAIL;
        $user = (new User())->findByEmail($email);
        if (!$user || !(int) $user['is_active']) {
            Session::flash('error', 'The demo account is not set up yet. Run database/seed.sql first.');
            redirect('/login');
        }

        Auth::login($user);
        Session::flash('success', 'You are exploring the ' . $user['role'] . ' demo. Some destructive actions are disabled.');
        $this->redirectAfterLogin($user);
    }

    public function logout(): void
    {
        Csrf::requireValid();
        Auth::logout();
        Session::start();
        session_regenerate_id(true);
        Session::flash('success', 'You have been logged out.');
        redirect('/login');
    }
}

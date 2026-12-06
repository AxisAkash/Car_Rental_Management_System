<?php
class ProfileController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $tab = in_array(Request::query('tab'), ['details', 'security', 'bookings'], true) ? Request::query('tab') : (Auth::isMember() ? 'bookings' : 'details');
        $this->render(Auth::user() ?? (new User())->find(Auth::id()), [], [], $tab);
    }

    private function render(array $user, array $errors = [], array $passwordErrors = [], string $tab = 'details'): void
    {
        if ($errors || $passwordErrors) {
            http_response_code(422);
        }
        $this->view('profile/index', [
            'title' => 'My account',
            'user' => $user,
            'history' => Auth::isMember() ? (new Order())->historyByUser(Auth::id()) : [],
            'errors' => $errors,
            'passwordErrors' => $passwordErrors,
            'activeTab' => $tab,
        ]);
    }

    public function update(): void
    {
        Auth::requireLogin();
        Csrf::requireValid();
        $userModel = new User();
        $current = $userModel->find(Auth::id());
        $data = [
            'name' => trim(Request::input('name')),
            'email' => strtolower(trim(Request::input('email'))),
            'address' => trim(Request::input('address')),
            'phone' => trim(Request::input('phone')),
        ];

        $validator = (new Validator())->userDetails($data);
        if (Auth::isDemo() && $data['email'] !== $current['email']) {
            $validator->errors['email'] = 'The demo account email cannot be changed.';
        }
        $duplicate = $data['email'] !== '' ? $userModel->findByEmail($data['email']) : null;
        if ($duplicate && (int) $duplicate['id'] !== Auth::id()) {
            $validator->errors['email'] ??= 'This email is already used by another account.';
        }

        $photo = null;
        try {
            $photo = Upload::validate($_FILES['profile_picture'] ?? []);
        } catch (InvalidArgumentException $e) {
            $validator->errors['profile_picture'] = $e->getMessage();
        }

        if (!$validator->passes()) {
            $this->render(array_merge($current, $data), $validator->errors);
            return;
        }

        // Only now, with everything valid, save the new photo; delete the old one after the update.
        if ($photo) {
            $data['profile_picture'] = Upload::store($photo, 'profiles', 400);
        }
        $userModel->updateProfile(Auth::id(), $data);
        if ($photo) {
            Upload::delete($current['profile_picture'] ?? null);
        }

        Session::set('name', $data['name']);
        Session::flash('success', 'Your profile was saved.');
        redirect('/profile');
    }

    public function updatePassword(): void
    {
        Auth::requireLogin();
        Csrf::requireValid();
        Auth::denyInDemo('/profile');

        $currentPassword = Request::input('current_password');
        $newPassword = Request::input('new_password');
        $userModel = new User();
        $user = $userModel->find(Auth::id());

        $validator = (new Validator())
            ->password('new_password', $newPassword)
            ->matches('new_password_confirmation', Request::input('new_password_confirmation'), $newPassword, 'The two passwords do not match.');
        if (!password_verify($currentPassword, $user['password_hash'])) {
            $validator->errors = ['current_password' => 'Your current password is incorrect.'] + $validator->errors;
        }

        if (!$validator->passes()) {
            $this->render($user, [], $validator->errors, 'security');
            return;
        }

        $userModel->updatePassword(Auth::id(), $newPassword);
        // Sign out every "remember me" device and start a fresh session on this one.
        $userModel->deleteAllRememberTokens(Auth::id());
        session_regenerate_id(true);

        Session::flash('success', 'Password changed. Other devices have been signed out.');
        redirect('/profile');
    }
}

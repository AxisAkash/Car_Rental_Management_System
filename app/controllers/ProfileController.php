<?php
class ProfileController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $user = (new User())->find(Auth::id());
        $history = Auth::isMember() ? (new Order())->historyByUser(Auth::id()) : [];
        $this->view('profile/index', ['title' => 'My Profile', 'user' => $user, 'history' => $history, 'errors' => [], 'passwordErrors' => []]);
    }

    public function update(): void
    {
        Auth::requireLogin();
        Csrf::requireValid();
        $userModel = new User();
        $current = $userModel->find(Auth::id());
        $data = [
            'name' => trim($_POST['name'] ?? ''),
            'email' => strtolower(trim($_POST['email'] ?? '')),
            'address' => trim($_POST['address'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
        ];
        $validator = new Validator();
        $validator->required('name', $data['name'], 'Name')
            ->required('email', $data['email'], 'Email')->email('email', $data['email'])
            ->required('address', $data['address'], 'Address')
            ->required('phone', $data['phone'], 'Phone');
        if (Auth::isDemo() && $data['email'] !== $current['email']) {
            $validator->errors['email'] = 'The demo account email cannot be changed.';
        }
        $duplicate = $userModel->findByEmail($data['email']);
        if ($duplicate && (int)$duplicate['id'] !== Auth::id()) {
            $validator->errors['email'] = 'Email is already used by another account.';
        }

        try {
            $uploaded = Upload::image($_FILES['profile_picture'] ?? [], 'profiles', false);
            if ($uploaded) {
                $data['profile_picture'] = $uploaded;
                Upload::delete($current['profile_picture'] ?? null);
            }
        } catch (Throwable $e) {
            $validator->errors['profile_picture'] = $e->getMessage();
        }

        if (!$validator->passes()) {
            $history = Auth::isMember() ? (new Order())->historyByUser(Auth::id()) : [];
            $this->view('profile/index', ['title' => 'My Profile', 'user' => array_merge($current, $data), 'history' => $history, 'errors' => $validator->errors, 'passwordErrors' => []]);
            return;
        }
        $userModel->updateProfile(Auth::id(), $data);
        Session::set('name', $data['name']);
        Session::flash('success', 'Profile updated successfully.');
        redirect('/profile');
    }

    public function updatePassword(): void
    {
        Auth::requireLogin();
        Csrf::requireValid();
        Auth::denyInDemo('/profile');
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirm = $_POST['new_password_confirmation'] ?? '';
        $userModel = new User();
        $user = $userModel->find(Auth::id());
        $errors = [];
        if (!password_verify($currentPassword, $user['password_hash'])) {
            $errors['current_password'] = 'Current password is incorrect.';
        }
        if (strlen($newPassword) < 8) {
            $errors['new_password'] = 'New password must be at least 8 characters.';
        }
        if ($newPassword !== $confirm) {
            $errors['new_password_confirmation'] = 'Password confirmation does not match.';
        }
        if ($errors) {
            $history = Auth::isMember() ? (new Order())->historyByUser(Auth::id()) : [];
            $this->view('profile/index', ['title' => 'My Profile', 'user' => $user, 'history' => $history, 'errors' => [], 'passwordErrors' => $errors]);
            return;
        }
        $userModel->updatePassword(Auth::id(), $newPassword);
        Session::flash('success', 'Password changed successfully.');
        redirect('/profile');
    }
}

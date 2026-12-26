<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\RateLimiter;
use App\Models\User;

/** "My account" — the signed-in admin's own profile and password. */
class AccountController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();

        $this->view('account/index', [
            'title'   => 'My Account',
            'active'  => 'account',
            'csrf'    => $this->csrfToken(),
            'user'    => (new User())->findById((int) Auth::id()),
        ]);
    }

    /** Update your own profile. */
    public function updateProfile(): void
    {
        $this->requireAuth();
        $this->verifyCsrf();

        $p = [
            'name'                    => $this->input('name'),
            'email'                   => strtolower($this->input('email')),
            'phone'                   => $this->input('phone'),
            'alternate_phone'         => $this->input('alternate_phone'),
        ];

        $error = $this->validateProfile($p);
        $users = new User();
        $id    = (int) Auth::id();
        // The email receives password-reset codes, so changing it needs the password.
        $me = $users->findAuthById($id);
        if ($error === null && $p['email'] !== strtolower((string) ($me['email'] ?? ''))
            && !$this->passwordConfirmed($me)) {
            $error = 'Enter your current password to change the email address.';
        }
        if ($error === null && $users->emailExists($p['email'], $id)) {
            $error = 'Another account already uses that email.';
        }
        if ($error !== null) {
            $this->flash('error', $error);
            $this->redirect('/account');
        }

        $users->updateBasicProfile($id, $p);
        $_SESSION['user_name'] = $p['name'];
        $this->flash('success', 'Your profile was updated.');
        $this->redirect('/account');
    }

    private function validateProfile(array $p): ?string
    {
        if ($p['name'] === '') return 'Name is required.';
        if (!filter_var($p['email'], FILTER_VALIDATE_EMAIL)) return 'That email address is not valid.';
        if ($p['phone'] !== '' && !preg_match('/^\d{10}$/', $p['phone'])) return 'Mobile number must be exactly 10 digits.';
        if ($p['alternate_phone'] !== '' && !preg_match('/^\d{10}$/', $p['alternate_phone'])) return 'Alternate mobile number must be exactly 10 digits.';
        if ($p['phone'] !== '' && $p['phone'] === $p['alternate_phone']) return 'Alternate mobile number must be different from the mobile number.';
        return null;
    }

    /** Check the submitted current password, with the same lockout as sign-in. */
    private function passwordConfirmed(?array $me): bool
    {
        if ($me === null || !RateLimiter::attempt('confirm', $me['email'])
            || !password_verify($this->input('current_password'), $me['password_hash'])) {
            return false;
        }
        RateLimiter::succeeded('confirm', $me['email']);
        return true;
    }

    /** Change your own password. */
    public function updatePassword(): void
    {
        $this->requireAuth();
        $this->verifyCsrf();

        $new     = $this->input('new_password');
        $confirm = $this->input('confirm_password');

        $users = new User();
        $me     = $users->findAuthById((int) Auth::id());

        if ($me === null) {
            $this->flash('error', 'Could not verify your account.');
            $this->redirect('/account');
        }
        if (!$this->passwordConfirmed($me)) {
            $this->flash('error', 'Your current password is not correct.');
            $this->redirect('/account');
        }
        if (strlen($new) < 8) {
            $this->flash('error', 'New password must be at least 8 characters.');
            $this->redirect('/account');
        }
        if ($new !== $confirm) {
            $this->flash('error', 'The new passwords do not match.');
            $this->redirect('/account');
        }

        $users->updatePassword((int) Auth::id(), $new);
        // Keep this session; every other one is now signed out.
        session_regenerate_id(true);
        Auth::rememberPassword($users->findAuthById((int) Auth::id())['password_hash']);
        $this->flash('success', 'Your password has been changed.');
        $this->redirect('/account');
    }
}

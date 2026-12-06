<?php /** @var array $errors  @var array $old */ ?>
<div class="container">
    <div class="auth auth--wide">
        <div class="auth__intro">
            <h1>Create your account</h1>
            <p>It's free and takes a minute. You need an account to book a car.</p>
            <ul class="auth__benefits">
                <li><?= icon('check-circle') ?><span>See the full price before you pay anything</span></li>
                <li><?= icon('check-circle') ?><span>Keep all your invoices and bookings in one place</span></li>
                <li><?= icon('check-circle') ?><span>Cancel unpaid bookings yourself, any time</span></li>
            </ul>
        </div>

        <div class="card">
            <form class="card__body" method="POST" action="<?= e(url('/register')) ?>" novalidate>
                <?= Csrf::field() ?>
                <div class="grid-2">
                    <?php partial('field', ['name' => 'name', 'label' => 'Full name', 'value' => $old['name'] ?? '', 'error' => $errors['name'] ?? null, 'required' => true, 'attrs' => ['autocomplete' => 'name', 'maxlength' => 120]]); ?>
                    <?php partial('field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $old['email'] ?? '', 'error' => $errors['email'] ?? null, 'required' => true, 'attrs' => ['autocomplete' => 'email', 'maxlength' => 160]]); ?>
                    <?php partial('field', ['name' => 'phone', 'label' => 'Mobile number', 'type' => 'tel', 'value' => $old['phone'] ?? '', 'error' => $errors['phone'] ?? null, 'hint' => Validator::PHONE_HINT, 'required' => true, 'attrs' => ['autocomplete' => 'tel', 'maxlength' => 20, 'inputmode' => 'tel']]); ?>
                    <?php partial('field', ['name' => 'address', 'label' => 'Address', 'value' => $old['address'] ?? '', 'error' => $errors['address'] ?? null, 'required' => true, 'attrs' => ['autocomplete' => 'street-address', 'maxlength' => 255]]); ?>
                    <div>
                        <?php partial('field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'error' => $errors['password'] ?? null, 'hint' => Validator::PASSWORD_HINT, 'required' => true, 'attrs' => ['autocomplete' => 'new-password', 'minlength' => 8, 'maxlength' => 72]]); ?>
                        <div class="password-meter mt-3" data-password-meter="field-password" aria-hidden="true"><span></span></div>
                    </div>
                    <?php partial('field', ['name' => 'password_confirmation', 'label' => 'Repeat password', 'type' => 'password', 'error' => $errors['password_confirmation'] ?? null, 'required' => true, 'attrs' => ['autocomplete' => 'new-password', 'maxlength' => 72]]); ?>
                </div>
                <div class="form-actions"><button class="btn btn--primary btn--block" type="submit">Create account</button></div>
                <p class="text-sm text-center mt-4 mb-0">Already have an account? <a href="<?= e(url('/login')) ?>">Log in</a></p>
            </form>
        </div>
    </div>
</div>

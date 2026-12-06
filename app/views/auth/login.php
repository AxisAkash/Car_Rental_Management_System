<?php /** @var array $errors  @var array $old */ ?>
<div class="container">
    <div class="auth">
        <div class="auth__intro">
            <h1>Log in</h1>
            <p>Book a car, pay an invoice or check your rentals.</p>
            <?php if (DEMO_MODE): ?>
                <section class="demo-box" aria-labelledby="demo-title">
                    <h2 id="demo-title">Just looking around?</h2>
                    <p>Open a ready-made demo account, no password needed. The admin demo can see everything, but deleting and status changes are switched off.</p>
                    <form method="POST" action="<?= e(url('/demo-login')) ?>" class="cluster">
                        <?= Csrf::field() ?>
                        <button class="btn btn--primary" type="submit" name="account" value="member"><?= icon('user') ?><span>Try as member</span></button>
                        <button class="btn btn--secondary" type="submit" name="account" value="admin"><?= icon('grid') ?><span>Try as admin</span></button>
                    </form>
                </section>
            <?php endif; ?>
        </div>

        <div class="card">
            <form class="card__body" method="POST" action="<?= e(url('/login')) ?>" novalidate>
                <?= Csrf::field() ?>
                <?php partial('field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'value' => $old['email'] ?? '', 'error' => $errors['email'] ?? null, 'required' => true, 'attrs' => ['autocomplete' => 'email', 'autofocus' => empty($old['email'])]]); ?>
                <?php partial('field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'error' => $errors['password'] ?? null, 'required' => true, 'attrs' => ['autocomplete' => 'current-password', 'autofocus' => !empty($old['email'])]]); ?>
                <div class="mt-4"><label class="checkbox"><input type="checkbox" name="remember" value="1"> <span>Keep me logged in on this device</span></label></div>
                <div class="form-actions"><button class="btn btn--primary btn--block" type="submit">Log in</button></div>
                <p class="text-sm text-center mt-4 mb-0">New to <?= e(APP_NAME) ?>? <a href="<?= e(url('/register')) ?>">Create an account</a></p>
            </form>
        </div>
    </div>
</div>

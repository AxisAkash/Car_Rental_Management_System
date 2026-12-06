<section class="auth-section">
    <div class="nv-container auth-grid">
        <div class="auth-panel reveal">
            <p class="eyebrow">Member access</p>
            <h1>Welcome back.</h1>
            <p>Log in to book a car, pay an invoice or check your rental history.</p>
            <?php if (DEMO_MODE): ?>
                <div class="auth-note">
                    <strong>Just looking around?</strong>
                    <span>Open a ready-made demo account. Nothing you do there affects real customers.</span>
                    <form method="POST" action="<?= url('/demo-login') ?>" class="action-row">
                        <?= Csrf::field() ?>
                        <button class="nv-btn nv-btn-secondary" type="submit" name="account" value="member">Try as member</button>
                        <button class="nv-btn nv-btn-secondary" type="submit" name="account" value="admin">Try as admin</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
        <form class="form-card reveal" method="POST" action="<?= url('/login') ?>">
            <?= Csrf::field() ?>
            <h2>Log in</h2>
            <div class="form-group">
                <label class="label" for="email">Email address</label>
                <input class="input" id="email" type="email" name="email" value="<?= e($old['email'] ?? '') ?>" autocomplete="email" required>
                <?php if (!empty($errors['email'])): ?><small class="error-text"><?= e($errors['email']) ?></small><?php endif; ?>
            </div>
            <div class="form-group">
                <label class="label" for="password">Password</label>
                <input class="input" id="password" type="password" name="password" autocomplete="current-password" required>
                <?php if (!empty($errors['password'])): ?><small class="error-text"><?= e($errors['password']) ?></small><?php endif; ?>
            </div>
            <label class="check-row"><input type="checkbox" name="remember" value="1"> <span>Remember this device</span></label>
            <button class="nv-btn nv-btn-primary full-btn" type="submit">Log in</button>
            <p class="form-footer-text">New here? <a href="<?= url('/register') ?>">Create an account</a></p>
        </form>
    </div>
</section>

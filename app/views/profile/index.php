<?php
/** @var array $user  @var array $history  @var array $errors  @var array $passwordErrors  @var string $activeTab */
$tabs = ['details' => ['user', 'Profile'], 'security' => ['lock', 'Password']];
if (Auth::isMember()) {
    $tabs = ['bookings' => ['calendar', 'My bookings']] + $tabs;
}
if ($errors) { $activeTab = 'details'; }
if ($passwordErrors) { $activeTab = 'security'; }
?>
<div class="container app-main">
    <div class="profile-head">
        <span class="avatar avatar--lg" aria-hidden="true">
            <?php if (!empty($user['profile_picture'])): ?><img src="<?= e(image_url($user['profile_picture'])) ?>" alt=""><?php else: ?><?= e(initials($user['name'])) ?><?php endif; ?>
        </span>
        <div>
            <h1>My account</h1>
            <p><?= e($user['name']) ?> · <?= e($user['email']) ?></p>
        </div>
    </div>

    <div class="tabs" role="tablist" aria-label="Account sections" data-tabs>
        <?php foreach ($tabs as $key => [$iconName, $label]): ?>
            <a class="tabs__tab" role="tab" id="tab-<?= $key ?>" href="<?= e(url('/profile?tab=' . $key)) ?>" aria-controls="panel-<?= $key ?>" aria-selected="<?= $activeTab === $key ? 'true' : 'false' ?>" data-tab="<?= $key ?>"><?= icon($iconName) ?><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>

    <?php if (Auth::isMember()): ?>
    <section role="tabpanel" id="panel-bookings" aria-labelledby="tab-bookings" class="stack">
        <h2 class="visually-hidden">My bookings</h2>
        <?php if (!$history): ?>
            <?php partial('empty-state', ['icon' => 'car', 'title' => 'No bookings yet', 'text' => 'When you book a car, it will show up here with its invoice and status.', 'action' => ['label' => 'Find a car', 'href' => url('/cars')]]); ?>
        <?php else: ?>
            <div class="booking-list">
                <?php foreach ($history as $order): ?>
                    <article class="booking-row">
                        <?php partial('car-media', ['car' => $order]); ?>
                        <div>
                            <h3><?= e($order['car_name']) ?> <span class="muted text-sm"><?= e($order['car_model']) ?></span></h3>
                            <div class="booking-row__meta">
                                <span><?= icon('calendar', 'icon--sm') ?> <?= e(format_date($order['start_date'], 'j M')) ?> – <?= e(format_date($order['end_date'], 'j M Y')) ?></span>
                                <span class="num"><?= money($order['total_cost']) ?></span>
                                <span><?= e(invoice_number($order)) ?></span>
                                <?php partial('status-badge', ['status' => $order['status']]); ?>
                            </div>
                        </div>
                        <div class="booking-row__actions">
                            <a class="btn btn--secondary btn--sm" href="<?= e(url('/orders/' . $order['id'] . '/invoice')) ?>"><?= icon('receipt', 'icon--sm') ?><span>Invoice</span></a>
                            <?php if ($order['status'] === 'pending'): ?>
                                <a class="btn btn--primary btn--sm" href="<?= e(url('/orders/' . $order['id'] . '/payment')) ?>"><?= icon('credit-card', 'icon--sm') ?><span>Pay</span></a>
                                <form method="POST" action="<?= e(url('/orders/' . $order['id'] . '/cancel')) ?>"
                                      data-confirm="Your booking for <?= e($order['car_name']) ?> (<?= e(format_date($order['start_date'], 'j M')) ?> – <?= e(format_date($order['end_date'], 'j M')) ?>) will be cancelled. Nothing has been charged."
                                      data-confirm-title="Cancel this booking?" data-confirm-label="Cancel booking">
                                    <?= Csrf::field() ?>
                                    <button class="btn btn--ghost btn--sm" type="submit">Cancel</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <section role="tabpanel" id="panel-details" aria-labelledby="tab-details">
        <div class="card form-card">
            <form class="card__body" method="POST" action="<?= e(url('/profile/update')) ?>" enctype="multipart/form-data" novalidate>
                <?= Csrf::field() ?>
                <h2>Profile details</h2>
                <div class="grid-2">
                    <?php partial('field', ['name' => 'name', 'label' => 'Full name', 'value' => $user['name'], 'error' => $errors['name'] ?? null, 'required' => true, 'attrs' => ['autocomplete' => 'name', 'maxlength' => 120]]); ?>
                    <?php partial('field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $user['email'], 'error' => $errors['email'] ?? null, 'required' => true, 'hint' => Auth::isDemo() ? 'The demo account email is fixed.' : null, 'attrs' => ['autocomplete' => 'email', 'maxlength' => 160, 'readonly' => Auth::isDemo()]]); ?>
                    <?php partial('field', ['name' => 'phone', 'label' => 'Mobile number', 'type' => 'tel', 'value' => $user['phone'], 'error' => $errors['phone'] ?? null, 'hint' => Validator::PHONE_HINT, 'required' => true, 'attrs' => ['autocomplete' => 'tel', 'maxlength' => 20]]); ?>
                    <?php partial('field', ['name' => 'profile_picture', 'label' => 'Profile photo', 'type' => 'file', 'error' => $errors['profile_picture'] ?? null, 'hint' => 'JPEG or PNG, up to 2 MB.', 'attrs' => ['accept' => 'image/jpeg,image/png']]); ?>
                    <?php partial('field', ['name' => 'address', 'label' => 'Address', 'type' => 'textarea', 'value' => $user['address'], 'error' => $errors['address'] ?? null, 'required' => true, 'class' => 'span-all', 'attrs' => ['autocomplete' => 'street-address', 'maxlength' => 255, 'rows' => 3, 'data-counter' => true]]); ?>
                </div>
                <div class="form-actions"><button class="btn btn--primary" type="submit">Save changes</button></div>
            </form>
        </div>
    </section>

    <section role="tabpanel" id="panel-security" aria-labelledby="tab-security">
        <div class="card form-card">
            <form class="card__body" method="POST" action="<?= e(url('/profile/password')) ?>" novalidate>
                <?= Csrf::field() ?>
                <h2>Change password</h2>
                <p class="muted">Changing your password signs you out on every other device.</p>
                <?php if (Auth::isDemo()): ?>
                    <div class="alert alert--info mt-4"><?= icon('info') ?><div>Password changes are disabled for the shared demo account.</div></div>
                <?php endif; ?>
                <?php partial('field', ['name' => 'current_password', 'label' => 'Current password', 'type' => 'password', 'error' => $passwordErrors['current_password'] ?? null, 'required' => true, 'attrs' => ['autocomplete' => 'current-password']]); ?>
                <div class="grid-2 mt-4">
                    <div>
                        <?php partial('field', ['name' => 'new_password', 'label' => 'New password', 'type' => 'password', 'error' => $passwordErrors['new_password'] ?? null, 'hint' => Validator::PASSWORD_HINT, 'required' => true, 'attrs' => ['autocomplete' => 'new-password', 'minlength' => 8, 'maxlength' => 72]]); ?>
                        <div class="password-meter mt-3" data-password-meter="field-new_password" aria-hidden="true"><span></span></div>
                    </div>
                    <?php partial('field', ['name' => 'new_password_confirmation', 'label' => 'Repeat new password', 'type' => 'password', 'error' => $passwordErrors['new_password_confirmation'] ?? null, 'required' => true, 'attrs' => ['autocomplete' => 'new-password', 'maxlength' => 72]]); ?>
                </div>
                <div class="form-actions"><button class="btn btn--primary" type="submit" <?= Auth::isDemo() ? 'disabled' : '' ?>>Update password</button></div>
            </form>
        </div>
    </section>
</div>

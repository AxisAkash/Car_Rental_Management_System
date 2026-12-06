<?php /** @var array $errors  @var array $old */ ?>
<header class="page-header">
    <div>
        <nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?= e(url('/admin/members')) ?>">Members</a><span aria-hidden="true">/</span><span aria-current="page">Add admin</span></nav>
        <h1>Add an admin</h1>
        <p>Admins can manage cars, orders and members. Public sign-up only creates members.</p>
    </div>
</header>
<div class="card form-card">
    <form class="card__body" method="POST" action="<?= e(url('/admin/members/create-admin')) ?>" novalidate>
        <?= Csrf::field() ?>
        <div class="grid-2">
            <?php partial('field', ['name' => 'name', 'label' => 'Full name', 'value' => $old['name'] ?? '', 'error' => $errors['name'] ?? null, 'required' => true, 'attrs' => ['maxlength' => 120, 'autocomplete' => 'off']]); ?>
            <?php partial('field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $old['email'] ?? '', 'error' => $errors['email'] ?? null, 'required' => true, 'attrs' => ['maxlength' => 160, 'autocomplete' => 'off']]); ?>
            <?php partial('field', ['name' => 'phone', 'label' => 'Mobile number', 'type' => 'tel', 'value' => $old['phone'] ?? '', 'error' => $errors['phone'] ?? null, 'required' => true, 'hint' => Validator::PHONE_HINT, 'attrs' => ['maxlength' => 20]]); ?>
            <?php partial('field', ['name' => 'address', 'label' => 'Office address', 'value' => $old['address'] ?? BRAND_ADDRESS, 'error' => $errors['address'] ?? null, 'required' => true, 'attrs' => ['maxlength' => 255]]); ?>
            <?php partial('field', ['name' => 'password', 'label' => 'Temporary password', 'type' => 'password', 'error' => $errors['password'] ?? null, 'required' => true, 'hint' => Validator::PASSWORD_HINT . ' Ask them to change it after logging in.', 'attrs' => ['autocomplete' => 'new-password', 'maxlength' => 72]]); ?>
        </div>
        <div class="form-actions"><button class="btn btn--primary" type="submit">Create admin</button><a class="btn btn--ghost" href="<?= e(url('/admin/members')) ?>">Cancel</a></div>
    </form>
</div>

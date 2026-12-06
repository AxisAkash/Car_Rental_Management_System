<?php /** @var ?array $car  @var array $errors  @var string $action  @var string $title */ $editing = !empty($car['id']); ?>
<header class="page-header">
    <div>
        <nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?= e(url('/admin/cars')) ?>">Cars</a><span aria-hidden="true">/</span><span aria-current="page"><?= $editing ? 'Edit' : 'Add' ?></span></nav>
        <h1><?= e($title) ?></h1>
    </div>
</header>

<div class="card form-card">
    <form class="card__body" method="POST" action="<?= e($action) ?>" enctype="multipart/form-data" novalidate>
        <?= Csrf::field() ?>
        <?php if ($errors): ?><div class="alert alert--error form-error-summary" role="alert"><?= icon('alert') ?><div>Please fix the <?= e(plural(count($errors), 'field')) ?> marked below.</div></div><?php endif; ?>
        <div class="grid-2">
            <?php partial('field', ['name' => 'name', 'label' => 'Car name', 'value' => $car['name'] ?? '', 'error' => $errors['name'] ?? null, 'required' => true, 'attrs' => ['maxlength' => 150, 'placeholder' => 'e.g. Toyota Premio']]); ?>
            <?php partial('field', ['name' => 'model', 'label' => 'Model / year', 'value' => $car['model'] ?? '', 'error' => $errors['model'] ?? null, 'required' => true, 'attrs' => ['maxlength' => 120, 'placeholder' => 'e.g. 2020 F-EX']]); ?>
            <?php partial('field', ['name' => 'type', 'label' => 'Type', 'type' => 'select', 'value' => $car['type'] ?? '', 'error' => $errors['type'] ?? null, 'required' => true, 'placeholder' => 'Choose a type', 'options' => array_combine(Car::TYPES, Car::TYPES)]); ?>
            <?php partial('field', ['name' => 'price_per_day', 'label' => 'Price per day (৳)', 'type' => 'number', 'value' => $car['price_per_day'] ?? '', 'error' => $errors['price_per_day'] ?? null, 'required' => true, 'attrs' => ['min' => 1, 'max' => Validator::MAX_PRICE_PER_DAY, 'step' => '0.01', 'inputmode' => 'decimal']]); ?>
            <?php partial('field', ['name' => 'availability_status', 'label' => 'Availability', 'type' => 'select', 'value' => $car['availability_status'] ?? 'available', 'error' => $errors['availability_status'] ?? null, 'required' => true, 'hint' => 'Unavailable cars stay listed but cannot be booked.', 'options' => ['available' => 'Available', 'unavailable' => 'Unavailable']]); ?>
            <?php partial('field', ['name' => 'image', 'label' => 'Photo', 'type' => 'file', 'error' => $errors['image'] ?? null, 'required' => !$editing, 'hint' => 'JPEG or PNG, up to 2 MB. Shown at 16:10, larger photos are resized.' . ($editing ? ' Leave empty to keep the current photo.' : ''), 'attrs' => ['accept' => 'image/jpeg,image/png']]); ?>
            <?php partial('field', ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'value' => $car['description'] ?? '', 'error' => $errors['description'] ?? null, 'required' => true, 'class' => 'span-all', 'attrs' => ['maxlength' => 2000, 'rows' => 5, 'data-counter' => true]]); ?>
        </div>
        <?php if ($editing): ?>
            <div class="current-image mt-5"><?php partial('car-media', ['car' => $car]); ?><p class="muted text-sm mb-0">Current photo<?= car_photo_url($car) ? '' : ' (none uploaded, the illustration is shown)' ?></p></div>
        <?php endif; ?>
        <div class="form-actions">
            <button class="btn btn--primary" type="submit"><?= $editing ? 'Save changes' : 'Add car' ?></button>
            <a class="btn btn--ghost" href="<?= e(url('/admin/cars')) ?>">Cancel</a>
        </div>
    </form>
</div>

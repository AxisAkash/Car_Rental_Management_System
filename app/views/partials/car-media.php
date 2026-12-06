<?php
/**
 * Car photo (16:10, cropped to fill) or the line illustration for its type.
 * @var array $car  @var string|null $class  @var bool|null $eager
 */
$photo = car_photo_url($car);
$alt = trim(($car['name'] ?? $car['car_name'] ?? 'Car') . ' ' . ($car['model'] ?? $car['car_model'] ?? ''));
?>
<div class="car-media <?= e($class ?? '') ?>">
    <?php if ($photo): ?>
        <img src="<?= e($photo) ?>" alt="<?= e($alt) ?>" width="800" height="500" <?= empty($eager) ? 'loading="lazy"' : 'fetchpriority="high"' ?> decoding="async">
    <?php else: ?>
        <svg class="car-media__art" viewBox="0 0 320 200" role="img" aria-label="<?= e($alt) ?> (illustration)"><use href="<?= e(asset('cars.svg')) ?>#car-<?= e(car_art($car)) ?>"></use></svg>
    <?php endif; ?>
</div>

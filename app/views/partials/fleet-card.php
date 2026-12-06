<?php
/**
 * One car in a grid. Used on the home page and the fleet page.
 * @var array $car  @var array|null $query extra query string (e.g. chosen dates) for the detail link
 */
$href = url('/cars/' . $car['id']) . (!empty($query) ? '?' . http_build_query($query) : '');
$available = $car['availability_status'] === 'available';
?>
<article class="fleet-card">
    <?php partial('car-media', ['car' => $car]); ?>
    <div class="fleet-card__body">
        <div class="fleet-card__meta">
            <span><?= e($car['type']) ?></span>
            <?php partial('status-badge', ['status' => $car['availability_status']]); ?>
        </div>
        <h3 class="fleet-card__title"><a href="<?= e($href) ?>"><?= e($car['name']) ?></a></h3>
        <p class="fleet-card__model"><?= e($car['model']) ?></p>
        <div class="fleet-card__footer">
            <span class="price"><?= money($car['price_per_day']) ?> <small>/ day</small></span>
            <span class="fleet-card__cta" aria-hidden="true"><?= $available ? 'View &amp; book' : 'Details' ?> <?= icon('arrow-right', 'icon--sm') ?></span>
        </div>
    </div>
</article>

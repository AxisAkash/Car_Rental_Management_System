<section class="nv-section car-detail-section">
    <div class="nv-container car-detail-grid">
        <div class="car-detail-image reveal">
            <img src="<?= car_image($car) ?>" alt="<?= e($car['name']) ?>">
        </div>
        <div class="car-detail-panel reveal">
            <p class="eyebrow">Vehicle detail</p>
            <div class="fleet-meta detail-meta">
                <span><?= e($car['type']) ?></span>
                <span class="status-dot <?= $car['availability_status']==='available'?'status-ok':'status-off' ?>"><?= e(ucfirst($car['availability_status'])) ?></span>
            </div>
            <h1><?= e($car['name']) ?></h1>
            <p class="model-line"><?= e($car['model']) ?></p>
            <div class="detail-price"><?= money($car['price_per_day']) ?><small>/day</small></div>
            <p class="detail-description"><?= nl2br(e($car['description'])) ?></p>
            <?php require app_path('views/partials/booked-ranges.php'); ?>
            <div class="detail-specs">
                <div><span>Class</span><strong><?= e($car['type']) ?></strong></div>
                <div><span>Model</span><strong><?= e($car['model']) ?></strong></div>
                <div><span>Availability</span><strong><?= e(ucfirst($car['availability_status'])) ?></strong></div>
            </div>
            <div class="action-row">
                <?php if (Auth::isMember() && $car['availability_status']==='available'): ?>
                    <a class="nv-btn nv-btn-primary" href="<?= url('/cars/' . $car['id'] . '/order') ?>">Reserve this car</a>
                <?php elseif (!Auth::check()): ?>
                    <a class="nv-btn nv-btn-primary" href="<?= url('/login') ?>">Login to reserve</a>
                <?php endif; ?>
                <a class="nv-btn nv-btn-secondary" href="<?= url('/cars') ?>">Back to fleet</a>
            </div>
        </div>
    </div>
</section>

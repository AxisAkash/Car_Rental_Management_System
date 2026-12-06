<section class="nv-section order-section">
    <div class="nv-container order-grid">
        <div class="order-car reveal"><img src="<?= car_image($car) ?>" alt="<?= e($car['name']) ?>"><div><p class="eyebrow">Reservation</p><h1><?= e($car['name']) ?></h1><p><?= e($car['model']) ?> • <?= e($car['type']) ?></p></div></div>
        <form class="form-card reveal" method="POST" action="<?= url('/cars/' . $car['id'] . '/order') ?>" id="orderForm" data-car-id="<?= e($car['id']) ?>" data-calculate-url="<?= url('/api/orders/calculate') ?>">
            <?= Csrf::field() ?>
            <h2>Select rental dates</h2>
            <p class="muted-large">Total cost updates automatically after valid dates are selected.</p>
            <div class="form-grid-2">
                <div class="form-group"><label class="label">Start date</label><input class="input" type="date" name="start_date" min="<?= date('Y-m-d') ?>" value="<?= e($old['start_date'] ?? '') ?>"><?php if(isset($errors['start_date'])): ?><small class="error-text"><?= e($errors['start_date']) ?></small><?php endif; ?></div>
                <div class="form-group"><label class="label">End date</label><input class="input" type="date" name="end_date" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($old['end_date'] ?? '') ?>"><?php if(isset($errors['end_date'])): ?><small class="error-text"><?= e($errors['end_date']) ?></small><?php endif; ?></div>
            </div>
            <?php if(isset($errors['dates'])): ?><small class="error-text"><?= e($errors['dates']) ?></small><?php endif; ?>
            <?php require app_path('views/partials/booked-ranges.php'); ?>
            <div class="invoice-summary"><span>Price per day</span><strong><?= money($car['price_per_day']) ?></strong><span>Estimated total</span><strong id="costPreview">Select dates</strong></div>
            <button class="nv-btn nv-btn-primary full-btn" type="submit">Generate invoice</button>
        </form>
    </div>
</section>
<script src="<?= asset('js/order.js') ?>"></script>

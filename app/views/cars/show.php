<?php
/** @var array $car  @var array $bookedRanges  @var string $start  @var string $end */
$available = $car['availability_status'] === 'available';
$seats = ['Private car' => '4 passengers', 'SUV' => '7 passengers', 'Microbus' => '7–12 passengers', 'Pick-up' => '5 + cargo bed', 'Luxury car' => '4 passengers'];
?>
<div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= e(url('/cars')) ?>">Fleet</a><span aria-hidden="true">/</span><span aria-current="page"><?= e($car['name']) ?></span>
    </nav>

    <div class="car-detail">
        <div>
            <div class="car-detail__media"><?php partial('car-media', ['car' => $car, 'eager' => true]); ?></div>

            <div class="cluster mt-5">
                <span class="badge"><?= e($car['type']) ?></span>
                <?php partial('status-badge', ['status' => $car['availability_status']]); ?>
            </div>
            <h1 class="display"><?= e($car['name']) ?></h1>
            <p class="lead"><?= e($car['model']) ?></p>

            <ul class="spec-grid" aria-label="Key details">
                <li><?= icon('car') ?><div><span>Type</span><strong><?= e($car['type']) ?></strong></div></li>
                <li><?= icon('seat') ?><div><span>Seats</span><strong><?= e($seats[$car['type']] ?? '—') ?></strong></div></li>
                <li><?= icon('tag') ?><div><span>Price</span><strong><?= money($car['price_per_day']) ?> / day</strong></div></li>
                <li><?= icon('shield') ?><div><span>Payment</span><strong>After you check the invoice</strong></div></li>
            </ul>

            <h2>About this car</h2>
            <p><?= nl2br(e($car['description'])) ?></p>

            <div class="card mt-6">
                <div class="card__body">
                    <?php partial('availability-calendar', ['car' => $car, 'bookedRanges' => $bookedRanges, 'interactive' => $available]); ?>
                </div>
            </div>
        </div>

        <aside class="booking-panel" aria-labelledby="booking-title">
            <div class="card">
                <div class="card__body">
                    <h2 id="booking-title" class="visually-hidden">Book this car</h2>
                    <p class="price"><?= money($car['price_per_day']) ?> <small>/ day</small></p>

                    <?php if (!$available): ?>
                        <div class="alert alert--warning" role="status"><?= icon('info') ?><div><strong>Not available for booking</strong><p>This car is out of service for now. Have a look at similar cars instead.</p></div></div>
                        <a class="btn btn--secondary btn--block mt-4" href="<?= e(url('/cars?type=' . urlencode($car['type']))) ?>">See other <?= e(strtolower($car['type'])) ?>s</a>
                    <?php elseif (Auth::isAdmin()): ?>
                        <p class="muted text-sm">You are signed in as an admin. Bookings are made from a member account.</p>
                        <a class="btn btn--secondary btn--block" href="<?= e(url('/admin/cars/' . $car['id'] . '/edit')) ?>"><?= icon('edit') ?><span>Edit this car</span></a>
                    <?php else: ?>
                        <form method="GET" action="<?= e(url('/cars/' . $car['id'] . '/order')) ?>" data-booking data-date-pair data-price="<?= e($car['price_per_day']) ?>">
                            <div class="grid-2">
                                <?php partial('field', ['name' => 'start', 'id' => 'panel-start', 'label' => 'Pick-up', 'type' => 'date', 'value' => $start, 'required' => true, 'attrs' => ['data-min' => 'today', 'data-pair-start' => true, 'min' => date('Y-m-d')]]); ?>
                                <?php partial('field', ['name' => 'end', 'id' => 'panel-end', 'label' => 'Return', 'type' => 'date', 'value' => $end, 'required' => true, 'attrs' => ['data-min' => 'tomorrow', 'data-pair-end' => true, 'min' => date('Y-m-d', strtotime('+1 day'))]]); ?>
                            </div>
                            <div class="quote" aria-live="polite">
                                <dl class="details">
                                    <div><dt>Daily price</dt><dd><?= money($car['price_per_day']) ?></dd></div>
                                    <div><dt>Rental length</dt><dd data-quote-days>—</dd></div>
                                    <div class="quote__total"><dt>Total</dt><dd data-quote-total>—</dd></div>
                                </dl>
                                <p class="field__error" data-quote-message></p>
                            </div>
                            <button class="btn btn--primary btn--block btn--lg" type="submit" data-booking-submit>Book now</button>
                            <p class="muted text-sm text-center mt-3">
                                <?= Auth::check() ? 'You will see the invoice before paying.' : 'You will be asked to log in or create a free account.' ?>
                            </p>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </aside>
    </div>
</div>

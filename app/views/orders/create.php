<?php /** @var array $car  @var array $errors  @var array $old  @var array $bookedRanges */ ?>
<div class="container app-main">
    <?php partial('booking-steps', ['current' => 1]); ?>
    <header class="page-header">
        <div>
            <h1>Choose your dates</h1>
            <p>Pick-up and return for <?= e($car['name']) ?>. Nothing is charged yet.</p>
        </div>
    </header>

    <div class="checkout">
        <div class="stack">
            <?php if (!empty($errors['dates'])): ?>
                <div class="alert alert--error" role="alert"><?= icon('alert') ?><div><?= e($errors['dates']) ?></div></div>
            <?php endif; ?>
            <div class="card">
                <form class="card__body" method="POST" action="<?= e(url('/cars/' . $car['id'] . '/order')) ?>" data-booking data-date-pair data-price="<?= e($car['price_per_day']) ?>" novalidate>
                    <?= Csrf::field() ?>
                    <div class="grid-2">
                        <?php partial('field', ['name' => 'start_date', 'label' => 'Pick-up date', 'type' => 'date', 'value' => $old['start_date'] ?? '', 'error' => $errors['start_date'] ?? null, 'required' => true, 'attrs' => ['data-min' => 'today', 'data-pair-start' => true, 'min' => date('Y-m-d')]]); ?>
                        <?php partial('field', ['name' => 'end_date', 'label' => 'Return date', 'type' => 'date', 'value' => $old['end_date'] ?? '', 'error' => $errors['end_date'] ?? null, 'hint' => 'The return day is not charged. Up to ' . Validator::MAX_RENTAL_DAYS . ' days.', 'required' => true, 'attrs' => ['data-min' => 'tomorrow', 'data-pair-end' => true, 'min' => date('Y-m-d', strtotime('+1 day'))]]); ?>
                    </div>
                    <div class="quote" aria-live="polite">
                        <dl class="details">
                            <div><dt>Daily price</dt><dd><?= money($car['price_per_day']) ?></dd></div>
                            <div><dt>Rental length</dt><dd data-quote-days>—</dd></div>
                            <div class="quote__total"><dt>Total</dt><dd data-quote-total>—</dd></div>
                        </dl>
                        <p class="field__error" data-quote-message></p>
                    </div>
                    <div class="cluster">
                        <button class="btn btn--primary" type="submit" data-booking-submit>Continue to invoice <?= icon('arrow-right', 'icon--sm') ?></button>
                        <a class="btn btn--ghost" href="<?= e(url('/cars/' . $car['id'])) ?>">Back to car</a>
                    </div>
                </form>
            </div>
            <div class="card">
                <div class="card__body">
                    <?php partial('availability-calendar', ['car' => $car, 'bookedRanges' => $bookedRanges, 'interactive' => true]); ?>
                </div>
            </div>
        </div>

        <aside class="card" aria-label="Your car">
            <div class="card__body stack">
                <div class="summary-car">
                    <?php partial('car-media', ['car' => $car]); ?>
                    <div><h2><?= e($car['name']) ?></h2><p><?= e($car['model']) ?> · <?= e($car['type']) ?></p></div>
                </div>
                <dl class="details">
                    <div><dt>Price per day</dt><dd><?= money($car['price_per_day']) ?></dd></div>
                    <div><dt>Payment</dt><dd>After the invoice</dd></div>
                    <div><dt>Cancellation</dt><dd>Free before paying</dd></div>
                </dl>
            </div>
        </aside>
    </div>
</div>

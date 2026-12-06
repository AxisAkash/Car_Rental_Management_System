<?php /** @var array $order */ ?>
<div class="container app-main">
    <div class="card success-card">
        <div class="card__body">
            <span class="success-card__icon"><?= icon('check') ?></span>
            <?php if ($order['status'] === 'confirmed'): ?>
                <h1>Your booking is confirmed</h1>
                <p class="muted">We have received your payment. See you on <?= e(format_date($order['start_date'], 'l, j F')) ?>.</p>
            <?php else: ?>
                <h1>Booking update</h1>
                <p class="muted">This booking's current status is shown below.</p>
            <?php endif; ?>
            <dl class="details">
                <div><dt>Car</dt><dd><?= e($order['car_name']) ?></dd></div>
                <div><dt>Dates</dt><dd><?= e(format_date($order['start_date'], 'j M')) ?> – <?= e(format_date($order['end_date'], 'j M Y')) ?></dd></div>
                <div><dt>Total paid</dt><dd><?= money($order['total_cost']) ?></dd></div>
                <div><dt>Status</dt><dd><?php partial('status-badge', ['status' => $order['status']]); ?></dd></div>
            </dl>
            <div class="cluster">
                <a class="btn btn--primary" href="<?= e(url('/orders/' . $order['id'] . '/invoice')) ?>"><?= icon('receipt') ?><span>View invoice</span></a>
                <a class="btn btn--secondary" href="<?= e(url('/profile?tab=bookings')) ?>">My bookings</a>
            </div>
        </div>
    </div>
</div>

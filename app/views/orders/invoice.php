<?php
/** @var array $order  @var array $payments */
$pending = $order['status'] === 'pending';
$days = BookingService::daysBetween($order['start_date'], $order['end_date']);
?>
<div class="container app-main">
    <?php if ($pending): ?><?php partial('booking-steps', ['current' => 2]); ?><?php endif; ?>
    <header class="page-header no-print">
        <div>
            <h1>Invoice <?= e(invoice_number($order)) ?></h1>
            <p><?= $pending ? 'Check the details, then pay to confirm your booking.' : 'Your booking details and payment record.' ?></p>
        </div>
        <div class="cluster">
            <button class="btn btn--secondary" type="button" data-print><?= icon('printer') ?><span>Print / Save as PDF</span></button>
        </div>
    </header>

    <div class="checkout">
        <article class="card invoice" aria-label="Invoice">
            <div class="invoice__head">
                <div class="invoice__company">
                    <strong><?= e(APP_NAME) ?></strong>
                    <?= e(BRAND_ADDRESS) ?><br>
                    <?php if (BRAND_PHONE !== ''): ?><?= e(BRAND_PHONE) ?><br><?php endif; ?>
                    <?php if (BRAND_EMAIL !== ''): ?><?= e(BRAND_EMAIL) ?><?php endif; ?>
                </div>
                <div class="invoice__meta">
                    <h1>INVOICE</h1>
                    <dl>
                        <dt>Number</dt><dd><?= e(invoice_number($order)) ?></dd>
                        <dt>Issued</dt><dd><?= e(format_date($order['order_date'])) ?></dd>
                        <dt>Status</dt><dd><?php partial('status-badge', ['status' => $order['status']]); ?></dd>
                    </dl>
                </div>
            </div>

            <div class="invoice__parties">
                <div>
                    <h2>Billed to</h2>
                    <p><strong><?= e($order['member_name']) ?></strong><br><?= e($order['member_email']) ?><br><?= e($order['member_phone']) ?><br><?= e($order['member_address']) ?></p>
                </div>
                <div>
                    <h2>Rental period</h2>
                    <p><strong><?= e(format_date($order['start_date'], 'D j M Y')) ?></strong> pick-up<br><strong><?= e(format_date($order['end_date'], 'D j M Y')) ?></strong> return</p>
                </div>
            </div>

            <table class="invoice-lines">
                <thead><tr><th scope="col">Description</th><th scope="col" class="num">Days</th><th scope="col" class="num">Rate</th><th scope="col" class="num">Amount</th></tr></thead>
                <tbody>
                    <tr>
                        <td><strong><?= e($order['car_name']) ?></strong> <span class="muted">(<?= e($order['car_model']) ?>, <?= e($order['car_type']) ?>)</span></td>
                        <td class="num"><?= $days ?></td>
                        <td class="num"><?= money($order['price_per_day']) ?></td>
                        <td class="num"><?= money($order['total_cost']) ?></td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr><td colspan="3" class="num">Subtotal</td><td class="num"><?= money($order['total_cost']) ?></td></tr>
                    <tr><td colspan="3" class="num">Total due</td><td class="num"><?= money($order['total_cost']) ?></td></tr>
                </tfoot>
            </table>

            <?php if ($payments): ?>
                <p class="invoice__note">
                    <?php foreach ($payments as $payment): ?>
                        Paid <?= money($payment['amount']) ?> by <?= e(Payment::label($payment['payment_method'])) ?> on <?= e(format_date($payment['payment_date'], 'j M Y, g:i a')) ?> (ref. <?= e($payment['transaction_id']) ?>).<br>
                    <?php endforeach; ?>
                </p>
            <?php endif; ?>
            <p class="invoice__note">The rate is charged per day; the return day is free. Payments on this demo site are simulated.</p>
        </article>

        <aside class="card no-print" aria-label="Next step">
            <div class="card__body stack">
                <div class="summary-car">
                    <?php partial('car-media', ['car' => $order]); ?>
                    <div><h2><?= e($order['car_name']) ?></h2><p><?= e(plural($days, 'day')) ?> · <?= money($order['total_cost']) ?></p></div>
                </div>
                <?php if ($pending): ?>
                    <a class="btn btn--primary btn--block btn--lg" href="<?= e(url('/orders/' . $order['id'] . '/payment')) ?>"><?= icon('credit-card') ?><span>Pay <?= money($order['total_cost']) ?></span></a>
                    <form method="POST" action="<?= e(url('/orders/' . $order['id'] . '/cancel')) ?>"
                          data-confirm="Your booking for <?= e($order['car_name']) ?> will be cancelled and the dates released. Nothing has been charged."
                          data-confirm-title="Cancel this booking?" data-confirm-label="Cancel booking">
                        <?= Csrf::field() ?>
                        <button class="btn btn--danger-outline btn--block" type="submit">Cancel booking</button>
                    </form>
                <?php else: ?>
                    <a class="btn btn--secondary btn--block" href="<?= e(url('/profile?tab=bookings')) ?>"><?= icon('calendar') ?><span>All my bookings</span></a>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</div>

<?php /** @var array $order  @var array $payments  @var array $history  @var array $nextStatuses */
$days = BookingService::daysBetween($order['start_date'], $order['end_date']); ?>
<div data-order-scope>
<header class="page-header">
    <div>
        <nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?= e(url('/admin/orders')) ?>">Orders</a><span aria-hidden="true">/</span><span aria-current="page">#<?= (int) $order['id'] ?></span></nav>
        <h1>Order #<?= (int) $order['id'] ?> <?php partial('status-badge', ['status' => $order['status']]); ?></h1>
        <p>Invoice <?= e(invoice_number($order)) ?> · placed <?= e(format_date($order['order_date'], 'j M Y, g:i a')) ?></p>
    </div>
    <div class="status-control">
        <label class="field__label" for="order-status">Status</label>
        <select class="select" id="order-status" data-status-select data-order="<?= (int) $order['id'] ?>" data-current="<?= e($order['status']) ?>" data-url="<?= e(url('/admin/orders/' . $order['id'] . '/status')) ?>" <?= $nextStatuses ? '' : 'disabled' ?>>
            <option value="<?= e($order['status']) ?>" selected><?= e(OrderStatusPolicy::label($order['status'])) ?></option>
            <?php foreach ($nextStatuses as $next): ?><option value="<?= e($next) ?>"><?= e(OrderStatusPolicy::label($next)) ?></option><?php endforeach; ?>
        </select>
    </div>
</header>

<div class="order-detail">
    <div class="stack">
        <section class="card" aria-labelledby="rental-title">
            <div class="card__header"><h2 id="rental-title">Rental</h2></div>
            <div class="card__body">
                <div class="summary-car">
                    <?php partial('car-media', ['car' => $order]); ?>
                    <div><h3 class="mb-0"><a href="<?= e(url('/admin/cars/' . $order['car_id'] . '/edit')) ?>"><?= e($order['car_name']) ?></a></h3><p><?= e($order['car_model']) ?> · <?= e($order['car_type']) ?></p></div>
                </div>
                <dl class="details mt-4">
                    <div><dt>Pick-up</dt><dd><?= e(format_date($order['start_date'], 'D j M Y')) ?></dd></div>
                    <div><dt>Return</dt><dd><?= e(format_date($order['end_date'], 'D j M Y')) ?></dd></div>
                    <div><dt>Length</dt><dd><?= e(plural($days, 'day')) ?> × <?= money($order['price_per_day']) ?></dd></div>
                    <div><dt>Total</dt><dd class="price"><?= money($order['total_cost']) ?></dd></div>
                </dl>
            </div>
        </section>

        <section class="card" aria-labelledby="payments-title">
            <div class="card__header"><h2 id="payments-title">Payments</h2></div>
            <?php if (!$payments): ?>
                <div class="card__body"><p class="muted">No payment yet. The order can only be confirmed once the member pays.</p></div>
            <?php else: ?>
                <div class="table-wrap table-wrap--flush">
                    <table class="table table--stack">
                        <thead><tr><th scope="col">Date</th><th scope="col">Method</th><th scope="col">Transaction ID</th><th scope="col">Amount</th></tr></thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td data-label="Date"><?= e(format_date($payment['payment_date'], 'j M Y, g:i a')) ?></td>
                                    <td data-label="Method"><?= e(Payment::label($payment['payment_method'])) ?></td>
                                    <td data-label="Transaction ID"><code><?= e($payment['transaction_id']) ?></code></td>
                                    <td data-label="Amount" class="num"><?= money($payment['amount']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="stack">
        <section class="card" aria-labelledby="member-title">
            <div class="card__header"><h2 id="member-title">Member</h2></div>
            <div class="card__body">
                <p class="mb-0"><strong><?= e($order['member_name']) ?></strong></p>
                <p class="muted text-sm"><a href="mailto:<?= e($order['member_email']) ?>"><?= e($order['member_email']) ?></a><br><?= e($order['member_phone']) ?><br><?= e($order['member_address']) ?></p>
                <a class="btn btn--secondary btn--sm" href="<?= e(url('/admin/orders?member=' . $order['user_id'])) ?>">All orders by this member</a>
            </div>
        </section>

        <section class="card" aria-labelledby="history-title">
            <div class="card__header"><h2 id="history-title">Status history</h2></div>
            <div class="card__body">
                <?php if (!$history): ?>
                    <p class="muted">No history recorded for this order (it was created before history tracking).</p>
                <?php else: ?>
                    <ol class="timeline">
                        <?php foreach ($history as $entry): ?>
                            <li>
                                <p><strong><?= e($entry['from_status'] ? OrderStatusPolicy::label($entry['from_status']) . ' → ' : '') ?><?= e(OrderStatusPolicy::label($entry['to_status'])) ?></strong></p>
                                <p class="muted"><?= e($entry['note'] ?? '') ?><?= $entry['changed_by_name'] ? ' · ' . e($entry['changed_by_name']) : '' ?></p>
                                <time datetime="<?= e(date('c', strtotime($entry['created_at']))) ?>"><?= e(format_date($entry['created_at'], 'j M Y, g:i a')) ?></time>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>
</div>

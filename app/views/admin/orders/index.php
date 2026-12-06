<section class="admin-shell">
    <div class="nv-container dashboard-layout">
        <?php require app_path('views/admin/partials/sidebar.php'); ?>
        <div class="admin-main">
            <div class="dashboard-head reveal"><div><p class="eyebrow">Rental order history</p><h1>Orders and payments.</h1><p>Filter by date or status and update order status inline through AJAX.</p></div></div>
            <form class="filter-panel reveal" method="GET" action="<?= url('/admin/orders') ?>">
                <div class="form-group"><label class="label">Status</label><select class="select" name="status"><option value="">All</option><?php foreach(Order::STATUSES as $s): ?><option value="<?= e($s) ?>" <?= $status===$s?'selected':'' ?>><?= e(ucfirst($s)) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label class="label">From</label><input class="input" type="date" name="from" value="<?= e($from) ?>"></div>
                <div class="form-group"><label class="label">To</label><input class="input" type="date" name="to" value="<?= e($to) ?>"></div>
                <button class="nv-btn nv-btn-primary" type="submit">Apply filter</button>
            </form>
            <div class="table-shell reveal"><table class="data-table"><thead><tr><th>Member</th><th>Car</th><th>Dates</th><th>Total</th><th>Payment</th><th>Status</th></tr></thead><tbody>
            <?php foreach($orders as $order): ?><tr><td><strong><?= e($order['member_name']) ?></strong><span><?= e($order['member_email']) ?></span></td><td><strong><?= e($order['car_name']) ?></strong><span><?= e($order['car_model']) ?> • <?= e($order['car_type']) ?></span></td><td><?= e($order['start_date']) ?> → <?= e($order['end_date']) ?></td><td><?= money($order['total_cost']) ?></td><td><?= e($order['payment_method'] ?? '-') ?></td><td><?php if ($order['next_statuses']): ?><select class="select compact-select" data-previous="<?= e($order['status']) ?>" onchange="updateOrderStatus('<?= url('/admin/orders/' . $order['id'] . '/status') ?>', this)"><option value="<?= e($order['status']) ?>" selected><?= e(OrderStatusPolicy::label($order['status'])) ?></option><?php foreach($order['next_statuses'] as $s): ?><option value="<?= e($s) ?>"><?= e(OrderStatusPolicy::label($s)) ?></option><?php endforeach; ?></select><?php else: ?><span class="pill"><?= e(OrderStatusPolicy::label($order['status'])) ?></span><?php endif; ?></td></tr><?php endforeach; ?>
            <?php if(!$orders): ?><tr><td colspan="6">No orders found.</td></tr><?php endif; ?>
            </tbody></table></div>
        </div>
    </div>
</section>

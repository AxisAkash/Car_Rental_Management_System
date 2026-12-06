<?php /** @var array $orders  @var Paginator $pager  @var array $filters  @var string $sort */
$statusOptions = array_combine(Order::STATUSES, array_map([OrderStatusPolicy::class, 'label'], Order::STATUSES)); ?>
<header class="page-header">
    <div><h1>Orders</h1><p><?= e(plural($pager->total, 'order')) ?><?= array_filter($filters) ? ' match these filters' : '' ?></p></div>
</header>

<form class="toolbar" method="GET" action="<?= e(url('/admin/orders')) ?>" role="search" aria-label="Filter orders">
    <?php if ($filters['user_id'] !== ''): ?><input type="hidden" name="member" value="<?= e($filters['user_id']) ?>"><?php endif; ?>
    <?php partial('field', ['name' => 'q', 'label' => 'Search', 'type' => 'search', 'value' => $filters['q'], 'hideOptional' => true, 'class' => 'field--grow', 'attrs' => ['placeholder' => 'Order #, member, email or car']]); ?>
    <?php partial('field', ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'value' => $filters['status'], 'hideOptional' => true, 'placeholder' => 'Any status', 'options' => $statusOptions]); ?>
    <?php partial('field', ['name' => 'from', 'label' => 'Starts after', 'type' => 'date', 'value' => $filters['from'], 'hideOptional' => true]); ?>
    <?php partial('field', ['name' => 'to', 'label' => 'Ends before', 'type' => 'date', 'value' => $filters['to'], 'hideOptional' => true]); ?>
    <?php partial('field', ['name' => 'sort', 'label' => 'Sort by', 'type' => 'select', 'value' => $sort, 'hideOptional' => true, 'options' => ['newest' => 'Newest first', 'oldest' => 'Oldest first', 'start' => 'Pick-up date', 'total_desc' => 'Highest total']]); ?>
    <div class="cluster"><button class="btn btn--secondary" type="submit"><?= icon('filter') ?><span>Apply</span></button><?php if (array_filter($filters)): ?><a class="btn btn--ghost" href="<?= e(url('/admin/orders')) ?>">Reset</a><?php endif; ?></div>
</form>

<?php if (!$orders): ?>
    <?php partial('empty-state', ['icon' => 'receipt', 'title' => 'No orders found', 'text' => array_filter($filters) ? 'Try a different search or reset the filters.' : 'Orders appear here as soon as members book a car.', 'action' => array_filter($filters) ? ['label' => 'Reset filters', 'href' => url('/admin/orders')] : null]); ?>
<?php else: ?>
    <div class="table-wrap">
        <table class="table table--stack">
            <thead><tr><th scope="col">Order</th><th scope="col">Member</th><th scope="col">Car and dates</th><th scope="col">Total</th><th scope="col">Status</th></tr></thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr data-order-scope>
                        <td data-label="Order"><a href="<?= e(url('/admin/orders/' . $order['id'])) ?>">#<?= (int) $order['id'] ?></a><span class="cell-sub"><?= e(format_date($order['order_date'])) ?></span></td>
                        <td data-label="Member"><span class="cell-main"><?= e($order['member_name']) ?></span><span class="cell-sub"><?= e($order['member_email']) ?></span></td>
                        <td data-label="Car and dates"><span class="cell-main"><?= e($order['car_name']) ?></span><span class="cell-sub"><?= e(format_date($order['start_date'], 'j M')) ?> – <?= e(format_date($order['end_date'], 'j M Y')) ?></span></td>
                        <td data-label="Total" class="num"><?= money($order['total_cost']) ?><span class="cell-sub"><?= e(Payment::label($order['payment_method'])) ?></span></td>
                        <td data-label="Status" class="cell-status">
                            <?php partial('status-badge', ['status' => $order['status']]); ?>
                            <label class="visually-hidden" for="status-<?= (int) $order['id'] ?>">Change status of order #<?= (int) $order['id'] ?></label>
                            <select class="select select--sm" id="status-<?= (int) $order['id'] ?>" data-status-select data-order="<?= (int) $order['id'] ?>" data-current="<?= e($order['status']) ?>" data-url="<?= e(url('/admin/orders/' . $order['id'] . '/status')) ?>" <?= $order['next_statuses'] ? '' : 'disabled' ?>>
                                <option value="<?= e($order['status']) ?>" selected><?= e(OrderStatusPolicy::label($order['status'])) ?></option>
                                <?php foreach ($order['next_statuses'] as $next): ?>
                                    <option value="<?= e($next) ?>"><?= e(OrderStatusPolicy::label($next)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php partial('pagination', ['pager' => $pager, 'label' => 'Order pages']); ?>
<?php endif; ?>

<?php /** @var array $kpis  @var array $series  @var array $recentOrders */ ?>
<header class="page-header">
    <div>
        <h1>Dashboard</h1>
        <p><?= e(date('l, j F Y')) ?></p>
    </div>
    <a class="btn btn--primary" href="<?= e(url('/admin/cars/create')) ?>"><?= icon('plus') ?><span>Add car</span></a>
</header>

<section class="kpi-grid" aria-label="Key figures">
    <div class="kpi"><span class="kpi__label"><?= icon('car') ?>Fleet size</span><span class="kpi__value"><?= (int) $kpis['fleet'] ?></span><span class="kpi__note">cars listed</span></div>
    <div class="kpi"><span class="kpi__label"><?= icon('check-circle') ?>Available today</span><span class="kpi__value"><?= (int) $kpis['availableToday'] ?></span><span class="kpi__note">not booked or in service</span></div>
    <div class="kpi"><span class="kpi__label"><?= icon('key') ?>Active rentals</span><span class="kpi__value"><?= (int) $kpis['activeRentals'] ?></span><span class="kpi__note">confirmed, on the road today</span></div>
    <a class="kpi" href="<?= e(url('/admin/orders?status=pending')) ?>"><span class="kpi__label"><?= icon('clock') ?>Pending payments</span><span class="kpi__value"><?= (int) $kpis['pending']['count'] ?></span><span class="kpi__note"><?= money($kpis['pending']['amount']) ?> awaiting payment</span></a>
    <div class="kpi"><span class="kpi__label"><?= icon('banknote') ?>Revenue this month</span><span class="kpi__value"><?= money($kpis['revenueMonth']) ?></span><span class="kpi__note">payments received in <?= e(date('F')) ?></span></div>
</section>

<div class="dashboard-grid">
    <section class="card" aria-labelledby="chart-title">
        <div class="card__header"><h2 id="chart-title">Orders and revenue, last 6 months</h2></div>
        <div class="card__body">
            <div class="chart-box"><span class="skeleton chart-skeleton" data-chart-skeleton aria-hidden="true"></span><canvas data-chart data-series='<?= e(json_encode($series)) ?>' role="img" aria-label="Bar chart of monthly revenue with a line for the number of orders. The same figures are in the table below."></canvas></div>
            <div class="table-wrap chart-fallback">
                <table class="table">
                    <caption class="visually-hidden">Orders and revenue per month</caption>
                    <thead><tr><th scope="col">Month</th><th scope="col">Orders</th><th scope="col">Revenue</th></tr></thead>
                    <tbody>
                        <?php foreach ($series as $month): ?>
                            <tr><td><?= e(date('F Y', strtotime($month['month'] . '-01'))) ?></td><td class="num"><?= (int) $month['orders'] ?></td><td class="num"><?= money($month['revenue']) ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="card" aria-labelledby="recent-title">
        <div class="card__header"><h2 id="recent-title">Latest orders</h2><a class="text-sm" href="<?= e(url('/admin/orders')) ?>">All orders</a></div>
        <?php if (!$recentOrders): ?>
            <div class="card__body"><p class="muted">No orders yet.</p></div>
        <?php else: ?>
            <div class="table-wrap table-wrap--flush">
                <table class="table table--stack">
                    <thead><tr><th scope="col">Order</th><th scope="col">Car</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td data-label="Order"><a href="<?= e(url('/admin/orders/' . $order['id'])) ?>">#<?= (int) $order['id'] ?></a><span class="cell-sub"><?= e($order['member_name']) ?></span></td>
                                <td data-label="Car"><?= e($order['car_name']) ?><span class="cell-sub"><?= money($order['total_cost']) ?></span></td>
                                <td data-label="Status"><?php partial('status-badge', ['status' => $order['status']]); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

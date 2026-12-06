<?php /** @var array $cars  @var Paginator $pager  @var array $filters  @var string $sort */ ?>
<header class="page-header">
    <div><h1>Cars</h1><p><?= e(plural($pager->total, 'car')) ?><?= array_filter($filters) ? ' match these filters' : ' in the fleet' ?></p></div>
    <a class="btn btn--primary" href="<?= e(url('/admin/cars/create')) ?>"><?= icon('plus') ?><span>Add car</span></a>
</header>

<form class="toolbar" method="GET" action="<?= e(url('/admin/cars')) ?>" role="search" aria-label="Filter cars">
    <?php partial('field', ['name' => 'q', 'label' => 'Search', 'type' => 'search', 'value' => $filters['q'], 'hideOptional' => true, 'class' => 'field--grow', 'attrs' => ['placeholder' => 'Name, model or description']]); ?>
    <?php partial('field', ['name' => 'type', 'label' => 'Type', 'type' => 'select', 'value' => $filters['type'], 'hideOptional' => true, 'placeholder' => 'All types', 'options' => array_combine(Car::TYPES, Car::TYPES)]); ?>
    <?php partial('field', ['name' => 'status', 'label' => 'Availability', 'type' => 'select', 'value' => $filters['status'], 'hideOptional' => true, 'placeholder' => 'Any', 'options' => ['available' => 'Available', 'unavailable' => 'Unavailable']]); ?>
    <?php partial('field', ['name' => 'sort', 'label' => 'Sort by', 'type' => 'select', 'value' => $sort, 'hideOptional' => true, 'options' => ['newest' => 'Newest first', 'name' => 'Name A–Z', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'popular' => 'Most booked']]); ?>
    <div class="cluster"><button class="btn btn--secondary" type="submit"><?= icon('filter') ?><span>Apply</span></button><?php if (array_filter($filters)): ?><a class="btn btn--ghost" href="<?= e(url('/admin/cars')) ?>">Reset</a><?php endif; ?></div>
</form>

<?php if (!$cars): ?>
    <?php partial('empty-state', ['icon' => 'car', 'title' => array_filter($filters) ? 'No cars match' : 'No cars yet', 'text' => array_filter($filters) ? 'Try a different search or reset the filters.' : 'Add your first car to start taking bookings.', 'action' => array_filter($filters) ? ['label' => 'Reset filters', 'href' => url('/admin/cars')] : ['label' => 'Add a car', 'href' => url('/admin/cars/create')]]); ?>
<?php else: ?>
    <div class="table-wrap">
        <table class="table table--stack">
            <thead><tr><th scope="col">Car</th><th scope="col">Type</th><th scope="col">Price / day</th><th scope="col">Bookings</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
            <tbody>
                <?php foreach ($cars as $car): ?>
                    <tr>
                        <td data-label="Car"><div class="table-thumb"><?php partial('car-media', ['car' => $car]); ?><div><span class="cell-main"><?= e($car['name']) ?></span><span class="cell-sub"><?= e($car['model']) ?></span></div></div></td>
                        <td data-label="Type"><?= e($car['type']) ?></td>
                        <td data-label="Price / day" class="num"><?= money($car['price_per_day']) ?></td>
                        <td data-label="Bookings" class="num"><?= (int) $car['rent_count'] ?></td>
                        <td data-label="Status"><?php partial('status-badge', ['status' => $car['availability_status']]); ?></td>
                        <td data-label="" class="cell-actions">
                            <div class="cluster">
                                <a class="btn btn--secondary btn--sm" href="<?= e(url('/admin/cars/' . $car['id'] . '/edit')) ?>"><?= icon('edit', 'icon--sm') ?><span>Edit<span class="visually-hidden"> <?= e($car['name']) ?></span></span></a>
                                <form method="POST" action="<?= e(url('/admin/cars/' . $car['id'] . '/delete')) ?>"
                                      data-confirm="<?= e($car['name']) ?> will be removed from the fleet. Cars with bookings cannot be deleted; mark them unavailable instead."
                                      data-confirm-title="Delete this car?" data-confirm-label="Delete car">
                                    <?= Csrf::field() ?>
                                    <button class="btn btn--ghost btn--sm" type="submit"><?= icon('trash', 'icon--sm') ?><span>Delete<span class="visually-hidden"> <?= e($car['name']) ?></span></span></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php partial('pagination', ['pager' => $pager, 'label' => 'Car pages']); ?>
<?php endif; ?>

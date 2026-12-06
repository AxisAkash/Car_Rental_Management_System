<?php
/** @var array $cars  @var Paginator $pager  @var array $filters  @var string $sort  @var ?string $dateError  @var array $typeCounts */
$sortLabels = ['popular' => 'Most popular', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'newest' => 'Newest'];
$dateQuery = $filters['start'] ? ['start' => $filters['start'], 'end' => $filters['end']] : [];
$active = [];
if ($filters['q'] !== '') { $active[] = ['Search: “' . $filters['q'] . '”', ['q' => null]]; }
if ($filters['type'] !== '') { $active[] = [$filters['type'], ['type' => null]]; }
if ($filters['min'] !== '') { $active[] = ['From ' . money($filters['min']), ['min' => null]]; }
if ($filters['max'] !== '') { $active[] = ['Up to ' . money($filters['max']), ['max' => null]]; }
if ($filters['start'] !== '') { $active[] = ['Free ' . format_date($filters['start'], 'j M') . ' – ' . format_date($filters['end'], 'j M'), ['start' => null, 'end' => null]]; }
?>
<div class="container">
    <header class="page-intro">
        <h1 class="display">Our fleet</h1>
        <p class="lead">Every car we rent, with its daily price. Add your dates to see only cars that are free.</p>
    </header>

    <div class="fleet-layout">
        <div>
            <button class="btn btn--secondary btn--block filters-toggle" type="button" aria-expanded="false" aria-controls="fleet-filters" data-toggle><?= icon('sliders') ?><span>Filters<?= $active ? ' (' . count($active) . ')' : '' ?></span></button>
            <form class="filters" id="fleet-filters" method="GET" action="<?= e(url('/cars')) ?>" aria-labelledby="filters-title" data-date-pair>
                <h2 id="filters-title">Filter cars</h2>
                <div class="filters__group">
                    <?php partial('field', ['name' => 'q', 'label' => 'Search', 'type' => 'search', 'value' => $filters['q'], 'hideOptional' => true, 'attrs' => ['placeholder' => 'e.g. Noah, hybrid', 'maxlength' => 80]]); ?>
                </div>
                <fieldset class="filters__group">
                    <legend>Dates</legend>
                    <div class="grid-2">
                        <?php partial('field', ['name' => 'start', 'id' => 'filter-start', 'label' => 'Pick-up', 'type' => 'date', 'value' => $filters['start_input'], 'hideOptional' => true, 'error' => $dateError, 'attrs' => ['data-min' => 'today', 'data-pair-start' => true, 'min' => date('Y-m-d')]]); ?>
                        <?php partial('field', ['name' => 'end', 'id' => 'filter-end', 'label' => 'Return', 'type' => 'date', 'value' => $filters['end_input'], 'hideOptional' => true, 'attrs' => ['data-min' => 'tomorrow', 'data-pair-end' => true, 'min' => date('Y-m-d', strtotime('+1 day'))]]); ?>
                    </div>
                </fieldset>
                <fieldset class="filters__group">
                    <legend>Car type</legend>
                    <div class="filters__options">
                        <label class="checkbox"><input type="radio" name="type" value="" <?= $filters['type'] === '' ? 'checked' : '' ?>><span>All types</span></label>
                        <?php foreach ($typeCounts as $type => $count): ?>
                            <label class="checkbox"><input type="radio" name="type" value="<?= e($type) ?>" <?= $filters['type'] === $type ? 'checked' : '' ?>><span><?= e($type) ?></span><span class="filters__count"><?= $count ?></span></label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <fieldset class="filters__group">
                    <legend>Price per day (৳)</legend>
                    <div class="filters__range">
                        <?php partial('field', ['name' => 'min', 'label' => 'Min', 'type' => 'number', 'value' => $filters['min'], 'hideOptional' => true, 'attrs' => ['min' => 0, 'step' => 500, 'inputmode' => 'numeric']]); ?>
                        <?php partial('field', ['name' => 'max', 'label' => 'Max', 'type' => 'number', 'value' => $filters['max'], 'hideOptional' => true, 'attrs' => ['min' => 0, 'step' => 500, 'inputmode' => 'numeric']]); ?>
                    </div>
                </fieldset>
                <input type="hidden" name="sort" value="<?= e($sort) ?>">
                <div class="cluster">
                    <button class="btn btn--primary" type="submit">Show cars</button>
                    <?php if ($active): ?><a class="btn btn--ghost" href="<?= e(url('/cars')) ?>">Clear all</a><?php endif; ?>
                </div>
            </form>
        </div>

        <section aria-labelledby="results-title">
            <div class="results-bar">
                <h2 class="visually-hidden" id="results-title">Results</h2>
                <p class="result-count" role="status"><?= e(plural($pager->total, 'car')) ?> found</p>
                <form method="GET" action="<?= e(url('/cars')) ?>">
                    <?php foreach (array_filter(['q' => $filters['q'], 'type' => $filters['type'], 'min' => $filters['min'], 'max' => $filters['max'], 'start' => $filters['start'], 'end' => $filters['end']], fn ($v) => $v !== '') as $key => $value): ?>
                        <input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>">
                    <?php endforeach; ?>
                    <div class="field">
                        <label class="field__label" for="sort">Sort by</label>
                        <select class="select select--sm" id="sort" name="sort" data-autosubmit>
                            <?php foreach ($sortLabels as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <noscript><button class="btn btn--sm btn--secondary" type="submit">Sort</button></noscript>
                    </div>
                </form>
            </div>

            <?php if ($active): ?>
                <div class="active-filters" aria-label="Active filters">
                    <?php foreach ($active as [$label, $remove]): ?>
                        <a class="chip" href="<?= e(query_url($remove + ['page' => null])) ?>"><?= e($label) ?> <?= icon('x') ?><span class="visually-hidden">(remove filter)</span></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="fleet-grid">
                <?php foreach ($cars as $car): ?>
                    <?php partial('fleet-card', ['car' => $car, 'query' => $dateQuery]); ?>
                <?php endforeach; ?>
                <?php if (!$cars): ?>
                    <?php partial('empty-state', [
                        'icon' => 'search',
                        'title' => 'No cars match these filters',
                        'text' => $filters['start'] ? 'Every matching car is booked on those dates. Try other dates or another car type.' : 'Try a different type or price range, or clear the filters.',
                        'action' => ['label' => 'Clear all filters', 'href' => url('/cars')],
                    ]); ?>
                <?php endif; ?>
            </div>
            <?php partial('pagination', ['pager' => $pager, 'label' => 'Fleet pages']); ?>
        </section>
    </div>
</div>

<?php
/** @var array $featuredCars  @var array $typeCounts */
$typeLabels = ['Private car' => 'Sedans', 'SUV' => 'SUVs', 'Microbus' => 'Microbuses', 'Pick-up' => 'Pick-ups', 'Luxury car' => 'Luxury'];
$typeNotes = [
    'Private car' => 'City errands, office days, airport runs',
    'SUV' => 'Highways, family trips, rough roads',
    'Microbus' => 'Groups of 7 to 12 with luggage',
    'Pick-up' => 'Moving goods and event equipment',
    'Luxury car' => 'Weddings and VIP guests',
];
?>
<section class="hero">
    <div class="container hero__grid">
        <div>
            <p class="eyebrow">Car rental in Dhaka</p>
            <h1 class="display">The right car for the trip, booked in a few minutes.</h1>
            <p class="lead">Choose from sedans, SUVs, microbuses and pick-ups. See which days are free, get your invoice straight away and pay with bKash, Nagad, card or cash.</p>

            <form class="search-card" method="GET" action="<?= e(url('/cars')) ?>" role="search" aria-label="Find a car" data-date-pair>
                <div class="search-card__grid">
                    <div class="field">
                        <label class="field__label" for="search-start">Pick-up date</label>
                        <input class="input" type="date" id="search-start" name="start" data-min="today" data-pair-start min="<?= e(date('Y-m-d')) ?>">
                    </div>
                    <div class="field">
                        <label class="field__label" for="search-end">Return date</label>
                        <input class="input" type="date" id="search-end" name="end" data-min="tomorrow" data-pair-end min="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>">
                    </div>
                    <div class="field">
                        <label class="field__label" for="search-type">Car type</label>
                        <select class="select" id="search-type" name="type">
                            <option value="">Any type</option>
                            <?php foreach (Car::TYPES as $type): ?>
                                <option value="<?= e($type) ?>"><?= e($typeLabels[$type] ?? $type) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="btn btn--primary" type="submit"><?= icon('search') ?><span>Find a car</span></button>
                </div>
            </form>

            <ul class="hero__points">
                <li><?= icon('check') ?> Daily price shown up front</li>
                <li><?= icon('check') ?> Cancel free before you pay</li>
                <li><?= icon('check') ?> Only free dates can be booked</li>
            </ul>
        </div>
        <svg class="hero__art" viewBox="0 0 320 200" role="img" aria-label="Line drawing of a sedan"><use href="<?= e(asset('cars.svg')) ?>#car-luxury"></use></svg>
    </div>
</section>

<section class="section section--alt" aria-labelledby="featured-title">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 class="display" id="featured-title">Popular right now</h2>
                <p>The cars our customers book most often.</p>
            </div>
            <a class="btn btn--secondary" href="<?= e(url('/cars')) ?>">See all cars <?= icon('arrow-right', 'icon--sm') ?></a>
        </div>
        <div class="fleet-grid">
            <?php foreach ($featuredCars as $car): ?>
                <?php partial('fleet-card', ['car' => $car]); ?>
            <?php endforeach; ?>
            <?php if (!$featuredCars): ?>
                <?php partial('empty-state', ['icon' => 'car', 'title' => 'No cars available yet', 'text' => 'New cars are added regularly. Please check back soon.']); ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section" id="how-it-works" aria-labelledby="how-title">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 class="display" id="how-title">How it works</h2>
                <p>Three steps from browsing to driving away.</p>
            </div>
        </div>
        <ol class="steps-grid">
            <li class="how-step reveal">
                <span class="how-step__icon"><?= icon('calendar', 'icon--lg') ?></span>
                <h3>Pick a car and dates</h3>
                <p>Filter by type and price. The calendar on every car shows which days are already taken.</p>
            </li>
            <li class="how-step reveal">
                <span class="how-step__icon"><?= icon('receipt', 'icon--lg') ?></span>
                <h3>Check your invoice</h3>
                <p>You get an invoice with the full price at once. Nothing is charged yet, and you can still cancel.</p>
            </li>
            <li class="how-step reveal">
                <span class="how-step__icon"><?= icon('key', 'icon--lg') ?></span>
                <h3>Pay and pick up</h3>
                <p>Pay by bKash, Nagad, card or bank transfer, or choose cash on delivery. Your booking is then confirmed.</p>
            </li>
        </ol>
    </div>
</section>

<section class="section section--alt" aria-labelledby="types-title">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 class="display" id="types-title">Browse by car type</h2>
                <p>Not sure what you need? Start from the kind of trip.</p>
            </div>
        </div>
        <div class="category-grid">
            <?php foreach ($typeCounts as $type => $count): ?>
                <a class="category-card" href="<?= e(url('/cars?type=' . urlencode($type))) ?>">
                    <?php partial('car-media', ['car' => ['type' => $type, 'name' => $typeLabels[$type] ?? $type]]); ?>
                    <strong><?= e($typeLabels[$type] ?? $type) ?></strong>
                    <span><?= e($typeNotes[$type] ?? '') ?></span>
                    <span><?= e(plural($count, 'car')) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="cta-band">
            <div>
                <h2 class="display">Need a car this week?</h2>
                <p>Create a free account and book in a few minutes.</p>
            </div>
            <div class="cluster">
                <a class="btn btn--primary btn--lg" href="<?= e(url('/cars')) ?>">Browse the fleet</a>
                <?php if (!Auth::check()): ?><a class="btn btn--secondary btn--lg" href="<?= e(url('/register')) ?>">Create account</a><?php endif; ?>
            </div>
        </div>
    </div>
</section>

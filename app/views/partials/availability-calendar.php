<?php
/**
 * Availability calendar. app.js draws the interactive months from the booked ranges;
 * the list below is what people without JavaScript (and screen readers) get.
 * @var array $car  @var array $bookedRanges  @var bool|null $interactive
 */
?>
<div class="calendar calendar--two" data-calendar data-booked='<?= e(json_encode($bookedRanges)) ?>' <?= !empty($interactive) ? 'data-interactive' : '' ?>>
    <div class="calendar__head">
        <h2 class="calendar__title">Availability</h2>
        <div class="cluster" data-calendar-nav hidden>
            <button class="btn btn--ghost btn--sm btn--icon" type="button" data-calendar-prev aria-label="Previous month"><?= icon('chevron-left') ?></button>
            <button class="btn btn--ghost btn--sm btn--icon" type="button" data-calendar-next aria-label="Next month"><?= icon('chevron-right') ?></button>
        </div>
    </div>
    <div class="calendar__months" data-calendar-months></div>
    <div class="calendar__legend" data-calendar-legend hidden>
        <span><i class="calendar__swatch"></i> Free</span>
        <span><i class="calendar__swatch calendar__swatch--booked"></i> Booked</span>
        <span><i class="calendar__swatch calendar__swatch--selected"></i> Your dates</span>
    </div>
    <div class="calendar__fallback" data-calendar-fallback>
        <?php if (!$bookedRanges): ?>
            <p class="muted text-sm">No upcoming bookings. Every date is free.</p>
        <?php else: ?>
            <p class="text-sm"><strong>Already booked:</strong></p>
            <ul class="text-sm">
                <?php foreach ($bookedRanges as $range): ?>
                    <li><?= e(format_date($range['start'])) ?> to <?= e(format_date($range['end'])) ?></li>
                <?php endforeach; ?>
            </ul>
            <p class="muted text-sm">The return day is free again for a new pick-up.</p>
        <?php endif; ?>
    </div>
</div>

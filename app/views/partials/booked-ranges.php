<?php /** @var array $bookedRanges */ ?>
<div class="booked-ranges">
    <h3>Already booked</h3>
    <?php if (!$bookedRanges): ?>
        <p>No upcoming bookings. Every date is free.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($bookedRanges as $range): ?>
                <li><?= e(date('j M Y', strtotime($range['start']))) ?> &rarr; <?= e(date('j M Y', strtotime($range['end']))) ?></li>
            <?php endforeach; ?>
        </ul>
        <p class="muted">The return day is free again for a new pick-up.</p>
    <?php endif; ?>
</div>

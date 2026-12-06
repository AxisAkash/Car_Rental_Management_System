<?php /** @var int $current 1 = dates, 2 = invoice, 3 = payment, 4 = done */ ?>
<ol class="steps" aria-label="Booking progress">
    <?php foreach (['Choose dates', 'Review invoice', 'Pay'] as $i => $label): $n = $i + 1; ?>
        <li class="steps__item <?= $n < $current ? 'is-done' : '' ?>" <?= $n === $current ? 'aria-current="step"' : '' ?>>
            <span class="steps__label"><?= e($label) ?></span><?php if ($n < $current): ?><span class="visually-hidden"> (done)</span><?php endif; ?>
        </li>
    <?php endforeach; ?>
</ol>

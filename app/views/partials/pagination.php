<?php /** @var Paginator $pager  @var string|null $label */ ?>
<?php if ($pager->pages > 1): ?>
<nav class="pagination" aria-label="<?= e($label ?? 'Pagination') ?>">
    <span class="result-count">Showing <?= $pager->firstItem() ?>–<?= $pager->lastItem() ?> of <?= $pager->total ?></span>
    <ul class="pagination__list">
        <?php if ($pager->page > 1): ?>
            <li><a class="pagination__link" href="<?= e(query_url(['page' => $pager->page - 1])) ?>" rel="prev"><?= icon('chevron-left', 'icon--sm') ?><span class="visually-hidden">Previous page</span></a></li>
        <?php endif; ?>
        <?php foreach ($pager->window() as $p): ?>
            <?php if ($p === null): ?>
                <li class="pagination__gap" aria-hidden="true">…</li>
            <?php else: ?>
                <li><a class="pagination__link" href="<?= e(query_url(['page' => $p === 1 ? null : $p])) ?>" <?= $p === $pager->page ? 'aria-current="page"' : '' ?>><span class="visually-hidden">Page </span><?= $p ?></a></li>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if ($pager->page < $pager->pages): ?>
            <li><a class="pagination__link" href="<?= e(query_url(['page' => $pager->page + 1])) ?>" rel="next"><?= icon('chevron-right', 'icon--sm') ?><span class="visually-hidden">Next page</span></a></li>
        <?php endif; ?>
    </ul>
</nav>
<?php endif; ?>

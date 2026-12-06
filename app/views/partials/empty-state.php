<?php /** @var string $title  @var string $text  @var string|null $icon  @var array|null $action ['label' => '', 'href' => ''] */ ?>
<div class="empty-state">
    <span class="empty-state__icon"><?= icon($icon ?? 'search') ?></span>
    <h2><?= e($title) ?></h2>
    <p><?= e($text) ?></p>
    <?php if (!empty($action)): ?>
        <a class="btn btn--secondary" href="<?= e($action['href']) ?>"><?= e($action['label']) ?></a>
    <?php endif; ?>
</div>

<?php /** @var array $blog */ ?>
<article class="post" id="post-<?= (int) $blog['id'] ?>" data-post>
    <div class="post__meta">
        <span class="post__author"><span class="avatar" aria-hidden="true"><?= e(initials($blog['author_name'])) ?></span><?= e($blog['author_name']) ?></span>
        <?php if ($blog['author_role'] === 'admin'): ?><span class="badge badge--accent">Nordvale team</span><?php endif; ?>
        <time datetime="<?= e(date('c', strtotime($blog['created_at']))) ?>"><?= e(format_date($blog['created_at'])) ?></time>
    </div>
    <h2><?= e($blog['title']) ?></h2>
    <p class="post__content"><?= e($blog['content']) ?></p>
    <?php if (Auth::isAdmin() || (Auth::check() && (int) $blog['user_id'] === Auth::id())): ?>
        <div class="post__footer">
            <button class="btn btn--ghost btn--sm" type="button"
                data-delete-url="<?= e(url('/api/blogs/' . $blog['id'] . '/delete')) ?>"
                data-confirm="Delete “<?= e($blog['title']) ?>”? This cannot be undone."
                data-confirm-title="Delete this story?" data-confirm-label="Delete story">
                <?= icon('trash', 'icon--sm') ?><span>Delete</span>
            </button>
        </div>
    <?php endif; ?>
</article>
